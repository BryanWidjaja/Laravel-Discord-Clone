const TOAST_LIFETIME_MS = 7000;
const FALLBACK_ERROR_MESSAGE = 'Something went wrong. Check your connection and try again.';

function appendToast(toastElement) {
    const stackElement = document.querySelector('[data-mention-toast-stack]');

    if (! stackElement) {
        return;
    }

    stackElement.appendChild(toastElement);

    window.setTimeout(() => {
        toastElement.remove();
    }, TOAST_LIFETIME_MS);
}

function buildToastText(headerText, bodyText, headerClass) {
    const headerElement = document.createElement('div');
    headerElement.className = `small fw-bold mb-1 ${headerClass}`;
    headerElement.textContent = headerText;

    const bodyElement = document.createElement('div');
    bodyElement.className = 'small text-light';
    bodyElement.textContent = bodyText;

    return [headerElement, bodyElement];
}

export function errorMessageFrom(error) {
    const responseData = error.response?.data;

    return responseData?.error?.message || responseData?.message || FALLBACK_ERROR_MESSAGE;
}

export function showLinkToast(headerText, bodyText, linkUrl) {
    const toastElement = document.createElement('a');
    toastElement.href = linkUrl;
    toastElement.className = 'card bg-dark border-primary text-light text-decoration-none px-3 py-2';
    toastElement.append(...buildToastText(headerText, bodyText, 'text-primary'));
    appendToast(toastElement);
}

export function showSuccessToast(message) {
    const toastElement = document.createElement('div');
    toastElement.className = 'card bg-dark border-success text-light px-3 py-2';
    toastElement.setAttribute('role', 'status');
    toastElement.textContent = message;
    appendToast(toastElement);
}

export function showErrorToast(error) {
    const toastElement = document.createElement('div');
    toastElement.className = 'card bg-dark border-danger text-light px-3 py-2';
    toastElement.setAttribute('role', 'alert');
    toastElement.append(...buildToastText('Action failed', errorMessageFrom(error), 'text-danger'));
    appendToast(toastElement);
}
