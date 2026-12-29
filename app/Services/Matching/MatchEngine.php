<?php

namespace App\Services\Matching;

use App\Models\Candidate;
use App\Models\Criterion;
use App\Models\JobOffer;
use App\Services\SkillNormalizer;
use Illuminate\Support\Str;

/**
 * Moteur de correspondance pondéré et explicable.
 *
 * Il ne lit que : compétences, texte du CV, années d'expérience, ville, prétention salariale.
 * Nom, âge, genre, nationalité, photo ou tout autre critère sensible n'entrent jamais dans le calcul.
 */
class MatchEngine
{
    public function __construct(private SkillNormalizer $skills) {}

    public function score(JobOffer $offer, Candidate $c): array
    {
        $weights = config('talenthub.weights');
        $have = collect($c->skills ?? [])
            ->map(fn ($s) => SkillNormalizer::key($this->skills->canonical($s)))
            ->unique()->all();
        $text = mb_strtolower(Str::ascii(($c->cv_text ?? '').' '.implode(' ', $c->skills ?? [])));

        $criteria = $offer->criteria;
        $weighted = $criteria->where('kind', 'weighted')->values();
        if ($weighted->isEmpty() && ! empty($offer->skills)) {
            $weighted = collect($offer->skills)->map(
                fn ($s) => new Criterion(['label' => $s, 'kind' => 'weighted', 'skill' => $s, 'weight' => 5])
            );
        }

        $rows = [];
        $skillMax = 0;
        $skillGot = 0;
        foreach ($weighted as $criterion) {
            $met = $this->meets($criterion, $have, $text);
            $max = max(1, (int) $criterion->weight);
            $skillMax += $max;
            $skillGot += $met ? $max : 0;
            $rows[] = ['label' => $criterion->label, 'kind' => 'weighted', 'met' => $met, 'points' => $met ? $max : 0, 'max' => $max];
        }

        $knockouts = [];
        foreach ($criteria->where('kind', 'knockout') as $criterion) {
            $met = $this->meets($criterion, $have, $text);
            $rows[] = ['label' => $criterion->label, 'kind' => 'knockout', 'met' => $met, 'points' => 0, 'max' => 0];
            if (! $met) {
                $knockouts[] = $criterion->label;
            }
        }

        $ratios = [
            'skills' => $skillMax > 0 ? $skillGot / $skillMax : null,
            'experience' => $this->experienceRatio($offer, $c),
            'location' => $this->locationRatio($offer, $c),
            'salary' => $this->salaryRatio($offer, $c),
        ];
        $labels = ['skills' => 'Compétences', 'experience' => 'Expérience', 'location' => 'Localisation', 'salary' => 'Rémunération'];

        $components = [];
        $applicableWeight = 0;
        $points = 0;
        foreach ($ratios as $key => $ratio) {
            $weight = $weights[$key];
            if ($ratio !== null) {
                $applicableWeight += $weight;
                $points += $weight * $ratio;
            }
            $components[] = [
                'key' => $key, 'label' => $labels[$key], 'weight' => $weight, 'ratio' => $ratio,
                'points' => $ratio === null ? null : round($weight * $ratio, 1),
            ];
        }

        return [
            'total' => $applicableWeight > 0 ? round($points / $applicableWeight * 100, 1) : 0.0,
            'components' => $components,
            'rows' => $rows,
            'knockouts' => $knockouts,
            'version' => config('talenthub.model_version'),
        ];
    }

    private function meets(Criterion $criterion, array $have, string $text): bool
    {
        if ($criterion->skill) {
            $wanted = SkillNormalizer::key($this->skills->canonical($criterion->skill));
            if (in_array($wanted, $have, true)) {
                return true;
            }
        }
        $needle = mb_strtolower(Str::ascii($criterion->skill ?: $criterion->label));

        return $needle !== '' && str_contains($text, $needle);
    }

    private function experienceRatio(JobOffer $offer, Candidate $c): ?float
    {
        if ($offer->min_experience === null || $c->years_experience === null) {
            return null;
        }
        if ($offer->min_experience <= 0) {
            return 1.0;
        }

        return min(1.0, $c->years_experience / $offer->min_experience);
    }

    private function locationRatio(JobOffer $offer, Candidate $c): ?float
    {
        if ($offer->remote) {
            return 1.0;
        }
        if (! $offer->location || ! $c->city) {
            return null;
        }
        $a = mb_strtolower(Str::ascii($offer->location));
        $b = mb_strtolower(Str::ascii($c->city));

        return (str_contains($a, $b) || str_contains($b, $a)) ? 1.0 : 0.0;
    }

    private function salaryRatio(JobOffer $offer, Candidate $c): ?float
    {
        $ceiling = $offer->salary_max ?: $offer->salary_min;
        if (! $ceiling || ! $c->expected_salary) {
            return null;
        }
        if ($c->expected_salary <= $ceiling) {
            return 1.0;
        }

        return max(0.0, 1 - ($c->expected_salary - $ceiling) / $ceiling);
    }
}
