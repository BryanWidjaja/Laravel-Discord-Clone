<div class="modal fade" id="userDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content user-modal-content">
            <div data-user-modal-skeleton class="p-4">
                <x-skeleton variant="chat" :count="3" />
            </div>

            <div data-user-modal-body class="d-none">
                <div class="user-modal-banner" data-user-banner>
                    <button
                        type="button"
                        class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
                        data-bs-dismiss="modal"
                        aria-label="{{ __('workspace.modals.close') }}"
                    ></button>
                </div>

                <div class="user-modal-avatar-wrap">
                    <img src="{{ \App\Models\User::defaultAvatarUrl() }}" alt="{{ __('workspace.modals.user_detail.avatar_alt') }}" class="user-modal-avatar" data-user-avatar>
                </div>

                <div class="p-3 pt-2">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div>
                            <h2 class="h5 fw-bold mb-0 d-inline-flex align-items-center gap-2">
                                <span data-user-display-name></span>
                            </h2>
                            <div class="small text-secondary" data-user-handle></div>
                        </div>
                        <span class="badge bg-secondary" data-user-presence></span>
                    </div>

                    <div class="mb-3 d-none" data-user-role-wrap>
                        <span class="badge text-bg-primary text-wrap" data-user-role></span>
                    </div>

                    <div class="p-3 rounded mb-3 surface-tertiary">
                        <div class="small fw-semibold text-secondary mb-1">{{ __('workspace.modals.user_detail.about_me') }}</div>
                        <p class="small mb-2 text-light" data-user-bio></p>
                        <div class="small fw-semibold text-secondary mb-1">{{ __('workspace.modals.user_detail.member_since') }}</div>
                        <div class="small text-light" data-user-since></div>
                    </div>

                    <ul class="nav nav-tabs border-secondary mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active small" data-bs-toggle="tab" data-bs-target="#mutualServersPane" type="button" role="tab">
                                {{ __('workspace.modals.user_detail.mutual_servers') }} (<span data-mutual-servers-count>0</span>)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link small" data-bs-toggle="tab" data-bs-target="#mutualFriendsPane" type="button" role="tab">
                                {{ __('workspace.modals.user_detail.mutual_friends') }} (<span data-mutual-friends-count>0</span>)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="mutualServersPane" role="tabpanel">
                            <div class="d-flex flex-column gap-2" data-mutual-servers-list></div>
                        </div>
                        <div class="tab-pane fade" id="mutualFriendsPane" role="tabpanel">
                            <div class="d-flex flex-column gap-2" data-mutual-friends-list></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
