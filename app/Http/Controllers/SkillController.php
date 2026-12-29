<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Référentiel de compétences : socle commun en lecture, et compétences propres à l'entreprise modifiables. */
class SkillController extends Controller
{
    public function index()
    {
        $companyId = app('company')->id;

        return Inertia::render('Workspace/Resources', [
            'type' => 'skills',
            'own' => Skill::where('company_id', $companyId)->orderBy('name')->get(['id', 'name', 'category', 'synonyms']),
            'common' => Skill::whereNull('company_id')->orderBy('category')->orderBy('name')->get(['id', 'name', 'category', 'synonyms']),
        ]);
    }

    public function store(Request $request)
    {
        Skill::create($this->data($request) + ['company_id' => app('company')->id]);

        return back()->with('ok', __('Compétence ajoutée.'));
    }

    public function update(Request $request, int $id)
    {
        Skill::where('company_id', app('company')->id)->findOrFail($id)->update($this->data($request, $id));

        return back()->with('ok', __('Compétence enregistrée.'));
    }

    public function destroy(int $id)
    {
        Skill::where('company_id', app('company')->id)->findOrFail($id)->delete();

        return back()->with('ok', __('Compétence supprimée.'));
    }

    private function data(Request $request, ?int $ignore = null): array
    {
        $v = $request->validate([
            'name' => 'required|string|max:80',
            'category' => 'nullable|string|max:60',
            'synonyms' => 'nullable|string|max:500',
        ]);

        return [
            'name' => trim($v['name']),
            'category' => $v['category'] ?? null,
            'synonyms' => collect(preg_split('/[,;\n]+/', $v['synonyms'] ?? '', -1, PREG_SPLIT_NO_EMPTY))->map(fn ($s) => trim($s))->filter()->unique()->values()->all(),
        ];
    }
}
