<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale->value);
        Carbon::setLocale($locale->value);

        return $next($request);
    }

    private function resolveLocale(Request $request): Locale
    {
        $userAttributes = $request->user()?->getAttributes();

        return Locale::tryFromInput($userAttributes['locale'] ?? null)
            ?? Locale::tryFromInput($request->cookie(Locale::COOKIE_NAME))
            ?? $this->resolveAcceptLanguage($request)
            ?? Locale::default();
    }

    private function resolveAcceptLanguage(Request $request): ?Locale
    {
        if (! $request->headers->has('Accept-Language')) {
            return null;
        }

        return Locale::tryFromInput($request->getPreferredLanguage(Locale::values()));
    }
}
