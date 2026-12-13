import {
    ACESFilmicToneMapping,
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Clock,
    Color,
    DirectionalLight,
    EdgesGeometry,
    Group,
    IcosahedronGeometry,
    LineBasicMaterial,
    LineSegments,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    OctahedronGeometry,
    PerspectiveCamera,
    PlaneGeometry,
    PointLight,
    Points,
    PointsMaterial,
    SRGBColorSpace,
    Scene,
    TorusGeometry,
    WebGLRenderer,
    WireframeGeometry,
} from 'three';
import { isCompactViewport, isLowPowerDevice, prefersReducedMotion } from './capabilities.js';

/**
 * Creates a crisp procedural CanvasTexture IDE screen texture mapped onto the 3D Laptop display.
 */
function createLaptopScreenTexture() {
    const texCanvas = document.createElement('canvas');
    texCanvas.width = 640;
    texCanvas.height = 400;
    const ctx = texCanvas.getContext('2d');
    const texture = new CanvasTexture(texCanvas);
    texture.colorSpace = SRGBColorSpace;

    const themes = {
        web: { title: 'stack.config.ts', accent: '#3B82F6', secondary: '#34D399', badge: 'PROD' },
        joki: { title: 'joki-pipeline.sh', accent: '#10B981', secondary: '#38BDF8', badge: 'EXEC' },
        seo: { title: 'templates-audit.json', accent: '#818CF8', secondary: '#38BDF8', badge: 'LIVE' },
    };

    function draw(mode = 'web') {
        const theme = themes[mode] || themes.web;

        // Deep obsidian editor surface
        const bgGrad = ctx.createLinearGradient(0, 0, 640, 400);
        bgGrad.addColorStop(0, '#09090B');
        bgGrad.addColorStop(1, '#111827');
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, 640, 400);

        // Subtle grid
        ctx.strokeStyle = 'rgba(255,255,255,0.035)';
        ctx.lineWidth = 1;
        for (let x = 0; x < 640; x += 32) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, 400);
            ctx.stroke();
        }
        for (let y = 0; y < 400; y += 32) {
            ctx.beginPath();
            ctx.moveTo(0, y);
            ctx.lineTo(640, y);
            ctx.stroke();
        }

        // Top window chrome
        ctx.fillStyle = '#18181B';
        ctx.fillRect(0, 0, 640, 44);
        ['#EF4444', '#F59E0B', '#10B981'].forEach((c, i) => {
            ctx.fillStyle = c;
            ctx.beginPath();
            ctx.arc(24 + i * 18, 22, 5, 0, Math.PI * 2);
            ctx.fill();
        });

        ctx.fillStyle = '#A1A1AA';
        ctx.font = '600 15px monospace';
        ctx.fillText(theme.title, 96, 27);

        ctx.fillStyle = theme.accent;
        ctx.fillRect(544, 12, 72, 22);
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '700 12px monospace';
        ctx.fillText(theme.badge, 562, 27);

        // Sidebar panel
        ctx.fillStyle = 'rgba(255,255,255,0.03)';
        ctx.fillRect(0, 44, 148, 356);
        for (let i = 0; i < 6; i++) {
            ctx.fillStyle = i === 1 ? theme.accent : 'rgba(255,255,255,0.16)';
            ctx.fillRect(20, 74 + i * 34, 88 - (i % 3) * 16, 10);
        }

        // Syntax-highlighted animated bars
        const codeRows = [
            { indent: 0, w1: 90, w2: 190, c1: theme.accent, c2: '#E4E4E7' },
            { indent: 24, w1: 110, w2: 165, c1: theme.secondary, c2: '#A1A1AA' },
            { indent: 24, w1: 75, w2: 220, c1: theme.accent, c2: '#60A5FA' },
            { indent: 24, w1: 130, w2: 120, c1: theme.secondary, c2: '#E4E4E7' },
            { indent: 0, w1: 65, w2: 140, c1: theme.accent, c2: '#34D399' },
            { indent: 24, w1: 95, w2: 185, c1: theme.secondary, c2: '#A1A1AA' },
            { indent: 0, w1: 120, w2: 90, c1: theme.accent, c2: '#60A5FA' },
        ];
        codeRows.forEach((row, idx) => {
            const y = 78 + idx * 34;
            ctx.fillStyle = '#52525B';
            ctx.font = '500 12px monospace';
            ctx.fillText(String(idx + 1).padStart(2, '0'), 170, y + 10);

            ctx.fillStyle = row.c1;
            ctx.fillRect(204 + row.indent, y, row.w1, 12);
            ctx.fillStyle = row.c2;
            ctx.fillRect(214 + row.indent + row.w1, y, row.w2, 12);
        });

        // Bottom metrics cards inside 3D monitor
        ctx.fillStyle = 'rgba(37,99,235,0.16)';
        ctx.fillRect(172, 326, 210, 52);
        ctx.fillStyle = theme.accent;
        ctx.fillRect(172, 326, 4, 52);
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '700 14px monospace';
        ctx.fillText('99.9% UPTIME', 192, 357);

        ctx.fillStyle = 'rgba(16,185,129,0.14)';
        ctx.fillRect(398, 326, 212, 52);
        ctx.fillStyle = '#10B981';
        ctx.fillRect(398, 326, 4, 52);
        ctx.fillStyle = '#D1FAE5';
        ctx.font = '700 14px monospace';
        ctx.fillText('WEBGL + 60FPS', 418, 357);

        texture.needsUpdate = true;
    }

    draw('web');
    return { texture, draw };
}

