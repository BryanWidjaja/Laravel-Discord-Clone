import checkIcon from '@phosphor-icons/core/assets/bold/check-bold.svg?raw';
import replyIcon from '@phosphor-icons/core/assets/fill/arrow-bend-up-left-fill.svg?raw';
import copyIcon from '@phosphor-icons/core/assets/fill/copy-fill.svg?raw';
import dotsIcon from '@phosphor-icons/core/assets/fill/dots-three-fill.svg?raw';
import editIcon from '@phosphor-icons/core/assets/fill/pencil-simple-fill.svg?raw';
import pinIcon from '@phosphor-icons/core/assets/fill/push-pin-fill.svg?raw';
import unpinIcon from '@phosphor-icons/core/assets/fill/push-pin-slash-fill.svg?raw';
import reactIcon from '@phosphor-icons/core/assets/fill/smiley-fill.svg?raw';
import speakIcon from '@phosphor-icons/core/assets/fill/speaker-high-fill.svg?raw';
import deleteIcon from '@phosphor-icons/core/assets/fill/trash-fill.svg?raw';
import { Offcanvas } from 'bootstrap';

import { toggleEmojiPicker } from './emoji-picker';
import { getIntlLocale, t } from './i18n';
import { isPhoneView, showPhoneScreen } from './phone-view';
import { initPinsPopout } from './pins';
import { errorMessageFrom, showErrorToast, showSuccessToast } from './toast';
import { channelUnreadKey, clearUnread, roomUnreadKey } from './unread';

const TWO_HOURS_SECONDS = 7200;
const TYPING_THROTTLE_MS = 2500;
const TYPING_TTL_MS = 4000;
const STICKY_BOTTOM_THRESHOLD_PX = 80;
const MAX_LOADED_MESSAGES = 200;
const MAX_MENTION_SUGGESTIONS = 8;
const MENTION_KEY_STEPS = { ArrowDown: 1, ArrowUp: -1 };
const EVERYONE_TAGS = ['@everyone', '@here'];

const MS_PER_SECOND = 1000;
const MESSAGE_PAGE_SIZE = 50;
const MAX_PENDING_FILES = 10;
const REPLY_BAR_SNIPPET_LENGTH = 70;
const OPTIMISTIC_REPLY_SNIPPET_LENGTH = 80;
const NONCE_RANDOM_RANGE = 100000;
const AVATAR_SIZE_PX = 40;
const COPIED_RESET_MS = 1200;
const SCROLLBAR_HIDE_DELAY_MS = 1000;
const FEED_BOTTOM_PADDING_PX = 24;
const COMPOSER_PICKER_OFFSET_PX = 20;
const DIVIDER_SELECTOR = '.chat-date-divider, .chat-new-divider';
const MS_PER_DAY = 86400000;
const TYPING_NAMES_TOKEN = '__TYPING_NAMES__';
const LONG_PRESS_MS = 500;
const LONG_PRESS_MOVE_LIMIT_PX = 10;
const QUICK_REACTIONS = ['\u{1F44D}', '\u2764\uFE0F', '\u{1F602}'];
const ACTION_ICONS = {
    react: reactIcon,
    reply: replyIcon,
    copy: copyIcon,
    copied: checkIcon,
    speak: speakIcon,
    edit: editIcon,
    delete: deleteIcon,
    pin: pinIcon,
    unpin: unpinIcon,
    more: dotsIcon
};

let dateFormatters = null;

function getDateFormatters() {
    if (dateFormatters !== null) {
        return dateFormatters;
    }

    const locale = getIntlLocale();
    dateFormatters = {
        dayLabel: new Intl.DateTimeFormat(locale, {
            month: 'long',
            day: 'numeric',
            year: 'numeric'
        }),
        date: new Intl.DateTimeFormat(locale, {
            month: '2-digit',
            day: '2-digit',
            year: 'numeric'
        }),
        time: new Intl.DateTimeFormat(locale, {
            hour: 'numeric',
            minute: '2-digit'
        })
    };

    return dateFormatters;
}

function escapeRegExp(text) {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function startOfDay(date) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function createdAtOf(message) {
    if (message.created_at_iso) {
        return new Date(message.created_at_iso);
    }

    return new Date(message.created_at_ts * MS_PER_SECOND);
}

function dayKeyOf(message) {
    return startOfDay(createdAtOf(message)).getTime();
}

function timestampLabelFor(message) {
    if (! message.created_at_iso) {
        return message.timestamp_label || '';
    }

    const { date, time } = getDateFormatters();
    const createdAt = new Date(message.created_at_iso);
    const timeLabel = time.format(createdAt);
    const dayDifference = Math.round(
        (startOfDay(new Date()) - startOfDay(createdAt)) / MS_PER_DAY
    );

    if (dayDifference === 0) {
        return t('chat.today_at', { time: timeLabel });
    }

    if (dayDifference === 1) {
        return t('chat.yesterday_at', { time: timeLabel });
    }

    return `${date.format(createdAt)} ${timeLabel}`;
}

function microTimeFor(message) {
    if (! message.created_at_iso) {
        return message.micro_time || '';
    }

    return getDateFormatters().time.format(new Date(message.created_at_iso));
}

function buildTypingNamesFragment(names) {
    const fragment = document.createDocumentFragment();

    names.forEach((name, nameIndex) => {
        if (nameIndex > 0) {
            fragment.append(', ');
        }

        const nameElement = document.createElement('strong');
        nameElement.textContent = name;
        fragment.append(nameElement);
    });

    return fragment;
}

function createActionButton(label, icon) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'icon-btn chat-action-btn';
    button.setAttribute('aria-label', label);
    button.title = label;
    button.innerHTML = icon;

    return button;
}

function setActionLabel(button, label, icon) {
    button.setAttribute('aria-label', label);
    button.title = label;
    button.innerHTML = icon;
}

function createMentionPattern(roleNames) {
    const longestFirst = [...roleNames].sort((first, second) => second.length - first.length);
    const escapedNames = longestFirst.map((roleName) => escapeRegExp(roleName));
    const usernamePattern = '[A-Za-z0-9_.\\-]+';
    const rolePatterns = escapedNames.map((name) => `${name}(?![A-Za-z0-9_\\-])`);
    const alternatives = [...rolePatterns, usernamePattern];

    return new RegExp(`(@(?:${alternatives.join('|')}))`, 'gi');
}

function createSafeContentFragment(rawText, pattern) {
    const fragment = document.createDocumentFragment();
    pattern.lastIndex = 0;
    let lastIndex = 0;
    let match = pattern.exec(rawText);

    while (match !== null) {
        if (match.index > lastIndex) {
            fragment.appendChild(document.createTextNode(rawText.slice(lastIndex, match.index)));
        }

        const mentionSpan = document.createElement('span');
        mentionSpan.className = 'chat-mention-pill';
        mentionSpan.textContent = match[1];
        fragment.appendChild(mentionSpan);

        lastIndex = pattern.lastIndex;
        match = pattern.exec(rawText);
    }

    if (lastIndex < rawText.length) {
        fragment.appendChild(document.createTextNode(rawText.slice(lastIndex)));
    }

    return fragment;
}

