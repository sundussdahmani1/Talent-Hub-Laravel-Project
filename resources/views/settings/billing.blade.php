@extends('layouts.app')
@section('title', __('Facturation'))
@section('content')
<div class="page-head"><div><h1>{{ __('Facturation') }}</h1>
<p>{{ __('Plan') }} : <b>{{ __($plan['label']) }}</b>, {{ number_format($plan['price'], 0, ',', ' ') }} MAD / {{ __('mois') }}. {{ __('Prochain renouvellement') }} : {{ $company->renews_at?->format('d/m/Y') ?? '-' }}</p></div></div>
@foreach ($usage as $key => $u)
    <div class="small" style="margin-top:10px;max-width:420px">{{ ['offers' => __('Offres actives'), 'users' => __('Utilisateurs'), 'applications' => __('Candidatures du mois')][$key] }} : {{ $u['used'] }}{{ $u['limit'] ? ' / '.$u['limit'] : ' ('.__('illimité').')' }}
        @if ($u['pct'] !== null)<div class="meter"><i class="{{ $u['pct'] >= 80 ? 'hot' : '' }}" style="width:{{ $u['pct'] }}%"></i></div>@endif</div>
@endforeach
<div class="block"><h2>{{ __('Factures') }}</h2>
@if ($invoices->isEmpty())<p class="muted">{{ __('Aucune facture pour le moment.') }}</p>@else
<table class="ledger"><thead><tr><th>{{ __('Numéro') }}</th><th>{{ __('Période') }}</th><th class="right">{{ __('Montant') }}</th><th>{{ __('Statut') }}</th></tr></thead><tbody>
@foreach ($invoices as $i)
    <tr><td><a href="{{ route('billing.show', $i->id) }}">{{ $i->number }}</a></td><td>{{ $i->period_start->format('d/m/Y') }} {{ __('à') }} {{ $i->period_end->format('d/m/Y') }}</td><td class="right">{{ number_format($i->amount, 0, ',', ' ') }} {{ $i->currency }}</td>
        <td><span class="tag {{ $i->status === 'paid' ? 'ok' : 'warn' }}">{{ $i->status === 'paid' ? __('Payée') : __('À payer') }}</span></td></tr>
@endforeach</tbody></table>@endif</div>
@endsection
