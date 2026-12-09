<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $locale = $request->input('locale');

        if (! is_string($locale) || ! preg_match('/^[A-Za-z_-]{2,10}$/', $locale)) {
            return redirect()->back()->withErrors([
                'locale' => __('app.language_invalid'),
            ]);
        }

        $locale = strtolower(str_replace('_', '-', $locale));

        if (! in_array($locale, ['en', 'sq'], true)) {
            return redirect()->back()->withErrors([
                'locale' => __('app.language_invalid'),
            ]);
        }

        app()->setLocale($locale);
        $request->session()->put('locale', $locale);

        return redirect()->back();
    }
}
