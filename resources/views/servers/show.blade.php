@extends('layouts.workspace')

@section('title', 'Discord | #' . $activeChannel->name . ' | ' . $activeServer->name)
@section('phone_page', 'server')
@section('phone_screen', request()->routeIs('servers.channels.show') ? 'main' : 'list')

@php
    $tabOptions = [
        'profile' => [__('servers.tabs.profile'), $can['ManageServer']],
        'channels' => [__('servers.tabs.channels'), $can['ManageChannels']],
        'roles' => [__('servers.tabs.roles'), $can['ManageRoles']],
        'members' => [__('servers.tabs.members'), $can['ManageRoles'] || $can['KickMembers']],
        'delete' => [__('servers.tabs.delete'), $isOwner]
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
                'label' => __('servers.menu.invite_to_server'),
                'target' => '#invitePeopleModal',
                'icon' => 'M256,136a8,8,0,0,1-8,8H232v16a8,8,0,0,1-16,0V144H200a8,8,0,0,1,0-16h16V112a8,8,0,0,1,16,0v16h16A8,8,0,0,1,256,136ZM144,157.68a68,68,0,1,0-71.9,0c-20.65,6.76-39.23,19.39-54.17,37.17A8,8,0,0,0,24,208H192a8,8,0,0,0,6.13-13.15C183.18,177.07,164.6,164.44,144,157.68Z'
            ];
        }

        if ($canOpenSettings) {
            $menuItems[] = [
                'label' => __('servers.menu.server_settings'),
                'target' => '#serverSettingsModal',
                'icon' => 'M237.94,107.21a8,8,0,0,0-3.89-5.4l-29.83-17-.12-33.62a8,8,0,0,0-2.83-6.08,111.91,111.91,0,0,0-36.72-20.67,8,8,0,0,0-6.46.59L128,41.85,97.88,25a8,8,0,0,0-6.47-.6A111.92,111.92,0,0,0,54.73,45.15a8,8,0,0,0-2.83,6.07l-.15,33.65-29.83,17a8,8,0,0,0-3.89,5.4,106.47,106.47,0,0,0,0,41.56,8,8,0,0,0,3.89,5.4l29.83,17,.12,33.63a8,8,0,0,0,2.83,6.08,111.91,111.91,0,0,0,36.72,20.67,8,8,0,0,0,6.46-.59L128,214.15,158.12,231a7.91,7.91,0,0,0,3.9,1,8.09,8.09,0,0,0,2.57-.42,112.1,112.1,0,0,0,36.68-20.73,8,8,0,0,0,2.83-6.07l.15-33.65,29.83-17a8,8,0,0,0,3.89-5.4A106.47,106.47,0,0,0,237.94,107.21ZM128,168a40,40,0,1,1,40-40A40,40,0,0,1,128,168Z'
            ];
        }

        if ($can['ManageChannels']) {
            $menuItems[] = [
                'label' => __('servers.menu.create_channel'),
                'target' => '#createChannelModal',
                'icon' => 'M128,24A104,104,0,1,0,232,128,104.13,104.13,0,0,0,128,24Zm40,112H136v32a8,8,0,0,1-16,0V136H88a8,8,0,0,1,0-16h32V88a8,8,0,0,1,16,0v32h32a8,8,0,0,1,0,16Z'
            ];
        }
    @endphp

    <button type="button" class="server-menu-toggle phone-hidden" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
        <span class="text-truncate">{{ $activeServer->name }}</span>
        <svg class="server-menu-caret" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
            <path d="M216.49,104.49l-80,80a12,12,0,0,1-17,0l-80-80a12,12,0,0,1,17-17L128,159l71.51-71.52a12,12,0,0,1,17,17Z"/>
        </svg>
    </button>

    <button
        type="button"
        class="server-menu-toggle phone-only"
        data-bs-toggle="offcanvas"
        data-bs-target="#serverMenuSheet"
        aria-controls="serverMenuSheet"
    >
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
                {{ __('servers.menu.leave_server') }}
            </button>
        </li>
    </ul>

    @if ($can['CreateInvite'])
        <button
            type="button"
            class="icon-btn flex-shrink-0"
            title="{{ __('servers.menu.invite') }}"
            aria-label="{{ __('servers.menu.invite') }}"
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
        <span class="small fw-bold text-secondary">{{ __('servers.sidebar.text_channels') }}</span>
        @if ($can['ManageChannels'])
            <button
                type="button"
                class="btn btn-link btn-sm text-secondary p-0 text-decoration-none fs-5 lh-1"
                data-bs-toggle="modal"
                data-bs-target="#createChannelModal"
                title="{{ __('servers.sidebar.create_channel') }}"
                aria-label="{{ __('servers.sidebar.create_channel') }}"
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
        @include('home.partials.phone-back')
        <button
            type="button"
            class="phone-title-btn d-flex align-items-center gap-2 min-w-0"
            aria-label="{{ __('workspace.phone.details') }}"
            data-phone-details-open
        >
            <span class="text-secondary fw-normal fs-5">#</span>
            <span class="fw-bold text-white text-truncate" data-active-channel-title>{{ $activeChannel->name }}</span>
        </button>
    </div>

    <div class="d-flex align-items-center gap-2">
        @include('partials.topbar-actions')
        <button
            type="button"
            class="icon-btn phone-only"
            aria-label="{{ __('servers.search_open') }}"
            aria-expanded="false"
            data-server-search-toggle
        >
            <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                <path d="M229.66,218.34l-50.07-50.06a88.11,88.11,0,1,0-11.31,11.31l50.06,50.07a8,8,0,0,0,11.32-11.32ZM40,112a72,72,0,1,1,72,72A72.08,72.08,0,0,1,40,112Z"/>
            </svg>
        </button>
        <div class="position-relative server-search">
            <input
                type="search"
                class="form-control form-control-sm auth-input"
                placeholder="{{ __('servers.search_placeholder') }}"
                aria-label="{{ __('servers.search_placeholder') }}"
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
            'placeholder' => __('servers.message_channel_placeholder', ['channel' => $activeChannel->name])
        ])
    </section>

    <aside class="workspace-right-panel">
        @include('home.partials.phone-details-header', ['detailsTitle' => $activeServer->name])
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
<div
    class="offcanvas offcanvas-bottom phone-sheet"
    tabindex="-1"
    id="serverMenuSheet"
    aria-label="{{ __('servers.menu.open') }}"
