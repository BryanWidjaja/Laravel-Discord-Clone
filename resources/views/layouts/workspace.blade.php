@extends('layouts.base')

@push('head')
    @auth
        <meta name="auth-user-id" content="{{ auth()->id() }}">
        <meta name="auth-username" content="{{ auth()->user()->username }}">
        <meta name="auth-display-name" content="{{ auth()->user()->effectiveDisplayName() }}">
        <meta name="auth-avatar-url" content="{{ auth()->user()->avatarUrl() }}">
        <meta name="unread-keys" content="{{ json_encode($unreadKeys) }}">
    @endauth
@endpush

@section('body')
<div class="workspace-shell">
    <div class="workspace-sidebar">
    <nav class="server-rail" aria-label="Servers">
        <div class="server-rail-item d-md-none">
            <button
                type="button"
                class="server-rail-btn"
                data-sidebar-toggle
                aria-label="Toggle sidebar"
                aria-controls="contextSidebar"
                aria-expanded="false"
            >
                <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/>
                </svg>
            </button>
        </div>

        <div class="server-rail-item {{ request()->routeIs('home') || request()->routeIs('chat-rooms.*') ? 'is-active' : '' }}" data-unread-key="room">
            <span class="server-rail-pill"></span>
            <a
                href="{{ route('home') }}"
                class="server-rail-btn"
                data-bs-toggle="tooltip"
                data-bs-placement="right"
                title="Direct Messages"
            >
                <img src="{{ asset('assets/common/logo-glyph.svg') }}" alt="Home" width="22" height="22">
            </a>
        </div>

        <div class="server-rail-divider"></div>

        @foreach ($servers ?? [] as $railServer)
            <div
                class="server-rail-item {{ isset($activeServer) && $activeServer->id === $railServer->id ? 'is-active' : '' }}"
                data-server-rail-id="{{ $railServer->id }}"
                data-unread-key="server:{{ $railServer->id }}"
            >
                <span class="server-rail-pill"></span>
                <a
                    href="{{ route('servers.show', $railServer) }}"
                    class="server-rail-btn"
                    data-bs-toggle="tooltip"
                    data-bs-placement="right"
                    title="{{ $railServer->name }}"
                >
                    @if ($railServer->iconUrl())
                        <img src="{{ $railServer->iconUrl() }}" alt="{{ $railServer->name }}" class="w-100 h-100 object-fit-cover">
                    @else
                        <span>{{ $railServer->initials() }}</span>
                    @endif
                </a>
            </div>
        @endforeach

        <div class="server-rail-item">
            <span class="server-rail-pill"></span>
            <button
                type="button"
                class="server-rail-btn server-rail-btn-action fs-4"
                data-bs-toggle="modal"
                data-bs-target="#createServerModal"
                title="Add a Server"
                aria-label="Add a Server"
            >
                +
            </button>
        </div>
    </nav>

    <aside class="context-sidebar" id="contextSidebar">
        <div class="context-sidebar-header">
            @yield('sidebar_header')
        </div>

        <div class="context-sidebar-body">
            @yield('sidebar_body')
        </div>

    </aside>

    @auth
            <div class="user-panel-card">
                <button
                    type="button"
                    class="btn btn-link p-0 text-start text-decoration-none d-flex align-items-center gap-2 text-truncate"
                    data-user-profile-trigger="{{ auth()->id() }}"
                >
                    <span class="avatar-with-presence">
                        <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->username }}" width="32" height="32" class="rounded-circle object-fit-cover">
                        <span class="presence-dot presence-dot-{{ auth()->user()->presence_status->value }}" data-presence-dot="{{ auth()->id() }}"></span>
                    </span>
                    <span class="text-truncate">
                        <span class="d-block user-panel-name text-truncate">
                            {{ auth()->user()->effectiveDisplayName() }}
                        </span>
                        <span class="d-block text-truncate" data-presence-label="{{ auth()->id() }}">
                            {{ auth()->user()->presence_status->label() }}
                        </span>
                    </span>
                </button>

                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <a
                        href="{{ route('settings.index') }}"
                        class="icon-btn"
                        title="User settings"
                        aria-label="User settings"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M19.14 12.94a7.43 7.43 0 0 0 .05-.94 7.43 7.43 0 0 0-.05-.94l2.03-1.58a.5.5 0 0 0 .12-.64l-1.92-3.32a.5.5 0 0 0-.6-.22l-2.39.96a7.28 7.28 0 0 0-1.63-.94l-.36-2.54a.49.49 0 0 0-.49-.42h-3.84a.49.49 0 0 0-.49.42l-.36 2.54a7.28 7.28 0 0 0-1.63.94l-2.39-.96a.5.5 0 0 0-.6.22L2.71 8.84a.5.5 0 0 0 .12.64l2.03 1.58a7.43 7.43 0 0 0-.05.94 7.43 7.43 0 0 0 .05.94l-2.03 1.58a.5.5 0 0 0-.12.64l1.92 3.32a.5.5 0 0 0 .6.22l2.39-.96a7.28 7.28 0 0 0 1.63.94l.36 2.54a.49.49 0 0 0 .49.42h3.84a.49.49 0 0 0 .49-.42l.36-2.54a7.28 7.28 0 0 0 1.63-.94l2.39.96a.5.5 0 0 0 .6-.22l1.92-3.32a.5.5 0 0 0-.12-.64zM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5z"/>
                        </svg>
                    </a>
                </div>
            </div>
    @endauth
    </div>

    <main class="workspace-main">
        @yield('workspace_main')
    </main>
</div>

<div class="mention-toast-stack" data-mention-toast-stack></div>

@if (session('status'))
    <div data-flash-toast="{{ session('status') }}" hidden></div>
@endif

<x-user-detail-modal />
<x-create-server-modal />
@stack('modals')
<x-image-cropper-modal />
@endsection
