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

/**
 * Mobile navigation + scroll-spy: `active` holds the id of the home-page
 * section currently in view (about / plans / compliance / contact), or ''.
 */
Alpine.data('siteNav', (sectionIds = []) => ({
    open: false,
    active: '',
    init() {
        const sections = sectionIds.map((id) => document.getElementById(id)).filter(Boolean);
        if (!sections.length) return; // not on the home page

        let ticking = false;

        // When a link to a section is clicked, underline that section straight away
        // and hold it while the page scrolls there. Otherwise the highlight would
        // pass through the sections in between, and a section near the bottom of
        // the page (which can't scroll up to the header) would never be picked.
        let locked = '';
        let unlockTimer = null;
        const lockTo = (id) => {
            locked = id;
            this.active = id;
            clearTimeout(unlockTimer);
            unlockTimer = setTimeout(() => (locked = ''), 1000); // released early once scrolling stops
        };
        document.addEventListener('click', (e) => {
            const a = e.target.closest('a[href*="#"]');
            if (!a || a.pathname !== location.pathname || a.origin !== location.origin) return;
            const id = decodeURIComponent(a.hash.slice(1));
            if (sectionIds.includes(id)) lockTo(id);
        });
        const initial = decodeURIComponent(location.hash.slice(1));
        if (sectionIds.includes(initial)) lockTo(initial);

        const update = () => {
            ticking = false;
            if (locked) {
                this.active = locked;
                return;
            }
            const line = 120; // just below the sticky header
            const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
            let current = '';
            let best = -Infinity;
            for (const el of sections) {
                const top = el.getBoundingClientRect().top;
                if (top <= line && top > best) {
                    best = top;
                    current = el.id;
                }
            }
            if (atBottom) {
                // Short last section may never reach the line: pick the lowest one on the page.
                current = sections.reduce((a, b) => (b.offsetTop > a.offsetTop ? b : a)).id;
            }
            this.active = current;
        };
        const onScroll = () => {
            if (locked) {
                // Keep the clicked section until the scroll has been still for 150ms.
                clearTimeout(unlockTimer);
                unlockTimer = setTimeout(() => (locked = ''), 150);
                return;
            }
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        update();
    },
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

window.Alpine = Alpine;
Alpine.start();
