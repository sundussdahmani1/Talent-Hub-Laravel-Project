<?php

namespace App\Services\Scheduling;

use App\Models\User;
use Carbon\Carbon;

interface CalendarProvider
{
    /** @return array<int,array{0:Carbon,1:Carbon}> plages occupées de l'utilisateur entre $from et $to (UTC) */
    public function busy(User $user, Carbon $from, Carbon $to, ?int $ignoreInterviewId = null): array;
}
