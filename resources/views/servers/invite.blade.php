@extends('layouts.auth')

@section('title', 'Discord | Server Invite')
@section('auth_heading', $invite && ! $invite->isExpired() ? 'You have been invited to join' : 'Invalid Invite')
@section('auth_subheading', $invite && ! $invite->isExpired() ? $invite->server->name : 'This invite link is invalid or has expired.')

@section('auth_content')
@if ($invite === null || $invite->isExpired())
    <div class="text-center">
        <p class="small text-secondary mb-4">Ask a server member for a fresh invite code.</p>
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="btn btn-discord w-100">
            Return to Discord
        </a>
    </div>
@else
    <div class="rounded overflow-hidden mb-3 surface-tertiary">
        @if ($invite->server->bannerUrl())
            <div style="height: 120px; background: url('{{ $invite->server->bannerUrl() }}') center/cover;"></div>
        @else
            <div style="height: 90px; background-color: var(--discord-bg-surface-high);"></div>
        @endif

        <div class="p-3">
            <div class="d-flex align-items-center gap-3 mb-2">
                @if ($invite->server->iconUrl())
                    <img src="{{ $invite->server->iconUrl() }}" alt="" width="48" height="48" class="rounded-circle object-fit-cover">
                @else
                    <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        {{ $invite->server->initials() }}
                    </div>
                @endif
                <div>
                    <div class="fw-bold text-white">{{ $invite->server->name }}</div>
                    <div class="small text-secondary">
                        {{ $invite->server->category->value }} · {{ $invite->server->members_count }} Members
                    </div>
                </div>
            </div>
            <p class="small text-secondary mb-0">{{ $invite->server->description }}</p>
        </div>
    </div>

    @if ($alreadyMember)
        <a href="{{ route('servers.show', $invite->server) }}" class="btn btn-discord w-100 py-2">
            Already Joined: Open Server
        </a>
    @else
        <form method="POST" action="{{ route('invites.accept', $invite->code) }}">
            @csrf
            <button type="submit" class="btn btn-discord w-100 py-2">
                Accept Invite & Join Server
            </button>
        </form>
    @endif
@endif
@endsection
