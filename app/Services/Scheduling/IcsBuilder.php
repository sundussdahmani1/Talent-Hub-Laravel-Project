<?php

namespace App\Services\Scheduling;

use App\Models\Interview;
use Illuminate\Support\Collection;

class IcsBuilder
{
    /** @param Collection<int,Interview> $interviews */
    public function build(Collection $interviews, string $name = 'TalentHub'): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TalentHub//FR', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:'.$this->esc($name)];

        foreach ($interviews as $i) {
            if (! $i->starts_at || ! $i->ends_at) {
                continue;
            }
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:interview-'.$i->id.'@talenthub';
            $lines[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART:'.$i->starts_at->copy()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTEND:'.$i->ends_at->copy()->utc()->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:'.$this->esc($i->title);
            if ($i->video_link) {
                $lines[] = 'URL:'.$i->video_link;
                $lines[] = 'DESCRIPTION:'.$this->esc('Visioconférence : '.$i->video_link);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    private function esc(string $text): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $text);
    }
}
