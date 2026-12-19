import Alpine from 'alpinejs';
import { initializeTransactionCalculators } from './transaction-calculator.js';
import { initializeThemeSwitcher } from './theme-switcher.js';

window.Alpine = Alpine;

initializeTransactionCalculators();
initializeThemeSwitcher();

// Global sidebar state management
document.addEventListener('alpine:init', () => {
    Alpine.store('sidebar', {
        collapsed: JSON.parse(localStorage.getItem('fintrack-sidebar-collapsed') || 'false'),

        init() {
            this.applyWidth();
        },

        toggle() {
            this.collapsed = !this.collapsed;
            this.persist();
            this.applyWidth();
        },

        collapse() {
            this.collapsed = true;
            this.persist();
            this.applyWidth();
        },

        expand() {
            this.collapsed = false;
            this.persist();
            this.applyWidth();
        },

        persist() {
            localStorage.setItem('fintrack-sidebar-collapsed', JSON.stringify(this.collapsed));
        },

        applyWidth() {
            document.documentElement.style.setProperty('--sidebar-width', this.collapsed ? '4.5rem' : '15rem');
        }
    });

    // Global drawer store
    Alpine.store('drawer', {
        open: false,

        open() {
            this.open = true;
            document.body.classList.add('overflow-y-hidden', 'drawer-open');
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-y-hidden', 'drawer-open');
        },

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.open();
            }
        }
    });
});

// Initialize sidebar width on page load
document.addEventListener('DOMContentLoaded', () => {
    const collapsed = JSON.parse(localStorage.getItem('fintrack-sidebar-collapsed') || 'false');
    document.documentElement.style.setProperty('--sidebar-width', collapsed ? '4.5rem' : '15rem');
});

// Page transition helper - robust version with fallback
window.FinTrackPageTransition = {
    init() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.animateIn());
        } else {
            this.animateIn();
        }
    },

    animateIn() {
        const main = document.querySelector('main');
        if (!main) return;

        // Check if reduced motion is preferred
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion) {
            main.style.opacity = '1';
            main.style.transform = 'none';
            return;
        }

        // Set initial state
        main.style.opacity = '0';
        main.style.transform = 'translateY(4px)';
        main.style.willChange = 'opacity, transform';

        // Use requestAnimationFrame for smooth animation
        requestAnimationFrame(() => {
            // Force reflow
            main.offsetHeight;

            // Apply transition and animate in
            main.style.transition = 'opacity 200ms ease-out, transform 200ms ease-out';
            main.style.opacity = '1';
            main.style.transform = 'translateY(0)';

            // Fallback: ensure content is visible even if transition fails
            setTimeout(() => {
                if (main.style.opacity !== '1') {
                    main.style.opacity = '1';
                    main.style.transform = 'none';
                    main.style.transition = '';
                }
                main.style.willChange = 'auto';
            }, 500);
        });
    }
};

// Initialize page transitions
if (window.matchMedia('(prefers-reduced-motion: reduce)').matches === false) {
    window.FinTrackPageTransition.init();
}

Alpine.start();
