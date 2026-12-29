@extends('layouts.app')
@section('title', __('Équité du classement'))
@section('content')
<div class="page-head"><div><h1>{{ __('Équité du classement') }}</h1>
<p class="prose">{{ __('Le score n\'utilise jamais d\'information sensible. Ce rapport compare quand même les résultats entre groupes, pour repérer un effet indirect. Les données sont déclaratives, facultatives et agrégées.') }}</p></div></div>
@if ($rows->isEmpty())
    <p class="muted">{{ __('Aucun candidat n\'a renseigné la tranche d\'âge facultative pour le moment.') }}</p>
@else
<table class="ledger"><thead><tr><th>{{ __('Tranche d\'âge déclarée') }}</th><th class="right">{{ __('Candidatures') }}</th><th class="right">{{ __('Score moyen') }}</th><th class="right">{{ __('Dans le premier tiers') }}</th></tr></thead><tbody>
@foreach ($rows as $r)
    <tr><td>{{ $r['label'] }}</td><td class="right">{{ $r['n'] }}</td>
        @if ($r['visible'])<td class="right">{{ $r['avg'] }}</td><td class="right">{{ $r['top_third'] }} %</td>
        @else<td class="right muted" colspan="2">{{ __('Moins de :n candidatures, non affiché', ['n' => $min]) }}</td>@endif</tr>
@endforeach</tbody></table>
<p class="muted small" style="margin-top:12px">{{ __('Si un groupe s\'écarte nettement des autres, relisez les critères pondérés de l\'offre concernée.') }}</p>
@endif
@endsection
