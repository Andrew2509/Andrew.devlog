import { isFinePointerDesktop, prefersReducedMotion } from './capabilities.js';
import { mountHeroGlobeCanvas } from './heroGlobeCanvas.js';

/**
 * Layered 3D Hero Visual Motion Controller for Andrew.DevLog.
 * - Floating & glow breathing animations run on zero-JS GPU CSS keyframes across all devices
 * - Digital Globe Canvas runs natively with zero GSAP dependency on mobile/touch devices
 * - Desktop-only mouse 3D tilt parallax & scroll depth dynamically import GSAP
 */
export function initHeroVisual() {
    const stage = document.getElementById('hero-visual-stage');
    if (!stage) return () => {};

    const reduced = prefersReducedMotion();
    const fineDesktop = isFinePointerDesktop();
    const heroSection = document.getElementById('hero-section') || stage;

    const ambientLayer = stage.querySelector('[data-hero-ambient]');
    const globeCanvas = stage.querySelector('#hero-globe-canvas');
    const globeParallax = stage.querySelector('[data-hero-globe-parallax]');
    const laptopParallax = stage.querySelector('[data-hero-laptop-parallax]');
    const laptopShadow = stage.querySelector('[data-hero-laptop-shadow]');
    const particlesLayer = stage.querySelector('[data-hero-particles]');
    const orbitLayer = stage.querySelector('[data-hero-orbit]');
    const orbitFlare = stage.querySelector('[data-hero-orbit-flare]');

    // Always mount the live Digital Globe Canvas (draws crisp static frame in reduced-motion mode)
    const cleanupGlobeCanvas = mountHeroGlobeCanvas(globeCanvas);

    if (reduced) {
        if (orbitFlare) orbitFlare.style.display = 'none';
        return () => cleanupGlobeCanvas();
    }

    const cleanups = [cleanupGlobeCanvas];
    let disposed = false;

    // Desktop-only layered mouse parallax & subtle scroll depth (lazy-loaded GSAP)
    if (fineDesktop) {
        Promise.all([import('gsap'), import('gsap/ScrollTrigger')])
            .then(([{ default: gsap }, { ScrollTrigger }]) => {
                if (disposed) return;
                gsap.registerPlugin(ScrollTrigger);

                if (laptopParallax) {
                    gsap.set(laptopParallax, {
                        transformPerspective: 1200,
                        transformStyle: 'preserve-3d',
                        rotationX: 0,
                        rotationY: 0,
                    });
                }

                const ambientX = ambientLayer ? gsap.quickTo(ambientLayer, 'x', { duration: 0.9, ease: 'power3.out' }) : null;
                const ambientY = ambientLayer ? gsap.quickTo(ambientLayer, 'y', { duration: 0.9, ease: 'power3.out' }) : null;

                const globeX = globeParallax ? gsap.quickTo(globeParallax, 'x', { duration: 0.85, ease: 'power3.out' }) : null;
                const globeY = globeParallax ? gsap.quickTo(globeParallax, 'y', { duration: 0.85, ease: 'power3.out' }) : null;

                const laptopX = laptopParallax ? gsap.quickTo(laptopParallax, 'x', { duration: 0.65, ease: 'power3.out' }) : null;
                const laptopY = laptopParallax ? gsap.quickTo(laptopParallax, 'y', { duration: 0.65, ease: 'power3.out' }) : null;
                const laptopRotY = laptopParallax ? gsap.quickTo(laptopParallax, 'rotationY', { duration: 0.7, ease: 'power3.out' }) : null;
                const laptopRotX = laptopParallax ? gsap.quickTo(laptopParallax, 'rotationX', { duration: 0.7, ease: 'power3.out' }) : null;

                const shadowX = laptopShadow ? gsap.quickTo(laptopShadow, 'x', { duration: 0.65, ease: 'power3.out' }) : null;

                const particlesX = particlesLayer ? gsap.quickTo(particlesLayer, 'x', { duration: 0.75, ease: 'power3.out' }) : null;
                const particlesY = particlesLayer ? gsap.quickTo(particlesLayer, 'y', { duration: 0.75, ease: 'power3.out' }) : null;

                const orbitX = orbitLayer ? gsap.quickTo(orbitLayer, 'x', { duration: 0.75, ease: 'power3.out' }) : null;
                const orbitY = orbitLayer ? gsap.quickTo(orbitLayer, 'y', { duration: 0.75, ease: 'power3.out' }) : null;

                const onPointerMove = (e) => {
                    const rect = heroSection.getBoundingClientRect();
                    if (!rect.width || !rect.height) return;
                    const nx = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width) * 2 - 1));
                    const ny = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height) * 2 - 1));

                    ambientX?.(nx * -8);
                    ambientY?.(ny * -6);
                    globeX?.(nx * -12);
                    globeY?.(ny * -9);
                    laptopX?.(nx * 18);
                    laptopY?.(ny * 11);
                    laptopRotY?.(nx * 3.2);
                    laptopRotX?.(ny * -2.2);
                    shadowX?.(nx * 14);
                    particlesX?.(nx * 24);
                    particlesY?.(ny * 15);
                    orbitX?.(nx * 14);
                    orbitY?.(ny * 9);
                };

                const onPointerLeave = () => {
                    ambientX?.(0);
                    ambientY?.(0);
                    globeX?.(0);
                    globeY?.(0);
                    laptopX?.(0);
                    laptopY?.(0);
                    laptopRotY?.(0);
                    laptopRotX?.(0);
                    shadowX?.(0);
                    particlesX?.(0);
                    particlesY?.(0);
                    orbitX?.(0);
                    orbitY?.(0);
                };

                heroSection.addEventListener('pointermove', onPointerMove, { passive: true });
                heroSection.addEventListener('pointerleave', onPointerLeave, { passive: true });

                cleanups.push(() => {
                    heroSection.removeEventListener('pointermove', onPointerMove);
                    heroSection.removeEventListener('pointerleave', onPointerLeave);
                });

                const scrollTl = gsap.timeline({
                    scrollTrigger: {
                        trigger: heroSection,
                        start: 'top top',
                        end: 'bottom top',
                        scrub: 0.7,
                    },
                });

                if (globeParallax) {
                    scrollTl.to(globeParallax, { yPercent: -6, ease: 'none' }, 0);
                }
                if (laptopParallax) {
                    scrollTl.to(laptopParallax, { yPercent: 5, ease: 'none' }, 0);
                }

                cleanups.push(() => {
                    scrollTl.scrollTrigger?.kill();
                    scrollTl.kill();
                });
            })
            .catch(() => {});
    }

    stage.dataset.heroVisualReady = 'true';

    return () => {
        disposed = true;
        cleanups.forEach((fn) => {
            try {
                fn();
            } catch {
                // ignore cleanup errors
            }
        });
    };
}
