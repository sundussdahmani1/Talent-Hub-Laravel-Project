@extends('layouts.app')
@section('title', __('Équipe'))
@section('content')
<div class="page-head"><div><h1>{{ __('Équipe') }}</h1><p>{{ $usage['users']['used'] }}{{ $usage['users']['limit'] ? ' / '.$usage['users']['limit'] : '' }} {{ __('utilisateurs') }}</p></div></div>
<table class="ledger"><thead><tr><th>{{ __('Nom') }}</th><th>{{ __('Rôle') }}</th><th></th></tr></thead><tbody>
@foreach ($members as $m)
    <tr><td><b>{{ $m->name }}</b><div class="muted small">{{ $m->email }}</div></td>
        <td>@if ($m->id === auth()->id()){{ __($m->roleLabel()) }}@else
            <form class="row" method="post" action="{{ route('team.update', $m->id) }}">@csrf @method('PUT')
                <select name="role" aria-label="{{ __('Rôle') }}" style="width:auto">@foreach (['company_admin' => 'Administrateur', 'recruiter' => 'Recruteur', 'manager' => 'Responsable de recrutement', 'agency' => 'Cabinet de recrutement'] as $k => $v)<option value="{{ $k }}" @selected($m->role === $k)>{{ __($v) }}</option>@endforeach</select>
                <button class="btn ghost small">{{ __('Changer') }}</button></form>@endif</td>
        <td class="right">@if ($m->id !== auth()->id())<form class="inline" method="post" action="{{ route('team.destroy', $m->id) }}" data-confirm="{{ __('Supprimer ce compte ?') }}">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Supprimer') }}</button></form>@endif</td></tr>
@endforeach</tbody></table>
<div class="block"><h2>{{ __('Ajouter un collègue') }}</h2>
<form method="post" action="{{ route('team.store') }}" class="grid3" style="max-width:820px;align-items:end">@csrf
    <div class="field"><label for="n">{{ __('Nom') }}</label><input id="n" type="text" name="name" required></div>
    <div class="field"><label for="e">{{ __('Adresse e-mail') }}</label><input id="e" type="email" name="email" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="r">{{ __('Rôle') }}</label><select id="r" name="role"><option value="recruiter">{{ __('Recruteur') }}</option><option value="manager">{{ __('Responsable de recrutement') }}</option><option value="agency">{{ __('Cabinet de recrutement') }}</option><option value="company_admin">{{ __('Administrateur') }}</option></select></div>
    <div><button class="btn">{{ __('Créer le compte') }}</button></div>
</form>
<p class="muted small">{{ __('Un mot de passe provisoire est généré, à transmettre à la personne.') }}</p></div>
@endsection
