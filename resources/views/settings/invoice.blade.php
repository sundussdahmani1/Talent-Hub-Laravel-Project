@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
<div class="page-head"><div><h1>{{ __('Facture') }} {{ $invoice->number }}</h1><p>{{ __('Émise le') }} {{ $invoice->issued_at->format('d/m/Y') }}</p></div><button class="btn ghost" onclick="window.print()">{{ __('Imprimer ou enregistrer en PDF') }}</button></div>
<div class="panel" style="max-width:640px">
    <p><b>{{ $company->name }}</b></p>
    <table class="ledger"><thead><tr><th>{{ __('Description') }}</th><th class="right">{{ __('Montant') }}</th></tr></thead><tbody>
        <tr><td>TalentHub, {{ __('plan') }} {{ __(config('talenthub.plans.'.$invoice->plan.'.label', $invoice->plan)) }}<div class="muted small">{{ $invoice->period_start->format('d/m/Y') }} {{ __('à') }} {{ $invoice->period_end->format('d/m/Y') }}</div></td><td class="right">{{ number_format($invoice->amount, 0, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        <tr><td><b>{{ __('Total') }}</b></td><td class="right"><b>{{ number_format($invoice->amount, 0, ',', ' ') }} {{ $invoice->currency }}</b></td></tr>
    </tbody></table>
    <p style="margin-top:12px"><span class="tag {{ $invoice->status === 'paid' ? 'ok' : 'warn' }}">{{ $invoice->status === 'paid' ? __('Payée le').' '.$invoice->paid_at->format('d/m/Y') : __('À payer') }}</span></p>
</div>
@endsection
