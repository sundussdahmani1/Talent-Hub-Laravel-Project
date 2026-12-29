<div class="grid3">
    <div class="field"><label>{{ __('Nom') }}</label><input type="text" name="name" value="{{ $s->name }}" required></div>
    <div class="field"><label>{{ __('Catégorie') }}</label><input type="text" name="category" value="{{ $s->category }}"></div>
    <div class="field"><label>{{ __('Synonymes') }} <span class="hint">{{ __('séparés par des virgules') }}</span></label><input type="text" name="synonyms" value="{{ implode(', ', $s->synonyms ?? []) }}"></div>
</div>
