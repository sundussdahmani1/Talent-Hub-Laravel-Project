<?php

namespace App\Services\Cv;

use App\Services\SkillNormalizer;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use ZipArchive;

/**
 * Extraction de texte et de champs depuis un CV.
 * PDF : nécessite smalot/pdfparser. DOCX et TXT fonctionnent sans dépendance.
 * Images : pas d'OCR dans cette version, la saisie manuelle prend le relais.
 */
class CvParser
{
    private const LANGUAGES = [
        'francais' => 'Français', 'french' => 'Français', 'anglais' => 'Anglais', 'english' => 'Anglais',
        'arabe' => 'Arabe', 'arabic' => 'Arabe', 'espagnol' => 'Espagnol', 'spanish' => 'Espagnol',
        'allemand' => 'Allemand', 'german' => 'Allemand', 'amazigh' => 'Amazigh', 'tamazight' => 'Amazigh',
    ];

    public function __construct(private SkillNormalizer $skills) {}

    public function extractText(string $path, string $ext): ?string
    {
        try {
            switch (strtolower($ext)) {
                case 'txt':
                    return trim((string) file_get_contents($path)) ?: null;

                case 'docx':
                    $zip = new ZipArchive;
                    if ($zip->open($path) !== true) {
                        return null;
                    }
                    $xml = $zip->getFromName('word/document.xml');
                    $zip->close();
                    if (! $xml) {
                        return null;
                    }
                    $xml = preg_replace('/<\/w:p>/', "\n", $xml);

                    return trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8')) ?: null;

                case 'png':
                case 'jpg':
                case 'jpeg':
                    return $this->ocr($path);

                case 'pdf':
                    if (! class_exists(Parser::class)) {
                        return null;
                    }
                    $text = (new Parser)->parseFile($path)->getText();

                    return trim($text) ?: null;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /** OCR par Tesseract si le binaire est configuré (TALENTHUB_TESSERACT), sinon repli sur la saisie manuelle. */
    private function ocr(string $path): ?string
    {
        $bin = config('talenthub.tesseract');
        if (! $bin) {
            return null;
        }
        $out = [];
        exec(escapeshellarg($bin).' '.escapeshellarg($path).' stdout -l '.escapeshellarg(config('talenthub.tesseract_langs', 'fra+eng')).' 2>/dev/null', $out, $code);

        return $code === 0 ? (trim(implode("\n", $out)) ?: null) : null;
    }

    public function parse(string $text): array
    {
        return [
            'name' => $this->guessName($text),
            'email' => $this->findEmail($text),
            'phone' => $this->findPhone($text),
            'city' => $this->findCity($text),
            'skills' => $this->skills->extract($text),
            'languages' => $this->findLanguages($text),
            'years_experience' => $this->estimateYears($text),
        ];
    }

    private function findEmail(string $text): ?string
    {
        return preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m) ? strtolower($m[0]) : null;
    }

    private function findPhone(string $text): ?string
    {
        if (preg_match_all('/(?:\+|00)?\d[\d\s.\-()]{7,16}\d/', $text, $all)) {
            foreach ($all[0] as $candidate) {
                $digits = preg_replace('/\D/', '', $candidate);
                if (strlen($digits) >= 9 && strlen($digits) <= 13 && ! preg_match('/^(19|20)\d{2}/', $digits)) {
                    return trim($candidate);
                }
            }
        }

        return null;
    }

    private function findCity(string $text): ?string
    {
        $haystack = mb_strtolower(Str::ascii($text));
        foreach (config('talenthub.cities', []) as $city) {
            if (str_contains($haystack, mb_strtolower(Str::ascii($city)))) {
                return $city;
            }
        }

        return null;
    }

    private function findLanguages(string $text): array
    {
        $haystack = mb_strtolower(Str::ascii($text));
        $found = [];
        foreach (self::LANGUAGES as $needle => $label) {
            if (preg_match('/\b'.$needle.'\b/', $haystack)) {
                $found[$label] = true;
            }
        }

        return array_keys($found);
    }

    private function guessName(string $text): ?string
    {
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/[\d@:]/', $line) || mb_strlen($line) > 40) {
                continue;
            }
            $words = preg_split('/\s+/u', $line);
            if (count($words) >= 2 && count($words) <= 4) {
                return $line;
            }
        }

        return null;
    }

    /** Durée cumulée des périodes "2019 - 2022" ou "2021 - présent", sinon mention explicite "5 ans". */
    private function estimateYears(string $text): ?float
    {
        $currentYear = (int) date('Y');
        $pattern = '/\b((?:19|20)\d{2})\s*(?:[-\x{2013}\x{2014}]|a|à|to)\s*((?:19|20)\d{2}|pr[ée]sent|present|aujourd.hui|now|actuel)/iu';

        if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            $years = [];
            foreach ($matches as $m) {
                $start = (int) $m[1];
                $end = ctype_digit($m[2]) ? (int) $m[2] : $currentYear;
                if ($end >= $start && $end <= $currentYear + 1 && $start >= 1980) {
                    for ($y = $start; $y < $end; $y++) {
                        $years[$y] = true; // union : deux postes en parallèle ne comptent qu'une fois
                    }
                }
            }
            if ($years) {
                return (float) count($years);
            }
        }

        if (preg_match_all('/(\d{1,2})\s*\+?\s*(?:ans|ann[ée]es|years)/iu', $text, $m)) {
            $max = max(array_map('intval', $m[1]));
            if ($max > 0 && $max <= 40) {
                return (float) $max;
            }
        }

        return null;
    }
}
