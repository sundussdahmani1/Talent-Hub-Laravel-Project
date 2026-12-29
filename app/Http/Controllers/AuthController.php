<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyBootstrap;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('Adresse e-mail ou mot de passe incorrect.')]);
        }

        $request->session()->regenerate();
        $user = Auth::user();
        if ($user->role === 'service_admin') {
            return redirect()->route('admin.index');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:120',
            'type' => 'required|in:employer,agency',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:10|confirmed',
        ]);

        $slug = Str::slug($data['company_name']) ?: 'entreprise';
        $base = $slug;
        for ($i = 2; Company::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        $company = Company::create([
            'name' => $data['company_name'],
            'slug' => $slug,
            'type' => $data['type'],
            'renews_at' => now()->addMonth()->toDateString(),
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'],
            'role' => 'company_admin',
            'calendar_token' => Str::random(40),
        ]);

        app(CompanyBootstrap::class)->run($company, $user);
        Auth::login($user);
        $request->session()->regenerate();
        Audit::log('company.created', $company, [], $company->id);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
