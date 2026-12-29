<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TemplateController extends Controller
{
    public function index()
    {
        return Inertia::render('Workspace/Resources', [
            'type' => 'templates',
            'templates' => MessageTemplate::orderBy('name')->get(['id', 'name', 'kind', 'subject', 'body']),
        ]);
    }

    public function store(Request $request)
    {
        MessageTemplate::create($this->data($request));

        return back()->with('ok', __('Modèle ajouté.'));
    }

    public function update(Request $request, int $id)
    {
        MessageTemplate::findOrFail($id)->update($this->data($request));

        return back()->with('ok', __('Modèle enregistré.'));
    }

    public function destroy(int $id)
    {
        MessageTemplate::findOrFail($id)->delete();

        return back()->with('ok', __('Modèle supprimé.'));
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:120',
            'kind' => 'required|in:custom,rejection,invite,test,interview,offer,offer_letter,reminder',
            'subject' => 'required|string|max:200',
            'body' => 'required|string|max:5000',
        ]);
    }
}