>
    <div class="phone-sheet-handle"></div>
    <div class="offcanvas-body">
        @foreach ($menuItems as $menuItem)
            <button
                type="button"
                class="phone-sheet-item"
                data-bs-dismiss="offcanvas"
                data-bs-toggle="modal"
                data-bs-target="{{ $menuItem['target'] }}"
            >
                <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                    <path d="{{ $menuItem['icon'] }}"/>
                </svg>
                {{ $menuItem['label'] }}
            </button>
        @endforeach
        <button
            type="button"
            class="phone-sheet-item is-danger"
            data-bs-dismiss="offcanvas"
            data-bs-toggle="modal"
            data-bs-target="#leaveServerModal"
        >
            <svg viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">
                <path d="M120,216a8,8,0,0,1-8,8H48a8,8,0,0,1-8-8V40a8,8,0,0,1,8-8h64a8,8,0,0,1,0,16H56V208h56A8,8,0,0,1,120,216Zm109.66-93.66-40-40A8,8,0,0,0,176,88v32H112a8,8,0,0,0,0,16h64v32a8,8,0,0,0,13.66,5.66l40-40A8,8,0,0,0,229.66,122.34Z"/>
            </svg>
            {{ __('servers.menu.leave_server') }}
        </button>
    </div>
</div>

