const THEME_CHOICES = ['light', 'dark', 'system'];

export function resolveDarkMode(preference, systemIsDark) {
    return preference === 'dark' || (preference === 'system' && systemIsDark);
}

export function themeIndexFromPosition(clientX, left, width) {
    if (width <= 0) {
        return 0;
    }

    return Math.max(0, Math.min(2, Math.floor(((clientX - left) / width) * 3)));
}

export function setThemePreference(preference, storage, apply) {
    if (!THEME_CHOICES.includes(preference)) {
        return false;
    }

    try {
        storage.setItem('fintrack-theme', preference);
    } catch (error) {
        // Keep the in-memory theme usable when browser storage is unavailable.
    }

    apply(preference);

    return true;
}

export function initializeThemeSwitcher() {
    const api = window.FinTrackTheme;

    if (!api) {
        return;
    }

    const applyPreference = (preference) => {
        api.apply(preference, true);
        window.dispatchEvent(new CustomEvent('fintrack-theme-change', { detail: preference }));
    };

    api.set = (preference) => {
        try {
            return setThemePreference(preference, window.localStorage, applyPreference);
        } catch (error) {
            if (!THEME_CHOICES.includes(preference)) {
                return false;
            }

            applyPreference(preference);

            return true;
        }
    };

    document.querySelectorAll('[data-theme-switcher]').forEach((switcher) => {
        if (switcher.dataset.initialized) {
            return;
        }

        switcher.dataset.initialized = 'true';
        const thumb = switcher.querySelector('[data-theme-thumb]');
        const buttons = Array.from(switcher.querySelectorAll('[data-theme-choice]'));
        let dragging = false;
        let moved = false;
        let startX = 0;

        const update = (preference = api.get()) => {
            const index = THEME_CHOICES.indexOf(preference);

            if (thumb) {
                thumb.style.transform = `translateX(${Math.max(index, 0) * 100}%)`;
                thumb.setAttribute('aria-valuenow', String(Math.max(index, 0)));
                thumb.setAttribute('aria-valuetext', preference);
            }

            buttons.forEach((button) => {
                button.setAttribute('aria-pressed', String(button.dataset.themeChoice === preference));
            });
        };

        const selectFromPointer = (clientX) => {
            const bounds = switcher.getBoundingClientRect();
            const choice = THEME_CHOICES[themeIndexFromPosition(clientX, bounds.left, bounds.width)];

            if (choice !== api.get()) {
                api.set(choice);
            }
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => api.set(button.dataset.themeChoice));
        });

        switcher.addEventListener('click', (event) => {
            if (moved) {
                event.preventDefault();
                event.stopPropagation();
                moved = false;
            }
        }, true);

        switcher.addEventListener('pointerdown', (event) => {
            if (event.button !== undefined && event.button !== 0) {
                return;
            }

            dragging = true;
            moved = false;
            startX = event.clientX;
        });

        switcher.addEventListener('pointermove', (event) => {
            if (!dragging) {
                return;
            }

            moved ||= Math.abs(event.clientX - startX) > 4;

            if (moved) {
                if (!switcher.hasPointerCapture?.(event.pointerId)) {
                    switcher.setPointerCapture?.(event.pointerId);
                }

                selectFromPointer(event.clientX);
            }
        });

        switcher.addEventListener('pointerup', (event) => {
            if (!dragging) {
                return;
            }

            if (moved) {
                selectFromPointer(event.clientX);
            }

            dragging = false;
        });

        switcher.addEventListener('pointercancel', () => {
            dragging = false;
        });

        thumb?.addEventListener('keydown', (event) => {
            const index = THEME_CHOICES.indexOf(api.get());
            let nextIndex = index;

            if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
                nextIndex = Math.min(2, index + 1);
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
                nextIndex = Math.max(0, index - 1);
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = 2;
            } else {
                return;
            }

            event.preventDefault();
            api.set(THEME_CHOICES[nextIndex]);
        });

        window.addEventListener('fintrack-theme-change', (event) => update(event.detail));
        update();
    });
}
