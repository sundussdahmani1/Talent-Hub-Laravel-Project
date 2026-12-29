<?php

namespace App\Http\Controllers\Public;

use App\Contracts\SignatureProvider;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessApplication;
use App\Jobs\PublishInterviewToCalendars;
use App\Models\Application;
use App\Models\AssessmentAttempt;
use App\Models\Interview;
use App\Models\JobOffer;
use App\Models\Message;
use App\Models\User;
use App\Services\DuplicateDetector;
use App\Services\Matching\MatchEngine;
use App\Services\MessageService;
use App\Services\PersonalData;
use App\Services\PipelineService;
use App\Services\Retention;
use App\Services\Scheduling\IcsBuilder;
use App\Services\Scheduling\SlotFinder;
use App\Services\SkillNormalizer;
use App\Support\Antivirus;
use App\Support\Audit;
use App\Support\SecureStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    private function app(Request $request): Application
    {
        return $request->attributes->get('application');
    }

    public function show(Request $request)
    {
        $app = $this->app($request)->load(['candidate', 'offer', 'stage', 'attempts.assessment', 'interviews.slots']);
        $stages = $app->offer->stages()->get();

        return view('portal.show', [
            'recommended' => $this->recommendations($app),
            'app' => $app,
            'stages' => $stages,
            'proposed' => $app->interviews->where('status', 'proposed'),
            'confirmed' => $app->interviews->where('status', 'confirmed'),
            'pendingTests' => $app->attempts->whereNull('submitted_at'),
        ]);
    }

    /** Le candidat choisit un créneau : la disponibilité de tous les intervenants obligatoires est revérifiée à cet instant. */
    public function chooseSlot(Request $request, SlotFinder $finder, MessageService $messages)
    {
        $app = $this->app($request);
        $data = $request->validate(['interview_id' => 'required|integer', 'slot_id' => 'required|integer']);
        $interview = Interview::where('application_id', $app->id)->where('status', 'proposed')->findOrFail($data['interview_id']);
        $slot = $interview->slots()->findOrFail($data['slot_id']);
        $tz = app('company')->timezone;

        $confirmed = DB::transaction(function () use ($interview, $slot, $finder, $tz) {
            $userIds = $interview->participants()->where('required', true)->pluck('user_id');
            // Verrou sur les intervenants : deux candidats ne peuvent pas confirmer le même créneau en même temps.
            $required = User::with('availabilities')->whereIn('id', $userIds)->lockForUpdate()->get();

            if (! $finder->isFree($required, $slot->starts_at, $slot->ends_at, $tz, $interview->id)) {
                $slot->delete();

                return false;
            }

            $interview->update([
                'status' => 'confirmed',
                'starts_at' => $slot->starts_at,
                'ends_at' => $slot->ends_at,
                'confirmed_at' => now(),
                'video_link' => $interview->mode === 'video' ? ($interview->video_link ?: 'https://meet.jit.si/TalentHub-'.Str::random(16)) : null,
            ]);
            $interview->slots()->delete();

            return true;
        });

        if (! $confirmed) {
            return back()->with('error', __('Ce créneau vient d\'être pris. Choisissez-en un autre, ou patientez : de nouveaux créneaux seront proposés.'));
        }

        $interview->refresh();
        $when = local_time($interview->starts_at, 'l j F Y, H:i');
        $where = $interview->video_link ? __('Lien de visioconférence : :link', ['link' => $interview->video_link]) : __('Entretien sur place.');
        $messages->send($app, __('Entretien confirmé : :when', ['when' => $when]), __("Bonjour :name,\n\nVotre entretien est confirmé le :when (fuseau :tz).\n:where\n\nVous pouvez l'ajouter à votre agenda depuis votre espace : :link", [
            'name' => $app->candidate->name, 'when' => $when, 'tz' => $tz, 'where' => $where, 'link' => route('portal.show', $app->tracking_token),
        ]));
        Audit::log('interview.confirmed', $interview);
        PublishInterviewToCalendars::dispatch($interview->id, 'publish');

        return back()->with('ok', __('Entretien confirmé. Un e-mail de confirmation vous a été envoyé.'));
    }

    public function ics(Request $request, IcsBuilder $builder)
    {
        $app = $this->app($request);
        $interviews = $app->interviews()->where('status', 'confirmed')->get();

        return response($builder->build($interviews, 'Entretien'), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="entretien.ics"',
        ]);
    }

    public function test(Request $request, int $attemptId)
    {
        $app = $this->app($request);
        $attempt = AssessmentAttempt::where('application_id', $app->id)->with('assessment')->findOrFail($attemptId);
        $remaining = null;

        if ($attempt->started_at && ! $attempt->submitted_at) {
            $remaining = (int) max(0, $attempt->started_at->copy()->addMinutes($attempt->assessment->duration_minutes)->diffInSeconds(now(), false) * -1);
        }

        return view('portal.test', compact('app', 'attempt', 'remaining'));
    }

    public function startTest(Request $request, int $attemptId)
    {
        $attempt = AssessmentAttempt::where('application_id', $this->app($request)->id)->whereNull('submitted_at')->findOrFail($attemptId);
        $attempt->started_at ??= now();
        $attempt->save();

        return redirect()->route('portal.test', [$request->route('token'), $attempt->id]);
    }

    public function submitTest(Request $request, int $attemptId)
    {
        $attempt = AssessmentAttempt::where('application_id', $this->app($request)->id)->whereNull('submitted_at')->with('assessment')->findOrFail($attemptId);
        abort_unless($attempt->started_at, 422);

        $answers = (array) $request->input('answers', []);
        $deadline = $attempt->started_at->copy()->addMinutes($attempt->assessment->duration_minutes)->addSeconds(30);
        $onTime = now()->lessThanOrEqualTo($deadline);

        $auto = 0;
        $max = 0;
        foreach ($attempt->assessment->questions as $i => $q) {
            $max += $q['points'];
            if ($q['type'] === 'qcm' && $onTime) {
                $given = array_map('intval', (array) ($answers[$i] ?? []));
                sort($given);
                $expected = $q['correct'];
                sort($expected);
                if ($given === $expected && $expected !== []) {
                    $auto += $q['points'];
                }
            }
        }

        $attempt->update(['answers' => $answers, 'submitted_at' => now(), 'auto_score' => $auto, 'max_score' => $max]);

        return redirect()->route('portal.show', $request->route('token'))
            ->with($onTime ? 'ok' : 'error', $onTime ? __('Test envoyé, merci.') : __('Le temps était écoulé : vos réponses sont enregistrées mais non notées automatiquement.'));
    }

    public function signOffer(Request $request, SignatureProvider $signature)
    {
        $app = $this->app($request);
        abort_unless($app->offer_sent_at && ! $app->offer_signed_at, 422);
        $data = $request->validate(['signature' => 'required|string|max:120', 'accept' => 'accepted']);

        $signature->sign($app, $data['signature'], substr(hash('sha256', (string) $request->ip()), 0, 16));

        return back()->with('ok', __('Merci, votre signature est enregistrée.'));
    }

    public function withdraw(Request $request, PipelineService $pipeline)
    {
        $app = $this->app($request);
        abort_unless($app->status === 'active', 422);
        $pipeline->withdraw($app);

        return back()->with('ok', __('Votre candidature a été retirée.'));
    }

    public function exportData(Request $request)
    {
        $candidate = $this->app($request)->candidate;

        return response()->streamDownload(
            fn () => print json_encode(PersonalData::export($candidate), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'mes-donnees.json',
            ['Content-Type' => 'application/json']
        );
    }

    public function erase(Request $request, Retention $retention)
    {
        $request->validate(['confirm' => 'accepted']);
        $retention->anonymize($this->app($request)->candidate);

        return redirect()->route('home')->with('ok', __('Vos données personnelles ont été supprimées.'));
    }

    /** Offres de la même entreprise qui correspondent bien au profil du candidat (hors celles où il a déjà postulé). */
    private function recommendations(Application $app): array
    {
        if ($app->candidate->anonymized_at) {
            return [];
        }
        $applied = Application::where('candidate_id', $app->candidate_id)->pluck('job_offer_id');
        $engine = app(MatchEngine::class);

        return JobOffer::published()->with('criteria')->whereNotIn('id', $applied)->limit(30)->get()
            ->map(fn ($o) => ['offer' => $o, 'score' => $engine->score($o, $app->candidate)['total']])
            ->filter(fn ($r) => $r['score'] >= 50)->sortByDesc('score')->take(3)->values()->all();
    }

    /** Messagerie : le candidat écrit à l'équipe de recrutement, qui voit le message dans la candidature. */
    public function message(Request $request)
    {
        $app = $this->app($request)->load('candidate', 'offer.owner');
        abort_unless($app->candidate->email, 422);
        $data = $request->validate(['body' => 'required|string|max:3000']);

        Message::create([
            'application_id' => $app->id,
            'candidate_id' => $app->candidate_id,
            'direction' => 'in',
            'to_email' => $app->offer->company->mail_from ?: (string) config('mail.from.address'),
            'subject' => __('Message du candidat'),
            'body' => $data['body'],
            'status' => 'received',
            'sent_at' => now(),
        ]);

        if ($owner = $app->offer->owner) {
            Mail::raw(__(':name a écrit sur la candidature au poste de :job :', ['name' => $app->candidate->name, 'job' => $app->offer->title])."\n\n".$data['body']."\n\n".route('applications.show', $app->id),
                fn ($m) => $m->to($owner->email)->subject(__('Nouveau message de candidat')));
        }

        return back()->with('ok', __('Message envoyé à l\'équipe de recrutement.'));
    }

    /** Profil : le candidat corrige ses informations et peut remplacer son CV, ce qui relance l'analyse et le score. */
    public function profile(Request $request)
    {
        $app = $this->app($request)->load('candidate');
        abort_if($app->candidate->anonymized_at, 404);
        $data = $request->validate([
            'phone' => 'nullable|string|max:30',
            'city' => 'nullable|string|max:80',
            'years_experience' => 'nullable|numeric|min:0|max:60',
            'expected_salary' => 'nullable|integer|min:0',
            'skills' => 'nullable|string|max:1000',
            'cv' => 'nullable|file|max:'.config('talenthub.upload.max_kb').'|mimes:'.implode(',', config('talenthub.upload.extensions')),
        ]);

        $candidate = $app->candidate;
        $normalizer = app(SkillNormalizer::class);
        $skills = collect(preg_split('/[,;\n]+/', $data['skills'] ?? '', -1, PREG_SPLIT_NO_EMPTY))->map(fn ($s) => $normalizer->canonical(trim($s)))->filter()->unique()->values()->all();

        $candidate->fill([
            'phone' => $data['phone'] ?? null,
            'phone_norm' => DuplicateDetector::normalizePhone($data['phone'] ?? null),
            'city' => $data['city'] ?? null,
            'years_experience' => $data['years_experience'] ?? null,
            'expected_salary' => $data['expected_salary'] ?? null,
            'skills' => $skills ?: $candidate->skills,
        ]);

        if ($file = $request->file('cv')) {
            if (! Antivirus::clean($file)) {
                return back()->withErrors(['cv' => __('Ce fichier a été refusé par l\'analyse antivirus.')]);
            }
            SecureStore::delete($candidate->cv_path);
            $candidate->cv_path = SecureStore::put($file, 'cv/'.$candidate->company_id);
            $candidate->cv_ext = strtolower($file->getClientOriginalExtension());
            $candidate->cv_status = 'none';
            $candidate->cv_text = null;
        }
        $candidate->save();
        ProcessApplication::dispatch($app->id);

        return back()->with('ok', __('Votre profil est à jour.'));
    }
}
