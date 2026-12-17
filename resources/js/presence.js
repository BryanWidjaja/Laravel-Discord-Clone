import { t } from './i18n';

const AWAY_TIMEOUT_MS = 300000;
const HEARTBEAT_INTERVAL_MS = 60000;
const OPEN_TABS_STORAGE_KEY = 'discord-open-tabs';
const ONLINE_STATUS = 'online';
const OFFLINE_STATUS = 'offline';
const AWAY_STATUS = 'away';
const STALE_TAB_HEARTBEATS = 2;
const ACTIVITY_EVENTS = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'];
const OFFLINE_GRACE_MS = 3000;

const pendingOfflineTimers = new Map();

function renderPresence(userId, statusValue) {
    const dotElements = document.querySelectorAll(`[data-presence-dot="${userId}"]`);

    dotElements.forEach((dot) => {
        dot.classList.remove(
            'presence-dot-online',
            'presence-dot-away',
            'presence-dot-offline'
        );
        dot.classList.add(`presence-dot-${statusValue}`);
    });

    const labelElements = document.querySelectorAll(`[data-presence-label="${userId}"]`);
    const statusLabel = t(`presence.${statusValue}`);

    labelElements.forEach((label) => {
        label.textContent = statusLabel;
    });
}

export function isShownOffline(userId) {
    const dotElement = document.querySelector(`[data-presence-dot="${userId}"]`);

    return Boolean(dotElement?.classList.contains('presence-dot-offline'));
}

function updatePresenceDom(userId, statusValue) {
    const dotElement = document.querySelector(`[data-presence-dot="${userId}"]`);
    const wasOffline = isShownOffline(userId);
    const isOffline = statusValue === OFFLINE_STATUS;
    renderPresence(userId, statusValue);

    if (dotElement && wasOffline !== isOffline) {
        dispatchWindowEvent('discord:presence-group-changed', { userId, isOffline });
    }
}

function cancelPendingOffline(userId) {
    window.clearTimeout(pendingOfflineTimers.get(userId));
    pendingOfflineTimers.delete(userId);
}

function scheduleOffline(userId) {
    if (pendingOfflineTimers.has(userId)) {
        return;
    }

    const timerId = window.setTimeout(() => {
        pendingOfflineTimers.delete(userId);
        updatePresenceDom(userId, OFFLINE_STATUS);
    }, OFFLINE_GRACE_MS);

    pendingOfflineTimers.set(userId, timerId);
}

function applyPresenceUpdate(eventPayload) {
    const userId = String(eventPayload.user_id);

    if (eventPayload.presence_status === OFFLINE_STATUS) {
        scheduleOffline(userId);

        return;
    }

    cancelPendingOffline(userId);
    updatePresenceDom(userId, eventPayload.presence_status);
}

function dispatchWindowEvent(eventName, detail) {
    window.dispatchEvent(new CustomEvent(eventName, { detail }));
}

function joinServerChannel(serverId) {
    window.Echo.join(`server.${serverId}`)
        .joining((member) => {
            const userId = String(member.id);
            cancelPendingOffline(userId);

            if (isShownOffline(userId)) {
                updatePresenceDom(userId, ONLINE_STATUS);
            }
        })
        .leaving((member) => {
            scheduleOffline(String(member.id));
        })
        .listen('.presence.updated', applyPresenceUpdate)
        .listen('.message.sent', (messagePayload) => {
            dispatchWindowEvent('discord:message', { message: messagePayload.message, serverId });
        })
        .listen('.server.changed', (serverPayload) => {
            dispatchWindowEvent('discord:server-changed', serverPayload);
        });
}

function saveOpenTabs(openTabs) {
    const aliveAfter = Date.now() - HEARTBEAT_INTERVAL_MS * STALE_TAB_HEARTBEATS;
    const tabEntries = Object.entries(openTabs);
    const aliveEntries = tabEntries.filter(([, lastSeenAt]) => lastSeenAt > aliveAfter);

    const aliveTabs = Object.fromEntries(aliveEntries);

    window.localStorage.setItem(OPEN_TABS_STORAGE_KEY, JSON.stringify(aliveTabs));

    return aliveEntries.length;
}

function readOpenTabs() {
    return JSON.parse(window.localStorage.getItem(OPEN_TABS_STORAGE_KEY) || '{}');
}

