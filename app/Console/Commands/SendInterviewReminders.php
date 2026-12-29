<?php

namespace App\Console\Commands;

use App\Models\Interview;
use App\Services\MessageService;
use App\Support\Tenant;
use Illuminate\Console\Command;

class SendInterviewReminders extends Command
{
    protected $signature = 'talenthub:remind';

    protected $description = 'Envoie un rappel aux candidats dont l\'entretien a lieu dans les 24 prochaines heures';

    public function handle(MessageService $messages): int
    {
        $sent = 0;
        $due = Tenant::bypass(fn () => Interview::where('status', 'confirmed')
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addDay()])->get());

        foreach ($due as $interview) {
            Tenant::within($interview->company_id, function () use ($interview, $messages, &$sent) {
                $messages->sendKind($interview->application, 'reminder');
                $interview->update(['reminder_sent_at' => now()]);
                $sent++;
            });
        }

        $this->info("$sent rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
