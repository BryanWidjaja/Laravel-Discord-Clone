<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(Locale::values())]
        ]);

        $locale = Locale::from($validated['locale']);
        $response = back()->withCookie(
            cookie(Locale::COOKIE_NAME, $locale->value, Locale::COOKIE_MINUTES)
        );

        if ($request->user() === null) {
            return $response;
        }

        $request->user()->update([
            'locale' => $locale->value
        ]);

        return $response->with(
            'status',
            __('settings.language.updated', ['language' => $locale->nativeName()], $locale->value)
        );
    }
}
