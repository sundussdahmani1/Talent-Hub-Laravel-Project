<?php

namespace App\Console\Commands;

use App\Services\Retention;
use Illuminate\Console\Command;

class PurgeExpiredCandidates extends Command
{
    protected $signature = 'talenthub:purge';

    protected $description = 'Anonymise les candidats dont la durée de conservation est échue';

    public function handle(Retention $retention): int
    {
        $this->info($retention->purge().' candidat(s) anonymisé(s).');

        return self::SUCCESS;
    }
}
