@extends('layouts.public')
@section('title', __('Mes candidatures').' | '.$company->name)
@section('content')
<div class="page-head"><div><p class="eyebrow">{{ $company->name }}</p><h1>{{ __('Mes candidatures') }}</h1><p class="muted">{{ __('Bonjour') }} {{ $candidate->name }}. {{ __('Retrouvez ici les candidatures envoyées à cette entreprise.') }}</p></div></div>
@if ($applications->isEmpty())
    <section class="panel"><p>{{ __('Aucune candidature n’est associée à cet espace pour le moment.') }}</p></section>
@else
    <div class="table-wrap"><table class="ledger"><thead><tr><th>{{ __('Poste') }}</th><th>{{ __('Candidature envoyée') }}</th><th>{{ __('Statut') }}</th><th>{{ __('Étape') }}</th><th></th></tr></thead><tbody>
    @foreach ($applications as $application)
        <tr><td><b>{{ $application->offer->title }}</b></td><td>{{ local_time($application->applied_at, 'd/m/Y') }}</td><td>{{ __(plain_status($application->status)) }}</td><td>{{ $application->stage ? __($application->stage->name) : '—' }}</td><td><a class="btn small" href="{{ route('portal.show', $application->tracking_token) }}">{{ __('Ouvrir le suivi') }}</a></td></tr>
    @endforeach
    </tbody></table></div>
@endif
<p class="muted small">{{ __('Cet espace est privé. Conservez ce lien et ne le partagez pas.') }}</p>
@endsection
