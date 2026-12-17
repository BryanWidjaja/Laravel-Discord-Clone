const I18N_SCRIPT_ID = 'app-i18n';
const DEFAULT_CONFIG = { locale: 'en', intlLocale: 'en-US', messages: {} };

let cachedConfig = null;

function loadConfig() {
    if (cachedConfig === null) {
        const scriptElement = document.getElementById(I18N_SCRIPT_ID);
        cachedConfig = { ...DEFAULT_CONFIG, ...JSON.parse(scriptElement?.textContent || '{}') };
    }

    return cachedConfig;
}

function lookupMessage(messages, key) {
    const message = key.split('.').reduce((current, segment) => current?.[segment], messages);

    return typeof message === 'string' ? message : null;
}

export function getLocale() {
    return loadConfig().locale;
}

export function getIntlLocale() {
    return loadConfig().intlLocale;
}

export function t(key, replacements = {}) {
    const template = lookupMessage(loadConfig().messages, key);

    if (template === null) {
        return key;
    }

    let resolved = template;

    for (const [placeholder, value] of Object.entries(replacements)) {
        resolved = resolved.replaceAll(`:${placeholder}`, String(value));
    }

    return resolved;
}
