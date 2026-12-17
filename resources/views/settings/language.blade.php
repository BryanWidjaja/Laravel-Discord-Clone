@extends('layouts.workspace')

@section('title', __('settings.language_title'))

@section('phone_page', 'settings')
@section('phone_screen', 'main')

@include('settings.partials.sidebar')

@section('workspace_main')
<div class="workspace-center settings-page">
    <div class="settings-content">
        <div class="settings-header">
            <button type="button" class="icon-btn phone-only phone-back-btn" data-phone-back aria-label="{{ __('workspace.phone.back') }}">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
                </svg>
            </button>
            <h1 class="settings-title">{{ __('settings.language.heading') }}</h1>
            <a
                href="{{ route('home') }}"
                class="icon-btn settings-close"
                title="{{ __('settings.nav.close') }}"
                aria-label="{{ __('settings.nav.close') }}"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M18.3 5.71a1 1 0 0 0-1.41 0L12 10.59 7.11 5.7A1 1 0 0 0 5.7 7.11L10.59 12 5.7 16.89a1 1 0 1 0 1.41 1.41L12 13.41l4.89 4.89a1 1 0 0 0 1.41-1.41L13.41 12l4.89-4.89a1 1 0 0 0 0-1.4z"/>
                </svg>
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                @foreach ($errors->all() as $errorMessage)
                    <div>{{ $errorMessage }}</div>
                @endforeach
            </div>
        @endif

        <div class="settings-card settings-card-body settings-card-language">
            <h2 class="settings-card-title">{{ __('settings.language.select_heading') }}</h2>
            <p class="small text-secondary mb-3">{{ __('settings.language.description') }}</p>

            <form method="POST" action="{{ route('locale.update') }}" class="dropdown">
                @csrf

                <button type="button" class="settings-language-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <span>{{ $activeLocale->nativeName() }}</span>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true">
                        <path d="M7.41 8.59 12 13.17l4.59-4.58L18 10l-6 6-6-6z"/>
                    </svg>
                </button>

                <div class="dropdown-menu settings-language-menu" aria-label="{{ __('settings.language.select_heading') }}">
                    @foreach ($locales as $localeOption)
                        @php($isActive = $activeLocale === $localeOption)
                        <button
                            type="submit"
                            name="locale"
                            value="{{ $localeOption->value }}"
                            class="dropdown-item settings-language-option {{ $isActive ? 'active' : '' }}"
                            @if ($isActive) aria-current="true" @endif
                        >
                            <span>{{ $localeOption->nativeName() }}</span>
                            <span class="settings-language-label">
                                {{ $localeOption->label() }}
                                @if ($isActive)
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
                                        <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                                    </svg>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
