<?php

namespace App\Services\Scheduling;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SlotFinder
{
    private const STEP_MINUTES = 30;

    public function __construct(private CalendarProvider $calendar) {}

    /**
     * Propose des créneaux où tous les intervenants obligatoires sont libres.
     *
     * @param  Collection<int,User>  $required
     * @return array<int,array{0:Carbon,1:Carbon}> créneaux en UTC
     */
    public function find(Collection $required, int $minutes, string $timezone, int $days = 14, int $max = 5, ?int $ignoreInterviewId = null): array
    {
        $earliest = now()->addHours(4);
        $horizon = now()->addDays($days + 1);
        $busy = $required->mapWithKeys(fn (User $u) => [$u->id => $this->calendar->busy($u, now(), $horizon, $ignoreInterviewId)]);
        $hours = $required->mapWithKeys(fn (User $u) => [$u->id => $u->availabilities->groupBy('weekday')]);

        $slots = [];
        $cursor = $earliest->copy()->setTimezone($timezone)->startOfDay();
        $last = $horizon->copy()->setTimezone($timezone)->endOfDay();
        $skipUntil = null;

        while ($cursor <= $last && count($slots) < $max) {
            for ($m = 0; $m < 24 * 60; $m += self::STEP_MINUTES) {
                $start = $cursor->copy()->addMinutes($m);
                $end = $start->copy()->addMinutes($minutes);
                if ($start < $earliest || ($skipUntil && $start < $skipUntil)) {
                    continue;
                }
                if ($this->everyoneFree($required, $hours, $busy, $start, $end, $timezone)) {
                    $slots[] = [$start->copy()->utc(), $end->copy()->utc()];
                    $skipUntil = $start->copy()->addHours(2); // espace les propositions
                    if (count($slots) >= $max) {
                        break;
                    }
                }
            }
            $cursor->addDay()->startOfDay();
            $skipUntil = null;
        }

        return $slots;
    }

    /** Règle de gestion : un créneau n'est valide que si tous les intervenants obligatoires sont libres à cet instant. */
    public function isFree(Collection $required, Carbon $start, Carbon $end, string $timezone, ?int $ignoreInterviewId = null): bool
    {
        $busy = $required->mapWithKeys(fn (User $u) => [$u->id => $this->calendar->busy($u, $start->copy()->subDay(), $end->copy()->addDay(), $ignoreInterviewId)]);
        $hours = $required->mapWithKeys(fn (User $u) => [$u->id => $u->availabilities->groupBy('weekday')]);

        return $this->everyoneFree($required, $hours, $busy, $start->copy()->setTimezone($timezone), $end->copy()->setTimezone($timezone), $timezone);
    }

    private function everyoneFree(Collection $users, Collection $hours, Collection $busy, Carbon $start, Carbon $end, string $tz): bool
    {
        $startLocal = $start->copy()->setTimezone($tz);
        $endLocal = $end->copy()->setTimezone($tz);
        if (! $startLocal->isSameDay($endLocal)) {
            return false;
        }

        foreach ($users as $user) {
            $windows = $hours[$user->id][$startLocal->dayOfWeekIso] ?? collect();
            $inside = $windows->contains(function ($w) use ($startLocal, $endLocal) {
                $from = $startLocal->copy()->setTimeFromTimeString($w->start_time);
                $to = $startLocal->copy()->setTimeFromTimeString($w->end_time);

                return $startLocal >= $from && $endLocal <= $to;
            });
            if (! $inside) {
                return false;
            }
            foreach ($busy[$user->id] as [$bs, $be]) {
                if ($start < $be && $end > $bs) {
                    return false;
                }
            }
        }

        return true;
    }
}
