@extends('layouts.workspace')

@section('title', 'Discord | #' . $activeChannel->name . ' | ' . $activeServer->name)

@php
    $tabOptions = [
        'profile' => ['Server Profile', $can['ManageServer']],
        'channels' => ['Channel Management', $can['ManageChannels']],
        'roles' => ['Roles', $can['ManageRoles']],
        'members' => ['Members', $can['ManageRoles'] || $can['KickMembers']],
        'delete' => ['Delete Server', $isOwner]
    ];
    $settingsTabs = [];

    foreach ($tabOptions as $tabKey => [$tabLabel, $isAllowed]) {
        if ($isAllowed) {
            $settingsTabs[$tabKey] = $tabLabel;
        }
    }

    $canOpenSettings = $settingsTabs !== [];
    $requestedTab = session('settings_tab', '');
    $activeTab = isset($settingsTabs[$requestedTab]) ? $requestedTab : array_key_first($settingsTabs);
@endphp

@section('sidebar_header')
    @php
        $menuItems = [];

        if ($can['CreateInvite']) {
            $menuItems[] = [
                'label' => 'Invite to Server',
                'target' => '#invitePeopleModal',
                'icon' => 'M256,136a8,8,0,0,1-8,8H232v16a8,8,0,0,1-16,0V144H200a8,8,0,0,1,0-16h16V112a8,8,0,0,1,16,0v16h16A8,8,0,0,1,256,136ZM144,157.68a68,68,0,1,0-71.9,0c-20.65,6.76-39.23,19.39-54.17,37.17A8,8,0,0,0,24,208H192a8,8,0,0,0,6.13-13.15C183.18,177.07,164.6,164.44,144,157.68Z'
            ];
        }

        if ($canOpenSettings) {
            $menuItems[] = [
                'label' => 'Server Settings',
                'target' => '#serverSettingsModal',
                'icon' => 'M237.94,107.21a8,8,0,0,0-3.89-5.4l-29.83-17-.12-33.62a8,8,0,0,0-2.83-6.08,111.91,111.91,0,0,0-36.72-20.67,8,8,0,0,0-6.46.59L128,41.85,97.88,25a8,8,0,0,0-6.47-.6A111.92,111.92,0,0,0,54.73,45.15a8,8,0,0,0-2.83,6.07l-.15,33.65-29.83,17a8,8,0,0,0-3.89,5.4,106.47,106.47,0,0,0,0,41.56,8,8,0,0,0,3.89,5.4l29.83,17,.12,33.63a8,8,0,0,0,2.83,6.08,111.91,111.91,0,0,0,36.72,20.67,8,8,0,0,0,6.46-.59L128,214.15,158.12,231a7.91,7.91,0,0,0,3.9,1,8.09,8.09,0,0,0,2.57-.42,112.1,112.1,0,0,0,36.68-20.73,8,8,0,0,0,2.83-6.07l.15-33.65,29.83-17a8,8,0,0,0,3.89-5.4A106.47,106.47,0,0,0,237.94,107.21ZM128,168a40,40,0,1,1,40-40A40,40,0,0,1,128,168Z'
            ];
        }

        if ($can['ManageChannels']) {
            $menuItems[] = [
                'label' => 'Create Channel',
                'target' => '#createChannelModal',
                'icon' => 'M128,24A104,104,0,1,0,232,128,104.13,104.13,0,0,0,128,24Zm40,112H136v32a8,8,0,0,1-16,0V136H88a8,8,0,0,1,0-16h32V88a8,8,0,0,1,16,0v32h32a8,8,0,0,1,0,16Z'
            ];
        }
    @endphp

    <button type="button" class="server-menu-toggle" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
        <span class="text-truncate">{{ $activeServer->name }}</span>
        <svg class="server-menu-caret" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
            <path d="M216.49,104.49l-80,80a12,12,0,0,1-17,0l-80-80a12,12,0,0,1,17-17L128,159l71.51-71.52a12,12,0,0,1,17,17Z"/>
        </svg>
    </button>

    <ul class="dropdown-menu dropdown-menu-dark server-menu">
        @foreach ($menuItems as $menuItem)
            <li>
                <button type="button" class="dropdown-item server-menu-item" data-bs-toggle="modal" data-bs-target="{{ $menuItem['target'] }}">
                    <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                        <path d="{{ $menuItem['icon'] }}"/>
                    </svg>
                    {{ $menuItem['label'] }}
                </button>
            </li>
        @endforeach
        @if ($menuItems !== [])
            <li><hr class="dropdown-divider"></li>
        @endif
        <li>
            <button type="button" class="dropdown-item server-menu-item is-danger" data-bs-toggle="modal" data-bs-target="#leaveServerModal">
                <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                    <path d="M120,216a8,8,0,0,1-8,8H48a8,8,0,0,1-8-8V40a8,8,0,0,1,8-8h64a8,8,0,0,1,0,16H56V208h56A8,8,0,0,1,120,216Zm109.66-93.66-40-40A8,8,0,0,0,176,88v32H112a8,8,0,0,0,0,16h64v32a8,8,0,0,0,13.66,5.66l40-40A8,8,0,0,0,229.66,122.34Z"/>
                </svg>
                Leave Server
            </button>
        </li>
    </ul>

    @if ($can['CreateInvite'])
        <button
            type="button"
            class="icon-btn flex-shrink-0"
            title="Invite"
            aria-label="Invite"
            data-bs-toggle="modal"
            data-bs-target="#invitePeopleModal"
        >
            <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                <path d="M256,136a8,8,0,0,1-8,8H232v16a8,8,0,0,1-16,0V144H200a8,8,0,0,1,0-16h16V112a8,8,0,0,1,16,0v16h16A8,8,0,0,1,256,136ZM144,157.68a68,68,0,1,0-71.9,0c-20.65,6.76-39.23,19.39-54.17,37.17A8,8,0,0,0,24,208H192a8,8,0,0,0,6.13-13.15C183.18,177.07,164.6,164.44,144,157.68Z"/>
            </svg>
        </button>
    @endif
