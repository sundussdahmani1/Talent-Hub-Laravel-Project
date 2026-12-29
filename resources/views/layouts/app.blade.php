<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
    <title>@yield('title', 'TalentHub') | TalentHub</title>
</head>
<body class="app">
@php
    $u = auth()->user();
    $support = $u->role === 'service_admin' && session('support_company_id');
    $recruiting = $u->hasRole('company_admin', 'recruiter', 'agency') || $support;
    $isAdminNav = $u->hasRole('company_admin') || $support;
@endphp
<a class="skip" href="#main">{{ __('Aller au contenu') }}</a>
<aside class="side">
    <a class="brand" href="{{ $u->role === 'service_admin' ? route('admin.index') : route('dashboard') }}"><img src="{{ asset('img/logo-hd.png') }}" width="703" height="200" alt="TalentHub"></a>
    <nav aria-label="{{ __('Navigation principale') }}">
        @if ($u->role === 'service_admin' && ! $support)
            <a href="{{ route('admin.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>{{ __('Entreprises clientes') }}</a>
        @else
            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('Tableau de bord') }}</a>
            <a href="{{ route('offers.index') }}" @if (request()->routeIs('offers.*', 'applications.*')) aria-current="page" @endif>{{ __('Offres et candidatures') }}</a>
            <a href="{{ route('interviews.index') }}" @if (request()->routeIs('interviews.*')) aria-current="page" @endif>{{ __('Entretiens') }}</a>
            @if ($recruiting)
                <a href="{{ route('candidates.index') }}" @if (request()->routeIs('candidates.*')) aria-current="page" @endif>{{ __('Candidats') }}</a>
                <div class="group">{{ __('Préparer') }}</div>
                <a href="{{ route('tests.index') }}" @if (request()->routeIs('tests.*')) aria-current="page" @endif>{{ __('Tests en ligne') }}</a>
                <a href="{{ route('scorecards.index') }}" @if (request()->routeIs('scorecards.*')) aria-current="page" @endif>{{ __('Grilles d\'évaluation') }}</a>
                <a href="{{ route('templates.index') }}" @if (request()->routeIs('templates.*')) aria-current="page" @endif>{{ __('Modèles de messages') }}</a>
                <a href="{{ route('lists.index') }}" @if (request()->routeIs('lists.*')) aria-current="page" @endif>{{ __('Viviers de talents') }}</a>
                <a href="{{ route('fairness.index') }}" @if (request()->routeIs('fairness.*')) aria-current="page" @endif>{{ __('Équité du classement') }}</a>
            @endif
            <div class="group">{{ __('Mon espace') }}</div>
            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>{{ __('Mon profil et mon agenda') }}</a>
            @if ($u->company?->type === 'agency')
                <a href="{{ route('workspaces.index') }}" @if (request()->routeIs('workspaces.*')) aria-current="page" @endif>{{ __('Espaces clients') }}</a>
            @endif
            @if ($isAdminNav)
                <a href="{{ route('skills.index') }}" @if (request()->routeIs('skills.*')) aria-current="page" @endif>{{ __('Référentiel de compétences') }}</a>
                <a href="{{ route('billing.index') }}" @if (request()->routeIs('billing.*')) aria-current="page" @endif>{{ __('Facturation') }}</a>
                <a href="{{ route('team.index') }}" @if (request()->routeIs('team.*')) aria-current="page" @endif>{{ __('Équipe') }}</a>
                <a href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif>{{ __('Paramètres') }}</a>
                <a href="{{ route('audit.index') }}" @if (request()->routeIs('audit.*')) aria-current="page" @endif>{{ __('Journal d\'audit') }}</a>
            @endif
            @isset($company)
                <a href="{{ route('career.index', $company->slug) }}" target="_blank" rel="noopener">{{ __('Voir le site carrière') }}</a>
            @endisset
        @endif
    </nav>
</aside>
<div class="main-col">
    @if ($support)
        <div class="support-banner" role="status">{{ __('Mode support en lecture seule') }} : <b>{{ $company->name }}</b>. {{ __('Chaque page consultée est enregistrée.') }}
            <form class="inline" method="post" action="{{ route('admin.support.exit') }}">@csrf<button class="btn small">{{ __('Quitter le mode support') }}</button></form></div>
    @endif
    <header class="top">
        @if (($u->role !== 'service_admin' || $support) && $recruiting)
            <form class="search" action="{{ route('candidates.index') }}" role="search">
                <label class="sr" for="q" style="position:absolute;inset-inline-start:-999px">{{ __('Rechercher un candidat') }}</label>
                <input id="q" type="search" name="q" placeholder="{{ __('Rechercher un candidat, une compétence') }}" value="{{ request('q') }}">
            </form>
        @endif
        @if ($u->company?->type === 'agency')
            @php $workspaces = \App\Models\Company::where('parent_agency_id', $u->company_id)->orderBy('name')->get(); @endphp
            @if ($workspaces->isNotEmpty())
                <form action="{{ route('workspaces.switch') }}" method="post" class="row">
                    @csrf
                    <label for="ws" style="margin:0;font-weight:500">{{ __('Espace') }}</label>
                    <select id="ws" name="company_id" onchange="this.form.submit()" style="width:auto">
                        <option value="{{ $u->company_id }}">{{ $u->company->name }}</option>
                        @foreach ($workspaces as $w)
                            <option value="{{ $w->id }}" @selected(isset($company) && $company->id === $w->id)>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        @endif
        <div class="who">
            @include('partials.langs')
            <span>{{ $u->name }}@isset($company) <span class="muted small">({{ $company->name }})</span>@endisset</span>
            <form action="{{ route('logout') }}" method="post" class="inline">@csrf<button class="btn quiet small">{{ __('Se déconnecter') }}</button></form>
        </div>
    </header>
    <main id="main" class="page">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