function watchLongPress(container, scrollElement, onLongPress) {
    let pressTimerId = null;
    let pressStart = null;
    let hasFiredPress = false;

    const cancelPress = () => {
        window.clearTimeout(pressTimerId);
        pressTimerId = null;
        pressStart = null;
    };

    container.addEventListener('pointerdown', (pointerEvent) => {
        const rowElement = pointerEvent.target.closest('.chat-message-row');
        const isTouchPress = pointerEvent.pointerType === 'touch';
        const isEditing = pointerEvent.target.closest('input') !== null;

        cancelPress();
        hasFiredPress = false;

        if (! rowElement || ! isTouchPress || isEditing || ! isPhoneView()) {
            return;
        }

        pressStart = { x: pointerEvent.clientX, y: pointerEvent.clientY };
        pressTimerId = window.setTimeout(() => {
            pressTimerId = null;
            hasFiredPress = true;
            onLongPress(rowElement);
        }, LONG_PRESS_MS);
    });

    container.addEventListener('pointermove', (pointerEvent) => {
        if (pressStart === null) {
            return;
        }

        const movedPx = Math.hypot(
            pointerEvent.clientX - pressStart.x,
            pointerEvent.clientY - pressStart.y
        );

        if (movedPx > LONG_PRESS_MOVE_LIMIT_PX) {
            cancelPress();
        }
    });

    container.addEventListener('contextmenu', (contextEvent) => {
        if (isPhoneView() && contextEvent.target.closest('.chat-message-row')) {
            contextEvent.preventDefault();
        }
    });

    document.addEventListener('pointerdown', () => {
        hasFiredPress = false;
    }, true);

    document.addEventListener('mousedown', (mouseEvent) => {
        if (hasFiredPress) {
            mouseEvent.preventDefault();
            mouseEvent.stopPropagation();
        }
    }, true);

    document.addEventListener('click', (clickEvent) => {
        if (hasFiredPress) {
            hasFiredPress = false;
            clickEvent.preventDefault();
            clickEvent.stopPropagation();
        }
    }, true);

    document.addEventListener('pointerup', cancelPress);
    document.addEventListener('pointercancel', cancelPress);
    scrollElement.addEventListener('scroll', cancelPress);
}

function buildVideoAttachment(attachment) {
    const video = document.createElement('video');
    video.src = attachment.url;
    video.controls = true;
    video.className = 'rounded chat-attachment-video';

    return video;
}

function buildAudioAttachment(attachment) {
    const audio = document.createElement('audio');
    audio.src = attachment.url;
    audio.controls = true;

    return audio;
}

function buildFileAttachment(attachment) {
    const card = document.createElement('a');
    card.href = attachment.url;
    card.target = '_blank';
    card.rel = 'noopener noreferrer';
    card.download = attachment.original_name;
    card.className = 'd-inline-flex align-items-center gap-2 p-2 rounded '
        + 'text-decoration-none text-light chat-attachment-file';

    const nameSpan = document.createElement('span');
    nameSpan.className = 'small fw-semibold';
    nameSpan.textContent = attachment.original_name;

    const sizeSpan = document.createElement('span');
    sizeSpan.className = 'small text-secondary';
    sizeSpan.textContent = attachment.formatted_size;

    card.appendChild(nameSpan);
    card.appendChild(sizeSpan);

    return card;
}

function generateNonce() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }

    return `nonce-${Date.now()}-${Math.floor(Math.random() * NONCE_RANDOM_RANGE)}`;
}

