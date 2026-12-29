<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanyBootstrap;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Espaces clients d'un cabinet de recrutement : chaque client reste un espace cloisonné. */
class WorkspaceController extends Controller
{
    public function index(Request $request)
    {
        $agency = $this->agency($request);

        return Inertia::render('Workspace/Resources', [
            'type' => 'workspaces',
            'clients' => Company::where('parent_agency_id', $agency->id)->orderBy('name')->get(['id', 'name', 'slug']),
            'agency' => ['name' => $agency->name],
        ]);
    }

    public function store(Request $request, CompanyBootstrap $bootstrap)
    {
        $agency = $this->agency($request);
        $name = $request->validate(['name' => 'required|string|max:120'])['name'];

        $slug = Str::slug($name) ?: 'client';
        $base = $slug;
        for ($i = 2; Company::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        $client = Company::create([
            'name' => $name, 'slug' => $slug, 'parent_agency_id' => $agency->id,
            'plan' => $agency->plan, 'renews_at' => $agency->renews_at,
        ]);
        $bootstrap->run($client);
        Audit::log('workspace.created', $client, [], $agency->id);

        return back()->with('ok', __('Espace client créé.'));
    }

    public function switch(Request $request)
    {
        $agency = $this->agency($request);
        $id = (int) $request->input('company_id');

        if ($id === $agency->id) {
            session()->forget('active_company_id');
        } else {
            Company::where('id', $id)->where('parent_agency_id', $agency->id)->firstOrFail();
            session(['active_company_id' => $id]);
        }

        return redirect()->route('dashboard');
    }

    private function agency(Request $request): Company
    {
        $own = Company::findOrFail($request->user()->company_id);
        abort_unless($own->type === 'agency', 403);

        return $own;
    }
}
