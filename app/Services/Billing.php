<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Invoice;
use App\Support\Tenant;

class Billing
{
    /** Émet la facture de la période échue et avance la date de renouvellement d'un mois. */
    public function invoiceDue(Company $company): ?Invoice
    {
        if (! $company->renews_at || $company->renews_at->isFuture() || $company->status !== 'active') {
            return null;
        }

        $plan = $company->planLimits();
        $start = $company->renews_at->copy();
        $end = $start->copy()->addMonth()->subDay();

        $invoice = Tenant::within($company->id, function () use ($company, $plan, $start, $end) {
            $seq = Invoice::count() + 1;

            return Invoice::create([
                'number' => sprintf('TH-%s-%03d-%04d', $start->format('Ym'), $company->id, $seq),
                'plan' => $company->plan,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'amount' => (int) $plan['price'],
                'status' => $plan['price'] > 0 ? 'due' : 'paid',
                'paid_at' => $plan['price'] > 0 ? null : now(),
                'issued_at' => now(),
            ]);
        });

        $company->update(['renews_at' => $start->copy()->addMonth()->toDateString()]);

        return $invoice;
    }
}
