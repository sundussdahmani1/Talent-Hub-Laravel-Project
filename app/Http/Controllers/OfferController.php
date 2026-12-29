<?php

namespace App\Http\Controllers;

use App\Jobs\IndexCandidate;
use App\Jobs\PushOfferToBoards;
use App\Models\Assessment;
use App\Models\Criterion;
use App\Models\JobOffer;
use App\Models\MessageTemplate;
use App\Models\Scorecard;
use App\Services\PipelineService;
use App\Services\Quota;
use App\Services\SkillNormalizer;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $offers = JobOffer::withCount([
            'applications as active_count' => fn ($q) => $q->where('status', 'active'),
            'applications as total_count',
        ])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when(! $status, fn ($q) => $q->where('status', '!=', 'archived'))
            ->latest()->paginate(20)->withQueryString();

        return Inertia::render('Offers/Index', compact('offers', 'status'));
    }

    public function create()
    {
        return Inertia::render('Offers/Form', [
            'isEdit' => false,
            'offer' => ['contract_type' => 'CDI', 'skills' => [], 'screening_questions' => [], 'budget_spent' => 0],
            'criteria' => [],
            'stages' => [],
            'scorecards' => [],
            'assessments' => [],
            'templates' => [],
            'contractTypes' => config('talenthub.contract_types'),
            'cities' => config('talenthub.cities'),
        ]);
    }

    public function store(Request $request, PipelineService $pipeline)
    {
        if (! Quota::allows(app('company'), 'offers')) {
            return back()->withInput()->with('error', __('Votre plan a atteint sa limite d\'offres actives. Clôturez une offre ou changez de plan.'));
        }

        $data = $this->validated($request);
        $offer = JobOffer::create($data['offer'] + [
            'slug' => $this->uniqueSlug($data['offer']['title']),
            'owner_id' => $request->user()->id,
            'status' => 'draft',
        ]);
        $this->syncCriteria($offer, $data['criteria']);
        $pipeline->createStagesFor($offer);

        return redirect()->route('offers.show', $offer->id)->with('ok', __('Offre créée en brouillon.'));
    }

    public function show(int $id)
    {
        $offer = JobOffer::with(['criteria', 'stages', 'owner'])->findOrFail($id);
        $stageCounts = $offer->applications()->where('status', 'active')->selectRaw('stage_id, count(*) as n')->groupBy('stage_id')->pluck('n', 'stage_id');

        $user = request()->user();

        return Inertia::render('Offers/Show', [
            'offer' => $offer->only(['id', 'title', 'slug', 'description', 'location', 'remote', 'contract_type', 'status', 'salary_min', 'salary_max', 'min_experience', 'skills', 'screening_questions', 'closes_at', 'budget_spent']),
            'criteria' => $offer->criteria->map(fn (Criterion $criterion) => $criterion->only(['id', 'label', 'kind', 'weight']))->values(),
            'stages' => $offer->stages->map(fn ($stage) => ['id' => $stage->id, 'name' => $stage->name, 'count' => (int) ($stageCounts[$stage->id] ?? 0)])->values(),
            'companySlug' => app('company')->slug,
            'approvalMode' => app('company')->approval_mode,
            'canPublish' => $user->hasRole('company_admin', 'recruiter', 'agency'),
            'isAdmin' => $user->hasRole('company_admin'),
            'sources' => collect(config('talenthub.sources'))->only(['rekrute', 'emploi_ma', 'linkedin', 'cooptation']),
        ]);
    }

    public function edit(int $id)
    {
        $offer = JobOffer::with(['criteria', 'stages'])->findOrFail($id);
        $scorecards = Scorecard::orderBy('name')->get();
        $assessments = Assessment::orderBy('title')->get();
        $templates = MessageTemplate::orderBy('name')->get();

        return Inertia::render('Offers/Form', [
            'isEdit' => true,
            'offer' => $offer->only(['id', 'title', 'description', 'location', 'remote', 'contract_type', 'salary_min', 'salary_max', 'min_experience', 'skills', 'screening_questions', 'closes_at', 'budget_spent']),
            'criteria' => $offer->criteria->map(fn (Criterion $criterion) => $criterion->only(['id', 'label', 'kind', 'weight']))->values(),
            'stages' => $offer->stages->map(fn ($stage) => $stage->only(['id', 'name', 'kind', 'position', 'scorecard_id', 'assessment_id', 'auto_template_id', 'auto_advance_score']))->values(),
            'scorecards' => $scorecards->map(fn ($item) => $item->only(['id', 'name']))->values(),
            'assessments' => $assessments->map(fn ($item) => $item->only(['id', 'title']))->values(),
            'templates' => $templates->map(fn ($item) => $item->only(['id', 'name']))->values(),
            'contractTypes' => config('talenthub.contract_types'),
            'cities' => config('talenthub.cities'),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $offer = JobOffer::findOrFail($id);
        $data = $this->validated($request);
        $offer->update($data['offer']);
        $this->syncCriteria($offer, $data['criteria']);
        $offer->applications()->select('candidate_id')->distinct()->pluck('candidate_id')->each(fn ($candidateId) => IndexCandidate::dispatch((int) $candidateId));
        Audit::log('offer.update', $offer);

        return redirect()->route('offers.show', $offer->id)->with('ok', __('Offre enregistrée.'));
    }

    /**
     * Circuit d'approbation configurable par entreprise (réglage "approval_mode") :
     * optional : le recruteur publie directement, le responsable demande une validation ;
     * required : toute offre est validée par un administrateur avant publication ;
     * budget   : demande, puis validation budgétaire par un administrateur, puis publication.
     */
    public function status(Request $request, int $id)
    {
        $offer = JobOffer::findOrFail($id);
        $user = $request->user();
        $mode = app('company')->approval_mode;
        $action = $request->validate(['action' => 'required|in:request_approval,approve_budget,approve,publish,close,reopen,archive'])['action'];
        $isAdmin = $user->hasRole('company_admin');
        $canPublish = $user->hasRole('company_admin', 'recruiter', 'agency');
        $publishes = false;

        switch ($action) {
            case 'request_approval':
                abort_unless($offer->status === 'draft', 422);
                $offer->update(['status' => 'pending_approval', 'approval_requested_at' => now()]);
                $msg = __('Demande de validation envoyée.');
                break;
            case 'approve_budget':
                abort_unless($isAdmin && $mode === 'budget' && $offer->status === 'pending_approval', 403);
                $offer->update(['status' => 'approved', 'budget_approved_at' => now(), 'budget_approved_by' => $user->id]);
                $msg = __('Budget validé. L\'offre peut être publiée.');
                break;
            case 'approve':
                $allowed = $mode === 'optional' ? $canPublish : $isAdmin;
                abort_unless($allowed && $mode !== 'budget' && $offer->status === 'pending_approval', 403);
                $offer->update(['status' => 'published', 'approved_by' => $user->id, 'published_at' => $offer->published_at ?? now()]);
                $publishes = true;
                $msg = __('Offre validée et publiée.');
                break;
            case 'publish':
                $fromDraft = $offer->status === 'draft' && $mode === 'optional';
                $fromApproved = $offer->status === 'approved';
                abort_unless($canPublish && ($fromDraft || $fromApproved || $offer->status === 'closed'), 403);
                $offer->update(['status' => 'published', 'published_at' => $offer->published_at ?? now()]);
                $publishes = true;
                $msg = __('Offre publiée sur le site carrière.');
                break;
            case 'reopen':
                abort_unless($canPublish, 403);
                $offer->update(['status' => 'published', 'closes_at' => null]);
                $publishes = true;
                $msg = __('Offre republiée.');
                break;
            case 'close':
                $offer->update(['status' => 'closed']);
                $msg = __('Offre clôturée.');
                break;
            default:
                $offer->update(['status' => 'archived']);
                $msg = __('Offre archivée.');
        }
        Audit::log('offer.'.$action, $offer);

        if ($publishes) {
            PushOfferToBoards::dispatch($offer->id, 'offer.published');
        } elseif (in_array($action, ['close', 'archive'], true)) {
            PushOfferToBoards::dispatch($offer->id, 'offer.closed');
        }

        return back()->with('ok', $msg);
    }

    public function duplicate(int $id, PipelineService $pipeline)
    {
        $source = JobOffer::with('criteria')->findOrFail($id);
        if (! Quota::allows(app('company'), 'offers')) {
            return back()->with('error', __('Votre plan a atteint sa limite d\'offres actives.'));
        }

        $copy = $source->replicate(['published_at', 'approved_by', 'approval_requested_at', 'closes_at']);
        $copy->fill([
            'title' => $source->title.' (copie)',
            'slug' => $this->uniqueSlug($source->title.' copie'),
            'status' => 'draft',
            'budget_spent' => 0,
            'owner_id' => auth()->id(),
        ])->save();

        foreach ($source->criteria as $c) {
            Criterion::create($c->only(['label', 'kind', 'skill', 'weight']) + ['job_offer_id' => $copy->id]);
        }
        $pipeline->createStagesFor($copy);

        return redirect()->route('offers.edit', $copy->id)->with('ok', __('Copie créée en brouillon.'));
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:20000',
            'location' => 'nullable|string|max:120',
            'remote' => 'sometimes|boolean',
            'contract_type' => 'required|in:'.implode(',', config('talenthub.contract_types')),
            'salary_min' => 'nullable|integer|min:0',
            'salary_max' => 'nullable|integer|min:0|gte:salary_min',
            'min_experience' => 'nullable|integer|min:0|max:40',
            'skills' => 'nullable|string|max:1000',
            'screening_questions' => 'nullable|string|max:3000',
            'closes_at' => 'nullable|date|after:today',
            'budget_spent' => 'nullable|integer|min:0',
            'criteria' => 'nullable|array|max:20',
            'criteria.*.label' => 'nullable|string|max:120',
            'criteria.*.kind' => 'nullable|in:weighted,knockout',
            'criteria.*.weight' => 'nullable|integer|min:1|max:10',
        ]);

        $normalizer = app(SkillNormalizer::class);
        $skills = collect(preg_split('/[,;\n]+/', $v['skills'] ?? '', -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($s) => $normalizer->canonical(trim($s)))->unique()->values()->all();
        $questions = collect(preg_split('/\R/', $v['screening_questions'] ?? '', -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($q) => trim($q))->filter()->values()->all();

        return [
            'offer' => [
                'title' => $v['title'],
                'description' => $v['description'],
                'location' => $v['location'] ?? null,
                'remote' => $request->boolean('remote'),
                'contract_type' => $v['contract_type'],
                'salary_min' => $v['salary_min'] ?? null,
                'salary_max' => $v['salary_max'] ?? null,
                'min_experience' => $v['min_experience'] ?? null,
                'skills' => $skills,
                'screening_questions' => $questions,
                'closes_at' => $v['closes_at'] ?? null,
                'budget_spent' => $v['budget_spent'] ?? 0,
            ],
            'criteria' => collect($v['criteria'] ?? [])->filter(fn ($c) => filled($c['label'] ?? null))->values()->all(),
        ];
    }

    private function syncCriteria(JobOffer $offer, array $rows): void
    {
        $normalizer = app(SkillNormalizer::class);
        $offer->criteria()->delete();
        foreach ($rows as $row) {
            Criterion::create([
                'job_offer_id' => $offer->id,
                'label' => trim($row['label']),
                'kind' => $row['kind'] ?? 'weighted',
                'skill' => $normalizer->canonical(trim($row['label'])),
                'weight' => $row['weight'] ?? 5,
            ]);
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'offre';
        $slug = $base;
        for ($i = 2; JobOffer::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
