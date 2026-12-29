<?php

namespace App\Http\Controllers;

use App\Models\Scorecard;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScorecardController extends Controller
{
    public function index()
    {
        return Inertia::render('Workspace/Resources', [
            'type' => 'scorecards',
            'scorecards' => Scorecard::orderBy('name')->get(['id', 'name', 'criteria']),
        ]);
    }

    public function store(Request $request)
    {
        Scorecard::create($this->data($request));

        return back()->with('ok', __('Grille ajoutée.'));
    }

    public function update(Request $request, int $id)
    {
        Scorecard::findOrFail($id)->update($this->data($request));

        return back()->with('ok', __('Grille enregistrée.'));
    }

    public function destroy(int $id)
    {
        Scorecard::findOrFail($id)->delete();

        return back()->with('ok', __('Grille supprimée.'));
    }

    /** Une ligne par critère, au format "Libellé | poids". */
    private function data(Request $request): array
    {
        $v = $request->validate(['name' => 'required|string|max:120', 'criteria' => 'required|string|max:2000']);
        $criteria = collect(preg_split('/\R/', $v['criteria'], -1, PREG_SPLIT_NO_EMPTY))->map(function ($line) {
            [$label, $weight] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '1');

            return ['label' => $label, 'weight' => max(1, min(5, (int) $weight ?: 1))];
        })->filter(fn ($c) => $c['label'] !== '')->values()->all();

        return ['name' => $v['name'], 'criteria' => $criteria];
    }
}
