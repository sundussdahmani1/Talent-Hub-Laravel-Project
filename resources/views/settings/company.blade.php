@extends('layouts.app')
@section('title', __('Paramètres'))
@section('content')
<div class="page-head"><h1>{{ __('Paramètres de l\'entreprise') }}</h1></div>
<div class="two">
<form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="field"><label for="name">{{ __('Nom') }}</label><input id="name" type="text" name="name" value="{{ old('name', $company->name) }}" required></div>
    <div class="field"><label for="tagline">{{ __('Phrase d\'accroche du site carrière') }}</label><input id="tagline" type="text" name="tagline" value="{{ old('tagline', $company->tagline) }}"></div>
    <div class="grid2">
        <div class="field"><label for="theme_color">{{ __('Couleur du site carrière') }}</label><input id="theme_color" type="color" name="theme_color" value="{{ old('theme_color', $company->theme_color) }}" style="height:42px"></div>
        <div class="field"><label for="career_domain">{{ __('Domaine propre') }} <span class="hint">carrieres.exemple.ma</span></label><input id="career_domain" type="text" name="career_domain" value="{{ old('career_domain', $company->career_domain) }}">
            @error('career_domain')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    <div class="grid2">
        <div class="field"><label for="timezone">{{ __('Fuseau horaire') }}</label><select id="timezone" name="timezone">@foreach (['Africa/Casablanca', 'Europe/Paris', 'Europe/London', 'UTC', 'Asia/Dubai', 'America/New_York'] as $tz)<option @selected(old('timezone', $company->timezone) === $tz)>{{ $tz }}</option>@endforeach</select></div>
        <div class="field"><label for="default_locale">{{ __('Langue par défaut') }}</label><select id="default_locale" name="default_locale">@foreach (config('talenthub.locales') as $k => $v)<option value="{{ $k }}" @selected(old('default_locale', $company->default_locale) === $k)>{{ $v }}</option>@endforeach</select></div>
    </div>
    <div class="grid2">
        <div class="field"><label for="retention_months">{{ __('Durée de conservation des candidats') }} <span class="hint">{{ __('en mois') }}</span></label><input id="retention_months" type="number" min="1" max="60" name="retention_months" value="{{ old('retention_months', $company->retention_months) }}"></div>
        <div class="field"><label for="mail_from">{{ __('Adresse d\'envoi des e-mails') }} <span class="hint">{{ __('domaine authentifié SPF et DKIM') }}</span></label><input id="mail_from" type="email" name="mail_from" value="{{ old('mail_from', $company->mail_from) }}"></div>
    </div>
    <div class="field">
        <label for="approval_mode">{{ __('Circuit de validation des offres') }}</label>
        <select id="approval_mode" name="approval_mode">
            <option value="optional" @selected(old('approval_mode', $company->approval_mode) === 'optional')>{{ __('Le recruteur publie directement, le responsable demande une validation') }}</option>
            <option value="required" @selected(old('approval_mode', $company->approval_mode) === 'required')>{{ __('Toute offre est validée par un administrateur avant publication') }}</option>
            <option value="budget" @selected(old('approval_mode', $company->approval_mode) === 'budget')>{{ __('Demande, validation budgétaire par un administrateur, puis publication') }}</option>
        </select>
    </div>
    <div class="field">
        <label for="logo">{{ __('Logo du site carrière') }} <span class="hint">PNG, JPG ou WEBP, 1 Mo max</span></label>
        <input id="logo" type="file" name="logo" accept=".png,.jpg,.jpeg,.webp">
        @error('logo')<div class="err">{{ $message }}</div>@enderror
        @if ($company->logo_path)<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_logo" value="1"> {{ __('Retirer le logo actuel') }}</label>@endif
    </div>
    <fieldset style="border:1px solid var(--line);border-radius:6px;margin:0 0 1rem;padding:8px 12px">
        <legend class="small">{{ __('Langues proposées sur le site carrière') }}</legend>
        @php $chosen = array_filter(explode(',', (string) old('career_locales_csv', $company->career_locales))); @endphp
        @foreach (config('talenthub.locales') as $k => $v)
            <label class="check" style="display:inline-flex;margin-inline-end:16px"><input type="checkbox" name="career_locales[]" value="{{ $k }}" @checked(in_array($k, $chosen) || empty($chosen))> {{ $v }}</label>
        @endforeach
    </fieldset>
    <div class="field"><label for="job_board_webhook_url">{{ __('Point d\'entrée pour la diffusion des offres') }} <span class="hint">{{ __('adresse https qui reçoit chaque offre publiée ou clôturée, signée HMAC') }}</span></label>
        <input id="job_board_webhook_url" type="url" name="job_board_webhook_url" value="{{ old('job_board_webhook_url', $company->job_board_webhook_url) }}">
        @error('job_board_webhook_url')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="mail_dkim_selector">{{ __('Sélecteur DKIM') }} <span class="hint">{{ __('fourni par votre service d\'envoi, ex. selector1') }}</span></label>
        <input id="mail_dkim_selector" type="text" name="mail_dkim_selector" value="{{ old('mail_dkim_selector', $company->mail_dkim_selector) }}"></div>
    <button class="btn">{{ __('Enregistrer') }}</button>
