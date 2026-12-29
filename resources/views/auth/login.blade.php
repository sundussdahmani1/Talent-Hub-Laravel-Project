@extends('layouts.auth')
@section('title', __('Connexion'))
@section('content')
<h1>{{ __('Connexion') }}</h1>
<form method="post" action="{{ route('login.post') }}">
    @csrf
    <div class="field">
        <label for="email">{{ __('Adresse e-mail') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        @error('email')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="password">{{ __('Mot de passe') }}</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        @include('partials.show-password', ['target' => 'password'])
    </div>
    <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Rester connecté sur cet appareil') }}</label>
    <p style="margin-top:1.2rem"><button class="btn">{{ __('Se connecter') }}</button></p>
</form>
<p class="muted">{{ __('Pas encore d\'espace ?') }} <a href="{{ route('register') }}">{{ __('Créer le mien') }}</a></p>
@endsection
