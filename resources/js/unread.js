let loadedUnreadKeys = null;

function readUnreadKeys() {
    if (loadedUnreadKeys === null) {
        const unreadMeta = document.querySelector('meta[name="unread-keys"]');
        loadedUnreadKeys = new Set(JSON.parse(unreadMeta?.getAttribute('content') || '[]'));
    }

    return loadedUnreadKeys;
}

function saveUnreadKeys(unreadKeys) {
    loadedUnreadKeys = unreadKeys;
    renderUnreadMarkers();
}

export function channelUnreadKey(serverId, channelId) {
    return `server:${serverId}:channel:${channelId}`;
}

export function roomUnreadKey(chatRoomId) {
    return `room:${chatRoomId}`;
}

export function renderUnreadMarkers() {
    const unreadKeys = [...readUnreadKeys()];
    const markerElements = document.querySelectorAll('[data-unread-key]');

    markerElements.forEach((markerElement) => {
        const markerKey = markerElement.getAttribute('data-unread-key');
        const hasUnread = unreadKeys.some((unreadKey) => {
            return unreadKey === markerKey || unreadKey.startsWith(`${markerKey}:`);
        });

        markerElement.classList.toggle('has-unread', hasUnread);
    });
}

export function markUnread(unreadKey) {
    const unreadKeys = readUnreadKeys();
    unreadKeys.add(unreadKey);
    saveUnreadKeys(unreadKeys);
}

export function clearUnread(unreadKey) {
    const unreadKeys = readUnreadKeys();
    unreadKeys.delete(unreadKey);
    saveUnreadKeys(unreadKeys);
}
