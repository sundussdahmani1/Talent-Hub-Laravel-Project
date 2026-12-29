@extends('layouts.public')
@section('title', $company->name.' : '.__('offres d\'emploi'))
@section('description', $company->tagline ?: __('Découvrez les postes ouverts chez :name', ['name' => $company->name]))
@section('content')
<h1>{{ $company->name }}</h1>
@if ($company->tagline)<p class="muted" style="font-size:1.1rem">{{ $company->tagline }}</p>@endif

<form class="toolbar" method="get" role="search">
    <div class="field"><label for="q">{{ __('Un mot du poste') }}</label><input id="q" type="search" name="q" value="{{ request('q') }}"></div>
    <div class="field"><label for="contrat">{{ __('Contrat') }}</label><select id="contrat" name="contrat"><option value="">{{ __('Tous') }}</option>@foreach (config('talenthub.contract_types') as $t)<option @selected(request('contrat') === $t)>{{ $t }}</option>@endforeach</select></div>
    <div class="field"><label for="ville">{{ __('Ville') }}</label><select id="ville" name="ville"><option value="">{{ __('Toutes') }}</option>@foreach ($cities as $c)<option @selected(request('ville') === $c)>{{ $c }}</option>@endforeach</select></div>
    <button class="btn ghost small">{{ __('Chercher') }}</button>
</form>

@if ($offers->isEmpty())
    <p class="muted">{{ __('Aucune offre ne correspond pour le moment. Revenez bientôt, ou consultez toutes les offres.') }}</p>
@else
    <ul class="joblist">
    @foreach ($offers as $o)
        <li>
            <div>
                <h3><a href="{{ route('career.show', [$company->slug, $o->slug, 'ref' => request('ref'), 'src' => request('src')]) }}">{{ $o->title }}</a></h3>
                <span class="muted">{{ $o->contract_type }}{{ $o->location ? ', '.$o->location : '' }}{{ $o->remote ? ', '.__('télétravail possible') : '' }}</span>
            </div>
            <a class="btn ghost small" href="{{ route('career.show', [$company->slug, $o->slug, 'ref' => request('ref'), 'src' => request('src')]) }}">{{ __('Voir l\'offre') }}</a>
        </li>
    @endforeach
    </ul>
@endif
@endsection
