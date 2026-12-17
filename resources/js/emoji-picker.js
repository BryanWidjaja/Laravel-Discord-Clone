import { createPopper } from '@popperjs/core';
import { Picker } from 'emoji-picker-element';
import emojiDataUrl from 'emoji-picker-element-data/en/emojibase/data.json?url';

import { isPhoneView } from './phone-view';

const TWEMOJI_FONT_EMOJI_VERSION = 17;
const PICKER_OFFSET_PX = 8;
const VIEWPORT_PADDING_PX = 8;
const OPEN_ROW_CLASS = 'is-picker-open';
const PHONE_PICKER_CLASS = 'is-phone-picker';
const DISMISS_SAFE_SELECTOR =
    '[data-inline-picker], [data-react-trigger], [data-chat-emoji-btn]';

let openPicker = null;

function closeOnOutsideClick(clickEvent) {
    if (! clickEvent.target.closest(DISMISS_SAFE_SELECTOR)) {
        closeEmojiPicker();
    }
}

function closeOnEscape(keyEvent) {
    if (keyEvent.key === 'Escape') {
        closeEmojiPicker();
    }
}

function closeEmojiPicker() {
    if (! openPicker) {
        return;
    }

    openPicker.popper?.destroy();
    openPicker.anchorObserver.disconnect();
    openPicker.rowElement?.classList.remove(OPEN_ROW_CLASS);
    openPicker.pickerElement.remove();
    document.removeEventListener('click', closeOnOutsideClick);
    document.removeEventListener('keydown', closeOnEscape);
    openPicker = null;
}

function createPickerElement(onSelect) {
    const pickerElement = new Picker({
        dataSource: emojiDataUrl,
        emojiVersion: TWEMOJI_FONT_EMOJI_VERSION
    });
    pickerElement.className = 'dark chat-emoji-picker';
    pickerElement.setAttribute('data-inline-picker', '');

    pickerElement.addEventListener('emoji-click', (pickEvent) => {
        closeEmojiPicker();
        onSelect(pickEvent.detail.unicode);
    });

    return pickerElement;
}

function positionPicker(anchorElement, pickerElement, { placement, offsetPx }) {
    return createPopper(anchorElement, pickerElement, {
        placement,
        strategy: 'fixed',
        modifiers: [
            { name: 'offset', options: { offset: [0, offsetPx] } },
            {
                name: 'flip',
                options: { altAxis: false, fallbackPlacements: ['bottom-end', 'top-end'] }
            },
            { name: 'preventOverflow', options: { altAxis: true, padding: VIEWPORT_PADDING_PX } }
        ]
    });
}

export function toggleEmojiPicker(
    anchorElement,
    onSelect,
    { placement = 'left', offsetPx = PICKER_OFFSET_PX } = {}
) {
    const wasOpenHere = openPicker?.anchorElement === anchorElement;
    closeEmojiPicker();

    if (wasOpenHere) {
        return;
    }

    const rowElement = anchorElement.closest('.chat-message-row');
    const pickerElement = createPickerElement(onSelect);
    const isPhone = isPhoneView();
    pickerElement.classList.toggle(PHONE_PICKER_CLASS, isPhone);
    rowElement?.classList.add(OPEN_ROW_CLASS);
    document.body.appendChild(pickerElement);

    const anchorObserver = new MutationObserver(() => {
        if (! anchorElement.isConnected) {
            closeEmojiPicker();
        }
    });
    anchorObserver.observe(document.body, { childList: true, subtree: true });

    openPicker = {
        anchorElement,
        rowElement,
        pickerElement,
        anchorObserver,
        popper: isPhone
            ? null
            : positionPicker(anchorElement, pickerElement, { placement, offsetPx })
    };
    document.addEventListener('click', closeOnOutsideClick);
    document.addEventListener('keydown', closeOnEscape);
}
