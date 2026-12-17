import { t } from './i18n';

function calculatePasswordStrength(password) {
    const lengthScore = Math.min(password.length * 4, 40);
    let totalScore = lengthScore;

    if (/[A-Z]/.test(password)) {
        totalScore += 15;
    }

    if (/[a-z]/.test(password)) {
        totalScore += 10;
    }

    if (/[0-9]/.test(password)) {
        totalScore += 15;
    }

    if (/[^A-Za-z0-9]/.test(password)) {
        totalScore += 20;
    }

    return Math.min(100, totalScore);
}

const STRONG_SCORE = 80;
const FAIR_SCORE = 50;

function strengthColorFor(score) {
    if (score >= STRONG_SCORE) {
        return 'var(--discord-green)';
    }

    if (score >= FAIR_SCORE) {
        return 'var(--discord-yellow)';
    }

    return 'var(--discord-text-critical)';
}

export function initAuthPage() {
    const toggleButtons = document.querySelectorAll('[data-password-toggle]');

    toggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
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
        });
    });

    const passwordInput = document.querySelector('[data-strength-input]');
    const strengthFill = document.querySelector('[data-strength-fill]');
    const strengthLabel = document.querySelector('[data-strength-label]');

    if (passwordInput && strengthFill) {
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

    document.querySelectorAll('form[data-locale-auto-submit]').forEach((localeForm) => {
        localeForm.addEventListener('change', () => {
            localeForm.submit();
        });
    });
}
