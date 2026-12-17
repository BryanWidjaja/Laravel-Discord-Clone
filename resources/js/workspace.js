import { getIntlLocale, t } from './i18n';
import { isPhoneView, syncPhoneDetails } from './phone-view';
import { initServerSearchExpand } from './server-search';
import { isShownOffline } from './presence';
import { showErrorToast, showLinkToast, showSuccessToast } from './toast';
import { channelUnreadKey, markUnread, renderUnreadMarkers, roomUnreadKey } from './unread';

const FRIENDS_PAGE_URL = '/home';
const PRESENCE_REFRESH_DELAY_MS = 500;
const STALE_PRESENCE_RECHECK_MS = 185000;
const MEMBER_LIST_HIDDEN_CLASS = 'is-member-list-hidden';
const MEMBER_LIST_STORAGE_KEY = 'discord-member-list-hidden';
const MEMBER_OVERLAY_CLASS = 'is-member-overlay-open';
const DESKTOP_MEDIA_QUERY = '(min-width: 992px)';
const MEMBER_PANEL_SELECTOR = '.workspace-right-panel';
const FRIENDS_PAGE_SECTIONS = [
    '#onlineFriendsList',
    '#allFriendsList',
    '#pendingFriendsList',
    MEMBER_PANEL_SELECTOR
];
const SERVER_PAGE_SECTIONS = [
    '.context-sidebar-header',
    '[data-channel-list]',
    MEMBER_PANEL_SELECTOR
];
const CHAT_ROOM_PAGE_SECTIONS = [
    '.workspace-topbar > :first-child',
    '.context-sidebar-body',
    MEMBER_PANEL_SELECTOR
];

let isLeavingPage = false;
let searchResultTimeFormat = null;

function getSearchResultTimeFormat() {
    if (searchResultTimeFormat === null) {
        searchResultTimeFormat = new Intl.DateTimeFormat(getIntlLocale(), {
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
    }

    return searchResultTimeFormat;
}

function initFriendSearchFilters() {
    const searchInputs = document.querySelectorAll('[data-friend-search]');

    searchInputs.forEach((inputElement) => {
        const listSelector = inputElement.getAttribute('data-friend-search');

        if (! listSelector) {
            return;
        }

        inputElement.addEventListener('input', () => {
            const query = inputElement.value.trim().toLowerCase();
            const container = document.querySelector(listSelector);

            if (! container) {
                return;
            }

            const rows = container.querySelectorAll('[data-friend-item]');
            const emptyLine = container.parentElement.querySelector('[data-friend-search-empty]');
            let visibleCount = 0;

            rows.forEach((row) => {
                const searchable = (row.getAttribute('data-friend-item') || '').toLowerCase();
                const isMatch = query === '' || searchable.includes(query);

                row.classList.toggle('d-none', ! isMatch);

                if (isMatch) {
                    visibleCount += 1;
                }
            });

            if (emptyLine) {
                const hasNoMatch = query !== '' && rows.length > 0 && visibleCount === 0;

                emptyLine.classList.toggle('d-none', ! hasNoMatch);
            }
        });
    });
}

function initCreateChatRoomModal() {
    const formElement = document.querySelector('[data-create-room-form]');

    if (! formElement) {
        return;
    }

    const checkboxes = formElement.querySelectorAll('input[name="friend_ids[]"]');
    const groupFieldsWrap = formElement.querySelector('[data-group-only-fields]');

    const syncGroupVisibility = () => {
        let checkedCount = 0;

        checkboxes.forEach((checkbox) => {
            if (checkbox.checked) {
                checkedCount += 1;
            }
        });

        if (groupFieldsWrap) {
            if (checkedCount > 1) {
                groupFieldsWrap.classList.remove('d-none');
            } else {
                groupFieldsWrap.classList.add('d-none');
            }
        }
    };

    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', syncGroupVisibility);
    });

    syncGroupVisibility();
}

