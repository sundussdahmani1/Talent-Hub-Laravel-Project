@extends('layouts.app')
@section('title', $candidate->name)
@section('content')
<div class="page-head">
    <div><h1>{{ $candidate->name }}</h1><p>{{ $candidate->email }}{{ $candidate->phone ? ' , '.$candidate->phone : '' }}</p></div>
    <div class="row">
        <a class="btn ghost small" href="{{ route('candidates.export', $candidate->id) }}">{{ __('Exporter ses données') }}</a>
        <form class="inline" method="post" action="{{ route('candidates.anonymize', $candidate->id) }}" data-confirm="{{ __('Supprimer définitivement les données personnelles de ce candidat ?') }}">@csrf<button class="btn danger small">{{ __('Supprimer ses données') }}</button></form>
    </div>
</div>

@if ($duplicates->isNotEmpty())
    <div class="flash info">
        <b>{{ __('Doublons possibles') }}</b>
        @foreach ($duplicates as $d)
            <form class="row" method="post" action="{{ route('candidates.merge') }}" style="margin-top:6px" data-confirm="{{ __('Fusionner ces deux profils ? Vous pourrez annuler.') }}">
                @csrf
                <input type="hidden" name="keep_id" value="{{ $candidate->id }}"><input type="hidden" name="dup_id" value="{{ $d->id }}">
                <span><a href="{{ route('candidates.show', $d->id) }}">{{ $d->name }}</a> {{ $d->email }} {{ $d->city }}</span>
                <button class="btn ghost small">{{ __('Fusionner dans ce profil') }}</button>
            </form>
        @endforeach
    </div>
@endif
@foreach ($merges as $m)
    <div class="flash ok row between"><span>{{ __('Un profil a été fusionné ici le') }} {{ local_time($m->created_at) }}.</span>
        <form class="inline" method="post" action="{{ route('candidates.unmerge', $m->id) }}">@csrf<button class="btn ghost small">{{ __('Annuler la fusion') }}</button></form></div>
@endforeach

<div class="two">
<section>
    <h2>{{ __('Candidatures') }}</h2>
    <table class="ledger"><thead><tr><th>{{ __('Poste') }}</th><th>{{ __('Étape') }}</th><th class="right">{{ __('Score') }}</th></tr></thead><tbody>
    @foreach ($candidate->applications as $a)
        <tr><td><a href="{{ route('applications.show', $a->id) }}">{{ $a->offer->title }}</a><div class="muted small">{{ $a->applied_at?->format('d/m/Y') }}</div></td>
            <td>{{ __($a->stage?->name) }} @include('partials.pill', ['status' => $a->status])</td><td class="right"><span class="score {{ score_class($a->finalScore()) }}">{{ $a->finalScore() !== null ? round($a->finalScore()) : '-' }}</span></td></tr>
    @endforeach
    </tbody></table>
    @if ($candidate->cv_text)
        <details style="margin-top:1rem"><summary>{{ __('Texte extrait du CV') }}</summary><p class="prose small">{{ \Illuminate\Support\Str::limit($candidate->cv_text, 4000) }}</p></details>
    @endif
    @if ($cvUrl)<p><a class="btn ghost small" href="{{ $cvUrl }}">{{ __('Télécharger le CV') }}</a></p>@endif
</section>
<aside>
    <h2>{{ __('Profil') }}</h2>
    <form method="post" action="{{ route('candidates.update', $candidate->id) }}">
        @csrf @method('PUT')
        <div class="field"><label for="city">{{ __('Ville') }}</label><input id="city" type="text" name="city" value="{{ $candidate->city }}"></div>
        <div class="field"><label for="yrs">{{ __('Années d\'expérience') }}</label><input id="yrs" type="number" step="0.5" min="0" name="years_experience" value="{{ $candidate->years_experience }}"></div>
        <div class="field"><label for="skills">{{ __('Compétences') }}</label><input id="skills" type="text" name="skills" value="{{ implode(', ', $candidate->skills ?? []) }}"></div>
        <div class="field"><label for="tags">{{ __('Étiquettes du vivier') }}</label><input id="tags" type="text" name="tags" value="{{ implode(', ', $candidate->tags ?? []) }}"></div>
        <button class="btn ghost small">{{ __('Enregistrer') }}</button>
    </form>
    <p class="muted small" style="margin-top:1rem">{{ __('Consentement') }} : {{ $candidate->consent_at ? local_time($candidate->consent_at, 'd/m/Y') : '-' }}<br>{{ $candidate->consent_purpose }}<br>{{ __('Conservé jusqu\'au') }} {{ $candidate->retention_until?->format('d/m/Y') }}</p>
    @if ($clients->isNotEmpty())
        <div class="block"><h3>{{ __('Proposer à un client') }}</h3>
            <form method="post" action="{{ route('candidates.share', $candidate->id) }}" class="row">@csrf
                <select name="to_company_id" aria-label="{{ __('Client') }}">@foreach ($clients as $cl)<option value="{{ $cl->id }}">{{ $cl->name }}</option>@endforeach</select>
                <button class="btn ghost small">{{ __('Demander l\'accord du candidat') }}</button></form>
            <p class="muted small">{{ __('Rien n\'est transmis tant que le candidat n\'a pas accepté.') }}</p></div>
    @endif
</aside>
</div>
@endsection
