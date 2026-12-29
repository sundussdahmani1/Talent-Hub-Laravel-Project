@extends('layouts.app')
@section('title', __('Viviers de talents'))
@section('content')
<div class="page-head"><div><h1>{{ __('Viviers de talents') }}</h1><p>{{ __('Des listes de candidats à garder au chaud pour de futures offres, avec relance groupée.') }}</p></div></div>
@forelse ($lists as $l)
    <details class="panel" style="margin-bottom:12px" @if ($loop->first) open @endif>
        <summary><b>{{ $l->name }}</b> <span class="muted">({{ $l->candidates_count }})</span>@if ($l->last_nurtured_at) <span class="muted small">, {{ __('dernière relance le') }} {{ local_time($l->last_nurtured_at, 'd/m/Y') }}</span>@endif</summary>
        <table class="ledger" style="margin-top:8px"><tbody>
        @forelse ($l->candidates as $c)
            <tr><td><a href="{{ route('candidates.show', $c->id) }}">{{ $c->name }}</a><div class="muted small">{{ $c->email }} {{ $c->city }}</div></td>
                <td class="right"><form class="inline" method="post" action="{{ route('lists.remove', [$l->id, $c->id]) }}">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Retirer') }}</button></form></td></tr>
        @empty
            <tr><td class="muted">{{ __('Ce vivier est vide. Cochez des candidats depuis la base de candidats pour les ajouter.') }}</td></tr>
        @endforelse
        </tbody></table>
        @if ($l->candidates_count)
        <h3 style="margin-top:14px">{{ __('Relancer ce vivier') }}</h3>
        <form method="post" action="{{ route('lists.nurture', $l->id) }}" data-confirm="{{ __('Envoyer ce message à tous les membres du vivier ?') }}">
            @csrf
            <div class="field"><label>{{ __('Objet') }}</label><input type="text" name="subject" required></div>
            <div class="field"><label>{{ __('Message') }} <span class="hint">@{{candidat}} @{{entreprise}}</span></label><textarea name="body" rows="5" required></textarea></div>
            <button class="btn small">{{ __('Envoyer la relance') }}</button>
        </form>
        @endif
        <form class="inline" method="post" action="{{ route('lists.destroy', $l->id) }}" data-confirm="{{ __('Supprimer ce vivier ? Les candidats restent dans la base.') }}" style="margin-top:10px">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Supprimer le vivier') }}</button></form>
    </details>
@empty
    <p class="muted">{{ __('Aucun vivier pour le moment.') }}</p>
@endforelse
<div class="block"><h2>{{ __('Nouveau vivier') }}</h2>
<form method="post" action="{{ route('lists.store') }}" class="row" style="align-items:flex-end">@csrf
    <div class="field" style="margin:0"><label for="ln">{{ __('Nom') }}</label><input id="ln" type="text" name="name" required></div><button class="btn">{{ __('Créer') }}</button></form></div>
@endsection