function initCreateServerSteps() {
    const formElement = document.querySelector('[data-create-server-form]');

    if (! formElement) {
        return;
    }

    const stepOne = formElement.querySelector('[data-create-server-step="1"]');
    const stepTwo = formElement.querySelector('[data-create-server-step="2"]');
    const nextButton = formElement.querySelector('[data-create-server-next]');
    const backButton = formElement.querySelector('[data-create-server-back]');
    const submitButton = formElement.querySelector('[data-create-server-submit]');

    if (! stepOne || ! stepTwo || ! nextButton || ! backButton || ! submitButton) {
        return;
    }

    nextButton.addEventListener('click', () => {
        const nameInput = formElement.querySelector('#create_server_name');
        const descInput = formElement.querySelector('#create_server_description');

        if (nameInput && ! nameInput.reportValidity()) {
            return;
        }

        if (descInput && ! descInput.reportValidity()) {
            return;
        }

        stepOne.classList.add('d-none');
        stepTwo.classList.remove('d-none');
        nextButton.classList.add('d-none');
        backButton.classList.remove('d-none');
        submitButton.classList.remove('d-none');
    });

    backButton.addEventListener('click', () => {
        stepTwo.classList.add('d-none');
        stepOne.classList.remove('d-none');
        backButton.classList.add('d-none');
        submitButton.classList.add('d-none');
        nextButton.classList.remove('d-none');
    });
}

function initChannelSlugInputs() {
    const slugInputs = document.querySelectorAll('[data-channel-slug-input]');

    slugInputs.forEach((inputElement) => {
        inputElement.addEventListener('input', () => {
            const transformed = inputElement.value
                .toLowerCase()
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9\-_]/g, '');

            if (inputElement.value !== transformed) {
                inputElement.value = transformed;
            }
        });
    });
}

function initLiveDiffForms() {
    const forms = document.querySelectorAll('[data-live-diff-form]');

    forms.forEach((formElement) => {
        const saveWrap = formElement.querySelector('[data-live-diff-save-wrap]');

        if (! saveWrap) {
            return;
        }

        const trackedInputs = Array.from(
            formElement.querySelectorAll('[data-initial-value], [data-initial-checked]')
        );

        const evaluateDiff = () => {
            let hasChanged = false;

            trackedInputs.forEach((field) => {
                if (field.hasAttribute('data-initial-checked')) {
                    const initialChecked = field.getAttribute('data-initial-checked') === '1';

                    if (field.checked !== initialChecked) {
                        hasChanged = true;
                    }
                } else {
                    const initialValue = field.getAttribute('data-initial-value') || '';

                    if (field.value !== initialValue) {
                        hasChanged = true;
                    }
                }
            });

            if (hasChanged) {
                saveWrap.classList.remove('d-none');
            } else {
                saveWrap.classList.add('d-none');
            }
        };

        trackedInputs.forEach((field) => {
            field.addEventListener('input', evaluateDiff);
            field.addEventListener('change', evaluateDiff);
        });

        evaluateDiff();
    });
}

function initEmailRevealToggle() {
    const revealButton = document.querySelector('[data-email-reveal-btn]');
    const displayElement = document.querySelector('[data-email-display]');

    if (! revealButton || ! displayElement) {
        return;
    }

    let isRevealed = false;

    revealButton.addEventListener('click', () => {
        isRevealed = ! isRevealed;

        if (isRevealed) {
            displayElement.textContent = displayElement.getAttribute('data-real-email') || '';
            revealButton.textContent = t('workspace.hide');
        } else {
            displayElement.textContent = displayElement.getAttribute('data-masked-email') || '';
            revealButton.textContent = t('workspace.reveal');
        }
    });
}

function initInviteModalControls() {
    const copyButton = document.querySelector('[data-copy-invite-btn]');
    const linkInput = document.querySelector('[data-invite-link-input]');
    const generateButton = document.querySelector('[data-generate-invite-btn]');
    const expirationSelect = document.querySelector('[data-invite-expiration]');

    if (copyButton && linkInput) {
        copyButton.addEventListener('click', async () => {
            if (linkInput.value) {
                try {
                    await navigator.clipboard.writeText(linkInput.value);
                    copyButton.textContent = t('workspace.copied');
                    window.setTimeout(() => {
                        copyButton.textContent = t('workspace.copy');
                    }, 1800);
                } catch (error) {
                    linkInput.select();
                }
            }
        });
    }

    if (generateButton && linkInput) {
        generateButton.addEventListener('click', async () => {
            const endpointUrl = generateButton.getAttribute('data-invite-url');

            if (! endpointUrl) {
                return;
            }

            let expiration = 'never';

            if (expirationSelect) {
                expiration = expirationSelect.value;
            }

            try {
                const response = await window.axios.post(endpointUrl, { expiration });

                if (response.data && response.data.url) {
                    linkInput.value = response.data.url;
                }
            } catch (error) {
                showErrorToast(error);
            }
        });
    }
}

