@extends('layouts.app')
@section('title', __('Grilles d\'évaluation'))
@section('content')
<div class="page-head"><div><h1>{{ __('Grilles d\'évaluation') }}</h1><p>{{ __('Une ligne par critère, sous la forme « Libellé | poids » (poids de 1 à 5).') }}</p></div></div>
@foreach ($scorecards as $s)
    <details class="panel" style="margin-bottom:10px"><summary>{{ $s->name }}</summary>
        <form method="post" action="{{ route('scorecards.update', $s->id) }}">@csrf @method('PUT')
            <div class="field"><label>{{ __('Nom') }}</label><input type="text" name="name" value="{{ $s->name }}" required></div>
            <div class="field"><label>{{ __('Critères') }}</label><textarea name="criteria" rows="5">{{ collect($s->criteria)->map(fn ($c) => $c['label'].' | '.$c['weight'])->implode("\n") }}</textarea></div>
            <button class="btn small">{{ __('Enregistrer') }}</button></form>
        <form class="inline" method="post" action="{{ route('scorecards.destroy', $s->id) }}" data-confirm="{{ __('Supprimer cette grille ?') }}">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Supprimer') }}</button></form>
    </details>
@endforeach
<div class="block"><h2>{{ __('Nouvelle grille') }}</h2>
<form method="post" action="{{ route('scorecards.store') }}">@csrf
    <div class="field"><label for="sn">{{ __('Nom') }}</label><input id="sn" type="text" name="name" required></div>
    <div class="field"><label for="sc">{{ __('Critères') }}</label><textarea id="sc" name="criteria" rows="5" placeholder="Compétences techniques | 3&#10;Communication | 2"></textarea></div>
    <button class="btn">{{ __('Ajouter') }}</button></form></div>
@endsection
