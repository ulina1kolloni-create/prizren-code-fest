<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Set the application locale based on the current session or request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = config('app.locale', 'sq');
        $locale = $request->session()->get('locale', $defaultLocale);

        if ($request->has('locale')) {
            $locale = $request->input('locale');
        }

        if (! is_string($locale) || ! preg_match('/^[A-Za-z_-]{2,10}$/', $locale)) {
            $locale = $defaultLocale;
        } else {
            $locale = strtolower(str_replace('_', '-', $locale));
        }

        if (! in_array($locale, ['en', 'sq'], true)) {
            $locale = $defaultLocale;
        }

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        return $next($request);
    }
}
