@extends('layouts.app')
@section('title', __('Mon profil et mon agenda'))
@section('content')
<div class="page-head"><h1>{{ __('Mon profil et mon agenda') }}</h1></div>
<form method="post" action="{{ route('profile.update') }}">
    @csrf @method('PUT')
    <div class="two">
    <section>
        <div class="grid2">
            <div class="field"><label for="name">{{ __('Nom') }}</label><input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="field"><label for="locale">{{ __('Langue') }}</label><select id="locale" name="locale">@foreach (config('talenthub.locales') as $k => $v)<option value="{{ $k }}" @selected($user->locale === $k)>{{ $v }}</option>@endforeach</select></div>
        </div>
        <div class="grid2">
            <div class="field"><label for="password">{{ __('Nouveau mot de passe') }} <span class="hint">{{ __('laisser vide pour ne pas changer') }}</span></label><input id="password" type="password" name="password" autocomplete="new-password">@include('partials.show-password', ['target' => 'password'])@error('password')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="pc">{{ __('Confirmation') }}</label><input id="pc" type="password" name="password_confirmation" autocomplete="new-password">@include('partials.show-password', ['target' => 'pc'])</div>
        </div>
        <h2>{{ __('Mes heures de disponibilité pour les entretiens') }}</h2>
        <p class="muted small">{{ __('Deux plages possibles par jour. Les créneaux proposés aux candidats se trouvent uniquement dans ces plages.') }}</p>
        @foreach ([1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'] as $d => $label)
            @php $ranges = ($hours[$d] ?? collect())->values(); @endphp
            <div class="row" style="padding:4px 0;border-bottom:1px dotted var(--line)">
                <span style="width:90px">{{ __($label) }}</span>
                @for ($r = 0; $r < 2; $r++)
                    <input type="time" name="hours[{{ $d }}][{{ $r }}][start]" value="{{ isset($ranges[$r]) ? substr($ranges[$r]->start_time, 0, 5) : '' }}" style="width:112px" aria-label="{{ __($label) }} {{ __('début') }} {{ $r + 1 }}">
                    <span>{{ __('à') }}</span>
                    <input type="time" name="hours[{{ $d }}][{{ $r }}][end]" value="{{ isset($ranges[$r]) ? substr($ranges[$r]->end_time, 0, 5) : '' }}" style="width:112px" aria-label="{{ __($label) }} {{ __('fin') }} {{ $r + 1 }}">
                @endfor
            </div>
        @endforeach
    </section>
    <aside>
        <h2>{{ __('Agenda externe') }}</h2>
        <div class="field"><label for="ics">{{ __('Lien iCalendar de mon agenda') }} <span class="hint">{{ __('Google Agenda, Outlook, Apple, Nextcloud : adresse secrète au format iCal') }}</span></label>
            <input id="ics" type="url" name="calendar_ics_url" value="{{ old('calendar_ics_url', $user->calendar_ics_url) }}" placeholder="https://...">
            @error('calendar_ics_url')<div class="err">{{ $message }}</div>@enderror</div>
        <p class="muted small">{{ __('Vos rendez-vous déjà pris sont lus pour ne pas vous proposer un créneau occupé. Les événements récurrents ne sont pas pris en compte.') }}</p>
        <div class="block">
            <h3>{{ __('Synchronisation CalDAV') }}</h3>
            <p class="muted small">{{ __('Avec CalDAV, vos disponibilités sont lues dans votre agenda et vos entretiens confirmés y sont inscrits, puis retirés s\'ils sont annulés (Nextcloud, Radicale, Baïkal, iCloud, Google).') }}</p>
            <div class="field"><label for="caldav_url">{{ __('Adresse de votre calendrier CalDAV') }}</label><input id="caldav_url" type="url" name="caldav_url" value="{{ old('caldav_url', $user->caldav_url) }}" placeholder="https://...">@error('caldav_url')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="grid2">
                <div class="field"><label for="caldav_username">{{ __('Identifiant') }}</label><input id="caldav_username" type="text" name="caldav_username" value="{{ old('caldav_username', $user->caldav_username) }}" autocomplete="off"></div>
                <div class="field"><label for="caldav_password">{{ __('Mot de passe d\'application') }}</label><input id="caldav_password" type="password" name="caldav_password" autocomplete="new-password" placeholder="{{ $user->caldav_password ? '••••••••' : '' }}">@include('partials.show-password', ['target' => 'caldav_password'])</div>
            </div>
        </div>
        @if ($feedUrl)
            <div class="field"><label for="feed">{{ __('Mes entretiens TalentHub dans mon agenda') }}</label><input id="feed" type="text" readonly value="{{ $feedUrl }}" onclick="this.select()"></div>
            <p class="muted small">{{ __('Abonnez-vous à cette adresse depuis votre agenda. Elle est secrète : ne la partagez pas.') }}</p>
        @endif
    </aside>
    </div>
    <p style="margin-top:1.4rem"><button class="btn">{{ __('Enregistrer') }}</button></p>
</form>

<hr>
<h2>{{ __('Parrainage') }}</h2>
<p class="muted">{{ __('Partagez ce lien : les candidatures reçues par son intermédiaire sont rattachées à vous (source cooptation).') }}</p>
<div class="field" style="max-width:640px"><input type="text" readonly value="{{ $referrals['link'] }}" onclick="this.select()" aria-label="{{ __('Lien de parrainage') }}"></div>
<p class="small">{{ trans_choice('{0} Aucune candidature parrainée pour le moment.|{1} 1 candidature parrainée|[2,*] :count candidatures parrainées', $referrals['applications'], ['count' => $referrals['applications']]) }}, {{ trans_choice('{0} aucune embauche|{1} 1 embauche|[2,*] :count embauches', $referrals['hires'], ['count' => $referrals['hires']]) }}.</p>
<hr>
<h2>{{ __('Accès à l\'API') }}</h2>
<p class="muted">{{ __('Un jeton permet à un autre logiciel de lire vos offres et candidatures (valable 90 jours). Générer un nouveau jeton remplace l\'ancien.') }} <code>/api/v1</code></p>
@if ($newToken)
    <div class="flash ok"><b>{{ __('Copiez ce jeton maintenant, il ne sera plus affiché :') }}</b><br><code style="word-break:break-all">{{ $newToken }}</code></div>
@endif
<form method="post" action="{{ route('profile.token') }}">@csrf<button class="btn ghost">{{ __('Générer un jeton') }}</button></form>
@endsection
