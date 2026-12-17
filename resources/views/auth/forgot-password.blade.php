@extends('layouts.auth')

@section('title', __('auth.forgot.title'))
@section('auth_heading', __('auth.forgot.heading'))
@section('auth_subheading', __('auth.forgot.subheading', ['step' => $step]))

@section('auth_content')
@if ($step === 1)
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="recovery_email" class="form-label auth-label">{{ __('auth.forgot.email_label') }} <span class="text-danger">*</span></label>
            <input
                type="email"
                id="recovery_email"
                name="email"
                value="{{ old('email') }}"
                class="form-control auth-input @error('email') is-invalid @enderror"
                autocomplete="email"
                required
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-discord auth-submit mb-3">
            {{ __('auth.forgot.find_account') }}
        </button>
    </form>
@elseif ($step === 2)
    @php
        $questionEnum = \App\Enums\SecurityQuestion::tryFrom((string) $recoveryUser->security_question);
        $questionKey = match ($questionEnum) {
            \App\Enums\SecurityQuestion::FirstPet => 'workspace.security_questions.first_pet',
            \App\Enums\SecurityQuestion::BirthCity => 'workspace.security_questions.birth_city',
            \App\Enums\SecurityQuestion::FirstSchool => 'workspace.security_questions.first_school',
            \App\Enums\SecurityQuestion::MotherMaidenName => 'workspace.security_questions.mother_maiden_name',
            \App\Enums\SecurityQuestion::ChildhoodNickname => 'workspace.security_questions.childhood_nickname',
            default => null
        };
        $questionLabel = $questionKey !== null ? __($questionKey) : $recoveryUser->security_question;
    @endphp
    <div class="auth-question mb-3">
        <div class="auth-footer mb-1">{{ __('auth.forgot.security_question_for', ['handle' => $recoveryUser->handle()]) }}</div>
        <div class="fw-semibold text-white">{{ $questionLabel }}</div>
    </div>

    <form method="POST" action="{{ route('password.security') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="recovery_answer" class="form-label auth-label">{{ __('auth.forgot.answer_label') }} <span class="text-danger">*</span></label>
            <input
                type="text"
                id="recovery_answer"
                name="security_answer"
                class="form-control auth-input @error('security_answer') is-invalid @enderror"
                autocomplete="off"
                required
            >
            @error('security_answer')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-discord auth-submit mb-2">
            {{ __('auth.forgot.verify_answer') }}
        </button>
    </form>

    <form method="POST" action="{{ route('password.restart') }}">
        @csrf
        <button type="submit" class="btn btn-link btn-sm text-secondary px-0">
            {{ __('auth.forgot.different_email') }}
        </button>
    </form>
@else
    <form method="POST" action="{{ route('password.reset') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="reset_password" class="form-label auth-label">{{ __('auth.forgot.new_password_label') }} <span class="text-danger">*</span></label>
            <div class="auth-password">
                <input
                    type="password"
                    id="reset_password"
                    name="password"
                    data-strength-input
                    class="form-control auth-input @error('password') is-invalid @enderror"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="icon-btn auth-password-toggle" data-password-toggle="reset_password" aria-label="{{ __('auth.common.show_password') }}" aria-pressed="false">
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
            <label for="reset_password_confirmation" class="form-label auth-label">{{ __('auth.forgot.confirm_password_label') }} <span class="text-danger">*</span></label>
            <div class="auth-password">
                <input
                    type="password"
                    id="reset_password_confirmation"
                    name="password_confirmation"
                    class="form-control auth-input"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="icon-btn auth-password-toggle" data-password-toggle="reset_password_confirmation" aria-label="{{ __('auth.common.show_password') }}" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><line class="auth-eye-slash" x1="4" y1="4" x2="20" y2="20"/></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-discord auth-submit mb-3">
            {{ __('auth.forgot.reset_submit') }}
        </button>
    </form>
@endif

<p class="auth-footer mt-2">
    {{ __('auth.forgot.footer_prompt') }}
    <a href="{{ route('login') }}">{{ __('auth.forgot.footer_link') }}</a>
</p>
@endsection
