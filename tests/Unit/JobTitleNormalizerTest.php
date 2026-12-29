<?php

namespace Tests\Unit;

use App\Services\JobTitleNormalizer;
use PHPUnit\Framework\TestCase;

class JobTitleNormalizerTest extends TestCase
{
    public function test_common_english_and_french_titles_share_a_canonical_form(): void
    {
        $normalizer = new JobTitleNormalizer;

        $this->assertSame('Développeur Full Stack', $normalizer->normalize('Full-stack developer'));
        $this->assertSame('Développeur Full Stack', $normalizer->normalize('Développeuse full stack'));
        $this->assertSame('Data Analyst', $normalizer->normalize('Analyste de données'));
        $this->assertSame('Data Analyst', $normalizer->normalize('Data Analyst'));
    }

    public function test_unknown_titles_keep_their_display_text(): void
    {
        $this->assertSame('Conseiller·ère clientèle', (new JobTitleNormalizer)->normalize('  Conseiller·ère   clientèle '));
    }
}
