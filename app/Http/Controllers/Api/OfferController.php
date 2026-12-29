<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\PipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        $sort = ltrim($request->query('sort', '-created_at'), '-');
        $direction = str_starts_with($request->query('sort', '-created_at'), '-') ? 'desc' : 'asc';
        abort_unless(in_array($sort, ['created_at', 'title', 'published_at', 'closes_at'], true), 422, 'Tri non pris en charge.');

        return JobOffer::query()
            ->when($request->query('filter.status') ?? $request->input('filter.status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy($sort, $direction)
            ->paginate(min(100, (int) $request->query('per_page', 20)))
            ->through(fn (JobOffer $o) => $this->present($o));
    }

    public function show(int $id)
    {
        return ['data' => $this->present(JobOffer::with('criteria')->findOrFail($id), true)];
    }

    public function store(Request $request, PipelineService $pipeline)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'description' => 'required|string|max:20000',
            'location' => 'nullable|string|max:120',
            'contract_type' => 'required|in:'.implode(',', config('talenthub.contract_types')),
            'salary_min' => 'nullable|integer|min:0',
            'salary_max' => 'nullable|integer|min:0',
            'skills' => 'nullable|array',
        ]);

        $slug = Str::slug($data['title']) ?: 'offre';
        for ($i = 2; JobOffer::where('slug', $slug)->exists(); $i++) {
            $slug = Str::slug($data['title']).'-'.$i;
        }

        $offer = JobOffer::create($data + ['slug' => $slug, 'status' => 'draft', 'owner_id' => $request->user()->id]);
        $pipeline->createStagesFor($offer);

        return response()->json(['data' => $this->present($offer)], 201);
    }

    private function present(JobOffer $o, bool $full = false): array
    {
        return array_filter([
            'id' => $o->id, 'title' => $o->title, 'status' => $o->status, 'location' => $o->location,
            'contract_type' => $o->contract_type, 'skills' => $o->skills,
            'published_at' => $o->published_at?->toIso8601String(), 'closes_at' => $o->closes_at?->toDateString(),
            'description' => $full ? $o->description : null,
            'criteria' => $full ? $o->criteria->map(fn ($c) => $c->only(['label', 'kind', 'weight']))->all() : null,
        ], fn ($v) => $v !== null);
    }
}
