<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Public\CareerController;
use App\Models\Company;
use App\Support\Tenant;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Domaine propre d'une entreprise : la racine affiche directement son site carrière.
        $company = Company::where('career_domain', $request->getHost())->where('status', 'active')->first();
        if ($company) {
            Tenant::set($company->id);
            app()->instance('company', $company);
            view()->share('company', $company);

            return app(CareerController::class)->indexFor($request, $company);
        }

        return view('home');
    }

    public function locale(Request $request, string $locale)
    {
        if (array_key_exists($locale, config('talenthub.locales'))) {
            session(['locale' => $locale]);
            if ($user = $request->user()) {
                $user->update(['locale' => $locale]);
            }
        }

        $returnTo = $request->query('return');
        if (is_string($returnTo) && str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//') && ! preg_match('/[\r\n]/', $returnTo)) {
            return redirect()->to($returnTo);
        }

        return redirect()->back(fallback: route('home'));
    }
}
