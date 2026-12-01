const STORAGE_KEY = 'lh-theme';
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

function storedTheme() {
    try {
        const value = localStorage.getItem(STORAGE_KEY);

        return value === 'dark' || value === 'light' ? value : null;
    } catch (error) {
        return null;
    }
}

function systemTheme() {
    return media.matches ? 'dark' : 'light';
}

function updateToggles(theme) {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const nextLabel = theme === 'dark'
            ? button.dataset.labelLight
            : button.dataset.labelDark;

        button.setAttribute('aria-pressed', String(theme === 'dark'));
        button.setAttribute('aria-label', nextLabel || '');
        button.setAttribute('title', nextLabel || '');
    });
}

export function applyTheme(theme, { persist = false } = {}) {
    root.dataset.theme = theme;
    root.style.colorScheme = theme;

    if (persist) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // Stockage indisponible (navigation privée) : le thème reste
            // appliqué pour la session en cours.
        }
    }

    updateToggles(theme);
    document.dispatchEvent(new CustomEvent('lh:themechange', { detail: { theme } }));
}

function currentTheme() {
    return root.dataset.theme === 'dark' ? 'dark' : 'light';
}

export function initTheme() {
    applyTheme(storedTheme() || systemTheme());

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        if (button.dataset.themeReady === 'true') {
            return;
        }

        button.dataset.themeReady = 'true';
        button.addEventListener('click', () => {
            applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', { persist: true });
        });
    });

    if (typeof media.addEventListener === 'function') {
        media.addEventListener('change', (event) => {
            if (!storedTheme()) {
                applyTheme(event.matches ? 'dark' : 'light');
            }
        });
    }
}

initTheme();
