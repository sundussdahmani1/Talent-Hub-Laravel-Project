<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Quota;

class BillingController extends Controller
{
    public function index()
    {
        $company = app('company');

        return view('settings.billing', [
            'invoices' => Invoice::latest('issued_at')->get(),
            'plan' => $company->planLimits(),
            'usage' => Quota::usage($company),
        ]);
    }

    /** Facture imprimable (Fichier, Imprimer, Enregistrer en PDF depuis le navigateur). */
    public function show(int $id)
    {
        return view('settings.invoice', ['invoice' => Invoice::findOrFail($id)]);
    }
}
