<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Support\Collection;
use Inertia\Inertia;

/**
 * Contrôle d'équité : le score n'utilise jamais de critère sensible. Ce rapport compare, sur des données agrégées
 * et déclaratives, la répartition des scores entre groupes, pour détecter un biais indirect éventuel.
 */
class FairnessController extends Controller
{
    private const MIN_GROUP = 5;

    public function index()
    {
        $apps = Application::with('candidate:id,equity_group')->whereNotNull('score')->get(['id', 'job_offer_id', 'candidate_id', 'score', 'status']);

        // Pour chaque offre, les candidatures du premier tiers du classement.
        $topThird = collect();
        foreach ($apps->groupBy('job_offer_id') as $group) {
            $sorted = $group->sortByDesc('score')->values();
            $cut = max(1, (int) ceil($sorted->count() / 3));
            $topThird = $topThird->merge($sorted->take($cut)->pluck('id'));
        }

        $rows = $apps->filter(fn ($a) => filled($a->candidate?->equity_group))
            ->groupBy(fn ($a) => $a->candidate->equity_group)
            ->map(fn (Collection $g, $label) => [
                'label' => $label,
                'n' => $g->count(),
                'visible' => $g->count() >= self::MIN_GROUP,
                'avg' => round($g->avg('score'), 1),
                'top_third' => round($g->filter(fn ($a) => $topThird->contains($a->id))->count() / $g->count() * 100),
            ])->sortBy('label')->values();

        return Inertia::render('Workspace/Resources', ['type' => 'fairness', 'rows' => $rows, 'min' => self::MIN_GROUP, 'total' => $apps->count()]);
    }
}
