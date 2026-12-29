<?php

namespace App\Jobs;

use App\Models\Interview;
use App\Services\Scheduling\CalDavClient;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Publie (ou retire) un entretien dans les agendas CalDAV de ses intervenants. */
class PublishInterviewToCalendars implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $interviewId, public string $action = 'publish') {}

    public function handle(CalDavClient $caldav): void
    {
        Tenant::bypass(function () use ($caldav) {
            $interview = Interview::with('participants.user')->find($this->interviewId);
            if (! $interview) {
                return;
            }
            foreach ($interview->participants as $participant) {
                if (! $participant->user) {
                    continue;
                }
                $this->action === 'publish' ? $caldav->publish($participant->user, $interview) : $caldav->remove($participant->user, $interview);
            }
        });
    }
}
