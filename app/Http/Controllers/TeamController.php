<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CompanyBootstrap;
use App\Services\Quota;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TeamController extends Controller
{
    public function index()
    {
        return Inertia::render('Workspace/Resources', [
            'type' => 'team',
            'members' => User::where('company_id', app('company')->id)->orderBy('name')->get(['id', 'name', 'email', 'role']),
            'usage' => Quota::usage(app('company')),
        ]);
    }

    public function store(Request $request, CompanyBootstrap $bootstrap)
    {
        if (! Quota::allows(app('company'), 'users')) {
            return back()->with('error', __('Votre plan a atteint sa limite d\'utilisateurs.'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'role' => 'required|in:company_admin,recruiter,manager,agency',
        ]);

        $password = Str::password(14, symbols: false);
        $user = User::create($data + [
            'email' => mb_strtolower($data['email']),
            'company_id' => app('company')->id,
            'password' => $password,
            'calendar_token' => Str::random(40),
        ]);
        $bootstrap->defaultHours($user);
        Audit::log('user.created', $user, ['role' => $user->role]);

        return back()->with('ok', __('Compte créé. Mot de passe provisoire à transmettre : :pwd', ['pwd' => $password]));
    }

    public function update(Request $request, int $id)
    {
        $user = User::where('company_id', app('company')->id)->findOrFail($id);
        abort_if($user->id === $request->user()->id, 422, __('Vous ne pouvez pas modifier votre propre rôle.'));
        $user->update($request->validate(['role' => 'required|in:company_admin,recruiter,manager,agency']));
        Audit::log('user.role_changed', $user, ['role' => $user->role]);

        return back()->with('ok', __('Rôle mis à jour.'));
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::where('company_id', app('company')->id)->findOrFail($id);
        abort_if($user->id === $request->user()->id, 422, __('Vous ne pouvez pas supprimer votre propre compte.'));
        Audit::log('user.deleted', $user, ['email' => $user->email]);
        $user->delete();

        return back()->with('ok', __('Compte supprimé.'));
    }
}
