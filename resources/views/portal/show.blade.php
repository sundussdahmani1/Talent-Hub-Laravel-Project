@extends('layouts.public')
@section('title', __('Suivi de candidature').' | '.$company->name)
@section('content')
<span data-needs-tz hidden></span>
@php
    $token = $app->tracking_token;
    $currentIndex = $stages->search(fn ($s) => $s->id === $app->stage_id);
    $isActive = $app->status === 'active';
@endphp
<h1>{{ __('Bonjour') }} {{ $app->candidate->name }}</h1>
<p class="muted">{{ __('Votre candidature au poste de') }} <b>{{ $app->offer->title }}</b> {{ __('chez') }} {{ $company->name }}, {{ __('envoyée le') }} {{ local_time($app->applied_at, 'd/m/Y') }}.</p>
@if ($app->candidate->portal_token)
    <p><a href="{{ route('candidate.portal', $app->candidate->portal_token) }}">{{ __('Voir toutes mes candidatures chez') }} {{ $company->name }}</a></p>
@endif

@if ($app->status === 'rejected')
    <div class="flash info">{{ __('Nous ne donnons pas suite à votre candidature. Merci de votre intérêt, et bonne continuation.') }}</div>
@elseif ($app->status === 'withdrawn')
    <div class="flash info">{{ __('Vous avez retiré cette candidature.') }}</div>
@elseif ($app->status === 'hired')
    <div class="flash ok">{{ __('Bienvenue ! Votre embauche est confirmée.') }}</div>
@endif

<ol class="steps" aria-label="{{ __('Avancement') }}" style="margin:1.6rem 0 2rem">
    @foreach ($stages as $i => $s)
        <li class="{{ $currentIndex !== false && $i < $currentIndex ? 'done' : '' }} {{ $currentIndex === $i && $isActive ? 'now' : '' }} {{ $app->status === 'hired' && $currentIndex !== false && $i <= $currentIndex ? 'done' : '' }}" @if ($currentIndex === $i && $isActive) aria-current="step" @endif>{{ __($s->name) }}</li>
    @endforeach
</ol>

@foreach ($proposed as $iv)
<section class="panel soft" style="margin-bottom:1.4rem">
    <h2>{{ $iv->title }}</h2>
    @if ($iv->slots->isEmpty())
        <p>{{ __('Les créneaux proposés ne sont plus disponibles. De nouveaux créneaux vont vous être proposés, vous recevrez un e-mail.') }}</p>
    @else
        <p class="muted">{{ __('Choisissez le créneau qui vous convient. Les heures sont affichées dans votre fuseau horaire') }} ({{ viewer_tz() }}).</p>
        @foreach ($iv->slots as $slot)
            <form class="slot" method="post" action="{{ route('portal.slot', $token) }}">
                @csrf
                <input type="hidden" name="interview_id" value="{{ $iv->id }}"><input type="hidden" name="slot_id" value="{{ $slot->id }}">
                <span><b>{{ viewer_time($slot->starts_at, 'l j F') }}</b>, {{ viewer_time($slot->starts_at, 'H:i') }} {{ __('à') }} {{ viewer_time($slot->ends_at, 'H:i') }}</span>
                <button class="btn small">{{ __('Choisir ce créneau') }}</button>
            </form>
        @endforeach
    @endif
</section>
@endforeach

@foreach ($confirmed as $iv)
<section class="panel" style="margin-bottom:1.4rem">
    <h2>{{ __('Entretien confirmé') }}</h2>
    <p><b>{{ viewer_time($iv->starts_at, 'l j F Y') }}</b>, {{ viewer_time($iv->starts_at, 'H:i') }} {{ __('à') }} {{ viewer_time($iv->ends_at, 'H:i') }} ({{ viewer_tz() }})</p>
    <p>@if ($iv->video_link)<a class="btn small" href="{{ $iv->video_link }}" target="_blank" rel="noopener">{{ __('Rejoindre la visioconférence') }}</a> @else{{ __('Entretien sur place.') }} @endif
       <a class="btn ghost small" href="{{ route('portal.ics', $token) }}">{{ __('Ajouter à mon agenda') }}</a></p>
    @php $videoHost = $iv->video_link ? parse_url($iv->video_link, PHP_URL_HOST) : null; @endphp
    @if ($videoHost === 'meet.jit.si')
        <iframe title="{{ __('Visioconférence') }}" src="{{ $iv->video_link }}" allow="camera; microphone; fullscreen; display-capture" referrerpolicy="strict-origin-when-cross-origin" style="display:block;width:100%;min-height:420px;border:0;border-radius:12px" allowfullscreen></iframe>
    @endif
</section>
@endforeach

@foreach ($pendingTests as $at)
<section class="panel" style="margin-bottom:1.4rem">
    <h2>{{ __('Test en ligne') }} : {{ $at->assessment->title }}</h2>
    <p class="muted">{{ $at->assessment->duration_minutes }} {{ __('minutes, à passer en une seule fois.') }}</p>
    <a class="btn" href="{{ route('portal.test', [$token, $at->id]) }}">{{ $at->started_at ? __('Reprendre le test') : __('Voir le test') }}</a>
</section>
@endforeach

