<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\CandidateShare;
use App\Models\Company;
use App\Models\MergeLog;
use App\Services\CandidateMerger;
use App\Services\DuplicateDetector;
use App\Services\PersonalData;
use App\Services\Retention;
use App\Services\SearchIndex;
use App\Services\SkillNormalizer;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CandidateController extends Controller
{
    public function index(Request $request)
    {
        $query = Candidate::visible()->whereNull('anonymized_at')
            ->when($request->filled('q'), function ($q) use ($request) {
                // Recherche plein texte dans l'index dédié, cloisonné par entreprise.
                $ids = app(SearchIndex::class)->search((string) $request->query('q'));
                $ids ? $q->whereIn('id', $ids) : $q->whereRaw('1 = 0');
            })
            ->when($request->filled('city'), fn ($q) => $q->where('city', $request->query('city')))
            ->when($request->filled('skill'), fn ($q) => $q->where('skills', 'like', '%"'.$request->query('skill').'"%'))
            ->when($request->filled('tag'), fn ($q) => $q->where('tags', 'like', '%"'.$request->query('tag').'"%'))
            ->when($request->filled('level'), fn ($q) => match ($request->query('level')) {
                'junior' => $q->where('years_experience', '<', 2),
                'confirme' => $q->whereBetween('years_experience', [2, 5]),
                'senior' => $q->where('years_experience', '>', 5),
                default => $q,
            })
            ->when($request->filled('available_by'), fn ($q) => $q->where(fn ($w) => $w->whereNull('available_from')->orWhere('available_from', '<=', $request->query('available_by'))));

        $candidates = $query->withCount('applications')->latest()->paginate(25)->withQueryString()->through(
            fn (Candidate $candidate) => $candidate->only(['id', 'name', 'email', 'city', 'years_experience', 'skills']) + [
                'applications_count' => $candidate->applications_count,
            ]
        );

        return Inertia::render('Candidates/Index', [
            'candidates' => $candidates,
            'filters' => $request->only(['q', 'city', 'skill', 'tag', 'level', 'available_by']),
        ]);
    }

    public function show(int $id)
    {
        $candidate = Candidate::with(['applications.offer', 'applications.stage'])->findOrFail($id);
        Audit::log('candidate.view', $candidate);

        return Inertia::render('Candidates/Show', [
            'candidate' => $candidate->only(['id', 'name', 'email', 'phone', 'city', 'years_experience', 'expected_salary', 'skills', 'tags', 'consent_at', 'consent_purpose', 'retention_until', 'cv_status']),
            'cvText' => Str::limit((string) $candidate->cv_text, 4000),
            'applications' => $candidate->applications->map(fn ($application) => [
                'id' => $application->id,
                'offer_id' => $application->offer->id,
                'offer_title' => $application->offer->title,
                'applied_at' => $application->applied_at?->toDateString(),
                'stage' => $application->stage?->name,
                'status' => $application->status,
                'score' => $application->finalScore(),
            ])->values(),
            'duplicates' => app(DuplicateDetector::class)->suggestionsFor($candidate)->map(fn ($item) => $item->only(['id', 'name', 'email', 'city']))->values(),
            'merges' => MergeLog::whereNull('undone_at')->where('kept_id', $candidate->id)->latest()->get()->map(fn ($item) => ['id' => $item->id, 'created_at' => $item->created_at?->toIso8601String()])->values(),
            'cvUrl' => $candidate->cv_path ? URL::temporarySignedRoute('files.cv', now()->addMinutes(10), ['id' => $candidate->id]) : null,
            'clients' => app('company')->type === 'agency' ? Company::where('parent_agency_id', app('company')->id)->get(['id', 'name']) : [],
        ]);
    }

    public function update(Request $request, int $id)
    {
        $candidate = Candidate::findOrFail($id);
        $data = $request->validate([
            'tags' => 'nullable|string|max:300',
            'city' => 'nullable|string|max:80',
            'years_experience' => 'nullable|numeric|min:0|max:60',
            'skills' => 'nullable|string|max:1000',
        ]);

        $split = fn ($s) => collect(preg_split('/[,;\n]+/', $s ?? '', -1, PREG_SPLIT_NO_EMPTY))->map(fn ($t) => trim($t))->filter()->unique()->values()->all();
        $candidate->update([
            'tags' => $split($data['tags'] ?? ''),
            'skills' => array_map(fn ($s) => app(SkillNormalizer::class)->canonical($s), $split($data['skills'] ?? '')),
            'city' => $data['city'] ?? null,
            'years_experience' => $data['years_experience'] ?? null,
            'cv_status' => $candidate->cv_status === 'failed' ? 'manual' : $candidate->cv_status,
        ]);

        return back()->with('ok', __('Profil mis à jour. Recalculez le score des candidatures si besoin.'));
    }

    public function merge(Request $request, CandidateMerger $merger)
    {
        $data = $request->validate(['keep_id' => 'required|integer|different:dup_id', 'dup_id' => 'required|integer']);
        $keep = Candidate::findOrFail($data['keep_id']);
        $dup = Candidate::findOrFail($data['dup_id']);
        $merger->merge($keep, $dup, $request->user());

        return redirect()->route('candidates.show', $keep->id)->with('ok', __('Profils fusionnés. La fusion peut être annulée depuis cette page.'));
    }

    public function unmerge(int $logId, CandidateMerger $merger)
    {
        $log = MergeLog::whereNull('undone_at')->findOrFail($logId);
        $merger->undo($log);

        return back()->with('ok', __('Fusion annulée, l\'historique est restauré.'));
    }

    public function export(int $id)
    {
        $candidate = Candidate::with('applications.offer', 'applications.messages', 'applications.transitions')->findOrFail($id);
        Audit::log('candidate.export', $candidate);

        return response()->streamDownload(
            fn () => print json_encode(PersonalData::export($candidate), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'candidat-'.$candidate->id.'.json',
            ['Content-Type' => 'application/json']
        );
    }

    public function anonymize(int $id, Retention $retention)
    {
        $candidate = Candidate::findOrFail($id);
        $retention->anonymize($candidate);

        return redirect()->route('candidates.index')->with('ok', __('Données personnelles supprimées. Les statistiques agrégées sont conservées.'));
    }

    /** Un cabinet propose un candidat à un client : rien n'est copié avant le consentement explicite du candidat. */
    public function share(Request $request, int $id)
    {
        $company = app('company');
        abort_unless($company->type === 'agency', 403);
        $candidate = Candidate::findOrFail($id);
        $target = Company::where('id', $request->validate(['to_company_id' => 'required|integer'])['to_company_id'])
            ->where('parent_agency_id', $company->id)->firstOrFail();

        if (! $candidate->email) {
            return back()->with('error', __('Ce candidat n\'a pas d\'adresse e-mail pour recueillir son accord.'));
        }

        $share = CandidateShare::create([
            'candidate_id' => $candidate->id,
            'to_company_id' => $target->id,
            'token' => Str::random(48),
            'requested_by' => $request->user()->id,
        ]);
        Audit::log('candidate.share_requested', $candidate, ['to' => $target->name]);

        $link = route('share.show', $share->token);
        Mail::raw(__("Bonjour :name,\n\n:agency souhaite transmettre votre profil à :client. Rien n'est partagé sans votre accord.\nVous pouvez accepter ou refuser ici : :link\n", ['name' => $candidate->name, 'agency' => $company->name, 'client' => $target->name, 'link' => $link]),
            fn ($m) => $m->to($candidate->email)->subject(__('Votre accord est demandé pour partager votre profil')));

        return back()->with('ok', __('Demande de consentement envoyée au candidat.'));
    }
}
