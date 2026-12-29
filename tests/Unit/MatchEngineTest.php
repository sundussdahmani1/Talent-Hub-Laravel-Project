<?php

namespace Tests\Unit;

use App\Models\Candidate;
use App\Models\Criterion;
use App\Models\JobOffer;
use App\Services\Matching\MatchEngine;
use App\Services\SkillNormalizer;
use Tests\TestCase;

class MatchEngineTest extends TestCase
{
    private function engine(): MatchEngine
    {
        return new MatchEngine(new SkillNormalizer([
            ['name' => 'PHP', 'synonyms' => ['php8']],
            ['name' => 'Laravel', 'synonyms' => ['eloquent']],
            ['name' => 'MySQL', 'synonyms' => ['mariadb']],
            ['name' => 'JavaScript', 'synonyms' => ['js']],
        ]));
    }

    private function offer(array $attrs = [], array $criteria = []): JobOffer
    {
        $offer = new JobOffer($attrs + ['location' => 'Casablanca', 'remote' => false]);
        $offer->setRelation('criteria', collect(array_map(fn ($c) => new Criterion($c), $criteria)));

        return $offer;
    }

    public function test_perfect_candidate_scores_100(): void
    {
        $offer = $this->offer(['min_experience' => 2, 'salary_max' => 15000], [
            ['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 8],
            ['label' => 'Laravel', 'kind' => 'weighted', 'skill' => 'Laravel', 'weight' => 6],
        ]);
        $candidate = new Candidate(['skills' => ['php8', 'Eloquent'], 'years_experience' => 5, 'city' => 'Casablanca', 'expected_salary' => 14000]);

        $this->assertSame(100.0, $this->engine()->score($offer, $candidate)['total']);
    }

    public function test_missing_skills_lower_the_score_and_are_listed(): void
    {
        $offer = $this->offer([], [
            ['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 5],
            ['label' => 'MySQL', 'kind' => 'weighted', 'skill' => 'MySQL', 'weight' => 5],
        ]);
        $result = $this->engine()->score($offer, new Candidate(['skills' => ['PHP']]));

        $this->assertSame(50.0, $result['total']);
        $this->assertFalse(collect($result['rows'])->firstWhere('label', 'MySQL')['met']);
    }

    public function test_knockout_is_flagged_but_does_not_change_the_total(): void
    {
        $offer = $this->offer([], [
            ['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 5],
            ['label' => 'Laravel', 'kind' => 'knockout', 'skill' => 'Laravel', 'weight' => 5],
        ]);
        $result = $this->engine()->score($offer, new Candidate(['skills' => ['PHP']]));

        $this->assertSame(['Laravel'], $result['knockouts']);
        $this->assertSame(100.0, $result['total']);
    }

    public function test_remote_offer_ignores_location_and_unknown_components_are_left_out(): void
    {
        $offer = $this->offer(['remote' => true, 'min_experience' => null], [['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 5]]);
        $result = $this->engine()->score($offer, new Candidate(['skills' => ['PHP'], 'city' => 'Tanger']));

        $location = collect($result['components'])->firstWhere('key', 'location');
        $this->assertSame(1.0, $location['ratio']);
        $this->assertNull(collect($result['components'])->firstWhere('key', 'experience')['ratio']);
        $this->assertSame(100.0, $result['total']);
    }

    public function test_salary_above_the_ceiling_is_penalised_gradually(): void
    {
        $offer = $this->offer(['salary_max' => 10000], [['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 5]]);
        $result = $this->engine()->score($offer, new Candidate(['skills' => ['PHP'], 'expected_salary' => 12000]));

        $salary = collect($result['components'])->firstWhere('key', 'salary');
        $this->assertEqualsWithDelta(0.8, $salary['ratio'], 0.001);
    }

    public function test_name_and_other_personal_fields_never_change_the_score(): void
    {
        $offer = $this->offer([], [['label' => 'PHP', 'kind' => 'weighted', 'skill' => 'PHP', 'weight' => 5]]);
        $a = new Candidate(['name' => 'Aïcha Benali', 'skills' => ['PHP'], 'equity_group' => '<25']);
        $b = new Candidate(['name' => 'John Smith', 'skills' => ['PHP'], 'equity_group' => '45+']);

        $this->assertSame($this->engine()->score($offer, $a)['total'], $this->engine()->score($offer, $b)['total']);
    }
}
