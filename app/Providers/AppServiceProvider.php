<?php

namespace App\Providers;

use App\Enums\Locale;
use App\Services\UnreadService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const AUTH_ATTEMPTS_PER_MINUTE = 5;

    private const CHAT_MESSAGES_PER_MINUTE = 30;

    public function register(): void
    {
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->registerViewComposers();
        $this->registerRateLimiters();
    }

    private function registerViewComposers(): void
    {
        View::composer('layouts.workspace', function (ViewContract $view) {
            $user = auth()->user();
            $unreadKeys = [];

            if ($user !== null) {
                $unreadKeys = app(UnreadService::class)->keysFor($user);
            }

            $view->with('unreadKeys', $unreadKeys);
        });

        View::composer('layouts.base', function (ViewContract $view) {
            $activeLocale = Locale::current();
            $clientI18n = [
                'locale' => $activeLocale->value,
                'intlLocale' => $activeLocale->intlTag(),
                'messages' => trans('js'),
            ];

            $view->with('activeLocale', $activeLocale);
            $view->with('clientI18nJson', json_encode(
                $clientI18n,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ));
        });
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));
            $throttleKey = $email . '|' . $request->ip();

            return Limit::perMinute(self::AUTH_ATTEMPTS_PER_MINUTE)->by($throttleKey);
        });

        RateLimiter::for('recovery', function (Request $request) {
            $throttleKey = $request->path() . '|' . $request->ip();

            return Limit::perMinute(self::AUTH_ATTEMPTS_PER_MINUTE)->by($throttleKey);
        });

        RateLimiter::for('chat-message', function (Request $request) {
            $user = $request->user();

            if ($user !== null) {
                return Limit::perMinute(self::CHAT_MESSAGES_PER_MINUTE)->by('user:' . $user->id);
            }

            return Limit::perMinute(self::CHAT_MESSAGES_PER_MINUTE)->by((string) $request->ip());
        });
    }
}
