<?php

namespace App\Console\Commands;

use App\Models\JobOffer;
use App\Support\Tenant;
use Illuminate\Console\Command;

class CloseExpiredOffers extends Command
{
    protected $signature = 'talenthub:close-expired';

    protected $description = 'Clôture les offres dont la date de clôture est dépassée';

    public function handle(): int
    {
        $n = Tenant::bypass(fn () => JobOffer::where('status', 'published')
            ->whereNotNull('closes_at')->where('closes_at', '<', now()->toDateString())
            ->update(['status' => 'closed']));
        $this->info("$n offre(s) clôturée(s).");

        return self::SUCCESS;
    }
}
