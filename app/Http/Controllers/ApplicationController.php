<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\JobOffer;
use App\Models\MessageTemplate;
use App\Models\Note;
use App\Models\PipelineStage;
use App\Models\User;
use App\Services\DuplicateDetector;
use App\Services\Matching\ScoreService;
use App\Services\MessageService;
use App\Services\PipelineService;
use App\Support\Antivirus;
use App\Support\Audit;
use App\Support\SecureStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use InvalidArgumentException;

class ApplicationController extends Controller
{
    public function index(Request $request, int $offerId)
    {
        $offer = JobOffer::with('stages')->findOrFail($offerId);

        $query = Application::with(['candidate', 'stage'])
            ->where('job_offer_id', $offer->id)
            ->where('status', $request->query('status', 'active'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->query('q').'%';
                $q->whereHas('candidate', fn ($c) => $c->where('name', 'like', $term)->orWhere('email', 'like', $term)
                    ->orWhere('skills', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->when($request->filled('min_score'), fn ($q) => $q->where('score', '>=', (float) $request->query('min_score')))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->query('source')))
            ->when($request->boolean('flagged'), fn ($q) => $q->where('knockout_flagged', true));

        $sort = $request->query('sort', 'score');
        $query = match ($sort) {
            'date' => $query->orderByDesc('applied_at'),
            'name' => $query->join('candidates', 'candidates.id', '=', 'applications.candidate_id')->orderBy('candidates.name')->select('applications.*'),
            default => $query->orderByRaw('score is null')->orderByDesc('score'),
        };

        $applications = $query->limit(500)->get();
        $byStage = $applications->groupBy('stage_id');
        $view = $request->query('view', 'kanban');

        return Inertia::render('Applications/Index', [
            'offer' => ['id' => $offer->id, 'title' => $offer->title],
            'stages' => $offer->stages->map(fn ($stage) => ['id' => $stage->id, 'name' => $stage->name]),
            'applications' => $applications->map(fn ($application) => [
                'id' => $application->id,
                'candidate' => $application->candidate->only(['id', 'name', 'city', 'years_experience', 'skills']),
                'stage_id' => $application->stage_id,
                'stage' => $application->stage?->name,
                'score' => $application->finalScore(),
                'knockout_flagged' => $application->knockout_flagged,
                'source' => config('talenthub.sources.'.$application->source, $application->source),
                'applied_at' => $application->applied_at?->format('Y-m-d'),
            ])->values(),
            'filters' => $request->only(['q', 'min_score', 'source', 'status', 'sort', 'flagged', 'view']),
            'reasons' => config('talenthub.rejection_reasons'),
            'view' => $view,
            'canMove' => $request->user()->hasRole('company_admin', 'recruiter', 'agency'),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $app = Application::with(['candidate', 'offer.criteria', 'offer.stages', 'stage', 'transitions.toStage', 'transitions.user', 'matchScore', 'notes.user', 'interviews.slots', 'interviews.participants.user', 'attempts.assessment', 'messages'])->findOrFail($id);
        Audit::log('application.view', $app);

        $user = $request->user();
        $stageId = $app->stage_id;

        // Évaluations indépendantes : on ne voit celles des autres qu'après avoir soumis la sienne pour cette étape.
        $mine = $app->evaluations()->where('stage_id', $stageId)->where('user_id', $user->id)->whereNotNull('submitted_at')->first();
        $others = $mine
            ? $app->evaluations()->with('user')->where('stage_id', $stageId)->where('user_id', '!=', $user->id)->whereNotNull('submitted_at')->get()
            : collect();
        $hiddenCount = $mine ? 0 : $app->evaluations()->where('stage_id', $stageId)->whereNotNull('submitted_at')->count();

        return Inertia::render('Applications/Show', [
            'application' => [
                'id' => $app->id,
                'job_offer_id' => $app->job_offer_id,
                'status' => $app->status,
                'stage_id' => $app->stage_id,
                'stage' => $app->stage?->name,
                'referrer_id' => $app->referrer_id,
                'score' => $app->finalScore(),
                'score_adjust' => $app->score_adjust,
                'score_adjust_reason' => $app->score_adjust_reason,
                'knockout_flagged' => (bool) $app->knockout_flagged,
                'cover_letter' => $app->cover_letter,
                'answers' => $app->answers ?? [],
                'offer_letter' => $app->offer_letter,
                'offer_sent_at' => $app->offer_sent_at?->toIso8601String(),
                'offer_signed_at' => $app->offer_signed_at?->toIso8601String(),
                'offer_signature_name' => $app->offer_signature_name,
                'applied_at' => $app->applied_at?->toIso8601String(),
                'first_response_at' => $app->first_response_at?->toIso8601String(),
            ],
            'candidate' => $app->candidate->only(['id', 'name', 'email', 'phone', 'city', 'years_experience', 'expected_salary', 'skills', 'cv_status']),
            'offer' => [
                'id' => $app->offer->id,
                'title' => $app->offer->title,
                'stages' => $app->offer->stages->map(fn ($stage) => ['id' => $stage->id, 'name' => $stage->name])->values(),
            ],
            'scoreBreakdown' => $app->matchScore?->breakdown,
            'notes' => $app->notes->map(fn ($note) => [
                'id' => $note->id,
                'user' => $note->user?->name,
                'body' => $note->body,
                'created_at' => $note->created_at?->toIso8601String(),
                'attachment_name' => $note->attachment_name,
                'attachment_url' => $note->attachment_path ? URL::temporarySignedRoute('files.note', now()->addMinutes(10), ['id' => $note->id]) : null,
            ])->values(),
            'transitions' => $app->transitions->map(fn ($transition) => [
                'action' => $transition->action,
                'stage' => $transition->toStage?->name,
                'user' => $transition->user?->name,
                'note' => $transition->note,
                'created_at' => $transition->created_at?->toIso8601String(),
            ])->values(),
            'interviews' => $app->interviews->map(fn ($interview) => [
                'id' => $interview->id,
                'title' => $interview->title,
                'status' => $interview->status,
                'mode' => $interview->mode,
                'starts_at' => $interview->starts_at?->toIso8601String(),
                'video_link' => $interview->video_link,
                'slots' => $interview->slots->map(fn ($slot) => ['starts_at' => $slot->starts_at?->toIso8601String(), 'ends_at' => $slot->ends_at?->toIso8601String()])->values(),
            ])->values(),
            'attempts' => $app->attempts->map(fn ($attempt) => [
                'id' => $attempt->id,
                'assessment' => $attempt->assessment?->title,
                'questions' => $attempt->assessment?->questions ?? [],
                'answers' => $attempt->answers ?? [],
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'started_at' => $attempt->started_at?->toIso8601String(),
                'auto_score' => $attempt->auto_score,
                'manual_score' => $attempt->manual_score,
                'max_score' => $attempt->max_score,
            ])->values(),
            'messages' => $app->messages->map(fn ($message) => ['direction' => $message->direction, 'subject' => $message->subject, 'body' => $message->direction === 'in' ? $message->body : null, 'status' => $message->status, 'created_at' => $message->created_at?->toIso8601String()])->values(),
            'mine' => $mine?->only(['scores', 'comment', 'recommendation']),
            'others' => $others->map(fn ($evaluation) => ['user' => $evaluation->user?->name, 'total' => $evaluation->total, 'recommendation' => $evaluation->recommendation, 'comment' => $evaluation->comment])->values(),
            'hiddenCount' => $hiddenCount,
            'scorecard' => $app->stage?->scorecard?->only(['name', 'criteria']),
            'duplicates' => app(DuplicateDetector::class)->suggestionsFor($app->candidate)->map(fn ($candidate) => $candidate->only(['id', 'name', 'email']))->values(),
            'team' => User::where('company_id', app('company')->id)->orderBy('name')->get(['id', 'name']),
            'templates' => MessageTemplate::orderBy('name')->get(['id', 'name', 'kind', 'subject', 'body']),
            'offerTemplate' => MessageTemplate::where('kind', 'offer_letter')->value('body'),
            'reasons' => config('talenthub.rejection_reasons'),
            'tally' => $this->tally($app, $stageId),
            'canRecruit' => $user->hasRole('company_admin', 'recruiter', 'agency'),
            'candidateCvUrl' => $app->candidate->cv_path ? URL::temporarySignedRoute('files.cv', now()->addMinutes(10), ['id' => $app->candidate->id]) : null,
        ]);
    }

    public function move(Request $request, int $id, PipelineService $pipeline)
    {
        $app = Application::findOrFail($id);
        $stage = PipelineStage::findOrFail($request->validate(['stage_id' => 'required|integer'])['stage_id']);

        try {
            $pipeline->enter($app, $stage, $request->user(), $request->input('note'));
        } catch (InvalidArgumentException $e) {
            return $request->expectsJson()
                ? response()->json(['error' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'stage' => $stage->name])
            : back()->with('ok', __('Candidature déplacée vers « :stage ».', ['stage' => $stage->name]));
    }

    public function reject(Request $request, int $id, PipelineService $pipeline)
    {
        $app = Application::findOrFail($id);
        $data = $request->validate([
            'reason' => 'required|in:'.implode(',', array_keys(config('talenthub.rejection_reasons'))),
            'note' => 'nullable|string|max:1000',
        ]);
        abort_unless($app->status === 'active', 422);

        // Un critère éliminatoire n'écarte jamais seul : ce passage exige la validation explicite du recruteur.
        if ($data['reason'] === 'eliminatoire' && ! $app->knockout_flagged) {
            return back()->with('error', __('Aucun critère éliminatoire n\'est signalé sur cette candidature.'));
        }

        $pipeline->reject($app, $data['reason'], $request->user(), $data['note'] ?? null, $request->boolean('notify', true));

        return back()->with('ok', __('Candidature écartée, le motif est conservé.'));
    }

    public function adjust(Request $request, int $id)
    {
        $app = Application::findOrFail($id);
        $data = $request->validate([
            'score_adjust' => 'required|integer|min:-20|max:20',
            'score_adjust_reason' => 'nullable|required_unless:score_adjust,0|string|max:250',
        ]);
        $app->update($data);
        Audit::log('score.adjust', $app, $data);

        return back()->with('ok', __('Correction du score enregistrée.'));
    }

    public function rescore(int $id, ScoreService $scores)
    {
        $scores->compute(Application::findOrFail($id));

        return back()->with('ok', __('Score recalculé.'));
    }

    public function note(Request $request, int $id)
    {
        $app = Application::findOrFail($id);
        $data = $request->validate([
            'body' => 'required|string|max:4000',
            'attachment' => 'nullable|file|max:'.config('talenthub.upload.max_kb').'|mimes:'.implode(',', config('talenthub.upload.extensions')),
        ]);

        $file = $request->file('attachment');
        if ($file && ! Antivirus::clean($file)) {
            return back()->with('error', __('Le fichier a été refusé par l\'analyse antivirus.'));
        }

        // Mentions : "@Prénom" désigne un collègue de l'entreprise.
        $mentions = User::where('company_id', app('company')->id)->get()
            ->filter(fn ($u) => preg_match('/@'.preg_quote(explode(' ', trim($u->name))[0], '/').'\b/iu', $data['body']))
            ->pluck('id')->values()->all();

        $note = Note::create([
            'application_id' => $app->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'mentions' => $mentions,
            'attachment_path' => $file ? SecureStore::put($file, 'notes/'.$app->company_id) : null,
            'attachment_name' => $file?->getClientOriginalName(),
        ]);

        // Les collègues mentionnés reçoivent un e-mail avec le lien de la candidature.
        foreach (User::whereIn('id', $mentions)->where('id', '!=', $request->user()->id)->get() as $mentioned) {
            Mail::raw(__(':who vous a mentionné sur la candidature de :name :', ['who' => $request->user()->name, 'name' => $app->candidate->name])
                ."\n\n".$data['body']."\n\n".route('applications.show', $app->id),
                fn ($m) => $m->to($mentioned->email)->subject(__('Vous avez été mentionné')));
        }

        return back()->with('ok', __('Note ajoutée.'));
    }

    public function message(Request $request, int $id, MessageService $messages)
    {
        $app = Application::with('candidate')->findOrFail($id);
        $data = $request->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|max:5000']);

        $sent = $messages->send($app, $messages->render($data['subject'], $app), $messages->render($data['body'], $app), $request->user());

        return back()->with($sent ? 'ok' : 'error', $sent ? __('Message envoyé.') : __('Ce candidat n\'a pas d\'adresse e-mail exploitable.'));
    }

    public function offerLetter(Request $request, int $id, MessageService $messages)
    {
        $app = Application::findOrFail($id);
        abort_unless($app->status === 'active', 422);
        $data = $request->validate(['offer_letter' => 'required|string|max:8000']);

        $app->update(['offer_letter' => $data['offer_letter'], 'offer_sent_at' => now(), 'offer_signed_at' => null, 'offer_signature_name' => null]);
        $messages->sendKind($app, 'offer', $request->user());
        Audit::log('decision.offer_sent', $app);

        return back()->with('ok', __('Proposition envoyée, le candidat peut la signer en ligne.'));
    }

    /** Décision collégiale : tient compte des évaluations soumises, puis fait avancer vers l'offre ou écarte avec un motif. */
    public function decide(Request $request, int $id, PipelineService $pipeline)
    {
        $app = Application::with('offer.stages')->findOrFail($id);
        abort_unless($app->status === 'active', 422);
        $data = $request->validate([
            'decision' => 'required|in:offer,reject',
            'reason' => 'required_if:decision,reject|nullable|in:'.implode(',', array_keys(config('talenthub.rejection_reasons'))),
            'note' => 'nullable|string|max:1000',
        ]);

        $app->update(['decision' => $data['decision'], 'decision_by' => $request->user()->id, 'decision_at' => now(), 'decision_note' => $data['note'] ?? null]);
        Audit::log('decision.collegial', $app, ['decision' => $data['decision']]);

        if ($data['decision'] === 'offer') {
            $stage = $app->offer->stages->firstWhere('kind', 'offer');
            if ($stage && $stage->id !== $app->stage_id) {
                $pipeline->enter($app, $stage, $request->user(), $data['note'] ?? null);
            }

            return back()->with('ok', __('Décision enregistrée : proposition d\'embauche. Rédigez et envoyez la lettre ci-dessous.'));
        }

        $pipeline->reject($app, $data['reason'], $request->user(), $data['note'] ?? null, $request->boolean('notify', true));

        return back()->with('ok', __('Décision enregistrée : candidature écartée.'));
    }

    public function bulk(Request $request, PipelineService $pipeline)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'integer',
            'action' => 'required|in:move,reject',
            'stage_id' => 'required_if:action,move|nullable|integer',
            'reason' => 'required_if:action,reject|nullable|in:'.implode(',', array_keys(config('talenthub.rejection_reasons'))),
        ]);

        $done = 0;
        foreach (Application::whereIn('id', $data['ids'])->where('status', 'active')->get() as $app) {
            try {
                if ($data['action'] === 'move') {
                    $pipeline->enter($app, PipelineStage::findOrFail($data['stage_id']), $request->user());
                } elseif ($data['reason'] !== 'eliminatoire' || $app->knockout_flagged) {
                    $pipeline->reject($app, $data['reason'], $request->user(), null, true);
                }
                $done++;
            } catch (InvalidArgumentException) {
                // étape d'une autre offre : on ignore cette ligne
            }
        }

        return back()->with('ok', trans_choice('{0} Aucune candidature modifiée.|{1} 1 candidature modifiée.|[2,*] :count candidatures modifiées.', $done, ['count' => $done]));
    }

    /** Synthèse des évaluations soumises de l'étape : recommandations et note moyenne. Visible seulement après sa propre évaluation. */
    private function tally(Application $app, ?int $stageId): array
    {
        $evals = $app->evaluations()->where('stage_id', $stageId)->whereNotNull('submitted_at')->get();

        return [
            'count' => $evals->count(),
            'avg' => $evals->whereNotNull('total')->isEmpty() ? null : round($evals->avg('total'), 2),
            'yes' => $evals->whereIn('recommendation', ['yes', 'strong_yes'])->count(),
            'no' => $evals->whereIn('recommendation', ['no', 'strong_no'])->count(),
        ];
    }
}
