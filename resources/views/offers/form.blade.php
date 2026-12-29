@extends('layouts.app')
@section('title', $offer->exists ? __('Modifier l\'offre') : __('Nouvelle offre'))
@section('content')
@php
    $rows = $criteria->map(fn ($c) => ['label' => $c->label, 'kind' => $c->kind, 'weight' => $c->weight])->all();
    $rows = array_pad($rows, max(6, count($rows) + 2), ['label' => '', 'kind' => 'weighted', 'weight' => 5]);
@endphp
<div class="page-head"><h1>{{ $offer->exists ? __('Modifier l\'offre') : __('Nouvelle offre') }}</h1></div>
<form method="post" action="{{ $offer->exists ? route('offers.update', $offer->id) : route('offers.store') }}">
    @csrf
    @if ($offer->exists) @method('PUT') @endif
    <div class="two">
        <section>
            <div class="field">
                <label for="title">{{ __('Intitulé du poste') }}</label>
                <input id="title" type="text" name="title" value="{{ old('title', $offer->title) }}" required>
                @error('title')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="description">{{ __('Description') }}</label>
                <textarea id="description" name="description" rows="10" required>{{ old('description', $offer->description) }}</textarea>
                @error('description')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="grid3">
                <div class="field"><label for="contract_type">{{ __('Contrat') }}</label>
                    <select id="contract_type" name="contract_type">@foreach (config('talenthub.contract_types') as $t)<option @selected(old('contract_type', $offer->contract_type) === $t)>{{ $t }}</option>@endforeach</select></div>
                <div class="field"><label for="location">{{ __('Ville') }}</label>
                    <input id="location" type="text" name="location" list="cities" value="{{ old('location', $offer->location) }}">
                    <datalist id="cities">@foreach (config('talenthub.cities') as $c)<option value="{{ $c }}">@endforeach</datalist></div>
                <div class="field"><label for="min_experience">{{ __('Expérience minimale') }} <span class="hint">({{ __('ans') }})</span></label>
                    <input id="min_experience" type="number" min="0" name="min_experience" value="{{ old('min_experience', $offer->min_experience) }}"></div>
            </div>
            <div class="grid3">
                <div class="field"><label for="salary_min">{{ __('Salaire min.') }} <span class="hint">MAD / {{ __('mois') }}</span></label>
                    <input id="salary_min" type="number" min="0" name="salary_min" value="{{ old('salary_min', $offer->salary_min) }}"></div>
                <div class="field"><label for="salary_max">{{ __('Salaire max.') }}</label>
                    <input id="salary_max" type="number" min="0" name="salary_max" value="{{ old('salary_max', $offer->salary_max) }}">
                    @error('salary_max')<div class="err">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="closes_at">{{ __('Date de clôture') }}</label>
                    <input id="closes_at" type="date" name="closes_at" value="{{ old('closes_at', $offer->closes_at?->toDateString()) }}">
                    @error('closes_at')<div class="err">{{ $message }}</div>@enderror</div>
            </div>
            <label class="check"><input type="checkbox" name="remote" value="1" @checked(old('remote', $offer->remote))> {{ __('Télétravail possible') }}</label>
            <div class="field" style="margin-top:1rem">
                <label for="skills">{{ __('Compétences recherchées') }} <span class="hint">{{ __('séparées par des virgules') }}</span></label>
                <input id="skills" type="text" name="skills" value="{{ old('skills', implode(', ', $offer->skills ?? [])) }}">
            </div>
            <div class="field">
                <label for="screening_questions">{{ __('Questions de présélection') }} <span class="hint">{{ __('une par ligne, posées au candidat') }}</span></label>
                <textarea id="screening_questions" name="screening_questions" rows="3">{{ old('screening_questions', implode("\n", $offer->screening_questions ?? [])) }}</textarea>
            </div>
            <div class="field">
                <label for="budget_spent">{{ __('Budget de diffusion dépensé') }} <span class="hint">MAD, {{ __('sert au calcul du coût par embauche') }}</span></label>
                <input id="budget_spent" type="number" min="0" name="budget_spent" value="{{ old('budget_spent', $offer->budget_spent ?? 0) }}">
            </div>
        </section>
        <aside>
            <h2>{{ __('Critères du moteur de correspondance') }}</h2>
            <p class="muted small">{{ __('Un critère pondéré rapporte des points au candidat qui le remplit. Un critère éliminatoire signale la candidature au recruteur, qui décide : rien n\'est écarté automatiquement.') }}</p>
            @foreach ($rows as $i => $r)
                <div class="row" style="margin-bottom:6px">
                    <input class="grow" type="text" name="criteria[{{ $i }}][label]" value="{{ old('criteria.'.$i.'.label', $r['label']) }}" placeholder="{{ __('Compétence ou exigence') }}" aria-label="{{ __('Critère') }} {{ $i + 1 }}">
                    <select name="criteria[{{ $i }}][kind]" style="width:130px" aria-label="{{ __('Type') }}">
                        <option value="weighted" @selected(old('criteria.'.$i.'.kind', $r['kind']) === 'weighted')>{{ __('Pondéré') }}</option>
                        <option value="knockout" @selected(old('criteria.'.$i.'.kind', $r['kind']) === 'knockout')>{{ __('Éliminatoire') }}</option>
                    </select>
                    <input type="number" min="1" max="10" name="criteria[{{ $i }}][weight]" value="{{ old('criteria.'.$i.'.weight', $r['weight']) }}" style="width:64px" aria-label="{{ __('Poids') }}">
                </div>
            @endforeach
        </aside>
    </div>
    <p style="margin-top:1.4rem"><button class="btn">{{ __('Enregistrer') }}</button> <a class="btn quiet" href="{{ $offer->exists ? route('offers.show', $offer->id) : route('offers.index') }}">{{ __('Annuler') }}</a></p>
</form>

@if ($offer->exists && isset($scorecards))
    <hr>
    <h2>{{ __('Étapes du pipeline de cette offre') }}</h2>
    @include('partials.stages', ['stages' => $offer->stages, 'action' => route('offers.stages', $offer->id)])
@endif
@endsection
