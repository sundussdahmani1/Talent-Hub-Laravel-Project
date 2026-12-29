@extends('layouts.app')
@section('title', __('Entreprises clientes'))
@section('content')
<div class="page-head"><div><h1>{{ __('Entreprises clientes') }}</h1><p><a href="{{ route('admin.invoices') }}">{{ __('Facturation et conformité') }}</a></p><p>{{ __('Vue de supervision. Aucune donnée de candidat n\'est lisible ici, seulement des compteurs. Chaque consultation est tracée.') }}</p></div></div>
<div class="table-wrap"><table class="ledger"><thead><tr><th>{{ __('Entreprise') }}</th><th>{{ __('Plan') }}</th><th class="right">{{ __('Utilisateurs') }}</th><th class="right">{{ __('Offres') }}</th><th class="right">{{ __('Candidats') }}</th><th class="right">{{ __('Candidatures') }}</th><th>{{ __('Statut') }}</th></tr></thead><tbody>
@foreach ($companies as $c)
    <tr><td><b>{{ $c->name }}</b><div class="muted small">{{ $c->slug }}, {{ $c->type === 'agency' ? __('cabinet') : __('entreprise') }}</div></td>
        <td><form class="row" method="post" action="{{ route('admin.plan', $c->id) }}">@csrf<select name="plan" style="width:auto" aria-label="{{ __('Plan') }}">@foreach (config('talenthub.plans') as $k => $p)<option value="{{ $k }}" @selected($c->plan === $k)>{{ __($p['label']) }}</option>@endforeach</select><button class="btn ghost small">OK</button></form></td>
        <td class="right">{{ $counts['users'][$c->id] ?? 0 }}</td><td class="right">{{ $counts['offers'][$c->id] ?? 0 }}</td><td class="right">{{ $counts['candidates'][$c->id] ?? 0 }}</td><td class="right">{{ $counts['applications'][$c->id] ?? 0 }}</td>
        <td><details><summary class="small">{{ __('Accès support') }}</summary><form method="post" action="{{ route('admin.support', $c->id) }}">@csrf<input type="text" name="reason" placeholder="{{ __('Motif de l\'intervention') }}" required minlength="8" aria-label="{{ __('Motif de l\'intervention') }}"><button class="btn ghost small" style="margin-top:4px">{{ __('Ouvrir en lecture seule') }}</button></form></details>
            <form class="inline" method="post" action="{{ route('admin.status', $c->id) }}" data-confirm="{{ __('Changer le statut de cet espace ?') }}">@csrf<button class="btn {{ $c->status === 'active' ? 'ghost' : 'danger' }} small">{{ $c->status === 'active' ? __('Actif, suspendre') : __('Suspendu, réactiver') }}</button></form></td></tr>
@endforeach</tbody></table></div>
@endsection
