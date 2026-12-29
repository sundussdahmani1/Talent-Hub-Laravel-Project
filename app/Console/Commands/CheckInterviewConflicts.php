<?php

namespace App\Console\Commands;

use App\Models\Interview;
use App\Models\User;
use App\Services\Scheduling\CalendarProvider;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Détecte les entretiens confirmés qui entrent en conflit avec une modification faite dans un agenda externe,
 * pour que l'entretien reste cohérent : le recruteur est prévenu et peut proposer de nouveaux créneaux.
 */
class CheckInterviewConflicts extends Command
{
    protected $signature = 'talenthub:check-conflicts';

    protected $description = 'Signale les entretiens confirmés en conflit avec un agenda externe';

    public function handle(CalendarProvider $calendar): int
    {
        $flagged = 0;

        $interviews = Tenant::bypass(fn () => Interview::with('participants.user', 'application.candidate')
            ->where('status', 'confirmed')->where('starts_at', '>', now())->where('starts_at', '<', now()->addDays(30))->get());

        foreach ($interviews as $interview) {
            $names = [];
            foreach ($interview->participants->where('required', true) as $participant) {
                if (! $participant->user) {
                    continue;
                }
                $busy = $calendar->busy($participant->user, $interview->starts_at, $interview->ends_at, $interview->id);
                foreach ($busy as [$start, $end]) {
                    if ($start < $interview->ends_at && $end > $interview->starts_at) {
                        $names[] = $participant->user->name;
                        break;
                    }
                }
            }

            $already = $interview->conflict_detected_at !== null;
            if ($names) {
                $interview->update(['conflict_detected_at' => $interview->conflict_detected_at ?? now(), 'conflict_note' => implode(', ', $names)]);
                $flagged++;
                if (! $already && ($creator = $interview->created_by ? User::find($interview->created_by) : null)) {
                    Mail::raw(__("Un conflit d'agenda a été détecté pour l'entretien « :title » avec :name (indisponible : :who). Ouvrez la candidature pour proposer de nouveaux créneaux.", [
                        'title' => $interview->title, 'name' => $interview->application->candidate->name, 'who' => implode(', ', $names),
                    ]), fn ($m) => $m->to($creator->email)->subject(__('Conflit d\'agenda sur un entretien')));
                }
            } elseif ($already) {
                $interview->update(['conflict_detected_at' => null, 'conflict_note' => null]);
            }
        }

        $this->info("$flagged conflit(s) détecté(s).");

        return self::SUCCESS;
    }
}