/**
 * Interactive Three.js Hero 3D Sculpture rendered inside the unobstructed #hero-3d-stage viewport.
 */
export function mountHero3D(canvas, fallbackEl = null) {
    if (!canvas || prefersReducedMotion()) {
        if (fallbackEl) fallbackEl.classList.remove('hidden');
        return () => {};
    }

    const hostStage = document.getElementById('hero-3d-stage') || canvas.parentElement;
    const compact = isCompactViewport();
    const lowPower = isLowPowerDevice();

    let renderer;
    try {
        renderer = new WebGLRenderer({
            canvas,
            alpha: true,
            antialias: !lowPower,
            powerPreference: 'high-performance',
        });
    } catch {
        if (fallbackEl) fallbackEl.classList.remove('hidden');
        return () => {};
    }

    const dprCap = compact || lowPower ? 1.5 : 2;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, dprCap));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;

    const scene = new Scene();

    const initRect = hostStage.getBoundingClientRect();
    const initAspect = Math.max(initRect.width, 300) / Math.max(initRect.height, 300);
    const camera = new PerspectiveCamera(36, initAspect, 0.1, 60);
    camera.position.set(0, 0.35, compact ? 7.6 : 6.7);

    // Rich studio volumetric lighting for dark obsidian stage
    const ambientLight = new AmbientLight(0x94a3b8, 0.9);
    scene.add(ambientLight);

    const keyLight = new DirectionalLight(0xffffff, 2.4);
    keyLight.position.set(4.5, 6.5, 6);
    scene.add(keyLight);

    const rimLight = new DirectionalLight(0x38bdf8, 2.6);
    rimLight.position.set(-5.5, 2, -4);
    scene.add(rimLight);

    const fillLight = new DirectionalLight(0x6366f1, 1.4);
    fillLight.position.set(3.5, -4, 3);
    scene.add(fillLight);

    const cursorLight = new PointLight(0x3b82f6, 6.5, 16, 1.3);
    cursorLight.position.set(1.2, 1.5, 3.8);
    scene.add(cursorLight);

    const accentThemes = {
        web: new Color(0x3b82f6),
        joki: new Color(0x10b981),
        seo: new Color(0x818cf8),
    };
    const currentAccent = accentThemes.web.clone();
    const targetAccent = accentThemes.web.clone();

    // Centered master sculpture inside #hero-3d-stage
    const masterGroup = new Group();
    masterGroup.position.set(0, -0.08, 0);
    masterGroup.scale.setScalar(compact ? 0.9 : 1.0);
    scene.add(masterGroup);

    const geometries = [];
    const materials = [];
    const textures = [];
    const trackGeo = (g) => {
        geometries.push(g);
        return g;
    };
    const trackMat = (m) => {
        materials.push(m);
        return m;
    };

    // ---------------------------------------------------------
    // 1. Geodesic Wireframe Sphere & Crystalline Core (Background Depth Halo)
    // ---------------------------------------------------------
    const sphereGroup = new Group();
    sphereGroup.position.set(0.65, 0.25, -1.15);
    masterGroup.add(sphereGroup);

    const outerGeo = trackGeo(new IcosahedronGeometry(1.78, 1));
    const outerWireGeo = trackGeo(new WireframeGeometry(outerGeo));
    const outerWireMat = trackMat(
        new LineBasicMaterial({
            color: 0x3b82f6,
            transparent: true,
            opacity: 0.42,
        })
    );
    sphereGroup.add(new LineSegments(outerWireGeo, outerWireMat));

    const innerCoreGeo = trackGeo(new OctahedronGeometry(0.62, 0));
    const innerCoreMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0x0f172a,
            emissive: 0x2563eb,
            emissiveIntensity: 0.55,
            metalness: 0.85,
            roughness: 0.15,
            clearcoat: 1,
        })
    );
    const coreMesh = new Mesh(innerCoreGeo, innerCoreMat);
    sphereGroup.add(coreMesh);

    // Dual Telemetry Orbital Rings
    const ringMat1 = trackMat(
        new MeshBasicMaterial({
            color: 0x60a5fa,
            transparent: true,
            opacity: 0.52,
        })
    );
    const ring1 = new Mesh(trackGeo(new TorusGeometry(2.15, 0.014, 10, 96)), ringMat1);
    ring1.rotation.set(Math.PI * 0.38, Math.PI * 0.14, 0);
    sphereGroup.add(ring1);

    const ringMat2 = trackMat(
        new MeshBasicMaterial({
            color: 0xa1a1aa,
            transparent: true,
            opacity: 0.24,
        })
    );
    const ring2 = new Mesh(trackGeo(new TorusGeometry(2.48, 0.01, 10, 96)), ringMat2);
    ring2.rotation.set(-Math.PI * 0.26, Math.PI * 0.35, 0.35);
    sphereGroup.add(ring2);

    // Orbiting polyhedra satellites
    const orbitPivot = new Group();
    sphereGroup.add(orbitPivot);

    const satCubeGeo = trackGeo(new BoxGeometry(0.2, 0.2, 0.2));
    const satOctaGeo = trackGeo(new OctahedronGeometry(0.18, 0));
    const satAccentMat = trackMat(
        new MeshStandardMaterial({
            color: 0x60a5fa,
            emissive: 0x2563eb,
            emissiveIntensity: 0.65,
            metalness: 0.4,
            roughness: 0.2,
        })
    );
    const satSteelMat = trackMat(
        new MeshStandardMaterial({
            color: 0xe4e4e7,
            metalness: 0.9,
            roughness: 0.18,
        })
    );

    const satellites = [
        { r: 2.15, a: 0.6, y: 0.35, geo: satOctaGeo, mat: satAccentMat },
        { r: 2.15, a: 3.1, y: -0.4, geo: satCubeGeo, mat: satSteelMat },
        { r: 2.48, a: 4.9, y: 0.22, geo: satCubeGeo, mat: satAccentMat },
    ].map((cfg) => {
        const m = new Mesh(cfg.geo, cfg.mat);
        m.position.set(Math.cos(cfg.a) * cfg.r, cfg.y, Math.sin(cfg.a) * cfg.r);
        orbitPivot.add(m);
        return m;
    });

    // ---------------------------------------------------------
    // 2. Centerpiece 3D Developer Laptop with Live CanvasTexture Screen
    // ---------------------------------------------------------
    const laptopGroup = new Group();
    laptopGroup.position.set(-0.22, -0.35, 0.45);
    laptopGroup.rotation.set(0.22, 0.42, -0.05);
    masterGroup.add(laptopGroup);

    const chassisMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0x27272a,
            metalness: 0.88,
            roughness: 0.22,
            clearcoat: 0.85,
            clearcoatRoughness: 0.12,
        })
    );
    const trimEdgeMat = trackMat(
        new LineBasicMaterial({
            color: 0x60a5fa,
            transparent: true,
            opacity: 0.38,
        })
    );

    const baseGeo = trackGeo(new BoxGeometry(2.35, 0.08, 1.56));
    const baseMesh = new Mesh(baseGeo, chassisMat);
    baseMesh.add(new LineSegments(trackGeo(new EdgesGeometry(baseGeo)), trimEdgeMat));
    laptopGroup.add(baseMesh);

    // Recessed keyboard + glass trackpad
    const kbMesh = new Mesh(
        trackGeo(new PlaneGeometry(1.94, 0.72)),
        trackMat(new MeshStandardMaterial({ color: 0x09090b, roughness: 0.75 }))
    );
    kbMesh.rotation.x = -Math.PI / 2;
    kbMesh.position.set(0, 0.043, -0.18);
    laptopGroup.add(kbMesh);

    const trackpadMesh = new Mesh(
        trackGeo(new PlaneGeometry(0.68, 0.42)),
        trackMat(new MeshPhysicalMaterial({ color: 0x18181b, metalness: 0.4, roughness: 0.15 }))
    );
    trackpadMesh.rotation.x = -Math.PI / 2;
    trackpadMesh.position.set(0, 0.043, 0.45);
    laptopGroup.add(trackpadMesh);

    // Hinged Display Lid + Luminous Procedural Code Texture
    const lidPivot = new Group();
    lidPivot.position.set(0, 0.04, -0.76);
    lidPivot.rotation.x = -0.34;
    laptopGroup.add(lidPivot);

    const lidGeo = trackGeo(new BoxGeometry(2.35, 1.48, 0.055));
    const lidMesh = new Mesh(lidGeo, chassisMat);
    lidMesh.position.set(0, 0.74, 0);
    lidMesh.add(new LineSegments(trackGeo(new EdgesGeometry(lidGeo)), trimEdgeMat));
    lidPivot.add(lidMesh);

    const screenTexCtrl = createLaptopScreenTexture();
    textures.push(screenTexCtrl.texture);

    const screenGeo = trackGeo(new PlaneGeometry(2.14, 1.3));
    const screenMat = trackMat(
        new MeshBasicMaterial({
            map: screenTexCtrl.texture,
        })
    );
    const screenMesh = new Mesh(screenGeo, screenMat);
    screenMesh.position.set(0, 0.74, 0.031);
    lidPivot.add(screenMesh);

    // Floating holographic UI telemetry slab above keyboard
    const holoGroup = new Group();
    holoGroup.position.set(-1.32, 1.05, 0.55);
    holoGroup.rotation.set(0.12, 0.35, -0.06);
    masterGroup.add(holoGroup);

    const holoCardGeo = trackGeo(new BoxGeometry(0.95, 0.62, 0.035));
    const holoCardMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0x1e293b,
            emissive: 0x1d4ed8,
            emissiveIntensity: 0.25,
            transparent: true,
            opacity: 0.78,
            metalness: 0.25,
            roughness: 0.1,
            clearcoat: 1,
        })
    );
    const holoCard = new Mesh(holoCardGeo, holoCardMat);
    holoCard.add(
        new LineSegments(
            trackGeo(new EdgesGeometry(holoCardGeo)),
            trackMat(new LineBasicMaterial({ color: 0x60a5fa, transparent: true, opacity: 0.75 }))
        )
    );
    holoGroup.add(holoCard);

    // Holographic chart bars on the floating card
    const miniBarsMat = trackMat(new MeshBasicMaterial({ color: 0x38bdf8 }));
    [0.14, 0.28, 0.2, 0.36].forEach((h, idx) => {
        const bar = new Mesh(trackGeo(new BoxGeometry(0.1, h, 0.02)), miniBarsMat);
        bar.position.set(-0.24 + idx * 0.16, -0.22 + h / 2, 0.03);
        holoGroup.add(bar);
    });

    // ---------------------------------------------------------
    // 3. Spatial Luminous Particle Starfield inside 3D Stage
    // ---------------------------------------------------------
    const particleCount = compact || lowPower ? 140 : 320;
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);

    const cLight = new Color(0xe4e4e7);
    const cBlue = new Color(0x3b82f6);
    const cCyan = new Color(0x38bdf8);

    for (let i = 0; i < particleCount; i++) {
        const i3 = i * 3;
        positions[i3] = (Math.random() - 0.5) * 9.5;
        positions[i3 + 1] = (Math.random() - 0.5) * 6.5;
        positions[i3 + 2] = (Math.random() - 0.5) * 5.5 - 0.5;

        const chosen = i % 3 === 0 ? cBlue : i % 3 === 1 ? cCyan : cLight;
        colors[i3] = chosen.r;
        colors[i3 + 1] = chosen.g;
        colors[i3 + 2] = chosen.b;
    }

    const particleGeo = trackGeo(new BufferGeometry());
    particleGeo.setAttribute('position', new BufferAttribute(positions, 3));
    particleGeo.setAttribute('color', new BufferAttribute(colors, 3));

    const particleMat = trackMat(
        new PointsMaterial({
            size: compact ? 0.05 : 0.042,
            vertexColors: true,
            transparent: true,
            opacity: 0.78,
            sizeAttenuation: true,
            depthWrite: false,
        })
    );
    const particles = new Points(particleGeo, particleMat);
    scene.add(particles);

    // ---------------------------------------------------------
    // 4. Interaction, Tab Morphing, Resize, Visibility, Disposal
    // ---------------------------------------------------------
    let pointerX = 0;
    let pointerY = 0;
    let smoothX = 0;
    let smoothY = 0;
    let dragOffsetY = 0;
    let dragOffsetX = 0;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let scrollRatio = 0;
    let rafId = null;
    let isInViewport = true;
    let disposed = false;

    const resizeRenderer = () => {
        if (disposed || !hostStage) return;
        const r = hostStage.getBoundingClientRect();
        const w = Math.max(r.width, 280);
        const h = Math.max(r.height, 280);
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };

    const resizeObserver = new ResizeObserver(resizeRenderer);
    resizeObserver.observe(hostStage);
    resizeRenderer();

    const onPointerMove = (e) => {
        const r = hostStage.getBoundingClientRect();
        if (!r.width || !r.height) return;
        pointerX = ((e.clientX - r.left) / r.width) * 2 - 1;
        pointerY = -(((e.clientY - r.top) / r.height) * 2 - 1);

        if (isDragging) {
            dragOffsetY += (e.clientX - dragStartX) * 0.006;
            dragOffsetX = MathUtils.clamp(dragOffsetX + (e.clientY - dragStartY) * 0.004, -0.45, 0.45);
            dragStartX = e.clientX;
            dragStartY = e.clientY;
        }
    };

    const onPointerDown = (e) => {
        if (e.target.closest('a, button')) return;
        isDragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
    };

    const onPointerUp = () => {
        isDragging = false;
    };

    const onScrollUpdate = () => {
        const r = hostStage.getBoundingClientRect();
        scrollRatio = MathUtils.clamp(-r.top / Math.max(r.height, 1), 0, 1);
    };

    const onTabChange = (e) => {
        const mode = e.detail;
        if (accentThemes[mode]) {
            targetAccent.copy(accentThemes[mode]);
            screenTexCtrl.draw(mode);
        }
    };

    hostStage.addEventListener('pointermove', onPointerMove, { passive: true });
    hostStage.addEventListener('pointerdown', onPointerDown, { passive: true });
    window.addEventListener('pointerup', onPointerUp, { passive: true });
    window.addEventListener('scroll', onScrollUpdate, { passive: true });
    window.addEventListener('hero:tab-change', onTabChange);

    const intersectionObserver = new IntersectionObserver(
        (entries) => {
            isInViewport = entries[0]?.isIntersecting ?? true;
            if (isInViewport && !document.hidden && rafId === null && !disposed) {
                startLoop();
            }
        },
        { threshold: 0.02 }
    );
    intersectionObserver.observe(hostStage);

    const onVisibilityChange = () => {
        if (!document.hidden && isInViewport && rafId === null && !disposed) {
            startLoop();
        }
    };
    document.addEventListener('visibilitychange', onVisibilityChange);

    const onContextLost = (e) => {
        e.preventDefault();
        if (rafId !== null) cancelAnimationFrame(rafId);
        rafId = null;
        if (fallbackEl) fallbackEl.classList.remove('hidden');
    };
    canvas.addEventListener('webglcontextlost', onContextLost);

    const clock = new Clock();

    function renderFrame() {
        if (disposed || !isInViewport || document.hidden) {
            rafId = null;
            return;
        }

        const elapsed = clock.getElapsedTime();

        smoothX += (pointerX - smoothX) * 0.06;
        smoothY += (pointerY - smoothY) * 0.06;
        if (!isDragging) {
            dragOffsetY *= 0.96;
            dragOffsetX *= 0.96;
        }

        currentAccent.lerp(targetAccent, 0.06);
        outerWireMat.color.copy(currentAccent);
        ringMat1.color.copy(currentAccent);
        innerCoreMat.emissive.copy(currentAccent);
        satAccentMat.color.copy(currentAccent);
        satAccentMat.emissive.copy(currentAccent);
        cursorLight.color.copy(currentAccent);

        // Animate background geodesic core & rings
        sphereGroup.rotation.y = elapsed * 0.18 + smoothX * 0.35 + dragOffsetY;
        sphereGroup.rotation.x = Math.sin(elapsed * 0.3) * 0.08 + smoothY * 0.2 + dragOffsetX;
        coreMesh.rotation.y = -elapsed * 0.4;
        ring1.rotation.z = elapsed * 0.24;
        ring2.rotation.z = -elapsed * 0.16;
        orbitPivot.rotation.y = elapsed * 0.34;
        satellites.forEach((s, i) => {
            s.rotation.x = elapsed * (0.7 + i * 0.2);
            s.rotation.y = elapsed * 0.5;
        });

        // Animate foreground 3D Developer Laptop & Holographic UI Card
        laptopGroup.position.y = -0.35 + Math.sin(elapsed * 1.2) * 0.07;
        laptopGroup.rotation.y = 0.42 + smoothX * 0.26 + dragOffsetY * 0.7;
        laptopGroup.rotation.x = 0.22 - smoothY * 0.16 + dragOffsetX * 0.5;

        holoGroup.position.y = 1.05 + Math.cos(elapsed * 1.45) * 0.08;
        holoGroup.rotation.y = 0.35 + smoothX * 0.22;

        // Cursor-tracking dynamic light & smooth camera framing
        cursorLight.position.x = smoothX * 3.2;
        cursorLight.position.y = 0.6 + smoothY * 2.2;

        camera.position.x = smoothX * 0.3;
        camera.position.y = 0.35 + smoothY * 0.18 - scrollRatio * 0.55;
        camera.position.z = (compact ? 7.6 : 6.7) + scrollRatio * 1.2;
        camera.lookAt(0, 0.15, 0);

        particles.rotation.y = elapsed * 0.03 + smoothX * 0.06;

        renderer.render(scene, camera);
        rafId = requestAnimationFrame(renderFrame);
    }

    function startLoop() {
        if (rafId === null && !disposed) {
            rafId = requestAnimationFrame(renderFrame);
        }
    }

    canvas.dataset.threeReady = 'true';
    startLoop();

    return function cleanupHero3D() {
        disposed = true;
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        hostStage.removeEventListener('pointermove', onPointerMove);
        hostStage.removeEventListener('pointerdown', onPointerDown);
        window.removeEventListener('pointerup', onPointerUp);
        window.removeEventListener('scroll', onScrollUpdate);
        window.removeEventListener('hero:tab-change', onTabChange);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        canvas.removeEventListener('webglcontextlost', onContextLost);

        textures.forEach((t) => t.dispose());
        geometries.forEach((g) => g.dispose());
        materials.forEach((m) => m.dispose());
        renderer.dispose();
    };
}