function isDesktopWidth() {
    return window.matchMedia(DESKTOP_MEDIA_QUERY).matches;
}

function initMemberListToggle() {
    const toggleButton = document.querySelector('[data-member-toggle]');

    if (! toggleButton) {
        return;
    }

    const applyVisibility = (isHidden) => {
        document.body.classList.toggle(MEMBER_LIST_HIDDEN_CLASS, isHidden);
        toggleButton.setAttribute('aria-pressed', String(! isHidden));
    };

    applyVisibility(window.localStorage.getItem(MEMBER_LIST_STORAGE_KEY) === 'true');

    if (! isDesktopWidth()) {
        toggleButton.setAttribute('aria-pressed', 'false');
    }

    toggleButton.addEventListener('click', () => {
        if (isPhoneView()) {
            return;
        }

        if (! isDesktopWidth()) {
            const isOverlayOpen = document.body.classList.toggle(MEMBER_OVERLAY_CLASS);

            toggleButton.setAttribute('aria-pressed', String(isOverlayOpen));

            return;
        }

        const isHidden = ! document.body.classList.contains(MEMBER_LIST_HIDDEN_CLASS);

        window.localStorage.setItem(MEMBER_LIST_STORAGE_KEY, String(isHidden));
        applyVisibility(isHidden);
    });
}

function initServerSearch() {
    const searchInput = document.querySelector('[data-server-search-input]');
    const resultsBox = document.querySelector('[data-server-search-results]');

    if (! searchInput || ! resultsBox) {
        return;
    }

    let debounceTimer = null;

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim();

        if (debounceTimer !== null) {
            window.clearTimeout(debounceTimer);
        }

        if (query.length < 2) {
            resultsBox.classList.add('d-none');
            resultsBox.innerHTML = '';
            return;
        }

        debounceTimer = window.setTimeout(async () => {
            const searchUrl = searchInput.getAttribute('data-search-url');

            if (! searchUrl) {
                return;
            }

            try {
                const response = await window.axios.get(searchUrl, { params: { q: query } });
                const items = response.data.results || [];
                resultsBox.classList.remove('d-none');

                if (items.length === 0) {
                    const emptyResult = document.createElement('div');
                    emptyResult.className = 'small text-secondary p-2';
                    emptyResult.textContent = t('workspace.no_matching_messages');
                    resultsBox.replaceChildren(emptyResult);
                    return;
                }

                resultsBox.innerHTML = '';

                items.forEach((item) => {
                    const linkElement = document.createElement('a');
                    linkElement.href = item.jump_url;
                    linkElement.className = 'd-block p-2 rounded text-decoration-none '
                        + 'text-light mb-1 surface-secondary';

                    const metaLine = document.createElement('div');
                    metaLine.className = 'small fw-semibold text-primary';
                    const createdLabel = item.created_at_iso
                        ? getSearchResultTimeFormat().format(new Date(item.created_at_iso))
                        : '';
                    const metaParts = [
                        `#${item.channel_name}`,
                        item.author.display_name,
                        createdLabel
                    ];
                    metaLine.textContent = metaParts.join(' · ');

                    const contentLine = document.createElement('div');
                    contentLine.className = 'small text-light text-truncate';
                    contentLine.textContent = item.content || '';

                    linkElement.appendChild(metaLine);
                    linkElement.appendChild(contentLine);

                    linkElement.addEventListener('click', (clickEvent) => {
                        if (typeof window.DiscordChatSwitch === 'function') {
                            clickEvent.preventDefault();
                            resultsBox.classList.add('d-none');
                            window.DiscordChatSwitch(
                                'channel',
                                item.channel_id,
                                item.channel_name,
                                item.jump_url,
                                item.id
                            );
                        }
                    });

                    resultsBox.appendChild(linkElement);
                });
            } catch (error) {
                resultsBox.classList.add('d-none');
                showErrorToast(error);
            }
        }, 280);
    });

    document.addEventListener('click', (clickEvent) => {
        if (! resultsBox.contains(clickEvent.target) && clickEvent.target !== searchInput) {
            resultsBox.classList.add('d-none');
        }
    });
}

