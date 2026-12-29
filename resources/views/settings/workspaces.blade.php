@extends('layouts.app')
@section('title', __('Espaces clients'))
@section('content')
<div class="page-head"><div><h1>{{ __('Espaces clients') }}</h1><p>{{ __('Chaque client dispose de son propre espace, séparé des autres. Un candidat n\'est partagé qu\'avec son accord.') }}</p></div></div>
<table class="ledger"><tbody>
@forelse ($clients as $cl)
    <tr><td><b>{{ $cl->name }}</b></td><td><a href="{{ route('career.index', $cl->slug) }}" target="_blank" rel="noopener">{{ __('Site carrière') }}</a></td>
        <td class="right"><form class="inline" method="post" action="{{ route('workspaces.switch') }}">@csrf<input type="hidden" name="company_id" value="{{ $cl->id }}"><button class="btn ghost small">{{ __('Travailler dans cet espace') }}</button></form></td></tr>
@empty
    <tr><td class="muted">{{ __('Aucun client pour le moment.') }}</td></tr>
@endforelse</tbody></table>
<div class="block"><h2>{{ __('Nouveau client') }}</h2>
<form method="post" action="{{ route('workspaces.store') }}" class="row" style="align-items:flex-end">@csrf
    <div class="field" style="margin:0"><label for="cn">{{ __('Nom du client') }}</label><input id="cn" type="text" name="name" required></div><button class="btn">{{ __('Créer l\'espace') }}</button></form></div>
@endsection
