@extends('layouts.public')
@section('title', $offer->title.' | '.$company->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags($offer->description), 150))
@push('head')
    <link rel="canonical" href="{{ route('career.show', [$company->slug, $offer->slug]) }}">
    <meta property="og:title" content="{{ $offer->title }} | {{ $company->name }}">
    <meta property="og:type" content="website">
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endpush
@section('content')
<p><a href="{{ route('career.index', $company->slug) }}">{{ __('Toutes les offres') }}</a></p>
<h1>{{ $offer->title }}</h1>
<p class="muted">{{ $offer->contract_type }}{{ $offer->location ? ', '.$offer->location : '' }}{{ $offer->remote ? ', '.__('télétravail possible') : '' }}{{ $offer->closes_at ? ', '.__('candidatures jusqu\'au').' '.$offer->closes_at->format('d/m/Y') : '' }}</p>
<div class="two">
<div>
    <p class="prose">{{ $offer->description }}</p>
    @if ($offer->skills)<p>@foreach ($offer->skills as $s)<span class="tag">{{ $s }}</span> @endforeach</p>@endif
    @if ($offer->salary_min || $offer->salary_max)<p class="muted">{{ __('Rémunération indicative') }} : {{ $offer->salary_min ? number_format($offer->salary_min, 0, ',', ' ') : '?' }} {{ __('à') }} {{ $offer->salary_max ? number_format($offer->salary_max, 0, ',', ' ') : '?' }} MAD / {{ __('mois') }}</p>@endif
</div>
<section id="postuler" class="panel soft" style="align-self:start">
    <h2>{{ __('Postuler') }}</h2>
    <p class="muted small">{{ __('Environ deux minutes. Pas de compte à créer : un lien de suivi vous est donné à la fin.') }}</p>
    <form method="post" action="{{ route('career.apply', [$company->slug, $offer->slug]) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="src" value="{{ request('src', 'site_carriere') }}">
        <input type="hidden" name="ref" value="{{ request('ref') }}">
        <div class="hp" aria-hidden="true"><label>{{ __('Site web') }}<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="field"><label for="profile">{{ __('Importer un profil') }} <span class="hint">{{ __('facultatif, fichier JSON Resume ou vCard : il remplit les champs vides') }}</span></label><input id="profile" type="file" name="profile" accept=".json,.vcf,.txt">@error('profile')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="name">{{ __('Nom complet') }}</label><input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="email">{{ __('Adresse e-mail') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="grid2">
            <div class="field"><label for="phone">{{ __('Téléphone') }}</label><input id="phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel"></div>
            <div class="field"><label for="city">{{ __('Ville') }}</label><input id="city" type="text" name="city" value="{{ old('city') }}" list="cities"><datalist id="cities">@foreach (config('talenthub.cities') as $c)<option value="{{ $c }}">@endforeach</datalist></div>
        </div>
        <div class="field"><label for="cv">{{ __('CV') }} <span class="hint">{{ __('PDF, DOCX, TXT, JPG ou PNG, 5 Mo max') }}</span></label><input id="cv" type="file" name="cv" accept=".pdf,.docx,.txt,.png,.jpg,.jpeg">@error('cv')<div class="err">{{ $message }}</div>@enderror</div>
        <div class="field"><label for="skills">{{ __('Compétences principales') }} <span class="hint">{{ __('utile si votre CV est une image, séparées par des virgules') }}</span></label><input id="skills" type="text" name="skills" value="{{ old('skills') }}"></div>
        <div class="grid2">
            <div class="field"><label for="years_experience">{{ __('Années d\'expérience') }}</label><input id="years_experience" type="number" step="0.5" min="0" name="years_experience" value="{{ old('years_experience') }}"></div>
            <div class="field"><label for="expected_salary">{{ __('Prétentions (MAD / mois)') }}</label><input id="expected_salary" type="number" min="0" name="expected_salary" value="{{ old('expected_salary') }}"></div>
        </div>
        @foreach ($offer->screening_questions ?? [] as $i => $question)
            <div class="field"><label for="a{{ $i }}">{{ $question }}</label><textarea id="a{{ $i }}" name="answers[{{ $i }}]" rows="2">{{ old('answers.'.$i) }}</textarea></div>
        @endforeach
        <div class="field"><label for="cover_letter">{{ __('Un mot pour nous') }} <span class="hint">{{ __('facultatif') }}</span></label><textarea id="cover_letter" name="cover_letter" rows="4">{{ old('cover_letter') }}</textarea></div>
        <details style="margin-bottom:1rem"><summary class="small">{{ __('Question facultative sur l\'équité') }}</summary>
            <div class="field" style="margin-top:8px"><label for="eq">{{ __('Votre tranche d\'âge') }} <span class="hint">{{ __('jamais utilisée pour classer les candidatures, seulement pour vérifier l\'équité en statistiques') }}</span></label>
                <select id="eq" name="equity_group"><option value="">{{ __('Je préfère ne pas répondre') }}</option>@foreach (['<25', '25-34', '35-44', '45+'] as $g)<option>{{ $g }}</option>@endforeach</select></div></details>
        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>{{ __('J\'accepte que :name conserve mes données :months mois pour ce recrutement et les suivants. Je peux les exporter ou les supprimer à tout moment depuis mon lien de suivi.', ['name' => $company->name, 'months' => $company->retention_months]) }}</span></label>
        @error('consent')<div class="err">{{ __('Votre accord est nécessaire pour traiter votre candidature.') }}</div>@enderror
        <p style="margin-top:1rem"><button class="btn">{{ __('Envoyer ma candidature') }}</button></p>
    </form>
</section>
</div>
@endsection