</form>
<aside>
    <h2>{{ __('Plan') }} : {{ __($company->planLimits()['label']) }}</h2>
    @foreach ($usage as $key => $u)
        <div class="small" style="margin-top:10px">{{ ['offers' => __('Offres actives'), 'users' => __('Utilisateurs'), 'applications' => __('Candidatures du mois')][$key] }} : {{ $u['used'] }}{{ $u['limit'] ? ' / '.$u['limit'] : '' }}
            @if ($u['pct'] !== null)<div class="meter"><i class="{{ $u['pct'] >= 80 ? 'hot' : '' }}" style="width:{{ $u['pct'] }}%"></i></div>@endif</div>
    @endforeach
    <p class="muted small" style="margin-top:12px">{{ __('Le changement de plan se fait auprès du service TalentHub.') }} <a href="{{ route('billing.index') }}">{{ __('Voir la facturation') }}</a></p>
    <div class="block"><h3>{{ __('Domaine d\'envoi des e-mails') }}</h3>
        <form method="post" action="{{ route('settings.domain') }}">@csrf<button class="btn ghost small">{{ __('Vérifier SPF, DKIM et DMARC') }}</button></form>
        @foreach ((array) session('domain_check', []) as $r)
            <p class="small" style="margin:8px 0 0"><span class="tag {{ $r['ok'] ? 'ok' : 'bad' }}">{{ $r['label'] }}</span> {{ \Illuminate\Support\Str::limit($r['detail'], 90) }}</p>
        @endforeach
        <p class="muted small">{{ __('Les e-mails aux candidats partent de l\'adresse d\'envoi ci-contre. Sans ces trois enregistrements DNS, ils risquent d\'arriver en courrier indésirable.') }}</p></div>
    <p class="small"><a href="{{ route('skills.index') }}">{{ __('Référentiel de compétences') }}</a></p>
    <div class="block"><h3>{{ __('Flux d\'offres pour les sites d\'emploi') }}</h3>
        <p class="small"><a href="{{ route('career.feed.json', $company->slug) }}">flux.json</a> , <a href="{{ route('career.feed.xml', $company->slug) }}">flux.xml</a> , <a href="{{ route('career.sitemap', $company->slug) }}">sitemap.xml</a></p></div>
</aside>
</div>
<hr>
<h2>{{ __('Pipeline type') }}</h2>
<p class="muted">{{ __('Ces étapes sont copiées sur chaque nouvelle offre. Les offres existantes gardent les leurs.') }}</p>
@include('partials.stages', ['action' => route('settings.stages')])
@endsection
