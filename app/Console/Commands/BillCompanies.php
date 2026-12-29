<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Services\Billing;
use Illuminate\Console\Command;

class BillCompanies extends Command
{
    protected $signature = 'talenthub:bill';

    protected $description = 'Émet les factures récurrentes des entreprises dont le renouvellement est échu';

    public function handle(Billing $billing): int
    {
        $n = 0;
        foreach (Company::where('status', 'active')->whereNotNull('renews_at')->whereDate('renews_at', '<=', now())->get() as $company) {
            // rattrape plusieurs mois si la commande n'a pas tourné
            for ($i = 0; $i < 12 && $billing->invoiceDue($company->fresh()); $i++) {
                $n++;
            }
        }
        $this->info("$n facture(s) émise(s).");

        return self::SUCCESS;
    }
}
