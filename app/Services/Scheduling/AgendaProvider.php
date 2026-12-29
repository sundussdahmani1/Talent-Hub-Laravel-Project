<?php

namespace App\Services\Scheduling;

use App\Models\Interview;
use App\Models\User;
use App\Support\Tenant;
use Carbon\Carbon;

/**
 * Occupations d'un intervenant : entretiens confirmés dans TalentHub (toutes entreprises, seules les heures
 * sont lues) et événements de son agenda externe (CalDAV, sinon lien iCalendar en lecture).
 */
class AgendaProvider implements CalendarProvider
{
    public function __construct(private IcsFeed $feed, private CalDavClient $caldav) {}

    public function busy(User $user, Carbon $from, Carbon $to, ?int $ignoreInterviewId = null): array
    {
        $busy = [];

        $interviews = Tenant::bypass(fn () => Interview::query()
            ->where('status', 'confirmed')
            ->when($ignoreInterviewId, fn ($q) => $q->where('id', '!=', $ignoreInterviewId))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->get(['starts_at', 'ends_at']));

        foreach ($interviews as $interview) {
            $busy[] = [$interview->starts_at->copy(), $interview->ends_at->copy()];
        }

        $external = $this->caldav->isConfigured($user)
            ? $this->caldav->busy($user, $from, $to)
            : ($user->calendar_ics_url ? $this->feed->events($user->calendar_ics_url) : []);

        foreach ($external as [$start, $end]) {
            if ($start < $to && $end > $from) {
                $busy[] = [$start, $end];
            }
        }

        return $busy;
    }
}
