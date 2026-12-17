import { getIntlLocale, t } from './i18n';
import { errorMessageFrom, showErrorToast } from './toast';

const SEARCH_OPEN_CLASS = 'is-server-search-open';
const SEARCH_EXPANDED_CLASS = 'is-expanded';
const OVERLAY_MEDIA_QUERY = '(max-width: 991.98px)';
const MS_PER_DAY = 86400000;
const AVATAR_SIZE_PX = 40;
const REPLY_AVATAR_SIZE_PX = 16;
const COMPACT_PAGINATION_THRESHOLD = 5;
const IGNORED_CARD_CLICK_SELECTOR = 'a, button, video, audio, .server-search-attachment-image';

let formatters = null;

function getFormatters() {
    if (formatters !== null) {
        return formatters;
    }

    const locale = getIntlLocale();
    formatters = {
        number: new Intl.NumberFormat(locale),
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

    return formatters;
}

function escapeRegExp(text) {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function safeUrl(rawUrl, fallbackUrl = '#') {
    if (! rawUrl) {
        return fallbackUrl;
    }

    const trimmed = String(rawUrl).trim();

    if (/^(javascript|vbscript|data:text\/html):?/i.test(trimmed)) {
        return fallbackUrl;
    }

    return trimmed;
}

function startOfDay(date) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function formatSearchTimestamp(createdAtIso) {
    if (! createdAtIso) {
        return '';
    }

    const createdAt = new Date(createdAtIso);

    if (Number.isNaN(createdAt.getTime())) {
        return '';
    }

    const { date, time } = getFormatters();
    const timeLabel = time.format(createdAt);
    const dayDifference = Math.round(
        (startOfDay(new Date()) - startOfDay(createdAt)) / MS_PER_DAY
    );

    if (dayDifference === 0) {
        return t('search.today_at', { time: timeLabel });
    }

    if (dayDifference === 1) {
        return t('search.yesterday_at', { time: timeLabel });
    }

    return `${date.format(createdAt)} ${timeLabel}`;
}

function formatResultCount(total) {
    if (total === 1) {
        return t('search.one_result');
    }

    return t('search.many_results', { count: getFormatters().number.format(total) });
}

function isCanceledError(error) {
    if (typeof window.axios?.isCancel === 'function' && window.axios.isCancel(error)) {
        return true;
    }

    return error?.code === 'ERR_CANCELED'
        || error?.name === 'CanceledError'
        || error?.name === 'AbortError';
}

function appendMatchSegment(fragment, text, match, lastIndex) {
    if (match.index > lastIndex) {
        fragment.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
    }

    const mark = document.createElement('mark');
    mark.className = 'server-search-highlight';
    mark.textContent = match[0];
    fragment.appendChild(mark);
}

function buildHighlightedFragment(text, query) {
    const fragment = document.createDocumentFragment();
    const trimmedQuery = query.trim();

    if (! text || ! trimmedQuery) {
        if (text) {
            fragment.appendChild(document.createTextNode(text));
        }

        return fragment;
    }

    const pattern = new RegExp(
        `[\\p{L}\\p{N}_]*${escapeRegExp(trimmedQuery)}[\\p{L}\\p{N}_]*`,
        'giu'
    );
    let lastIndex = 0;
    let match = pattern.exec(text);

    while (match !== null) {
        if (match[0].length === 0) {
            pattern.lastIndex += 1;
            match = pattern.exec(text);
            continue;
        }

        appendMatchSegment(fragment, text, match, lastIndex);
        lastIndex = pattern.lastIndex;
        match = pattern.exec(text);
    }

    if (lastIndex < text.length) {
        fragment.appendChild(document.createTextNode(text.slice(lastIndex)));
    }

    return fragment;
}

function openImageLightbox(imageUrl) {
    const lightboxModalEl = document.getElementById('imageLightboxModal');
    const lightboxImageEl = lightboxModalEl?.querySelector('[data-lightbox-image]') || null;

    if (! lightboxModalEl || ! lightboxImageEl || ! window.BootstrapUI?.Modal) {
        return;
    }

    lightboxImageEl.src = imageUrl;
    window.BootstrapUI.Modal.getOrCreateInstance(lightboxModalEl).show();
}

function buildFileAttachment(attachment) {
    const fileLink = document.createElement('a');
    fileLink.className = 'server-search-attachment-file';
    fileLink.href = safeUrl(attachment.url);
    fileLink.target = '_blank';
    fileLink.rel = 'noopener noreferrer';
    fileLink.download = attachment.original_name || '';

    const nameSpan = document.createElement('span');
    nameSpan.className = 'server-search-attachment-file-name';
    nameSpan.textContent = attachment.original_name || '';

    const sizeSpan = document.createElement('span');
    sizeSpan.className = 'server-search-attachment-file-size';
    sizeSpan.textContent = attachment.formatted_size || '';

    fileLink.append(nameSpan, sizeSpan);
    fileLink.addEventListener('click', (clickEvent) => {
        clickEvent.stopPropagation();
    });

    return fileLink;
}

function buildImageAttachment(attachment, attachmentUrl) {
    const image = document.createElement('img');
    image.className = 'server-search-attachment-image';
    image.src = attachmentUrl;
    image.alt = attachment.original_name || '';
    image.addEventListener('click', (clickEvent) => {
        clickEvent.stopPropagation();
        openImageLightbox(attachmentUrl);
    });

    return image;
}

function buildMediaAttachment(tagName, className, attachmentUrl) {
    const mediaElement = document.createElement(tagName);
    mediaElement.controls = true;
    mediaElement.className = className;
    mediaElement.src = attachmentUrl;
    mediaElement.addEventListener('click', (clickEvent) => {
        clickEvent.stopPropagation();
    });

    return mediaElement;
}

function buildAttachmentNode(attachment) {
    const attachmentUrl = safeUrl(attachment.url, '');

    if (attachment.attachment_kind === 'image') {
        return buildImageAttachment(attachment, attachmentUrl);
    }

    if (attachment.attachment_kind === 'video') {
        return buildMediaAttachment('video', 'server-search-attachment-video', attachmentUrl);
    }

    if (attachment.attachment_kind === 'audio') {
        return buildMediaAttachment('audio', 'server-search-attachment-audio', attachmentUrl);
    }

    return buildFileAttachment(attachment);
}

function buildAttachmentsContainer(attachments) {
    if (! Array.isArray(attachments) || attachments.length === 0) {
        return null;
    }

    const container = document.createElement('div');
    container.className = 'server-search-attachments';

    attachments.forEach((attachment) => {
        container.appendChild(buildAttachmentNode(attachment));
    });

    return container;
}

function buildReplyElement(replyTo) {
    const replyRow = document.createElement('div');
    replyRow.className = 'server-search-reply';

    const avatar = document.createElement('img');
    avatar.className = 'server-search-reply-avatar';
    avatar.width = REPLY_AVATAR_SIZE_PX;
    avatar.height = REPLY_AVATAR_SIZE_PX;
    avatar.alt = '';
    avatar.src = safeUrl(replyTo.avatar_url, '');

    const authorSpan = document.createElement('span');
    authorSpan.className = 'server-search-reply-author';
    authorSpan.textContent = `@${replyTo.author_name || ''}`;

    const snippetSpan = document.createElement('span');
    snippetSpan.className = 'server-search-reply-snippet';
    snippetSpan.textContent = replyTo.content || '';

    replyRow.append(avatar, authorSpan, snippetSpan);

    return replyRow;
}

function buildCardHeader(item) {
    const header = document.createElement('div');
    header.className = 'server-search-card-header';

    const authorSpan = document.createElement('span');
    authorSpan.className = 'server-search-author';
    authorSpan.textContent = item.author?.display_name || '';

    const timeSpan = document.createElement('span');
    timeSpan.className = 'server-search-time';
    timeSpan.textContent = formatSearchTimestamp(item.created_at_iso);

    header.append(authorSpan, timeSpan);

    return header;
}

function buildCardMain(item, query) {
    const cardMain = document.createElement('div');
    cardMain.className = 'server-search-card-main';

    const avatar = document.createElement('img');
    avatar.className = 'server-search-avatar';
    avatar.width = AVATAR_SIZE_PX;
    avatar.height = AVATAR_SIZE_PX;
    avatar.alt = '';
    avatar.src = safeUrl(item.author?.avatar_url, '');

    const cardBody = document.createElement('div');
    cardBody.className = 'server-search-card-body';
    cardBody.appendChild(buildCardHeader(item));

    if (item.content) {
        const contentElement = document.createElement('div');
        contentElement.className = 'server-search-card-content';
        contentElement.appendChild(buildHighlightedFragment(item.content, query));
        cardBody.appendChild(contentElement);
    }

    const attachmentsContainer = buildAttachmentsContainer(item.attachments);

    if (attachmentsContainer) {
        cardBody.appendChild(attachmentsContainer);
    }

    cardMain.append(avatar, cardBody);

    return cardMain;
}

function shouldIgnoreCardClick(clickEvent) {
    const targetElement = clickEvent.target instanceof Element
        ? clickEvent.target
        : clickEvent.target?.parentElement;

    if (targetElement && targetElement.closest(IGNORED_CARD_CLICK_SELECTOR)) {
        return true;
    }

    const selectedText = window.getSelection()?.toString() || '';

    return selectedText.length > 0;
}

function buildResultCard(item, query, onJump) {
    const card = document.createElement('article');
    card.className = 'server-search-card';
    card.setAttribute('data-search-result-card', '');

    const jumpLink = document.createElement('a');
    jumpLink.className = 'server-search-jump';
    jumpLink.setAttribute('data-search-result-jump', '');
    jumpLink.href = safeUrl(item.jump_url);
    jumpLink.textContent = t('search.jump');
    jumpLink.addEventListener('click', (clickEvent) => {
        clickEvent.stopPropagation();
        onJump(item, clickEvent);
    });
    card.appendChild(jumpLink);

    if (item.reply_to) {
        card.appendChild(buildReplyElement(item.reply_to));
    }

    card.appendChild(buildCardMain(item, query));
    card.addEventListener('click', (clickEvent) => {
        if (! shouldIgnoreCardClick(clickEvent)) {
            onJump(item, clickEvent);
        }
    });

    return card;
}

function buildChannelGroupElement(channelName) {
    const groupSection = document.createElement('section');
    groupSection.className = 'server-search-channel-group';
    groupSection.setAttribute('data-search-channel-group', '');

    const heading = document.createElement('div');
    heading.className = 'server-search-channel-heading';

    const hashSpan = document.createElement('span');
    hashSpan.className = 'server-search-channel-hash';
    hashSpan.setAttribute('aria-hidden', 'true');
    hashSpan.textContent = '#';

    const nameSpan = document.createElement('span');
    nameSpan.className = 'server-search-channel-name';
    nameSpan.textContent = channelName || '';

    heading.append(hashSpan, nameSpan);
    groupSection.appendChild(heading);

    return groupSection;
}

function renderGroupedResults(resultsList, results, query, onJump) {
    const groups = [];
    let currentChannelId = null;
    let currentGroup = null;

    results.forEach((item) => {
        if (currentGroup === null || item.channel_id !== currentChannelId) {
            currentChannelId = item.channel_id;
            currentGroup = buildChannelGroupElement(item.channel_name);
            groups.push(currentGroup);
        }

        currentGroup.appendChild(buildResultCard(item, query, onJump));
    });

    resultsList.replaceChildren(...groups);
}

function buildPageWindow(currentPage, lastPage) {
    if (lastPage <= 1) {
        return [];
    }

    if (lastPage <= COMPACT_PAGINATION_THRESHOLD) {
        const pages = [];

        for (let pageNumber = 1; pageNumber <= lastPage; pageNumber += 1) {
            pages.push(pageNumber);
        }

        return pages;
    }

    if (currentPage <= 2) {
        return [1, 2, 3, '...', lastPage];
    }

    if (currentPage === 3) {
        return [1, 2, 3, 4, '...', lastPage];
    }

    if (currentPage >= lastPage - 1) {
        return [1, '...', lastPage - 2, lastPage - 1, lastPage];
    }

    if (currentPage === lastPage - 2) {
        return [1, '...', lastPage - 3, lastPage - 2, lastPage - 1, lastPage];
    }

    return [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', lastPage];
}

function createBoundaryNavButton({
    label,
    attributeName,
    ariaLabel,
    isDisabled,
    targetPage,
    onSelectPage
}) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'server-search-page-nav';
    button.setAttribute(attributeName, '');
    button.setAttribute('aria-label', ariaLabel);
    button.disabled = isDisabled;
    button.textContent = label;
    button.addEventListener('click', () => {
        if (! isDisabled) {
            onSelectPage(targetPage);
        }
    });

    return button;
}

function createPageButton(pageNumber, isActive, onSelectPage) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'server-search-page-btn';
    button.setAttribute('data-search-page', String(pageNumber));
    button.setAttribute('aria-label', t('search.page_aria', { page: pageNumber }));
    button.textContent = String(pageNumber);

    if (isActive) {
        button.classList.add('is-active');
        button.setAttribute('aria-current', 'page');
    }

    button.addEventListener('click', () => {
        if (! isActive) {
            onSelectPage(pageNumber);
        }
    });

    return button;
}

function buildPaginationItemNode(entry, currentPage, onSelectPage) {
    if (entry === '...') {
        const ellipsis = document.createElement('span');
        ellipsis.className = 'server-search-page-ellipsis';
        ellipsis.setAttribute('aria-hidden', 'true');
        ellipsis.textContent = '...';

        return ellipsis;
    }

    return createPageButton(entry, entry === currentPage, onSelectPage);
}

function renderPagination(paginationElement, currentPage, lastPage, onSelectPage) {
    if (! paginationElement) {
        return;
    }

    if (lastPage <= 1) {
        paginationElement.replaceChildren();
        paginationElement.classList.add('d-none');
        return;
    }

    const prevButton = createBoundaryNavButton({
        label: t('search.previous'),
        attributeName: 'data-search-page-prev',
        ariaLabel: t('search.previous_aria'),
        isDisabled: currentPage <= 1,
        targetPage: currentPage - 1,
        onSelectPage
    });

    const pageNodes = buildPageWindow(currentPage, lastPage).map((entry) => {
        return buildPaginationItemNode(entry, currentPage, onSelectPage);
    });

    const nextButton = createBoundaryNavButton({
        label: t('search.next'),
        attributeName: 'data-search-page-next',
        ariaLabel: t('search.next_aria'),
        isDisabled: currentPage >= lastPage,
        targetPage: currentPage + 1,
        onSelectPage
    });

    paginationElement.replaceChildren(prevButton, ...pageNodes, nextButton);
    paginationElement.classList.remove('d-none');
}

function querySearchElements() {
    const searchInput = document.querySelector('[data-server-search-input]');
    const panel = document.querySelector('[data-server-search-panel]');

    if (! searchInput || ! panel) {
        return null;
    }

    return {
        searchInput,
        searchIcon: document.querySelector('[data-server-search-icon]'),
        clearButton: document.querySelector('[data-server-search-clear]'),
        panel,
        countElement: document.querySelector('[data-server-search-count]'),
        resultsList: document.querySelector('[data-server-search-list]'),
        paginationElement: document.querySelector('[data-server-search-pagination]')
    };
}

function isPanelOpen(elements) {
    return ! elements.panel.classList.contains('d-none');
}

function syncSearchControls(elements) {
    const shouldShowClear = elements.searchInput.value.length > 0 || isPanelOpen(elements);

    if (elements.clearButton) {
        elements.clearButton.classList.toggle('d-none', ! shouldShowClear);
    }

    if (elements.searchIcon) {
        elements.searchIcon.classList.toggle('d-none', shouldShowClear);
    }
}

function abortActiveRequest(searchState) {
    if (searchState.activeController) {
        searchState.activeController.abort();
        searchState.activeController = null;
    }
}

function openPanel(elements) {
    elements.panel.classList.remove('d-none');
    document.body.classList.add(SEARCH_OPEN_CLASS);
    syncSearchControls(elements);
}

function closePanel(elements, searchState) {
    searchState.requestSequence += 1;
    searchState.activeQuery = '';
    abortActiveRequest(searchState);
    elements.panel.classList.add('d-none');
    document.body.classList.remove(SEARCH_OPEN_CLASS);
    syncSearchControls(elements);
}

function renderSearchState(elements, countText, messageText, isError = false) {
    if (elements.countElement) {
        elements.countElement.textContent = countText;
    }

    if (elements.resultsList) {
        const stateBox = document.createElement('div');
        stateBox.className = 'server-search-state';

        if (isError) {
            stateBox.classList.add('server-search-state-error');
        }

        stateBox.textContent = messageText;
        elements.resultsList.replaceChildren(stateBox);
    }

    if (elements.paginationElement) {
        elements.paginationElement.replaceChildren();
        elements.paginationElement.classList.add('d-none');
    }
}

function jumpToResult(elements, searchState, item, clickEvent) {
    if (typeof window.DiscordChatSwitch !== 'function') {
        return;
    }

    clickEvent.preventDefault();

    const isOverlayViewport = typeof window.matchMedia === 'function'
        && window.matchMedia(OVERLAY_MEDIA_QUERY).matches;

    if (isOverlayViewport) {
        closePanel(elements, searchState);
    }

    window.DiscordChatSwitch(
        'channel',
        item.channel_id,
        item.channel_name,
        item.jump_url,
        item.id
    );
}

function renderSearchResponse(elements, searchState, responseData, query) {
    const results = Array.isArray(responseData?.results) ? responseData.results : [];
    const total = Number(responseData?.total ?? results.length);
    const currentPage = Number(responseData?.current_page ?? 1);
    const lastPage = Number(responseData?.last_page ?? 1);

    const handleSelectPage = (targetPage) => {
        if (elements.resultsList) {
            elements.resultsList.scrollTop = 0;
        }

        runSearch(elements, searchState, searchState.activeQuery, targetPage);
    };

    if (results.length === 0) {
        renderSearchState(elements, formatResultCount(total), t('search.empty_results'));
        renderPagination(elements.paginationElement, currentPage, lastPage, handleSelectPage);
        return;
    }

    if (elements.countElement) {
        elements.countElement.textContent = formatResultCount(total);
    }

    if (elements.resultsList) {
        const handleJump = (item, clickEvent) => {
            jumpToResult(elements, searchState, item, clickEvent);
        };

        renderGroupedResults(elements.resultsList, results, query, handleJump);
    }

    renderPagination(elements.paginationElement, currentPage, lastPage, handleSelectPage);
}

function handleSearchFailure(elements, searchState, currentSequence, error) {
    if (isCanceledError(error)) {
        return;
    }

    if (currentSequence !== searchState.requestSequence || ! isPanelOpen(elements)) {
        return;
    }

    searchState.activeController = null;
    renderSearchState(elements, t('search.search_failed'), errorMessageFrom(error), true);
    showErrorToast(error);
}

async function runSearch(elements, searchState, query, page) {
    const searchUrl = elements.searchInput.getAttribute('data-search-url');

    if (! searchUrl) {
        return;
    }

    searchState.requestSequence += 1;
    const currentSequence = searchState.requestSequence;

    abortActiveRequest(searchState);
    const controller = new AbortController();
    searchState.activeController = controller;
    searchState.activeQuery = query;

    const searchingLabel = t('search.searching');
    openPanel(elements);
    renderSearchState(elements, searchingLabel, searchingLabel);

    try {
        const response = await window.axios.get(searchUrl, {
            params: { q: query, page },
            signal: controller.signal
        });

        if (currentSequence !== searchState.requestSequence || ! isPanelOpen(elements)) {
            return;
        }

        searchState.activeController = null;
        renderSearchResponse(elements, searchState, response.data, query);
    } catch (error) {
        handleSearchFailure(elements, searchState, currentSequence, error);
    }
}

function bindSearchInputEvents(elements, searchState) {
    elements.searchInput.addEventListener('input', () => {
        syncSearchControls(elements);
    });

    elements.searchInput.addEventListener('keydown', (keyEvent) => {
        if (keyEvent.isComposing) {
            return;
        }

        if (keyEvent.key === 'Enter') {
            keyEvent.preventDefault();
            const trimmedQuery = elements.searchInput.value.trim();

            if (trimmedQuery.length === 0) {
                closePanel(elements, searchState);
                return;
            }

            runSearch(elements, searchState, trimmedQuery, 1);
            return;
        }

        if (keyEvent.key === 'Escape' && isPanelOpen(elements)) {
            keyEvent.preventDefault();
            closePanel(elements, searchState);
        }
    });
}

function bindPanelAndGlobalEvents(elements, searchState) {
    if (elements.clearButton) {
        elements.clearButton.addEventListener('click', () => {
            elements.searchInput.value = '';
            closePanel(elements, searchState);
            syncSearchControls(elements);
            elements.searchInput.focus();
        });
    }

    elements.panel.addEventListener('keydown', (keyEvent) => {
        if (keyEvent.key === 'Escape' && isPanelOpen(elements)) {
            keyEvent.preventDefault();
            closePanel(elements, searchState);
            elements.searchInput.focus();
        }
    });

    window.addEventListener('discord:close-server-search', () => {
        closePanel(elements, searchState);
    });
}

function setSearchExpanded(searchElement, toggleButton, isExpanded) {
    searchElement.classList.toggle(SEARCH_EXPANDED_CLASS, isExpanded);
    toggleButton.setAttribute('aria-expanded', String(isExpanded));
}

export function initServerSearchExpand() {
    const toggleButton = document.querySelector('[data-server-search-toggle]');
    const searchElement = document.querySelector('.server-search');
    const searchInput = searchElement?.querySelector('[data-server-search-input]');

    if (! toggleButton || ! searchInput) {
        return;
    }

    toggleButton.addEventListener('click', () => {
        setSearchExpanded(searchElement, toggleButton, true);
        searchInput.focus();
    });

    searchInput.addEventListener('keydown', (keyEvent) => {
        if (keyEvent.key !== 'Escape') {
            return;
        }

        setSearchExpanded(searchElement, toggleButton, false);
        toggleButton.focus();
    });

    searchInput.addEventListener('blur', () => {
        if (searchInput.value.trim() === '') {
            setSearchExpanded(searchElement, toggleButton, false);
        }
    });
}

export function initServerSearch() {
    const elements = querySearchElements();

    if (! elements) {
        return;
    }

    const searchState = {
        requestSequence: 0,
        activeController: null,
        activeQuery: ''
    };

    bindSearchInputEvents(elements, searchState);
    bindPanelAndGlobalEvents(elements, searchState);
    syncSearchControls(elements);
}
