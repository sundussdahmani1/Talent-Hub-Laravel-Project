<?php

namespace App\Services;

use App\Models\Skill;
use App\Support\Tenant;
use Illuminate\Support\Str;

/** Référentiel de compétences avec synonymes : "JS", "javascript" et "ECMAScript" deviennent "JavaScript". */
class SkillNormalizer
{
    /** @var array<string,string>|null synonyme normalisé => nom canonique */
    private ?array $map = null;

    private bool $fixed = false;

    private ?int $loadedFor = null;

    /** @param array<int,array{name:string,synonyms?:array<int,string>}>|null $dictionary */
    public function __construct(?array $dictionary = null)
    {
        if ($dictionary !== null) {
            $this->fixed = true;
            $this->build($dictionary);
        }
    }

    public static function key(string $s): string
    {
        return mb_strtolower(trim(Str::ascii($s)));
    }

    public function canonical(string $term): string
    {
        $this->load();

        return $this->map[self::key($term)] ?? trim($term);
    }

    /** @return array<int,string> compétences canoniques repérées dans un texte libre */
    public function extract(string $text): array
    {
        $this->load();
        $haystack = ' '.mb_strtolower(Str::ascii($text)).' ';
        $found = [];

        foreach ($this->map as $synonym => $name) {
            if (isset($found[$name]) || $synonym === '') {
                continue;
            }
            if (preg_match('/(?<![a-z0-9+#])'.preg_quote($synonym, '/').'(?![a-z0-9+#])/', $haystack)) {
                $found[$name] = true;
            }
        }

        return array_keys($found);
    }

    private function load(): void
    {
        $tenant = Tenant::id();
        if ($this->fixed || ($this->map !== null && $this->loadedFor === $tenant)) {
            return;
        }
        // Référentiel commun, complété par les compétences propres à l'entreprise courante.
        $rows = Skill::query()->whereNull('company_id')->when($tenant, fn ($q) => $q->orWhere('company_id', $tenant))->get();
        $this->loadedFor = $tenant;
        $this->build($rows->map(fn ($s) => ['name' => $s->name, 'synonyms' => $s->synonyms ?? []])->all());
    }

    private function build(array $dictionary): void
    {
        $this->map = [];
        foreach ($dictionary as $entry) {
            foreach (array_merge([$entry['name']], $entry['synonyms'] ?? []) as $synonym) {
                $this->map[self::key($synonym)] = $entry['name'];
            }
        }
    }
}
