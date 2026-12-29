@extends('layouts.public')
@section('title', $attempt->assessment->title)
@section('content')
@php $token = $app->tracking_token; $a = $attempt->assessment; @endphp
<h1>{{ $a->title }}</h1>
@if ($attempt->submitted_at)
    <p>{{ __('Ce test a déjà été envoyé. Merci !') }}</p>
    <a class="btn ghost" href="{{ route('portal.show', $token) }}">{{ __('Retour au suivi') }}</a>
@elseif (! $attempt->started_at)
    <p>{{ count($a->questions) }} {{ __('questions, durée') }} {{ $a->duration_minutes }} {{ __('minutes.') }} {{ __('Le chronomètre démarre quand vous cliquez, et le test s\'envoie tout seul à la fin du temps.') }}</p>
    <form method="post" action="{{ route('portal.test.start', [$token, $attempt->id]) }}">@csrf<button class="btn">{{ __('Commencer le test') }}</button></form>
@else
    <p class="row between"><span class="muted">{{ __('Temps restant') }}</span><span class="timer" data-seconds="{{ $remaining }}" role="timer">--:--</span></p>
    <form id="test-form" method="post" action="{{ route('portal.test.submit', [$token, $attempt->id]) }}">
        @csrf
        @foreach ($a->questions as $i => $q)
            <div class="question">
                <p><b>{{ $i + 1 }}. {{ $q['text'] }}</b> <span class="muted small">({{ $q['points'] }} pt)</span></p>
                @if ($q['type'] === 'qcm')
                    @foreach ($q['options'] as $oi => $opt)
                        <label class="check"><input type="checkbox" name="answers[{{ $i }}][]" value="{{ $oi }}"> {{ $opt }}</label>
                    @endforeach
                @else
                    <textarea name="answers[{{ $i }}]" rows="{{ $q['type'] === 'code' ? 10 : 4 }}" @if ($q['type'] === 'code') style="font-family: ui-monospace, Consolas, monospace" spellcheck="false" @endif aria-label="{{ __('Votre réponse') }}"></textarea>
                @endif
            </div>
        @endforeach
        <p style="margin-top:1.2rem"><button class="btn">{{ __('Envoyer mes réponses') }}</button></p>
    </form>
@endif
@endsection
