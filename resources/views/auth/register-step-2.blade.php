@extends('layouts.auth')

@section('title', __('auth.register.step2_title'))
@section('auth_heading', __('auth.register.step2_heading'))
@section('auth_subheading', __('auth.register.step2_subheading'))

@section('auth_content')
<form method="POST" action="{{ route('register.step2.store') }}" novalidate>
    @csrf

    <div class="mb-3">
        <label for="security_question" class="form-label auth-label">{{ __('auth.register.security_question_label') }} <span class="text-danger">*</span></label>
        <select
            id="security_question"
            name="security_question"
            class="form-select auth-input @error('security_question') is-invalid @enderror"
            required
        >
            <option value="">{{ __('auth.register.security_question_placeholder') }}</option>
            @foreach ($securityQuestions as $question)
                @php
                    $questionEnum = \App\Enums\SecurityQuestion::tryFrom($question);
                    $questionKey = match ($questionEnum) {
                        \App\Enums\SecurityQuestion::FirstPet => 'workspace.security_questions.first_pet',
                        \App\Enums\SecurityQuestion::BirthCity => 'workspace.security_questions.birth_city',
                        \App\Enums\SecurityQuestion::FirstSchool => 'workspace.security_questions.first_school',
                        \App\Enums\SecurityQuestion::MotherMaidenName => 'workspace.security_questions.mother_maiden_name',
                        \App\Enums\SecurityQuestion::ChildhoodNickname => 'workspace.security_questions.childhood_nickname',
                        default => null
                    };
                    $questionLabel = $questionKey !== null ? __($questionKey) : $question;
                @endphp
                <option value="{{ $question }}" @selected(old('security_question') === $question)>
                    {{ $questionLabel }}
                </option>
            @endforeach
        </select>
        @error('security_question')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="security_answer" class="form-label auth-label">{{ __('auth.register.security_answer_label') }} <span class="text-danger">*</span></label>
        <input
            type="text"
            id="security_answer"
            name="security_answer"
            value="{{ old('security_answer') }}"
            class="form-control auth-input @error('security_answer') is-invalid @enderror"
            autocomplete="off"
            required
        >
        @error('security_answer')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="d-flex gap-2 mb-3">
        <a href="{{ route('register') }}" class="btn btn-outline-secondary flex-shrink-0">
            {{ __('auth.register.back') }}
        </a>
        <button type="submit" class="btn btn-discord auth-submit">
            {{ __('auth.register.complete') }}
        </button>
    </div>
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
