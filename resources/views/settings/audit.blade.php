@extends('layouts.app')
@section('title', __('Journal d\'audit'))
@section('content')
<div class="page-head"><div><h1>{{ __('Journal d\'audit') }}</h1><p>{{ __('Consultations de profils, exports, téléchargements et changements de décision.') }}</p></div></div>
<form class="toolbar" method="get"><div class="field"><label for="action">{{ __('Type d\'action') }}</label>
    <select id="action" name="action" onchange="this.form.submit()"><option value="">{{ __('Toutes') }}</option>@foreach (['candidate.' => 'Candidats', 'application.' => 'Candidatures', 'decision.' => 'Décisions', 'file.' => 'Fichiers', 'user.' => 'Équipe', 'settings.' => 'Paramètres'] as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ __($v) }}</option>@endforeach</select></div></form>
<div class="table-wrap"><table class="ledger"><thead><tr><th>{{ __('Date') }}</th><th>{{ __('Qui') }}</th><th>{{ __('Action') }}</th><th>{{ __('Objet') }}</th><th>{{ __('Adresse IP') }}</th></tr></thead><tbody>
@foreach ($logs as $l)
    <tr><td>{{ local_time($l->created_at, 'd/m/Y H:i:s') }}</td><td>{{ $l->user?->name ?? '-' }}</td><td><code>{{ $l->action }}</code></td><td>{{ $l->resource_type }}{{ $l->resource_id ? ' #'.$l->resource_id : '' }}</td><td class="muted">{{ $l->ip }}</td></tr>
@endforeach</tbody></table></div>
{{ $logs->links() }}
@endsection
