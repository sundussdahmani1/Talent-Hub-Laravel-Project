@extends('layouts.app')
@section('title', __('Offres'))
@section('content')
<div class="page-head">
    <div><h1>{{ __('Offres et candidatures') }}</h1></div>
    <a class="btn" href="{{ route('offers.create') }}">{{ __('Nouvelle offre') }}</a>
</div>
<form class="toolbar" method="get">
    <div class="field">
        <label for="status">{{ __('Statut') }}</label>
        <select id="status" name="status" onchange="this.form.submit()">
            <option value="">{{ __('Toutes sauf archivées') }}</option>
            @foreach (['draft', 'pending_approval', 'published', 'closed', 'archived'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ __(plain_status($s)) }}</option>
            @endforeach
        </select>
    </div>
</form>
@if ($offers->isEmpty())
    <p class="muted">{{ __('Aucune offre pour le moment. Créez la première, elle sera en brouillon jusqu\'à sa publication.') }}</p>
@else
<div class="table-wrap">
<table class="ledger">
    <thead><tr><th>{{ __('Poste') }}</th><th>{{ __('Statut') }}</th><th class="right">{{ __('En cours') }}</th><th class="right">{{ __('Total') }}</th><th>{{ __('Clôture') }}</th></tr></thead>
    <tbody>
    @foreach ($offers as $o)
        <tr>
            <td><a href="{{ route('offers.show', $o->id) }}"><b>{{ $o->title }}</b></a><div class="muted small">{{ $o->contract_type }}{{ $o->location ? ', '.$o->location : '' }}{{ $o->remote ? ', '.__('télétravail') : '' }}</div></td>
            <td>@include('partials.pill', ['status' => $o->status])</td>
            <td class="right"><a href="{{ route('applications.index', $o->id) }}">{{ $o->active_count }}</a></td>
            <td class="right">{{ $o->total_count }}</td>
            <td>{{ $o->closes_at?->format('d/m/Y') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
{{ $offers->links() }}
@endif
@endsection
