@extends('layouts.app')
@section('title', __('Entretiens'))
@section('content')
<div class="page-head"><div><h1>{{ __('Entretiens') }}</h1><p>{{ __('Les heures sont affichées dans le fuseau de l\'entreprise') }} ({{ $company->timezone }}).</p></div></div>
<h2>{{ __('À venir') }}</h2>
@if ($confirmed->isEmpty())<p class="muted">{{ __('Aucun entretien confirmé pour le moment.') }}</p>@else
<table class="ledger"><thead><tr><th>{{ __('Quand') }}</th><th>{{ __('Candidat') }}</th><th>{{ __('Intervenants') }}</th><th>{{ __('Lien') }}</th></tr></thead><tbody>
@foreach ($confirmed as $i)
    <tr><td><b>{{ local_time($i->starts_at, 'D j M, H:i') }}</b>@if ($i->conflict_detected_at)<br><span class="tag bad">{{ __('Conflit d\'agenda') }} : {{ $i->conflict_note }}</span>@endif</td>
        <td><a href="{{ route('applications.show', $i->application_id) }}">{{ $i->application->candidate->name }}</a><div class="muted small">{{ $i->application->offer->title }}</div></td>
        <td>{{ $i->participants->map(fn ($p) => $p->user->name)->implode(', ') }}</td>
        <td>@if ($i->video_link)<a href="{{ $i->video_link }}" target="_blank" rel="noopener">{{ __('Rejoindre') }}</a>@else{{ __('Sur place') }}@endif</td></tr>
@endforeach</tbody></table>@endif

<div class="block"><h2>{{ __('En attente du choix du candidat') }}</h2>
@if ($proposed->isEmpty())<p class="muted">{{ __('Aucune proposition en attente.') }}</p>@else
<table class="ledger"><tbody>
@foreach ($proposed as $i)
    <tr><td><a href="{{ route('applications.show', $i->application_id) }}">{{ $i->application->candidate->name }}</a><div class="muted small">{{ $i->title }}</div></td>
        <td>{{ trans_choice('{0} Plus aucun créneau libre|{1} 1 créneau proposé|[2,*] :count créneaux proposés', $i->slots->count(), ['count' => $i->slots->count()]) }}</td>
        <td class="right"><form class="inline" method="post" action="{{ route('interviews.repropose', $i->id) }}">@csrf<button class="btn ghost small">{{ __('Reproposer') }}</button></form></td></tr>
@endforeach</tbody></table>@endif</div>
@endsection
