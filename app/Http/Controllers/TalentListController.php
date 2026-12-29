<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\TalentList;
use App\Services\MessageService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Viviers de talents : listes de candidats à garder au chaud, avec relances groupées. */
class TalentListController extends Controller
{
    public function index()
    {
        return Inertia::render('Workspace/Resources', [
            'type' => 'lists',
            'lists' => TalentList::withCount('candidates')->with('candidates:id,name,email,city')->orderBy('name')->get()
                ->map(fn (TalentList $list) => [
                    'id' => $list->id,
                    'name' => $list->name,
                    'candidates_count' => $list->candidates_count,
                    'last_nurtured_at' => $list->last_nurtured_at?->toIso8601String(),
                    'candidates' => $list->candidates->map(fn (Candidate $candidate) => $candidate->only(['id', 'name', 'email', 'city'])),
                ]),
        ]);
    }

    public function store(Request $request)
    {
        $list = TalentList::create($request->validate(['name' => 'required|string|max:120']));

        return redirect()->route('lists.index')->with('ok', __('Vivier « :name » créé.', ['name' => $list->name]));
    }

    public function destroy(int $id)
    {
        TalentList::findOrFail($id)->delete();

        return redirect()->route('lists.index')->with('ok', __('Vivier supprimé.'));
    }

    /** Ajoute des candidats cochés dans la liste (existante ou nouvelle). */
    public function add(Request $request)
    {
        $data = $request->validate([
            'candidate_ids' => 'required|array|min:1|max:500',
            'candidate_ids.*' => 'integer',
            'list_id' => 'nullable|integer',
            'new_name' => 'nullable|string|max:120',
        ]);

        $list = filled($data['new_name'] ?? null) ? TalentList::create(['name' => $data['new_name']]) : TalentList::findOrFail($data['list_id'] ?? 0);
        $ids = Candidate::visible()->whereNull('anonymized_at')->whereIn('id', $data['candidate_ids'])->pluck('id');
        $list->candidates()->syncWithoutDetaching($ids->all());

        return back()->with('ok', trans_choice('{1} 1 candidat ajouté au vivier « :name ».|[2,*] :count candidats ajoutés au vivier « :name ».', $ids->count(), ['count' => $ids->count(), 'name' => $list->name]));
    }

    public function remove(int $id, int $candidateId)
    {
        TalentList::findOrFail($id)->candidates()->detach($candidateId);

        return back()->with('ok', __('Candidat retiré du vivier.'));
    }

    /** Relance : un message à tous les membres joignables du vivier. Les profils anonymisés sont exclus. */
    public function nurture(Request $request, int $id, MessageService $messages)
    {
        $list = TalentList::with('candidates')->findOrFail($id);
        $data = $request->validate(['subject' => 'required|string|max:200', 'body' => 'required|string|max:5000']);

        $sent = 0;
        foreach ($list->candidates as $candidate) {
            if ($candidate->anonymized_at || ! $candidate->email) {
                continue;
            }
            $messages->sendToCandidate(
                $candidate,
                strtr($data['subject'], ['{{candidat}}' => $candidate->name, '{{entreprise}}' => app('company')->name]),
                strtr($data['body'], ['{{candidat}}' => $candidate->name, '{{entreprise}}' => app('company')->name]),
                $request->user()
            );
            $sent++;
        }
        $list->update(['last_nurtured_at' => now()]);
        Audit::log('talent_list.nurture', $list, ['sent' => $sent]);

        return back()->with('ok', trans_choice('{0} Aucun candidat joignable dans ce vivier.|{1} 1 message envoyé.|[2,*] :count messages envoyés.', $sent, ['count' => $sent]));
    }
}
