@extends('layouts.app')
@section('title', __('Candidats'))
@section('content')
<div class="page-head"><div><h1>{{ __('Base de candidats') }}</h1><p>{{ __('Recherchez dans tous les profils conservés, y compris ceux des offres passées.') }}</p></div></div>
<form class="toolbar" method="get">
    <div class="field"><label for="q">{{ __('Recherche libre') }}</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('nom, e-mail, mot du CV') }}"></div>
    <div class="field"><label for="skill">{{ __('Compétence') }}</label>
        <select id="skill" name="skill"><option value="">{{ __('Toutes') }}</option>@foreach ($skillFacets as $s => $n)<option value="{{ $s }}" @selected(request('skill') === $s)>{{ $s }} ({{ $n }})</option>@endforeach</select></div>
    <div class="field"><label for="city">{{ __('Ville') }}</label>
        <select id="city" name="city"><option value="">{{ __('Toutes') }}</option>@foreach ($cities as $c => $n)<option value="{{ $c }}" @selected(request('city') === $c)>{{ $c }} ({{ $n }})</option>@endforeach</select></div>
    <div class="field"><label for="level">{{ __('Niveau') }}</label>
        <select id="level" name="level"><option value="">{{ __('Tous') }}</option>@foreach (['junior' => 'Junior (moins de 2 ans)', 'confirme' => 'Confirmé (2 à 5 ans)', 'senior' => 'Senior (plus de 5 ans)'] as $k => $v)<option value="{{ $k }}" @selected(request('level') === $k)>{{ __($v) }}</option>@endforeach</select></div>
    <div class="field"><label for="available_by">{{ __('Disponible avant le') }}</label><input id="available_by" type="date" name="available_by" value="{{ request('available_by') }}"></div>
    <div class="field"><label for="tag">{{ __('Étiquette') }}</label><input id="tag" type="text" name="tag" value="{{ request('tag') }}" style="width:130px"></div>
    <button class="btn ghost small">{{ __('Chercher') }}</button>
</form>
@if ($candidates->isEmpty())
    <p class="muted">{{ __('Aucun candidat ne correspond à cette recherche.') }}</p>
@else
<form method="post" action="{{ route('lists.add') }}">@csrf
<div class="toolbar" style="margin-bottom:.6rem">
    <div class="field"><label for="list_id">{{ __('Ajouter la sélection au vivier') }}</label><select id="list_id" name="list_id"><option value="">-</option>@foreach ($lists as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
    <div class="field"><label for="new_name">{{ __('ou nouveau vivier') }}</label><input id="new_name" type="text" name="new_name"></div>
    <button class="btn ghost small">{{ __('Ajouter') }}</button> <a class="btn quiet small" href="{{ route('lists.index') }}">{{ __('Voir les viviers') }}</a>
</div>
<div class="table-wrap"><table class="ledger">
    <thead><tr><th></th><th>{{ __('Nom') }}</th><th>{{ __('Ville') }}</th><th>{{ __('Expérience') }}</th><th>{{ __('Compétences') }}</th><th class="right">{{ __('Candidatures') }}</th></tr></thead>
    <tbody>
    @foreach ($candidates as $c)
        <tr><td><input type="checkbox" name="candidate_ids[]" value="{{ $c->id }}" aria-label="{{ __('Sélectionner') }} {{ $c->name }}"></td><td><a href="{{ route('candidates.show', $c->id) }}"><b>{{ $c->name }}</b></a><div class="muted small">{{ $c->email }}</div></td>
            <td>{{ $c->city }}</td><td>{{ $c->years_experience !== null ? $c->years_experience.' '.__('ans') : '' }}</td>
            <td>@foreach (array_slice($c->skills ?? [], 0, 5) as $s)<span class="tag">{{ $s }}</span> @endforeach @foreach ($c->tags ?? [] as $t)<span class="tag blue">{{ $t }}</span> @endforeach</td>
            <td class="right">{{ $c->applications_count }}</td></tr>
    @endforeach
    </tbody></table></div>
</form>
{{ $candidates->links() }}
@endif
@endsection