export function initChat() {
    const shell = document.querySelector('[data-chat-shell]');

    if (! shell) {
        return;
    }

    const feedElement = shell.querySelector('[data-chat-feed]');
    const listElement = shell.querySelector('[data-chat-messages-list]');
    const skeletonElement = shell.querySelector('[data-chat-skeleton]');
    const loadOlderWrap = shell.querySelector('[data-load-older-wrap]');
    const loadOlderButton = shell.querySelector('[data-load-older-btn]');
    const jumpPresentButton = shell.querySelector('[data-jump-present-btn]');
    const unreadBadge = shell.querySelector('[data-unread-badge]');
    const typingIndicator = shell.querySelector('[data-typing-indicator]');
    const replyBar = shell.querySelector('[data-reply-bar]');
    const replyAuthorElement = shell.querySelector('[data-reply-author]');
    const replySnippetElement = shell.querySelector('[data-reply-snippet]');
    const replyCancelButton = shell.querySelector('[data-reply-cancel]');
    const attachmentBar = shell.querySelector('[data-attachment-preview-bar]');
    const mentionDropdown = shell.querySelector('[data-mention-dropdown]');
    const formElement = shell.querySelector('[data-chat-form]');
    const inputElement = shell.querySelector('[data-chat-input]');
    const fileInput = shell.querySelector('[data-chat-file-input]');
    const uploadButton = shell.querySelector('[data-chat-upload-btn]');
    const sendButton = shell.querySelector('.chat-send-btn');
    const emojiButton = shell.querySelector('[data-chat-emoji-btn]');

    const deleteModalElement = document.getElementById('deleteMessageModal');
    const deletePreviewElement = deleteModalElement
        ?.querySelector('[data-delete-message-preview]') || null;
    const confirmDeleteButton = deleteModalElement
        ?.querySelector('[data-confirm-delete-message]') || null;
    const lightboxModalElement = document.getElementById('imageLightboxModal');
    const lightboxImageElement = lightboxModalElement
        ?.querySelector('[data-lightbox-image]') || null;

    const authUserMeta = document.querySelector('meta[name="auth-user-id"]');
    const authUsernameMeta = document.querySelector('meta[name="auth-username"]');
    const authUserId = Number(authUserMeta?.getAttribute('content') || 0);
    const authUsername = authUsernameMeta?.getAttribute('content') || t('chat.you');
    const authDisplayNameMeta = document.querySelector('meta[name="auth-display-name"]');
    const authDisplayName = authDisplayNameMeta?.getAttribute('content') || authUsername;
    const authAvatarMeta = document.querySelector('meta[name="auth-avatar-url"]');
    const authAvatarUrl = authAvatarMeta?.getAttribute('content') || '';

    const scrollbarWidthPx = feedElement.offsetWidth - feedElement.clientWidth;
    feedElement.style.setProperty('--chat-scrollbar-width', `${scrollbarWidthPx}px`);

    const state = {
        targetType: shell.getAttribute('data-target-type') || 'channel',
        targetId: Number(shell.getAttribute('data-target-id') || 0),
        serverId: Number(shell.getAttribute('data-server-id') || 0),
        canDeleteOthers: shell.getAttribute('data-can-delete-others') === '1',
        canPin: shell.getAttribute('data-can-pin') === '1',
        canMentionEveryone: shell.getAttribute('data-can-mention-everyone') === '1',
        mentionRoles: JSON.parse(shell.getAttribute('data-mention-roles') || '[]'),
        messages: [],
        hasMoreBefore: false,
        hasMoreAfter: false,
        unreadCount: 0,
        renderedUnreadCount: 0,
        replyTo: null,
        pendingFiles: [],
        pendingDeleteId: null,
        activeEchoChannelName: null,
        isFollowingLatest: true,
        lastScrollTop: 0,
        lastSend: null,
        typingUsers: new Map(),
        lastWhisperAt: 0,
        mentionCandidates: []
    };
    const roleNames = state.mentionRoles.map((role) => role.name);
    const contentMentionPattern = createMentionPattern(roleNames);

    const messagesEndpoint = () => {
        if (state.targetType === 'channel') {
            return `/channels/${state.targetId}/messages`;
        }

        return `/chat-rooms/${state.targetId}/messages`;
    };

    const markOpenConversationRead = async () => {
        const readUrl = state.targetType === 'channel'
            ? `/channels/${state.targetId}/read`
            : `/chat-rooms/${state.targetId}/read`;

        try {
            await window.axios.post(readUrl);
        } catch (error) {
            console.warn('Read position was not saved.', error);
        }
    };

    const isNearBottom = () => {
        const scrolledBottom = feedElement.scrollTop + feedElement.clientHeight;
        const distance = feedElement.scrollHeight - scrolledBottom;

        return distance <= STICKY_BOTTOM_THRESHOLD_PX;
    };

    const refreshNewDivider = () => {
        if (state.unreadCount === state.renderedUnreadCount) {
            return;
        }

        syncDividers();
    };

    const scrollToBottom = () => {
        const overflowPx = feedElement.scrollHeight - feedElement.clientHeight;
        feedElement.scrollTop = overflowPx > FEED_BOTTOM_PADDING_PX ? overflowPx : 0;
        state.isFollowingLatest = true;
        state.unreadCount = 0;
        jumpPresentButton.classList.add('d-none');
        unreadBadge.classList.add('d-none');
        refreshNewDivider();
    };

    const updateJumpButton = () => {
        if (isNearBottom() && ! state.hasMoreAfter) {
            state.unreadCount = 0;
            jumpPresentButton.classList.add('d-none');
            unreadBadge.classList.add('d-none');
            refreshNewDivider();
            return;
        }

        jumpPresentButton.classList.remove('d-none');

        if (state.unreadCount > 0) {
            unreadBadge.textContent = String(state.unreadCount);
            unreadBadge.classList.remove('d-none');
        }

        refreshNewDivider();
    };

    const trackScrollDirection = () => {
        if (isNearBottom()) {
            state.isFollowingLatest = true;
        } else if (feedElement.scrollTop < state.lastScrollTop) {
            state.isFollowingLatest = false;
        }

        state.lastScrollTop = feedElement.scrollTop;
    };

    const contentObserver = new ResizeObserver(() => {
        if (state.isFollowingLatest && ! state.hasMoreAfter) {
            scrollToBottom();
        }
    });
    contentObserver.observe(listElement);

    const updateSendButton = () => {
        const isEmpty = inputElement.value.trim() === '' && state.pendingFiles.length === 0;
        sendButton.disabled = isEmpty;
    };

    const renderTypingIndicator = () => {
        const names = Array.from(state.typingUsers.values()).map((entry) => entry.username);

        if (names.length === 0) {
            typingIndicator.replaceChildren();
            return;
        }

        const template = names.length === 1
            ? t('chat.typing_single', { names: TYPING_NAMES_TOKEN })
            : t('chat.typing_multiple', { names: TYPING_NAMES_TOKEN });
        const parts = template.split(TYPING_NAMES_TOKEN);
        const fragment = document.createDocumentFragment();

        parts.forEach((part, partIndex) => {
            if (part) {
                fragment.append(part);
            }

            if (partIndex < parts.length - 1) {
                fragment.append(buildTypingNamesFragment(names));
            }
        });

        typingIndicator.replaceChildren(fragment);
    };

    const clearTypingForUser = (userId) => {
        const existing = state.typingUsers.get(userId);

        if (existing) {
            window.clearTimeout(existing.timerId);
            state.typingUsers.delete(userId);
            renderTypingIndicator();
        }
    };

    const highlightMessage = (messageId) => {
        const row = listElement.querySelector(`[data-message-id="${messageId}"]`);

        if (! row) {
            return false;
        }

        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        row.classList.remove('is-highlighted');
        void row.offsetWidth;
        row.classList.add('is-highlighted');

        return true;
    };

    const jumpToMessage = async (messageId) => {
        if (highlightMessage(messageId)) {
            return;
        }

        await loadMessages({ around: messageId, highlightId: messageId });
    };

    const pinsPopout = initPinsPopout({
        getPinsUrl: () => {
            if (state.targetType === 'channel') {
                return `/channels/${state.targetId}/pins`;
            }

            return `/chat-rooms/${state.targetId}/pins`;
        },
        formatTimestamp: timestampLabelFor,
        onSelect: jumpToMessage
    });

    const buildImageAttachment = (attachment) => {
        const image = document.createElement('img');
        image.src = attachment.url;
        image.alt = attachment.original_name;
        image.className = 'chat-attachment-image';
        image.addEventListener('click', () => {
            if (lightboxModalElement && lightboxImageElement) {
                lightboxImageElement.src = attachment.url;
                window.BootstrapUI.Modal.getOrCreateInstance(lightboxModalElement).show();
            }
        });

        return image;
    };

    const buildAttachmentNode = (attachment) => {
        if (attachment.attachment_kind === 'image') {
            return buildImageAttachment(attachment);
        }

        if (attachment.attachment_kind === 'video') {
            return buildVideoAttachment(attachment);
        }

        if (attachment.attachment_kind === 'audio') {
            return buildAudioAttachment(attachment);
        }

        return buildFileAttachment(attachment);
    };

    const renderAttachments = (attachments) => {
        if (! attachments || attachments.length === 0) {
            return null;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'd-flex flex-wrap gap-2 mt-2';

        attachments.forEach((attachment) => {
            wrapper.appendChild(buildAttachmentNode(attachment));
        });

        return wrapper;
    };

    const toggleReaction = async (message, emoji) => {
        if (typeof message.id !== 'number') {
            return;
        }

        const reactionsBefore = message.reactions;

        try {
            const response = await window.axios.post(`/messages/${message.id}/reactions`, {
                emoji
            });
            const hasNewerReactions = message.reactions !== reactionsBefore;

            if (! hasNewerReactions) {
                message.reactions = response.data.reactions;
                refreshMessage(message);
            }
        } catch (error) {
            showErrorToast(error);
        }
    };

    const buildReactionAddButton = (message) => {
        const addButton = createActionButton(t('chat.add_reaction'), ACTION_ICONS.react);
        addButton.className = 'chat-reaction-pill chat-reaction-add';
        addButton.setAttribute('data-react-trigger', '');

        addButton.addEventListener('click', () => {
            const addReaction = (emoji) => {
                toggleReaction(message, emoji);
            };

            toggleEmojiPicker(addButton, addReaction, { placement: 'right' });
        });

        return addButton;
    };

    const renderReactionsRow = (message) => {
        const row = document.createElement('div');
        row.className = 'chat-reactions-row';
        row.setAttribute('data-reactions-for', String(message.id));

        if (! message.reactions || message.reactions.length === 0) {
            return row;
        }

        message.reactions.forEach((reaction) => {
            const pill = document.createElement('button');
            pill.type = 'button';
            pill.className = 'chat-reaction-pill';

            if (reaction.has_reacted) {
                pill.classList.add('is-reacted');
            }
            pill.title = reaction.reactors.join(', ');

            const emoji = document.createElement('span');
            emoji.className = 'chat-reaction-emoji';
            emoji.textContent = reaction.emoji;
            const count = document.createElement('span');
            count.textContent = String(reaction.count);
            pill.append(emoji, count);

            pill.addEventListener('click', () => {
                toggleReaction(message, reaction.emoji);
            });

            row.appendChild(pill);
        });

        row.appendChild(buildReactionAddButton(message));

        return row;
    };

    const startInlineEdit = (message, contentContainer) => {
        contentContainer.innerHTML = '';

        const editInput = document.createElement('input');
        editInput.type = 'text';
        editInput.className = 'form-control form-control-sm auth-input mt-1';
        editInput.value = message.content;

        const hint = document.createElement('div');
        hint.className = 'small text-secondary mt-1';
        hint.textContent = t('chat.edit_hint');

        contentContainer.appendChild(editInput);
        contentContainer.appendChild(hint);
        editInput.focus();

        editInput.addEventListener('keydown', async (keyEvent) => {
            if (keyEvent.key === 'Escape') {
                refreshMessage(message);
                return;
            }

            if (keyEvent.key === 'Enter') {
                keyEvent.preventDefault();
                const updatedText = editInput.value.trim();

                if (updatedText === '') {
                    return;
                }

                try {
                    const response = await window.axios.patch(`/messages/${message.id}`, {
                        content: updatedText
                    });
                    message.content = response.data.content;
                    message.edited_at = response.data.edited_at;
                    message.mentioned_user_ids = response.data.mentioned_user_ids;
                    refreshMessage(message);
                } catch (error) {
                    refreshMessage(message);
                    showErrorToast(error);
                }
            }
        });
    };

    const isMentioningMe = (message) => {
        if (message.mentioned_user_ids) {
            return message.mentioned_user_ids.includes(authUserId);
        }

        if (! message.content) {
            return false;
        }

        const mentionPattern = new RegExp(
            `@${escapeRegExp(authUsername)}(?![A-Za-z0-9_.\\-])`,
            'i'
        );

        return mentionPattern.test(message.content);
    };

    const buildGutter = (message, isGrouped) => {
        const gutter = document.createElement('div');
        gutter.className = 'chat-gutter';

        if (isGrouped) {
            const microTime = document.createElement('span');
            microTime.className = 'chat-micro-time';
            microTime.textContent = microTimeFor(message);
            gutter.appendChild(microTime);
            return gutter;
        }

        const avatarButton = document.createElement('button');
        avatarButton.type = 'button';
        avatarButton.className = 'btn btn-link p-0 border-0';

        if (message.author.id !== null) {
            avatarButton.setAttribute('data-user-profile-trigger', String(message.author.id));
        }

        if (state.serverId > 0) {
            avatarButton.setAttribute('data-server-context-id', String(state.serverId));
        }

        const avatarImage = document.createElement('img');
        avatarImage.src = message.author.avatar_url;
        avatarImage.alt = message.author.display_name;
        avatarImage.width = AVATAR_SIZE_PX;
        avatarImage.height = AVATAR_SIZE_PX;
        avatarImage.className = 'rounded-circle object-fit-cover';
        avatarButton.appendChild(avatarImage);
        gutter.appendChild(avatarButton);

        return gutter;
    };

    const buildReplySpine = (message) => {
        const spine = document.createElement('button');
        spine.type = 'button';
        spine.className = 'message-reply-spine';

        const authorName = document.createElement('span');
        authorName.className = 'message-reply-author';
        authorName.textContent = `@${message.reply_to.author_name}`;

        const snippet = document.createElement('span');
        snippet.className = 'message-reply-snippet';
        snippet.textContent = message.reply_to.content;

        spine.append(authorName, snippet);
        spine.addEventListener('click', () => {
            jumpToMessage(message.reply_to.id);
        });

        return spine;
    };

    const buildHeader = (message) => {
        const header = document.createElement('div');
        header.className = 'chat-message-header';

        const authorButton = document.createElement('button');
        authorButton.type = 'button';
        authorButton.className = 'btn btn-link p-0 chat-author-name';
        authorButton.textContent = message.author.display_name;

        if (message.author.id !== null) {
            authorButton.setAttribute('data-user-profile-trigger', String(message.author.id));
        }

        if (state.serverId > 0) {
            authorButton.setAttribute('data-server-context-id', String(state.serverId));
        }

        const timeSpan = document.createElement('span');
        timeSpan.className = 'chat-message-time';
        timeSpan.textContent = timestampLabelFor(message);

        header.append(authorButton, timeSpan);

        return header;
    };

    const buildReactAction = (message) => {
        const reactButton = createActionButton(t('chat.react'), ACTION_ICONS.react);
        reactButton.setAttribute('data-react-trigger', '');

        reactButton.addEventListener('click', () => {
            toggleEmojiPicker(reactButton, (emoji) => {
                toggleReaction(message, emoji);
            });
        });

        return reactButton;
    };

    const startReply = (message) => {
        state.replyTo = message;
        replyAuthorElement.textContent = message.author.display_name;
        replySnippetElement.textContent = (message.content || '')
            .slice(0, REPLY_BAR_SNIPPET_LENGTH);
        replyBar.classList.remove('d-none');
        replyBar.classList.add('d-flex');
        inputElement.focus();
    };

    const buildReplyAction = (message) => {
        const replyButton = createActionButton(t('chat.reply'), ACTION_ICONS.reply);

        replyButton.addEventListener('click', () => {
            startReply(message);
        });

        return replyButton;
    };

    const copyMessageText = (message) => navigator.clipboard.writeText(message.content || '');

    const buildCopyAction = (message) => {
        const copyButton = createActionButton(t('chat.copy'), ACTION_ICONS.copy);

        copyButton.addEventListener('click', async () => {
            try {
                await copyMessageText(message);
                setActionLabel(copyButton, t('chat.copied'), ACTION_ICONS.copied);
                window.setTimeout(() => {
                    setActionLabel(copyButton, t('chat.copy'), ACTION_ICONS.copy);
                }, COPIED_RESET_MS);
            } catch (error) {
                showErrorToast(error);
            }
        });

        return copyButton;
    };

    const speakMessage = (message) => {
        if ('speechSynthesis' in window && message.content) {
            window.speechSynthesis.cancel();
            const spokenText = t('chat.tts_utterance', {
                author: message.author.display_name,
                content: message.content
            });
            const utterance = new SpeechSynthesisUtterance(spokenText);
            utterance.lang = getIntlLocale();
            window.speechSynthesis.speak(utterance);
        }
    };

    const buildSpeakAction = (message) => {
        const speakButton = createActionButton(t('chat.tts'), ACTION_ICONS.speak);

        speakButton.addEventListener('click', () => {
            speakMessage(message);
        });

        return speakButton;
    };

    const buildEditAction = (message, contentContainer) => {
        const editButton = createActionButton(t('chat.edit'), ACTION_ICONS.edit);

        editButton.addEventListener('click', () => {
            startInlineEdit(message, contentContainer);
        });

        return editButton;
    };

    const requestDelete = (message) => {
        state.pendingDeleteId = message.id;

        if (deletePreviewElement) {
            deletePreviewElement.textContent = message.content || t('chat.attachment_message');
        }

        if (deleteModalElement) {
            window.BootstrapUI.Modal.getOrCreateInstance(deleteModalElement).show();
        }
    };

    const buildDeleteAction = (message) => {
        const deleteButton = createActionButton(t('chat.delete'), ACTION_ICONS.delete);
        deleteButton.classList.add('text-danger');

        deleteButton.addEventListener('click', () => {
            requestDelete(message);
        });

        return deleteButton;
    };

    const togglePin = async (message) => {
        if (typeof message.id !== 'number') {
            return;
        }

        try {
            const response = await window.axios.post(`/messages/${message.id}/pin`);
            message.is_pinned = response.data.is_pinned;
            refreshMessage(message);
        } catch (error) {
            showErrorToast(error);
        }
    };

    const buildPinAction = (message) => {
        const label = message.is_pinned ? t('chat.unpin_message') : t('chat.pin_message');
        const icon = message.is_pinned ? ACTION_ICONS.unpin : ACTION_ICONS.pin;
        const button = createActionButton(label, icon);

        button.addEventListener('click', () => {
            togglePin(message);
        });

        return button;
    };

    const canPinMessages = () => state.targetType === 'chat_room' || state.canPin;

    const canEditMessage = (message) => message.author.id === authUserId;

    const canDeleteMessage = (message) => {
        return message.author.id === authUserId || state.canDeleteOthers;
    };

    const buildMoreAction = (message) => {
        const moreButton = createActionButton(t('chat.more'), ACTION_ICONS.more);
        moreButton.classList.add('chat-action-more');

        moreButton.addEventListener('click', () => {
            openMessageSheet(message);
        });

        return moreButton;
    };

    const buildActionBar = (message, contentContainer) => {
        const actionBar = document.createElement('div');
        actionBar.className = 'chat-action-bar';
        actionBar.appendChild(buildReactAction(message));
        actionBar.appendChild(buildReplyAction(message));
        actionBar.appendChild(buildCopyAction(message));
        actionBar.appendChild(buildSpeakAction(message));

        if (canPinMessages()) {
            actionBar.appendChild(buildPinAction(message));
        }

        if (canEditMessage(message)) {
            actionBar.appendChild(buildEditAction(message, contentContainer));
        }

        if (canDeleteMessage(message)) {
            actionBar.appendChild(buildDeleteAction(message));
        }

        actionBar.appendChild(buildMoreAction(message));

        return actionBar;
    };

    const buildContent = (message) => {
        const contentContainer = document.createElement('div');
        contentContainer.className = 'chat-message-content';
        contentContainer.appendChild(
            createSafeContentFragment(message.content || '', contentMentionPattern)
        );

        if (message.edited_at) {
            const editedTag = document.createElement('span');
            editedTag.className = 'chat-edited-tag';
            editedTag.textContent = t('chat.edited_tag');
            contentContainer.appendChild(editedTag);
        }

        return contentContainer;
    };

    const buildSendErrorButton = (message) => {
        const dismissButton = document.createElement('button');
        dismissButton.type = 'button';
        dismissButton.className = 'btn btn-link p-0 text-decoration-none chat-send-error';
        dismissButton.textContent = t('chat.failed_to_send', { error: message.sendError });
        dismissButton.addEventListener('click', () => {
            removeMessage(message);
        });

        return dismissButton;
    };

    const buildBody = (message, isGrouped, contentContainer) => {
        const body = document.createElement('div');
        body.className = 'chat-message-body';

        if (message.reply_to) {
            body.appendChild(buildReplySpine(message));
        }

        if (! isGrouped) {
            body.appendChild(buildHeader(message));
        }

        body.appendChild(contentContainer);

        if (message.sendError) {
            body.appendChild(buildSendErrorButton(message));
        }

        const attachmentsNode = renderAttachments(message.attachments);

        if (attachmentsNode) {
            body.appendChild(attachmentsNode);
        }

        const reactionsNode = renderReactionsRow(message);

        if (reactionsNode.childElementCount > 0) {
            body.appendChild(reactionsNode);
        }

        return body;
    };

    const buildMessageElement = (message, previousMessage) => {
        const isGrouped = previousMessage !== null
            && message.author.id !== null
            && previousMessage.author.id === message.author.id
            && message.reply_to === null
            && dayKeyOf(message) === dayKeyOf(previousMessage)
            && Math.abs(message.created_at_ts - previousMessage.created_at_ts) < TWO_HOURS_SECONDS;

        const row = document.createElement('article');
        row.className = 'chat-message-row';
        row.tabIndex = 0;
        row.classList.toggle('is-grouped', isGrouped);
        row.classList.toggle('is-head', ! isGrouped);
        row.classList.toggle('is-sending', Boolean(message.isOptimistic));
        row.classList.toggle('is-failed', Boolean(message.sendError));
        row.classList.toggle('is-mentioned', isMentioningMe(message));
        row.classList.toggle('has-reply', Boolean(message.reply_to));

        if (message.id) {
            row.setAttribute('data-message-id', String(message.id));
        }

        if (message.nonce) {
            row.setAttribute('data-nonce', message.nonce);
        }

        const contentContainer = buildContent(message);

        if (! message.isOptimistic) {
            row.appendChild(buildActionBar(message, contentContainer));
        }

        row.appendChild(buildGutter(message, isGrouped));
        row.appendChild(buildBody(message, isGrouped, contentContainer));

        return row;
    };

    const buildDateDivider = (message) => {
        const divider = document.createElement('div');
        divider.className = 'chat-date-divider';

        const label = document.createElement('span');
        label.textContent = getDateFormatters().dayLabel.format(createdAtOf(message));
        divider.appendChild(label);

        return divider;
    };

    const buildNewDivider = () => {
        const divider = document.createElement('div');
        divider.className = 'chat-new-divider';

        const label = document.createElement('span');
        label.textContent = t('chat.new_divider');
        divider.appendChild(label);

        return divider;
    };

    const syncDividers = () => {
        const staleDividers = listElement.querySelectorAll(DIVIDER_SELECTOR);

        staleDividers.forEach((divider) => {
            divider.remove();
        });

        state.renderedUnreadCount = state.unreadCount;
        const rows = listElement.querySelectorAll('.chat-message-row');

        if (rows.length !== state.messages.length) {
            return;
        }

        const hasNewDivider = state.unreadCount > 0
            && ! state.hasMoreAfter
            && state.unreadCount <= state.messages.length;
        const firstUnreadIndex = state.messages.length - state.unreadCount;
        let previousDayKey = null;

        state.messages.forEach((message, messageIndex) => {
            const dayKey = dayKeyOf(message);

            if (dayKey !== previousDayKey) {
                rows[messageIndex].before(buildDateDivider(message));
                previousDayKey = dayKey;
            }

            if (hasNewDivider && messageIndex === firstUnreadIndex) {
                rows[messageIndex].before(buildNewDivider());
            }
        });
    };

    const renderAllMessages = () => {
        listElement.innerHTML = '';

        if (state.messages.length === 0) {
            const emptyState = document.createElement('div');
            emptyState.className = 'chat-empty-state';
            emptyState.textContent = t('chat.no_messages');
            listElement.appendChild(emptyState);
            return;
        }

        let previous = null;

        state.messages.forEach((message) => {
            const row = buildMessageElement(message, previous);
            listElement.appendChild(row);
            previous = message;
        });

        syncDividers();

        if (state.hasMoreBefore) {
            loadOlderWrap.classList.remove('d-none');
        } else {
            loadOlderWrap.classList.add('d-none');
        }
    };

    const rowFor = (message) => {
        if (message.id) {
            return listElement.querySelector(`[data-message-id="${message.id}"]`);
        }

        return listElement.querySelector(`[data-nonce="${message.nonce}"]`);
    };

    const refreshMessage = (message) => {
        const existingRow = rowFor(message);

        if (! existingRow) {
            return;
        }

        const messageIndex = state.messages.indexOf(message);
        const previous = messageIndex > 0 ? state.messages[messageIndex - 1] : null;
        existingRow.replaceWith(buildMessageElement(message, previous));
    };

    const belongsAfter = (existingMessage, message) => {
        if (message.id === null) {
            return false;
        }

        if (existingMessage.id === null) {
            return ! existingMessage.sendError;
        }

        return existingMessage.id > message.id;
    };

    const insertMessage = (message) => {
        let insertIndex = state.messages.length;

        while (insertIndex > 0 && belongsAfter(state.messages[insertIndex - 1], message)) {
            insertIndex -= 1;
        }

        state.messages.splice(insertIndex, 0, message);

        if (state.messages.length === 1) {
            renderAllMessages();
            return;
        }

        const previous = insertIndex > 0 ? state.messages[insertIndex - 1] : null;
        const nextMessage = state.messages[insertIndex + 1];
        const row = buildMessageElement(message, previous);

        if (nextMessage) {
            rowFor(nextMessage).before(row);
            refreshMessage(nextMessage);
        } else {
            listElement.appendChild(row);
        }

        syncDividers();
    };

    const removeMessage = (message) => {
        const messageIndex = state.messages.indexOf(message);

        if (messageIndex === -1) {
            return;
        }

        rowFor(message)?.remove();
        state.messages.splice(messageIndex, 1);

        if (state.messages.length === 0) {
            renderAllMessages();
            return;
        }

        if (messageIndex < state.messages.length) {
            refreshMessage(state.messages[messageIndex]);
        }

        syncDividers();
    };

    const removeMessageById = (messageId) => {
        const target = state.messages.find((item) => item.id === messageId);

        if (target) {
            removeMessage(target);
        }
    };

    const settleSentMessage = (nonce, savedMessage) => {
        const optimisticIndex = state.messages.findIndex((item) => item.nonce === nonce);

        if (optimisticIndex === -1) {
            return false;
        }

        const isKnownMessage = state.messages.some((item) => item.id === savedMessage.id);

        removeMessage(state.messages[optimisticIndex]);

        if (! isKnownMessage) {
            insertMessage(savedMessage);
        }

        return true;
    };

    const trimOldestMessages = () => {
        if (state.messages.length <= MAX_LOADED_MESSAGES) {
            return;
        }

        while (state.messages.length > MAX_LOADED_MESSAGES) {
            rowFor(state.messages[0])?.remove();
            state.messages.shift();
        }

        state.hasMoreBefore = true;
        refreshMessage(state.messages[0]);
        syncDividers();
        loadOlderWrap.classList.remove('d-none');
    };

    const replaceMessages = (loadedMessages, highlightId) => {
        const unsentMessages = state.messages.filter((item) => item.id === null);

        state.messages = [...loadedMessages, ...unsentMessages];
        renderAllMessages();

        if (highlightId === null) {
            scrollToBottom();
            return;
        }

        state.isFollowingLatest = false;
        highlightMessage(highlightId);
        updateJumpButton();
    };

    const loadMessages = async ({ before = null, around = null, highlightId = null } = {}) => {
        const wasInitialLoad = before === null;

        if (wasInitialLoad) {
            skeletonElement.classList.remove('d-none');
            listElement.innerHTML = '';
        }

        const params = { limit: MESSAGE_PAGE_SIZE };

        if (before !== null) {
            params.before = before;
        }

        if (around !== null) {
            params.around = around;
        }

        const previousScrollHeight = feedElement.scrollHeight;

        try {
            const response = await window.axios.get(messagesEndpoint(), { params });
            const payload = response.data;

            state.hasMoreBefore = Boolean(payload.has_more_before);
            state.hasMoreAfter = Boolean(payload.has_more_after);

            if (before !== null) {
                state.messages = [...payload.messages, ...state.messages];
                renderAllMessages();
                feedElement.scrollTop = feedElement.scrollHeight - previousScrollHeight;
            } else {
                replaceMessages(payload.messages || [], highlightId);
            }
        } catch (error) {
            const errorAlert = document.createElement('div');
            errorAlert.className = 'alert alert-danger small';
            errorAlert.textContent = t('chat.unable_to_load');
            listElement.replaceChildren(errorAlert);
        } finally {
            skeletonElement.classList.add('d-none');
        }
    };

    const serverMentionGroups = () => {
        const mentionableRoles = state.mentionRoles.filter(
            (role) => state.canMentionEveryone || role.is_mentionable
        );
        const roleTags = mentionableRoles.map((role) => `@${role.name}`);

        if (state.canMentionEveryone) {
            return [...EVERYONE_TAGS, ...roleTags];
        }

        return roleTags;
    };

    const loadMentionCandidates = async () => {
        if (state.targetType !== 'channel' || state.serverId <= 0) {
            state.mentionCandidates = EVERYONE_TAGS;
            return;
        }

        try {
            const response = await window.axios.get(`/servers/${state.serverId}/members`);
            const memberTags = (response.data.members || []).map((member) => `@${member.username}`);
            state.mentionCandidates = [...memberTags, ...serverMentionGroups()];
        } catch (error) {
            state.mentionCandidates = serverMentionGroups();
        }
    };

    const loadCompleteMessage = async (messageId) => {
        const response = await window.axios.get(messagesEndpoint(), {
            params: { around: messageId, limit: 1 }
        });

        return response.data.messages.find((item) => item.id === messageId);
    };

    const receiveMessage = ({ message: incoming, nonce: incomingNonce }) => {
        clearTypingForUser(incoming.author.id);

        const wasFollowing = state.isFollowingLatest;
        const hasNonce = Boolean(incomingNonce);
        const isOwnPending = hasNonce && settleSentMessage(incomingNonce, incoming);

        if (! isOwnPending && state.hasMoreAfter) {
            state.unreadCount += 1;
            updateJumpButton();
            return;
        }

        const isKnownMessage = state.messages.some((item) => item.id === incoming.id);

        if (! isOwnPending && ! isKnownMessage) {
            insertMessage(incoming);
            markOpenConversationRead();
        }

        if (wasFollowing && ! state.hasMoreAfter) {
            trimOldestMessages();
            scrollToBottom();
        } else if (incoming.author.id !== authUserId) {
            state.unreadCount += 1;
            updateJumpButton();
        }
    };

    const completePayload = async (payload, messageId, channelName) => {
        if (! payload.is_partial) {
            return payload;
        }

        const completeMessage = await loadCompleteMessage(messageId);

        if (! completeMessage || state.activeEchoChannelName !== channelName) {
            return null;
        }

        return { ...payload, ...completeMessage };
    };

    const receiveUpdate = async (eventPayload, channelName) => {
        const messageId = eventPayload.message_id;
        const completeUpdate = await completePayload(eventPayload, messageId, channelName);
        const target = state.messages.find((item) => item.id === messageId);

        if (target && completeUpdate) {
            target.content = completeUpdate.content;
            target.edited_at = eventPayload.edited_at;
            target.is_pinned = eventPayload.is_pinned;
            target.mentioned_user_ids = eventPayload.mentioned_user_ids;
            refreshMessage(target);
        }

        pinsPopout.refresh();
    };

    const receiveTyping = (whisperPayload) => {
        if (! whisperPayload || whisperPayload.user_id === authUserId) {
            return;
        }

        const existing = state.typingUsers.get(whisperPayload.user_id);

        if (existing) {
            window.clearTimeout(existing.timerId);
        }

        const timerId = window.setTimeout(() => {
            clearTypingForUser(whisperPayload.user_id);
        }, TYPING_TTL_MS);

        state.typingUsers.set(whisperPayload.user_id, {
            username: whisperPayload.username || t('chat.someone'),
            timerId
        });
        renderTypingIndicator();
    };

    const bindEchoChannel = () => {
        if (! window.Echo) {
            return;
        }

        if (state.activeEchoChannelName) {
            window.Echo.leave(state.activeEchoChannelName);
        }

        state.typingUsers.forEach((entry) => {
            window.clearTimeout(entry.timerId);
        });
        state.typingUsers.clear();
        renderTypingIndicator();

        const channelName = state.targetType === 'channel'
            ? `channel.${state.targetId}`
            : `chat-room.${state.targetId}`;

        state.activeEchoChannelName = channelName;

        window.Echo.private(channelName)
            .listen('.message.sent', async ({ message, nonce }) => {
                const incoming = await completePayload(message, message.id, channelName);

                if (incoming) {
                    receiveMessage({ message: incoming, nonce });
                }
            })
            .listen('.message.updated', (eventPayload) => receiveUpdate(eventPayload, channelName))
            .listen('.message.deleted', (eventPayload) => {
                removeMessageById(eventPayload.message_id);
                pinsPopout.refresh();
            })
            .listen('.reaction.toggled', (eventPayload) => {
                const target = state.messages.find((item) => item.id === eventPayload.message_id);

                if (target) {
                    target.reactions = eventPayload.reactions.map((reaction) => {
                        return {
                            ...reaction,
                            has_reacted: reaction.reactor_ids.includes(authUserId)
                        };
                    });
                    refreshMessage(target);
                }
            })
            .listenForWhisper('typing', receiveTyping);
    };

    const renderPendingAttachments = () => {
        attachmentBar.innerHTML = '';
        updateSendButton();

        if (state.pendingFiles.length === 0) {
            attachmentBar.classList.add('d-none');
            attachmentBar.classList.remove('d-flex');
            return;
        }

        attachmentBar.classList.remove('d-none');
        attachmentBar.classList.add('d-flex');

        state.pendingFiles.forEach((file, fileIndex) => {
            const chip = document.createElement('div');
            chip.className = 'd-inline-flex align-items-center gap-2 px-2 py-1 rounded small '
                + 'surface-tertiary';

            const label = document.createElement('span');
            label.className = 'text-light text-truncate chat-pending-file-name';
            label.textContent = file.name;

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'btn btn-link btn-sm text-danger p-0 text-decoration-none';
            removeButton.textContent = 'x';
            removeButton.addEventListener('click', () => {
                state.pendingFiles.splice(fileIndex, 1);
                renderPendingAttachments();
            });

            chip.appendChild(label);
            chip.appendChild(removeButton);
            attachmentBar.appendChild(chip);
        });
    };

    const sheetElement = document.getElementById('messageActionsSheet');
    const sheetBody = sheetElement?.querySelector('[data-message-actions-body]') || null;
    let pendingSheetAction = null;

    const chooseSheetAction = (action) => {
        pendingSheetAction = action;
        Offcanvas.getOrCreateInstance(sheetElement).hide();
    };

    const createSheetItem = (label, icon, action, { isDanger = false } = {}) => {
        const item = document.createElement('button');
        const labelElement = document.createElement('span');
        item.type = 'button';
        item.className = 'phone-sheet-item';
        item.classList.toggle('is-danger', isDanger);
        item.innerHTML = icon;
        labelElement.textContent = label;
        item.appendChild(labelElement);

        item.addEventListener('click', () => {
            chooseSheetAction(action);
        });

        return item;
    };

    const createSheetReaction = (label, face, action) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'phone-sheet-reaction';
        button.setAttribute('aria-label', label);
        button.innerHTML = face;

        button.addEventListener('click', () => {
            chooseSheetAction(action);
        });

        return button;
    };

    const openReactionPicker = (message) => {
        const rowElement = rowFor(message);

        if (! rowElement) {
            return;
        }

        toggleEmojiPicker(rowElement, (emoji) => {
            toggleReaction(message, emoji);
        });
    };

    const buildSheetReactions = (message) => {
        const reactionsRow = document.createElement('div');
        reactionsRow.className = 'phone-sheet-reactions';

        QUICK_REACTIONS.forEach((emoji) => {
            reactionsRow.appendChild(createSheetReaction(emoji, emoji, () => {
                toggleReaction(message, emoji);
            }));
        });

        reactionsRow.appendChild(createSheetReaction(
            t('chat.add_reaction'),
            ACTION_ICONS.react,
            () => openReactionPicker(message)
        ));

        return reactionsRow;
    };

    const copyFromSheet = async (message) => {
        try {
            await copyMessageText(message);
            showSuccessToast(t('chat.copied'));
        } catch (error) {
            showErrorToast(error);
        }
    };

    const editFromSheet = (message) => {
        const contentContainer = rowFor(message)?.querySelector('.chat-message-content');

        if (contentContainer) {
            startInlineEdit(message, contentContainer);
        }
    };

    const buildSheetItems = (message) => {
        const items = [];
        const addItem = (label, icon, action, options) => {
            items.push(createSheetItem(label, icon, action, options));
        };

        addItem(t('chat.reply'), ACTION_ICONS.reply, () => startReply(message));

        if (canEditMessage(message)) {
            addItem(t('chat.edit'), ACTION_ICONS.edit, () => editFromSheet(message));
        }

        addItem(t('chat.copy_text'), ACTION_ICONS.copy, () => copyFromSheet(message));
        addItem(t('chat.tts'), ACTION_ICONS.speak, () => speakMessage(message));

        if (canPinMessages()) {
            const pinLabel = message.is_pinned ? t('chat.unpin_message') : t('chat.pin_message');
            const pinIcon = message.is_pinned ? ACTION_ICONS.unpin : ACTION_ICONS.pin;
            addItem(pinLabel, pinIcon, () => togglePin(message));
        }

        if (canDeleteMessage(message)) {
            addItem(t('chat.delete'), ACTION_ICONS.delete, () => requestDelete(message), {
                isDanger: true
            });
        }

        return items;
    };

    const openMessageSheet = (message) => {
        if (! sheetElement || typeof message.id !== 'number') {
            return;
        }

        sheetBody.replaceChildren(buildSheetReactions(message), ...buildSheetItems(message));
        Offcanvas.getOrCreateInstance(sheetElement).show();
    };

    const messageForRow = (rowElement) => {
        const messageId = rowElement.getAttribute('data-message-id');

        return state.messages.find((item) => String(item.id) === messageId);
    };

    sheetElement?.addEventListener('hidden.bs.offcanvas', () => {
        const action = pendingSheetAction;
        pendingSheetAction = null;
        action?.();
    });

    watchLongPress(listElement, feedElement, (rowElement) => {
        const message = messageForRow(rowElement);

        if (message) {
            openMessageSheet(message);
        }
    });

    uploadButton.addEventListener('click', () => {
        fileInput.click();
    });

    const insertEmoji = (emoji) => {
        const { selectionStart, selectionEnd } = inputElement;
        inputElement.setRangeText(emoji, selectionStart, selectionEnd, 'end');
        inputElement.dispatchEvent(new Event('input'));
        inputElement.focus();
    };

    emojiButton.innerHTML = ACTION_ICONS.react;
    emojiButton.addEventListener('click', () => {
        toggleEmojiPicker(emojiButton, insertEmoji, {
            placement: 'top-end',
            offsetPx: COMPOSER_PICKER_OFFSET_PX
        });
    });

    fileInput.addEventListener('change', () => {
        const selectedFiles = Array.from(fileInput.files);
        const allFiles = [...state.pendingFiles, ...selectedFiles];
        state.pendingFiles = allFiles.slice(0, MAX_PENDING_FILES);
        fileInput.value = '';
        renderPendingAttachments();
    });

    replyCancelButton.addEventListener('click', () => {
        state.replyTo = null;
        replyBar.classList.add('d-none');
        replyBar.classList.remove('d-flex');
    });

    loadOlderButton.addEventListener('click', () => {
        if (state.messages.length === 0) {
            return;
        }

        loadMessages({ before: state.messages[0].id });
    });

    jumpPresentButton.addEventListener('click', () => {
        if (state.hasMoreAfter) {
            loadMessages();
        } else {
            scrollToBottom();
        }
    });

    let scrollbarHideTimer = null;

    feedElement.addEventListener('scroll', () => {
        trackScrollDirection();
        updateJumpButton();
        feedElement.classList.add('is-scrolling');
        window.clearTimeout(scrollbarHideTimer);
        scrollbarHideTimer = window.setTimeout(() => {
            feedElement.classList.remove('is-scrolling');
        }, SCROLLBAR_HIDE_DELAY_MS);
    });

    if (confirmDeleteButton) {
        confirmDeleteButton.addEventListener('click', async () => {
            if (! state.pendingDeleteId) {
                return;
            }

            const targetId = state.pendingDeleteId;
            state.pendingDeleteId = null;

            window.BootstrapUI.Modal.getOrCreateInstance(deleteModalElement).hide();

            try {
                await window.axios.delete(`/messages/${targetId}`);
                removeMessageById(targetId);
            } catch (error) {
                showErrorToast(error);
            }
        });
    }

    const whisperTyping = () => {
        const now = Date.now();
        const canWhisper = Boolean(window.Echo && state.activeEchoChannelName);
        const isWhisperDue = now - state.lastWhisperAt >= TYPING_THROTTLE_MS;

        if (! canWhisper || ! isWhisperDue) {
            return;
        }

        state.lastWhisperAt = now;
        window.Echo.private(state.activeEchoChannelName).whisper('typing', {
            user_id: authUserId,
            username: authDisplayName
        });
    };

    const buildMentionOption = (candidate, isActive, inputText) => {
        const optionButton = document.createElement('button');
        optionButton.type = 'button';
        optionButton.className = 'dropdown-item small rounded py-1 px-2';
        optionButton.classList.toggle('active', isActive);
        optionButton.textContent = candidate;
        optionButton.addEventListener('click', () => {
            inputElement.value = inputText.replace(/@[A-Za-z0-9_.\-]*$/, `${candidate} `);
            mentionDropdown.classList.add('d-none');
            inputElement.focus();
        });

        return optionButton;
    };

    const updateMentionDropdown = () => {
        const inputText = inputElement.value;
        const mentionMatch = inputText.match(/(?:^|\s)@([A-Za-z0-9_.\-]*)$/);

        if (! mentionMatch) {
            mentionDropdown.classList.add('d-none');
            return;
        }

        const prefix = `@${mentionMatch[1].toLowerCase()}`;
        const matchingCandidates = state.mentionCandidates.filter((candidate) => {
            return candidate.toLowerCase().startsWith(prefix);
        });
        const suggestions = matchingCandidates.slice(0, MAX_MENTION_SUGGESTIONS);

        if (suggestions.length === 0) {
            mentionDropdown.classList.add('d-none');
            return;
        }

        mentionDropdown.innerHTML = '';
        mentionDropdown.classList.remove('d-none');

        suggestions.forEach((candidate, candidateIndex) => {
            const isActive = candidateIndex === 0;
            mentionDropdown.appendChild(buildMentionOption(candidate, isActive, inputText));
        });
    };

    inputElement.addEventListener('input', () => {
        updateSendButton();
        whisperTyping();
        updateMentionDropdown();
    });

    inputElement.addEventListener('keydown', (keyEvent) => {
        if (mentionDropdown.classList.contains('d-none')) {
            return;
        }

        const options = Array.from(mentionDropdown.children);
        const activeIndex = options.findIndex((option) => option.classList.contains('active'));

        const isPickKey = keyEvent.key === 'Enter' || keyEvent.key === 'Tab';

        if (isPickKey && ! keyEvent.shiftKey) {
            keyEvent.preventDefault();
            options[activeIndex].click();
            return;
        }

        const step = MENTION_KEY_STEPS[keyEvent.key];

        if (step === undefined) {
            return;
        }

        keyEvent.preventDefault();
        const nextIndex = (activeIndex + step + options.length) % options.length;
        options[activeIndex].classList.remove('active');
        options[nextIndex].classList.add('active');
        options[nextIndex].scrollIntoView({ block: 'nearest' });
    });

    const buildOptimisticMessage = (nonce, textValue) => {
        return {
            id: null,
            nonce,
            isOptimistic: true,
            content: textValue,
            created_at_ts: Math.floor(Date.now() / MS_PER_SECOND),
            timestamp_label: t('chat.sending'),
            micro_time: '',
            edited_at: null,
            reply_to: state.replyTo
                ? {
                    id: state.replyTo.id,
                    author_name: state.replyTo.author.display_name,
                    content: (state.replyTo.content || '').slice(
                        0,
                        OPTIMISTIC_REPLY_SNIPPET_LENGTH
                    )
                }
                : null,
            attachments: [],
            reactions: [],
            author: {
                id: authUserId,
                username: authUsername,
                display_name: authDisplayName,
                avatar_url: authAvatarUrl
            }
        };
    };

    const sendInOrder = async (previousSend, endpoint, formData) => {
        await previousSend;

        return window.axios.post(endpoint, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
    };

    formElement.addEventListener('submit', async (submitEvent) => {
        submitEvent.preventDefault();
        const textValue = inputElement.value.trim();

        if (textValue === '' && state.pendingFiles.length === 0) {
            return;
        }

        const nonce = generateNonce();
        const formData = new FormData();
        formData.append('content', textValue);
        formData.append('nonce', nonce);

        if (state.replyTo) {
            formData.append('reply_to_message_id', String(state.replyTo.id));
        }

        state.pendingFiles.forEach((file) => {
            formData.append('attachments[]', file);
        });

        const optimisticMessage = buildOptimisticMessage(nonce, textValue);

        insertMessage(optimisticMessage);
        scrollToBottom();

        inputElement.value = '';
        state.replyTo = null;
        replyBar.classList.add('d-none');
        replyBar.classList.remove('d-flex');
        state.pendingFiles = [];
        renderPendingAttachments();
        mentionDropdown.classList.add('d-none');

        try {
            const request = sendInOrder(state.lastSend, messagesEndpoint(), formData);
            state.lastSend = Promise.allSettled([request]);
            const response = await request;
            const savedMessage = response.data.message;

            if (savedMessage) {
                settleSentMessage(nonce, savedMessage);
            }

            trimOldestMessages();
            scrollToBottom();
        } catch (error) {
            const failedMessage = state.messages.find((item) => item.nonce === nonce);

            if (failedMessage) {
                failedMessage.sendError = errorMessageFrom(error);
                failedMessage.timestamp_label = t('chat.not_sent');
                refreshMessage(failedMessage);
            }
        }
    });

    const markActiveChannel = (channelId, channelName) => {
        document.querySelectorAll('[data-ajax-channel-link]').forEach((linkElement) => {
            const isActive = Number(linkElement.getAttribute('data-channel-id')) === channelId;
            linkElement.classList.toggle('is-active', isActive);
        });

        const titleElement = document.querySelector('[data-active-channel-title]');

        if (titleElement && channelName) {
            titleElement.textContent = channelName;
        }

        if (channelName) {
            const [appName, , ...serverNameParts] = document.title.split(' | ');
            document.title = [appName, `#${channelName}`, ...serverNameParts].join(' | ');
        }
    };

    const markConversationOpened = () => {
        shell.setAttribute('data-target-type', state.targetType);
        shell.setAttribute('data-target-id', String(state.targetId));

        if (state.targetType === 'channel') {
            clearUnread(channelUnreadKey(state.serverId, state.targetId));
        } else {
            clearUnread(roomUnreadKey(state.targetId));
        }
    };

    const showTarget = async (targetType, targetId, channelName, aroundMessageId) => {
        state.targetType = targetType;
        state.targetId = Number(targetId);
        state.messages = [];
        state.unreadCount = 0;
        pinsPopout.close();
        markConversationOpened();

        if (channelName) {
            inputElement.placeholder = t('chat.message_channel_placeholder', {
                channel: channelName
            });
        }

        if (targetType === 'channel') {
            markActiveChannel(state.targetId, channelName);
        }

        bindEchoChannel();
        await loadMessages({ around: aroundMessageId, highlightId: aroundMessageId });
    };

    window.DiscordChatSwitch = async (
        targetType,
        targetId,
        channelName,
        url,
        aroundMessageId = null
    ) => {
        if (url) {
            window.history.pushState(
                { targetType, targetId, channelName, phoneScreen: 'main', isPhonePush: true },
                '',
                url
            );
        }

        if (isPhoneView()) {
            showPhoneScreen('main', { shouldPush: false });
        }

        await showTarget(targetType, targetId, channelName, aroundMessageId);
    };

    window.addEventListener('popstate', (popEvent) => {
        const historyState = popEvent.state;

        if (! historyState || ! historyState.targetType) {
            return;
        }

        const isCurrentTarget = historyState.targetType === state.targetType
            && Number(historyState.targetId) === state.targetId;

        if (isCurrentTarget) {
            return;
        }

        showTarget(historyState.targetType, historyState.targetId, historyState.channelName, null);
    });

    const activeChannelTitle = document.querySelector('[data-active-channel-title]');
    const initialChannelName = activeChannelTitle?.textContent.trim() || '';

    window.history.replaceState(
        {
            targetType: state.targetType,
            targetId: state.targetId,
            channelName: initialChannelName
        },
        '',
        window.location.href
    );

    const urlParams = new URLSearchParams(window.location.search);
    const aroundParam = Number(urlParams.get('around') || 0);
    const initialAround = aroundParam > 0 ? aroundParam : null;

    markConversationOpened();
    loadMentionCandidates();
    bindEchoChannel();
    loadMessages({
        around: initialAround,
        highlightId: initialAround
    });
}
