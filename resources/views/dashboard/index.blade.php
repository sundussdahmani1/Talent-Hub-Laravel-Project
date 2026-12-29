@extends('layouts.app')
@section('title', __('Tableau de bord'))
@section('content')
@php $k = $data['kpis']; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Tableau de bord') }}</h1>
        <p>{{ __('Où en sont vos recrutements aujourd\'hui.') }}</p>
    </div>
    <a class="btn" href="{{ route('offers.create') }}">{{ __('Nouvelle offre') }}</a>
</div>

@if ($data['kpis']['awaiting_response'] > 0)
    <div class="flash info">{{ trans_choice('{1} 1 candidature attend une réponse depuis plus de :days jours.|[2,*] :count candidatures attendent une réponse depuis plus de :days jours.', $data['kpis']['awaiting_response'], ['count' => $data['kpis']['awaiting_response'], 'days' => config('talenthub.response_sla_days')]) }}</div>
@endif

@foreach ($usage as $key => $u)
    @if ($u['pct'] !== null && $u['pct'] >= 80)
        <div class="flash info">
            {{ $u['pct'] >= 100 ? __('Limite atteinte') : __('Limite bientôt atteinte') }} :
            {{ ['offers' => __('offres actives'), 'users' => __('utilisateurs'), 'applications' => __('candidatures ce mois-ci')][$key] }}
            ({{ $u['used'] }} / {{ $u['limit'] }}).
        </div>
    @endif
@endforeach

<div class="kpis">
    <div class="kpi"><b>{{ $k['open_offers'] }}</b><span>{{ __('offres publiées') }}</span></div>
    <div class="kpi"><b>{{ $k['active_applications'] }}</b><span>{{ __('candidatures en cours') }}</span></div>
    <div class="kpi"><b>{{ $k['interviews_week'] }}</b><span>{{ __('entretiens cette semaine') }}</span></div>
    <div class="kpi"><b>{{ $k['avg_days_to_hire'] !== null ? $k['avg_days_to_hire'].' '.__('j') : '-' }}</b><span>{{ __('délai moyen de recrutement') }}</span></div>
    <div class="kpi"><b>{{ $k['avg_response_hours'] !== null ? $k['avg_response_hours'].' h' : '-' }}</b><span>{{ __('délai moyen de première réponse') }}</span></div>
    <div class="kpi"><b>{{ $k['cost_per_hire'] !== null ? number_format($k['cost_per_hire'], 0, ',', ' ').' MAD' : '-' }}</b><span>{{ __('coût moyen par embauche') }}</span></div>
</div>

