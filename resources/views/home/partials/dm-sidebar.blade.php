@section('sidebar_header')
    <span class="sidebar-title w-100 text-center">Direct Messages</span>
@endsection

@section('sidebar_body')
    <div class="d-flex align-items-center justify-content-between px-2 mb-2">
        <span class="small fw-bold text-secondary">Direct Messages</span>
        <button
            type="button"
            class="btn btn-link btn-sm text-secondary p-0 text-decoration-none fs-5 lh-1"
            data-bs-toggle="modal"
            data-bs-target="#createChatRoomModal"
            title="Create DM or Group Chat"
            aria-label="Create DM or Group Chat"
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
                No conversations yet. Click + to start a DM or Group Chat.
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
                    <h2 class="modal-title h6 fw-bold mb-0">Start a DM or Group Chat</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Select 1 friend for a Direct Message, or select 2 or more friends to create a Group Chat.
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
                            <div class="small text-secondary">Add friends first to start a conversation.</div>
                        @endforelse
                    </div>

                    <div class="d-none" data-group-only-fields>
                        <div class="mb-3">
                            <label for="group_chat_name" class="form-label auth-label">Group Name</label>
                            <input type="text" id="group_chat_name" name="name" class="form-control auth-input" placeholder="Weekend Squad">
                        </div>
                        <div class="mb-2">
                            <label for="group_chat_image_file" class="form-label auth-label">Group Icon (Optional)</label>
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
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-discord btn-sm">Open Conversation</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush
