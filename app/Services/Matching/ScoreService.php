<?php

namespace App\Services\Matching;

use App\Models\Application;
use App\Models\MatchScore;

class ScoreService
{
    public function __construct(private MatchEngine $engine) {}

    /** Calcule, historise (version du modèle incluse) et met en cache le score d'une candidature. */
    public function compute(Application $application): MatchScore
    {
        $offer = $application->offer()->with('criteria')->first();
        $result = $this->engine->score($offer, $application->candidate);

        $score = MatchScore::create([
            'application_id' => $application->id,
            'total' => $result['total'],
            'breakdown' => ['components' => $result['components'], 'rows' => $result['rows']],
            'knockout_flags' => $result['knockouts'],
            'model_version' => $result['version'],
            'computed_at' => now(),
        ]);

        // Un critère éliminatoire non satisfait signale la candidature, il ne l'écarte jamais seul.
        $application->update([
            'score' => $result['total'],
            'knockout_flagged' => ! empty($result['knockouts']),
        ]);

        return $score;
    }
}
