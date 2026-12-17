@extends('layouts.auth')

@section('title', __('servers.invite_page.title'))
@section('auth_heading', $invite && ! $invite->isExpired() ? __('servers.invite_page.invited_heading') : __('servers.invite_page.invalid_heading'))
@section('auth_subheading', $invite && ! $invite->isExpired() ? $invite->server->name : __('servers.invite_page.invalid_subheading'))

@section('auth_content')
@if ($invite === null || $invite->isExpired())
    <div class="text-center">
        <p class="small text-secondary mb-4">{{ __('servers.invite_page.ask_fresh') }}</p>
        <a href="{{ auth()->check() ? route('home') : route('login') }}" class="btn btn-discord w-100">
            {{ __('servers.invite_page.return_to_discord') }}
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
                        {{ __('workspace.categories.' . match ($invite->server->category) {
                            \App\Enums\ServerCategory::Gaming => 'gaming',
                            \App\Enums\ServerCategory::Music => 'music',
                            \App\Enums\ServerCategory::Education => 'education',
                            \App\Enums\ServerCategory::ScienceAndTech => 'science_and_tech',
                            \App\Enums\ServerCategory::Entertainment => 'entertainment',
                            \App\Enums\ServerCategory::Community => 'community'
                        }) }} · {{ __('servers.invite_page.members_count', ['count' => $invite->server->members_count]) }}
                    </div>
                </div>
            </div>
            <p class="small text-secondary mb-0">{{ $invite->server->description }}</p>
        </div>
    </div>

    @if ($alreadyMember)
        <a href="{{ route('servers.show', $invite->server) }}" class="btn btn-discord w-100 py-2">
            {{ __('servers.invite_page.already_joined') }}
        </a>
    @else
        <form method="POST" action="{{ route('invites.accept', $invite->code) }}">
            @csrf
            <button type="submit" class="btn btn-discord w-100 py-2">
                {{ __('servers.invite_page.accept_and_join') }}
            </button>
        </form>
    @endif
@endif
@endsection
