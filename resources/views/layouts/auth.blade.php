@extends('layouts.base')

@section('body')
<main class="auth-viewport">
    <div class="auth-card">
        <header class="auth-header">
            <a href="{{ route('root') }}" class="auth-logo">
                <img src="{{ asset('assets/common/logo-mark.svg') }}" alt="Discord" width="48" height="48">
            </a>
            <h1 class="auth-heading">@yield('auth_heading')</h1>
            <p class="auth-subheading">@yield('auth_subheading')</p>
        </header>

        @if (session('status'))
            <div class="auth-alert" role="alert">
                {{ session('status') }}
            </div>
        @endif

        @if (session('oauth_notice'))
            <div class="auth-alert auth-alert-error" role="alert">
                {{ session('oauth_notice') }}
            </div>
        @endif

        @yield('auth_content')

        <form method="POST" action="{{ route('locale.update') }}" class="auth-locale-form" data-locale-auto-submit>
            @csrf
            <label for="auth_locale_select" class="auth-locale-label">{{ __('auth.common.language_label') }}</label>
            <select
                id="auth_locale_select"
                name="locale"
                class="form-select form-select-sm auth-locale-select"
                aria-label="{{ __('auth.common.language_label') }}"
            >
                @foreach (\App\Enums\Locale::cases() as $localeOption)
                    <option value="{{ $localeOption->value }}" @selected(\App\Enums\Locale::current() === $localeOption)>
                        {{ $localeOption->nativeName() }}
                    </option>
                @endforeach
            </select>
            <noscript>
                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('settings.profile.save_changes') }}</button>
            </noscript>
        </form>
    </div>
</main>
@endsection