<div class="two">
    <section>
        <h2>{{ __('Entonnoir de recrutement') }}</h2>
        <p class="muted small">{{ __('Nombre de candidatures arrivées au moins jusqu\'à chaque étape.') }}</p>
        @php $top = max(1, $data['funnel'][0]['count']); @endphp
        <div class="bars">
            @foreach ($data['funnel'] as $i => $row)
                <div class="bar">
                    <span>{{ __($row['label']) }}</span>
                    <div class="track"><div class="fill {{ $loop->last ? 'teal' : '' }}" style="width: {{ round($row['count'] / $top * 100) }}%"></div></div>
                    <span class="n">{{ $row['count'] }}</span>
                </div>
            @endforeach
        </div>

        <div class="block">
            <h2>{{ __('Candidatures reçues par semaine') }}</h2>
            @php
                $w = $data['weekly']; $max = max(1, max(array_column($w, 'count')));
                $W = 600; $H = 130; $pad = 24; $step = ($W - 2 * $pad) / (count($w) - 1);
                $pts = [];
                foreach ($w as $i => $p) { $pts[] = round($pad + $i * $step, 1).','.round($H - 26 - ($p['count'] / $max) * ($H - 50), 1); }
            @endphp
            <svg class="spark" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="{{ __('Courbe des candidatures par semaine') }}">
                <line x1="{{ $pad }}" y1="{{ $H - 26 }}" x2="{{ $W - $pad }}" y2="{{ $H - 26 }}" stroke="#ddd2b9" stroke-width="1"/>
                <polyline fill="none" stroke="#3a5cf0" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ implode(' ', $pts) }}"/>
                @foreach ($w as $i => $p)
                    @php [$cx, $cy] = explode(',', $pts[$i]); @endphp
                    <circle cx="{{ $cx }}" cy="{{ $cy }}" r="3.5" fill="#fbf9f4" stroke="#3a5cf0" stroke-width="2"><title>{{ $p['label'] }} : {{ $p['count'] }}</title></circle>
                    @if ($i % 3 === 0)<text x="{{ $cx }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $p['label'] }}</text>@endif
                @endforeach
            </svg>
        </div>

        <div class="block">
            <h2>{{ __('Sources les plus efficaces') }}</h2>
            @if (empty($data['sources']))
                <p class="muted">{{ __('Les sources apparaîtront avec les premières candidatures.') }}</p>
            @else
                <table class="ledger">
                    <thead><tr><th>{{ __('Source') }}</th><th class="right">{{ __('Candidatures') }}</th><th class="right">{{ __('Embauches') }}</th><th class="right">{{ __('Taux') }}</th></tr></thead>
                    <tbody>
                    @foreach ($data['sources'] as $s)
                        <tr><td>{{ __($s['label']) }}</td><td class="right">{{ $s['total'] }}</td><td class="right">{{ $s['hires'] }}</td><td class="right">{{ $s['total'] ? round($s['hires'] / $s['total'] * 100) : 0 }} %</td></tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>

    <aside>
        <h2>{{ __('Temps passé par étape') }}</h2>
        @if (empty($data['stage_times']))
            <p class="muted">{{ __('Disponible dès que des candidats changent d\'étape.') }}</p>
        @else
            @php $maxDays = max(0.1, max(array_column($data['stage_times'], 'days'))); @endphp
            <div class="bars">
                @foreach ($data['stage_times'] as $t)
                    <div class="bar" style="grid-template-columns: 120px 1fr 56px">
                        <span>{{ __($t['name']) }}</span>
                        <div class="track"><div class="fill gold" style="width: {{ round($t['days'] / $maxDays * 100) }}%"></div></div>
                        <span class="n">{{ $t['days'] }} {{ __('j') }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="block">
            <h2>{{ __('Charge par recruteur') }}</h2>
            @forelse ($data['load'] as $l)
                <div class="row between"><span>{{ $l['name'] }}</span><b>{{ $l['total'] }}</b></div>
            @empty
                <p class="muted">{{ __('Aucune candidature en cours.') }}</p>
            @endforelse
        </div>

        <div class="block">
            <h2>{{ __('Votre plan') }}</h2>
            @foreach ($usage as $key => $u)
                <div class="small" style="margin-top:10px">
                    {{ ['offers' => __('Offres actives'), 'users' => __('Utilisateurs'), 'applications' => __('Candidatures du mois')][$key] }}
                    <span class="muted">: {{ $u['used'] }}{{ $u['limit'] ? ' / '.$u['limit'] : ' ('.__('illimité').')' }}</span>
                    @if ($u['pct'] !== null)<div class="meter"><i class="{{ $u['pct'] >= 80 ? 'hot' : '' }}" style="width: {{ $u['pct'] }}%"></i></div>@endif
                </div>
            @endforeach
        </div>

        @if ($mentions->isNotEmpty())
            <div class="block">
                <h2>{{ __('On vous a mentionné') }}</h2>
                @foreach ($mentions as $m)
                    <div class="note"><a href="{{ route('applications.show', $m->application_id) }}">{{ $m->user->name }}</a> : {{ \Illuminate\Support\Str::limit($m->body, 90) }}</div>
                @endforeach
            </div>
        @endif
    </aside>
</div>
@endsection
