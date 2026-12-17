import { t } from './i18n';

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

export function initUserDetailModal() {
    const modalElement = document.getElementById('userDetailModal');

    if (! modalElement) {
        return;
    }

    const skeletonWrap = modalElement.querySelector('[data-user-modal-skeleton]');
    const bodyWrap = modalElement.querySelector('[data-user-modal-body]');
    const bannerElement = modalElement.querySelector('[data-user-banner]');
    const avatarElement = modalElement.querySelector('[data-user-avatar]');
    const displayNameElement = modalElement.querySelector('[data-user-display-name]');
    const handleElement = modalElement.querySelector('[data-user-handle]');
    const presenceElement = modalElement.querySelector('[data-user-presence]');
    const roleWrap = modalElement.querySelector('[data-user-role-wrap]');
    const roleElement = modalElement.querySelector('[data-user-role]');
    const bioElement = modalElement.querySelector('[data-user-bio]');
    const sinceElement = modalElement.querySelector('[data-user-since]');
    const serversCountElement = modalElement.querySelector('[data-mutual-servers-count]');
    const friendsCountElement = modalElement.querySelector('[data-mutual-friends-count]');
    const serversListElement = modalElement.querySelector('[data-mutual-servers-list]');
    const friendsListElement = modalElement.querySelector('[data-mutual-friends-list]');

    const openUserProfile = async (userId, serverId = null) => {
        const modalInstance = window.BootstrapUI.Modal.getOrCreateInstance(modalElement);
        skeletonWrap.classList.remove('d-none');
        bodyWrap.classList.add('d-none');
        modalInstance.show();

        try {
            const params = {};

            if (serverId) {
                params.server_id = serverId;
            }

            const response = await window.axios.get(`/users/${userId}/profile`, { params });
            const payload = response.data;
            const profile = payload.user;

            if (profile.banner_url) {
                bannerElement.style.backgroundImage = `url(${profile.banner_url})`;
            } else {
                bannerElement.style.backgroundImage = 'linear-gradient(135deg, #5865f2, #b473f5)';
            }

            avatarElement.src = profile.avatar_url;
            displayNameElement.textContent = profile.display_name;
            handleElement.textContent = profile.handle;
            presenceElement.textContent = t(`presence.${profile.presence_status}`);
            bioElement.textContent = profile.bio || t('profile.no_bio');
            sinceElement.textContent = profile.member_since;

            if (payload.server_role) {
                roleElement.textContent = payload.server_role;
                roleWrap.classList.remove('d-none');
            } else {
                roleWrap.classList.add('d-none');
            }

            serversCountElement.textContent = String(payload.mutual_servers.length);
            friendsCountElement.textContent = String(payload.mutual_friends.length);

            if (payload.mutual_servers.length === 0) {
                serversListElement.innerHTML = `
                    <div class="small text-secondary">${escapeHtml(t('profile.no_mutual_servers'))}</div>
                `;
            } else {
                const serverMarkups = payload.mutual_servers.map(buildMutualServerMarkup);
                serversListElement.innerHTML = serverMarkups.join('');
            }

            if (payload.mutual_friends.length === 0) {
                friendsListElement.innerHTML = `
                    <div class="small text-secondary">${escapeHtml(t('profile.no_mutual_friends'))}</div>
                `;
            } else {
                const friendMarkups = payload.mutual_friends.map(buildMutualFriendMarkup);
                friendsListElement.innerHTML = friendMarkups.join('');
            }

            skeletonWrap.classList.add('d-none');
            bodyWrap.classList.remove('d-none');
        } catch (error) {
            skeletonWrap.innerHTML = `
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