@endsection

@section('sidebar_body')
    <div class="d-flex align-items-center justify-content-between px-2 mb-2">
        <span class="small fw-bold text-secondary">Text Channels</span>
        @if ($can['ManageChannels'])
            <button
                type="button"
                class="btn btn-link btn-sm text-secondary p-0 text-decoration-none fs-5 lh-1"
                data-bs-toggle="modal"
                data-bs-target="#createChannelModal"
                title="Create Channel"
                aria-label="Create Channel"
            >
                +
            </button>
        @endif
    </div>

    <div class="d-flex flex-column gap-1" data-channel-list>
        @foreach ($channels as $channelItem)
            <a
                href="{{ route('servers.channels.show', [$activeServer, $channelItem]) }}"
                class="sidebar-nav-link sidebar-channel-link {{ $channelItem->id === $activeChannel->id ? 'is-active' : '' }}"
                data-ajax-channel-link
                data-channel-id="{{ $channelItem->id }}"
                data-channel-name="{{ $channelItem->name }}"
                data-server-id="{{ $activeServer->id }}"
                data-unread-key="server:{{ $activeServer->id }}:channel:{{ $channelItem->id }}"
            >
                <span class="text-secondary fw-normal">#</span>
                <span class="text-truncate">{{ $channelItem->name }}</span>
            </a>
        @endforeach
    </div>
@endsection

@section('workspace_main')
<header class="workspace-topbar">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <span class="text-secondary fw-normal fs-5">#</span>
        <span class="fw-bold text-white text-truncate" data-active-channel-title>{{ $activeChannel->name }}</span>
    </div>

    <div class="d-flex align-items-center gap-2">
        @include('partials.topbar-actions')
        <div class="position-relative server-search">
            <input
                type="search"
                class="form-control form-control-sm auth-input"
                placeholder="Search server messages..."
                data-server-search-input
                data-search-url="{{ route('servers.search', $activeServer) }}"
            >
            <div
                class="position-absolute end-0 mt-1 p-2 rounded d-none server-search-results"
                data-server-search-results
            ></div>
        </div>
    </div>
</header>