<div class="modal fade" id="leaveServerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('servers.leave', $activeServer) }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title">{{ __('servers.leave_modal.title', ['server' => $activeServer->name]) }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    @if ($isOwner)
                        {{ __('servers.leave_modal.owner_warning') }}
                    @else
                        {{ __('servers.leave_modal.member_confirm', ['server' => $activeServer->name]) }}
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('servers.leave_modal.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('servers.leave_modal.confirm') }}</button>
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
                    <h2 class="modal-title">{{ __('servers.create_channel_modal.title') }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    <label for="new_channel_name" class="form-label auth-label">{{ __('servers.create_channel_modal.name_label') }}</label>
                    <input
                        type="text"
                        id="new_channel_name"
                        name="name"
                        class="form-control auth-input"
                        placeholder="{{ __('servers.create_channel_modal.name_placeholder') }}"
                        data-channel-slug-input
                        required
                    >
                    <div class="form-text small">{{ __('servers.create_channel_modal.slug_hint') }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('servers.create_channel_modal.cancel') }}</button>
                    <button type="submit" class="btn btn-discord">{{ __('servers.create_channel_modal.submit') }}</button>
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
                <h2 class="modal-title">{{ __('servers.invite_modal.title', ['server' => $activeServer->name]) }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
            </div>
            <div class="modal-body">
                <label class="form-label auth-label">{{ __('servers.invite_modal.link_label') }}</label>
                <div class="input-group mb-3">
                    <input
                        type="text"
                        readonly
                        class="form-control auth-input"
                        value="{{ $latestInvite ? route('invites.show', $latestInvite->code) : '' }}"
                        data-invite-link-input
                    >
                    <button type="button" class="btn btn-discord btn-sm" data-copy-invite-btn>{{ __('servers.invite_modal.copy') }}</button>
                </div>

                <div class="d-flex gap-2 align-items-end">
                    <div class="flex-grow-1">
                        <label for="invite_expiration" class="form-label auth-label">{{ __('servers.invite_modal.expire_after') }}</label>
                        <select id="invite_expiration" class="form-select auth-input" data-invite-expiration>
                            <option value="never">{{ __('servers.invite_modal.expirations.never') }}</option>
                            <option value="30m">{{ __('servers.invite_modal.expirations.30m') }}</option>
                            <option value="1h">{{ __('servers.invite_modal.expirations.1h') }}</option>
                            <option value="6h">{{ __('servers.invite_modal.expirations.6h') }}</option>
                            <option value="12h">{{ __('servers.invite_modal.expirations.12h') }}</option>
                            <option value="1d">{{ __('servers.invite_modal.expirations.1d') }}</option>
                            <option value="7d">{{ __('servers.invite_modal.expirations.7d') }}</option>
                        </select>
                    </div>
                    <button
                        type="button"
                        class="btn btn-outline-light btn-sm py-2"
                        data-generate-invite-btn
                        data-invite-url="{{ route('servers.invites.store', $activeServer) }}"
                    >
                        {{ __('servers.invite_modal.generate') }}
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
                <h2 class="modal-title">{{ __('servers.settings_modal.title', ['server' => $activeServer->name]) }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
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
                                        <label class="form-label auth-label">{{ __('servers.settings_modal.server_name') }}</label>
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
                                        <label class="form-label auth-label">{{ __('servers.settings_modal.category') }}</label>
                                        <select name="category" class="form-select auth-input" data-initial-value="{{ $activeServer->category->value }}">
                                            @foreach (\App\Enums\ServerCategory::cases() as $categoryCase)
                                                <option value="{{ $categoryCase->value }}" @selected($activeServer->category->value === $categoryCase->value)>
                                                    {{ __('workspace.categories.' . match ($categoryCase) {
                                                        \App\Enums\ServerCategory::Gaming => 'gaming',
                                                        \App\Enums\ServerCategory::Music => 'music',
                                                        \App\Enums\ServerCategory::Education => 'education',
                                                        \App\Enums\ServerCategory::ScienceAndTech => 'science_and_tech',
                                                        \App\Enums\ServerCategory::Entertainment => 'entertainment',
                                                        \App\Enums\ServerCategory::Community => 'community'
                                                    }) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label auth-label">{{ __('servers.settings_modal.description') }}</label>
                                    <textarea name="description" rows="3" class="form-control auth-input" data-initial-value="{{ $activeServer->description }}">{{ $activeServer->description }}</textarea>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">{{ __('servers.settings_modal.update_icon') }}</label>
                                        <input type="file" accept="image/*" class="form-control auth-input" data-crop-shape="circle" data-crop-target="#edit_server_cropped_icon">
                                        <input type="hidden" id="edit_server_cropped_icon" name="cropped_icon" data-initial-value="">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label auth-label">{{ __('servers.settings_modal.update_banner') }}</label>
                                        <input type="file" accept="image/*" class="form-control auth-input" data-crop-shape="rect" data-crop-target="#edit_server_cropped_banner">
                                        <input type="hidden" id="edit_server_cropped_banner" name="cropped_banner" data-initial-value="">
                                    </div>
                                </div>

                                <div class="d-none" data-live-diff-save-wrap>
                                    <button type="submit" class="btn btn-success px-4">{{ __('servers.settings_modal.save_profile') }}</button>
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
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('servers.settings_modal.rename') }}</button>
                                        </form>
                                        @if ($channels->count() > 1)
                                            <form method="POST" action="{{ route('servers.channels.destroy', [$activeServer, $channelRow]) }}" onsubmit="return confirm(@js(__('servers.settings_modal.delete_channel_confirm', ['channel' => $channelRow->name])))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">{{ __('servers.settings_modal.delete') }}</button>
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
                                {!! __('servers.settings_modal.delete_warning', ['server' => '<strong>' . e($activeServer->name) . '</strong>']) !!}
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
                                {{ __('servers.settings_modal.delete_permanently') }}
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
                    <h2 class="modal-title" id="kickMemberTitle">{{ __('servers.kick_modal.title_prefix') }}<span data-member-name-slot></span>{{ __('servers.kick_modal.title_suffix') }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    {{ __('servers.kick_modal.confirm_prefix') }}<strong data-member-name-slot></strong>{{ __('servers.kick_modal.confirm_middle') }}<strong>{{ $activeServer->name }}</strong>{{ __('servers.kick_modal.confirm_suffix') }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('servers.kick_modal.cancel') }}</button>
                    <button type="submit" class="btn btn-danger">{{ __('servers.kick_modal.submit') }}</button>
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
                    <h2 class="modal-title" id="transferOwnershipTitle">{{ __('servers.transfer_modal.title') }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p>{{ __('servers.transfer_modal.confirm_prefix') }}<strong>{{ $activeServer->name }}</strong>{{ __('servers.transfer_modal.confirm_middle') }}<strong data-member-name-slot></strong>{{ __('servers.transfer_modal.confirm_suffix') }}</p>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="transfer_ownership_acknowledge" required data-confirm-gate>
                        <label class="form-check-label" for="transfer_ownership_acknowledge">
                            {{ __('servers.transfer_modal.acknowledge_prefix') }}<span data-member-name-slot></span>{{ __('servers.transfer_modal.acknowledge_suffix') }}
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('servers.transfer_modal.cancel') }}</button>
                    <button type="submit" class="btn btn-discord" disabled data-confirm-submit>{{ __('servers.transfer_modal.submit') }}</button>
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
                    <h2 class="modal-title" id="deleteServerTitle">{{ __('servers.delete_modal.title', ['server' => $activeServer->name]) }}</h2>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('workspace.modals.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p>{{ __('servers.delete_modal.confirm_prefix') }}<strong>{{ $activeServer->name }}</strong>{{ __('servers.delete_modal.confirm_suffix') }}</p>
                    <label for="delete_server_confirm_name" class="form-label auth-label">{{ __('servers.delete_modal.enter_name_label') }}</label>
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
                    <button type="button" class="btn btn-link" data-bs-dismiss="modal">{{ __('servers.delete_modal.cancel') }}</button>
                    <button type="submit" class="btn btn-danger" disabled data-confirm-submit>{{ __('servers.delete_modal.submit') }}</button>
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