function initAjaxChannelSwitching() {
    document.addEventListener('click', (clickEvent) => {
        const linkElement = clickEvent.target.closest('[data-ajax-channel-link]');

        if (! linkElement || typeof window.DiscordChatSwitch !== 'function') {
            return;
        }

        clickEvent.preventDefault();
        const channelId = Number(linkElement.getAttribute('data-channel-id'));
        const channelName = linkElement.getAttribute('data-channel-name') || '';
        const targetUrl = linkElement.getAttribute('href') || window.location.href;

        window.DiscordChatSwitch('channel', channelId, channelName, targetUrl, null);
    });
}

async function refreshSections(pageUrl, selectors) {
    if (isLeavingPage) {
        return null;
    }

    const response = await window.axios.get(pageUrl, { headers: { Accept: 'text/html' } });
    const freshDocument = new DOMParser().parseFromString(response.data, 'text/html');

    selectors.forEach((selector) => {
        const currentSection = document.querySelector(selector);
        const freshSection = freshDocument.querySelector(selector);

        if (currentSection && freshSection) {
            currentSection.replaceWith(freshSection);
        }
    });

    document.title = freshDocument.title;
    renderUnreadMarkers();
    syncPhoneDetails();

    return freshDocument;
}

function activeChatShell() {
    return document.querySelector('[data-chat-shell]');
}

function isViewingServer(serverId) {
    const chatShell = activeChatShell();

    return Boolean(chatShell) && chatShell.getAttribute('data-server-id') === String(serverId);
}

function permissionSignature(pageDocument) {
    const { canDeleteOthers, canPin, canMentionEveryone } =
        pageDocument.querySelector('[data-chat-shell]').dataset;
    const menuItems = [...pageDocument.querySelectorAll('.server-menu-item')];
    const menuLabels = menuItems.map((menuItem) => menuItem.textContent.trim());

    return [canDeleteOthers, canPin, canMentionEveryone, ...menuLabels].join('|');
}

async function refreshServerPage(serverId) {
    const previousSignature = permissionSignature(document);

    try {
        const freshDocument = await refreshSections(window.location.href, SERVER_PAGE_SECTIONS);

        if (freshDocument && permissionSignature(freshDocument) !== previousSignature) {
            window.location.reload();
        }
    } catch (error) {
        const statusCode = error.response?.status;

        if (statusCode === 403) {
            window.location.assign(FRIENDS_PAGE_URL);
            return;
        }

        if (statusCode === 404) {
            window.location.assign(`/servers/${serverId}`);
            return;
        }

        throw error;
    }
}

function initServerChangeListener() {
    const authUserId = document.querySelector('meta[name="auth-user-id"]')?.getAttribute('content');

    window.addEventListener('discord:server-changed', (customEvent) => {
        const detail = customEvent.detail;
        const isRemoved = detail.is_deleted || String(detail.removed_user_id) === authUserId;

        if (! isRemoved) {
            if (isViewingServer(detail.server_id)) {
                refreshServerPage(detail.server_id);
            }

            return;
        }

        window.Echo.leave(`server.${detail.server_id}`);
        document.querySelector(`[data-server-rail-id="${detail.server_id}"]`)?.remove();

        if (isViewingServer(detail.server_id)) {
            window.location.assign(FRIENDS_PAGE_URL);
        }
    });
}

function refreshConversationList() {
    if (! document.querySelector('[data-create-room-form]')) {
        return;
    }

    const isChatRoomPage = activeChatShell()?.getAttribute('data-target-type') === 'chat_room';

    if (isChatRoomPage) {
        refreshSections(window.location.href, CHAT_ROOM_PAGE_SECTIONS);
    } else {
        refreshSections(window.location.href, ['.context-sidebar-body']);
    }
}

function isOpenConversation(message) {
    const chatShell = activeChatShell();

    if (! chatShell) {
        return false;
    }

    const targetType = chatShell.getAttribute('data-target-type');
    const targetId = Number(chatShell.getAttribute('data-target-id'));

    if (targetType === 'channel') {
        return message.channel_id === targetId;
    }

    return message.chat_room_id === targetId;
}

function initUnreadTracking() {
    const authUserMeta = document.querySelector('meta[name="auth-user-id"]');
    const authUserId = Number(authUserMeta?.getAttribute('content'));

    renderUnreadMarkers();

    window.addEventListener('discord:message', (customEvent) => {
        const { message, serverId } = customEvent.detail;

        if (message.author.id === authUserId || isOpenConversation(message)) {
            return;
        }

        const unreadKey = message.channel_id
            ? channelUnreadKey(serverId, message.channel_id)
            : roomUnreadKey(message.chat_room_id);
        markUnread(unreadKey);

        const isUnlistedRoom = message.chat_room_id
            && ! document.querySelector(`[data-unread-key="${unreadKey}"]`);

        if (isUnlistedRoom) {
            refreshConversationList();
        }
    });

    window.addEventListener('discord:chat-rooms-changed', refreshConversationList);
}

