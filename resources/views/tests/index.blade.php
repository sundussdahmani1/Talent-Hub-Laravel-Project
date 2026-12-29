@extends('layouts.app')
@section('title', __('Tests en ligne'))
@section('content')
<div class="page-head"><div><h1>{{ __('Tests en ligne') }}</h1><p>{{ __('Rattachez un test à une étape du pipeline : le candidat le reçoit dès qu\'il y arrive.') }}</p></div><a class="btn" href="{{ route('tests.create') }}">{{ __('Nouveau test') }}</a></div>
@if ($assessments->isEmpty())<p class="muted">{{ __('Aucun test pour le moment.') }}</p>@else
<table class="ledger"><thead><tr><th>{{ __('Titre') }}</th><th>{{ __('Questions') }}</th><th>{{ __('Durée') }}</th></tr></thead><tbody>
@foreach ($assessments as $a)<tr><td><a href="{{ route('tests.edit', $a->id) }}"><b>{{ $a->title }}</b></a></td><td>{{ count($a->questions) }}</td><td>{{ $a->duration_minutes }} {{ __('min') }}</td></tr>@endforeach
</tbody></table>@endif
@endsection
