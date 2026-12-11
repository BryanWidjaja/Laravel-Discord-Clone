@extends('layouts.workspace')

@php
    $pageName = $activeRoom->displayTitleFor(auth()->user());

    if ($activeRoom->type->value === 'dm') {
        $otherUser = $activeRoom->participants->firstWhere('id', '!=', auth()->id());
        $pageName = '@' . ($otherUser?->username ?? $pageName);
    }
@endphp

@section('title', 'Discord | ' . $pageName)

@include('home.partials.dm-sidebar')

@section('workspace_main')
<header class="workspace-topbar">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <img src="{{ $activeRoom->imageUrlFor(auth()->user()) }}" alt="" width="28" height="28" class="rounded-circle object-fit-cover">
        <span class="fw-bold text-white text-truncate">{{ $activeRoom->displayTitleFor(auth()->user()) }}</span>
        @if ($activeRoom->type->value === 'group')
            <span class="badge bg-secondary flex-shrink-0">{{ $activeRoom->participants->count() }} Members</span>
        @endif
    </div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0">
        @include('partials.topbar-actions')
        @if ($activeRoom->type->value === 'group')
            <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#groupSettingsModal">
                Group Settings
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
            'placeholder' => 'Message ' . $activeRoom->displayTitleFor(auth()->user())
        ])
    </section>

    <aside class="workspace-right-panel">
        <h2 class="member-group-heading">Participants - {{ $activeRoom->participants->count() }}</h2>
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
                        <h2 class="modal-title h6 fw-bold mb-0">Group Settings</h2>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="group_settings_name" class="form-label auth-label">Group Name</label>
                            <input type="text" id="group_settings_name" name="name" class="form-control auth-input" value="{{ $activeRoom->name }}" maxlength="100" required>
                        </div>
                        <span class="form-label auth-label d-block">Add Friends</span>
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
                                <div class="small text-secondary">All your friends are already in this group.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="submit" form="leaveGroupForm" class="btn btn-outline-danger btn-sm">Leave Group</button>
                        <button type="submit" class="btn btn-discord btn-sm">Save Changes</button>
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
