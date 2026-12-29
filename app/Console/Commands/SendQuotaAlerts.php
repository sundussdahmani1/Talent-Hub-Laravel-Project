<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use App\Services\Quota;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/** Prévient les administrateurs quand un quota du plan dépasse 80 %, au plus une fois par mois et par quota. */
class SendQuotaAlerts extends Command
{
    protected $signature = 'talenthub:quota-alerts';

    protected $description = 'Envoie les alertes de quota aux administrateurs';

    public function handle(): int
    {
        $labels = ['offers' => __('offres actives'), 'users' => __('utilisateurs'), 'applications' => __('candidatures ce mois-ci')];
        $sent = 0;

        foreach (Company::where('status', 'active')->get() as $company) {
            foreach (Quota::usage($company) as $key => $u) {
                if ($u['pct'] === null || $u['pct'] < 80) {
                    continue;
                }
                if (! Cache::add('quota-alert:'.$company->id.':'.$key.':'.now()->format('Ym'), 1, now()->addMonth())) {
                    continue;
                }
                foreach (User::where('company_id', $company->id)->where('role', 'company_admin')->get() as $admin) {
                    Mail::raw(__('Votre espace :name a utilisé :used sur :limit (:label).', ['name' => $company->name, 'used' => $u['used'], 'limit' => $u['limit'], 'label' => $labels[$key]]),
                        fn ($m) => $m->to($admin->email)->subject(__('Quota bientôt atteint')));
                    $sent++;
                }
            }
        }
        $this->info("$sent alerte(s) envoyée(s).");

        return self::SUCCESS;
    }
}