function markTabOpen(tabId) {
    const openTabs = readOpenTabs();
    openTabs[tabId] = Date.now();
    saveOpenTabs(openTabs);
}

function markTabClosed(tabId) {
    const openTabs = readOpenTabs();
    delete openTabs[tabId];

    return saveOpenTabs(openTabs);
}

function sendOfflineBeacon() {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    if (! csrfMeta) {
        return;
    }

    const formData = new FormData();
    formData.append('_token', csrfMeta.getAttribute('content'));
    formData.append('status', OFFLINE_STATUS);
    navigator.sendBeacon('/presence', formData);
}

function joinRealtimeChannels(authUserId) {
    const railItems = document.querySelectorAll('[data-server-rail-id]');

    railItems.forEach((railItem) => {
        joinServerChannel(railItem.getAttribute('data-server-rail-id'));
    });

    window.Echo.private(`user.${authUserId}`)
        .listen('.presence.updated', applyPresenceUpdate)
        .listen('.message.sent', (messagePayload) => {
            const messageDetail = { message: messagePayload.message, serverId: null };
            dispatchWindowEvent('discord:message', messageDetail);
        })
        .listen('.chat-rooms.changed', (roomPayload) => {
            dispatchWindowEvent('discord:chat-rooms-changed', roomPayload);
        })
        .listen('.mention.received', (mentionPayload) => {
            dispatchWindowEvent('discord:mention', mentionPayload);
        })
        .listen('.friend.updated', (friendPayload) => {
            dispatchWindowEvent('discord:friend-updated', friendPayload);
        });
}

function bindTabLifecycle(tabId, postStatus) {
    window.addEventListener('pagehide', () => {
        const otherOpenTabCount = markTabClosed(tabId);

        if (otherOpenTabCount === 0) {
            sendOfflineBeacon();
        }
    });

    window.addEventListener('pageshow', (pageEvent) => {
        if (pageEvent.persisted) {
            markTabOpen(tabId);
            postStatus(ONLINE_STATUS);
        }
    });
}

export function initPresence() {
    const authUserMeta = document.querySelector('meta[name="auth-user-id"]');

    if (! authUserMeta) {
        return;
    }

    const authUserId = authUserMeta.getAttribute('content');

    if (! authUserId) {
        return;
    }

    const tabId = `${Date.now()}-${Math.random()}`;
    let currentStatus = OFFLINE_STATUS;
    let inactivityTimer = null;

    const postStatus = async (nextStatus) => {
        const previousStatus = currentStatus;
        currentStatus = nextStatus;

        try {
            const response = await window.axios.post('/presence', { status: nextStatus });

            if (response.data && response.data.presence_status) {
                updatePresenceDom(authUserId, response.data.presence_status);
            }
        } catch (error) {
            currentStatus = previousStatus;
            console.warn('Status update was not saved.', error);
        }
    };

    const pushPresence = async (nextStatus) => {
        if (currentStatus !== nextStatus) {
            await postStatus(nextStatus);
        }
    };

    const sendHeartbeat = () => {
        markTabOpen(tabId);

        if (currentStatus !== OFFLINE_STATUS) {
            postStatus(currentStatus);
        }
    };

    const resetInactivityTimer = () => {
        if (inactivityTimer !== null) {
            window.clearTimeout(inactivityTimer);
        }

        if (currentStatus === AWAY_STATUS) {
            pushPresence(ONLINE_STATUS);
        }

        inactivityTimer = window.setTimeout(() => {
            if (currentStatus === ONLINE_STATUS) {
                pushPresence(AWAY_STATUS);
            }
        }, AWAY_TIMEOUT_MS);
    };

    ACTIVITY_EVENTS.forEach((eventName) => {
        window.addEventListener(eventName, resetInactivityTimer, { passive: true });
    });

    bindTabLifecycle(tabId, postStatus);
    markTabOpen(tabId);
    pushPresence(ONLINE_STATUS);
    resetInactivityTimer();
    window.setInterval(sendHeartbeat, HEARTBEAT_INTERVAL_MS);

    if (window.Echo) {
        joinRealtimeChannels(authUserId);
    }

    window.DiscordPresence = {
        setStatus: pushPresence
    };
}