<div class="workspace-content-row">
    <section class="workspace-center overflow-hidden">
        @if ($errors->any())
            <div class="alert alert-danger py-2 small m-3 mb-0">
                @foreach ($errors->all() as $errorMessage)
                    <div>{{ $errorMessage }}</div>
                @endforeach
            </div>
        @endif

        @include('partials.chat-feed', [
            'targetType' => 'channel',
            'targetId' => $activeChannel->id,
            'serverId' => $activeServer->id,
            'canDeleteOthers' => $can['ManageMessages'],
            'canPin' => $can['PinMessages'],
            'canMentionEveryone' => $can['MentionEveryone'],
            'mentionRoles' => $serverRoles->map->only(['name', 'is_mentionable']),
            'placeholder' => 'Message #' . $activeChannel->name
        ])
    </section>

    <aside class="workspace-right-panel">
        @foreach ($participants as $sectionKey => $section)
                <div class="mb-3">
                    <div class="member-group-heading">
                        {{ $section['label'] }} - {{ count($section['entries']) }}
                    </div>
                    <div class="d-flex flex-column gap-1">
                        @foreach ($section['entries'] as $entry)
                            @php
                                $memberUser = $entry['user'];
                            @endphp
                            <button
                                type="button"
                                class="btn btn-link text-start text-decoration-none p-1 rounded d-flex align-items-center gap-2 {{ $sectionKey === 'offline' ? 'opacity-50' : '' }}"
                                data-user-profile-trigger="{{ $memberUser->id }}"
                                data-server-context-id="{{ $activeServer->id }}"
                            >
                                <span class="avatar-with-presence">
                                    <img src="{{ $memberUser->avatarUrl() }}" alt="" width="30" height="30" class="rounded-circle object-fit-cover">
                                    <span class="presence-dot presence-dot-{{ $memberUser->presence_status->value }}" data-presence-dot="{{ $memberUser->id }}"></span>
                                </span>
                                <span class="text-truncate">
                                    <span
                                        class="d-block small fw-semibold text-truncate {{ $entry['color'] ? '' : 'text-white' }}"
                                        @if ($entry['color']) style="color: {{ $entry['color'] }}" @endif
                                    >
                                        {{ $memberUser->effectiveDisplayName() }}
                                    </span>
                                    <span class="d-block text-secondary text-xs" data-presence-label="{{ $memberUser->id }}">
                                        {{ $memberUser->presence_status->label() }}
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
        @endforeach
    </aside>
</div>
@endsection

