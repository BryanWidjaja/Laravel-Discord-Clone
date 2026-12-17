@section('sidebar_header')
    <span class="sidebar-title w-100 text-center">{{ __('workspace.dm.heading') }}</span>
@endsection

@section('sidebar_body')
    <a
        href="{{ route('home', ['view' => 'friends']) }}"
        class="sidebar-nav-link phone-only mb-2 {{ request()->routeIs('home') ? 'is-active' : '' }}"
    >
        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
        </svg>
        <span class="text-truncate">{{ __('workspace.friends.heading') }}</span>
    </a>

    <div class="d-flex align-items-center justify-content-between px-2 mb-2">
        <span class="small fw-bold text-secondary">{{ __('workspace.dm.heading') }}</span>
        <button
            type="button"
            class="btn btn-link btn-sm text-secondary p-0 text-decoration-none fs-5 lh-1"
            data-bs-toggle="modal"
            data-bs-target="#createChatRoomModal"
            title="{{ __('workspace.dm.create_title') }}"
            aria-label="{{ __('workspace.dm.create_title') }}"
        >
            +
        </button>
    </div>

    <div class="d-flex flex-column gap-1">
        @forelse ($chatRooms as $room)
            @php
                $isActiveRoom = isset($activeRoom) && $activeRoom !== null && $activeRoom->id === $room->id;
                $otherParticipant = $room->type->value === 'dm'
                    ? $room->participants->firstWhere('id', '!=', auth()->id())
                    : null;
            @endphp
            <a
                href="{{ route('chat-rooms.show', $room) }}"
                class="sidebar-nav-link {{ $isActiveRoom ? 'is-active' : '' }}"
                data-unread-key="room:{{ $room->id }}"
            >
                <span class="avatar-with-presence">
                    <img src="{{ $room->imageUrlFor(auth()->user()) }}" alt="" width="30" height="30" class="rounded-circle object-fit-cover">
                    @if ($otherParticipant)
                        <span class="presence-dot presence-dot-{{ $otherParticipant->presence_status->value }}" data-presence-dot="{{ $otherParticipant->id }}"></span>
                    @endif
                </span>
                <span class="text-truncate">{{ $room->displayTitleFor(auth()->user()) }}</span>
            </a>
        @empty
            <div class="px-2 py-2 small text-secondary text-center">
                {{ __('workspace.dm.empty') }}
            </div>
        @endforelse
    </div>
@endsection

@push('modals')
<div class="modal fade" id="createChatRoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('chat-rooms.store') }}" data-create-room-form>
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold mb-0">{{ __('workspace.dm.modal_title') }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        {{ __('workspace.dm.modal_help') }}
                    </p>

                    <div class="d-flex flex-column gap-2 mb-3 checkbox-list">
                        @forelse ($acceptedFriends as $friend)
                            <label class="d-flex align-items-center justify-content-between p-2 rounded surface-secondary cursor-pointer">
                                <span class="d-flex align-items-center gap-2">
                                    <img src="{{ $friend->avatarUrl() }}" alt="" width="30" height="30" class="rounded-circle object-fit-cover">
                                    <span class="small fw-semibold text-white">{{ $friend->effectiveDisplayName() }}</span>
                                    <span class="small text-secondary">{{ $friend->handle() }}</span>
                                </span>
                                <input type="checkbox" name="friend_ids[]" value="{{ $friend->id }}" class="form-check-input mt-0">
                            </label>
                        @empty
                            <div class="small text-secondary">{{ __('workspace.dm.add_friends_first') }}</div>
                        @endforelse
                    </div>

                    <div class="d-none" data-group-only-fields>
                        <div class="mb-3">
                            <label for="group_chat_name" class="form-label auth-label">{{ __('workspace.dm.group_name_label') }}</label>
                            <input type="text" id="group_chat_name" name="name" class="form-control auth-input" placeholder="{{ __('workspace.dm.group_name_placeholder') }}">
                        </div>
                        <div class="mb-2">
                            <label for="group_chat_image_file" class="form-label auth-label">{{ __('workspace.dm.group_icon_label') }}</label>
                            <input
                                type="file"
                                id="group_chat_image_file"
                                accept="image/*"
                                class="form-control auth-input"
                                data-crop-shape="circle"
                                data-crop-target="#group_chat_cropped_image"
                            >
                            <input type="hidden" id="group_chat_cropped_image" name="cropped_image">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('workspace.dm.cancel') }}</button>
                    <button type="submit" class="btn btn-discord btn-sm">{{ __('workspace.dm.open_conversation') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush
