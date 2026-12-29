<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locales = array_keys(config('talenthub.locales'));

        if (($lang = $request->query('lang')) && in_array($lang, $locales, true)) {
            session(['locale' => $lang]);
        }

        $locale = session('locale') ?? $request->user()?->locale ?? config('app.locale');
        app()->setLocale(in_array($locale, $locales, true) ? $locale : 'fr');

        return $next($request);
    }
}
