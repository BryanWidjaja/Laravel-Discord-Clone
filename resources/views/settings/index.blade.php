@extends('layouts.workspace')

@section('title', 'Discord | User Settings')

@section('sidebar_header')
    <span class="settings-nav-heading p-0">User settings</span>
@endsection

@section('sidebar_body')
    <nav class="settings-nav" aria-label="User settings">
        <a href="{{ route('settings.index') }}" class="settings-nav-item is-active" aria-current="page">My account</a>
        <div class="settings-nav-divider"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="settings-nav-item is-danger">Log Out</button>
        </form>
    </nav>
@endsection

@section('workspace_main')
<div class="workspace-center settings-page">
    <div class="settings-content">
        <div class="settings-header">
            <h1 class="settings-title">My account</h1>
            <a
                href="{{ route('home') }}"
                class="icon-btn settings-close"
                title="Close settings"
                aria-label="Close settings"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M18.3 5.71a1 1 0 0 0-1.41 0L12 10.59 7.11 5.7A1 1 0 0 0 5.7 7.11L10.59 12 5.7 16.89a1 1 0 1 0 1.41 1.41L12 13.41l4.89 4.89a1 1 0 0 0 1.41-1.41L13.41 12l4.89-4.89a1 1 0 0 0 0-1.4z"/>
                </svg>
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                @foreach ($errors->all() as $errorMessage)
                    <div>{{ $errorMessage }}</div>
                @endforeach
            </div>
        @endif

        <div class="settings-card">
            <div
                id="settingsBannerPreview"
                class="settings-banner"
                @if ($user->bannerUrl()) style="background-image: url({{ $user->bannerUrl() }});" @endif
            ></div>

            <div class="settings-card-body">
                <div class="d-flex align-items-end gap-3 mb-3">
                    <img
                        id="settingsAvatarPreview"
                        src="{{ $user->avatarUrl() }}"
                        alt="{{ $user->username }}"
                        width="80"
                        height="80"
                        class="settings-avatar"
                    >
                    <div class="pb-1">
                        <h2 class="settings-card-title mb-0">{{ $user->effectiveDisplayName() }}</h2>
                        <div class="small text-secondary">{{ $user->handle() }}</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" data-live-diff-form>
                    @csrf
                    @method('PATCH')

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="settings_avatar_file" class="form-label auth-label">Profile picture (1:1)</label>
                            <input
                                type="file"
                                id="settings_avatar_file"
                                accept="image/*"
                                class="form-control auth-input"
                                data-crop-shape="circle"
                                data-crop-target="#settings_cropped_avatar"
                                data-crop-preview="#settingsAvatarPreview"
                            >
                            <input type="hidden" id="settings_cropped_avatar" name="cropped_avatar" data-initial-value="">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="remove_avatar" name="remove_avatar" value="1" data-initial-checked="0">
                                <label class="form-check-label small text-secondary" for="remove_avatar">Remove current avatar</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="settings_banner_file" class="form-label auth-label">Profile banner (2:1)</label>
                            <input
                                type="file"
                                id="settings_banner_file"
                                accept="image/*"
                                class="form-control auth-input"
                                data-crop-shape="rect"
                                data-crop-target="#settings_cropped_banner"
                                data-crop-preview="#settingsBannerPreview"
                            >
                            <input type="hidden" id="settings_cropped_banner" name="cropped_banner" data-initial-value="">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="remove_banner" name="remove_banner" value="1" data-initial-checked="0">
                                <label class="form-check-label small text-secondary" for="remove_banner">Remove current banner</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="settings_username" class="form-label auth-label">Username</label>
                            <input
                                type="text"
                                id="settings_username"
                                name="username"
                                value="{{ old('username', $user->username) }}"
                                data-initial-value="{{ $user->username }}"
                                class="form-control auth-input"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="settings_display_name" class="form-label auth-label">Display name</label>
                            <input
                                type="text"
                                id="settings_display_name"
                                name="display_name"
                                value="{{ old('display_name', $user->display_name ?? '') }}"
                                data-initial-value="{{ $user->display_name ?? '' }}"
                                class="form-control auth-input"
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="settings_bio" class="form-label auth-label">About me</label>
                        <textarea
                            id="settings_bio"
                            name="bio"
                            rows="3"
                            data-initial-value="{{ $user->bio ?? '' }}"
                            class="form-control auth-input"
                        >{{ old('bio', $user->bio ?? '') }}</textarea>
                    </div>

                    <div class="settings-field-box mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small fw-semibold text-secondary">Email</div>
                            <div
                                class="small text-white"
                                data-email-display
                                data-masked-email="{{ $user->maskedEmail() }}"
                                data-real-email="{{ $user->email }}"
                            >
                                {{ $user->maskedEmail() }}
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-email-reveal-btn>Reveal</button>
                    </div>

                    <div class="d-none" data-live-diff-save-wrap>
                        <button type="submit" class="btn btn-success btn-sm px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="settings-card settings-card-body">
            <h2 class="settings-card-title">Password and Security</h2>
            <p class="small text-secondary mb-3">
                @if ($user->security_answer_hash !== null)
                    Step 1: Verify your security question. Step 2: Choose a new password (must differ from your current password).
                @else
                    Choose a new password. You can then also sign in with your email and this password.
                @endif
            </p>

            @if (! $securityVerified)
                <form method="POST" action="{{ route('settings.password.verify') }}" class="mb-0">
                    @csrf
                    <div class="small text-secondary mb-1">Question: <strong class="text-white">{{ $user->security_question }}</strong></div>
                    <div class="d-flex gap-2">
                        <input type="text" name="security_answer" class="form-control auth-input" placeholder="Enter your security answer" required>
                        <button type="submit" class="btn btn-discord flex-shrink-0">Verify Answer</button>
                    </div>
                </form>
            @else
                <form method="POST" action="{{ route('settings.password.update') }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <input type="password" name="password" class="form-control auth-input" placeholder="New password" required>
                        </div>
                        <div class="col-md-6">
                            <input type="password" name="password_confirmation" class="form-control auth-input" placeholder="Confirm new password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-discord btn-sm">Update Password</button>
                </form>
            @endif
        </div>

        <div class="settings-card settings-card-body settings-card-danger">
            <h2 class="settings-card-title">Delete Account</h2>
            @if ($ownedServersCount > 0)
                <p class="small text-secondary mb-0">
                    You currently own {{ $ownedServersCount }} server(s). You must transfer ownership of all owned servers before deleting your account.
                </p>
            @else
                <p class="small text-secondary mb-3">
                    Deleting your account is permanent and cannot be undone.
                </p>
                <form method="POST" action="{{ route('settings.account.destroy') }}">
                    @csrf
                    @method('DELETE')
                    @if ($user->google_id !== null)
                        <label for="delete_confirm_username" class="form-label auth-label">
                            Type your username ({{ $user->username }}) to confirm
                        </label>
                        <input type="text" id="delete_confirm_username" name="confirm_username" class="form-control auth-input mb-3" autocomplete="off" required>
                    @else
                        <label for="delete_current_password" class="form-label auth-label">Enter your password to confirm</label>
                        <input type="password" id="delete_current_password" name="current_password" class="form-control auth-input mb-3" autocomplete="current-password" required>
                    @endif
                    <button type="submit" class="btn btn-danger btn-sm">Delete Account Permanently</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
