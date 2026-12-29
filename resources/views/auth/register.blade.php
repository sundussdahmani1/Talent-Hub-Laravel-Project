@extends('layouts.auth')
@section('title', __('Créer un espace'))
@section('content')
<h1>{{ __('Créer l\'espace de votre entreprise') }}</h1>
<form method="post" action="{{ route('register.post') }}">
    @csrf
    <div class="field">
        <label for="company_name">{{ __('Nom de l\'entreprise ou du cabinet') }}</label>
        <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" required>
        @error('company_name')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="type">{{ __('Vous êtes') }}</label>
        <select id="type" name="type">
            <option value="employer" @selected(old('type') === 'employer')>{{ __('Une entreprise qui recrute pour elle-même') }}</option>
            <option value="agency" @selected(old('type') === 'agency')>{{ __('Un cabinet qui recrute pour ses clients') }}</option>
        </select>
    </div>
    <div class="grid2">
        <div class="field">
            <label for="name">{{ __('Votre nom') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
            @error('name')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="email">{{ __('Adresse e-mail') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="grid2">
        <div class="field">
            <label for="password">{{ __('Mot de passe') }} <span class="hint">{{ __('10 caractères minimum') }}</span></label>
            <input id="password" type="password" name="password" required minlength="10" autocomplete="new-password">
            @include('partials.show-password', ['target' => 'password'])
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">{{ __('Confirmer le mot de passe') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            @include('partials.show-password', ['target' => 'password_confirmation'])
        </div>
    </div>
    <button class="btn">{{ __('Créer mon espace') }}</button>
</form>
<p class="muted" style="margin-top:1.2rem">{{ __('Déjà un compte ?') }} <a href="{{ route('login') }}">{{ __('Se connecter') }}</a></p>
@endsection
