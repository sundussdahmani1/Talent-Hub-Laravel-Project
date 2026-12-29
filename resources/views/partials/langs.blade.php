<span class="langs">
    @php
        $allowed = (isset($company) && $company->career_locales && ! auth()->check()) ? explode(',', $company->career_locales) : array_keys(config('talenthub.locales'));
    @endphp
    @foreach (config('talenthub.locales') as $code => $label)
        @continue(! in_array($code, $allowed, true) && app()->getLocale() !== $code)
        <a href="{{ route('locale.switch', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ strtoupper($code) }}</a>
    @endforeach
</span>
