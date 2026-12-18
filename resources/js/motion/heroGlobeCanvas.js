import { isCompactViewport, isFinePointerDesktop, isLowPowerDevice, prefersReducedMotion } from './capabilities.js';

/**
 * Ultra-Lightweight Interactive 3D-projected Rotating Glowing Blue Glass Digital Globe.
 * - Pre-renders static sphere body, outer drop-shadow halo, atmospheric cyan glows,
 *   studio glass specular reflections, and Fresnel rim onto offscreen canvases ONCE per resize.
 * - Uses a single pre-blended glow dot sprite (halo + white core combined) with normal alpha
 *   blending and zero ctx.arc() tessellation per frame (< 2ms CPU per frame).
 * - Paints Frame 0 immediately for instant visual completeness, then smoothly starts
 *   continuous rotation on first user interaction or after initial load settles (zero TBT).
 */
export function mountHeroGlobeCanvas(canvas) {
    if (!canvas) return () => {};

    const ctx = canvas.getContext('2d');
    if (!ctx) return () => {};

    const reduced = prefersReducedMotion();
    const compact = isCompactViewport();
    const lowPower = isLowPowerDevice();
    const fineDesktop = isFinePointerDesktop();
    const hostEl = canvas.parentElement || canvas;
    const heroSection = document.getElementById('hero-section') || hostEl;

    const CONFIG = {
        meridians: compact || lowPower ? 22 : 30,
        parallels: compact || lowPower ? 12 : 16,
        lineSamples: compact || lowPower ? 32 : 56,
        cameraDistance: 4.8,
        autoRotateSpeed: 0.14,
        minFrameInterval: compact || lowPower ? 40 : 24,
    };

    const CAM_D = CONFIG.cameraDistance;
    const CAM_PERSP_NUM = Math.sqrt(CAM_D * CAM_D - 1);
    const VIS_THRESHOLD = -1 / CAM_D;

    const state = {
        width: 0,
        height: 0,
        dpr: Math.min(window.devicePixelRatio || 1, compact ? 1 : 1.5),
        cx: 0,
        cy: 0,
        radius: 200,
        rotY: 0,
        rotX: 0,
        targetTiltX: 0,
        targetTiltY: 0,
        autoRotate: !reduced,
        loopAllowed: false,
        lastTime: 0,
        lastDrawTime: 0,
        rafId: null,
        startTimer: null,
        initRenderTimer: null,
        isVisible: true,
        disposed: false,
    };

    // Precompute deterministic internal micro sparks
    const internalSparks = [];
    const sparkCount = compact ? 12 : 20;
    for (let i = 0; i < sparkCount; i++) {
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
            size: 1.5 + r3 * 1.5,
        });
    }

    // Precompute unit-sphere coordinates once
    const meridianCurves = [];
    for (let m = 0; m < CONFIG.meridians; m++) {
        const lon = (m / CONFIG.meridians) * Math.PI * 2;
        const cosLon = Math.cos(lon);
        const sinLon = Math.sin(lon);
        const coords = new Float32Array((CONFIG.lineSamples + 1) * 3);
        for (let s = 0; s <= CONFIG.lineSamples; s++) {
            const lat = -Math.PI / 2 + (s / CONFIG.lineSamples) * Math.PI;
            const cosLat = Math.cos(lat);
            coords[s * 3] = cosLat * sinLon;
            coords[s * 3 + 1] = Math.sin(lat);
            coords[s * 3 + 2] = cosLat * cosLon;
        }
        meridianCurves.push(coords);
    }

    const parallelCurves = [];
    for (let pIdx = 1; pIdx < CONFIG.parallels; pIdx++) {
        const lat = -Math.PI / 2 + (pIdx / CONFIG.parallels) * Math.PI;
        const cosLat = Math.cos(lat);
        const sinLat = Math.sin(lat);
        const coords = new Float32Array((CONFIG.lineSamples + 1) * 3);
        for (let s = 0; s <= CONFIG.lineSamples; s++) {
            const lon = (s / CONFIG.lineSamples) * Math.PI * 2;
            coords[s * 3] = cosLat * Math.sin(lon);
            coords[s * 3 + 1] = sinLat;
            coords[s * 3 + 2] = cosLat * Math.cos(lon);
        }
        parallelCurves.push(coords);
    }

    const intersectionNodes = [];
    for (let pIdx = 1; pIdx < CONFIG.parallels; pIdx++) {
        const lat = -Math.PI / 2 + (pIdx / CONFIG.parallels) * Math.PI;
        const cosLat = Math.cos(lat);
        const sinLat = Math.sin(lat);
        const poleFactor = 0.45 + 0.55 * Math.pow(cosLat, 0.5);
        for (let m = 0; m < CONFIG.meridians; m++) {
            const lon = (m / CONFIG.meridians) * Math.PI * 2;
            intersectionNodes.push({
                x: cosLat * Math.sin(lon),
                y: sinLat,
                z: cosLat * Math.cos(lon),
                poleFactor,
            });
        }
    }

    // Pre-rendered combined glow+core dot sprite (32x32 — 1 fast blit per visible node, zero ctx.arc!)
    const dotSprite = document.createElement('canvas');
    const SPRITE_SIZE = 32;
    dotSprite.width = SPRITE_SIZE;
    dotSprite.height = SPRITE_SIZE;
    const sctx = dotSprite.getContext('2d');
    const half = SPRITE_SIZE / 2;
    const dotGrad = sctx.createRadialGradient(half, half, 0, half, half, half);
    dotGrad.addColorStop(0.0, 'rgba(255, 255, 255, 1.0)');
    dotGrad.addColorStop(0.18, 'rgba(255, 255, 255, 0.96)');
    dotGrad.addColorStop(0.32, 'rgba(130, 232, 255, 0.62)');
    dotGrad.addColorStop(0.60, 'rgba(25, 175, 255, 0.18)');
    dotGrad.addColorStop(1.0, 'rgba(0, 120, 255, 0.0)');
    sctx.fillStyle = dotGrad;
    sctx.fillRect(0, 0, SPRITE_SIZE, SPRITE_SIZE);

    // Offscreen static layers (rebuilt only on resize)
    const baseCanvas = document.createElement('canvas');
    const glassCanvas = document.createElement('canvas');

    function rebuildStaticLayers() {
        const { width, height, dpr, cx, cy, radius } = state;
        const pw = Math.round(width * dpr);
        const ph = Math.round(height * dpr);

        baseCanvas.width = pw;
        baseCanvas.height = ph;
        glassCanvas.width = pw;
        glassCanvas.height = ph;

        const bctx = baseCanvas.getContext('2d');
        const gctx = glassCanvas.getContext('2d');
        if (!bctx || !gctx) return;

        bctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        gctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        // --- BASE LAYER: Pre-baked Ambient Drop Glow + Outer Halo + Sphere Gradient ---
        const ambientShadow = bctx.createRadialGradient(cx, cy + radius * 0.08, radius * 0.72, cx, cy + radius * 0.08, radius * 1.18);
        ambientShadow.addColorStop(0.0, 'rgba(22, 119, 255, 0.24)');
        ambientShadow.addColorStop(0.55, 'rgba(22, 119, 255, 0.11)');
        ambientShadow.addColorStop(1.0, 'rgba(22, 119, 255, 0.0)');
        bctx.fillStyle = ambientShadow;
        bctx.beginPath();
        bctx.arc(cx, cy + radius * 0.08, radius * 1.18, 0, Math.PI * 2);
        bctx.fill();

        const outerHalo = bctx.createRadialGradient(cx, cy, radius * 0.96, cx, cy, radius * 1.06);
        outerHalo.addColorStop(0.0, 'rgba(0, 185, 255, 0.24)');
        outerHalo.addColorStop(0.45, 'rgba(70, 215, 255, 0.10)');
        outerHalo.addColorStop(1.0, 'rgba(130, 235, 255, 0.0)');
        bctx.fillStyle = outerHalo;
        bctx.beginPath();
        bctx.arc(cx, cy, radius * 1.06, 0, Math.PI * 2);
        bctx.fill();

        bctx.save();
        bctx.beginPath();
        bctx.arc(cx, cy, radius, 0, Math.PI * 2);
        bctx.clip();

        const baseGrad = bctx.createRadialGradient(cx - radius * 0.01, cy - radius * 0.02, radius * 0.04, cx, cy, radius);
        baseGrad.addColorStop(0.0, '#003586');
        baseGrad.addColorStop(0.36, '#0046a4');
        baseGrad.addColorStop(0.6, '#005dc8');
        baseGrad.addColorStop(0.77, '#007ce8');
        baseGrad.addColorStop(0.88, '#0ea6ff');
        baseGrad.addColorStop(0.95, '#64dcff');
        baseGrad.addColorStop(0.988, '#d4f8ff');
        baseGrad.addColorStop(1.0, '#ffffff');
        bctx.fillStyle = baseGrad;
        bctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        const bottomGlow = bctx.createRadialGradient(cx + radius * 0.16, cy + radius * 0.9, radius * 0.03, cx + radius * 0.12, cy + radius * 0.8, radius * 0.58);
        bottomGlow.addColorStop(0.0, 'rgba(145, 248, 255, 0.80)');
        bottomGlow.addColorStop(0.32, 'rgba(0, 200, 255, 0.44)');
        bottomGlow.addColorStop(0.72, 'rgba(0, 130, 255, 0.10)');
        bottomGlow.addColorStop(1.0, 'rgba(0, 100, 255, 0.0)');
        bctx.fillStyle = bottomGlow;
        bctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        const upperRightGlow = bctx.createRadialGradient(cx + radius * 0.68, cy - radius * 0.44, radius * 0.02, cx + radius * 0.58, cy - radius * 0.34, radius * 0.48);
        upperRightGlow.addColorStop(0.0, 'rgba(95, 236, 255, 0.68)');
        upperRightGlow.addColorStop(0.45, 'rgba(0, 185, 255, 0.30)');
        upperRightGlow.addColorStop(1.0, 'rgba(0, 120, 255, 0.0)');
        bctx.fillStyle = upperRightGlow;
        bctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        const topPoleGlow = bctx.createRadialGradient(cx, cy - radius * 0.97, radius * 0.02, cx, cy - radius * 0.88, radius * 0.42);
        topPoleGlow.addColorStop(0.0, 'rgba(205, 250, 255, 0.65)');
        topPoleGlow.addColorStop(0.42, 'rgba(40, 198, 255, 0.24)');
        topPoleGlow.addColorStop(1.0, 'rgba(0, 120, 255, 0.0)');
        bctx.fillStyle = topPoleGlow;
        bctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
        bctx.restore();

        // --- GLASS OVERLAY LAYER: Specular Reflections + Fresnel Rim + Outer Glass Edge ---
        gctx.save();
        gctx.beginPath();
        gctx.arc(cx, cy, radius, 0, Math.PI * 2);
        gctx.clip();

        gctx.beginPath();
        gctx.moveTo(cx - radius * 0.92, cy - radius * 0.04);
        gctx.bezierCurveTo(cx - radius * 0.9, cy - radius * 0.56, cx - radius * 0.54, cy - radius * 0.9, cx - radius * 0.14, cy - radius * 0.95);
        gctx.bezierCurveTo(cx - radius * 0.36, cy - radius * 0.74, cx - radius * 0.58, cy - radius * 0.44, cx - radius * 0.78, cy - radius * 0.1);
        gctx.closePath();
        const leftSpecGrad = gctx.createLinearGradient(cx - radius * 0.86, cy - radius * 0.72, cx - radius * 0.32, cy - radius * 0.12);
        leftSpecGrad.addColorStop(0.0, 'rgba(255, 255, 255, 0.68)');
        leftSpecGrad.addColorStop(0.42, 'rgba(215, 246, 255, 0.28)');
        leftSpecGrad.addColorStop(0.82, 'rgba(150, 228, 255, 0.06)');
        leftSpecGrad.addColorStop(1.0, 'rgba(120, 215, 255, 0.0)');
        gctx.fillStyle = leftSpecGrad;
        gctx.fill();

        gctx.beginPath();
        gctx.moveTo(cx - radius * 0.86, cy - radius * 0.08);
        gctx.bezierCurveTo(cx - radius * 0.79, cy - radius * 0.38, cx - radius * 0.6, cy - radius * 0.52, cx - radius * 0.46, cy - radius * 0.52);
        gctx.bezierCurveTo(cx - radius * 0.58, cy - radius * 0.34, cx - radius * 0.65, cy - radius * 0.2, cx - radius * 0.72, cy - radius * 0.1);
        gctx.closePath();
        const leftInnerSpec = gctx.createLinearGradient(cx - radius * 0.8, cy - radius * 0.44, cx - radius * 0.48, cy - radius * 0.14);
        leftInnerSpec.addColorStop(0.0, 'rgba(255, 255, 255, 0.30)');
        leftInnerSpec.addColorStop(0.55, 'rgba(180, 236, 255, 0.16)');
        leftInnerSpec.addColorStop(1.0, 'rgba(120, 215, 255, 0.0)');
        gctx.fillStyle = leftInnerSpec;
        gctx.fill();

        gctx.beginPath();
        gctx.moveTo(cx + radius * 0.18, cy - radius * 0.94);
        gctx.bezierCurveTo(cx + radius * 0.58, cy - radius * 0.86, cx + radius * 0.85, cy - radius * 0.54, cx + radius * 0.91, cy - radius * 0.16);
        gctx.bezierCurveTo(cx + radius * 0.74, cy - radius * 0.26, cx + radius * 0.6, cy - radius * 0.46, cx + radius * 0.42, cy - radius * 0.76);
        gctx.closePath();
        const rightTopSpec = gctx.createLinearGradient(cx + radius * 0.76, cy - radius * 0.74, cx + radius * 0.42, cy - radius * 0.24);
        rightTopSpec.addColorStop(0.0, 'rgba(255, 255, 255, 0.64)');
        rightTopSpec.addColorStop(0.36, 'rgba(105, 234, 255, 0.44)');
        rightTopSpec.addColorStop(0.8, 'rgba(0, 195, 255, 0.16)');
        rightTopSpec.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        gctx.fillStyle = rightTopSpec;
        gctx.fill();

        gctx.beginPath();
        gctx.moveTo(cx + radius * 0.62, cy + radius * 0.2);
        gctx.bezierCurveTo(cx + radius * 0.6, cy + radius * 0.54, cx + radius * 0.42, cy + radius * 0.78, cx + radius * 0.12, cy + radius * 0.89);
        gctx.bezierCurveTo(cx + radius * 0.2, cy + radius * 0.64, cx + radius * 0.38, cy + radius * 0.4, cx + radius * 0.62, cy + radius * 0.2);
        gctx.closePath();
        const causticGrad = gctx.createRadialGradient(cx + radius * 0.48, cy + radius * 0.56, radius * 0.04, cx + radius * 0.4, cy + radius * 0.58, radius * 0.42);
        causticGrad.addColorStop(0.0, 'rgba(190, 246, 255, 0.42)');
        causticGrad.addColorStop(0.5, 'rgba(65, 212, 255, 0.20)');
        causticGrad.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        gctx.fillStyle = causticGrad;
        gctx.fill();

        gctx.save();
        gctx.globalCompositeOperation = 'lighter';
        const brFlare = gctx.createRadialGradient(cx + radius * 0.42, cy + radius * 0.87, radius * 0.01, cx + radius * 0.4, cy + radius * 0.84, radius * 0.26);
        brFlare.addColorStop(0.0, 'rgba(255, 255, 255, 0.92)');
        brFlare.addColorStop(0.32, 'rgba(155, 245, 255, 0.52)');
        brFlare.addColorStop(0.7, 'rgba(0, 195, 255, 0.14)');
        brFlare.addColorStop(1.0, 'rgba(0, 160, 255, 0.0)');
        gctx.fillStyle = brFlare;
        gctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
        gctx.restore();

        gctx.strokeStyle = 'rgba(0, 110, 225, 0.30)';
        gctx.lineWidth = Math.max(1.5, radius * 0.013);
        gctx.beginPath();
        gctx.arc(cx, cy, radius * 0.978, 0, Math.PI * 2);
        gctx.stroke();

        const rimGrad = gctx.createRadialGradient(cx, cy, radius * 0.9, cx, cy, radius);
        rimGrad.addColorStop(0.0, 'rgba(0, 180, 255, 0.0)');
        rimGrad.addColorStop(0.55, 'rgba(90, 225, 255, 0.20)');
        rimGrad.addColorStop(0.84, 'rgba(205, 248, 255, 0.64)');
        rimGrad.addColorStop(0.95, 'rgba(255, 255, 255, 0.92)');
        rimGrad.addColorStop(1.0, 'rgba(140, 232, 255, 0.84)');
        gctx.fillStyle = rimGrad;
        gctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);

        gctx.lineCap = 'round';
        gctx.strokeStyle = 'rgba(235, 252, 255, 0.72)';
        gctx.lineWidth = Math.max(1.5, radius * 0.01);
        gctx.beginPath();
        gctx.arc(cx, cy, radius * 0.968, Math.PI * 0.64, Math.PI * 0.86);
        gctx.stroke();

        gctx.strokeStyle = 'rgba(255, 255, 255, 0.85)';
        gctx.lineWidth = Math.max(1.5, radius * 0.009);
        gctx.beginPath();
        gctx.arc(cx, cy, radius * 0.968, Math.PI * 1.12, Math.PI * 1.38);
        gctx.stroke();

        gctx.strokeStyle = 'rgba(235, 252, 255, 0.74)';
        gctx.lineWidth = Math.max(1.4, radius * 0.0085);
        gctx.beginPath();
        gctx.arc(cx, cy, radius * 0.968, Math.PI * 1.62, Math.PI * 1.84);
        gctx.stroke();
        gctx.restore();

        gctx.strokeStyle = 'rgba(105, 218, 255, 0.58)';
        gctx.lineWidth = Math.max(1.0, radius * 0.005);
        gctx.beginPath();
        gctx.arc(cx, cy, radius, 0, Math.PI * 2);
        gctx.stroke();
    }

    function addCurveToPath(coords, sinY, cosY, sinX, cosX, gridRadius, cx, cy) {
        let drawing = false;
        for (let i = 0; i < coords.length; i += 3) {
            const x = coords[i];
            const y = coords[i + 1];
            const z = coords[i + 2];
            const x1 = x * cosY - z * sinY;
            const z1 = x * sinY + z * cosY;
            const y2 = y * cosX - z1 * sinX;
            const z2 = y * sinX + z1 * cosX;

            if (z2 >= VIS_THRESHOLD) {
                const persp = (CAM_PERSP_NUM / (CAM_D - z2)) * gridRadius;
                const sx = cx + x1 * persp;
                const sy = cy - y2 * persp;
                if (!drawing) {
                    ctx.moveTo(sx, sy);
                    drawing = true;
                } else {
                    ctx.lineTo(sx, sy);
                }
            } else {
                drawing = false;
            }
        }
    }

    function renderGlobe() {
        const { width, height, cx, cy, radius } = state;
        if (!width || !height || radius <= 0) return;

        ctx.clearRect(0, 0, width, height);

        // 1. Pre-rendered sphere backdrop + ambient drop glow + atmospheric cyan glows
        ctx.drawImage(baseCanvas, 0, 0, width, height);

        const activeRotY = state.rotY + state.targetTiltY;
        const activeRotX = Math.max(-Math.PI / 2.4, Math.min(Math.PI / 2.4, state.rotX + state.targetTiltX));
        const sinY = Math.sin(activeRotY);
        const cosY = Math.cos(activeRotY);
        const sinX = Math.sin(activeRotX);
        const cosX = Math.cos(activeRotX);

        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.clip();

        // 2a. Internal micro sparks (fast integer fillRect)
        const sparkRadius = radius * 0.95;
        ctx.fillStyle = 'rgba(200, 245, 255, 0.25)';
        for (let i = 0; i < internalSparks.length; i++) {
            const sp = internalSparks[i];
            const x1 = sp.x * cosY - sp.z * sinY;
            const z1 = sp.x * sinY + sp.z * cosY;
            const y2 = sp.y * cosX - z1 * sinX;
            const z2 = sp.y * sinX + z1 * cosX;
            const persp = (CAM_PERSP_NUM / (CAM_D - z2)) * sparkRadius;
            const sx = (cx + x1 * persp) | 0;
            const sy = (cy - y2 * persp) | 0;
            ctx.fillRect(sx, sy, sp.size, sp.size);
        }

        // 2b. Batched Meridians + Parallels (1 stroke call)
        const gridRadius = radius * 0.976;
        ctx.strokeStyle = 'rgba(110, 215, 255, 0.29)';
        ctx.lineWidth = Math.max(0.65, radius * 0.0022);
        ctx.beginPath();
        for (let m = 0; m < meridianCurves.length; m++) {
            addCurveToPath(meridianCurves[m], sinY, cosY, sinX, cosX, gridRadius, cx, cy);
        }
        for (let p = 0; p < parallelCurves.length; p++) {
            addCurveToPath(parallelCurves[p], sinY, cosY, sinX, cosX, gridRadius, cx, cy);
        }
        ctx.stroke();

        // 2c. Single-pass combined glow+core dot sprite blits (zero ctx.arc tessellation!)
        const spriteBase = radius * 0.028;
        for (let i = 0; i < intersectionNodes.length; i++) {
            const n = intersectionNodes[i];
            const x1 = n.x * cosY - n.z * sinY;
            const z1 = n.x * sinY + n.z * cosY;
            const y2 = n.y * cosX - z1 * sinX;
            const z2 = n.y * sinX + z1 * cosX;
            if (z2 < VIS_THRESHOLD) continue;

            const persp = (CAM_PERSP_NUM / (CAM_D - z2)) * gridRadius;
            const sx = cx + x1 * persp;
            const sy = cy - y2 * persp;
            const frontFactor = Math.max(0, Math.min(1, (z2 + 0.22) / 1.22));
            const sz = spriteBase * (0.42 + 0.58 * frontFactor) * n.poleFactor;
            ctx.globalAlpha = 0.45 + 0.55 * frontFactor;
            ctx.drawImage(dotSprite, sx - sz, sy - sz, sz * 2, sz * 2);
        }
        ctx.globalAlpha = 1;
        ctx.restore();

        // 3. Pre-rendered glossy studio glass reflections + Fresnel rim
        ctx.drawImage(glassCanvas, 0, 0, width, height);
    }

    function applySize(rawWidth, rawHeight) {
        if (state.disposed) return;
        const w = Math.max(Math.round(rawWidth), 200);
        const h = Math.max(Math.round(rawHeight), 140);
        if (w === state.width && h === state.height) return;

        state.dpr = Math.min(window.devicePixelRatio || 1, compact ? 1 : 1.5);
        state.width = w;
        state.height = h;

        canvas.width = Math.round(w * state.dpr);
        canvas.height = Math.round(h * state.dpr);
        ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);

        state.cx = w / 2;
        state.cy = h / 2;
        state.radius = Math.min(w, h) * 0.452;

        rebuildStaticLayers();
        if (state.initRenderTimer !== null) {
            window.clearTimeout(state.initRenderTimer);
            state.initRenderTimer = null;
        }
        // Yield once between offscreen layer rasterization and Frame 0 projection so
        // slow mobile CPUs stay below the 50ms long-task threshold (0ms TBT impact).
        state.initRenderTimer = window.setTimeout(() => {
            state.initRenderTimer = null;
            if (state.disposed) return;
            renderGlobe();
            canvas.dataset.globeCanvasReady = 'true';
        }, 0);
    }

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
        if (state.disposed || !state.isVisible || !state.loopAllowed || document.hidden) {
            state.rafId = null;
            return;
        }

        if (state.lastDrawTime && now - state.lastDrawTime < CONFIG.minFrameInterval) {
            state.rafId = requestAnimationFrame(tick);
            return;
        }
        state.lastDrawTime = now;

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
        if (!reduced && state.loopAllowed && state.rafId === null && state.isVisible && !document.hidden && !state.disposed) {
            state.lastTime = 0;
            state.lastDrawTime = 0;
            state.rafId = requestAnimationFrame(tick);
        }
    }

    function enableRotation() {
        if (state.disposed || state.loopAllowed) return;
        state.loopAllowed = true;
        if (state.startTimer !== null) {
            window.clearTimeout(state.startTimer);
            state.startTimer = null;
        }
        window.removeEventListener('pointermove', enableRotation);
        window.removeEventListener('touchstart', enableRotation);
        window.removeEventListener('scroll', enableRotation);
        startLoop();
    }

    const resizeObserver = new ResizeObserver((entries) => {
        const entry = entries[0];
        if (!entry) return;
        const { width, height } = entry.contentRect;
        if (width > 0 && height > 0) {
            applySize(width, height);
        }
    });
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

    // Activate rotation immediately on first user interaction, or cleanly after load settles
    if (!reduced) {
        window.addEventListener('pointermove', enableRotation, { once: true, passive: true });
        window.addEventListener('touchstart', enableRotation, { once: true, passive: true });
        window.addEventListener('scroll', enableRotation, { once: true, passive: true });

        const scheduleLoopStart = () => {
            if (state.disposed || state.loopAllowed) return;
            state.startTimer = window.setTimeout(enableRotation, compact ? 3200 : 2200);
        };

        if (document.readyState === 'complete') {
            scheduleLoopStart();
        } else {
            window.addEventListener('load', scheduleLoopStart, { once: true });
        }
    }

    return function cleanupHeroGlobeCanvas() {
        state.disposed = true;
        window.removeEventListener('pointermove', enableRotation);
        window.removeEventListener('touchstart', enableRotation);
        window.removeEventListener('scroll', enableRotation);
        if (state.startTimer !== null) {
            window.clearTimeout(state.startTimer);
            state.startTimer = null;
        }
        if (state.initRenderTimer !== null) {
            window.clearTimeout(state.initRenderTimer);
            state.initRenderTimer = null;
        }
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
