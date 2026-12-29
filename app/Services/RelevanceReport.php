<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Criterion;
use App\Models\JobOffer;
use App\Services\Cv\CvParser;
use App\Services\Matching\MatchEngine;
use App\Support\BenchmarkProfiles;

/**
 * Banc d'essai : lit des CV annotés, mesure l'extraction des champs, classe les candidats avec le moteur
 * et calcule la part des candidats retenus qui figurent dans le premier tiers du classement de leur poste.
 */
class RelevanceReport
{
    public function __construct(private CvParser $parser, private MatchEngine $engine) {}

    /**
     * @param  array<int,array{text:string,profile:string,retained:bool,expected:array}>  $items
     */
    public function run(array $items): array
    {
        $start = microtime(true);
        $perCv = [];
        $fieldHits = ['email' => 0, 'phone' => 0, 'city' => 0, 'years' => 0];
        $skillTp = $skillFp = $skillFn = 0;
        $byProfile = [];

        foreach ($items as $i => $item) {
            $t = microtime(true);
            $fields = $this->parser->parse($item['text']);
            $perCv[] = microtime(true) - $t;

            $exp = $item['expected'];
            $fieldHits['email'] += (strtolower((string) $fields['email']) === strtolower($exp['email'])) ? 1 : 0;
            $fieldHits['phone'] += (preg_replace('/\D/', '', (string) $fields['phone']) === preg_replace('/\D/', '', $exp['phone'])) ? 1 : 0;
            $fieldHits['city'] += (($fields['city'] ?? null) === $exp['city']) ? 1 : 0;
            $fieldHits['years'] += (abs(($fields['years_experience'] ?? 0) - $exp['years']) <= 1) ? 1 : 0;

            $found = $fields['skills'];
            $skillTp += count(array_intersect($found, $exp['skills']));
            $skillFp += count(array_diff($found, $exp['skills']));
            $skillFn += count(array_diff($exp['skills'], $found));

            $candidate = new Candidate([
                'name' => $fields['name'], 'skills' => $found, 'cv_text' => $item['text'],
                'years_experience' => $fields['years_experience'], 'city' => $fields['city'],
            ]);
            $score = $this->engine->score($this->offer($item['profile']), $candidate)['total'];
            $byProfile[$item['profile']][] = ['score' => $score, 'retained' => $item['retained']];
        }

        $retained = 0;
        $inTopThird = 0;
        foreach ($byProfile as $rows) {
            usort($rows, fn ($a, $b) => $b['score'] <=> $a['score']);
            $cut = (int) ceil(count($rows) / 3);
            foreach ($rows as $rank => $row) {
                if ($row['retained']) {
                    $retained++;
                    $inTopThird += $rank < $cut ? 1 : 0;
                }
            }
        }

        $n = max(1, count($items));
        $total = microtime(true) - $start;

        return [
            'cvs' => count($items),
            'total_seconds' => round($total, 2),
            'max_cv_seconds' => round(max($perCv ?: [0]), 4),
            'avg_cv_seconds' => round(array_sum($perCv) / $n, 4),
            'field_accuracy' => array_map(fn ($hits) => round($hits / $n * 100, 1), $fieldHits),
            'skills_precision' => round($skillTp / max(1, $skillTp + $skillFp) * 100, 1),
            'skills_recall' => round($skillTp / max(1, $skillTp + $skillFn) * 100, 1),
            'retained' => $retained,
            'retained_in_top_third' => $retained ? round($inTopThird / $retained * 100, 1) : null,
        ];
    }

    private function offer(string $profile): JobOffer
    {
        $p = BenchmarkProfiles::PROFILES[$profile];
        $offer = new JobOffer(['title' => $p['title'], 'location' => $p['city'], 'min_experience' => $p['min_experience'], 'remote' => false]);
        $offer->setRelation('criteria', collect(array_map(
            fn ($s, $i) => new Criterion(['label' => $s, 'kind' => 'weighted', 'skill' => $s, 'weight' => $i === 0 ? 8 : 5]),
            $p['skills'], array_keys($p['skills'])
        )));

        return $offer;
    }
}
