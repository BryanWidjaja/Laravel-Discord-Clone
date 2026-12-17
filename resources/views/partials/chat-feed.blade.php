<div
    class="chat-shell"
    data-chat-shell
    data-target-type="{{ $targetType }}"
    data-target-id="{{ $targetId }}"
    data-server-id="{{ $serverId ?? '' }}"
    data-can-delete-others="{{ ! empty($canDeleteOthers) ? '1' : '0' }}"
    data-can-pin="{{ ! empty($canPin) ? '1' : '0' }}"
    data-can-mention-everyone="{{ ! empty($canMentionEveryone) ? '1' : '0' }}"
    data-mention-roles="{{ json_encode($mentionRoles ?? []) }}"
    data-placeholder="{{ $placeholder ?? __('chat.default_data_placeholder') }}"
>
    <div class="chat-feed" data-chat-feed>
        <div class="text-center mb-2 d-none" data-load-older-wrap>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-load-older-btn>
                {{ __('chat.load_older') }}
            </button>
        </div>

        <div data-chat-skeleton>
            <x-skeleton variant="chat" :count="5" />
        </div>

        <div data-chat-messages-list></div>
    </div>

    <div class="chat-composer-wrap">
        <button type="button" class="chat-jump-present-bar d-none" data-jump-present-btn>
            <span>{{ __('chat.viewing_older') }}</span>
            <span class="chat-jump-present-action">
                {{ __('chat.jump_to_present') }}
                <span class="chat-unread-badge d-none" data-unread-badge>0</span>
            </span>
        </button>

        <div class="chat-reply-bar d-none" data-reply-bar>
            <span class="text-truncate">
                {{ __('chat.replying_to') }} <strong data-reply-author></strong>
                <span class="d-none" data-reply-snippet></span>
            </span>
            <button type="button" class="icon-btn" data-reply-cancel aria-label="{{ __('chat.cancel_reply') }}" title="{{ __('chat.cancel_reply') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
            </button>
        </div>

        <div class="chat-attachment-bar d-none flex-wrap gap-2" data-attachment-preview-bar></div>

        <div class="chat-mention-dropdown d-none" data-mention-dropdown></div>

        <form data-chat-form class="chat-composer-box">
            <input type="file" multiple class="d-none" data-chat-file-input>
            <button type="button" class="icon-btn chat-upload-btn" data-chat-upload-btn title="{{ __('chat.upload_files') }}" aria-label="{{ __('chat.upload_files') }}">
                <span class="chat-upload-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                </span>
            </button>
            <input
                type="text"
                class="chat-composer-input"
                placeholder="{{ $placeholder ?? __('chat.default_input_placeholder') }}"
                autocomplete="off"
                data-chat-input
            >
            <button type="button" class="icon-btn chat-emoji-btn" data-chat-emoji-btn title="{{ __('chat.emoji') }}" aria-label="{{ __('chat.emoji') }}"></button>
            <button type="submit" class="icon-btn chat-send-btn d-md-none" aria-label="{{ __('chat.send_message') }}" title="{{ __('chat.send_message') }}" disabled>
                <svg viewBox="0 0 512 512" fill="currentColor" aria-hidden="true">
                    <path d="M476 3.2L12.5 270.6c-18.1 10.4-15.8 35.6 2.2 43.2L121 358.4l287.3-253.2c5.5-4.9 13.3 2.6 8.6 8.3L176 407v80.5c0 23.6 28.5 32.9 42.5 15.8L282 426l124.6 52.2c14.2 6 30.4-2.9 33-18.2l72-432C515 7.8 493.3-6.8 476 3.2z" />
                </svg>
            </button>
        </form>

        <div class="chat-typing-strip" data-typing-indicator></div>
    </div>
</div>

@push('modals')
<div class="offcanvas offcanvas-bottom phone-sheet" tabindex="-1" id="messageActionsSheet" aria-label="{{ __('chat.message_actions') }}">
    <div class="phone-sheet-handle" data-bs-dismiss="offcanvas"></div>
    <div data-message-actions-body></div>
</div>

<div class="modal fade" id="deleteMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold mb-0">{{ __('chat.delete_modal.title') }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-2">{{ __('chat.delete_modal.confirm') }}</p>
                <div class="p-3 rounded small text-light surface-tertiary" data-delete-message-preview></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('chat.delete_modal.cancel') }}</button>
                <button type="button" class="btn btn-danger btn-sm" data-confirm-delete-message>{{ __('chat.delete_modal.delete') }}</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="imageLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-transparent border-0 text-center">
            <img src="" alt="{{ __('chat.preview_alt') }}" class="mx-auto rounded shadow-lg chat-lightbox-image" data-bs-dismiss="modal" data-lightbox-image>
        </div>
    </div>
</div>
@endpush
