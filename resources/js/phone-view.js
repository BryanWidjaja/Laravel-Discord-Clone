import { Offcanvas } from 'bootstrap';

const PHONE_MEDIA_QUERY = '(max-width: 767.98px), (max-width: 991.98px) and (max-height: 500px)';

const SWIPE_MIN_DISTANCE_PX = 60;
const SWIPE_EDGE_GUARD_PX = 24;
const SWIPE_MAX_SLOPE_DIVISOR = 2;
const LAST_SERVER_STORAGE_KEY = 'phone-last-server-url';
const PARENT_SCREENS = { details: 'main', main: 'list' };
const PINS_OPEN_EVENT = 'phone:pins-open';

let initialScreen = 'main';
let swipeStart = null;

function workspaceShell() {
    return document.querySelector('.workspace-shell');
}

export function isPhoneView() {
    return window.matchMedia(PHONE_MEDIA_QUERY).matches;
}

function currentScreen() {
    return workspaceShell()?.getAttribute('data-phone-screen') ?? initialScreen;
}

function focusScreen(screen) {
    if (screen === 'details') {
        document.querySelector('.phone-details-header [data-phone-back]')?.focus();

        return;
    }

    if (screen === 'main') {
        document.querySelector('[data-phone-details-open]')?.focus();
    }
}

function applyScreen(screen) {
    const shell = workspaceShell();

    if (! shell) {
        return;
    }

    shell.setAttribute('data-phone-screen', screen);

    if (isPhoneView()) {
        focusScreen(screen);
    }
}

export function showPhoneScreen(screen, { shouldPush = true } = {}) {
    applyScreen(screen);

    if (shouldPush) {
        window.history.pushState(
            { ...window.history.state, phoneScreen: screen, isPhonePush: true },
            '',
            window.location.href
        );
    }
}

function selectDetailsTab(tabName) {
    const shell = workspaceShell();

    if (! shell) {
        return;
    }

    shell.setAttribute('data-phone-details-tab', tabName);
    document.querySelectorAll('[data-phone-details-tab]').forEach((tabButton) => {
        tabButton.setAttribute('aria-selected', String(tabButton.dataset.phoneDetailsTab === tabName));
    });

    if (tabName === 'pins') {
        document.dispatchEvent(new CustomEvent(PINS_OPEN_EVENT));
    }
}

export function syncPhoneDetails() {
    const tabName = workspaceShell()?.getAttribute('data-phone-details-tab');

    if (tabName) {
        selectDetailsTab(tabName);
    }
}

function goBack() {
    if (window.history.state?.isPhonePush) {
        window.history.back();

        return;
    }

    const parentScreen = PARENT_SCREENS[currentScreen()];

    if (! parentScreen) {
        return;
    }

    applyScreen(parentScreen);
    window.history.replaceState(
        { ...window.history.state, phoneScreen: parentScreen },
        '',
        window.location.href
    );
}

function hideOpenSheets() {
    document.querySelectorAll('.offcanvas.show').forEach((sheetElement) => {
        Offcanvas.getInstance(sheetElement)?.hide();
    });
}

function handleDocumentClick(clickEvent) {
    const backButton = clickEvent.target.closest('[data-phone-back]');

    if (backButton) {
        clickEvent.preventDefault();
        goBack();

        return;
    }

    const detailsOpener = clickEvent.target.closest('[data-phone-details-open]');

    if (detailsOpener && isPhoneView()) {
        clickEvent.preventDefault();
        selectDetailsTab(detailsOpener.dataset.phoneDetailsOpen || 'members');
        showPhoneScreen('details');

        return;
    }

    const detailsTab = clickEvent.target.closest('[data-phone-details-tab]');

    if (detailsTab) {
        selectDetailsTab(detailsTab.dataset.phoneDetailsTab);
    }
}

function handleEscape(keyEvent) {
    const isOverlayOpen = document.querySelector('.modal.show, .offcanvas.show') !== null;

    if (keyEvent.key !== 'Escape' || isOverlayOpen || ! isPhoneView()) {
        return;
    }

    if (currentScreen() === 'details') {
        goBack();
    }
}

function watchSheetClose(shownEvent) {
    if (! ('CloseWatcher' in window)) {
        return;
    }

    const sheetElement = shownEvent.target;
    const closeWatcher = new window.CloseWatcher();

    closeWatcher.onclose = () => {
        Offcanvas.getInstance(sheetElement)?.hide();
    };
    sheetElement.addEventListener('hidden.bs.offcanvas', () => closeWatcher.destroy(), { once: true });
}

function lastServerUrl() {
    return window.sessionStorage.getItem(LAST_SERVER_STORAGE_KEY);
}

function swipeTargetUrl() {
    const shell = workspaceShell();
    const isServerPage = shell?.getAttribute('data-phone-page') === 'server';

    if (isServerPage) {
        return document.querySelector('[data-phone-home-link]')?.getAttribute('href') ?? null;
    }

    return lastServerUrl();
}

function handleTouchStart(touchEvent) {
    const touch = touchEvent.touches[0];
    const isOnYouBar = touchEvent.target.closest('.user-panel-card') !== null;

    swipeStart = null;

    if (! isOnYouBar || ! isPhoneView() || touch.clientX < SWIPE_EDGE_GUARD_PX) {
        return;
    }

    swipeStart = { x: touch.clientX, y: touch.clientY };
}

function handleTouchEnd(touchEvent) {
    if (swipeStart === null) {
        return;
    }

    const touch = touchEvent.changedTouches[0];
    const distanceX = touch.clientX - swipeStart.x;
    const distanceY = Math.abs(touch.clientY - swipeStart.y);
    const isSwipeRight = distanceX >= SWIPE_MIN_DISTANCE_PX && distanceY < distanceX / SWIPE_MAX_SLOPE_DIVISOR;
    const targetUrl = swipeTargetUrl();

    swipeStart = null;

    if (isSwipeRight && targetUrl) {
        window.location.href = targetUrl;
    }
}

function rememberServerPage() {
    if (workspaceShell()?.getAttribute('data-phone-page') === 'server') {
        window.sessionStorage.setItem(LAST_SERVER_STORAGE_KEY, window.location.href);
    }
}

export function initPhoneView() {
    const shell = workspaceShell();

    if (! shell) {
        return;
    }

    initialScreen = shell.getAttribute('data-phone-screen') || 'main';

    document.addEventListener('click', handleDocumentClick);
    document.addEventListener('keydown', handleEscape);
    document.addEventListener('shown.bs.offcanvas', watchSheetClose);
    document.addEventListener('touchstart', handleTouchStart, { passive: true });
    document.addEventListener('touchend', handleTouchEnd, { passive: true });
    window.addEventListener('pagehide', rememberServerPage);
    window.addEventListener('popstate', (popEvent) => {
        hideOpenSheets();
        applyScreen(popEvent.state?.phoneScreen ?? initialScreen);
    });
}
