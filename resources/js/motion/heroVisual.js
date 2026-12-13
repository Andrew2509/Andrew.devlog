import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { isFinePointerDesktop, prefersReducedMotion } from './capabilities.js';
import { mountHeroGlobeCanvas } from './heroGlobeCanvas.js';

/**
 * Layered GSAP 3D Hero Visual Motion Controller for Andrew.DevLog.
 * Drives independent floating physics, gentle rotation, ambient glow breathing,
 * smooth entrance choreography, and layered desktop mouse & scroll parallax
 * across the Transparent Digital Globe (Back) and 3D Laptop (Foreground).
 */
export function initHeroVisual() {
    const stage = document.getElementById('hero-visual-stage');
    if (!stage) return () => {};

    const reduced = prefersReducedMotion();
    const fineDesktop = isFinePointerDesktop();
    const heroSection = document.getElementById('hero-section') || stage;

    const ambientLayer = stage.querySelector('[data-hero-ambient]');
    const glowPulse = stage.querySelector('[data-hero-glow-pulse]');
    const globeCanvas = stage.querySelector('#hero-globe-canvas');
    const globeParallax = stage.querySelector('[data-hero-globe-parallax]');
    const globeFloat = stage.querySelector('[data-hero-globe-float]');
    const laptopParallax = stage.querySelector('[data-hero-laptop-parallax]');
    const laptopFloat = stage.querySelector('[data-hero-laptop-float]');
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

    gsap.registerPlugin(ScrollTrigger);
    const cleanups = [cleanupGlobeCanvas];

    // ---------------------------------------------------------
    // 1. Combined Scene Smooth Entrance Choreography
    // ---------------------------------------------------------
    const introTl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (ambientLayer) {
        introTl.from(
            ambientLayer,
            {
                opacity: 0.01,
                scale: 0.88,
                duration: 0.95,
                clearProps: 'opacity,transform',
            },
            0.05
        );
    }

    if (globeParallax) {
        introTl.from(
            globeParallax,
            {
                opacity: 0.01,
                scale: 0.91,
                y: 18,
                duration: 0.95,
                clearProps: 'opacity,scale',
            },
            0.12
        );
    }

    if (laptopParallax) {
        introTl.from(
            laptopParallax,
            {
                opacity: 0.01,
                scale: 0.93,
                y: 26,
                duration: 0.92,
                clearProps: 'opacity,scale',
            },
            0.22
        );
    }

    if (laptopShadow) {
        introTl.from(
            laptopShadow,
            {
                opacity: 0,
                scaleX: 0.78,
                duration: 0.85,
                clearProps: 'opacity',
            },
            0.28
        );
    }

    if (orbitLayer) {
        introTl.from(
            orbitLayer,
            {
                opacity: 0,
                scale: 0.95,
                duration: 0.85,
                clearProps: 'opacity,scale',
            },
            0.34
        );
    }

    if (particlesLayer) {
        introTl.from(
            particlesLayer,
            {
                opacity: 0,
                duration: 0.9,
                clearProps: 'opacity',
            },
            0.38
        );
    }

    cleanups.push(() => introTl.kill());

    // ---------------------------------------------------------
    // 2. Digital Globe: Smooth Float + Gentle Ambient Glow
    //    (Real 3D spherical rotation is rendered directly by heroGlobeCanvas.js)
    // ---------------------------------------------------------
    if (globeFloat) {
        const globeFloatTween = gsap.to(globeFloat, {
            y: -11,
            duration: 5.8,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
        });

        cleanups.push(() => {
            globeFloatTween.kill();
        });
    }

    if (glowPulse) {
        const glowTween = gsap.to(glowPulse, {
            scale: 1.07,
            opacity: 0.92,
            duration: 4.8,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
        });
        cleanups.push(() => glowTween.kill());
    }

    // ---------------------------------------------------------
    // 3. Laptop 3D: Independent Foreground Float + Synced Shadow
    // ---------------------------------------------------------
    if (laptopFloat) {
        const laptopFloatTween = gsap.to(laptopFloat, {
            y: -10,
            duration: 4.2,
            delay: 0.35,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
        });
        cleanups.push(() => laptopFloatTween.kill());
    }

    if (laptopShadow) {
        const shadowTween = gsap.to(laptopShadow, {
            scaleX: 0.91,
            scaleY: 0.88,
            opacity: 0.48,
            duration: 4.2,
            delay: 0.35,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
        });
        cleanups.push(() => shadowTween.kill());
    }

    // ---------------------------------------------------------
    // 4. Desktop Layered Mouse Parallax & Subtle Scroll Depth
    // ---------------------------------------------------------
    if (fineDesktop) {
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

            // Back-to-front layered parallax separation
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

        // Subtle layered scroll depth separation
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
    }

    stage.dataset.heroVisualReady = 'true';

    return () => {
        cleanups.forEach((fn) => {
            try {
                fn();
            } catch {
                // ignore cleanup errors
            }
        });
    };
}
