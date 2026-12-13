import {
    ACESFilmicToneMapping,
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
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

const THREE = {
    ACESFilmicToneMapping,
    AmbientLight,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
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
};

/**
 * Interactive Three.js Hero 3D Sculpture & Particle Field.
 * Combines:
 * - Sculptural geodesic digital sphere & crystal core
 * - Floating anodized 3D developer laptop & holographic code slabs
 * - Dual orbital telemetry rings with orbiting polyhedral nodes
 * - Spatial GPU particle network with cursor lighting & scroll parallax
 *
 * Designed for light studio canvas (#FAFAFA) with dynamic accent themes
 * synced with the Hero Studio Workspace tabs.
 */
export function mountHero3D(canvas, fallbackEl = null) {
    if (!canvas || prefersReducedMotion()) {
        if (fallbackEl) fallbackEl.classList.remove('hidden');
        return () => {};
    }

    const hostSection = canvas.closest('section') || canvas.parentElement;
    const compact = isCompactViewport();
    const lowPower = isLowPowerDevice();

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: !lowPower,
            powerPreference: 'high-performance',
        });
    } catch {
        if (fallbackEl) fallbackEl.classList.remove('hidden');
        return () => {};
    }

    const dprCap = compact || lowPower ? 1.35 : 2;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, dprCap));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;

    const scene = new THREE.Scene();

    const rect = hostSection.getBoundingClientRect();
    const aspect = Math.max(rect.width, 320) / Math.max(rect.height, 420);
    const camera = new THREE.PerspectiveCamera(compact ? 48 : 38, aspect, 0.1, 80);
    camera.position.set(0, 0.25, compact ? 11.2 : 9.4);

    // Lighting setup (bright architectural key + cool rim + interactive cursor point light)
    const ambientLight = new THREE.AmbientLight(0xffffff, 1.35);
    scene.add(ambientLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 2.2);
    keyLight.position.set(5, 8, 7);
    scene.add(keyLight);

    const rimLight = new THREE.DirectionalLight(0x3b82f6, 1.85);
    rimLight.position.set(-6, -3, 4);
    scene.add(rimLight);

    const cursorLight = new THREE.PointLight(0x2563eb, 4.5, 18, 1.4);
    cursorLight.position.set(2.5, 1.8, 4.5);
    scene.add(cursorLight);

    // Accent palette map tied to Workspace Switcher tabs
    const accentThemes = {
        web: new THREE.Color(0x2563eb),
        joki: new THREE.Color(0x059669),
        seo: new THREE.Color(0x4f46e5),
    };
    const currentAccent = accentThemes.web.clone();
    const targetAccent = accentThemes.web.clone();

    // Master stage container positioned cleanly to frame Hero right side on desktop without colliding with left editorial copy
    const masterGroup = new THREE.Group();
    masterGroup.position.set(compact ? 0.2 : 2.85, compact ? -1.05 : 0.16, 0);
    masterGroup.scale.setScalar(compact ? 0.68 : 0.94);
    scene.add(masterGroup);

    // Disposables registry for clean teardown
    const geometries = [];
    const materials = [];
    const trackGeo = (g) => {
        geometries.push(g);
        return g;
    };
    const trackMat = (m) => {
        materials.push(m);
        return m;
    };

    // ---------------------------------------------------------
    // 1. Geodesic Digital Sphere & Crystalline Core
    // ---------------------------------------------------------
    const sphereGroup = new THREE.Group();
    sphereGroup.position.set(0.35, 0.2, -0.4);
    masterGroup.add(sphereGroup);

    const outerGeo = trackGeo(new THREE.IcosahedronGeometry(1.92, 1));
    const outerWireGeo = trackGeo(new THREE.WireframeGeometry(outerGeo));
    const outerWireMat = trackMat(
        new THREE.LineBasicMaterial({
            color: 0x2563eb,
            transparent: true,
            opacity: 0.38,
        })
    );
    const outerWireMesh = new THREE.LineSegments(outerWireGeo, outerWireMat);
    sphereGroup.add(outerWireMesh);

    const midCageGeo = trackGeo(new THREE.IcosahedronGeometry(1.48, 0));
    const midEdgesGeo = trackGeo(new THREE.EdgesGeometry(midCageGeo));
    const midEdgesMat = trackMat(
        new THREE.LineBasicMaterial({
            color: 0x18181b,
            transparent: true,
            opacity: 0.24,
        })
    );
    const midEdgesMesh = new THREE.LineSegments(midEdgesGeo, midEdgesMat);
    sphereGroup.add(midEdgesMesh);

    const coreGeo = trackGeo(new THREE.OctahedronGeometry(0.92, 0));
    const coreMat = trackMat(
        new THREE.MeshPhysicalMaterial({
            color: 0x18181b,
            emissive: 0x1d4ed8,
            emissiveIntensity: 0.22,
            metalness: 0.65,
            roughness: 0.2,
            clearcoat: 0.9,
            clearcoatRoughness: 0.12,
        })
    );
    const coreMesh = new THREE.Mesh(coreGeo, coreMat);
    sphereGroup.add(coreMesh);

    // ---------------------------------------------------------
    // 2. Dual Orbital Telemetry Rings + Orbiting Code Nodes
    // ---------------------------------------------------------
    const ringMatPrimary = trackMat(
        new THREE.MeshBasicMaterial({
            color: 0x2563eb,
            transparent: true,
            opacity: 0.42,
        })
    );
    const ringGeo1 = trackGeo(new THREE.TorusGeometry(2.55, 0.015, 8, 96));
    const orbitalRing1 = new THREE.Mesh(ringGeo1, ringMatPrimary);
    orbitalRing1.rotation.set(Math.PI * 0.38, Math.PI * 0.14, 0);
    sphereGroup.add(orbitalRing1);

    const ringMatSecondary = trackMat(
        new THREE.MeshBasicMaterial({
            color: 0x52525b,
            transparent: true,
            opacity: 0.28,
        })
    );
    const ringGeo2 = trackGeo(new THREE.TorusGeometry(2.95, 0.011, 8, 96));
    const orbitalRing2 = new THREE.Mesh(ringGeo2, ringMatSecondary);
    orbitalRing2.rotation.set(-Math.PI * 0.28, Math.PI * 0.35, 0.4);
    sphereGroup.add(orbitalRing2);

    // Orbiting tech satellite polyhedra
    const orbitPivot = new THREE.Group();
    sphereGroup.add(orbitPivot);

    const nodeCubeGeo = trackGeo(new THREE.BoxGeometry(0.24, 0.24, 0.24));
    const nodeOctaGeo = trackGeo(new THREE.OctahedronGeometry(0.2, 0));
    const nodeDarkMat = trackMat(
        new THREE.MeshStandardMaterial({
            color: 0x09090b,
            metalness: 0.7,
            roughness: 0.25,
        })
    );
    const nodeAccentMat = trackMat(
        new THREE.MeshStandardMaterial({
            color: 0x2563eb,
            emissive: 0x2563eb,
            emissiveIntensity: 0.45,
            metalness: 0.35,
            roughness: 0.25,
        })
    );

    const satelliteConfigs = [
        { radius: 2.55, angle: 0.4, yOffset: 0.35, geo: nodeAccentMat, shape: nodeOctaGeo, speed: 0.55 },
        { radius: 2.55, angle: 2.6, yOffset: -0.45, geo: nodeDarkMat, shape: nodeCubeGeo, speed: -0.4 },
        { radius: 2.95, angle: 4.5, yOffset: 0.2, geo: nodeAccentMat, shape: nodeCubeGeo, speed: 0.35 },
    ];

    const satellites = satelliteConfigs.map((cfg) => {
        const mesh = new THREE.Mesh(cfg.shape, cfg.geo);
        mesh.position.set(
            Math.cos(cfg.angle) * cfg.radius,
            cfg.yOffset,
            Math.sin(cfg.angle) * cfg.radius
        );
        orbitPivot.add(mesh);
        return { mesh, ...cfg };
    });

    // ---------------------------------------------------------
    // 3. Floating Isometric 3D Developer Laptop + Holographic Slabs
    // ---------------------------------------------------------
    const laptopRig = new THREE.Group();
    laptopRig.position.set(-0.92, -0.78, 1.35);
    laptopRig.rotation.set(0.24, -0.48, 0.08);
    masterGroup.add(laptopRig);

    const chassisMat = trackMat(
        new THREE.MeshPhysicalMaterial({
            color: 0x18181b,
            metalness: 0.72,
            roughness: 0.26,
            clearcoat: 0.65,
        })
    );
    const deckGeo = trackGeo(new THREE.BoxGeometry(1.7, 0.07, 1.15));
    const deckMesh = new THREE.Mesh(deckGeo, chassisMat);
    laptopRig.add(deckMesh);

    const keyboardGeo = trackGeo(new THREE.PlaneGeometry(1.36, 0.56));
    const keyboardMat = trackMat(
        new THREE.MeshBasicMaterial({
            color: 0x27272a,
        })
    );
    const keyboardMesh = new THREE.Mesh(keyboardGeo, keyboardMat);
    keyboardMesh.rotation.x = -Math.PI / 2;
    keyboardMesh.position.set(0, 0.038, -0.1);
    laptopRig.add(keyboardMesh);

    // Hinged lid
    const lidPivot = new THREE.Group();
    lidPivot.position.set(0, 0.035, -0.56);
    lidPivot.rotation.x = -0.34;
    laptopRig.add(lidPivot);

    const lidGeo = trackGeo(new THREE.BoxGeometry(1.7, 1.08, 0.05));
    const lidMesh = new THREE.Mesh(lidGeo, chassisMat);
    lidMesh.position.set(0, 0.54, 0);
    lidPivot.add(lidMesh);

    const screenGeo = trackGeo(new THREE.PlaneGeometry(1.52, 0.9));
    const screenMat = trackMat(
        new THREE.MeshStandardMaterial({
            color: 0x09090b,
            emissive: 0x1e3a8a,
            emissiveIntensity: 0.65,
            roughness: 0.25,
        })
    );
    const screenMesh = new THREE.Mesh(screenGeo, screenMat);
    screenMesh.position.set(0, 0.54, 0.028);
    lidPivot.add(screenMesh);

    // Floating holographic UI code lines hovering above screen
    const codeBarsGroup = new THREE.Group();
    codeBarsGroup.position.set(0, 0.54, 0.14);
    lidPivot.add(codeBarsGroup);

    const barMatPrimary = trackMat(
        new THREE.MeshBasicMaterial({
            color: 0x3b82f6,
            transparent: true,
            opacity: 0.9,
        })
    );
    const barMatEmerald = trackMat(
        new THREE.MeshBasicMaterial({
            color: 0x10b981,
            transparent: true,
            opacity: 0.85,
        })
    );

    const barSpecs = [
        { w: 0.85, y: 0.22, x: -0.22, z: 0.03, mat: barMatPrimary },
        { w: 1.05, y: 0.06, x: -0.08, z: 0.06, mat: barMatEmerald },
        { w: 0.68, y: -0.1, x: -0.26, z: 0.02, mat: barMatPrimary },
    ];
    barSpecs.forEach((b) => {
        const bg = trackGeo(new THREE.BoxGeometry(b.w, 0.065, 0.018));
        const bm = new THREE.Mesh(bg, b.mat);
        bm.position.set(b.x, b.y, b.z);
        codeBarsGroup.add(bm);
    });

    // Subtle floating code-card prism near upper left of cluster
    const prismGeo = trackGeo(new THREE.BoxGeometry(0.68, 0.44, 0.04));
    const prismEdgesGeo = trackGeo(new THREE.EdgesGeometry(prismGeo));
    const prismMesh = new THREE.Mesh(
        prismGeo,
        trackMat(
            new THREE.MeshPhysicalMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.55,
                metalness: 0.1,
                roughness: 0.15,
            })
        )
    );
    prismMesh.add(
        new THREE.LineSegments(
            prismEdgesGeo,
            trackMat(new THREE.LineBasicMaterial({ color: 0x2563eb, transparent: true, opacity: 0.45 }))
        )
    );
    prismMesh.position.set(-1.55, 1.55, 0.7);
    prismMesh.rotation.set(0.18, 0.35, -0.12);
    masterGroup.add(prismMesh);

    // ---------------------------------------------------------
    // 4. Spatial Particle Cloud (GPU BufferGeometry)
    // ---------------------------------------------------------
    const particleCount = compact || lowPower ? 120 : 300;
    const positions = new Float32Array(particleCount * 3);
    const colors = new Float32Array(particleCount * 3);

    const cCobalt = new THREE.Color(0x2563eb);
    const cSlate = new THREE.Color(0x52525b);
    const cIndigo = new THREE.Color(0x4f46e5);

    for (let i = 0; i < particleCount; i++) {
        const i3 = i * 3;
        positions[i3] = (Math.random() - 0.5) * 14;
        positions[i3 + 1] = (Math.random() - 0.5) * 8.5;
        positions[i3 + 2] = (Math.random() - 0.5) * 7 - 0.8;

        const chosen = i % 3 === 0 ? cCobalt : i % 3 === 1 ? cIndigo : cSlate;
        colors[i3] = chosen.r;
        colors[i3 + 1] = chosen.g;
        colors[i3 + 2] = chosen.b;
    }

    const particleGeo = trackGeo(new THREE.BufferGeometry());
    particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    particleGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const particleMat = trackMat(
        new THREE.PointsMaterial({
            size: compact ? 0.055 : 0.048,
            vertexColors: true,
            transparent: true,
            opacity: 0.65,
            sizeAttenuation: true,
            depthWrite: false,
        })
    );
    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);

    // ---------------------------------------------------------
    // 5. Interaction State, Tab Coupling, Resize, Visibility
    // ---------------------------------------------------------
    let pointerX = 0;
    let pointerY = 0;
    let smoothX = 0;
    let smoothY = 0;
    let scrollRatio = 0;
    let dragOffsetY = 0;
    let dragOffsetX = 0;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;

    let rafId = null;
    let isInViewport = true;
    let disposed = false;

    const resizeRenderer = () => {
        if (disposed || !hostSection) return;
        const r = hostSection.getBoundingClientRect();
        const w = Math.max(r.width, 300);
        const h = Math.max(r.height, 420);
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };

    const resizeObserver = new ResizeObserver(resizeRenderer);
    resizeObserver.observe(hostSection);
    resizeRenderer();

    const onPointerMove = (e) => {
        const r = hostSection.getBoundingClientRect();
        if (!r.width || !r.height) return;
        pointerX = ((e.clientX - r.left) / r.width) * 2 - 1;
        pointerY = -(((e.clientY - r.top) / r.height) * 2 - 1);

        if (isDragging) {
            const dx = e.clientX - dragStartX;
            const dy = e.clientY - dragStartY;
            dragOffsetY += dx * 0.0045;
            dragOffsetX = THREE.MathUtils.clamp(dragOffsetX + dy * 0.003, -0.45, 0.45);
            dragStartX = e.clientX;
            dragStartY = e.clientY;
        }
    };

    const onPointerDown = (e) => {
        if (e.target.closest('a, button, input, select, textarea')) return;
        isDragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
    };

    const onPointerUp = () => {
        isDragging = false;
    };

    const onScrollUpdate = () => {
        const r = hostSection.getBoundingClientRect();
        const progress = THREE.MathUtils.clamp(-r.top / Math.max(r.height, 1), 0, 1);
        scrollRatio = progress;
    };

    const onTabChange = (e) => {
        const tab = e.detail;
        if (accentThemes[tab]) {
            targetAccent.copy(accentThemes[tab]);
        }
    };

    hostSection.addEventListener('pointermove', onPointerMove, { passive: true });
    hostSection.addEventListener('pointerdown', onPointerDown, { passive: true });
    window.addEventListener('pointerup', onPointerUp, { passive: true });
    window.addEventListener('scroll', onScrollUpdate, { passive: true });
    window.addEventListener('hero:tab-change', onTabChange);

    // Pause loop automatically when off-screen or hidden tab
    const intersectionObserver = new IntersectionObserver(
        (entries) => {
            const entry = entries[0];
            isInViewport = entry ? entry.isIntersecting : true;
            if (isInViewport && !document.hidden && rafId === null && !disposed) {
                startLoop();
            }
        },
        { threshold: 0.02 }
    );
    intersectionObserver.observe(hostSection);

    const onVisibilityChange = () => {
        if (!document.hidden && isInViewport && rafId === null && !disposed) {
            startLoop();
        }
    };
    document.addEventListener('visibilitychange', onVisibilityChange);

    // Handle context loss gracefully
    const onContextLost = (e) => {
        e.preventDefault();
        if (rafId !== null) cancelAnimationFrame(rafId);
        rafId = null;
        if (fallbackEl) fallbackEl.classList.remove('hidden');
    };
    canvas.addEventListener('webglcontextlost', onContextLost);

    const clock = new THREE.Clock();

    function renderFrame() {
        if (disposed || !isInViewport || document.hidden) {
            rafId = null;
            return;
        }

        const elapsed = clock.getElapsedTime();

        // Smooth cursor & drag damping
        smoothX += (pointerX - smoothX) * 0.055;
        smoothY += (pointerY - smoothY) * 0.055;
        if (!isDragging) {
            dragOffsetY *= 0.96;
            dragOffsetX *= 0.96;
        }

        // Smooth color morph between Hero tabs
        currentAccent.lerp(targetAccent, 0.06);
        outerWireMat.color.copy(currentAccent);
        ringMatPrimary.color.copy(currentAccent);
        nodeAccentMat.color.copy(currentAccent);
        nodeAccentMat.emissive.copy(currentAccent);
        cursorLight.color.copy(currentAccent);

        // Animate geodesic sphere & inner crystal core
        sphereGroup.rotation.y = elapsed * 0.14 + smoothX * 0.32 + dragOffsetY;
        sphereGroup.rotation.x = Math.sin(elapsed * 0.25) * 0.1 + smoothY * 0.18 + dragOffsetX;
        coreMesh.rotation.y = -elapsed * 0.32;
        coreMesh.rotation.z = Math.sin(elapsed * 0.4) * 0.25;

        orbitalRing1.rotation.z = elapsed * 0.22;
        orbitalRing2.rotation.z = -elapsed * 0.18;

        orbitPivot.rotation.y = elapsed * 0.28;
        satellites.forEach((sat, idx) => {
            sat.mesh.rotation.x = elapsed * (0.6 + idx * 0.2);
            sat.mesh.rotation.y = elapsed * (0.4 + idx * 0.15);
        });

        // Animate floating laptop & holographic code prism
        laptopRig.position.y = -0.78 + Math.sin(elapsed * 1.15) * 0.09;
        laptopRig.rotation.y = -0.48 + smoothX * 0.22 + dragOffsetY * 0.5;
        laptopRig.rotation.x = 0.24 - smoothY * 0.14;
        codeBarsGroup.position.z = 0.14 + Math.sin(elapsed * 2) * 0.025;

        prismMesh.position.y = 1.55 + Math.cos(elapsed * 1.3) * 0.08;
        prismMesh.rotation.z = -0.12 + Math.sin(elapsed * 0.9) * 0.05;

        // Parallax camera & dynamic cursor light
        cursorLight.position.x = 2.4 + smoothX * 3.8;
        cursorLight.position.y = 1.2 + smoothY * 2.6;

        camera.position.x = smoothX * 0.38;
        camera.position.y = 0.25 + smoothY * 0.22 - scrollRatio * 0.95;
        camera.position.z = (compact ? 11.2 : 9.4) + scrollRatio * 1.85;
        camera.lookAt(compact ? 0 : 0.9, -scrollRatio * 0.4, 0);

        // Gentle particle drift
        particles.rotation.y = elapsed * 0.025 + smoothX * 0.08;
        particles.position.y = scrollRatio * 0.8;

        renderer.render(scene, camera);
        rafId = requestAnimationFrame(renderFrame);
    }

    function startLoop() {
        if (rafId === null && !disposed) {
            rafId = requestAnimationFrame(renderFrame);
        }
    }

    // Expose safe reference so hero tabs or tests can inspect active WebGL stage
    canvas.dataset.threeReady = 'true';
    startLoop();

    // Cleanup function
    return function cleanupHero3D() {
        disposed = true;
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        hostSection.removeEventListener('pointermove', onPointerMove);
        hostSection.removeEventListener('pointerdown', onPointerDown);
        window.removeEventListener('pointerup', onPointerUp);
        window.removeEventListener('scroll', onScrollUpdate);
        window.removeEventListener('hero:tab-change', onTabChange);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        canvas.removeEventListener('webglcontextlost', onContextLost);

        geometries.forEach((g) => g.dispose());
        materials.forEach((m) => m.dispose());
        renderer.dispose();
    };
}
