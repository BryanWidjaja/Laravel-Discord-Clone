import { t } from './i18n';
import { isPhoneView } from './phone-view';
import { showErrorToast } from './toast';

const PINS_OPEN_EVENT = 'phone:pins-open';

function isPinsScreenOpen() {
    const shell = document.querySelector('.workspace-shell');

    return shell?.getAttribute('data-phone-screen') === 'details'
        && shell.getAttribute('data-phone-details-tab') === 'pins';
}

function waitForChatScreen() {
    const shell = document.querySelector('.workspace-shell');
    const isDetailsOpen = () => shell?.getAttribute('data-phone-screen') === 'details';

    return new Promise((resolve) => {
        if (! isDetailsOpen()) {
            resolve();
            return;
        }

        const observer = new MutationObserver(() => {
            if (! isDetailsOpen()) {
                observer.disconnect();
                resolve();
            }
        });
        observer.observe(shell, { attributes: true, attributeFilter: ['data-phone-screen'] });
    });
}

export function initPinsPopout({ getPinsUrl, formatTimestamp, onSelect }) {
    const toggleButton = document.querySelector('[data-pins-toggle]');
    const popout = document.querySelector('[data-pins-popout]');
    const list = popout.querySelector('[data-pins-list]');
    const isOpen = () => ! popout.classList.contains('d-none');
    const phoneSlot = () => document.querySelector('[data-phone-pins-slot]');

    const close = () => {
        popout.classList.add('d-none');
        toggleButton.setAttribute('aria-expanded', 'false');
    };

    const showLine = (container, text) => {
        const line = document.createElement('p');
        line.className = 'pins-popout-empty';
        line.textContent = text;
        container.replaceChildren(line);
    };

    const selectPinned = async (messageId) => {
        close();

        if (isPinsScreenOpen()) {
            document.querySelector('.phone-details-header [data-phone-back]')?.click();
            await waitForChatScreen();
        }

        onSelect(messageId);
    };

    const buildPinnedItem = (message) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'pins-popout-item';

        const author = document.createElement('span');
        author.className = 'pins-popout-author';
        author.textContent = message.author.display_name;

        const time = document.createElement('span');
        time.className = 'chat-message-time';
        time.textContent = formatTimestamp(message);

        const content = document.createElement('span');
        const attachmentNames = message.attachments.map((attachment) => attachment.original_name);
        content.className = 'pins-popout-content';
        content.textContent = message.content || attachmentNames.join(', ');

        item.append(author, time, content);
        item.addEventListener('click', () => {
            selectPinned(message.id);
        });

        return item;
    };

    const loadInto = async (container) => {
        const requestedUrl = getPinsUrl();

        try {
            const response = await window.axios.get(requestedUrl);
            const { messages } = response.data;

            if (requestedUrl !== getPinsUrl()) {
                return;
            }

            if (messages.length === 0) {
                showLine(container, t('pins.empty'));
            } else {
                container.replaceChildren(...messages.map(buildPinnedItem));
            }
        } catch (error) {
            close();
            showErrorToast(error);
        }
    };

    const refresh = async () => {
        const slot = phoneSlot();

        if (isOpen()) {
            await loadInto(list);
        }

        if (slot && isPinsScreenOpen()) {
            await loadInto(slot);
        }
    };

    toggleButton.addEventListener('click', () => {
        window.BootstrapUI.Tooltip.getInstance(toggleButton)?.hide();

        if (isPhoneView()) {
            return;
        }

        if (isOpen()) {
            close();
            return;
        }

        popout.classList.remove('d-none');
        toggleButton.setAttribute('aria-expanded', 'true');
        showLine(list, t('pins.loading'));
        refresh();
    });

    document.addEventListener(PINS_OPEN_EVENT, () => {
        const slot = phoneSlot();

        if (! slot) {
            return;
        }

        showLine(slot, t('pins.loading'));
        loadInto(slot);
    });

    document.addEventListener('click', (clickEvent) => {
        const isInside = popout.contains(clickEvent.target)
            || toggleButton.contains(clickEvent.target);

        if (! isInside) {
            close();
        }
    });

    document.addEventListener('keydown', (keyEvent) => {
        if (keyEvent.key === 'Escape') {
            close();
        }
    });

    return { close, refresh };
}
