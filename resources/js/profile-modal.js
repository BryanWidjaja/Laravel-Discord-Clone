import { t } from './i18n';

const DEFAULT_BANNER_GRADIENT = 'linear-gradient(135deg, #5865f2, #b473f5)';

function escapeHtml(text) {
    const container = document.createElement('div');
    container.textContent = text;

    return container.innerHTML;
}

function buildMutualServerMarkup(server) {
    const iconMarkup = server.icon_url
        ? `<img src="${escapeHtml(server.icon_url)}" alt="" width="32" height="32"
                class="rounded-circle object-fit-cover">`
        : `<span class="mutual-server-initials rounded-circle bg-primary text-white fw-bold">
                ${escapeHtml(server.initials)}
            </span>`;

    return `
        <a href="${escapeHtml(server.url)}"
            class="d-flex align-items-center gap-2 p-2 rounded text-decoration-none text-light
                surface-secondary">
            ${iconMarkup}
            <span class="small fw-semibold">${escapeHtml(server.name)}</span>
        </a>
    `;
}

function buildMutualFriendMarkup(friend) {
    return `
        <div class="d-flex align-items-center justify-content-between p-2 rounded
            surface-secondary">
            <div class="d-flex align-items-center gap-2">
                <img src="${escapeHtml(friend.avatar_url)}" alt="" width="32" height="32"
                    class="rounded-circle object-fit-cover">
                <div>
                    <div class="small fw-semibold text-white">
                        ${escapeHtml(friend.display_name)}
                    </div>
                    <div class="small text-secondary text-xs">${escapeHtml(friend.handle)}</div>
                </div>
            </div>
            <span class="badge bg-dark">${escapeHtml(t(`presence.${friend.presence_status}`))}</span>
        </div>
    `;
}

function queryModalElements(modalElement) {
    return {
        skeletonWrap: modalElement.querySelector('[data-user-modal-skeleton]'),
        bodyWrap: modalElement.querySelector('[data-user-modal-body]'),
        bannerElement: modalElement.querySelector('[data-user-banner]'),
        avatarElement: modalElement.querySelector('[data-user-avatar]'),
        displayNameElement: modalElement.querySelector('[data-user-display-name]'),
        handleElement: modalElement.querySelector('[data-user-handle]'),
        presenceElement: modalElement.querySelector('[data-user-presence]'),
        roleWrap: modalElement.querySelector('[data-user-role-wrap]'),
        roleElement: modalElement.querySelector('[data-user-role]'),
        bioElement: modalElement.querySelector('[data-user-bio]'),
        sinceElement: modalElement.querySelector('[data-user-since]'),
        serversCountElement: modalElement.querySelector('[data-mutual-servers-count]'),
        friendsCountElement: modalElement.querySelector('[data-mutual-friends-count]'),
        serversListElement: modalElement.querySelector('[data-mutual-servers-list]'),
        friendsListElement: modalElement.querySelector('[data-mutual-friends-list]')
    };
}

function renderProfileHeader(elements, profile, serverRole) {
    if (profile.banner_url) {
        elements.bannerElement.style.backgroundImage = `url(${profile.banner_url})`;
    } else {
        elements.bannerElement.style.backgroundImage = DEFAULT_BANNER_GRADIENT;
    }

    elements.avatarElement.src = profile.avatar_url;
    elements.displayNameElement.textContent = profile.display_name;
    elements.handleElement.textContent = profile.handle;
    elements.presenceElement.textContent = t(`presence.${profile.presence_status}`);
    elements.bioElement.textContent = profile.bio || t('profile.no_bio');
    elements.sinceElement.textContent = profile.member_since;

    if (serverRole) {
        elements.roleElement.textContent = serverRole;
        elements.roleWrap.classList.remove('d-none');
    } else {
        elements.roleWrap.classList.add('d-none');
    }
}

function renderMutualList(listElement, items, buildMarkup, emptyText) {
    if (items.length === 0) {
        listElement.innerHTML = `
            <div class="small text-secondary">${escapeHtml(emptyText)}</div>
        `;

        return;
    }

    listElement.innerHTML = items.map(buildMarkup).join('');
}

function renderProfile(elements, payload) {
    renderProfileHeader(elements, payload.user, payload.server_role);

    elements.serversCountElement.textContent = String(payload.mutual_servers.length);
    elements.friendsCountElement.textContent = String(payload.mutual_friends.length);

    renderMutualList(
        elements.serversListElement,
        payload.mutual_servers,
        buildMutualServerMarkup,
        t('profile.no_mutual_servers')
    );
    renderMutualList(
        elements.friendsListElement,
        payload.mutual_friends,
        buildMutualFriendMarkup,
        t('profile.no_mutual_friends')
    );

    elements.skeletonWrap.classList.add('d-none');
    elements.bodyWrap.classList.remove('d-none');
}

export function initUserDetailModal() {
    const modalElement = document.getElementById('userDetailModal');

    if (! modalElement) {
        return;
    }

    const elements = queryModalElements(modalElement);

    const openUserProfile = async (userId, serverId = null) => {
        const modalInstance = window.BootstrapUI.Modal.getOrCreateInstance(modalElement);
        elements.skeletonWrap.classList.remove('d-none');
        elements.bodyWrap.classList.add('d-none');
        modalInstance.show();

        try {
            const params = {};

            if (serverId) {
                params.server_id = serverId;
            }

            const response = await window.axios.get(`/users/${userId}/profile`, { params });
            renderProfile(elements, response.data);
        } catch (error) {
            elements.skeletonWrap.innerHTML = `
                <div class="alert alert-danger mb-0 small">${escapeHtml(t('profile.unable_to_load'))}</div>
            `;
        }
    };

    window.openUserProfileModal = openUserProfile;

    document.addEventListener('click', (clickEvent) => {
        const trigger = clickEvent.target.closest('[data-user-profile-trigger]');

        if (! trigger) {
            return;
        }

        const userId = trigger.getAttribute('data-user-profile-trigger');
        const serverId = trigger.getAttribute('data-server-context-id');

        if (userId) {
            openUserProfile(userId, serverId);
        }
    });
}
