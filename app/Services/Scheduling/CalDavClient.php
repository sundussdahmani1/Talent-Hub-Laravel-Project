<?php

namespace App\Services\Scheduling;

use App\Models\Interview;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Synchronisation bidirectionnelle par CalDAV (RFC 4791) :
 * lecture des occupations (REPORT calendar-query) et publication des entretiens (PUT et DELETE).
 * Compatible avec Nextcloud, Radicale, Baïkal, iCloud et Google (via CalDAV). Non testé contre un serveur réel dans ce dépôt.
 */
class CalDavClient
{
    public function __construct(private IcsFeed $feed, private IcsBuilder $builder) {}

    public function isConfigured(User $user): bool
    {
        return $user->caldav_url && $this->feed->isSafeUrl($user->caldav_url);
    }

    /** @return array<int,array{0:Carbon,1:Carbon}> */
    public function busy(User $user, Carbon $from, Carbon $to): array
    {
        if (! $this->isConfigured($user)) {
            return [];
        }

        $xml = '<?xml version="1.0" encoding="utf-8" ?>'
            .'<c:calendar-query xmlns:d="DAV:" xmlns:c="urn:ietf:params:xml:ns:caldav"><d:prop><c:calendar-data/></d:prop>'
            .'<c:filter><c:comp-filter name="VCALENDAR"><c:comp-filter name="VEVENT"><c:time-range start="'
            .$from->copy()->utc()->format('Ymd\THis\Z').'" end="'.$to->copy()->utc()->format('Ymd\THis\Z')
            .'"/></c:comp-filter></c:comp-filter></c:filter></c:calendar-query>';

        try {
            $response = $this->client($user)->withHeaders(['Depth' => '1', 'Content-Type' => 'application/xml; charset=utf-8'])
                ->send('REPORT', $user->caldav_url, ['body' => $xml]);
        } catch (\Throwable) {
            return [];
        }
        if (! in_array($response->status(), [200, 207], true)) {
            return [];
        }

        $events = [];
        if (preg_match_all('~<(?:\w+:)?calendar-data[^>]*>(.*?)</(?:\w+:)?calendar-data>~s', $response->body(), $m)) {
            foreach ($m[1] as $ics) {
                $events = array_merge($events, $this->feed->parse(html_entity_decode($ics, ENT_QUOTES | ENT_XML1)));
            }
        }

        return $events;
    }

    public function publish(User $user, Interview $interview): bool
    {
        if (! $this->isConfigured($user) || ! $interview->starts_at) {
            return false;
        }
        try {
            return $this->client($user)->withHeaders(['Content-Type' => 'text/calendar; charset=utf-8'])
                ->withBody($this->builder->build(collect([$interview])), 'text/calendar')
                ->put($this->resource($user, $interview))->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function remove(User $user, Interview $interview): bool
    {
        if (! $this->isConfigured($user)) {
            return false;
        }
        try {
            $status = $this->client($user)->delete($this->resource($user, $interview))->status();

            return $status < 300 || $status === 404;
        } catch (\Throwable) {
            return false;
        }
    }

    private function resource(User $user, Interview $interview): string
    {
        return rtrim($user->caldav_url, '/').'/talenthub-interview-'.$interview->id.'.ics';
    }

    private function client(User $user)
    {
        $http = Http::timeout(8)->withoutRedirecting();

        return $user->caldav_username ? $http->withBasicAuth($user->caldav_username, (string) $user->caldav_password) : $http;
    }
}
