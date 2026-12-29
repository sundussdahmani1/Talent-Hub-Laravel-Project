@php
    $rows = $stages->all();
    $blank = new \App\Models\PipelineStage(['kind' => 'interview', 'position' => count($rows) + 1]);
    $rows[] = $blank; $rows[] = $blank;
    $kinds = ['screen', 'phone', 'test', 'interview', 'offer', 'hired'];
@endphp
<form method="post" action="{{ $action }}">
    @csrf @method('PUT')
    <div class="table-wrap">
    <table class="ledger">
        <thead><tr><th>{{ __('Ordre') }}</th><th>{{ __('Nom') }}</th><th>{{ __('Type') }}</th><th>{{ __('Grille') }}</th><th>{{ __('Test') }}</th><th>{{ __('Message automatique') }}</th><th>{{ __('Passage auto dès le score') }}</th><th>{{ __('Retirer') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $i => $s)
            <tr>
                <td><input type="hidden" name="stages[{{ $i }}][id]" value="{{ $s->id }}"><input type="number" min="1" max="99" name="stages[{{ $i }}][position]" value="{{ $s->position ?: $i + 1 }}" style="width:64px" aria-label="{{ __('Ordre') }}"></td>
                <td><input type="text" name="stages[{{ $i }}][name]" value="{{ $s->name }}" placeholder="{{ __('Nouvelle étape') }}" aria-label="{{ __('Nom') }}"></td>
                <td><select name="stages[{{ $i }}][kind]" aria-label="{{ __('Type') }}">@foreach ($kinds as $k)<option value="{{ $k }}" @selected($s->kind === $k)>{{ __(stage_kind_label($k)) }}</option>@endforeach</select></td>
                <td><select name="stages[{{ $i }}][scorecard_id]" aria-label="{{ __('Grille') }}"><option value="">-</option>@foreach ($scorecards as $x)<option value="{{ $x->id }}" @selected($s->scorecard_id == $x->id)>{{ $x->name }}</option>@endforeach</select></td>
                <td><select name="stages[{{ $i }}][assessment_id]" aria-label="{{ __('Test') }}"><option value="">-</option>@foreach ($assessments as $x)<option value="{{ $x->id }}" @selected($s->assessment_id == $x->id)>{{ $x->title }}</option>@endforeach</select></td>
                <td><select name="stages[{{ $i }}][auto_template_id]" aria-label="{{ __('Message automatique') }}"><option value="">-</option>@foreach ($templates as $x)<option value="{{ $x->id }}" @selected($s->auto_template_id == $x->id)>{{ $x->name }}</option>@endforeach</select></td>
                <td><input type="number" min="1" max="100" name="stages[{{ $i }}][auto_advance_score]" value="{{ $s->auto_advance_score }}" style="width:80px" aria-label="{{ __('Passage auto dès le score') }}"></td>
                <td>@if ($s->id)<input type="checkbox" name="stages[{{ $i }}][remove]" value="1" aria-label="{{ __('Retirer') }}">@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <p class="muted small">{{ __('Les deux dernières lignes servent à ajouter des étapes. Une étape qui contient des candidatures ne peut pas être retirée.') }} {{ __('Le passage automatique fait avancer une candidature dont le score atteint le seuil, sans critère éliminatoire signalé. Il ne mène jamais à une offre, à une embauche ni à un refus.') }}</p>
    <button class="btn">{{ __('Enregistrer les étapes') }}</button>
</form>
