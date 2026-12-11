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
    </div>
</main>
@endsection
