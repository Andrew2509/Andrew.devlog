import { isCompactViewport, isFinePointerDesktop, prefersReducedMotion } from './capabilities.js';

/**
 * Interactive 3D-projected Rotating Glowing Blue Glass Digital Globe (HTML5 Canvas 2D).
 * Faithfully ported from public/assets/image/bola_dunia_digital_biru_bercahaya.html
 * with a transparent canvas background so it layers seamlessly behind the 3D Laptop
 * inside Andrew.DevLog's Hero Section.
 */
export function mountHeroGlobeCanvas(canvas) {
    if (!canvas) return () => {};

    const ctx = canvas.getContext('2d');
    if (!ctx) return () => {};

    const reduced = prefersReducedMotion();
    const compact = isCompactViewport();
    const fineDesktop = isFinePointerDesktop();
    const hostEl = canvas.parentElement || canvas;
    const heroSection = document.getElementById('hero-section') || hostEl;

    // Exact 3D sphere configuration from bola_dunia_digital_biru_bercahaya.html
    const CONFIG = {
        meridians: 32,
        parallels: 20,
        lineSamples: compact ? 76 : 108,
        cameraDistance: 4.8,
        autoRotateSpeed: 0.14,
    };

    const state = {
        width: 0,
        height: 0,
        dpr: Math.min(window.devicePixelRatio || 1, compact ? 1.5 : 2),
        cx: 0,
        cy: 0,
        radius: 200,
        rotY: 0,
        rotX: 0,
        targetTiltX: 0,
        targetTiltY: 0,
        autoRotate: !reduced,
        isDragging: false,
        lastX: 0,
        lastY: 0,
        velY: 0,
        velX: 0,
        lastTime: 0,
        rafId: null,
        isVisible: true,
        disposed: false,
    };

    // Deterministic internal micro light sparks inside sphere depth
    const internalSparks = [];
    for (let i = 0; i < 28; i++) {
        const s1 = Math.sin(i * 12.9898 + 78.233) * 43758.5453;
        const s2 = Math.sin(i * 93.9898 + 19.133) * 24634.6345;
        const s3 = Math.sin(i * 45.164 + 63.726) * 19532.1234;
        const r1 = s1 - Math.floor(s1);
        const r2 = s2 - Math.floor(s2);
        const r3 = s3 - Math.floor(s3);
        const theta = r1 * Math.PI * 2;
        const phi = Math.acos(2 * r2 - 1);
        const rad = 0.52 + r3 * 0.42;
        internalSparks.push({
            x: rad * Math.sin(phi) * Math.cos(theta),
            y: rad * Math.cos(phi),
            z: rad * Math.sin(phi) * Math.sin(theta),
            size: 0.45 + r3 * 0.75,
            alpha: 0.05 + r1 * 0.11,
        });
    }

    // Pre-rendered glow dot sprite (crisp white core + tight cyan halo)
    const glowSprite = document.createElement('canvas');
    const SPRITE_SIZE = 128;
    glowSprite.width = SPRITE_SIZE;
    glowSprite.height = SPRITE_SIZE;
    const sctx = glowSprite.getContext('2d');
    const half = SPRITE_SIZE / 2;

    const dotGrad = sctx.createRadialGradient(half, half, 0, half, half, half);
    dotGrad.addColorStop(0.0, 'rgba(255, 255, 255, 1.0)');
    dotGrad.addColorStop(0.12, 'rgba(240, 253, 255, 0.96)');
    dotGrad.addColorStop(0.24, 'rgba(110, 224, 255, 0.68)');
    dotGrad.addColorStop(0.46, 'rgba(20, 165, 255, 0.20)');
    dotGrad.addColorStop(0.75, 'rgba(0, 115, 255, 0.04)');
    dotGrad.addColorStop(1.0, 'rgba(0, 100, 255, 0.0)');
    sctx.fillStyle = dotGrad;
    sctx.fillRect(0, 0, SPRITE_SIZE, SPRITE_SIZE);

    function project3D(x, y, z, sinY, cosY, sinX, cosX, radius, cx, cy) {
        const x1 = x * cosY - z * sinY;
        const z1 = x * sinY + z * cosY;
        const y2 = y * cosX - z1 * sinX;
        const z2 = y * sinX + z1 * cosX;

        const d = CONFIG.cameraDistance;
        const persp = Math.sqrt(d * d - 1) / (d - z2);

        return {
            sx: cx + x1 * persp * radius,
            sy: cy - y2 * persp * radius,
            z: z2,
            scale: persp,
            visible: z2 >= -1 / d,
        };
    }

    function drawProjectedCurve(points, strokeStyle, lineWidth) {
        ctx.strokeStyle = strokeStyle;
        ctx.lineWidth = lineWidth;
        ctx.beginPath();
        let drawing = false;
        for (let i = 0; i < points.length; i++) {
            const p = points[i];
            if (p.visible) {
                if (!drawing) {
                    ctx.moveTo(p.sx, p.sy);
                    drawing = true;
                } else {
                    ctx.lineTo(p.sx, p.sy);
                }
            } else {
                drawing = false;
            }
        }
        ctx.stroke();
    }

    function renderGlobe() {
        const { width, height, cx, cy, radius } = state;
        if (!width || !height || radius <= 0) return;

        // Transparent clear (preserves soft-blue wave Hero background behind the globe)
        ctx.clearRect(0, 0, width, height);

        const activeRotY = state.rotY + state.targetTiltY;
        const activeRotX = Math.max(-Math.PI / 2.4, Math.min(Math.PI / 2.4, state.rotX + state.targetTiltX));
        const sinY = Math.sin(activeRotY);
        const cosY = Math.cos(activeRotY);
        const sinX = Math.sin(activeRotX);
        const cosX = Math.cos(activeRotX);

        // 1. Soft Cyan Outer Halo
        ctx.save();
        const outerHalo = ctx.createRadialGradient(cx, cy, radius * 0.96, cx, cy, radius * 1.055);
        outerHalo.addColorStop(0.0, 'rgba(0, 185, 255, 0.22)');
        outerHalo.addColorStop(0.45, 'rgba(70, 215, 255, 0.09)');
        outerHalo.addColorStop(1.0, 'rgba(130, 235, 255, 0.0)');
        ctx.fillStyle = outerHalo;
        ctx.beginPath();
        ctx.arc(cx, cy, radius * 1.055, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // 2. Main Sphere Body (Clipped to primary circle)
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.clip();

        // 2a. Deep Royal Blue -> Electric Blue -> Luminous Cyan Glass Rim Gradient
        const baseGrad = ctx.createRadialGradient(
            cx - radius * 0.01,
            cy - radius * 0.02,
            radius * 0.04,
            cx,
            cy,
            radius
        );
        baseGrad.addColorStop(0.0, '#003586');
        baseGrad.addColorStop(0.36, '#0046a4');
        baseGrad.addColorStop(0.6, '#005dc8');
        baseGrad.addColorStop(0.77, '#007ce8');
        baseGrad.addColorStop(0.88, '#0ea6ff');
        baseGrad.addColorStop(0.95, '#64dcff');
        baseGrad.addColorStop(0.988, '#d4f8ff');
        baseGrad.addColorStop(1.0, '#ffffff');
        ctx.fillStyle = baseGrad;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        // 2b. Atmospheric Cyan Glow at Bottom & Bottom-Right
        const bottomGlow = ctx.createRadialGradient(
            cx + radius * 0.16,
            cy + radius * 0.9,
            radius * 0.03,
            cx + radius * 0.12,
            cy + radius * 0.8,
            radius * 0.58
        );
        bottomGlow.addColorStop(0.0, 'rgba(145, 248, 255, 0.80)');
        bottomGlow.addColorStop(0.32, 'rgba(0, 200, 255, 0.44)');
        bottomGlow.addColorStop(0.72, 'rgba(0, 130, 255, 0.10)');
        bottomGlow.addColorStop(1.0, 'rgba(0, 100, 255, 0.0)');
        ctx.fillStyle = bottomGlow;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        // 2c. Bright Cyan Glow at Upper-Right (1:30 - 2:30)
        const upperRightGlow = ctx.createRadialGradient(
            cx + radius * 0.68,
            cy - radius * 0.44,
            radius * 0.02,
            cx + radius * 0.58,
            cy - radius * 0.34,
            radius * 0.48
        );
        upperRightGlow.addColorStop(0.0, 'rgba(95, 236, 255, 0.68)');
        upperRightGlow.addColorStop(0.45, 'rgba(0, 185, 255, 0.30)');
        upperRightGlow.addColorStop(1.0, 'rgba(0, 120, 255, 0.0)');
        ctx.fillStyle = upperRightGlow;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        // 2d. Soft Upper Pole Glow (12:00)
        const topPoleGlow = ctx.createRadialGradient(
            cx,
            cy - radius * 0.97,
            radius * 0.02,
            cx,
            cy - radius * 0.88,
            radius * 0.42
        );
        topPoleGlow.addColorStop(0.0, 'rgba(205, 250, 255, 0.65)');
        topPoleGlow.addColorStop(0.42, 'rgba(40, 198, 255, 0.24)');
        topPoleGlow.addColorStop(1.0, 'rgba(0, 120, 255, 0.0)');
        ctx.fillStyle = topPoleGlow;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        // 2e. Subtle Internal Depth Micro Sparks
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        for (let i = 0; i < internalSparks.length; i++) {
            const sp = internalSparks[i];
            const p = project3D(sp.x, sp.y, sp.z, sinY, cosY, sinX, cosX, radius * 0.95, cx, cy);
            const sz = sp.size * (radius / 260) * 5;
            ctx.globalAlpha = sp.alpha;
            ctx.drawImage(glowSprite, p.sx - sz, p.sy - sz, sz * 2, sz * 2);
        }
        ctx.restore();

        // 3. 3D Grid (Meridians, Parallels & Glowing Intersection Nodes)
        const gridRadius = radius * 0.976;
        const lineW = Math.max(0.65, radius * 0.0021);

        ctx.save();
        ctx.globalCompositeOperation = 'screen';

        // 3a. Meridians
        for (let m = 0; m < CONFIG.meridians; m++) {
            const lon = (m / CONFIG.meridians) * Math.PI * 2;
            const cosLon = Math.cos(lon);
            const sinLon = Math.sin(lon);
            const pts = [];

            for (let s = 0; s <= CONFIG.lineSamples; s++) {
                const lat = -Math.PI / 2 + (s / CONFIG.lineSamples) * Math.PI;
                const cosLat = Math.cos(lat);
                pts.push(
                    project3D(
                        cosLat * sinLon,
                        Math.sin(lat),
                        cosLat * cosLon,
                        sinY,
                        cosY,
                        sinX,
                        cosX,
                        gridRadius,
                        cx,
                        cy
                    )
                );
            }
            drawProjectedCurve(pts, 'rgba(90, 200, 255, 0.27)', lineW);
        }

        // 3b. Parallels
        for (let pIdx = 1; pIdx < CONFIG.parallels; pIdx++) {
            const lat = -Math.PI / 2 + (pIdx / CONFIG.parallels) * Math.PI;
            const cosLat = Math.cos(lat);
            const sinLat = Math.sin(lat);
            const pts = [];

            for (let s = 0; s <= CONFIG.lineSamples; s++) {
                const lon = (s / CONFIG.lineSamples) * Math.PI * 2;
                pts.push(
                    project3D(
                        cosLat * Math.sin(lon),
                        sinLat,
                        cosLat * Math.cos(lon),
                        sinY,
                        cosY,
                        sinX,
                        cosX,
                        gridRadius,
                        cx,
                        cy
                    )
                );
            }
            drawProjectedCurve(pts, 'rgba(90, 200, 255, 0.27)', lineW);
        }
        ctx.restore();

        // 3c. Glowing Intersection Nodes
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';

        for (let pIdx = 1; pIdx < CONFIG.parallels; pIdx++) {
            const lat = -Math.PI / 2 + (pIdx / CONFIG.parallels) * Math.PI;
            const cosLat = Math.cos(lat);
            const sinLat = Math.sin(lat);

            for (let m = 0; m < CONFIG.meridians; m++) {
                const lon = (m / CONFIG.meridians) * Math.PI * 2;
                const proj = project3D(
                    cosLat * Math.sin(lon),
                    sinLat,
                    cosLat * Math.cos(lon),
                    sinY,
                    cosY,
                    sinX,
                    cosX,
                    gridRadius,
                    cx,
                    cy
                );
                if (!proj.visible) continue;

                const frontFactor = Math.max(0, Math.min(1, (proj.z + 0.22) / 1.22));
                const poleFactor = 0.42 + 0.58 * Math.pow(cosLat, 0.5);
                const dotSize = radius * 0.031 * (0.35 + 0.65 * frontFactor) * poleFactor;

                ctx.globalAlpha = 0.42 + 0.58 * frontFactor;
                ctx.drawImage(glowSprite, proj.sx - dotSize, proj.sy - dotSize, dotSize * 2, dotSize * 2);

                const coreR = Math.max(0.65, radius * 0.0052 * (0.4 + 0.6 * frontFactor) * poleFactor);
                ctx.globalAlpha = 0.78 + 0.22 * frontFactor;
                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                ctx.arc(proj.sx, proj.sy, coreR, 0, Math.PI * 2);
                ctx.fill();
            }
        }
        ctx.restore();

        // 4. Studio Glossy Glass Reflections & Caustics
        ctx.save();

        // 4a. Upper-Left Large Curved Reflection (9:15 - 11:45)
        ctx.save();
        ctx.beginPath();
        ctx.moveTo(cx - radius * 0.92, cy - radius * 0.04);
        ctx.bezierCurveTo(
            cx - radius * 0.9,
            cy - radius * 0.56,
            cx - radius * 0.54,
            cy - radius * 0.9,
            cx - radius * 0.14,
            cy - radius * 0.95
        );
        ctx.bezierCurveTo(
            cx - radius * 0.36,
            cy - radius * 0.74,
            cx - radius * 0.58,
            cy - radius * 0.44,
            cx - radius * 0.78,
            cy - radius * 0.1
        );
        ctx.closePath();

        const leftSpecGrad = ctx.createLinearGradient(
            cx - radius * 0.86,
            cy - radius * 0.72,
            cx - radius * 0.32,
            cy - radius * 0.12
        );
        leftSpecGrad.addColorStop(0.0, 'rgba(255, 255, 255, 0.68)');
        leftSpecGrad.addColorStop(0.42, 'rgba(215, 246, 255, 0.28)');
        leftSpecGrad.addColorStop(0.82, 'rgba(150, 228, 255, 0.06)');
        leftSpecGrad.addColorStop(1.0, 'rgba(120, 215, 255, 0.0)');
        ctx.fillStyle = leftSpecGrad;
        ctx.fill();
        ctx.restore();

        // 4b. Secondary Inner Curved Window Highlight (Upper-Left)
        ctx.save();
        ctx.beginPath();
        ctx.moveTo(cx - radius * 0.86, cy - radius * 0.08);
        ctx.bezierCurveTo(
            cx - radius * 0.79,
            cy - radius * 0.38,
            cx - radius * 0.6,
            cy - radius * 0.52,
            cx - radius * 0.46,
            cy - radius * 0.52
        );
        ctx.bezierCurveTo(
            cx - radius * 0.58,
            cy - radius * 0.34,
            cx - radius * 0.65,
            cy - radius * 0.2,
            cx - radius * 0.72,
            cy - radius * 0.1
        );
        ctx.closePath();

        const leftInnerSpec = ctx.createLinearGradient(
            cx - radius * 0.8,
            cy - radius * 0.44,
            cx - radius * 0.48,
            cy - radius * 0.14
        );
        leftInnerSpec.addColorStop(0.0, 'rgba(255, 255, 255, 0.30)');
        leftInnerSpec.addColorStop(0.55, 'rgba(180, 236, 255, 0.16)');
        leftInnerSpec.addColorStop(1.0, 'rgba(120, 215, 255, 0.0)');
        ctx.fillStyle = leftInnerSpec;
        ctx.fill();
        ctx.restore();

        // 4c. Upper-Right Diagonal Cyan-White Glass Reflection (1:00 - 2:45)
        ctx.save();
        ctx.beginPath();
        ctx.moveTo(cx + radius * 0.18, cy - radius * 0.94);
        ctx.bezierCurveTo(
            cx + radius * 0.58,
            cy - radius * 0.86,
            cx + radius * 0.85,
            cy - radius * 0.54,
            cx + radius * 0.91,
            cy - radius * 0.16
        );
        ctx.bezierCurveTo(
            cx + radius * 0.74,
            cy - radius * 0.26,
            cx + radius * 0.6,
            cy - radius * 0.46,
            cx + radius * 0.42,
            cy - radius * 0.76
        );
        ctx.closePath();

        const rightTopSpec = ctx.createLinearGradient(
            cx + radius * 0.76,
            cy - radius * 0.74,
            cx + radius * 0.42,
            cy - radius * 0.24
        );
        rightTopSpec.addColorStop(0.0, 'rgba(255, 255, 255, 0.64)');
        rightTopSpec.addColorStop(0.36, 'rgba(105, 234, 255, 0.44)');
        rightTopSpec.addColorStop(0.8, 'rgba(0, 195, 255, 0.16)');
        rightTopSpec.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        ctx.fillStyle = rightTopSpec;
        ctx.fill();
        ctx.restore();

        // 4d. Bottom-Right Soft Diagonal Caustic Reflection (4:00 - 5:30)
        ctx.save();
        ctx.beginPath();
        ctx.moveTo(cx + radius * 0.62, cy + radius * 0.2);
        ctx.bezierCurveTo(
            cx + radius * 0.6,
            cy + radius * 0.54,
            cx + radius * 0.42,
            cy + radius * 0.78,
            cx + radius * 0.12,
            cy + radius * 0.89
        );
        ctx.bezierCurveTo(
            cx + radius * 0.2,
            cy + radius * 0.64,
            cx + radius * 0.38,
            cy + radius * 0.4,
            cx + radius * 0.62,
            cy + radius * 0.2
        );
        ctx.closePath();

        const causticGrad = ctx.createRadialGradient(
            cx + radius * 0.48,
            cy + radius * 0.56,
            radius * 0.04,
            cx + radius * 0.4,
            cy + radius * 0.58,
            radius * 0.42
        );
        causticGrad.addColorStop(0.0, 'rgba(190, 246, 255, 0.42)');
        causticGrad.addColorStop(0.5, 'rgba(65, 212, 255, 0.20)');
        causticGrad.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        ctx.fillStyle = causticGrad;
        ctx.fill();
        ctx.restore();

        // 4e. Crisp White Flare at Bottom-Right Rim (~5:00)
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        const brFlare = ctx.createRadialGradient(
            cx + radius * 0.42,
            cy + radius * 0.87,
            radius * 0.01,
            cx + radius * 0.4,
            cy + radius * 0.84,
            radius * 0.26
        );
        brFlare.addColorStop(0.0, 'rgba(255, 255, 255, 0.92)');
        brFlare.addColorStop(0.32, 'rgba(155, 245, 255, 0.52)');
        brFlare.addColorStop(0.7, 'rgba(0, 195, 255, 0.14)');
        brFlare.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        ctx.fillStyle = brFlare;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
        ctx.restore();

        // 5. Fresnel Inner Rim & Crisp Glass Shell
        ctx.save();
        ctx.strokeStyle = 'rgba(0, 110, 225, 0.30)';
        ctx.lineWidth = Math.max(1.5, radius * 0.013);
        ctx.beginPath();
        ctx.arc(cx, cy, radius * 0.978, 0, Math.PI * 2);
        ctx.stroke();

        const rimGrad = ctx.createRadialGradient(cx, cy, radius * 0.9, cx, cy, radius);
        rimGrad.addColorStop(0.0, 'rgba(0, 180, 255, 0.0)');
        rimGrad.addColorStop(0.55, 'rgba(90, 225, 255, 0.20)');
        rimGrad.addColorStop(0.84, 'rgba(205, 248, 255, 0.64)');
        rimGrad.addColorStop(0.95, 'rgba(255, 255, 255, 0.92)');
        rimGrad.addColorStop(1.0, 'rgba(140, 232, 255, 0.84)');
        ctx.fillStyle = rimGrad;
        ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        // Rim Specular Arcs (Bottom-Left, Top-Left, Top-Right)
        ctx.strokeStyle = 'rgba(235, 252, 255, 0.72)';
        ctx.lineWidth = Math.max(1.5, radius * 0.01);
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.arc(cx, cy, radius * 0.968, Math.PI * 0.64, Math.PI * 0.86);
        ctx.stroke();

        ctx.strokeStyle = 'rgba(255, 255, 255, 0.85)';
        ctx.lineWidth = Math.max(1.5, radius * 0.009);
        ctx.beginPath();
        ctx.arc(cx, cy, radius * 0.968, Math.PI * 1.12, Math.PI * 1.38);
        ctx.stroke();

        ctx.strokeStyle = 'rgba(235, 252, 255, 0.74)';
        ctx.lineWidth = Math.max(1.4, radius * 0.0085);
        ctx.beginPath();
        ctx.arc(cx, cy, radius * 0.968, Math.PI * 1.62, Math.PI * 1.84);
        ctx.stroke();

        ctx.restore();
        ctx.restore(); // End specular group
        ctx.restore(); // End main sphere clip

        // 6. Crisp Outer Glass Edge
        ctx.save();
        ctx.strokeStyle = 'rgba(105, 218, 255, 0.58)';
        ctx.lineWidth = Math.max(1.0, radius * 0.005);
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.stroke();
        ctx.restore();
    }

    function resize() {
        if (state.disposed) return;
        const rect = hostEl.getBoundingClientRect();
        const w = Math.max(Math.round(rect.width), 200);
        const h = Math.max(Math.round(rect.height), 140);

        state.dpr = Math.min(window.devicePixelRatio || 1, compact ? 1.5 : 2);
        state.width = w;
        state.height = h;

        canvas.width = Math.round(w * state.dpr);
        canvas.height = Math.round(h * state.dpr);
        ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);

        state.cx = w / 2;
        state.cy = h / 2;
        // Matches the exact 91% height proportion of the original Digital Globe PNG (radius = 0.455 * h)
        state.radius = Math.min(w, h) * 0.452;

        renderGlobe();
    }

    // Gentle responsive tilt following desktop pointer across Hero Section
    let desiredTiltX = 0;
    let desiredTiltY = 0;
    const onHeroPointerMove = (e) => {
        if (!fineDesktop || reduced) return;
        const rect = heroSection.getBoundingClientRect();
        if (!rect.width || !rect.height) return;
        const nx = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width) * 2 - 1));
        const ny = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height) * 2 - 1));
        desiredTiltY = nx * 0.16;
        desiredTiltX = ny * 0.10;
    };

    const onHeroPointerLeave = () => {
        desiredTiltX = 0;
        desiredTiltY = 0;
    };

    function tick(now) {
        if (state.disposed || !state.isVisible || document.hidden) {
            state.rafId = null;
            return;
        }

        if (!state.lastTime) state.lastTime = now;
        const dt = Math.min((now - state.lastTime) / 1000, 0.05);
        state.lastTime = now;

        if (state.autoRotate) {
            state.rotY += CONFIG.autoRotateSpeed * dt;
        }
        state.targetTiltX += (desiredTiltX - state.targetTiltX) * 0.06;
        state.targetTiltY += (desiredTiltY - state.targetTiltY) * 0.06;

        renderGlobe();
        state.rafId = requestAnimationFrame(tick);
    }

    function startLoop() {
        if (!reduced && state.rafId === null && state.isVisible && !document.hidden && !state.disposed) {
            state.lastTime = 0;
            state.rafId = requestAnimationFrame(tick);
        }
    }

    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(hostEl);

    const intersectionObserver = new IntersectionObserver(
        (entries) => {
            state.isVisible = entries[0]?.isIntersecting ?? true;
            if (state.isVisible) {
                startLoop();
            }
        },
        { threshold: 0.02 }
    );
    intersectionObserver.observe(hostEl);

    const onVisibilityChange = () => {
        if (!document.hidden && state.isVisible) {
            startLoop();
        }
    };
    document.addEventListener('visibilitychange', onVisibilityChange);

    if (fineDesktop && !reduced) {
        heroSection.addEventListener('pointermove', onHeroPointerMove, { passive: true });
        heroSection.addEventListener('pointerleave', onHeroPointerLeave, { passive: true });
    }

    resize();
    canvas.dataset.globeCanvasReady = 'true';
    startLoop();

    return function cleanupHeroGlobeCanvas() {
        state.disposed = true;
        if (state.rafId !== null) {
            cancelAnimationFrame(state.rafId);
            state.rafId = null;
        }
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        document.removeEventListener('visibilitychange', onVisibilityChange);
        heroSection.removeEventListener('pointermove', onHeroPointerMove);
        heroSection.removeEventListener('pointerleave', onHeroPointerLeave);
    };
}