@if ($app->offer_sent_at && $isActive)
<section class="panel" style="margin-bottom:1.4rem">
    <h2>{{ __('Proposition d\'embauche') }}</h2>
    <p class="prose">{{ $app->offer_letter }}</p>
    @if ($app->offer_signed_at)
        <p class="tag ok">{{ __('Signée par') }} {{ $app->offer_signature_name }} {{ __('le') }} {{ local_time($app->offer_signed_at) }}</p>
    @else
        <form method="post" action="{{ route('portal.sign', $token) }}">
            @csrf
            <div class="field"><label for="sig">{{ __('Pour signer, tapez votre nom complet') }}</label><input id="sig" type="text" name="signature" required></div>
            <label class="check"><input type="checkbox" name="accept" value="1" required> {{ __('J\'accepte cette proposition.') }}</label>
            <p><button class="btn">{{ __('Signer la proposition') }}</button></p>
        </form>
    @endif
</section>
@endif

@if ($app->candidate->email && $app->status !== 'withdrawn')
<hr>
<h2>{{ __('Messagerie') }}</h2>
@php $thread = $app->messages()->reorder('id')->get(); @endphp
@forelse ($thread as $m)
    <div class="note"><b>{{ $m->direction === 'in' ? __('Vous') : $company->name }}</b> <span class="muted small">{{ local_time($m->created_at) }}</span><br><b>{{ $m->subject }}</b><br><span style="white-space:pre-line">{{ $m->body }}</span></div>
@empty
    <p class="muted">{{ __('Aucun message pour le moment.') }}</p>
@endforelse
<form method="post" action="{{ route('portal.message', $token) }}" style="max-width:640px">
    @csrf
    <div class="field"><label for="msg">{{ __('Écrire à l\'équipe de recrutement') }}</label><textarea id="msg" name="body" rows="3" required></textarea></div>
    <button class="btn ghost small">{{ __('Envoyer le message') }}</button>
</form>
@endif
@if (! $app->candidate->anonymized_at && $isActive)
<hr>
<h2>{{ __('Mon profil') }}</h2>
<form method="post" action="{{ route('portal.profile', $token) }}" enctype="multipart/form-data" style="max-width:720px">
    @csrf @method('PUT')
    <div class="grid2">
        <div class="field"><label for="p_phone">{{ __('Téléphone') }}</label><input id="p_phone" type="text" name="phone" value="{{ old('phone', $app->candidate->phone) }}"></div>
        <div class="field"><label for="p_city">{{ __('Ville') }}</label><input id="p_city" type="text" name="city" value="{{ old('city', $app->candidate->city) }}"></div>
        <div class="field"><label for="p_years">{{ __('Années d\'expérience') }}</label><input id="p_years" type="number" step="0.5" min="0" name="years_experience" value="{{ old('years_experience', $app->candidate->years_experience) }}"></div>
        <div class="field"><label for="p_salary">{{ __('Prétentions (MAD / mois)') }}</label><input id="p_salary" type="number" min="0" name="expected_salary" value="{{ old('expected_salary', $app->candidate->expected_salary) }}"></div>
    </div>
    <div class="field"><label for="p_skills">{{ __('Compétences principales') }} <span class="hint">{{ __('séparées par des virgules') }}</span></label><input id="p_skills" type="text" name="skills" value="{{ old('skills', implode(', ', $app->candidate->skills ?? [])) }}"></div>
    <div class="field"><label for="p_cv">{{ __('Remplacer mon CV') }} <span class="hint">{{ __('facultatif') }}</span></label><input id="p_cv" type="file" name="cv" accept=".pdf,.docx,.txt,.png,.jpg,.jpeg">@error('cv')<div class="err">{{ $message }}</div>@enderror</div>
    <button class="btn ghost small">{{ __('Mettre à jour mon profil') }}</button>
</form>
@endif
@if (! empty($recommended))
<hr>
<h2>{{ __('Offres qui pourraient vous intéresser') }}</h2>
<ul class="joblist">
    @foreach ($recommended as $r)
        <li><div><h3><a href="{{ route('career.show', [$company->slug, $r['offer']->slug]) }}">{{ $r['offer']->title }}</a></h3><span class="muted">{{ $r['offer']->contract_type }}{{ $r['offer']->location ? ', '.$r['offer']->location : '' }}</span></div>
            <span class="tag ok">{{ __('Correspondance') }} {{ round($r['score']) }} %</span></li>
    @endforeach
</ul>
@endif
<hr>
<h2>{{ __('Vos données') }}</h2>
<p class="muted">{{ __('Conservées jusqu\'au') }} {{ $app->candidate->retention_until?->format('d/m/Y') }}. {{ __('Ce lien est personnel : gardez-le pour suivre votre dossier.') }}</p>
<div class="row">
    <a class="btn ghost small" href="{{ route('portal.export', $token) }}">{{ __('Télécharger mes données') }}</a>
    @if ($isActive)
        <form class="inline" method="post" action="{{ route('portal.withdraw', $token) }}" data-confirm="{{ __('Retirer votre candidature ?') }}">@csrf<button class="btn ghost small">{{ __('Retirer ma candidature') }}</button></form>
    @endif
    <form class="inline" method="post" action="{{ route('portal.erase', $token) }}" data-confirm="{{ __('Supprimer toutes vos données personnelles ? Cette action est définitive.') }}">@csrf<input type="hidden" name="confirm" value="1"><button class="btn danger small">{{ __('Supprimer mes données') }}</button></form>
</div>
@endsection
