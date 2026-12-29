@extends('layouts.app')
@section('title', $app->candidate->name)
@section('content')
@php
    $u = auth()->user();
    $recruiting = $u->hasRole('company_admin', 'recruiter', 'agency');
    $c = $app->candidate;
    $ms = $app->matchScore;
    $score = $app->finalScore();
@endphp
<div class="page-head">
    <div>
        <h1>{{ $c->name }}</h1>
        @if ($app->referrer_id)<p class="tag blue">{{ __('Candidature parrainée') }}</p>@endif
        <p>{{ __('Candidature pour') }} <a href="{{ route('offers.show', $app->offer->id) }}">{{ $app->offer->title }}</a>, @include('partials.pill', ['status' => $app->status]) {{ __($app->stage?->name) }}
            @if ($recruiting)<a class="btn quiet small" href="{{ route('candidates.show', $c->id) }}">{{ __('Fiche candidat') }}</a>@endif</p>
    </div>
    <div class="right"><div class="score {{ score_class($score) }}" style="font-size:2.2rem">{{ $score !== null ? round($score) : '-' }}<span class="muted small"> /100</span></div>
        <a href="{{ route('applications.index', $app->job_offer_id) }}" class="small">{{ __('Retour aux candidatures') }}</a></div>
</div>

<div class="two">
<div>
    <section>
        <h2>{{ __('Pourquoi ce score') }}</h2>
        @if (! $ms)
            <p class="muted">{{ __('Le score n\'est pas encore calculé.') }}</p>
        @else
            @foreach ($ms->breakdown['components'] as $comp)
                <div class="bars"><div class="bar" style="grid-template-columns: 130px 1fr 90px">
                    <span>{{ __($comp['label']) }}</span>
                    <div class="track"><div class="fill {{ $comp['ratio'] === null ? '' : ($comp['ratio'] >= .7 ? 'teal' : ($comp['ratio'] >= .4 ? 'gold' : 'coral')) }}" style="width: {{ $comp['ratio'] === null ? 0 : round($comp['ratio'] * 100) }}%"></div></div>
                    <span class="n small">{{ $comp['ratio'] === null ? __('non évalué') : $comp['points'].' / '.$comp['weight'] }}</span>
                </div></div>
            @endforeach
            @if (! empty($ms->breakdown['rows']))
                <ul class="criteria" style="margin-top:12px">
                    @foreach ($ms->breakdown['rows'] as $row)
                        <li><span>{{ $row['label'] }} @if ($row['kind'] === 'knockout')<span class="tag bad">{{ __('éliminatoire') }}</span>@endif</span>
                            <span class="{{ $row['met'] ? 'met' : 'unmet' }}">{{ $row['met'] ? __('satisfait') : __('manquant') }}{{ $row['kind'] === 'weighted' ? ' ('.$row['points'].'/'.$row['max'].')' : '' }}</span></li>
                    @endforeach
                </ul>
            @endif
            <p class="muted small" style="margin-top:10px">{{ __('Modèle') }} {{ $ms->model_version }}, {{ __('calculé le') }} {{ local_time($ms->computed_at) }}. {{ __('Le nom, l\'âge, le genre et la nationalité ne sont jamais utilisés.') }}</p>
            @if ($app->score_adjust)
                <p class="tag blue">{{ __('Correction du recruteur') }} : {{ $app->score_adjust > 0 ? '+' : '' }}{{ $app->score_adjust }} ({{ $app->score_adjust_reason }})</p>
            @endif
        @endif
        @if ($recruiting && $app->status === 'active')
            <details>
                <summary>{{ __('Corriger le score') }}</summary>
                <form method="post" action="{{ route('applications.adjust', $app->id) }}" class="row" style="align-items:flex-end">
                    @csrf
                    <div class="field" style="margin:0"><label for="adj">{{ __('Points') }}</label><input id="adj" type="number" name="score_adjust" min="-20" max="20" value="{{ $app->score_adjust }}" style="width:90px"></div>
                    <div class="field grow" style="margin:0"><label for="why">{{ __('Raison') }}</label><input id="why" type="text" name="score_adjust_reason" value="{{ $app->score_adjust_reason }}"></div>
                    <button class="btn ghost small">{{ __('Enregistrer') }}</button>
                </form>
                <form method="post" action="{{ route('applications.rescore', $app->id) }}" style="margin-top:8px">@csrf<button class="btn quiet small">{{ __('Recalculer le score') }}</button></form>
            </details>
        @endif
        @if ($app->knockout_flagged && $app->status === 'active' && $recruiting)
            <div class="flash info" style="margin-top:12px">{{ __('Un critère éliminatoire n\'est pas satisfait. À vous de décider : écartez le dossier avec le motif « critère éliminatoire », ou poursuivez.') }}</div>
        @endif
    </section>

    <section class="block">
        <h2>{{ __('Profil') }}</h2>
        <p>{{ $c->email }}{{ $c->phone ? ' , '.$c->phone : '' }}{{ $c->city ? ' , '.$c->city : '' }}</p>
        <p>@foreach ($c->skills ?? [] as $s)<span class="tag">{{ $s }}</span> @endforeach</p>
        <p class="muted">{{ $c->years_experience !== null ? $c->years_experience.' '.__('ans d\'expérience') : '' }} {{ $c->expected_salary ? ', '.__('prétentions').' '.number_format($c->expected_salary, 0, ',', ' ').' MAD' : '' }}</p>
        @if ($c->cv_status === 'failed')<p class="flash info">{{ __('Le CV n\'a pas pu être lu automatiquement. Complétez le profil à la main depuis la fiche candidat.') }}</p>@endif
        @if ($c->cv_path)<p><a class="btn ghost small" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.cv', now()->addMinutes(10), ['id' => $c->id]) }}">{{ __('Télécharger le CV') }}</a></p>@endif
        @if ($app->cover_letter)<h3>{{ __('Lettre de motivation') }}</h3><p class="prose">{{ $app->cover_letter }}</p>@endif
        @foreach ($app->answers ?? [] as $qa)
            <p><b>{{ $qa['question'] }}</b><br>{{ $qa['answer'] ?: '-' }}</p>
        @endforeach
        @if ($duplicates->isNotEmpty() && $recruiting)
            <div class="flash info">{{ __('Doublon possible') }} :
                @foreach ($duplicates as $d)<a href="{{ route('candidates.show', $d->id) }}">{{ $d->name }}</a>@if (! $loop->last), @endif @endforeach
            </div>
        @endif
    </section>

    <section class="block">
        <h2>{{ __('Évaluations') }}</h2>
        @if (! $scorecard)
            <p class="muted">{{ __('Aucune grille d\'évaluation n\'est rattachée à cette étape.') }}</p>
        @else
            <form method="post" action="{{ route('evaluations.store', $app->id) }}">
                @csrf
                <p class="muted small">{{ __('Notez de 1 (faible) à 5 (excellent). Les avis de vos collègues restent masqués tant que le vôtre n\'est pas envoyé.') }}</p>
                @foreach ($scorecard->criteria as $i => $crit)
                    <div class="row between" style="padding:5px 0;border-bottom:1px dotted var(--line)">
                        <label for="s{{ $i }}" style="margin:0;font-weight:500">{{ $crit['label'] }} <span class="hint">x{{ $crit['weight'] }}</span></label>
                        <select id="s{{ $i }}" name="scores[{{ $i }}]" style="width:80px"><option value="">-</option>@for ($n = 1; $n <= 5; $n++)<option value="{{ $n }}" @selected(($mine?->scores[$i] ?? null) == $n)>{{ $n }}</option>@endfor</select>
                    </div>
                @endforeach
                <div class="field" style="margin-top:10px"><label for="comment">{{ __('Commentaire') }}</label><textarea id="comment" name="comment" rows="3">{{ $mine?->comment }}</textarea></div>
                <div class="field"><label for="reco">{{ __('Votre recommandation') }}</label>
                    <select id="reco" name="recommendation" required>
                        @foreach (['strong_yes' => 'Fortement favorable', 'yes' => 'Favorable', 'no' => 'Défavorable', 'strong_no' => 'Fortement défavorable'] as $k => $v)<option value="{{ $k }}" @selected($mine?->recommendation === $k)>{{ __($v) }}</option>@endforeach
                    </select></div>
                <button class="btn small">{{ $mine ? __('Mettre à jour mon évaluation') : __('Envoyer mon évaluation') }}</button>
            </form>
            @if ($mine && $tally['count'] > 0)
            <p class="tag blue" style="margin-top:12px">{{ __('Synthèse') }} : {{ $tally['count'] }} {{ __('évaluation(s)') }}, {{ __('moyenne') }} {{ $tally['avg'] ?? '-' }}/5, {{ $tally['yes'] }} {{ __('favorable(s)') }}, {{ $tally['no'] }} {{ __('défavorable(s)') }}</p>
        @endif
        @if ($hiddenCount)<p class="muted" style="margin-top:12px">{{ trans_choice('{1} 1 collègue a déjà évalué ce candidat.|[2,*] :count collègues ont déjà évalué ce candidat.', $hiddenCount, ['count' => $hiddenCount]) }} {{ __('Envoyez votre évaluation pour les lire.') }}</p>@endif
            @foreach ($others as $e)
                <div class="note" style="margin-top:12px"><b>{{ $e->user->name }}</b> : {{ $e->total }}/5, {{ __(['strong_yes' => 'Fortement favorable', 'yes' => 'Favorable', 'no' => 'Défavorable', 'strong_no' => 'Fortement défavorable'][$e->recommendation]) }}<br>{{ $e->comment }}</div>
            @endforeach
        @endif
    </section>

    @foreach ($app->attempts as $at)
        <section class="block">
            <h2>{{ __('Test') }} : {{ $at->assessment->title }}</h2>
            @if (! $at->submitted_at)
                <p class="muted">{{ $at->started_at ? __('En cours de passage.') : __('Le candidat n\'a pas encore commencé.') }}</p>
            @else
                <p>{{ __('Note automatique') }} : <b>{{ $at->auto_score }}</b> / {{ $at->max_score }}{{ $at->manual_score !== null ? ', '.__('note manuelle').' : '.$at->manual_score : '' }}</p>
                @foreach ($at->assessment->questions as $qi => $q)
                    @if ($q['type'] !== 'qcm')
                        <div class="note"><b>{{ $q['text'] }}</b> ({{ $q['points'] }} pt)<br><span style="white-space:pre-wrap">{{ $at->answers[$qi] ?? '-' }}</span></div>
                    @endif
                @endforeach
                @if ($recruiting)
                    <form method="post" action="{{ route('tests.grade', $at->id) }}" class="row" style="align-items:flex-end">@csrf
                        <div class="field" style="margin:0"><label for="ms{{ $at->id }}">{{ __('Points des questions ouvertes') }}</label><input id="ms{{ $at->id }}" type="number" step="0.5" min="0" max="{{ $at->max_score }}" name="manual_score" value="{{ $at->manual_score }}" style="width:110px"></div>
                        <button class="btn ghost small">{{ __('Enregistrer') }}</button></form>
                @endif
            @endif
        </section>
    @endforeach

    <section class="block">
        <h2>{{ __('Notes de l\'équipe') }}</h2>
        <form method="post" action="{{ route('applications.note', $app->id) }}" enctype="multipart/form-data">
            @csrf
            <div class="field"><label for="body" class="hint">{{ __('Mentionnez un collègue avec @Prénom') }}</label><textarea id="body" name="body" rows="3" required></textarea></div>
            <div class="row"><input type="file" name="attachment" aria-label="{{ __('Pièce jointe') }}" style="width:auto"><button class="btn ghost small">{{ __('Ajouter la note') }}</button></div>
        </form>
        <div style="margin-top:16px">
            @foreach ($app->notes as $n)
                <div class="note"><b>{{ $n->user->name }}</b> <span class="muted small">{{ local_time($n->created_at) }}</span><br>{!! nl2br(e($n->body)) !!}
                    @if ($n->attachment_path)<br><a class="small" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('files.note', now()->addMinutes(10), ['id' => $n->id]) }}">{{ $n->attachment_name }}</a>@endif</div>
            @endforeach
        </div>
    </section>
