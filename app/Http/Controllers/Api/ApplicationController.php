<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\PipelineStage;
use App\Services\PipelineService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $sort = ltrim($request->query('sort', '-score'), '-');
        $direction = str_starts_with($request->query('sort', '-score'), '-') ? 'desc' : 'asc';
        abort_unless(in_array($sort, ['score', 'applied_at'], true), 422, 'Tri non pris en charge.');

        return Application::with('candidate:id,name,city')
            ->when($request->query('offer_id'), fn ($q, $v) => $q->where('job_offer_id', $v))
            ->when($request->query('stage_id'), fn ($q, $v) => $q->where('stage_id', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('min_score'), fn ($q, $v) => $q->where('score', '>=', (float) $v))
            ->orderBy($sort, $direction)
            ->paginate(min(100, (int) $request->query('per_page', 20)))
            ->through(fn (Application $a) => $this->present($a));
    }

    public function show(int $id)
    {
        return ['data' => $this->present(Application::with('candidate:id,name,city', 'matchScore')->findOrFail($id), true)];
    }

    public function move(Request $request, int $id, PipelineService $pipeline)
    {
        $app = Application::findOrFail($id);
        $stage = PipelineStage::findOrFail($request->validate(['stage_id' => 'required|integer'])['stage_id']);

        try {
            $pipeline->enter($app, $stage, $request->user());
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => ['code' => 'invalid_move', 'message' => $e->getMessage()]], 422);
        }

        return ['data' => $this->present($app->fresh('candidate'))];
    }

    private function present(Application $a, bool $full = false): array
    {
        return array_filter([
            'id' => $a->id, 'offer_id' => $a->job_offer_id, 'stage_id' => $a->stage_id, 'status' => $a->status,
            'source' => $a->source, 'score' => $a->finalScore(), 'knockout_flagged' => $a->knockout_flagged,
            'applied_at' => $a->applied_at?->toIso8601String(),
            'candidate' => $a->candidate ? ['id' => $a->candidate->id, 'name' => $a->candidate->name, 'city' => $a->candidate->city] : null,
            'score_detail' => $full ? $a->matchScore?->breakdown : null,
        ], fn ($v) => $v !== null);
    }
}
