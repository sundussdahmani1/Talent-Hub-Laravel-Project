<?php

namespace App\Services;

use App\Models\Candidate;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DuplicateDetector
{
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '');

        return strlen($digits) >= 9 ? substr($digits, -9) : null;
    }

    /** Empreinte indépendante de l'ordre des mots, des accents et de la casse. */
    public static function fingerprint(string $name, ?string $city): string
    {
        $tokens = preg_split('/\s+/', mb_strtolower(Str::ascii(trim($name))), -1, PREG_SPLIT_NO_EMPTY);
        sort($tokens);

        return sha1(implode(' ', $tokens).'|'.mb_strtolower(Str::ascii(trim($city ?? ''))));
    }

    /** Même personne avec certitude : même e-mail ou même téléphone. */
    public function exact(?string $email, ?string $phone, ?int $ignoreId = null): ?Candidate
    {
        $norm = self::normalizePhone($phone);
        if (! $email && ! $norm) {
            return null;
        }

        return Candidate::visible()
            ->whereNull('anonymized_at')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($email, $norm) {
                if ($email) {
                    $q->orWhere('email', mb_strtolower(trim($email)));
                }
                if ($norm) {
                    $q->orWhere('phone_norm', $norm);
                }
            })
            ->first();
    }

    /** Doublons possibles à vérifier à la main : même empreinte ou coordonnées communes. */
    public function suggestionsFor(Candidate $c): Collection
    {
        return Candidate::visible()
            ->whereNull('anonymized_at')
            ->where('id', '!=', $c->id)
            ->where(function ($q) use ($c) {
                if ($c->fingerprint) {
                    $q->orWhere('fingerprint', $c->fingerprint);
                }
                if ($c->email) {
                    $q->orWhere('email', $c->email);
                }
                if ($c->phone_norm) {
                    $q->orWhere('phone_norm', $c->phone_norm);
                }
            })
            ->get();
    }
}
