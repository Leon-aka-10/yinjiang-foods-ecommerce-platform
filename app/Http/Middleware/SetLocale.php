<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('commerce.locales');

        $locale = $request->session()->get('locale')
            ?? $request->user()?->preference?->locale
            ?? $request->getPreferredLanguage($supported)
            ?? config('commerce.default_locale');

        if (! in_array($locale, $supported, true)) {
            $locale = config('commerce.default_locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