function initMentionToastListener() {
    window.addEventListener('discord:mention', (customEvent) => {
        const detail = customEvent.detail;

        if (! detail) {
            return;
        }

        showLinkToast(
            t('workspace.mentioned_by', { name: detail.sender_name || t('workspace.someone') }),
            detail.snippet || '',
            detail.jump_url || '#'
        );
    });
}

async function refreshFriendsPage() {
    const tabList = document.querySelector('#friendsTabList');

    if (! tabList) {
        return;
    }

    const freshDocument = await refreshSections(FRIENDS_PAGE_URL, FRIENDS_PAGE_SECTIONS);

    if (! freshDocument) {
        return;
    }

    tabList.querySelectorAll('[data-bs-target]').forEach((tabButton) => {
        const tabTarget = tabButton.getAttribute('data-bs-target');
        const freshButtonSelector = `#friendsTabList [data-bs-target="${tabTarget}"]`;
        const freshButton = freshDocument.querySelector(freshButtonSelector);

        if (freshButton) {
            tabButton.replaceChildren(...freshButton.cloneNode(true).childNodes);
        }
    });

    document.querySelectorAll('[data-friend-search]').forEach((searchInput) => {
        searchInput.dispatchEvent(new Event('input'));
    });
}

function initFriendUpdateListener() {
    window.addEventListener('discord:friend-updated', (customEvent) => {
        const detail = customEvent.detail;

        if (! detail) {
            return;
        }

        if (detail.action === 'received') {
            showLinkToast(
                t('workspace.new_friend_request'),
                `${detail.from_display_name} (${detail.from_handle})`,
                FRIENDS_PAGE_URL
            );
        }

        if (detail.action === 'accepted') {
            showLinkToast(
                t('workspace.friend_request_accepted'),
                t('workspace.now_your_friend', {
                    name: detail.by_display_name,
                    handle: detail.by_handle
                }),
                FRIENDS_PAGE_URL
            );
        }

        refreshFriendsPage();
    });
}

function initPresenceGroupListener() {
    const departedUserIds = new Set();
    let refreshTimer = null;

    const refreshGroups = async () => {
        const userIds = [...departedUserIds];
        departedUserIds.clear();

        if (document.querySelector('#friendsTabList')) {
            await refreshFriendsPage();
        } else {
            await refreshSections(window.location.href, [MEMBER_PANEL_SELECTOR]);
        }

        const hasStalePresence = userIds.some((userId) => ! isShownOffline(userId));

        if (hasStalePresence) {
            window.setTimeout(refreshGroups, STALE_PRESENCE_RECHECK_MS);
        }
    };

    window.addEventListener('discord:presence-group-changed', ({ detail }) => {
        const isServerPage = Number(activeChatShell()?.getAttribute('data-server-id')) > 0;

        if (! isServerPage && ! document.querySelector('#friendsTabList')) {
            return;
        }

        if (detail.isOffline) {
            departedUserIds.add(detail.userId);
        } else {
            departedUserIds.delete(detail.userId);
        }

        window.clearTimeout(refreshTimer);
        refreshTimer = window.setTimeout(refreshGroups, PRESENCE_REFRESH_DELAY_MS);
    });
}

function initLeaveTracking() {
    window.addEventListener('beforeunload', () => {
        isLeavingPage = true;
    });

    window.addEventListener('pageshow', () => {
        isLeavingPage = false;
    });
}

function initFlashToast() {
    const flashElement = document.querySelector('[data-flash-toast]');

    if (flashElement) {
        showSuccessToast(flashElement.dataset.flashToast);
    }
}

export function initWorkspace() {
    initLeaveTracking();
    initFriendSearchFilters();
    initCreateChatRoomModal();
    initCreateServerSteps();
    initChannelSlugInputs();
    initLiveDiffForms();
    initEmailRevealToggle();
    initInviteModalControls();
    initServerSearch();
    initServerSearchExpand();
    initMemberListToggle();
    initAjaxChannelSwitching();
    initServerChangeListener();
    initUnreadTracking();
    initMentionToastListener();
    initFriendUpdateListener();
    initPresenceGroupListener();
    initFlashToast();
}
