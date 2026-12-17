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
    public function register(): void
    {
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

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
                'messages' => trans('js')
            ];

            $view->with('activeLocale', $activeLocale);
            $view->with('clientI18nJson', json_encode(
                $clientI18n,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ));
        });

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));
            $throttleKey = $email . '|' . $request->ip();

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('recovery', function (Request $request) {
            return Limit::perMinute(5)->by($request->path() . '|' . $request->ip());
        });

        RateLimiter::for('chat-message', function (Request $request) {
            $user = $request->user();

            if ($user !== null) {
                return Limit::perMinute(30)->by('user:' . $user->id);
            }

            return Limit::perMinute(30)->by((string) $request->ip());
        });
    }
}
