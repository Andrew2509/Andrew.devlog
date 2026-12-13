import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointerDesktop, prefersReducedMotion } from './capabilities.js';

/**
 * Unified GSAP + ScrollTrigger Motion Engine for Andrew.DevLog.
 * Handles:
 * - Hero cinematic entrance timeline
 * - Scroll-triggered staggers & parallax (safe visibility by default)
 * - Workflow connected SVG line & node progression
 * - 3D perspective card tilt with cursor specular glare ([data-tilt])
 * - Magnetic CTA buttons ([data-magnetic])
 * - Desktop precision cursor follower & label pills ([data-cursor])
 * - Top scroll progress laser bar & smooth page-transition veil
 */
export function initMotionSystem() {
    gsap.registerPlugin(ScrollTrigger);

    const reduced = prefersReducedMotion();
    const fineDesktop = isFinePointerDesktop();
    const cleanups = [];

    // ---------------------------------------------------------
    // 1. Scroll Progress Bar (#scroll-progress-bar)
    // ---------------------------------------------------------
    const progressBar = document.getElementById('scroll-progress-bar');
    if (progressBar && !reduced) {
        const trigger = ScrollTrigger.create({
            start: 0,
            end: 'max',
            onUpdate: (self) => {
                gsap.set(progressBar, { scaleX: self.progress });
            },
        });
        cleanups.push(() => trigger.kill());
    }

    // Skip heavy motion loops when reduced-motion is enabled
    if (reduced) {
        document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-revealed'));
        return () => cleanups.forEach((fn) => fn());
    }

    // ---------------------------------------------------------
    // 2. Hero Cinematic Entrance Timeline
    // ---------------------------------------------------------
    const navEl = document.getElementById('main-nav');
    const heroBadge = document.querySelector('[data-hero-badge]');
    const heroLines = document.querySelectorAll('[data-hero-line]');
    const heroTargets = document.querySelectorAll('[data-hero-enter]');

    if (heroBadge || heroLines.length || heroTargets.length) {
        const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });

        if (navEl) {
            tl.from(navEl, {
                opacity: 0.01,
                y: -8,
                duration: 0.42,
                clearProps: 'opacity,transform',
            }, 0);
        }

        if (heroBadge) {
            tl.from(heroBadge, {
                opacity: 0.01,
                scale: 0.92,
                y: 8,
                duration: 0.45,
                clearProps: 'opacity,transform',
            }, 0.08);
        }

        if (heroLines.length) {
            tl.from(heroLines, {
                y: 26,
                opacity: 0.01,
                filter: 'blur(4px)',
                duration: 0.62,
                stagger: 0.08,
                clearProps: 'filter,transform,opacity',
            }, 0.14);
        }

        if (heroTargets.length) {
            tl.from(heroTargets, {
                y: 18,
                opacity: 0.01,
                duration: 0.56,
                stagger: 0.07,
                clearProps: 'transform,opacity',
            }, 0.24);
        }
    }

    // ---------------------------------------------------------
    // 3. Scroll-Triggered Staggers (Safe visible-first; never leaves sections blank)
    // ---------------------------------------------------------
    document.querySelectorAll('[data-stagger-group]').forEach((group) => {
        const items = group.querySelectorAll('[data-stagger-item]');
        if (!items.length) return;

        const st = ScrollTrigger.create({
            trigger: group,
            start: 'top 88%',
            once: true,
            onEnter: () => {
                gsap.fromTo(
                    items,
                    { y: 20, scale: 0.985 },
                    {
                        y: 0,
                        scale: 1,
                        duration: 0.62,
                        stagger: 0.08,
                        ease: 'power3.out',
                        clearProps: 'transform',
                    }
                );
            },
        });
        cleanups.push(() => st.kill());
    });

    document.querySelectorAll('[data-reveal]').forEach((el) => {
        el.classList.add('is-revealed');
        const st = ScrollTrigger.create({
            trigger: el,
            start: 'top 90%',
            once: true,
            onEnter: () => {
                gsap.fromTo(
                    el,
                    { y: 18 },
                    {
                        y: 0,
                        duration: 0.55,
                        ease: 'power2.out',
                        clearProps: 'transform',
                    }
                );
            },
        });
        cleanups.push(() => st.kill());
    });

    // Subtle Scroll Parallax on Desktop
    if (fineDesktop) {
        document.querySelectorAll('[data-parallax]').forEach((el) => {
            const speed = parseFloat(el.dataset.parallax || '-24');
            const tween = gsap.to(el, {
                y: speed,
                ease: 'none',
                scrollTrigger: {
                    trigger: el.closest('section') || el,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
            cleanups.push(() => {
                tween.scrollTrigger?.kill();
                tween.kill();
            });
        });
    }

    // ---------------------------------------------------------
    // 4. Workflow Connected SVG Beam Progression
    // ---------------------------------------------------------
    const workflowBeam = document.getElementById('workflow-beam-path');
    const workflowSection = document.getElementById('proses');
    if (workflowBeam && workflowSection) {
        const length = workflowBeam.getTotalLength ? workflowBeam.getTotalLength() : 600;
        workflowBeam.style.strokeDasharray = `${length}`;
        workflowBeam.style.strokeDashoffset = `${length}`;

        const beamTween = gsap.to(workflowBeam, {
            strokeDashoffset: 0,
            duration: 1.4,
            ease: 'power2.inOut',
            scrollTrigger: {
                trigger: workflowSection,
                start: 'top 76%',
                once: true,
            },
        });
        cleanups.push(() => {
            beamTween.scrollTrigger?.kill();
            beamTween.kill();
        });
    }

    // ---------------------------------------------------------
    // 5. Desktop-Only 3D Tilt, Magnetic Buttons & Studio Cursor
    // ---------------------------------------------------------
    if (fineDesktop) {
        // 5A. 3D Perspective Tilt + Radial Glare
        document.querySelectorAll('[data-tilt]').forEach((card) => {
            const maxTilt = parseFloat(card.dataset.tiltMax || '6');
            card.style.transformStyle = 'preserve-3d';

            const onMove = (e) => {
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;
                const px = (e.clientX - rect.left) / rect.width;
                const py = (e.clientY - rect.top) / rect.height;

                const rotationY = (px - 0.5) * (maxTilt * 2);
                const rotationX = (0.5 - py) * (maxTilt * 2);

                card.style.setProperty('--glare-x', `${(px * 100).toFixed(1)}%`);
                card.style.setProperty('--glare-y', `${(py * 100).toFixed(1)}%`);
                card.style.setProperty('--glare-opacity', '1');

                gsap.to(card, {
                    transformPerspective: 1000,
                    rotationX,
                    rotationY,
                    scale: 1.012,
                    duration: 0.32,
                    ease: 'power2.out',
                    overwrite: 'auto',
                });
            };

            const onLeave = () => {
                card.style.setProperty('--glare-opacity', '0');
                gsap.to(card, {
                    rotationX: 0,
                    rotationY: 0,
                    scale: 1,
                    duration: 0.55,
                    ease: 'power3.out',
                    overwrite: 'auto',
                    clearProps: 'transform',
                });
            };

            card.addEventListener('pointermove', onMove, { passive: true });
            card.addEventListener('pointerleave', onLeave, { passive: true });
            cleanups.push(() => {
                card.removeEventListener('pointermove', onMove);
                card.removeEventListener('pointerleave', onLeave);
            });
        });

        // 5B. Magnetic CTA Pull
        document.querySelectorAll('[data-magnetic]').forEach((btn) => {
            const strength = parseFloat(btn.dataset.magneticStrength || '0.26');
            const xTo = gsap.quickTo(btn, 'x', { duration: 0.35, ease: 'power3.out' });
            const yTo = gsap.quickTo(btn, 'y', { duration: 0.35, ease: 'power3.out' });

            const onMove = (e) => {
                const rect = btn.getBoundingClientRect();
                const offsetX = Math.max(-9, Math.min(9, (e.clientX - (rect.left + rect.width / 2)) * strength));
                const offsetY = Math.max(-7, Math.min(7, (e.clientY - (rect.top + rect.height / 2)) * strength));
                xTo(offsetX);
                yTo(offsetY);
            };

            const onLeave = () => {
                gsap.to(btn, {
                    x: 0,
                    y: 0,
                    duration: 0.55,
                    ease: 'elastic.out(1, 0.45)',
                    overwrite: 'auto',
                });
            };

            btn.addEventListener('pointermove', onMove, { passive: true });
            btn.addEventListener('pointerleave', onLeave, { passive: true });
            cleanups.push(() => {
                btn.removeEventListener('pointermove', onMove);
                btn.removeEventListener('pointerleave', onLeave);
            });
        });

        // 5C. Precision Studio Cursor Follower & Pill Badges
        const cursorEl = document.getElementById('studio-cursor');
        const cursorLabel = document.getElementById('studio-cursor-label');
        if (cursorEl && cursorLabel) {
            const moveX = gsap.quickTo(cursorEl, 'x', { duration: 0.18, ease: 'power3.out' });
            const moveY = gsap.quickTo(cursorEl, 'y', { duration: 0.18, ease: 'power3.out' });
            let visible = false;

            const onDocMove = (e) => {
                if (!visible) {
                    visible = true;
                    cursorEl.classList.remove('opacity-0');
                }
                moveX(e.clientX);
                moveY(e.clientY);
            };

            const onDocOver = (e) => {
                const target = e.target.closest('[data-cursor], a, button');
                if (!target) {
                    cursorEl.classList.remove('is-active', 'has-label');
                    cursorLabel.textContent = '';
                    return;
                }
                const label = target.dataset?.cursor || '';
                cursorEl.classList.add('is-active');
                if (label) {
                    cursorLabel.textContent = label;
                    cursorEl.classList.add('has-label');
                } else {
                    cursorLabel.textContent = '';
                    cursorEl.classList.remove('has-label');
                }
            };

            const onDocLeave = () => {
                visible = false;
                cursorEl.classList.add('opacity-0');
            };

            window.addEventListener('pointermove', onDocMove, { passive: true });
            document.addEventListener('mouseover', onDocOver, { passive: true });
            document.documentElement.addEventListener('mouseleave', onDocLeave, { passive: true });

            cleanups.push(() => {
                window.removeEventListener('pointermove', onDocMove);
                document.removeEventListener('mouseover', onDocOver);
                document.documentElement.removeEventListener('mouseleave', onDocLeave);
            });
        }
    }

    // ---------------------------------------------------------
    // 6. Lightweight Page-Transition Veil
    // ---------------------------------------------------------
    const veil = document.getElementById('page-transition-veil');
    if (veil) {
        const resetVeil = () => {
            veil.classList.remove('is-leaving');
        };
        window.addEventListener('pageshow', resetVeil);

        const onLinkClick = (e) => {
            if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            const link = e.target.closest('a[href]');
            if (!link) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;

            const rawHref = link.getAttribute('href') || '';
            if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return;

            let targetUrl;
            try {
                targetUrl = new URL(link.href, window.location.href);
            } catch {
                return;
            }
            if (targetUrl.origin !== window.location.origin) return;
            if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) return;

            // Leave current route cleanly
            e.preventDefault();
            veil.classList.add('is-leaving');
            window.setTimeout(() => {
                window.location.href = targetUrl.href;
            }, 150);
        };

        document.addEventListener('click', onLinkClick);
        cleanups.push(() => {
            window.removeEventListener('pageshow', resetVeil);
            document.removeEventListener('click', onLinkClick);
        });
    }

    return () => cleanups.forEach((fn) => fn());
}
