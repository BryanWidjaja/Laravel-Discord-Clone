@extends('layouts.workspace')

@php
    $pageName = $activeRoom->displayTitleFor(auth()->user());

    if ($activeRoom->type->value === 'dm') {
        $otherUser = $activeRoom->participants->firstWhere('id', '!=', auth()->id());
        $pageName = '@' . ($otherUser?->username ?? $pageName);
    }
@endphp

@section('title', 'Discord | ' . $pageName)

@section('phone_page', 'room')
@section('phone_screen', 'main')

@include('home.partials.dm-sidebar')

@section('workspace_main')
<header class="workspace-topbar">
    <div class="d-flex align-items-center gap-2 min-w-0">
        @include('home.partials.phone-back')
        <img src="{{ $activeRoom->imageUrlFor(auth()->user()) }}" alt="" width="28" height="28" class="rounded-circle object-fit-cover flex-shrink-0">
        <button
            type="button"
            class="phone-title-btn min-w-0"
            aria-label="{{ __('workspace.phone.details') }}"
            data-phone-details-open
        >
            <span class="d-block fw-bold text-white text-truncate">{{ $activeRoom->displayTitleFor(auth()->user()) }}</span>
        </button>
        @if ($activeRoom->type->value === 'group')
            <span class="badge bg-secondary flex-shrink-0 phone-hidden">{{ __('workspace.dm.members_count', ['count' => $activeRoom->participants->count()]) }}</span>
        @endif
    </div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0">
        @include('partials.topbar-actions')
        @if ($activeRoom->type->value === 'group')
            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap phone-hidden" data-bs-toggle="modal" data-bs-target="#groupSettingsModal">
                {{ __('workspace.dm.group_settings') }}
            </button>
            <button
                type="button"
                class="icon-btn phone-only"
                aria-label="{{ __('workspace.dm.group_settings') }}"
                data-bs-toggle="modal"
                data-bs-target="#groupSettingsModal"
            >
                <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                    <path d="M237.94,107.21a8,8,0,0,0-3.89-5.4l-29.83-17-.12-33.62a8,8,0,0,0-2.83-6.08,111.91,111.91,0,0,0-36.72-20.67,8,8,0,0,0-6.46.59L128,41.85,97.88,25a8,8,0,0,0-6.47-.6A111.92,111.92,0,0,0,54.73,45.15a8,8,0,0,0-2.83,6.07l-.15,33.65-29.83,17a8,8,0,0,0-3.89,5.4,106.47,106.47,0,0,0,0,41.56,8,8,0,0,0,3.89,5.4l29.83,17,.12,33.63a8,8,0,0,0,2.83,6.08,111.91,111.91,0,0,0,36.72,20.67,8,8,0,0,0,6.46-.59L128,214.15,158.12,231a7.91,7.91,0,0,0,3.9,1,8.09,8.09,0,0,0,2.57-.42,112.1,112.1,0,0,0,36.68-20.73,8,8,0,0,0,2.83-6.07l.15-33.65,29.83-17a8,8,0,0,0,3.89-5.4A106.47,106.47,0,0,0,237.94,107.21ZM128,168a40,40,0,1,1,40-40A40,40,0,0,1,128,168Z"/>
                </svg>
            </button>
        @endif
    </div>
</header>

<div class="workspace-content-row">
    <section class="workspace-center overflow-hidden">
        @include('partials.chat-feed', [
            'targetType' => 'chat_room',
            'targetId' => $activeRoom->id,
            'serverId' => 0,
            'placeholder' => __('workspace.dm.message_placeholder', ['target' => $activeRoom->displayTitleFor(auth()->user())])
        ])
    </section>

    <aside class="workspace-right-panel">
        @include('home.partials.phone-details-header', ['detailsTitle' => $activeRoom->displayTitleFor(auth()->user())])
        <h2 class="member-group-heading">{{ __('workspace.dm.participants_count', ['count' => $activeRoom->participants->count()]) }}</h2>
        <div class="d-flex flex-column gap-2">
            @foreach ($activeRoom->participants as $participant)
                <button
                    type="button"
                    class="btn btn-link text-start text-decoration-none p-2 rounded d-flex align-items-center gap-2"
                    data-user-profile-trigger="{{ $participant->id }}"
                >
                    <span class="avatar-with-presence">
                        <img src="{{ $participant->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                        <span class="presence-dot presence-dot-{{ $participant->presence_status->value }}" data-presence-dot="{{ $participant->id }}"></span>
                    </span>
                    <span class="text-truncate">
                        <span class="d-block small fw-semibold text-white text-truncate">
                            {{ $participant->effectiveDisplayName() }}
                        </span>
                        <span class="d-block text-secondary text-xs" data-presence-label="{{ $participant->id }}">
                            {{ $participant->presence_status->label() }}
                        </span>
                    </span>
                </button>
            @endforeach
        </div>
    </aside>
</div>
@endsection

@if ($activeRoom->type->value === 'group')
    @push('modals')
    @php
        $invitableFriends = $acceptedFriends->whereNotIn('id', $activeRoom->participants->pluck('id'));
    @endphp
    <div class="modal fade" id="groupSettingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('chat-rooms.update', $activeRoom) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h6 fw-bold mb-0">{{ __('workspace.dm.group_settings') }}</h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="group_settings_name" class="form-label auth-label">{{ __('workspace.dm.group_name_label') }}</label>
                            <input type="text" id="group_settings_name" name="name" class="form-control auth-input" value="{{ $activeRoom->name }}" maxlength="100" required>
                        </div>
                        <span class="form-label auth-label d-block">{{ __('workspace.dm.add_friends_label') }}</span>
                        <div class="d-flex flex-column gap-2 checkbox-list">
                            @forelse ($invitableFriends as $friend)
                                <label class="d-flex align-items-center justify-content-between p-2 rounded surface-secondary cursor-pointer">
                                    <span class="d-flex align-items-center gap-2">
                                        <img src="{{ $friend->avatarUrl() }}" alt="" width="30" height="30" class="rounded-circle object-fit-cover">
                                        <span class="small fw-semibold text-white">{{ $friend->effectiveDisplayName() }}</span>
                                    </span>
                                    <input type="checkbox" name="friend_ids[]" value="{{ $friend->id }}" class="form-check-input mt-0">
                                </label>
                            @empty
                                <div class="small text-secondary">{{ __('workspace.dm.all_friends_in_group') }}</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="submit" form="leaveGroupForm" class="btn btn-outline-danger btn-sm">{{ __('workspace.dm.leave_group') }}</button>
                        <button type="submit" class="btn btn-discord btn-sm">{{ __('workspace.dm.save_changes') }}</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('chat-rooms.leave', $activeRoom) }}" id="leaveGroupForm">
                    @csrf
                </form>
            </div>
        </div>
    </div>
    @endpush
@endif
