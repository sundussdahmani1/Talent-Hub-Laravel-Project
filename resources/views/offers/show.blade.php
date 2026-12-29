@extends('layouts.app')
@section('title', $offer->title)
@section('content')
@php $u = auth()->user(); $canPublish = $u->hasRole('company_admin', 'recruiter', 'agency'); @endphp
<div class="page-head">
    <div>
        <h1>{{ $offer->title }}</h1>
        <p>@include('partials.pill', ['status' => $offer->status]) {{ $offer->contract_type }}{{ $offer->location ? ', '.$offer->location : '' }}{{ $offer->remote ? ', '.__('télétravail possible') : '' }}</p>
    </div>
    <div class="row">
        <a class="btn" href="{{ route('applications.index', $offer->id) }}">{{ __('Voir les candidatures') }}</a>
        <a class="btn ghost" href="{{ route('offers.edit', $offer->id) }}">{{ __('Modifier') }}</a>
    </div>
</div>

<div class="row" style="margin-bottom:1.4rem">
    @php
        $mode = $company->approval_mode;
        $isAdmin = $u->hasRole('company_admin');
        $buttons = match ($offer->status) {
            'draft' => ($mode === 'optional' && $canPublish) ? [['publish', 'Publier']] : [['request_approval', 'Demander la validation']],
            'pending_approval' => $mode === 'budget' ? ($isAdmin ? [['approve_budget', 'Valider le budget']] : []) : ((($mode === 'optional' && $canPublish) || $isAdmin) ? [['approve', 'Valider et publier']] : []),
            'approved' => $canPublish ? [['publish', 'Publier']] : [],
            'published' => [['close', 'Clôturer']],
            'closed' => $canPublish ? [['reopen', 'Republier'], ['archive', 'Archiver']] : [],
            default => [],
        };
    @endphp
    @foreach ($buttons as [$action, $label])
        <form class="inline" method="post" action="{{ route('offers.status', $offer->id) }}">@csrf<input type="hidden" name="action" value="{{ $action }}"><button class="btn {{ $loop->first ? '' : 'ghost' }}">{{ __($label) }}</button></form>
    @endforeach
    @if ($canPublish)
        <form class="inline" method="post" action="{{ route('offers.duplicate', $offer->id) }}">@csrf<button class="btn ghost">{{ __('Dupliquer') }}</button></form>
    @endif
    @if ($offer->status === 'published')
        <a class="btn quiet" target="_blank" rel="noopener" href="{{ route('career.show', [$company->slug, $offer->slug]) }}">{{ __('Voir sur le site carrière') }}</a>
    @endif
</div>

<div class="two">
    <section>
        <h2>{{ __('Description') }}</h2>
        <p class="prose">{{ $offer->description }}</p>
        @if ($offer->skills)
            <p>@foreach ($offer->skills as $s)<span class="tag">{{ $s }}</span> @endforeach</p>
        @endif
        @if ($offer->salary_min || $offer->salary_max)
            <p class="muted">{{ __('Rémunération') }} : {{ $offer->salary_min ? number_format($offer->salary_min, 0, ',', ' ') : '?' }} à {{ $offer->salary_max ? number_format($offer->salary_max, 0, ',', ' ') : '?' }} MAD / {{ __('mois') }}</p>
        @endif
    </section>
    <aside>
        <h2>{{ __('Où en sont les candidats') }}</h2>
        @foreach ($offer->stages as $stage)
            <div class="row between" style="border-bottom:1px dotted var(--line);padding:5px 0"><span>{{ __($stage->name) }}</span><b>{{ $stageCounts[$stage->id] ?? 0 }}</b></div>
        @endforeach
        @if ($offer->status === 'published')
        <div class="block">
            <h2>{{ __('Liens de suivi par canal') }}</h2>
            <p class="muted small">{{ __('Un lien par source : les candidatures reçues par ce lien sont rattachées au bon canal dans le tableau de bord.') }}</p>
            @foreach (['rekrute', 'emploi_ma', 'linkedin', 'cooptation'] as $src)
                <div class="small" style="margin-bottom:6px"><b>{{ __(config('talenthub.sources.'.$src)) }}</b><br><input type="text" readonly value="{{ route('career.show', [$company->slug, $offer->slug]) }}?src={{ $src }}" onclick="this.select()" aria-label="{{ __(config('talenthub.sources.'.$src)) }}"></div>
            @endforeach
        </div>
        @endif
        <div class="block">
            <h2>{{ __('Critères de présélection') }}</h2>
            @forelse ($offer->criteria as $c)
                <div class="row between small" style="padding:4px 0"><span>{{ $c->label }}</span><span class="tag {{ $c->kind === 'knockout' ? 'bad' : '' }}">{{ $c->kind === 'knockout' ? __('éliminatoire') : __('poids').' '.$c->weight }}</span></div>
            @empty
                <p class="muted small">{{ __('Aucun critère : le moteur utilise les compétences de l\'offre.') }}</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
