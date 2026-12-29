<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head')
    <title>@yield('title') | TalentHub</title>
</head>
<body class="auth">
<aside class="aside">
    <a href="{{ route('home') }}" class="aside-logo"><img src="{{ asset('img/logo-hd.png') }}" width="703" height="200" alt="TalentHub"></a>
    <div class="aside-bottom">
        <p>{{ __('Le recrutement, avec les personnes au centre.') }}</p>
        <div>@include('partials.langs')</div>
    </div>
</aside>
<main class="form">
    @include('partials.flash')
    @yield('content')
</main>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
