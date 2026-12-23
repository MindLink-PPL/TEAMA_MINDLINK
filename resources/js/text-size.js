const TEXT_SIZE_STORAGE_KEY = 'mindlink-text-size';
const TEXT_SIZES = ['sm', 'md', 'lg', 'xl'];
const SIZE_LABELS = {
    sm: '90%',
    md: 'A',
    lg: '112%',
    xl: '125%',
};
const SIZE_NAMES = {
    sm: 'Small (90%)',
    md: 'Default (100%)',
    lg: 'Large (112%)',
    xl: 'Extra large (125%)',
};

function getStoredTextSize() {
    try {
        const value = window.localStorage.getItem(TEXT_SIZE_STORAGE_KEY);
        return TEXT_SIZES.includes(value) ? value : 'md';
    } catch {
        return 'md';
    }
}

function saveTextSize(size) {
    try {
        if (size === 'md') {
            window.localStorage.removeItem(TEXT_SIZE_STORAGE_KEY);
        } else {
            window.localStorage.setItem(TEXT_SIZE_STORAGE_KEY, size);
        }
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
}

export function initTextSize() {
    let currentSize = getStoredTextSize();

    const syncControls = () => {
        const idx = TEXT_SIZES.indexOf(currentSize);

        document.querySelectorAll('[data-text-size-root]').forEach((root) => {
            root.dataset.textSizeValue = currentSize;

            const decBtn = root.querySelector('[data-text-size-decrease]');
            const resetBtn = root.querySelector('[data-text-size-reset]');
            const incBtn = root.querySelector('[data-text-size-increase]');

            if (decBtn) {
                decBtn.disabled = idx <= 0;
            }
            if (incBtn) {
                incBtn.disabled = idx >= TEXT_SIZES.length - 1;
            }
            if (resetBtn) {
                resetBtn.textContent = SIZE_LABELS[currentSize];
                resetBtn.setAttribute(
                    'title',
                    currentSize === 'md'
                        ? 'Text size: Default (100%)'
                        : `Text size: ${SIZE_NAMES[currentSize]} — click to reset to 100%`
                );
                resetBtn.setAttribute(
                    'aria-label',
                    currentSize === 'md'
                        ? 'Text size is default 100%'
                        : `Reset text size from ${SIZE_NAMES[currentSize]} to default`
                );
            }
        });
    };

    const applyTextSize = (size, { persist = false } = {}) => {
        const resolved = TEXT_SIZES.includes(size) ? size : 'md';
        currentSize = resolved;

        const root = document.documentElement;
        if (resolved === 'md') {
            delete root.dataset.textSize;
        } else {
            root.dataset.textSize = resolved;
        }

        if (persist) {
            saveTextSize(resolved);
        }

        syncControls();
        window.dispatchEvent(new CustomEvent('mindlink-text-size-change', { detail: { size: resolved } }));
        return resolved;
    };

    const decrease = () => {
        const idx = TEXT_SIZES.indexOf(currentSize);
        if (idx > 0) {
            return applyTextSize(TEXT_SIZES[idx - 1], { persist: true });
        }
        return currentSize;
    };

    const increase = () => {
        const idx = TEXT_SIZES.indexOf(currentSize);
        if (idx < TEXT_SIZES.length - 1) {
            return applyTextSize(TEXT_SIZES[idx + 1], { persist: true });
        }
        return currentSize;
    };

    const reset = () => applyTextSize('md', { persist: true });

    applyTextSize(currentSize);

    document.addEventListener('DOMContentLoaded', syncControls);

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-text-size-decrease]')) {
            decrease();
            return;
        }
        if (event.target.closest('[data-text-size-increase]')) {
            increase();
            return;
        }
        if (event.target.closest('[data-text-size-reset]')) {
            reset();
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === TEXT_SIZE_STORAGE_KEY) {
            applyTextSize(event.newValue || 'md');
        }
    });

    window.mindlinkTextSize = {
        get: () => currentSize,
        set: (size) => applyTextSize(size, { persist: true }),
        increase,
        decrease,
        reset,
    };
}
