<?php

namespace Tests\Unit;

use App\Services\Cv\CvParser;
use App\Services\Matching\MatchEngine;
use App\Services\RelevanceReport;
use App\Services\SkillNormalizer;
use Tests\TestCase;

class RelevanceReportTest extends TestCase
{
    public function test_the_benchmark_extracts_fields_and_ranks_retained_candidates_first(): void
    {
        $dictionary = array_map(fn ($s) => ['name' => $s, 'synonyms' => []], ['PHP', 'Laravel', 'MySQL', 'Git', 'Docker', 'JavaScript']);
        $normalizer = new SkillNormalizer($dictionary);
        $report = new RelevanceReport(new CvParser($normalizer), new MatchEngine($normalizer));

        $all = ['PHP', 'Laravel', 'MySQL', 'Git', 'Docker', 'JavaScript'];
        $items = [];
        for ($i = 0; $i < 30; $i++) {
            $k = ($i % 6) + 1;
            $skills = array_slice($all, 0, $k);
            $year = (int) date('Y') - 3;
            $items[] = [
                'text' => "Nom Candidat\ncandidat{$i}@mail.test  06".str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT)."\nCasablanca\nCompétences : ".implode(', ', $skills)."\n{$year} - présent  Consultant\n",
                'profile' => 'dev',
                'retained' => $k >= 5,
                'expected' => ['email' => "candidat{$i}@mail.test", 'phone' => '06'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT), 'city' => 'Casablanca', 'skills' => $skills, 'years' => 3],
            ];
        }

        $r = $report->run($items);

        $this->assertSame(100.0, $r['field_accuracy']['email']);
        $this->assertSame(100.0, $r['skills_recall']);
        $this->assertGreaterThanOrEqual(80, $r['retained_in_top_third']);
        $this->assertLessThan(10, $r['max_cv_seconds']);
    }
}
