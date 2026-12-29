<?php

namespace Tests\Unit;

use App\Models\Availability;
use App\Models\User;
use App\Services\Scheduling\CalendarProvider;
use App\Services\Scheduling\SlotFinder;
use Carbon\Carbon;
use Tests\TestCase;

class SlotFinderTest extends TestCase
{
    private function user(int $id, array $ranges): User
    {
        $user = new User;
        $user->id = $id;
        $user->setRelation('availabilities', collect(array_map(fn ($r) => new Availability(['weekday' => $r[0], 'start_time' => $r[1], 'end_time' => $r[2]]), $ranges)));

        return $user;
    }

    private function calendar(array $busy = []): CalendarProvider
    {
        return new class($busy) implements CalendarProvider
        {
            public function __construct(private array $busy) {}

            public function busy(User $user, Carbon $from, Carbon $to, ?int $ignoreInterviewId = null): array
            {
                return $this->busy[$user->id] ?? [];
            }
        };
    }

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-21 06:00:00', 'UTC')); // un lundi
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_slots_fall_inside_everyones_hours(): void
    {
        $a = $this->user(1, [[1, '09:00', '12:00'], [2, '09:00', '12:00']]);
        $b = $this->user(2, [[1, '11:00', '17:00'], [2, '14:00', '17:00']]);

        $slots = (new SlotFinder($this->calendar()))->find(collect([$a, $b]), 60, 'Africa/Casablanca', 7, 5);

        $this->assertNotEmpty($slots);
        foreach ($slots as [$start]) {
            $local = $start->copy()->setTimezone('Africa/Casablanca');
            $this->assertSame(1, $local->dayOfWeekIso, 'Seul le lundi a une plage commune.');
            $this->assertGreaterThanOrEqual(11, $local->hour);
            $this->assertLessThan(12, $local->hour);
        }
    }

    public function test_busy_time_is_never_proposed_and_a_busy_slot_is_not_free(): void
    {
        $a = $this->user(1, [[1, '09:00', '17:00']]);
        $busyStart = Carbon::parse('2026-12-21 10:00:00', 'UTC');
        $busy = [1 => [[$busyStart, $busyStart->copy()->addHours(3)]]];
        $finder = new SlotFinder($this->calendar($busy));

        foreach ($finder->find(collect([$a]), 60, 'Africa/Casablanca', 1, 10) as [$start, $end]) {
            $this->assertTrue($end <= $busyStart || $start >= $busyStart->copy()->addHours(3));
        }

        $this->assertFalse($finder->isFree(collect([$a]), $busyStart->copy()->addHour(), $busyStart->copy()->addHours(2), 'Africa/Casablanca'));
        $this->assertTrue($finder->isFree(collect([$a]), $busyStart->copy()->addHours(4), $busyStart->copy()->addHours(5), 'Africa/Casablanca'));
    }

    public function test_no_common_hours_gives_no_slot(): void
    {
        $a = $this->user(1, [[1, '09:00', '10:00']]);
        $b = $this->user(2, [[1, '15:00', '16:00']]);

        $this->assertSame([], (new SlotFinder($this->calendar()))->find(collect([$a, $b]), 60, 'Africa/Casablanca', 7));
    }
}
