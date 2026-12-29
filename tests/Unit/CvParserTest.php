<?php

namespace Tests\Unit;

use App\Services\Cv\CvParser;
use App\Services\SkillNormalizer;
use Tests\TestCase;

class CvParserTest extends TestCase
{
    private function parser(): CvParser
    {
        return new CvParser(new SkillNormalizer([
            ['name' => 'PHP', 'synonyms' => []],
            ['name' => 'Laravel', 'synonyms' => []],
            ['name' => 'JavaScript', 'synonyms' => ['js']],
            ['name' => 'C#', 'synonyms' => []],
        ]));
    }

    public function test_it_extracts_contact_skills_and_experience(): void
    {
        $text = "Sara Benali\nsara.benali@mail.ma\n+212 661 23 45 67\nRabat\n\nExpérience\n2018 - 2021 Développeuse PHP, Laravel\n2021 - présent Lead JS\nLangues : français, anglais";
        $fields = $this->parser()->parse($text);

        $this->assertSame('Sara Benali', $fields['name']);
        $this->assertSame('sara.benali@mail.ma', $fields['email']);
        $this->assertStringContainsString('661', $fields['phone']);
        $this->assertSame('Rabat', $fields['city']);
        $this->assertEqualsCanonicalizing(['PHP', 'Laravel', 'JavaScript'], $fields['skills']);
        $this->assertEqualsCanonicalizing(['Français', 'Anglais'], $fields['languages']);
        $this->assertGreaterThanOrEqual(8, $fields['years_experience']);
    }

    public function test_overlapping_periods_are_counted_once(): void
    {
        $fields = $this->parser()->parse("Poste A 2019 - 2022\nPoste B 2020 - 2022");

        $this->assertSame(3.0, $fields['years_experience']);
    }

    public function test_plain_text_files_are_read_and_unreadable_files_fail_gracefully(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($tmp, 'Bonjour PHP');

        $this->assertSame('Bonjour PHP', $this->parser()->extractText($tmp, 'txt'));
        $this->assertNull($this->parser()->extractText($tmp, 'png'));
        unlink($tmp);
    }
}
