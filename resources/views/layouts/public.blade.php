<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
    <title>@yield('title', $company->name ?? 'TalentHub')</title>
    <meta name="description" content="@yield('description', ($company->tagline ?? '') ?: __('Offres d\'emploi et suivi de candidature'))">
    @stack('head')
</head>
<body class="public @yield('bodyclass')" @isset($company) style="--accent: {{ $company->theme_color }}" @endisset>
<a class="skip" href="#main">{{ __('Aller au contenu') }}</a>
<header class="pub-head">
    <div class="in">
        @isset($company)
            <strong class="company-brand"><a href="{{ route('career.index', $company->slug) }}" style="text-decoration:none">@if ($company->logo_path)<img src="{{ route('career.logo', $company->slug) }}" alt="" height="38" style="height:38px;width:auto;vertical-align:middle;margin-inline-end:10px">@endif{{ $company->name }}</a></strong>
        @else
            <a href="{{ route('home') }}" class="brand-link"><img class="brand-logo" src="{{ asset('img/logo-hd.png') }}" width="703" height="200" alt="TalentHub"></a>
        @endisset
        @include('partials.langs')
    </div>
</header>
<main id="main" class="pub-wrap">
    @include('partials.flash')
    @yield('content')
</main>
<footer class="pub-foot">{{ __('Vos données sont traitées uniquement pour ce recrutement.') }} <img src="{{ asset('img/wordmark.png') }}" alt="TalentHub"></footer>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
