@extends('layouts.app')
@section('title', $offer->title)
@section('content')
@php
    $canMove = auth()->user()->hasRole('company_admin', 'recruiter', 'agency');
    $stages = $offer->stages;
    $first = $stages->first();
    $lanes = [];
    foreach ($stages as $s) { $lanes[$s->id] = collect($byStage->get($s->id, [])); }
    if ($first && $byStage->has(null)) { $lanes[$first->id] = $lanes[$first->id]->merge($byStage->get(null)); }
    $status = request('status', 'active');
    if ($status !== 'active') { $view = 'list'; }
@endphp
<div class="page-head">
    <div>
        <h1>{{ $offer->title }}</h1>
        <p><a href="{{ route('offers.show', $offer->id) }}">{{ __('Fiche de l\'offre') }}</a>, {{ trans_choice('{0} aucune candidature|{1} 1 candidature|[2,*] :count candidatures', $applications->count(), ['count' => $applications->count()]) }}</p>
    </div>
    <div class="row">
        <a class="btn ghost small" href="{{ request()->fullUrlWithQuery(['view' => 'kanban']) }}" @if ($view === 'kanban') aria-current="true" @endif>{{ __('Tableau') }}</a>
        <a class="btn ghost small" href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" @if ($view === 'list') aria-current="true" @endif>{{ __('Liste') }}</a>
    </div>
</div>

<form class="toolbar" method="get">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="field"><label for="q">{{ __('Recherche') }}</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('nom, ville, compétence') }}"></div>
    <div class="field"><label for="min_score">{{ __('Score min.') }}</label><input id="min_score" type="number" name="min_score" min="0" max="100" value="{{ request('min_score') }}" style="width:90px"></div>
    <div class="field"><label for="source">{{ __('Source') }}</label>
        <select id="source" name="source"><option value="">{{ __('Toutes') }}</option>@foreach (config('talenthub.sources') as $k => $v)<option value="{{ $k }}" @selected(request('source') === $k)>{{ __($v) }}</option>@endforeach</select></div>
    <div class="field"><label for="status">{{ __('Statut') }}</label>
        <select id="status" name="status">@foreach (['active', 'rejected', 'hired', 'withdrawn'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ __(plain_status($s)) }}</option>@endforeach</select></div>
    <div class="field"><label for="sort">{{ __('Tri') }}</label>
        <select id="sort" name="sort"><option value="score" @selected($sort === 'score')>{{ __('Meilleur score') }}</option><option value="date" @selected($sort === 'date')>{{ __('Plus récentes') }}</option><option value="name" @selected($sort === 'name')>{{ __('Nom') }}</option></select></div>
    <label class="check" style="margin-bottom:8px"><input type="checkbox" name="flagged" value="1" @checked(request()->boolean('flagged'))> {{ __('Critère éliminatoire signalé') }}</label>
    <button class="btn ghost small">{{ __('Filtrer') }}</button>
</form>

@if ($applications->isEmpty())
    <p class="muted">{{ __('Aucune candidature ne correspond. Elles arrivent ici dès qu\'une personne postule depuis le site carrière.') }}</p>
@elseif ($view === 'kanban')
    <div class="lanes" data-error="{{ __('Déplacement impossible.') }}">
        @foreach ($stages as $s)
            <section class="lane" data-stage="{{ $s->id }}" aria-label="{{ __($s->name) }}">
                <h3><span>{{ __($s->name) }}</span><span class="muted" data-count>{{ $lanes[$s->id]->count() }}</span></h3>
                @foreach ($lanes[$s->id] as $a)
                    <article class="cardapp {{ $a->knockout_flagged ? 'flag' : '' }}" data-nav data-id="{{ $a->id }}" data-move-url="{{ route('applications.move', $a->id) }}" @if ($canMove) draggable="true" @endif>
                        <div class="row" style="flex-wrap:nowrap;align-items:flex-start">
                            @if ($canMove)<input type="checkbox" data-select="{{ $a->id }}" aria-label="{{ __('Sélectionner') }} {{ $a->candidate->name }}">@endif
                            <a class="name" href="{{ route('applications.show', $a->id) }}">{{ $a->candidate->name }}</a>
                        </div>
                        <div class="meta"><span>{{ $a->candidate->city ?: '-' }}{{ $a->candidate->years_experience !== null ? ', '.$a->candidate->years_experience.' '.__('ans') : '' }}</span><span class="score {{ score_class($a->finalScore()) }}">{{ $a->finalScore() !== null ? round($a->finalScore()) : '-' }}</span></div>
                        @if ($a->knockout_flagged)<span class="tag bad" style="margin-top:6px">{{ __('Critère éliminatoire à vérifier') }}</span>@endif
                    </article>
                @endforeach
            </section>
        @endforeach
    </div>
@else
    <div class="table-wrap">
    <table class="ledger">
        <thead><tr>@if ($canMove)<th></th>@endif<th>{{ __('Candidat') }}</th><th>{{ __('Étape') }}</th><th>{{ __('Source') }}</th><th>{{ __('Reçue le') }}</th><th class="right">{{ __('Score') }}</th></tr></thead>
        <tbody>
        @foreach ($applications as $a)
            <tr data-nav>
                @if ($canMove)<td><input type="checkbox" data-select="{{ $a->id }}" aria-label="{{ __('Sélectionner') }} {{ $a->candidate->name }}"></td>@endif
                <td><a href="{{ route('applications.show', $a->id) }}"><b>{{ $a->candidate->name }}</b></a>
                    <div class="muted small">{{ $a->candidate->city }}{{ $a->knockout_flagged ? ' , ' : '' }}@if ($a->knockout_flagged)<span class="tag bad">{{ __('éliminatoire à vérifier') }}</span>@endif</div></td>
                <td>{{ __($a->stage?->name) }}@if ($a->status !== 'active') @include('partials.pill', ['status' => $a->status])@endif</td>
                <td>{{ __(config('talenthub.sources.'.$a->source, $a->source)) }}</td>
                <td>{{ $a->applied_at?->format('d/m/Y') }}</td>
                <td class="right"><span class="score {{ score_class($a->finalScore()) }}">{{ $a->finalScore() !== null ? round($a->finalScore()) : '-' }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
@endif

@if ($canMove)
<form class="bulkbar" method="post" action="{{ route('applications.bulk') }}" data-confirm="{{ __('Appliquer cette action aux candidatures sélectionnées ?') }}">
    @csrf
    <span data-ids></span>
    <b><span data-selected>0</span> {{ __('sélectionnée(s)') }}</b>
    <select name="action" aria-label="{{ __('Action') }}" onchange="this.form.querySelector('[data-move]').hidden = this.value !== 'move'; this.form.querySelector('[data-reject]').hidden = this.value !== 'reject';">
        <option value="move">{{ __('Déplacer vers') }}</option><option value="reject">{{ __('Écarter avec le motif') }}</option>
    </select>
    <select name="stage_id" data-move aria-label="{{ __('Étape') }}">@foreach ($stages as $s)<option value="{{ $s->id }}">{{ __($s->name) }}</option>@endforeach</select>
    <select name="reason" data-reject hidden aria-label="{{ __('Motif') }}">@foreach (config('talenthub.rejection_reasons') as $k => $v)<option value="{{ $k }}">{{ __($v) }}</option>@endforeach</select>
    <button class="btn small">{{ __('Appliquer') }}</button>
</form>
@endif
<p class="muted small" style="margin-top:1rem">{{ __('Raccourcis : j et k pour parcourir, x pour sélectionner, glisser une carte pour changer d\'étape.') }}</p>
@endsection
