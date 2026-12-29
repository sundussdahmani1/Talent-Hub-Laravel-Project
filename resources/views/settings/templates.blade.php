@extends('layouts.app')
@section('title', __('Modèles de messages'))
@section('content')
<div class="page-head"><div><h1>{{ __('Modèles de messages') }}</h1><p>{{ __('Variables disponibles :') }} <code>@{{candidat}}</code> <code>@{{offre}}</code> <code>@{{entreprise}}</code> <code>@{{lien_suivi}}</code> <code>@{{etape}}</code></p></div></div>
@php $kinds = ['custom' => 'Libre', 'invite' => 'Accusé de réception', 'rejection' => 'Réponse négative', 'test' => 'Invitation à un test', 'interview' => 'Proposition d\'entretien', 'reminder' => 'Rappel d\'entretien', 'offer' => 'Offre envoyée', 'offer_letter' => 'Lettre d\'offre']; @endphp
@foreach ($templates as $t)
    <details class="panel" style="margin-bottom:10px"><summary>{{ $t->name }} <span class="tag">{{ __($kinds[$t->kind] ?? $t->kind) }}</span></summary>
        <form method="post" action="{{ route('templates.update', $t->id) }}">@csrf @method('PUT')
            @include('settings._template_fields', ['t' => $t, 'kinds' => $kinds])
            <button class="btn small">{{ __('Enregistrer') }}</button>
        </form>
        <form class="inline" method="post" action="{{ route('templates.destroy', $t->id) }}" data-confirm="{{ __('Supprimer ce modèle ?') }}">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Supprimer') }}</button></form>
    </details>
@endforeach
<div class="block"><h2>{{ __('Nouveau modèle') }}</h2>
<form method="post" action="{{ route('templates.store') }}">@csrf
    @include('settings._template_fields', ['t' => new \App\Models\MessageTemplate(['kind' => 'custom']), 'kinds' => $kinds])
    <button class="btn">{{ __('Ajouter') }}</button></form></div>
@endsection
