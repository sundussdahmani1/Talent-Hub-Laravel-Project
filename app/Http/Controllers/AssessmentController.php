<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Assessment;
use App\Models\AssessmentAttempt;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function index()
    {
        return view('tests.index', ['assessments' => Assessment::orderBy('title')->get()]);
    }

    public function create()
    {
        return view('tests.form', ['assessment' => new Assessment(['duration_minutes' => 30, 'questions' => []])]);
    }

    public function store(Request $request)
    {
        $assessment = Assessment::create($this->data($request));

        return redirect()->route('tests.edit', $assessment->id)->with('ok', __('Test créé.'));
    }

    public function edit(int $id)
    {
        return view('tests.form', ['assessment' => Assessment::findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        Assessment::findOrFail($id)->update($this->data($request));

        return back()->with('ok', __('Test enregistré.'));
    }

    /** Correction manuelle des questions ouvertes et des exercices de code. */
    public function grade(Request $request, int $attemptId)
    {
        $attempt = AssessmentAttempt::findOrFail($attemptId);
        Application::findOrFail($attempt->application_id); // vérifie l'appartenance à l'entreprise courante
        $data = $request->validate(['manual_score' => 'required|numeric|min:0|max:'.$attempt->max_score]);
        $attempt->update($data);

        return back()->with('ok', __('Note enregistrée.'));
    }

    private function data(Request $request): array
    {
        $v = $request->validate([
            'title' => 'required|string|max:160',
            'duration_minutes' => 'required|integer|min:5|max:240',
            'q' => 'nullable|array',
            'q.*.type' => 'nullable|in:qcm,open,code',
            'q.*.text' => 'nullable|string|max:1500',
            'q.*.options' => 'nullable|string|max:1500',
            'q.*.correct' => 'nullable|string|max:50',
            'q.*.points' => 'nullable|integer|min:1|max:50',
        ]);

        $questions = collect($v['q'] ?? [])->filter(fn ($q) => filled($q['text'] ?? null))->map(function ($q) {
            $type = $q['type'] ?? 'qcm';
            $options = array_values(array_filter(array_map('trim', preg_split('/\R/', $q['options'] ?? '', -1, PREG_SPLIT_NO_EMPTY))));
            $correct = array_values(array_filter(array_map(fn ($n) => (int) trim($n) - 1, explode(',', $q['correct'] ?? '')), fn ($i) => $i >= 0 && $i < count($options)));

            return ['type' => $type, 'text' => trim($q['text']), 'options' => $type === 'qcm' ? $options : [], 'correct' => $type === 'qcm' ? $correct : [], 'points' => $q['points'] ?? 1];
        })->values()->all();

        return ['title' => $v['title'], 'duration_minutes' => $v['duration_minutes'], 'questions' => $questions];
    }
}
