<div class="grid2">
    <div class="field"><label>{{ __('Nom') }}</label><input type="text" name="name" value="{{ $t->name }}" required></div>
    <div class="field"><label>{{ __('Usage') }}</label><select name="kind">@foreach ($kinds as $k => $v)<option value="{{ $k }}" @selected($t->kind === $k)>{{ __($v) }}</option>@endforeach</select></div>
</div>
<div class="field"><label>{{ __('Objet') }}</label><input type="text" name="subject" value="{{ $t->subject }}" required></div>
<div class="field"><label>{{ __('Message') }}</label><textarea name="body" rows="7" required>{{ $t->body }}</textarea></div>
