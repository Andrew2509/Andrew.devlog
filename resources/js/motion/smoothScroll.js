import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointerDesktop, prefersReducedMotion } from './capabilities.js';

/**
 * Configures desktop smooth scrolling with Lenis synchronized to GSAP ScrollTrigger.
 * Keeps touch/mobile scrolling 100% native so touch momentum and scrollbar remain frictionless.
 */
export function initSmoothScroll() {
    gsap.registerPlugin(ScrollTrigger);

    // Respect reduced motion, never hijack touch devices, and keep native scrolling in Admin Dashboard
    if (
        prefersReducedMotion() ||
        !isFinePointerDesktop() ||
        document.body.hasAttribute('data-admin-shell')
    ) {
        return {
            lenis: null,
            destroy: () => {},
        };
    }

    const lenis = new Lenis({
        duration: 1.05,
        lerp: 0.095,
        smoothWheel: true,
        wheelMultiplier: 0.95,
        autoRaf: false,
    });

    const syncTicker = (time) => {
        lenis.raf(time * 1000);
    };

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(syncTicker);
    gsap.ticker.lagSmoothing(0);

    // Pause Lenis cleanly when modal/drawer locks body scroll
    const observer = new MutationObserver(() => {
        const locked =
            document.body.classList.contains('mobile-menu-open') ||
            document.body.classList.contains('modal-open');
        if (locked) lenis.stop();
        else lenis.start();
    });
    observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });

    // Smooth anchor navigation on same page
    const onAnchorClick = (e) => {
        const anchor = e.target.closest('a[href^="#"]');
        if (!anchor) return;
        const hash = anchor.getAttribute('href');
        if (!hash || hash === '#') return;
        const target = document.querySelector(hash);
        if (target) {
            e.preventDefault();
            lenis.scrollTo(target, { offset: -72, duration: 0.95 });
        }
    };
    document.addEventListener('click', onAnchorClick);

    return {
        lenis,
        destroy: () => {
            document.removeEventListener('click', onAnchorClick);
            observer.disconnect();
            gsap.ticker.remove(syncTicker);
            lenis.destroy();
        },
    };
}
