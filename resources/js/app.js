import './bootstrap';

import Alpine from 'alpinejs';
import { initTTS } from './tts';
import { initTextSize } from './text-size';

const THEME_STORAGE_KEY = 'mindlink-theme';

function getStoredTheme() {
    try {
        const value = window.localStorage.getItem(THEME_STORAGE_KEY);
        return value === 'dark' || value === 'light' ? value : null;
    } catch {
        return null;
    }
}

function getPreferredTheme() {
    return getStoredTheme() || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
}

function syncThemeButtons(theme) {
    const isDark = theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        button.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    });
}

function applyTheme(theme, { persist = false, animate = false } = {}) {
    const resolved = theme === 'dark' ? 'dark' : 'light';
    const root = document.documentElement;

    if (animate) {
        root.classList.add('theme-transition');
        window.setTimeout(() => root.classList.remove('theme-transition'), 220);
    }

    root.classList.toggle('dark', resolved === 'dark');
    root.dataset.theme = resolved;

    if (persist) {
        try {
            window.localStorage.setItem(THEME_STORAGE_KEY, resolved);
        } catch {
            // Ignore storage errors in restricted browsing contexts.
        }
    }

    syncThemeButtons(resolved);
    window.dispatchEvent(new CustomEvent('mindlink-theme-change', { detail: { theme: resolved } }));
    return resolved;
}

window.mindlinkTheme = {
    get: () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light'),
    set: (theme) => applyTheme(theme, { persist: true, animate: true }),
    toggle: () => applyTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark', { persist: true, animate: true }),
};

applyTheme(getPreferredTheme());

document.addEventListener('DOMContentLoaded', () => {
    syncThemeButtons(window.mindlinkTheme.get());
});

document.addEventListener('click', (event) => {
    const toggleButton = event.target.closest('[data-theme-toggle]');
    if (!toggleButton) {
        return;
    }
    window.mindlinkTheme.toggle();
});

window.addEventListener('storage', (event) => {
    if (event.key === THEME_STORAGE_KEY && (event.newValue === 'dark' || event.newValue === 'light')) {
        applyTheme(event.newValue);
    }
});

const colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');
if (colorSchemeQuery && typeof colorSchemeQuery.addEventListener === 'function') {
    colorSchemeQuery.addEventListener('change', (event) => {
        if (!getStoredTheme()) {
            applyTheme(event.matches ? 'dark' : 'light');
        }
    });
}

initTTS();
initTextSize();

window.Alpine = Alpine;

Alpine.start();
