<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\JobOffer;
use App\Models\User;
use App\Support\Audit;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** Console du service : tenants, plans, statut. Aucune donnée de candidat n'y est lisible, seulement des compteurs. */
class AdminController extends Controller
{
    public function index()
    {
        $companies = Company::orderBy('name')->get();
        $counts = Tenant::bypass(fn () => [
            'users' => User::selectRaw('company_id, count(*) n')->groupBy('company_id')->pluck('n', 'company_id'),
            'offers' => JobOffer::selectRaw('company_id, count(*) n')->groupBy('company_id')->pluck('n', 'company_id'),
            'applications' => Application::selectRaw('company_id, count(*) n')->groupBy('company_id')->pluck('n', 'company_id'),
            'candidates' => Candidate::selectRaw('company_id, count(*) n')->groupBy('company_id')->pluck('n', 'company_id'),
        ]);
        Audit::log('admin.console_viewed');

        return view('admin.index', compact('companies', 'counts'));
    }

    /** Ouvre un accès support en lecture seule, avec un motif obligatoire conservé dans le journal d'audit de l'entreprise. */
    public function support(Request $request, int $id)
    {
        $company = Company::findOrFail($id);
        $reason = $request->validate(['reason' => 'required|string|min:8|max:250'])['reason'];

        session(['support_company_id' => $company->id, 'support_reason' => $reason]);
        Audit::log('support.opened', $company, ['reason' => $reason], $company->id);

        return redirect()->route('dashboard');
    }

    public function supportExit()
    {
        if ($id = session('support_company_id')) {
            Audit::log('support.closed', null, [], (int) $id);
        }
        session()->forget(['support_company_id', 'support_reason']);

        return redirect()->route('admin.index');
    }

    public function invoices()
    {
        $invoices = Tenant::bypass(fn () => Invoice::with('company')->latest('issued_at')->limit(300)->get());
        $compliance = Tenant::bypass(fn () => [
            'overdue_candidates' => Candidate::whereNull('anonymized_at')->whereNotNull('retention_until')->where('retention_until', '<', now()->subDays(2)->toDateString())->count(),
        ]);
        Audit::log('admin.invoices_viewed');

        return view('admin.invoices', compact('invoices', 'compliance'));
    }

    public function markPaid(int $id)
    {
        $invoice = Tenant::bypass(fn () => Invoice::findOrFail($id));
        $invoice->update(['status' => 'paid', 'paid_at' => now()]);
        Audit::log('admin.invoice_paid', $invoice, [], $invoice->company_id);

        return back()->with('ok', __('Facture marquée comme payée.'));
    }

    public function plan(Request $request, int $id)
    {
        $company = Company::findOrFail($id);
        $company->update($request->validate(['plan' => 'required|in:'.implode(',', array_keys(config('talenthub.plans')))]));
        Audit::log('admin.plan_changed', $company, ['plan' => $company->plan], $company->id);

        return back()->with('ok', __('Plan mis à jour.'));
    }

    public function status(int $id)
    {
        $company = Company::findOrFail($id);
        $company->update(['status' => $company->status === 'active' ? 'suspended' : 'active']);
        Audit::log('admin.status_changed', $company, ['status' => $company->status], $company->id);

        return back()->with('ok', __('Statut mis à jour.'));
    }
}