</div>

<aside>
    @if ($recruiting && $app->status === 'active')
    <section class="panel soft">
        <h3>{{ __('Faire avancer') }}</h3>
        <form method="post" action="{{ route('applications.move', $app->id) }}" class="row" style="flex-wrap:nowrap">
            @csrf
            <select name="stage_id" aria-label="{{ __('Étape') }}">@foreach ($app->offer->stages as $s)<option value="{{ $s->id }}" @selected($s->id === $app->stage_id)>{{ __($s->name) }}</option>@endforeach</select>
            <button class="btn small">{{ __('Déplacer') }}</button>
        </form>
    </section>

    <section class="block">
        <h3>{{ __('Planifier un entretien') }}</h3>
        <form method="post" action="{{ route('interviews.store', $app->id) }}">
            @csrf
            <div class="field"><label for="ititle">{{ __('Intitulé') }}</label><input id="ititle" type="text" name="title" placeholder="{{ __('Entretien technique') }}"></div>
            <div class="grid2">
                <div class="field"><label for="imode">{{ __('Format') }}</label><select id="imode" name="mode"><option value="video">{{ __('Visioconférence') }}</option><option value="onsite">{{ __('Sur place') }}</option></select></div>
                <div class="field"><label for="idur">{{ __('Durée (min)') }}</label><input id="idur" type="number" name="duration_minutes" value="45" min="15" max="240" step="5"></div>
            </div>
            <fieldset style="border:1px solid var(--line);border-radius:6px;margin:0 0 1rem;padding:8px 12px">
                <legend class="small">{{ __('Intervenants') }}</legend>
                @foreach ($team as $t)
                    <div class="row between" style="padding:3px 0"><label class="check" style="margin:0"><input type="checkbox" name="participants[]" value="{{ $t->id }}" @checked($t->id === $u->id)> {{ $t->name }}</label>
                        <label class="check small muted" style="margin:0"><input type="checkbox" name="optional[]" value="{{ $t->id }}"> {{ __('facultatif') }}</label></div>
                @endforeach
            </fieldset>
            <button class="btn small">{{ __('Proposer des créneaux') }}</button>
            <p class="muted small">{{ __('Le système cherche les moments où tous les intervenants obligatoires sont libres, puis le candidat choisit.') }}</p>
        </form>
    </section>
    @endif

    @if ($app->interviews->isNotEmpty())
    <section class="block">
        <h3>{{ __('Entretiens') }}</h3>
        @foreach ($app->interviews as $iv)
            <div class="note"><b>{{ $iv->title }}</b> @include('partials.pill', ['status' => $iv->status])@if ($iv->conflict_detected_at) <span class="tag bad">{{ __('Conflit d\'agenda') }} : {{ $iv->conflict_note }}</span>@endif<br>
                @if ($iv->status === 'confirmed'){{ local_time($iv->starts_at, 'l j F, H:i') }}@elseif ($iv->status === 'proposed'){{ trans_choice('{0} Plus aucun créneau libre|{1} 1 créneau en attente|[2,*] :count créneaux en attente', $iv->slots->count(), ['count' => $iv->slots->count()]) }}@endif
                <br><span class="muted small">{{ $iv->participants->map(fn ($p) => $p->user->name)->implode(', ') }}</span>
                @if ($recruiting && $iv->status !== 'cancelled')
                    <div class="row" style="margin-top:4px">
                        <form class="inline" method="post" action="{{ route('interviews.repropose', $iv->id) }}">@csrf<button class="btn quiet small">{{ __('Reproposer') }}</button></form>
                        <form class="inline" method="post" action="{{ route('interviews.cancel', $iv->id) }}" data-confirm="{{ __('Annuler cet entretien ?') }}">@csrf<button class="btn quiet small">{{ __('Annuler') }}</button></form>
                    </div>
                @endif
            </div>
        @endforeach
    </section>
    @endif

    @if ($recruiting)
    @if ($app->status === 'active')
    <section class="block">
        <h3>{{ __('Décision collégiale') }}</h3>
        @if ($app->decision)
            <p class="tag {{ $app->decision === 'offer' ? 'ok' : 'bad' }}">{{ $app->decision === 'offer' ? __('Décision : proposer l\'embauche') : __('Décision : écarter') }} , {{ local_time($app->decision_at) }}</p>
        @endif
        <form method="post" action="{{ route('applications.decide', $app->id) }}" data-confirm="{{ __('Enregistrer cette décision ?') }}">
            @csrf
            <div class="field"><label for="decision">{{ __('Après lecture des évaluations') }}</label>
                <select id="decision" name="decision" onchange="document.getElementById('dreason').hidden = this.value !== 'reject';"><option value="offer">{{ __('Proposer l\'embauche') }}</option><option value="reject">{{ __('Écarter la candidature') }}</option></select></div>
            <div class="field" id="dreason" hidden><label for="dr">{{ __('Motif') }}</label><select id="dr" name="reason">@foreach ($reasons as $k => $v)<option value="{{ $k }}" @disabled($k === 'eliminatoire' && ! $app->knockout_flagged)>{{ __($v) }}</option>@endforeach</select></div>
            <div class="field"><label for="dn">{{ __('Justification') }}</label><textarea id="dn" name="note" rows="2"></textarea></div>
            <button class="btn ghost small">{{ __('Enregistrer la décision') }}</button>
        </form>
    </section>
    @endif

    <section class="block">
        <h3>{{ __('Écrire au candidat') }}</h3>
        <form method="post" action="{{ route('applications.message', $app->id) }}">
            @csrf
            <div class="field"><label for="tpl">{{ __('Partir d\'un modèle') }}</label>
                <select id="tpl" onchange="var o=this.selectedOptions[0]; document.getElementById('msub').value=o.dataset.s||''; document.getElementById('mbody').value=o.dataset.b||'';">
                    <option value="">-</option>@foreach ($templates->where('kind', '!=', 'offer_letter') as $t)<option data-s="{{ $t->subject }}" data-b="{{ $t->body }}">{{ $t->name }}</option>@endforeach</select></div>
            <div class="field"><label for="msub">{{ __('Objet') }}</label><input id="msub" type="text" name="subject" required></div>
            <div class="field"><label for="mbody">{{ __('Message') }} <span class="hint">@{{candidat}} @{{offre}} @{{lien_suivi}}</span></label><textarea id="mbody" name="body" rows="5" required></textarea></div>
            <button class="btn ghost small">{{ __('Envoyer') }}</button>
        </form>
    </section>

    <section class="block">
        <h3>{{ __('Proposition d\'embauche') }}</h3>
        @if ($app->offer_signed_at)
            <p class="tag ok">{{ __('Signée par') }} {{ $app->offer_signature_name }}, {{ local_time($app->offer_signed_at) }}</p>
        @elseif ($app->status === 'active')
            @php $draft = $app->offer_letter ?: ($offerTemplate ? app(\App\Services\MessageService::class)->render($offerTemplate->body, $app) : ''); @endphp
            <form method="post" action="{{ route('applications.offer', $app->id) }}" data-confirm="{{ __('Envoyer la proposition au candidat ?') }}">
                @csrf
                <div class="field"><textarea name="offer_letter" rows="8" aria-label="{{ __('Lettre de proposition') }}" required>{{ $draft }}</textarea></div>
                <button class="btn ghost small">{{ $app->offer_sent_at ? __('Renvoyer pour signature') : __('Envoyer pour signature') }}</button>
                @if ($app->offer_sent_at)<span class="muted small">{{ __('Envoyée le') }} {{ local_time($app->offer_sent_at) }}</span>@endif
            </form>
        @endif
    </section>

    @if ($app->status === 'active')
    <section class="block">
        <h3>{{ __('Écarter cette candidature') }}</h3>
        <form method="post" action="{{ route('applications.reject', $app->id) }}" data-confirm="{{ __('Écarter cette candidature ?') }}">
            @csrf
            <div class="field"><label for="reason">{{ __('Motif') }}</label>
                <select id="reason" name="reason">@foreach ($reasons as $k => $v)<option value="{{ $k }}" @disabled($k === 'eliminatoire' && ! $app->knockout_flagged)>{{ __($v) }}</option>@endforeach</select></div>
            <div class="field"><label for="rnote">{{ __('Note interne') }}</label><textarea id="rnote" name="note" rows="2"></textarea></div>
            <label class="check"><input type="checkbox" name="notify" value="1" checked> {{ __('Envoyer la réponse automatique au candidat') }}</label>
            <p><button class="btn danger small">{{ __('Écarter') }}</button></p>
        </form>
    </section>
    @endif
    @endif

    <section class="block">
        <h3>{{ __('Historique') }}</h3>
        <p class="muted small">{{ $app->first_response_at ? __('Première réponse humaine après').' '.$app->applied_at->diffForHumans($app->first_response_at, true) : __('Aucune réponse humaine pour le moment.') }}</p>
        <ul class="timeline">
            @foreach ($app->transitions->reverse() as $t)
                <li>
                    <b>{{ ['apply' => __('Candidature reçue'), 'move' => __('Étape'), 'reject' => __('Écartée'), 'hire' => __('Embauche'), 'withdraw' => __('Retirée par le candidat')][$t->action] ?? $t->action }}</b>
                    {{ __($t->toStage?->name) }}<br>
                    <span class="muted small">{{ local_time($t->created_at) }}{{ $t->user ? ', '.$t->user->name : '' }}{{ $t->action === 'reject' && $t->note ? ', '.__(config('talenthub.rejection_reasons.'.$t->note, $t->note)) : '' }}</span>
                </li>
            @endforeach
        </ul>
        @if ($app->messages->isNotEmpty())
            <details @if ($app->messages->where('direction', 'in')->isNotEmpty()) open @endif><summary>{{ __('Messages') }} ({{ $app->messages->count() }})</summary>
                @foreach ($app->messages as $m)<div class="note small"><b>{{ $m->direction === 'in' ? __('Message du candidat') : $m->subject }}</b> <span class="muted">{{ $m->status }}, {{ local_time($m->created_at) }}</span>@if ($m->direction === 'in')<br><span style="white-space:pre-line">{{ $m->body }}</span>@endif</div>@endforeach
            </details>
        @endif
    </section>
</aside>
</div>
@endsection
