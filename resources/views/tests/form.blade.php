@extends('layouts.app')
@section('title', __('Test en ligne'))
@section('content')
@php
    $qs = $assessment->questions ?? [];
    $slots = max(8, count($qs) + 3);
@endphp
<div class="page-head"><h1>{{ $assessment->exists ? $assessment->title : __('Nouveau test') }}</h1></div>
<form method="post" action="{{ $assessment->exists ? route('tests.update', $assessment->id) : route('tests.store') }}">
    @csrf @if ($assessment->exists) @method('PUT') @endif
    <div class="grid2" style="max-width:720px">
        <div class="field"><label for="title">{{ __('Titre') }}</label><input id="title" type="text" name="title" value="{{ old('title', $assessment->title) }}" required></div>
        <div class="field"><label for="dur">{{ __('Durée (minutes)') }}</label><input id="dur" type="number" min="5" max="240" name="duration_minutes" value="{{ old('duration_minutes', $assessment->duration_minutes) }}" required></div>
    </div>
    <p class="muted small">{{ __('QCM : une option par ligne, puis les numéros des bonnes réponses séparés par des virgules (ex. 1,3). Les questions ouvertes et les exercices de code sont corrigés à la main.') }}</p>
    @for ($i = 0; $i < $slots; $i++)
        @php $q = $qs[$i] ?? ['type' => 'qcm', 'text' => '', 'options' => [], 'correct' => [], 'points' => 1]; @endphp
        <fieldset style="border:1px solid var(--line);border-radius:8px;margin-bottom:12px;padding:10px 14px">
            <legend class="small">{{ __('Question') }} {{ $i + 1 }}</legend>
            <div class="row" style="align-items:flex-start">
                <select name="q[{{ $i }}][type]" style="width:170px" aria-label="{{ __('Type') }}">@foreach (['qcm' => 'QCM', 'open' => 'Question ouverte', 'code' => 'Exercice de code'] as $k => $v)<option value="{{ $k }}" @selected($q['type'] === $k)>{{ __($v) }}</option>@endforeach</select>
                <input class="grow" type="text" name="q[{{ $i }}][text]" value="{{ $q['text'] }}" placeholder="{{ __('Énoncé') }}" aria-label="{{ __('Énoncé') }}">
                <input type="number" min="1" max="50" name="q[{{ $i }}][points]" value="{{ $q['points'] }}" style="width:70px" aria-label="{{ __('Points') }}">
            </div>
            <div class="row" style="margin-top:8px;align-items:flex-start">
                <textarea class="grow" name="q[{{ $i }}][options]" rows="3" placeholder="{{ __('Options du QCM, une par ligne') }}" aria-label="{{ __('Options') }}">{{ implode("\n", $q['options']) }}</textarea>
                <input type="text" name="q[{{ $i }}][correct]" value="{{ implode(',', array_map(fn ($n) => $n + 1, $q['correct'])) }}" placeholder="{{ __('Bonnes réponses') }}" style="width:150px" aria-label="{{ __('Bonnes réponses') }}">
            </div>
        </fieldset>
    @endfor
    <button class="btn">{{ __('Enregistrer le test') }}</button>
</form>
@endsection
