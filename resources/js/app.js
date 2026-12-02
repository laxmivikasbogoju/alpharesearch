import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';

Alpine.plugin(focus);
Alpine.plugin(collapse);

/**
 * Investor disclaimer gate. The modal is rendered server-side (visible without JS);
 * with JS we submit via fetch and close it without a page reload.
 */
Alpine.data('disclaimerGate', (initiallyOpen = true) => ({
    open: initiallyOpen,
    submitting: false,
    async acknowledge(event) {
        this.submitting = true;
        try {
            const form = event.target;
            const res = await window.axios.post(form.action, new FormData(form), {
                headers: { Accept: 'application/json' },
            });
            if (res.status >= 200 && res.status < 300) {
                this.open = false;
                return;
            }
        } catch (e) {
            // Fall back to a normal form post.
        }
        event.target.submit();
    },
}));

/** Accessible accordion item: <div x-data="accordion(false)"> */
Alpine.data('accordion', (initiallyOpen = false) => ({
    expanded: initiallyOpen,
    toggle() {
        this.expanded = !this.expanded;
    },
}));

/** Mobile navigation */
Alpine.data('siteNav', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

window.Alpine = Alpine;
Alpine.start();
