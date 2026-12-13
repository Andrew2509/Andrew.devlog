import {
    ACESFilmicToneMapping,
    AdditiveBlending,
    AmbientLight,
    BackSide,
    BoxGeometry,
    BufferAttribute,
    BufferGeometry,
    CanvasTexture,
    Clock,
    Color,
    DirectionalLight,
    DoubleSide,
    ExtrudeGeometry,
    Group,
    HemisphereLight,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    PMREMGenerator,
    PerspectiveCamera,
    PlaneGeometry,
    PointLight,
    Points,
    PointsMaterial,
    SRGBColorSpace,
    Scene,
    ShaderMaterial,
    Shape,
    SphereGeometry,
    Sprite,
    SpriteMaterial,
    TorusGeometry,
    WebGLRenderer,
} from 'three';
import { isCompactViewport, isLowPowerDevice, prefersReducedMotion } from './capabilities.js';

/**
 * Generates a bright white + ice-blue (#DCEBFF) + electric-blue (#1677FF)
 * studio reflection environment map via PMREMGenerator.
 * Gives MeshPhysicalMaterial glass panels, globe & brushed aluminum realistic specular reflections.
 */
function buildGlassStudioEnvironment(renderer) {
    const pmrem = new PMREMGenerator(renderer);
    pmrem.compileEquirectangularShader();

    const envScene = new Scene();
    // Deep sapphire studio backdrop + crisp high-contrast white/electric-blue softboxes
    // creates sharp specular glass reflections without washing glass surfaces pale grey.
    envScene.background = new Color(0x1d4ed8);

    const panels = [
        // Bright overhead white softbox for crisp top bevel speculars
        { pos: [0, 8.5, 2], rot: [Math.PI / 2, 0, 0], size: [14, 7], color: 0xffffff },
        // Left crisp white studio strip reflector
        { pos: [-9.5, 2.5, 4], rot: [0, Math.PI / 2.2, 0], size: [6, 12], color: 0xffffff },
        // Right electric-blue rim reflector (#1677FF)
        { pos: [9, 1, 2], rot: [0, -Math.PI / 2.2, 0], size: [12, 12], color: 0x1677ff },
        // Rear deep-navy blue contrast wall (#07152F) for optical glass depth
        { pos: [0, -1, -10], rot: [0, 0, 0], size: [22, 16], color: 0x07152f },
        // Front narrow white specular streak for glossy screen & curved glass glints
        { pos: [-2.5, 4.5, 10], rot: [0, Math.PI, 0], size: [11, 2.4], color: 0xffffff },
        // Lower ice-blue bounce floor
        { pos: [0, -8, 0], rot: [-Math.PI / 2, 0, 0], size: [18, 18], color: 0x93c5fd },
    ];

    const disposables = [];
    panels.forEach((p) => {
        const g = new PlaneGeometry(p.size[0], p.size[1]);
        const m = new MeshBasicMaterial({ color: p.color, side: DoubleSide });
        const mesh = new Mesh(g, m);
        mesh.position.set(...p.pos);
        mesh.rotation.set(...p.rot);
        envScene.add(mesh);
        disposables.push(g, m);
    });

    const envRT = pmrem.fromScene(envScene, 0.04);
    disposables.forEach((d) => d.dispose());
    pmrem.dispose();

    return envRT;
}

/**
 * Helper to create a smooth rounded-rectangle 2D Shape for ExtrudeGeometry (beveled 3D glass & laptop chassis).
 */
function createRoundedRectShape(width, height, radius) {
    const s = new Shape();
    const x = -width / 2;
    const y = -height / 2;
    const r = Math.min(radius, width / 2, height / 2);

    s.moveTo(x + r, y);
    s.lineTo(x + width - r, y);
    s.quadraticCurveTo(x + width, y, x + width, y + r);
    s.lineTo(x + width, y + height - r);
    s.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
    s.lineTo(x + r, y + height);
    s.quadraticCurveTo(x, y + height, x, y + height - r);
    s.lineTo(x, y + r);
    s.quadraticCurveTo(x, y, x + r, y);
    return s;
}

/**
 * Creates a rounded beveled 3D slab centered at origin (0, 0, 0).
 */
function createBeveledSlabGeometry(width, height, depth, radius, bevelSize = 0.032, bevelThickness = 0.032, bevelSegments = 4) {
    const shape = createRoundedRectShape(width - bevelSize * 2, height - bevelSize * 2, Math.max(0.02, radius - bevelSize));
    const geo = new ExtrudeGeometry(shape, {
        depth,
        bevelEnabled: true,
        bevelSegments,
        steps: 1,
        bevelSize,
        bevelThickness,
        curveSegments: 16,
    });
    geo.center();
    return geo;
}

/**
 * Procedural high-DPI Dark Navy (#07152F) IDE + "Build / Deploy / Scale" screen texture.
 */
function createLaptopScreenTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 640;
    const ctx = canvas.getContext('2d');

    // Dark Navy (#07152F) rich gradient
    const bg = ctx.createLinearGradient(0, 0, 1024, 640);
    bg.addColorStop(0, '#061126');
    bg.addColorStop(0.55, '#07152F');
    bg.addColorStop(1, '#0A214B');
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, 1024, 640);

    // Ambient electric-blue glow inside screen right
    const glow = ctx.createRadialGradient(770, 310, 30, 770, 310, 330);
    glow.addColorStop(0, 'rgba(22, 119, 255, 0.36)');
    glow.addColorStop(1, 'rgba(22, 119, 255, 0)');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, 1024, 640);

    // Top studio bar
    ctx.fillStyle = 'rgba(255, 255, 255, 0.04)';
    ctx.fillRect(0, 0, 1024, 72);
    ctx.fillStyle = 'rgba(220, 235, 255, 0.1)';
    ctx.fillRect(0, 71, 1024, 1);

    // Brand avatar glow + studio title
    ctx.fillStyle = '#1677FF';
    ctx.beginPath();
    ctx.arc(48, 36, 15, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = '#DCEBFF';
    ctx.lineWidth = 2.5;
    ctx.beginPath();
    ctx.arc(48, 36, 7, 0, Math.PI * 1.5);
    ctx.stroke();

    ctx.fillStyle = '#DCEBFF';
    ctx.font = '600 22px ui-monospace, SFMono-Regular, monospace';
    ctx.fillText('andrew-devlog.studio', 112, 43);

    // Top-right notification bell + glowing user badge
    ctx.strokeStyle = '#93C5FD';
    ctx.lineWidth = 2.2;
    ctx.beginPath();
    ctx.arc(902, 36, 9, Math.PI, 0);
    ctx.lineTo(913, 44);
    ctx.lineTo(891, 44);
    ctx.closePath();
    ctx.stroke();

    ctx.fillStyle = '#38BDF8';
    ctx.beginPath();
    ctx.arc(954, 36, 14, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#07152F';
    ctx.beginPath();
    ctx.arc(954, 32, 4.5, 0, Math.PI * 2);
    ctx.fill();

    // Left glass icon sidebar
    ctx.fillStyle = 'rgba(255, 255, 255, 0.035)';
    ctx.fillRect(0, 72, 92, 568);
    ctx.fillStyle = 'rgba(220, 235, 255, 0.09)';
    ctx.fillRect(92, 72, 1, 568);

    for (let i = 0; i < 5; i++) {
        ctx.fillStyle = i === 0 ? 'rgba(22, 119, 255, 0.35)' : 'rgba(220, 235, 255, 0.07)';
        ctx.strokeStyle = i === 0 ? '#60A5FA' : 'rgba(220, 235, 255, 0.22)';
        ctx.lineWidth = 1.6;
        ctx.beginPath();
        ctx.roundRect(24, 112 + i * 74, 44, 44, 12);
        ctx.fill();
        ctx.stroke();

        ctx.fillStyle = i === 0 ? '#FFFFFF' : '#93C5FD';
        ctx.beginPath();
        ctx.roundRect(38, 126 + i * 74, 16, 16, 4);
        ctx.fill();
    }

    // Center-left frosted code editor pane
    ctx.fillStyle = 'rgba(7, 21, 47, 0.72)';
    ctx.strokeStyle = 'rgba(220, 235, 255, 0.14)';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.roundRect(122, 108, 490, 488, 22);
    ctx.fill();
    ctx.stroke();

    // Mini window dots in code panel
    ['#60A5FA', '#38BDF8', '#1677FF'].forEach((c, idx) => {
        ctx.fillStyle = c;
        ctx.beginPath();
        ctx.arc(150 + idx * 18, 134, 4.5, 0, Math.PI * 2);
        ctx.fill();
    });

    const codeLines = [
        { indent: 0, segs: [['#60A5FA', 92], ['#DCEBFF', 142]] },
        { indent: 24, segs: [['#38BDF8', 74], ['#94A3B8', 110], ['#34D399', 82]] },
        { indent: 24, segs: [['#818CF8', 102], ['#DCEBFF', 146]] },
        { indent: 46, segs: [['#34D399', 86], ['#60A5FA', 124]] },
        { indent: 46, segs: [['#F59E0B', 66], ['#CBD5E1', 152]] },
        { indent: 24, segs: [['#60A5FA', 114], ['#94A3B8', 88]] },
        { indent: 0, segs: [['#38BDF8', 70], ['#DCEBFF', 110]] },
        { indent: 24, segs: [['#34D399', 132], ['#60A5FA', 96]] },
        { indent: 24, segs: [['#F472B6', 82], ['#CBD5E1', 140]] },
        { indent: 0, segs: [['#60A5FA', 108], ['#34D399', 84]] },
        { indent: 24, segs: [['#38BDF8', 122], ['#DCEBFF', 90]] },
    ];

    codeLines.forEach((row, idx) => {
        const y = 172 + idx * 36;
        let x = 152 + row.indent;
        row.segs.forEach(([col, w]) => {
            ctx.fillStyle = col;
            ctx.beginPath();
            ctx.roundRect(x, y, w, 11, 5.5);
            ctx.fill();
            x += w + 12;
        });
    });

    // Right frosted dashboard glass card ("Build / Deploy / Scale")
    const cardGrad = ctx.createLinearGradient(644, 112, 980, 440);
    cardGrad.addColorStop(0, 'rgba(22, 119, 255, 0.24)');
    cardGrad.addColorStop(1, 'rgba(7, 85, 201, 0.14)');
    ctx.fillStyle = cardGrad;
    ctx.strokeStyle = 'rgba(220, 235, 255, 0.34)';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(644, 112, 336, 332, 26);
    ctx.fill();
    ctx.stroke();

    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 42px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('Build', 684, 192);
    ctx.fillText('Deploy', 684, 246);
    ctx.fillStyle = '#DCEBFF';
    ctx.fillText('Scale', 684, 300);

    // Glowing electric blue check circle
    const checkGlow = ctx.createRadialGradient(910, 378, 8, 910, 378, 56);
    checkGlow.addColorStop(0, 'rgba(22, 119, 255, 0.85)');
    checkGlow.addColorStop(1, 'rgba(22, 119, 255, 0)');
    ctx.fillStyle = checkGlow;
    ctx.beginPath();
    ctx.arc(910, 378, 56, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = '#1677FF';
    ctx.beginPath();
    ctx.arc(910, 378, 32, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = '#FFFFFF';
    ctx.lineWidth = 5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(896, 378);
    ctx.lineTo(906, 389);
    ctx.lineTo(925, 368);
    ctx.stroke();

    // Subtle glass sheen diagonal streak across screen
    const sheen = ctx.createLinearGradient(0, 0, 1024, 640);
    sheen.addColorStop(0, 'rgba(255, 255, 255, 0.08)');
    sheen.addColorStop(0.35, 'rgba(255, 255, 255, 0.02)');
    sheen.addColorStop(0.5, 'rgba(255, 255, 255, 0)');
    ctx.fillStyle = sheen;
    ctx.fillRect(0, 0, 1024, 640);

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Procedural blue-illuminated metallic laptop keyboard texture.
 */
function createKeyboardTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 200;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = '#07152F';
    ctx.fillRect(0, 0, 512, 200);

    const rows = 5;
    const cols = 14;
    const padX = 12;
    const padY = 12;
    const gap = 6;
    const keyW = (512 - padX * 2 - gap * (cols - 1)) / cols;
    const keyH = (200 - padY * 2 - gap * (rows - 1)) / rows;

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const x = padX + c * (keyW + gap);
            const y = padY + r * (keyH + gap);
            // Soft electric-blue backlit rim
            ctx.fillStyle = 'rgba(22, 119, 255, 0.42)';
            ctx.beginPath();
            ctx.roundRect(x - 1, y - 1, keyW + 2, keyH + 2, 5);
            ctx.fill();

            ctx.fillStyle = '#0D1E3F';
            ctx.beginPath();
            ctx.roundRect(x, y, keyW, keyH, 4);
            ctx.fill();
        }
    }

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Transparent alpha digital latitude/longitude grid + glowing dot texture for the inner glass globe layer.
 */
function createGlobeGridAlphaTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 1024, 512);

    // Refined luminous ice-blue latitude & longitude mesh lines
    ctx.strokeStyle = 'rgba(220, 235, 255, 0.34)';
    ctx.lineWidth = 1.05;

    for (let x = 0; x <= 1024; x += 24) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x, 512);
        ctx.stroke();
    }
    for (let y = 0; y <= 512; y += 22) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(1024, y);
        ctx.stroke();
    }

    // Sparkling glowing intersection nodes (subtle blue glow + crisp white core)
    for (let x = 0; x <= 1024; x += 24) {
        for (let y = 22; y < 512; y += 22) {
            const bright = (x * 7 + y * 11) % 3 === 0;
            if (bright) {
                const halo = ctx.createRadialGradient(x, y, 0.5, x, y, 6);
                halo.addColorStop(0, 'rgba(255, 255, 255, 0.95)');
                halo.addColorStop(0.45, 'rgba(147, 197, 253, 0.55)');
                halo.addColorStop(1, 'rgba(22, 119, 255, 0)');
                ctx.fillStyle = halo;
                ctx.beginPath();
                ctx.arc(x, y, 6, 0, Math.PI * 2);
                ctx.fill();
            } else {
                ctx.fillStyle = 'rgba(191, 219, 254, 0.62)';
                ctx.beginPath();
                ctx.arc(x, y, 1.5, 0, Math.PI * 2);
                ctx.fill();
            }
        }
    }

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Crisp transparent overlay texture for Panel 2 ('</>' white glowing symbol).
 */
function createCodeSymbolOverlayTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 256;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 256, 256);

    ctx.shadowColor = 'rgba(255, 255, 255, 0.75)';
    ctx.shadowBlur = 14;
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '700 94px ui-monospace, SFMono-Regular, monospace';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('</>', 128, 132);

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Crisp transparent overlay texture for Panel 3 (Frosted Glass "Project X+ Selesai" + glowing checkmark).
 */
function createProjectGlassOverlayTexture(countLabel, subLabel) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 310;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 310);

    // Frosted translucent blue-white glass tint with luminous glass rim
    const haze = ctx.createLinearGradient(0, 0, 512, 310);
    haze.addColorStop(0, 'rgba(22, 119, 255, 0.36)');
    haze.addColorStop(0.5, 'rgba(37, 99, 235, 0.28)');
    haze.addColorStop(1, 'rgba(191, 219, 254, 0.34)');
    ctx.fillStyle = haze;
    ctx.beginPath();
    ctx.roundRect(10, 10, 492, 290, 42);
    ctx.fill();

    // Subtle upper-left specular frost sheen
    const spec = ctx.createLinearGradient(0, 0, 260, 190);
    spec.addColorStop(0, 'rgba(255, 255, 255, 0.34)');
    spec.addColorStop(1, 'rgba(255, 255, 255, 0)');
    ctx.fillStyle = spec;
    ctx.beginPath();
    ctx.roundRect(10, 10, 492, 290, 42);
    ctx.fill();

    ctx.strokeStyle = 'rgba(255, 255, 255, 0.94)';
    ctx.lineWidth = 4;
    ctx.stroke();

    // High-contrast crisp typography inside frosted glass
    ctx.fillStyle = '#FFFFFF';
    ctx.shadowColor = 'rgba(7, 21, 47, 0.65)';
    ctx.shadowBlur = 14;
    ctx.font = '600 40px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('Project', 48, 94);

    ctx.font = '800 88px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText(countLabel, 48, 188);

    ctx.font = '600 38px ui-sans-serif, system-ui, sans-serif';
    ctx.fillStyle = '#F0F7FF';
    ctx.fillText(subLabel, 48, 254);

    // Glowing electric-blue checkmark circle on right
    ctx.shadowBlur = 0;
    const glow = ctx.createRadialGradient(400, 166, 12, 400, 166, 72);
    glow.addColorStop(0, 'rgba(22, 119, 255, 0.72)');
    glow.addColorStop(1, 'rgba(22, 119, 255, 0)');
    ctx.fillStyle = glow;
    ctx.beginPath();
    ctx.arc(400, 166, 72, 0, Math.PI * 2);
    ctx.fill();

    const innerGrad = ctx.createLinearGradient(360, 124, 440, 208);
    innerGrad.addColorStop(0, '#60A5FA');
    innerGrad.addColorStop(1, '#1677FF');
    ctx.fillStyle = innerGrad;
    ctx.beginPath();
    ctx.arc(400, 166, 44, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.75)';
    ctx.lineWidth = 2.5;
    ctx.stroke();

    ctx.strokeStyle = '#FFFFFF';
    ctx.lineWidth = 7;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(382, 166);
    ctx.lineTo(395, 179);
    ctx.lineTo(420, 152);
    ctx.stroke();

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Procedural soft four-point sparkle sprite texture for ambient glass glints.
 */
function createSparkleTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 64;
    canvas.height = 64;
    const ctx = canvas.getContext('2d');
    const g = ctx.createRadialGradient(32, 32, 0, 32, 32, 30);
    g.addColorStop(0, 'rgba(255,255,255,1)');
    g.addColorStop(0.28, 'rgba(220,235,255,0.85)');
    g.addColorStop(0.6, 'rgba(22,119,255,0.25)');
    g.addColorStop(1, 'rgba(22,119,255,0)');
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, 64, 64);

    // Subtle 4-point star glint cross
    ctx.fillStyle = 'rgba(255,255,255,0.95)';
    ctx.fillRect(30.5, 8, 3, 48);
    ctx.fillRect(8, 30.5, 48, 3);

    const texture = new CanvasTexture(canvas);
    texture.colorSpace = SRGBColorSpace;
    return texture;
}

/**
 * Premium Glassmorphism Three.js Hero 3D Renderer.
 * Built with real optical MeshPhysicalMaterial (transmission, IOR, thickness, clearcoat)
 * and a PMREM studio environment map for lifelike glass refraction & specular highlights.
 */
export function mountHero3D(canvas, fallbackEl = null) {
    if (!canvas || prefersReducedMotion()) {
        if (fallbackEl) fallbackEl.classList.remove('hidden');
        return () => {};
    }

    const hostStage = document.getElementById('hero-3d-stage') || canvas.parentElement;
    const compact = isCompactViewport();
    const lowPower = isLowPowerDevice();
    const rawCount = parseInt(canvas.dataset.projectCount || '0', 10);
    const projectLabel = rawCount > 0 ? `${rawCount}+` : '100%';
    const projectSub = rawCount > 0 ? 'Selesai' : 'Siap Deploy';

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

    const dprCap = compact || lowPower ? 1.45 : 2;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, dprCap));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.16;

    const scene = new Scene();
    const envRT = buildGlassStudioEnvironment(renderer);
    scene.environment = envRT.texture;

    const initRect = hostStage.getBoundingClientRect();
    const initAspect = Math.max(initRect.width, 300) / Math.max(initRect.height, 300);
    const camera = new PerspectiveCamera(34, initAspect, 0.1, 60);
    camera.position.set(0, 0.36, compact ? 8.35 : 7.25);

    // Sculpted blue-white studio lighting
    scene.add(new AmbientLight(0xffffff, 1.05));
    scene.add(new HemisphereLight(0xffffff, 0x1677ff, 0.85));

    const keyLight = new DirectionalLight(0xffffff, 2.35);
    keyLight.position.set(4.5, 7.5, 6.5);
    scene.add(keyLight);

    const rimLight = new DirectionalLight(0x1677ff, 2.8);
    rimLight.position.set(-6.5, 2.5, -4.5);
    scene.add(rimLight);

    const underBounce = new DirectionalLight(0xdcebff, 1.25);
    underBounce.position.set(1.5, -5.5, 3.5);
    scene.add(underBounce);

    const cursorLight = new PointLight(0x60a5fa, 7.5, 16, 1.3);
    cursorLight.position.set(1.8, 1.5, 4.4);
    scene.add(cursorLight);

    // GPU resource disposal tracking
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
    const trackTex = (t) => {
        textures.push(t);
        return t;
    };

    const masterGroup = new Group();
    masterGroup.position.set(0.05, -0.04, 0);
    const baseScale = compact ? 0.88 : 1.03;
    masterGroup.scale.setScalar(baseScale);
    scene.add(masterGroup);

    // ---------------------------------------------------------
    // 1. TRANSLUCENT OPTICAL GLASS DIGITAL GLOBE (Behind Laptop)
    //    Rich sapphire-to-electric-blue volumetric Fresnel glass + crisp glowing
    //    latitude/longitude dot grid + high-gloss PMREM physical glass coat.
    // ---------------------------------------------------------
    const globeGroup = new Group();
    globeGroup.position.set(0.34, 0.36, -2.55);
    masterGroup.add(globeGroup);

    const globeSeg = compact ? 36 : 52;

    // 1A. Translucent volumetric sapphire-blue optical glass core with internal illumination & specular crescent
    const globeCoreShader = trackMat(
        new ShaderMaterial({
            transparent: true,
            depthWrite: true,
            uniforms: {
                uDeepColor: { value: new Color(0x063ea8) },
                uElectricColor: { value: new Color(0x1677ff) },
                uSkyTint: { value: new Color(0x60a5fa) },
                uRimColor: { value: new Color(0xe0f2fe) },
            },
            vertexShader: `
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    vNormal = normalize(normalMatrix * normal);
                    vec4 mvPosition = modelViewMatrix * vec4(position, 1.0);
                    vViewPos = -mvPosition.xyz;
                    gl_Position = projectionMatrix * mvPosition;
                }
            `,
            fragmentShader: `
                uniform vec3 uDeepColor;
                uniform vec3 uElectricColor;
                uniform vec3 uSkyTint;
                uniform vec3 uRimColor;
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    vec3 N = normalize(vNormal);
                    vec3 V = normalize(vViewPos);
                    float ndotv = max(dot(N, V), 0.0);
                    float fresnel = pow(1.0 - ndotv, 2.2);

                    // Top-right and upper-left glass lighting sweep matching reference
                    vec3 L1 = normalize(vec3(0.45, 0.78, 0.55));
                    vec3 L2 = normalize(vec3(-0.65, 0.55, 0.52));
                    float diff = smoothstep(-0.35, 0.95, dot(N, L1));
                    float spec1 = pow(max(dot(reflect(-L1, N), V), 0.0), 28.0);
                    float spec2 = pow(max(dot(reflect(-L2, N), V), 0.0), 18.0);

                    // Rich deep sapphire core -> luminous electric blue mid-body -> glossy icy rim
                    vec3 col = mix(uDeepColor, uElectricColor, clamp(diff * 0.72 + fresnel * 0.42, 0.0, 1.0));
                    col = mix(col, uSkyTint, smoothstep(0.28, 0.85, fresnel) * 0.65);
                    col = mix(col, uRimColor, smoothstep(0.62, 1.0, fresnel) * 0.92);
                    col += vec3(0.88, 0.95, 1.0) * (spec1 * 0.42 + spec2 * 0.24);

                    // Semi-transparent optical glass alpha (more translucent in center, dense glossy rim)
                    float alpha = mix(0.82, 0.98, fresnel);
                    gl_FragColor = vec4(col, alpha);
                }
            `,
        })
    );
    const globeInnerGlow = new Mesh(trackGeo(new SphereGeometry(1.94, globeSeg, 36)), globeCoreShader);
    globeGroup.add(globeInnerGlow);

    // 1B. Rotating glowing digital latitude/longitude grid + luminous white-blue intersection nodes
    const globeGridTex = trackTex(createGlobeGridAlphaTexture());
    const globeGridMesh = new Mesh(
        trackGeo(new SphereGeometry(1.985, globeSeg, 36)),
        trackMat(
            new MeshBasicMaterial({
                map: globeGridTex,
                transparent: true,
                opacity: 0.95,
                blending: AdditiveBlending,
                depthWrite: false,
            })
        )
    );
    globeGroup.add(globeGridMesh);

    // 1C. Outer glossy clearcoat glass shell (real PMREM specular reflections, zero grey transmission washout!)
    const globeGlassShell = new Mesh(
        trackGeo(new SphereGeometry(2.025, globeSeg, 36)),
        trackMat(
            new MeshPhysicalMaterial({
                color: 0x38bdf8,
                emissive: 0x0755c9,
                emissiveIntensity: 0.12,
                transparent: true,
                opacity: 0.22,
                ior: 1.5,
                reflectivity: 1.0,
                roughness: 0.04,
                metalness: 0.06,
                clearcoat: 1.0,
                clearcoatRoughness: 0.03,
                envMapIntensity: 2.1,
                depthWrite: false,
            })
        )
    );
    globeGroup.add(globeGlassShell);

    // 1D. Soft exterior blue bloom halo (BackSide additive Fresnel aura)
    const haloAuraMat = trackMat(
        new ShaderMaterial({
            transparent: true,
            depthWrite: false,
            side: BackSide,
            blending: AdditiveBlending,
            vertexShader: `
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    vNormal = normalize(normalMatrix * normal);
                    vec4 mvPosition = modelViewMatrix * vec4(position, 1.0);
                    vViewPos = -mvPosition.xyz;
                    gl_Position = projectionMatrix * mvPosition;
                }
            `,
            fragmentShader: `
                varying vec3 vNormal;
                varying vec3 vViewPos;
                void main() {
                    float rim = pow(clamp(0.62 - dot(vNormal, normalize(vViewPos)), 0.0, 1.0), 3.0);
                    gl_FragColor = vec4(0.12, 0.50, 1.0, rim * 0.44);
                }
            `,
        })
    );
    globeGroup.add(new Mesh(trackGeo(new SphereGeometry(2.22, 32, 24)), haloAuraMat));

    // ---------------------------------------------------------
    // 2. GLOWING MULTI-LAYER ORBITAL LIGHT RING (Core + Soft Bloom Sheath)
    // ---------------------------------------------------------
    const orbitGroup = new Group();
    orbitGroup.position.set(0.02, -0.18, -0.18);
    orbitGroup.rotation.set(Math.PI * 0.46, -0.19, 0.24);
    masterGroup.add(orbitGroup);

    // Core razor-bright luminous white-blue ring
    const orbitCore = new Mesh(
        trackGeo(new TorusGeometry(2.62, 0.015, 14, 128)),
        trackMat(
            new MeshBasicMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.92,
                blending: AdditiveBlending,
            })
        )
    );
    orbitGroup.add(orbitCore);

    // Outer soft electric-blue bloom sheath
    const orbitGlowSheath = new Mesh(
        trackGeo(new TorusGeometry(2.62, 0.052, 14, 128)),
        trackMat(
            new MeshBasicMaterial({
                color: 0x1677ff,
                transparent: true,
                opacity: 0.28,
                blending: AdditiveBlending,
                depthWrite: false,
            })
        )
    );
    orbitGroup.add(orbitGlowSheath);

    // Travelling bright light flare pulse gliding along the orbital ring
    const sparkleTex = trackTex(createSparkleTexture());
    const orbitPulseSprite = new Sprite(
        trackMat(
            new SpriteMaterial({
                map: sparkleTex,
                color: 0xdcebff,
                transparent: true,
                opacity: 0.95,
                blending: AdditiveBlending,
                depthWrite: false,
            })
        )
    );
    orbitPulseSprite.scale.set(0.42, 0.42, 1);
    orbitGroup.add(orbitPulseSprite);

    // ---------------------------------------------------------
    // 3. SILVER-BLUE METALLIC 3D LAPTOP (Beveled Unibody + Glass Screen Reflection)
    // ---------------------------------------------------------
    const laptopGroup = new Group();
    laptopGroup.position.set(-0.22, -0.46, 0.42);
    laptopGroup.rotation.set(0.14, -0.20, 0.02);
    masterGroup.add(laptopGroup);

    const silverAluminumMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0xe6effc,
            metalness: 0.82,
            roughness: 0.17,
            clearcoat: 0.95,
            clearcoatRoughness: 0.12,
            envMapIntensity: 1.55,
        })
    );

    const darkNavyBezelMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0x07152f,
            metalness: 0.28,
            roughness: 0.16,
            clearcoat: 0.9,
            clearcoatRoughness: 0.08,
            envMapIntensity: 1.35,
        })
    );

    // Rounded beveled aluminum deck
    const deckGeo = trackGeo(createBeveledSlabGeometry(2.74, 1.76, 0.045, 0.14, 0.022, 0.022, 4));
    const deckMesh = new Mesh(deckGeo, silverAluminumMat);
    deckMesh.rotation.x = Math.PI / 2;
    laptopGroup.add(deckMesh);

    // Blue-illuminated keycap grid plane
    const kbTex = trackTex(createKeyboardTexture());
    const kbMesh = new Mesh(
        trackGeo(new PlaneGeometry(2.28, 0.82)),
        trackMat(
            new MeshStandardMaterial({
                map: kbTex,
                emissive: 0x1677ff,
                emissiveMap: kbTex,
                emissiveIntensity: 0.34,
                roughness: 0.42,
                metalness: 0.25,
            })
        )
    );
    kbMesh.rotation.x = -Math.PI / 2;
    kbMesh.position.set(0, 0.047, -0.18);
    laptopGroup.add(kbMesh);

    // Glossy recessed silver-blue trackpad
    const padMesh = new Mesh(
        trackGeo(new PlaneGeometry(0.84, 0.46)),
        trackMat(
            new MeshPhysicalMaterial({
                color: 0xdbeafe,
                metalness: 0.55,
                roughness: 0.16,
                clearcoat: 0.85,
                envMapIntensity: 1.3,
            })
        )
    );
    padMesh.rotation.x = -Math.PI / 2;
    padMesh.position.set(0, 0.047, 0.52);
    laptopGroup.add(padMesh);

    // Hinged beveled Display Lid + Dark Navy Screen + Realistic Glass Reflection Layer
    const lidPivot = new Group();
    lidPivot.position.set(0, 0.045, -0.84);
    lidPivot.rotation.x = -0.22;
    laptopGroup.add(lidPivot);

    const lidOuterGeo = trackGeo(createBeveledSlabGeometry(2.74, 1.74, 0.026, 0.14, 0.02, 0.02, 4));
    const lidOuterMesh = new Mesh(lidOuterGeo, silverAluminumMat);
    lidOuterMesh.position.set(0, 0.87, -0.015);
    lidPivot.add(lidOuterMesh);

    const lidBezelGeo = trackGeo(createBeveledSlabGeometry(2.66, 1.66, 0.014, 0.11, 0.012, 0.012, 3));
    const lidBezelMesh = new Mesh(lidBezelGeo, darkNavyBezelMat);
    lidBezelMesh.position.set(0, 0.87, 0.012);
    lidPivot.add(lidBezelMesh);

    const screenTex = trackTex(createLaptopScreenTexture());
    const screenMesh = new Mesh(
        trackGeo(new PlaneGeometry(2.48, 1.5)),
        trackMat(
            new MeshBasicMaterial({
                map: screenTex,
            })
        )
    );
    screenMesh.position.set(0, 0.87, 0.032);
    lidPivot.add(screenMesh);

    // Subtle physical glass reflection pane over display
    const screenGlassOverlay = new Mesh(
        trackGeo(new PlaneGeometry(2.48, 1.5)),
        trackMat(
            new MeshPhysicalMaterial({
                color: 0xffffff,
                transparent: true,
                opacity: 0.12,
                roughness: 0.04,
                metalness: 0.05,
                clearcoat: 1.0,
                clearcoatRoughness: 0.04,
                envMapIntensity: 1.8,
                depthWrite: false,
            })
        )
    );
    screenGlassOverlay.position.set(0, 0.87, 0.036);
    lidPivot.add(screenGlassOverlay);

    // ---------------------------------------------------------
    // 4. THREE TRUE BEVELED OPTICAL GLASS PANELS (MeshPhysicalMaterial + transmission + IOR)
    // ---------------------------------------------------------
    const blueGlassPanelMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0x2563eb,
            emissive: 0x1677ff,
            emissiveIntensity: 0.46,
            transmission: compact ? 0.36 : 0.54,
            ior: 1.52,
            thickness: 0.9,
            roughness: 0.05,
            metalness: 0.08,
            clearcoat: 1.0,
            clearcoatRoughness: 0.03,
            attenuationColor: new Color(0x0755c9),
            attenuationDistance: 0.65,
            envMapIntensity: 2.1,
            transparent: true,
            opacity: 0.95,
        })
    );

    const frostedGlassPanelMat = trackMat(
        new MeshPhysicalMaterial({
            color: 0xdcebff,
            emissive: 0x1677ff,
            emissiveIntensity: 0.16,
            transmission: compact ? 0.48 : 0.72,
            ior: 1.48,
            thickness: 0.55,
            roughness: 0.16,
            metalness: 0.04,
            clearcoat: 1.0,
            clearcoatRoughness: 0.05,
            attenuationColor: new Color(0x60a5fa),
            attenuationDistance: 1.15,
            envMapIntensity: 2.0,
            transparent: true,
            opacity: 0.94,
        })
    );

    // PANEL 1: Upper-Left Beveled Blue Glass Analytics Chart Tile + Glowing White Bars
    const panelChartGroup = new Group();
    panelChartGroup.position.set(-1.60, 1.06, 0.78);
    panelChartGroup.rotation.set(0.08, 0.24, -0.06);
    masterGroup.add(panelChartGroup);

    const panel1Geo = trackGeo(createBeveledSlabGeometry(1.04, 0.86, 0.09, 0.18, 0.042, 0.042, 5));
    panelChartGroup.add(new Mesh(panel1Geo, blueGlassPanelMat));

    const whiteGlowBarMat = trackMat(
        new MeshStandardMaterial({
            color: 0xffffff,
            emissive: 0xdcebff,
            emissiveIntensity: 0.65,
            roughness: 0.15,
            metalness: 0.05,
        })
    );
    [0.16, 0.28, 0.38, 0.52].forEach((barH, idx) => {
        const barGeo = trackGeo(createBeveledSlabGeometry(0.11, barH, 0.03, 0.025, 0.01, 0.01, 2));
        const barMesh = new Mesh(barGeo, whiteGlowBarMat);
        barMesh.position.set(-0.27 + idx * 0.18, -0.24 + barH / 2, 0.075);
        panelChartGroup.add(barMesh);
    });

    // PANEL 2: Mid-Left Beveled Blue Glass '</>' Coding Symbol Tile
    const panelCodeGroup = new Group();
    panelCodeGroup.position.set(-1.58, -0.06, 1.02);
    panelCodeGroup.rotation.set(0.08, 0.28, 0.04);
    masterGroup.add(panelCodeGroup);

    const panel2Geo = trackGeo(createBeveledSlabGeometry(0.84, 0.72, 0.085, 0.18, 0.04, 0.04, 5));
    panelCodeGroup.add(new Mesh(panel2Geo, blueGlassPanelMat));

    const codeSymTex = trackTex(createCodeSymbolOverlayTexture());
    const codeSymPlane = new Mesh(
        trackGeo(new PlaneGeometry(0.68, 0.62)),
        trackMat(
            new MeshBasicMaterial({
                map: codeSymTex,
                transparent: true,
                depthWrite: false,
            })
        )
    );
    codeSymPlane.position.set(0, 0, 0.09);
    panelCodeGroup.add(codeSymPlane);

    // PANEL 3: Bottom-Right Beveled Frosted Glass Project Completion Card ("Project X+ Selesai ✓")
    // Positioned at z = 1.88 (well ahead of the rotated laptop deck corner at z ≈ 1.56) so ZERO intersection occurs.
    const panelProjectGroup = new Group();
    panelProjectGroup.position.set(1.22, -0.48, 1.88);
    panelProjectGroup.rotation.set(0.04, -0.20, 0.02);
    masterGroup.add(panelProjectGroup);

    const panel3Geo = trackGeo(createBeveledSlabGeometry(1.24, 0.76, 0.072, 0.16, 0.032, 0.032, 5));
    panelProjectGroup.add(new Mesh(panel3Geo, frostedGlassPanelMat));

    const projectTex = trackTex(createProjectGlassOverlayTexture(projectLabel, projectSub));
    const projectPlane = new Mesh(
        trackGeo(new PlaneGeometry(1.18, 0.71)),
        trackMat(
            new MeshBasicMaterial({
                map: projectTex,
                transparent: true,
                depthWrite: false,
            })
        )
    );
    projectPlane.position.set(0, 0, 0.076);
    panelProjectGroup.add(projectPlane);

    // Upper-Right Glossy Blue Glass Sphere Orb (matching reference jewel sapphire-electric blue)
    const glassOrb = new Mesh(
        trackGeo(new SphereGeometry(0.23, 32, 32)),
        trackMat(
            new MeshPhysicalMaterial({
                color: 0x1677ff,
                emissive: 0x0755c9,
                emissiveIntensity: 0.56,
                roughness: 0.04,
                metalness: 0.2,
                clearcoat: 1.0,
                clearcoatRoughness: 0.02,
                envMapIntensity: 2.3,
            })
        )
    );
    glassOrb.position.set(2.02, 1.24, -0.25);
    masterGroup.add(glassOrb);

    // ---------------------------------------------------------
    // 5. SUBTLE SPARKLE PARTICLES & GLINTS
    // ---------------------------------------------------------
    const particleCount = compact || lowPower ? 42 : 96;
    const pPositions = new Float32Array(particleCount * 3);
    const pColors = new Float32Array(particleCount * 3);
    const cIce = new Color(0xdcebff);
    const cElectric = new Color(0x1677ff);
    const cWhite = new Color(0xffffff);

    for (let i = 0; i < particleCount; i++) {
        const i3 = i * 3;
        pPositions[i3] = (Math.random() - 0.5) * 7.6;
        pPositions[i3 + 1] = (Math.random() - 0.5) * 5.0;
        pPositions[i3 + 2] = (Math.random() - 0.5) * 4.2 - 0.3;

        const chosen = i % 3 === 0 ? cWhite : i % 3 === 1 ? cIce : cElectric;
        pColors[i3] = chosen.r;
        pColors[i3 + 1] = chosen.g;
        pColors[i3 + 2] = chosen.b;
    }

    const pGeo = trackGeo(new BufferGeometry());
    pGeo.setAttribute('position', new BufferAttribute(pPositions, 3));
    pGeo.setAttribute('color', new BufferAttribute(pColors, 3));

    const particles = new Points(
        pGeo,
        trackMat(
            new PointsMaterial({
                size: compact ? 0.12 : 0.11,
                map: sparkleTex,
                vertexColors: true,
                transparent: true,
                opacity: 0.85,
                blending: AdditiveBlending,
                depthWrite: false,
                sizeAttenuation: true,
            })
        )
    );
    scene.add(particles);

    // ---------------------------------------------------------
    // 6. INTERACTION, ANIMATION LOOP, VISIBILITY & FULL GPU DISPOSAL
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
        if (compact) return;
        const r = hostStage.getBoundingClientRect();
        if (!r.width || !r.height) return;
        pointerX = MathUtils.clamp(((e.clientX - r.left) / r.width) * 2 - 1, -1.2, 1.2);
        pointerY = MathUtils.clamp(-(((e.clientY - r.top) / r.height) * 2 - 1), -1.2, 1.2);

        if (isDragging) {
            dragOffsetY += (e.clientX - dragStartX) * 0.0055;
            dragOffsetX = MathUtils.clamp(dragOffsetX + (e.clientY - dragStartY) * 0.0038, -0.35, 0.35);
            dragStartX = e.clientX;
            dragStartY = e.clientY;
        }
    };

    const onPointerDown = (e) => {
        if (compact || e.target.closest('a, button')) return;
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

    hostStage.addEventListener('pointermove', onPointerMove, { passive: true });
    hostStage.addEventListener('pointerdown', onPointerDown, { passive: true });
    window.addEventListener('pointerup', onPointerUp, { passive: true });
    window.addEventListener('scroll', onScrollUpdate, { passive: true });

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
        const intro = Math.min(elapsed / 0.9, 1);
        const easedIntro = 1 - Math.pow(1 - intro, 3);
        masterGroup.scale.setScalar(baseScale * (0.91 + 0.09 * easedIntro));
        masterGroup.position.y = -0.26 + 0.22 * easedIntro;

        smoothX += (pointerX - smoothX) * 0.06;
        smoothY += (pointerY - smoothY) * 0.06;
        if (!isDragging) {
            dragOffsetY *= 0.95;
            dragOffsetX *= 0.95;
        }

        // Slow majestic digital glass globe rotation
        globeGridMesh.rotation.y = elapsed * 0.13 + smoothX * 0.2 + dragOffsetY * 0.4;
        globeGlassShell.rotation.y = elapsed * 0.06;

        // Orbit trajectory pulse & shimmer
        const orbitAngle = elapsed * 0.72;
        orbitPulseSprite.position.set(Math.cos(orbitAngle) * 2.62, Math.sin(orbitAngle) * 2.62, 0);
        orbitGroup.rotation.z = 0.24 + Math.sin(elapsed * 0.45) * 0.05;

        // Subtle floating silver-blue laptop
        laptopGroup.position.y = -0.46 + Math.sin(elapsed * 1.1) * 0.055;
        laptopGroup.rotation.y = -0.20 + smoothX * 0.2 + dragOffsetY * 0.65;
        laptopGroup.rotation.x = 0.14 - smoothY * 0.12 + dragOffsetX * 0.4;

        // Floating optical beveled glass panels (independent phases for lifelike buoyancy)
        panelChartGroup.position.y = 1.06 + Math.cos(elapsed * 1.25) * 0.075;
        panelChartGroup.rotation.y = 0.24 + smoothX * 0.24 + dragOffsetY * 0.35;
        panelChartGroup.rotation.x = 0.08 - smoothY * 0.14;

        panelCodeGroup.position.y = -0.06 + Math.sin(elapsed * 1.45 + 1.0) * 0.07;
        panelCodeGroup.rotation.y = 0.28 + smoothX * 0.22 + dragOffsetY * 0.35;

        panelProjectGroup.position.y = -0.48 + Math.sin(elapsed * 1.3 + 2.1) * 0.06;
        panelProjectGroup.rotation.y = -0.20 + smoothX * 0.18 + dragOffsetY * 0.3;

        glassOrb.position.y = 1.24 + Math.cos(elapsed * 1.2 + 0.7) * 0.085;

        // Dynamic light reflections sweep naturally with pointer & time
        cursorLight.position.x = 1.6 + Math.sin(elapsed * 0.6) * 0.8 + smoothX * 3.2;
        cursorLight.position.y = 1.3 + Math.cos(elapsed * 0.5) * 0.5 + smoothY * 2.4;

        camera.position.x = smoothX * 0.28;
        camera.position.y = 0.36 + smoothY * 0.16 - scrollRatio * 0.42;
        camera.position.z = (compact ? 8.35 : 7.25) + scrollRatio * 0.95;
        camera.lookAt(0.05, 0.14, 0);

        particles.rotation.y = elapsed * 0.02 + smoothX * 0.05;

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
        document.removeEventListener('visibilitychange', onVisibilityChange);
        canvas.removeEventListener('webglcontextlost', onContextLost);

        envRT.dispose();
        textures.forEach((t) => t.dispose());
        geometries.forEach((g) => g.dispose());
        materials.forEach((m) => m.dispose());
        renderer.dispose();
    };
}
