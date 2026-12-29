@extends('layouts.app')
@section('title', __('Référentiel de compétences'))
@section('content')
<div class="page-head"><div><h1>{{ __('Référentiel de compétences') }}</h1><p class="prose">{{ __('Les synonymes ramènent « JS », « javascript » et « ECMAScript » à une seule compétence, dans les CV comme dans les critères des offres. Ajoutez ici les compétences propres à votre métier.') }}</p></div></div>
<h2>{{ __('Vos compétences') }}</h2>
@foreach ($own as $s)
    <details class="panel" style="margin-bottom:8px"><summary><b>{{ $s->name }}</b> <span class="muted small">{{ implode(', ', $s->synonyms ?? []) }}</span></summary>
        <form method="post" action="{{ route('skills.update', $s->id) }}">@csrf @method('PUT')
            @include('settings._skill_fields', ['s' => $s])
            <button class="btn small">{{ __('Enregistrer') }}</button>
        </form>
        <form class="inline" method="post" action="{{ route('skills.destroy', $s->id) }}" data-confirm="{{ __('Supprimer cette compétence ?') }}">@csrf @method('DELETE')<button class="btn quiet small">{{ __('Supprimer') }}</button></form>
    </details>
@endforeach
<div class="block"><h3>{{ __('Nouvelle compétence') }}</h3>
<form method="post" action="{{ route('skills.store') }}">@csrf
    @include('settings._skill_fields', ['s' => new \App\Models\Skill()])
    <button class="btn">{{ __('Ajouter') }}</button></form></div>
<div class="block"><h2>{{ __('Socle commun') }}</h2>
<p class="muted small">{{ __('Fourni par TalentHub, en lecture seule.') }}</p>
<div class="table-wrap"><table class="ledger"><tbody>
@foreach ($common as $s)<tr><td><b>{{ $s->name }}</b></td><td class="muted">{{ $s->category }}</td><td class="muted small">{{ implode(', ', $s->synonyms ?? []) }}</td></tr>@endforeach
</tbody></table></div></div>
@endsection
