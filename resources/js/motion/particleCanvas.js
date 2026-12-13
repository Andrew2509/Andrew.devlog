import { isCompactViewport, prefersReducedMotion } from './capabilities.js';

/**
 * Lightweight Canvas 2D procedural motion graphics:
 * 1. [data-canvas-particles]: Constellation particle network + cursor link highlight (for dark obsidian CTA / panels)
 * 2. [data-canvas-waves]: Soft harmonic digital waves (for light section depth without clutter)
 */
export function initAmbientCanvases() {
    if (prefersReducedMotion()) return () => {};

    const cleanups = [];
    const compact = isCompactViewport();

    // ---------------------------------------------------------
    // 1. Dark Particle Network Canvases ([data-canvas-particles])
    // ---------------------------------------------------------
    document.querySelectorAll('canvas[data-canvas-particles]').forEach((canvas) => {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const host = canvas.parentElement;
        const count = compact ? 22 : parseInt(canvas.dataset.particleCount || '44', 10);
        const accentHex = canvas.dataset.accent || '59, 130, 246';
        let width = 0;
        let height = 0;
        let dpr = Math.min(window.devicePixelRatio || 1, 2);
        let pointer = { x: -9999, y: -9999, active: false };
        let visible = false;
        let rafId = null;

        const nodes = Array.from({ length: count }, () => ({
            x: Math.random(),
            y: Math.random(),
            vx: (Math.random() - 0.5) * 0.00045,
            vy: (Math.random() - 0.5) * 0.00045,
            r: 1.2 + Math.random() * 1.4,
        }));

        const resize = () => {
            const rect = host.getBoundingClientRect();
            width = Math.max(rect.width, 280);
            height = Math.max(rect.height, 180);
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };

        const ro = new ResizeObserver(resize);
        ro.observe(host);
        resize();

        const onPointerMove = (e) => {
            const rect = host.getBoundingClientRect();
            pointer.x = e.clientX - rect.left;
            pointer.y = e.clientY - rect.top;
            pointer.active = true;
        };
        const onPointerLeave = () => {
            pointer.active = false;
        };
        host.addEventListener('pointermove', onPointerMove, { passive: true });
        host.addEventListener('pointerleave', onPointerLeave, { passive: true });

        const tick = () => {
            if (!visible || document.hidden) {
                rafId = null;
                return;
            }

            ctx.clearRect(0, 0, width, height);

            // Update positions
            for (let i = 0; i < nodes.length; i++) {
                const n = nodes[i];
                n.x += n.vx;
                n.y += n.vy;
                if (n.x < 0 || n.x > 1) n.vx *= -1;
                if (n.y < 0 || n.y > 1) n.vy *= -1;
            }

            // Connect nearby particles
            const maxDist = compact ? 95 : 135;
            for (let i = 0; i < nodes.length; i++) {
                const ax = nodes[i].x * width;
                const ay = nodes[i].y * height;

                if (pointer.active) {
                    const pd = Math.hypot(ax - pointer.x, ay - pointer.y);
                    if (pd < 160) {
                        ctx.strokeStyle = `rgba(${accentHex}, ${(1 - pd / 160) * 0.42})`;
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(ax, ay);
                        ctx.lineTo(pointer.x, pointer.y);
                        ctx.stroke();
                    }
                }

                for (let j = i + 1; j < nodes.length; j++) {
                    const bx = nodes[j].x * width;
                    const by = nodes[j].y * height;
                    const dist = Math.hypot(ax - bx, ay - by);
                    if (dist < maxDist) {
                        ctx.strokeStyle = `rgba(${accentHex}, ${(1 - dist / maxDist) * 0.22})`;
                        ctx.lineWidth = 0.8;
                        ctx.beginPath();
                        ctx.moveTo(ax, ay);
                        ctx.lineTo(bx, by);
                        ctx.stroke();
                    }
                }

                ctx.fillStyle = `rgba(${accentHex}, 0.68)`;
                ctx.beginPath();
                ctx.arc(ax, ay, nodes[i].r, 0, Math.PI * 2);
                ctx.fill();
            }

            rafId = requestAnimationFrame(tick);
        };

        const io = new IntersectionObserver(
            (entries) => {
                visible = entries[0]?.isIntersecting ?? false;
                if (visible && !rafId && !document.hidden) {
                    rafId = requestAnimationFrame(tick);
                }
            },
            { threshold: 0.05 }
        );
        io.observe(host);

        cleanups.push(() => {
            if (rafId) cancelAnimationFrame(rafId);
            ro.disconnect();
            io.disconnect();
            host.removeEventListener('pointermove', onPointerMove);
            host.removeEventListener('pointerleave', onPointerLeave);
        });
    });

    // ---------------------------------------------------------
    // 2. Digital Harmonic Wave Canvases ([data-canvas-waves])
    // ---------------------------------------------------------
    document.querySelectorAll('canvas[data-canvas-waves]').forEach((canvas) => {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        const host = canvas.parentElement;
        let width = 0;
        let height = 0;
        let phase = 0;
        let visible = false;
        let rafId = null;

        const resize = () => {
            const rect = host.getBoundingClientRect();
            width = Math.max(rect.width, 280);
            height = Math.max(rect.height, 140);
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            canvas.style.width = `${width}px`;
            canvas.style.height = `${height}px`;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };

        const ro = new ResizeObserver(resize);
        ro.observe(host);
        resize();

        const waves = [
            { amp: 14, freq: 0.0045, speed: 0.015, yRatio: 0.42, alpha: 0.09, color: '37, 99, 235' },
            { amp: 18, freq: 0.0032, speed: -0.011, yRatio: 0.56, alpha: 0.07, color: '79, 70, 229' },
            { amp: 10, freq: 0.006, speed: 0.018, yRatio: 0.68, alpha: 0.06, color: '24, 24, 27' },
        ];

        const tick = () => {
            if (!visible || document.hidden) {
                rafId = null;
                return;
            }
            phase += 1;
            ctx.clearRect(0, 0, width, height);

            const step = compact ? 14 : 10;
            waves.forEach((w) => {
                ctx.beginPath();
                ctx.strokeStyle = `rgba(${w.color}, ${w.alpha})`;
                ctx.lineWidth = 1.25;
                for (let x = 0; x <= width; x += step) {
                    const y =
                        height * w.yRatio +
                        Math.sin(x * w.freq + phase * w.speed) * w.amp +
                        Math.cos(x * w.freq * 0.5 - phase * w.speed) * (w.amp * 0.45);
                    if (x === 0) ctx.moveTo(x, y);
                    else ctx.lineTo(x, y);
                }
                ctx.stroke();
            });

            rafId = requestAnimationFrame(tick);
        };

        const io = new IntersectionObserver(
            (entries) => {
                visible = entries[0]?.isIntersecting ?? false;
                if (visible && !rafId && !document.hidden) {
                    rafId = requestAnimationFrame(tick);
                }
            },
            { threshold: 0.05 }
        );
        io.observe(host);

        cleanups.push(() => {
            if (rafId) cancelAnimationFrame(rafId);
            ro.disconnect();
            io.disconnect();
        });
    });

    return () => cleanups.forEach((fn) => fn());
}
