import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

Alpine.plugin(focus);
Alpine.plugin(collapse);

/**
 * Eased (inertia) page scrolling. Skipped for users who prefer reduced motion,
 * so they keep native scrolling. Scrollable areas inside modals/menus still
 * scroll natively (allowNestedScroll); add data-lenis-prevent to opt anything else out.
 */
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    window.lenis = new Lenis({
        autoRaf: true,
        lerp: 0.06,             // lower = smoother/slower easing (was 0.1)
        wheelMultiplier: 0.9,   // slightly shorter distance per wheel notch        allowNestedScroll: true,
        anchors: { offset: -96 }, // matches the 6rem sticky-header scroll-padding
    });
}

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
        const update = () => {
            ticking = false;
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
