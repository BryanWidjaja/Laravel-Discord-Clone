@extends('layouts.workspace')

@section('title', __('workspace.friends.title'))
@section('phone_page', 'home')
@section('phone_screen', request('view') === 'friends' ? 'main' : 'list')

@include('home.partials.dm-sidebar')

@section('workspace_main')
<header class="workspace-topbar">
    @include('home.partials.phone-back')
    <div class="friends-header">
        <span class="friends-title">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            {{ __('workspace.friends.heading') }}
        </span>
        <span class="friends-divider" aria-hidden="true"></span>
        <ul class="nav friends-tabs" id="friendsTabList" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabOnline" type="button" role="tab">{{ __('workspace.friends.tabs.online') }}</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAll" type="button" role="tab">{{ __('workspace.friends.tabs.all') }}</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPending" type="button" role="tab">
                    {{ __('workspace.friends.tabs.pending') }}
                    @if ($friends['incoming']->count() > 0)
                        <span class="friends-tab-badge">{{ $friends['incoming']->count() }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link friends-tab-add" data-bs-toggle="tab" data-bs-target="#tabAddFriend" type="button" role="tab">{{ __('workspace.friends.tabs.add') }}</button>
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
                        placeholder="{{ __('workspace.friends.search_placeholder') }}"
                        aria-label="{{ __('workspace.friends.search_online_aria') }}"
                        data-friend-search="#onlineFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="onlineFriendsList">
                    @if ($friends['online']->count() > 0)
                        <h2 class="friends-list-heading">{{ __('workspace.friends.online_count', ['count' => $friends['online']->count()]) }}</h2>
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
                                    <button type="submit" class="icon-btn icon-btn-round" aria-label="{{ __('workspace.friends.message') }}" title="{{ __('workspace.friends.message') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="{{ __('workspace.friends.remove') }}" title="{{ __('workspace.friends.remove') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty">{{ __('workspace.friends.empty_online') }}</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>{{ __('workspace.friends.empty_search') }}</p>
            </div>

            <div class="tab-pane fade" id="tabAll" role="tabpanel">
                <div class="friends-search">
                    <input
                        type="search"
                        class="form-control auth-input"
                        placeholder="{{ __('workspace.friends.search_placeholder') }}"
                        aria-label="{{ __('workspace.friends.search_all_aria') }}"
                        data-friend-search="#allFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="allFriendsList">
                    @if ($friends['all']->count() > 0)
                        <h2 class="friends-list-heading">{{ __('workspace.friends.all_count', ['count' => $friends['all']->count()]) }}</h2>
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
                                    <button type="submit" class="icon-btn icon-btn-round" aria-label="{{ __('workspace.friends.message') }}" title="{{ __('workspace.friends.message') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="{{ __('workspace.friends.remove') }}" title="{{ __('workspace.friends.remove') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty">{{ __('workspace.friends.empty_all') }}</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>{{ __('workspace.friends.empty_search') }}</p>
            </div>

            <div class="tab-pane fade" id="tabPending" role="tabpanel">
                <div class="friends-search">
                    <input
                        type="search"
                        class="form-control auth-input"
                        placeholder="{{ __('workspace.friends.search_placeholder') }}"
                        aria-label="{{ __('workspace.friends.search_pending_aria') }}"
                        data-friend-search="#pendingFriendsList"
                    >
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </div>
                <div id="pendingFriendsList">
                    <h2 class="friends-list-heading">{{ __('workspace.friends.incoming_count', ['count' => $friends['incoming']->count()]) }}</h2>
                    @forelse ($friends['incoming'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                <div>
                                    <div class="friend-name">{{ $friendUser->effectiveDisplayName() }}</div>
                                    <div class="friend-status">{{ __('workspace.friends.incoming_request', ['handle' => $friendUser->handle()]) }}</div>
                                </div>
                            </div>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('friends.accept', $entry['friendship_id']) }}">
                                    @csrf
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-accept" aria-label="{{ __('workspace.friends.accept') }}" title="{{ __('workspace.friends.accept') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg></button>
                                </form>
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="{{ __('workspace.friends.ignore') }}" title="{{ __('workspace.friends.ignore') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty-line">{{ __('workspace.friends.empty_incoming') }}</div>
                    @endforelse

                    <h2 class="friends-list-heading mt-4">{{ __('workspace.friends.outgoing_count', ['count' => $friends['outgoing']->count()]) }}</h2>
                    @forelse ($friends['outgoing'] as $entry)
                        @php($friendUser = $entry['user'])
                        <div class="friend-row" data-friend-item="{{ $friendUser->effectiveDisplayName() }} {{ $friendUser->handle() }}">
                            <div class="d-flex align-items-center gap-3">
                                <img src="{{ $friendUser->avatarUrl() }}" alt="" width="32" height="32" class="rounded-circle object-fit-cover">
                                <div>
                                    <div class="friend-name">{{ $friendUser->effectiveDisplayName() }}</div>
                                    <div class="friend-status">{{ __('workspace.friends.outgoing_request', ['handle' => $friendUser->handle()]) }}</div>
                                </div>
                            </div>
                            <div class="friend-row-actions">
                                <form method="POST" action="{{ route('friends.destroy', $entry['friendship_id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn-round friend-action-danger" aria-label="{{ __('workspace.friends.cancel') }}" title="{{ __('workspace.friends.cancel') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg></button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="friends-empty-line">{{ __('workspace.friends.empty_outgoing') }}</div>
                    @endforelse
                </div>
                <p class="friends-empty-search d-none" data-friend-search-empty>{{ __('workspace.friends.empty_search') }}</p>
            </div>

            <div class="tab-pane fade" id="tabAddFriend" role="tabpanel">
                <h2 class="friends-add-heading">{{ __('workspace.friends.add_heading') }}</h2>
                <p class="friends-add-help">
                    {{ __('workspace.friends.add_help_prefix') }} <code>tester#2002</code>{{ __('workspace.friends.add_help_suffix') }}
                </p>

                <form method="POST" action="{{ route('friends.store') }}" class="friends-add-form">
                    @csrf
                    <input
                        type="text"
                        name="handle"
                        value="{{ old('handle') }}"
                        class="form-control auth-input"
                        placeholder="{{ __('workspace.friends.handle_placeholder') }}"
                        required
                    >
                    <button type="submit" class="btn btn-discord btn-sm">{{ __('workspace.friends.send_request') }}</button>
                </form>
            </div>
        </div>
    </section>

    <aside class="workspace-right-panel">
        <h2 class="friends-active-heading">{{ __('workspace.friends.active_now') }}</h2>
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
                    {{ __('workspace.friends.active_empty') }}
                </div>
            @endforelse
        </div>
    </aside>
</div>
@endsection
