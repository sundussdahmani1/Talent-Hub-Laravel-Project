<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Evaluation;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    public function store(Request $request, int $applicationId)
    {
        $app = Application::with('stage.scorecard')->findOrFail($applicationId);
        $scorecard = $app->stage?->scorecard;
        abort_unless($scorecard, 422);

        $data = $request->validate([
            'scores' => 'required|array',
            'scores.*' => 'nullable|integer|min:1|max:5',
            'comment' => 'nullable|string|max:3000',
            'recommendation' => 'required|in:strong_yes,yes,no,strong_no',
        ]);

        $weightSum = 0;
        $weighted = 0;
        $scores = [];
        foreach ($scorecard->criteria as $i => $criterion) {
            $value = $data['scores'][$i] ?? null;
            $scores[$i] = $value;
            if ($value) {
                $weightSum += $criterion['weight'];
                $weighted += $value * $criterion['weight'];
            }
        }

        Evaluation::updateOrCreate(
            ['application_id' => $app->id, 'stage_id' => $app->stage_id, 'user_id' => $request->user()->id],
            [
                'scores' => $scores,
                'total' => $weightSum ? round($weighted / $weightSum, 2) : null,
                'comment' => $data['comment'] ?? null,
                'recommendation' => $data['recommendation'],
                'submitted_at' => now(),
            ]
        );

        return back()->with('ok', __('Évaluation enregistrée. Vous pouvez maintenant lire celles de vos collègues.'));
    }
}
