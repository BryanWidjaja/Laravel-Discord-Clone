import { showErrorToast } from './toast';

export function initPinsPopout({ getPinsUrl, formatTimestamp, onSelect }) {
    const toggleButton = document.querySelector('[data-pins-toggle]');
    const popout = document.querySelector('[data-pins-popout]');
    const list = popout.querySelector('[data-pins-list]');
    const isOpen = () => ! popout.classList.contains('d-none');

    const close = () => {
        popout.classList.add('d-none');
        toggleButton.setAttribute('aria-expanded', 'false');
    };

    const showLine = (text) => {
        const line = document.createElement('p');
        line.className = 'pins-popout-empty';
        line.textContent = text;
        list.replaceChildren(line);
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
            close();
            onSelect(message.id);
        });

        return item;
    };

    const refresh = async () => {
        if (! isOpen()) {
            return;
        }

        const requestedUrl = getPinsUrl();

        try {
            const response = await window.axios.get(requestedUrl);
            const { messages } = response.data;

            if (requestedUrl !== getPinsUrl()) {
                return;
            }

            if (messages.length === 0) {
                showLine('No pinned messages yet.');
            } else {
                list.replaceChildren(...messages.map(buildPinnedItem));
            }
        } catch (error) {
            close();
            showErrorToast(error);
        }
    };

    toggleButton.addEventListener('click', () => {
        window.BootstrapUI.Tooltip.getInstance(toggleButton)?.hide();

        if (isOpen()) {
            close();
            return;
        }

        popout.classList.remove('d-none');
        toggleButton.setAttribute('aria-expanded', 'true');
        showLine('Loading...');
        refresh();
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
