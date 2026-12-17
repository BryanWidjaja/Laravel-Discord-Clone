@extends('layouts.auth')

@section('title', __('auth.register.step1_title'))
@section('auth_heading', __('auth.register.step1_heading'))
@section('auth_subheading', __('auth.register.step1_subheading'))

@section('auth_content')
<form method="POST" action="{{ route('register.step1.store') }}" novalidate>
    @csrf

    <div class="mb-3">
        <label for="register_username" class="form-label auth-label">{{ __('auth.register.username_label') }} <span class="text-danger">*</span></label>
        <input
            type="text"
            id="register_username"
            name="username"
            value="{{ old('username', $draft['username'] ?? '') }}"
            class="form-control auth-input @error('username') is-invalid @enderror"
            autocomplete="username"
            required
        >
        @error('username')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="register_email" class="form-label auth-label">{{ __('auth.register.email_label') }} <span class="text-danger">*</span></label>
        <input
            type="email"
            id="register_email"
            name="email"
            value="{{ old('email', $draft['email'] ?? '') }}"
            class="form-control auth-input @error('email') is-invalid @enderror"
            autocomplete="email"
            required
        >
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="register_password" class="form-label auth-label">{{ __('auth.register.password_label') }} <span class="text-danger">*</span></label>
        <div class="auth-password">
            <input
                type="password"
                id="register_password"
                name="password"
                data-strength-input
                class="form-control auth-input @error('password') is-invalid @enderror"
                autocomplete="new-password"
                required
            >
            <button type="button" class="icon-btn auth-password-toggle" data-password-toggle="register_password" aria-label="{{ __('auth.common.show_password') }}" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><line class="auth-eye-slash" x1="4" y1="4" x2="20" y2="20"/></svg>
            </button>
        </div>
        <div class="auth-strength-track mt-2">
            <div class="auth-strength-fill" data-strength-fill></div>
        </div>
        <div class="auth-strength-label" data-strength-label>{{ __('auth.common.password_strength_initial') }}</div>
        @error('password')
            <div class="auth-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="register_password_confirmation" class="form-label auth-label">{{ __('auth.register.password_confirmation_label') }} <span class="text-danger">*</span></label>
        <div class="auth-password">
            <input
                type="password"
                id="register_password_confirmation"
                name="password_confirmation"
                class="form-control auth-input"
                autocomplete="new-password"
                required
            >
            <button type="button" class="icon-btn auth-password-toggle" data-password-toggle="register_password_confirmation" aria-label="{{ __('auth.common.show_password') }}" aria-pressed="false">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><line class="auth-eye-slash" x1="4" y1="4" x2="20" y2="20"/></svg>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-discord auth-submit mb-3">
        {{ __('auth.register.continue_step2') }}
    </button>
</form>

<div class="auth-divider mb-3">{{ __('auth.common.or') }}</div>

<a href="{{ route('auth.google.redirect') }}" class="btn auth-google-btn mb-3">
    <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.9 2.4 30.4 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7c-.5-1.4-.8-3-.8-4.7s.3-3.2.8-4.7l-7.9-6.1C.9 16.4 0 20.1 0 24s.9 7.6 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
    {{ __('auth.common.continue_with_google') }}
</a>

<p class="auth-footer">
    {{ __('auth.register.footer_prompt') }}
    <a href="{{ route('login') }}">{{ __('auth.register.footer_link') }}</a>
</p>
@endsection
