import { t } from './i18n';

const STRONG_SCORE = 80;
const FAIR_SCORE = 50;
const MAX_SCORE = 100;
const LENGTH_SCORE_PER_CHARACTER = 4;
const MAX_LENGTH_SCORE = 40;
const UPPERCASE_SCORE = 15;
const LOWERCASE_SCORE = 10;
const DIGIT_SCORE = 15;
const SYMBOL_SCORE = 20;

function calculatePasswordStrength(password) {
    let totalScore = Math.min(password.length * LENGTH_SCORE_PER_CHARACTER, MAX_LENGTH_SCORE);

    if (/[A-Z]/.test(password)) {
        totalScore += UPPERCASE_SCORE;
    }

    if (/[a-z]/.test(password)) {
        totalScore += LOWERCASE_SCORE;
    }

    if (/[0-9]/.test(password)) {
        totalScore += DIGIT_SCORE;
    }

    if (/[^A-Za-z0-9]/.test(password)) {
        totalScore += SYMBOL_SCORE;
    }

    return Math.min(MAX_SCORE, totalScore);
}

function strengthColorFor(score) {
    if (score >= STRONG_SCORE) {
        return 'var(--discord-green)';
    }

    if (score >= FAIR_SCORE) {
        return 'var(--discord-yellow)';
    }

    return 'var(--discord-text-critical)';
}

function togglePasswordVisibility(button) {
    const targetId = button.getAttribute('data-password-toggle');

    if (! targetId) {
        return;
    }

    const inputElement = document.getElementById(targetId);

    if (! inputElement) {
        return;
    }

    const isHidden = inputElement.type === 'password';

    inputElement.type = isHidden ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(isHidden));
    button.setAttribute('aria-label', isHidden ? t('auth.hide_password') : t('auth.show_password'));
}

function initPasswordToggles() {
    const toggleButtons = document.querySelectorAll('[data-password-toggle]');

    toggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            togglePasswordVisibility(button);
        });
    });
}

function initPasswordStrength() {
    const passwordInput = document.querySelector('[data-strength-input]');
    const strengthFill = document.querySelector('[data-strength-fill]');
    const strengthLabel = document.querySelector('[data-strength-label]');

    if (! passwordInput || ! strengthFill) {
        return;
    }

    const updateStrength = () => {
        const score = calculatePasswordStrength(passwordInput.value);
        strengthFill.style.width = `${score}%`;
        strengthFill.style.backgroundColor = strengthColorFor(score);

        if (strengthLabel) {
            strengthLabel.textContent = t('auth.password_strength', { score });
        }
    };

    passwordInput.addEventListener('input', updateStrength);
    updateStrength();
}

function initLocaleAutoSubmit() {
    document.querySelectorAll('form[data-locale-auto-submit]').forEach((localeForm) => {
        localeForm.addEventListener('change', () => {
            localeForm.submit();
        });
    });
}

export function initAuthPage() {
    initPasswordToggles();
    initPasswordStrength();
    initLocaleAutoSubmit();
}
