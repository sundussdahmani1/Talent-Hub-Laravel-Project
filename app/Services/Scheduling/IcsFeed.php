<?php

namespace App\Services\Scheduling;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Lecture d'un agenda externe via son lien iCalendar (Google Agenda, Outlook, Apple, Nextcloud...).
 * Limites connues : pas de règles de répétition (RRULE), événements "toute la journée" ignorés.
 */
class IcsFeed
{
    /** @return array<int,array{0:Carbon,1:Carbon}> */
    public function events(string $url): array
    {
        return Cache::remember('ics:'.sha1($url), 600, function () use ($url) {
            if (! $this->isSafeUrl($url)) {
                return [];
            }
            try {
                $response = Http::timeout(5)->withoutRedirecting()->get($url);
            } catch (\Throwable) {
                return [];
            }

            return $response->successful() ? $this->parse($response->body()) : [];
        });
    }

    /** Évite que le serveur soit utilisé pour interroger son propre réseau interne. */
    public function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return false;
        }
        $ip = gethostbyname($parts['host']);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    public function parse(string $ics): array
    {
        $ics = preg_replace("/\r?\n[ \t]/", '', $ics); // dépliage des lignes
        $events = [];

        foreach (preg_split('/BEGIN:VEVENT/', $ics) as $i => $block) {
            // Les événements publiés par TalentHub lui-même (flux d'abonnement ou CalDAV) ne sont pas des occupations externes.
            if ($i === 0 || str_contains($block, 'TRANSP:TRANSPARENT') || str_contains($block, '@talenthub')) {
                continue;
            }
            $start = $this->date($block, 'DTSTART');
            $end = $this->date($block, 'DTEND') ?? $start?->copy()->addHour();
            if ($start && $end && $end > $start) {
                $events[] = [$start, $end];
            }
        }

        return $events;
    }

    private function date(string $block, string $name): ?Carbon
    {
        if (! preg_match('/^'.$name.'([^:\r\n]*):(\d{8}(?:T\d{6}Z?)?)/m', $block, $m)) {
            return null;
        }
        if (! str_contains($m[2], 'T')) {
            return null; // événement sur la journée entière
        }
        $tz = 'UTC';
        if (preg_match('/TZID=([^;:]+)/', $m[1], $t)) {
            $tz = $t[1];
        }
        try {
            return Carbon::createFromFormat('Ymd\THis', rtrim($m[2], 'Z'), str_ends_with($m[2], 'Z') ? 'UTC' : $tz)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
