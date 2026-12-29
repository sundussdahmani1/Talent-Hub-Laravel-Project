<div aria-live="polite">
    @foreach (['ok', 'error', 'info'] as $type)
        @if (session($type))
            <div class="flash {{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">{{ session($type) }}</div>
        @endif
    @endforeach
    @if ($errors->any() && ! $errors->has('email') && ! request()->routeIs('login'))
        <div class="flash error" role="alert">{{ __('Certains champs sont à corriger, ils sont signalés plus bas.') }}</div>
    @endif
</div>
