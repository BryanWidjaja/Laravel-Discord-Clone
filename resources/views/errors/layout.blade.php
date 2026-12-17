@extends('layouts.base')

@section('title', 'Discord | ' . trim($__env->yieldContent('error_heading')))

@section('body')
<main class="auth-viewport">
    <div class="auth-card text-center">
        <a href="{{ url('/') }}" class="auth-logo">
            <img src="{{ asset('assets/common/logo-mark.svg') }}" alt="Discord" width="48" height="48">
        </a>
        <p class="auth-error-code">@yield('error_code')</p>
        <h1 class="auth-heading">@yield('error_heading')</h1>
        <p class="auth-subheading mb-4">@yield('error_message')</p>
        <a href="{{ url('/') }}" class="btn btn-discord auth-submit d-inline-flex align-items-center justify-content-center">
            {{ __('errors.go_home') }}
        </a>
    </div>
</main>
@endsection
