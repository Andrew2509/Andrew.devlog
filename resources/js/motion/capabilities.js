/**
 * Motion & WebGL environment capability helpers.
 * Ensures heavy effects respect accessibility preferences, touch hardware,
 * and WebGL support without throwing or degrading layout stability.
 */

let cachedWebGLSupport = null;

export function prefersReducedMotion() {
    if (typeof window === 'undefined' || !window.matchMedia) return false;
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function isFinePointerDesktop() {
    if (typeof window === 'undefined' || !window.matchMedia) return false;
    return window.matchMedia('(hover: hover) and (pointer: fine)').matches && window.innerWidth >= 1024;
}

export function isCompactViewport() {
    if (typeof window === 'undefined') return false;
    return window.innerWidth < 768;
}

export function isLowPowerDevice() {
    if (typeof navigator === 'undefined') return false;
    const cores = navigator.hardwareConcurrency || 4;
    const memory = navigator.deviceMemory || 4;
    return cores <= 2 || memory <= 2;
}

export function supportsWebGL() {
    if (cachedWebGLSupport !== null) return cachedWebGLSupport;
    if (typeof document === 'undefined') {
        cachedWebGLSupport = false;
        return false;
    }

    try {
        const probe = document.createElement('canvas');
        const gl =
            probe.getContext('webgl2', { powerPreference: 'high-performance' }) ||
            probe.getContext('webgl') ||
            probe.getContext('experimental-webgl');

        cachedWebGLSupport = Boolean(gl);

        if (gl) {
            const loseContext = gl.getExtension('WEBGL_lose_context');
            if (loseContext) loseContext.loseContext();
        }
    } catch {
        cachedWebGLSupport = false;
    }

    return cachedWebGLSupport;
}
