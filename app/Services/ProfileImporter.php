<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Import de profil à la candidature : format JSON Resume (jsonresume.org, exportable depuis de nombreux outils)
 * ou carte de visite vCard. Renvoie des champs que le formulaire n'a pas déjà.
 */
class ProfileImporter
{
    public function fromFile(UploadedFile $file): array
    {
        $text = (string) file_get_contents($file->getRealPath());
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'vcf' || str_contains($text, 'BEGIN:VCARD')) {
            return $this->vcard($text);
        }

        return $this->jsonResume($text);
    }

    public function jsonResume(string $json): array
    {
        $d = json_decode($json, true);
        if (! is_array($d)) {
            return [];
        }
        $basics = $d['basics'] ?? [];
        $years = [];
        foreach ($d['work'] ?? [] as $job) {
            $start = (int) substr($job['startDate'] ?? '', 0, 4);
            $end = (int) substr($job['endDate'] ?? '', 0, 4) ?: (int) date('Y');
            for ($y = $start; $start > 1980 && $y < $end; $y++) {
                $years[$y] = true;
            }
        }

        return array_filter([
            'name' => $basics['name'] ?? null,
            'email' => $basics['email'] ?? null,
            'phone' => $basics['phone'] ?? null,
            'city' => $basics['location']['city'] ?? null,
            'skills' => implode(', ', array_filter(array_map(fn ($s) => $s['name'] ?? null, $d['skills'] ?? []))),
            'years_experience' => $years ? count($years) : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    public function vcard(string $text): array
    {
        $field = function (string $name) use ($text) {
            return preg_match('/^'.$name.'[^:]*:(.+)$/mi', $text, $m) ? trim($m[1]) : null;
        };
        $adr = $field('ADR');

        return array_filter([
            'name' => $field('FN'),
            'email' => $field('EMAIL'),
            'phone' => $field('TEL'),
            'city' => $adr ? (explode(';', $adr)[3] ?? null) : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
