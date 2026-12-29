@extends('layouts.app')
@section('title', __('Facturation et conformité'))
@section('content')
<div class="page-head"><div><h1>{{ __('Facturation et conformité') }}</h1><p><a href="{{ route('admin.index') }}">{{ __('Retour aux entreprises') }}</a></p></div></div>
<div class="flash {{ $compliance['overdue_candidates'] ? 'info' : 'ok' }}">{{ $compliance['overdue_candidates'] ? trans_choice('{1} 1 profil dépasse sa durée de conservation et n\'est pas encore purgé.|[2,*] :count profils dépassent leur durée de conservation et ne sont pas encore purgés. Vérifiez que la tâche planifiée tourne.', $compliance['overdue_candidates'], ['count' => $compliance['overdue_candidates']]) : __('Aucun profil au-delà de sa durée de conservation.') }}</div>
<h2>{{ __('Factures') }}</h2>
<div class="table-wrap"><table class="ledger"><thead><tr><th>{{ __('Numéro') }}</th><th>{{ __('Entreprise') }}</th><th class="right">{{ __('Montant') }}</th><th>{{ __('Statut') }}</th><th></th></tr></thead><tbody>
@foreach ($invoices as $i)
    <tr><td>{{ $i->number }}</td><td>{{ $i->company?->name }}</td><td class="right">{{ number_format($i->amount, 0, ',', ' ') }} {{ $i->currency }}</td>
        <td><span class="tag {{ $i->status === 'paid' ? 'ok' : 'warn' }}">{{ $i->status === 'paid' ? __('Payée') : __('À payer') }}</span></td>
        <td class="right">@if ($i->status === 'due')<form class="inline" method="post" action="{{ route('admin.invoices.paid', $i->id) }}">@csrf<button class="btn ghost small">{{ __('Marquer payée') }}</button></form>@endif</td></tr>
@endforeach</tbody></table></div>
@endsection