@push('modals')
<div class="modal fade" id="leaveServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.leave', $activeServer) }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title">Leave {{ $activeServer->name }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if ($isOwner)
                        If other members remain in this server, you must transfer ownership first. If you are the last remaining member, leaving will permanently delete the server.
                    @else
                        Are you sure you want to leave {{ $activeServer->name }}?
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Leave</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if ($can['ManageChannels'])
<div class="modal fade" id="createChannelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.channels.store', $activeServer) }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title">Create Text Channel</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label for="new_channel_name" class="form-label auth-label">Channel name</label>
                    <input
                        type="text"
                        id="new_channel_name"
                        name="name"
                        class="form-control auth-input"
                        placeholder="new-channel"
                        data-channel-slug-input
                        required
                    >
                    <div class="form-text small">Spaces are automatically converted to hyphens.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-discord">Create Channel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if ($can['CreateInvite'])
<div class="modal fade" id="invitePeopleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Invite Friends to {{ $activeServer->name }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label auth-label">Shareable invite link</label>
                <div class="input-group mb-3">
                    <input
                        type="text"
                        readonly
                        class="form-control auth-input"
                        value="{{ $latestInvite ? route('invites.show', $latestInvite->code) : '' }}"
                        data-invite-link-input
                    >
                    <button type="button" class="btn btn-discord btn-sm" data-copy-invite-btn>Copy</button>
                </div>

                <div class="d-flex gap-2 align-items-end">
                    <div class="flex-grow-1">
                        <label for="invite_expiration" class="form-label auth-label">Expire after</label>
                        <select id="invite_expiration" class="form-select auth-input" data-invite-expiration>
                            <option value="never">Never</option>
                            <option value="30m">30 minutes</option>
                            <option value="1h">1 hour</option>
                            <option value="6h">6 hours</option>
                            <option value="12h">12 hours</option>
                            <option value="1d">1 day</option>
                            <option value="7d">7 days</option>
                        </select>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-light btn-sm py-2"
                        data-generate-invite-btn
                        data-invite-url="{{ route('servers.invites.store', $activeServer) }}"
                    >
                        Generate New Link
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if ($canOpenSettings)
<div
    class="modal fade"
    id="serverSettingsModal"
    tabindex="-1"
    aria-hidden="true"
    @if (session('settings_tab')) data-open-on-load @endif
>
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content server-settings-content">
            <div class="modal-header">
                <h2 class="modal-title">Server Settings: {{ $activeServer->name }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body server-settings-body">
                <ul class="nav server-settings-nav" role="tablist" aria-orientation="vertical">
                    @foreach ($settingsTabs as $tabKey => $tabLabel)
                        <li class="nav-item" role="presentation">
                            <button
                                class="nav-link w-100 {{ $tabKey === $activeTab ? 'active' : '' }} {{ $tabKey === 'delete' ? 'is-danger' : '' }}"
                                data-bs-toggle="tab"
                                data-bs-target="#srvTab{{ ucfirst($tabKey) }}"
                                type="button"
                            >
                                {{ $tabLabel }}
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div class="tab-content server-settings-panels">
                    @if ($can['ManageServer'])
                        <div class="tab-pane fade {{ $activeTab === 'profile' ? 'show active' : '' }}" id="srvTabProfile">
                            <form method="POST" action="{{ route('servers.update', $activeServer) }}" data-live-diff-form>
                                @csrf
                                @method('PATCH')
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">Server name</label>
                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ $activeServer->name }}"
                                            data-initial-value="{{ $activeServer->name }}"
                                            class="form-control auth-input"
                                            required
                                        >
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">Category</label>
                                        <select name="category" class="form-select auth-input" data-initial-value="{{ $activeServer->category->value }}">
                                            @foreach ($categories as $categoryOption)
                                                <option value="{{ $categoryOption }}" @selected($activeServer->category->value === $categoryOption)>
                                                    {{ $categoryOption }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label auth-label">Description</label>
                                    <textarea name="description" rows="3" class="form-control auth-input" data-initial-value="{{ $activeServer->description }}">{{ $activeServer->description }}</textarea>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">Update server icon (1:1)</label>
                                        <input type="file" accept="image/*" class="form-control auth-input" data-crop-shape="circle" data-crop-target="#edit_server_cropped_icon">
                                        <input type="hidden" id="edit_server_cropped_icon" name="cropped_icon" data-initial-value="">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">Update server banner (2:1)</label>
                                        <input type="file" accept="image/*" class="form-control auth-input" data-crop-shape="rect" data-crop-target="#edit_server_cropped_banner">
                                        <input type="hidden" id="edit_server_cropped_banner" name="cropped_banner" data-initial-value="">
                                    </div>
                                </div>

                                <div class="d-none" data-live-diff-save-wrap>
                                    <button type="submit" class="btn btn-success px-4">Save Server Profile</button>
                                </div>
                            </form>
                        </div>
                    @endif

                    @if ($can['ManageChannels'])
                        <div class="tab-pane fade {{ $activeTab === 'channels' ? 'show active' : '' }}" id="srvTabChannels">
                            <div class="d-flex flex-column gap-2">
                                @foreach ($channels as $channelRow)
                                    <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded surface-tertiary">
                                        <form method="POST" action="{{ route('servers.channels.update', [$activeServer, $channelRow]) }}" class="d-flex align-items-center gap-2 flex-grow-1">
                                            @csrf
                                            @method('PATCH')
                                            <span class="text-secondary fw-normal">#</span>
                                            <input type="text" name="name" value="{{ $channelRow->name }}" class="form-control form-control-sm auth-input" data-channel-slug-input required>
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Rename</button>
                                        </form>
                                        @if ($channels->count() > 1)
                                            <form method="POST" action="{{ route('servers.channels.destroy', [$activeServer, $channelRow]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="tab-pane fade {{ $activeTab === 'roles' ? 'show active' : '' }}" id="srvTabRoles">
                        @if ($can['ManageRoles'])
                            @include('servers.partials.settings-roles')
                        @endif
                    </div>

                    <div class="tab-pane fade {{ $activeTab === 'members' ? 'show active' : '' }}" id="srvTabMembers">
                        @if (isset($settingsTabs['members']))
                            @include('servers.partials.settings-members')
                        @endif
                    </div>

                    @if ($isOwner)
                        <div class="tab-pane fade {{ $activeTab === 'delete' ? 'show active' : '' }}" id="srvTabDelete">
                            <p class="text-secondary mb-3">
                                Permanently deleting <strong>{{ $activeServer->name }}</strong> removes all channels, messages, and invites.
                            </p>
                            @error('confirm_name')
                                <div class="text-danger small mb-3">{{ $message }}</div>
                            @enderror
                            <button
                                type="button"
                                class="btn btn-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteServerModal"
                            >
                                Delete Server Permanently
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if ($can['KickMembers'])
<div class="modal fade" id="kickMemberModal" tabindex="-1" aria-labelledby="kickMemberTitle" aria-hidden="true" data-member-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title" id="kickMemberTitle">Kick '<span data-member-name-slot></span>'</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to kick <strong data-member-name-slot></strong> from <strong>{{ $activeServer->name }}</strong>? They will be able to rejoin with a new invite.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Kick</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if ($isOwner)
<div class="modal fade" id="transferOwnershipModal" tabindex="-1" aria-labelledby="transferOwnershipTitle" aria-hidden="true" data-member-modal>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.transfer-ownership', $activeServer) }}" data-confirm-form>
                @csrf
                <input type="hidden" name="user_id" value="" data-member-id-input>
                <div class="modal-header">
                    <h2 class="modal-title" id="transferOwnershipTitle">Transfer ownership</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Transfer ownership of <strong>{{ $activeServer->name }}</strong> to <strong data-member-name-slot></strong>?</p>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="transfer_ownership_acknowledge" required data-confirm-gate>
                        <label class="form-check-label" for="transfer_ownership_acknowledge">
                            I acknowledge that by transferring ownership of this server to <span data-member-name-slot></span>, it officially belongs to them.
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-discord" disabled data-confirm-submit>Transfer ownership</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteServerModal" tabindex="-1" aria-labelledby="deleteServerTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.destroy', $activeServer) }}" data-confirm-form>
                @csrf
                @method('DELETE')
                <input type="hidden" name="confirm_force_delete" value="1">
                <div class="modal-header">
                    <h2 class="modal-title" id="deleteServerTitle">Delete '{{ $activeServer->name }}'</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong>{{ $activeServer->name }}</strong>? This action cannot be undone.</p>
                    <label for="delete_server_confirm_name" class="form-label auth-label">Enter server name</label>
                    <input
                        type="text"
                        id="delete_server_confirm_name"
                        name="confirm_name"
                        class="form-control auth-input"
                        autocomplete="off"
                        required
                        data-confirm-gate
                        data-expected-value="{{ $activeServer->name }}"
                    >
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" disabled data-confirm-submit>Delete server</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endpush

@if ($canOpenSettings)
@push('scripts')
<script>
    function isGateSatisfied(gateInput) {
        if (gateInput.type === 'checkbox') {
            return gateInput.checked;
        }

        return gateInput.value === gateInput.dataset.expectedValue;
    }

    function fillMemberModal(modalElement, trigger) {
        const memberIdInput = modalElement.querySelector('[data-member-id-input]');
        const formElement = modalElement.querySelector('form');

        modalElement.querySelectorAll('[data-member-name-slot]').forEach((slot) => {
            slot.textContent = trigger.dataset.memberName;
        });

        if (memberIdInput) {
            memberIdInput.value = trigger.dataset.memberId;
        }

        if (trigger.dataset.memberAction) {
            formElement.action = trigger.dataset.memberAction;
        }
    }

    document.querySelectorAll('[data-member-modal]').forEach((modalElement) => {
        modalElement.addEventListener('show.bs.modal', (event) => {
            if (event.relatedTarget) {
                fillMemberModal(modalElement, event.relatedTarget);
            }
        });
    });

    document.querySelectorAll('[data-confirm-form]').forEach((formElement) => {
        const gateInput = formElement.querySelector('[data-confirm-gate]');
        const submitButton = formElement.querySelector('[data-confirm-submit]');
        const modalElement = formElement.closest('.modal');

        function updateSubmitButton() {
            submitButton.disabled = ! isGateSatisfied(gateInput);
        }

        gateInput.addEventListener('input', updateSubmitButton);
        gateInput.addEventListener('change', updateSubmitButton);
        modalElement.addEventListener('hidden.bs.modal', () => {
            formElement.reset();
            updateSubmitButton();
        });
    });
</script>
@endpush
@endif
