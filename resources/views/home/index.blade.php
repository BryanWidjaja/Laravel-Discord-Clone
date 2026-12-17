@extends('layouts.workspace')

@section('title', 'Discord | Friends')

@include('home.partials.dm-sidebar')

@section('workspace_main')
<header class="workspace-topbar">
    <div class="friends-header">
        <span class="friends-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            Friends
        </span>
        <span class="friends-divider" aria-hidden="true"></span>
        <ul class="nav friends-tabs" id="friendsTabList" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabOnline" type="button" role="tab">Online</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAll" type="button" role="tab">All</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPending" type="button" role="tab">
                    Pending
                    @if ($friends['incoming']->count() > 0)
                        <span class="friends-tab-badge">{{ $friends['incoming']->count() }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link friends-tab-add" data-bs-toggle="tab" data-bs-target="#tabAddFriend" type="button" role="tab">Add Friend</button>
            </li>
        </ul>
    </div>
</header>

<div class="workspace-content-row">
    <section class="workspace-center p-3 pt-2">
        @if ($errors->any())
            <div class="alert friends-alert friends-alert-error">
                @foreach ($errors->all() as $errorMessage)
                    <div>{{ $errorMessage }}</div>
                @endforeach
            </div>
        @endif

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabOnline" role="tabpanel">
                <div class="friends-search">
                    <input
                        type="search"
                        class="form-control auth-input"
                        placeholder="Search"
                        aria-label="Search online friends"
                        data-friend-search="#onlineFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="onlineFriendsList">
                    @if ($friends['online']->count() > 0)
                        <h2 class="friends-list-heading">Online - {{ $friends['online']->count() }}</h2>
                    @endif
                    @forelse ($friends['online'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <button
                                type="button"
                                class="btn btn-link p-0 text-start text-decoration-none d-flex align-items-center gap-3"
                                data-user-profile-trigger="{{ $friendUser->id }}"
                            >
                                <span class="avatar-with-presence">
                                    <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                    <span class="presence-dot presence-dot-{{ $friendUser->presence_status->value }}" data-presence-dot="{{ $friendUser->id }}"></span>
                                </span>
                                <span>
                                    <span class="d-block friend-name">
                                        {{ $friendUser->effectiveDisplayName() }}
                                    </span>
                                    <span class="d-block friend-status" data-presence-label="{{ $friendUser->id }}">
                                        {{ $friendUser->presence_status->label() }}
                                    </span>
                                </span>
                            </button>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('chat-rooms.store') }}">
                                    @csrf
                                    <input type="hidden" name="friend_ids[]" value="{{ $friendUser->id }}">
                                    <button type="submit" class="icon-btn icon-btn-round" aria-label="Message" title="Message"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="Remove" title="Remove"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty">No friends are online right now.</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>No one with that name could be found.</p>
            </div>

            <div class="tab-pane fade" id="tabAll" role="tabpanel">
                <div class="friends-search">
                    <input
                        type="search"
                        class="form-control auth-input"
                        placeholder="Search"
                        aria-label="Search all friends"
                        data-friend-search="#allFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="allFriendsList">
                    @if ($friends['all']->count() > 0)
                        <h2 class="friends-list-heading">All friends - {{ $friends['all']->count() }}</h2>
                    @endif
                    @forelse ($friends['all'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <button
                                type="button"
                                class="btn btn-link p-0 text-start text-decoration-none d-flex align-items-center gap-3"
                                data-user-profile-trigger="{{ $friendUser->id }}"
                            >
                                <span class="avatar-with-presence">
                                    <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                    <span class="presence-dot presence-dot-{{ $friendUser->presence_status->value }}" data-presence-dot="{{ $friendUser->id }}"></span>
                                </span>
                                <span>
                                    <span class="d-block friend-name">
                                        {{ $friendUser->effectiveDisplayName() }}
                                        <span class="friend-handle">{{ $friendUser->handle() }}</span>
                                    </span>
                                    <span class="d-block friend-status" data-presence-label="{{ $friendUser->id }}">
                                        {{ $friendUser->presence_status->label() }}
                                    </span>
                                </span>
                            </button>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('chat-rooms.store') }}">
                                    @csrf
                                    <input type="hidden" name="friend_ids[]" value="{{ $friendUser->id }}">
                                    <button type="submit" class="icon-btn icon-btn-round" aria-label="Message" title="Message"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="Remove" title="Remove"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty">You have no friends yet. Use Add Friend to connect!</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>No one with that name could be found.</p>
            </div>

            <div class="tab-pane fade" id="tabPending" role="tabpanel">
                <div class="friends-search">
                    <input
                        type="search"
                        class="form-control auth-input"
                        placeholder="Search"
                        aria-label="Search pending requests"
                        data-friend-search="#pendingFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="pendingFriendsList">
                    <h2 class="friends-list-heading">Incoming - {{ $friends['incoming']->count() }}</h2>
                    @forelse ($friends['incoming'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                <div>
                                    <div class="friend-name">{{ $friendUser->effectiveDisplayName() }}</div>
                                    <div class="friend-status">Incoming Friend Request: {{ $friendUser->handle() }}</div>
                                </div>
                            </div>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('friends.accept', $entry['friendship_id']) }}">
                                    @csrf
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-accept" aria-label="Accept" title="Accept"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="Ignore" title="Ignore"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty-line">No incoming requests.</div>
                    @endforelse

                    <h2 class="friends-list-heading mt-4">Outgoing - {{ $friends['outgoing']->count() }}</h2>
                    @forelse ($friends['outgoing'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                <div>
                                    <div class="friend-name">{{ $friendUser->effectiveDisplayName() }}</div>
                                    <div class="friend-status">Outgoing Friend Request: {{ $friendUser->handle() }}</div>
                                </div>
                            </div>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="Cancel" title="Cancel"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty-line">No outgoing requests.</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>No one with that name could be found.</p>
            </div>

            <div class="tab-pane fade" id="tabAddFriend" role="tabpanel">
                <h2 class="friends-add-heading">Add Friend</h2>
                <p class="friends-add-help">
                    You can add friends with their exact Discord username#discriminator tag (for example, <code>tester#2002</code>).
                </p>

                <form method="POST" action="{{ route('friends.store') }}" class="friends-add-form">
                    @csrf
                    <input
                        type="text"
                        name="handle"
                        value="{{ old('handle') }}"
                        class="form-control auth-input"
                        placeholder="Enter a username#0000"
                        required
                    >
                    <button type="submit" class="btn btn-discord btn-sm">Send Friend Request</button>
                </form>
            </div>
        </div>
    </section>

    <aside class="workspace-right-panel">
        <h2 class="friends-active-heading">Active now</h2>
        <div class="d-flex flex-column gap-2">
            @forelse ($friends['online'] as $entry)
                @php($activeFriend = $entry['user'])
                <button
                    type="button"
                    class="btn btn-link text-start text-decoration-none friends-active-card"
                    data-user-profile-trigger="{{ $activeFriend->id }}"
                >
                    <span class="avatar-with-presence">
                        <img src="{{ $activeFriend->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                        <span class="presence-dot presence-dot-{{ $activeFriend->presence_status->value }}" data-presence-dot="{{ $activeFriend->id }}"></span>
                    </span>
                    <span class="text-truncate">
                        <span class="d-block friend-name text-truncate">{{ $activeFriend->effectiveDisplayName() }}</span>
                        <span class="d-block friend-status text-truncate" data-presence-label="{{ $activeFriend->id }}">
                            {{ $activeFriend->presence_status->label() }}
                        </span>
                    </span>
                </button>
            @empty
                <div class="friends-empty-line">
                    It is quiet for now... When friends are online, they will appear here.
                </div>
            @endforelse
        </div>
    </aside>
</div>
@endsection
