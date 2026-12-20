import './bootstrap';
import Alpine from 'alpinejs';
import {
    createIcons,
    Activity,
    AlertCircle,
    AlertOctagon,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Atom,
    BookOpen,
    BookOpenCheck,
    Boxes,
    Braces,
    Briefcase,
    Bug,
    Building2,
    Calendar,
    CalendarClock,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Code2,
    Copy,
    Cpu,
    Database,
    ExternalLink,
    EyeOff,
    FileCheck2,
    FileCode,
    FileEdit,
    FileSpreadsheet,
    FileText,
    FileWarning,
    Flame,
    FolderKanban,
    FolderOpen,
    Gauge,
    Globe,
    GraduationCap,
    HardDriveDownload,
    Headphones,
    ImageOff,
    Info,
    Layers,
    Layout,
    LayoutDashboard,
    LayoutGrid,
    LayoutTemplate,
    Lightbulb,
    Link2,
    List,
    ListChecks,
    Mail,
    MapPin,
    Maximize2,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    MinusCircle,
    Monitor,
    PackageCheck,
    Palette,
    PanelTop,
    PenTool,
    Phone,
    Plus,
    Presentation,
    RefreshCw,
    Rocket,
    RotateCcw,
    Search,
    SearchCheck,
    SearchX,
    Send,
    Server,
    Shield,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Smartphone,
    Sparkles,
    Square,
    Star,
    Tag,
    Target,
    Terminal,
    Trash2,
    TrendingUp,
    Users,
    Wallet,
    Webhook,
    WifiOff,
    Wind,
    Wrench,
    X,
    XCircle,
    Zap,
    ZoomIn,
} from 'lucide';
import { isFinePointerDesktop, prefersReducedMotion } from './motion/capabilities.js';
import { andrewAiChat } from './components/aiChat.js';
import { domainCheckerApp } from './components/domainChecker.js';
import { initSearchModal } from './components/searchModal.js';

const iconRegistry = {
    Activity,
    AlertCircle,
    AlertOctagon,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Atom,
    BookOpen,
    BookOpenCheck,
    Boxes,
    Braces,
    Briefcase,
    Bug,
    Building2,
    Calendar,
    CalendarClock,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Code2,
    Code: Code2,
    Copy,
    Cpu,
    Database,
    ExternalLink,
    EyeOff,
    Figma: PenTool,
    FileCheck2,
    FileCode,
    FileEdit,
    FileSpreadsheet,
    FileText,
    FileWarning,
    Flame,
    FolderKanban,
    FolderOpen,
    Gauge,
    Globe,
    GraduationCap,
    HardDriveDownload,
    Headphones,
    ImageOff,
    Info,
    Layers,
    Layout,
    LayoutDashboard,
    LayoutGrid,
    LayoutTemplate,
    Lightbulb,
    Link: Link2,
    Link2,
    List,
    ListChecks,
    Mail,
    MapPin,
    Maximize2,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    MinusCircle,
    Monitor,
    PackageCheck,
    Palette,
    PanelTop,
    PenTool,
    Phone,
    Plus,
    Presentation,
    RefreshCw,
    Rocket,
    RotateCcw,
    Search,
    SearchCheck,
    SearchX,
    Send,
    Server,
    Shield,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Smartphone,
    Sparkles,
    Square,
    Star,
    Tag,
    Target,
    Terminal,
    Trash2,
    TrendingUp,
    Users,
    Wallet,
    Webhook,
    WifiOff,
    Wind,
    Wrench,
    X,
    XCircle,
    Zap,
    ZoomIn,
};

window.Alpine = Alpine;
window.andrewAiChat = andrewAiChat;
window.domainCheckerApp = domainCheckerApp;

window.lucide = {
    createIcons: (config = {}) =>
        createIcons({
            icons: iconRegistry,
            ...config,
        }),
};

// Sticky navbar subtle scroll state
function initStickyNavbar() {
    const nav = document.getElementById('main-nav');
    if (!nav) return () => {};

    let scrolled = null;
    const updateNavState = () => {
        const next = window.scrollY > 12;
        if (next === scrolled) return;
        scrolled = next;
        nav.classList.toggle('is-scrolled', next);
    };

    updateNavState();
    window.addEventListener('scroll', updateNavState, { passive: true });
    return () => window.removeEventListener('scroll', updateNavState);
}

// Defer heavy third-party iframes (e.g. Google Reviews widget) until near viewport
function initLazyIframes() {
    const iframes = document.querySelectorAll('iframe[data-lazy-iframe]');
    if (!iframes.length) return () => {};

    const loadIframe = (el) => {
        const src = el.getAttribute('data-lazy-iframe');
        if (src && el.getAttribute('src') !== src) {
            el.setAttribute('src', src);
            el.removeAttribute('data-lazy-iframe');
        }
    };

    if (!('IntersectionObserver' in window)) {
        iframes.forEach(loadIframe);
        return () => {};
    }

    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    loadIframe(entry.target);
                    io.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '360px 0px' }
    );

    iframes.forEach((el) => io.observe(el));
    return () => io.disconnect();
}

// Lightweight scroll progress bar (zero GSAP dependency on mobile)
function initScrollProgressBar() {
    const bar = document.getElementById('scroll-progress-bar');
    if (!bar || prefersReducedMotion()) return () => {};

    let ticking = false;
    const update = () => {
        ticking = false;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        const progress = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
        bar.style.transform = `scaleX(${progress.toFixed(4)})`;
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
}

// Lightweight page transition veil (zero GSAP dependency)
function initPageTransitionVeil() {
    const veil = document.getElementById('page-transition-veil');
    if (!veil || prefersReducedMotion()) return () => {};

    const resetVeil = () => veil.classList.remove('is-leaving');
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

        e.preventDefault();
        veil.classList.add('is-leaving');
        window.setTimeout(() => {
            window.location.href = targetUrl.href;
        }, 120);
    };

    document.addEventListener('click', onLinkClick);
    return () => {
        window.removeEventListener('pageshow', resetVeil);
        document.removeEventListener('click', onLinkClick);
    };
}

// Fail-safe unlock body scroll on load / bfcache restore
function unlockBodyScroll() {
    document.body.classList.remove('mobile-menu-open', 'modal-open');
    document.body.style.overflow = '';
    document.documentElement.style.overflow = '';
}

Alpine.start();
unlockBodyScroll();

let runtimeCleanups = [];

function scheduleIdle(callback, timeout = 1200) {
    if ('requestIdleCallback' in window) {
        const id = window.requestIdleCallback(callback, { timeout });
        return () => window.cancelIdleCallback(id);
    }
    const id = window.setTimeout(callback, 120);
    return () => window.clearTimeout(id);
}

function hydrateCriticalIcons() {
    const nav = document.getElementById('main-nav');
    const hero = document.getElementById('hero-section');
    const criticalRoots = [nav, hero].filter(Boolean);
    if (!criticalRoots.length) {
        window.lucide.createIcons();
        return;
    }
    criticalRoots.forEach((root) => window.lucide.createIcons({ root }));

    // Hydrate remaining below-the-fold sections in tiny yielded chunks so slow mobile CPUs stay < 50ms/task
    const deferredRoots = Array.from(document.querySelectorAll('main section, footer')).filter(
        (el) => el !== hero && el.querySelector('[data-lucide]')
    );
    let idx = 0;
    let timerId = null;
    const processNext = () => {
        if (idx < deferredRoots.length) {
            window.lucide.createIcons({ root: deferredRoots[idx++] });
            timerId = window.setTimeout(processNext, 0);
        } else {
            window.lucide.createIcons();
            timerId = null;
        }
    };
    timerId = window.setTimeout(processNext, 0);
    runtimeCleanups.push(() => {
        if (timerId !== null) window.clearTimeout(timerId);
    });
}

function bootstrapStudioUI() {
    unlockBodyScroll();

    // Read layout/scroll state BEFORE DOM mutations (avoids forced synchronous reflow)
    const cleanupNav = initStickyNavbar();
    const cleanupSearch = initSearchModal();
    const cleanupIframes = initLazyIframes();
    const cleanupProgress = initScrollProgressBar();
    const cleanupVeil = initPageTransitionVeil();

    hydrateCriticalIcons();

    window.StudioMotion = { lenis: null };
    runtimeCleanups.push(cleanupNav, cleanupSearch, cleanupIframes, cleanupProgress, cleanupVeil);

    // Hydrate Hero 3D Visual in its own macro-task (lightweight canvas on all devices; GSAP parallax desktop-only)
    if (document.getElementById('hero-visual-stage')) {
        let heroTimer = null;
        const rafId = requestAnimationFrame(() => {
            heroTimer = window.setTimeout(() => {
                import('./motion/heroVisual.js')
                    .then(({ initHeroVisual }) => {
                        runtimeCleanups.push(initHeroVisual());
                    })
                    .catch(() => {});
            }, 0);
        });
        runtimeCleanups.push(() => {
            cancelAnimationFrame(rafId);
            if (heroTimer !== null) window.clearTimeout(heroTimer);
        });
    }

    // Load Blog Reader enhancements exclusively on article detail pages
    if (document.getElementById('editorial-article-body')) {
        import('./motion/blogReader.js')
            .then(({ initBlogReader }) => {
                runtimeCleanups.push(initBlogReader());
            })
            .catch(() => {});
    }

    // Load GSAP Motion Engine + Lenis Smooth Scroll ONLY on fine-pointer Desktop (>= 1024px)
    // Mobile stays silky smooth with zero GSAP download, zero ScrollTrigger reflow, and ~0ms TBT
    const cancelIdle = scheduleIdle(() => {
        if (
            isFinePointerDesktop() &&
            !prefersReducedMotion() &&
            !document.body.hasAttribute('data-admin-shell')
        ) {
            import('./motion/gsapSystem.js')
                .then(({ initMotionSystem }) => {
                    runtimeCleanups.push(initMotionSystem());
                })
                .catch(() => {});

            import('./motion/smoothScroll.js')
                .then(({ initSmoothScroll }) => {
                    const scrollCtrl = initSmoothScroll();
                    window.StudioMotion.lenis = scrollCtrl.lenis;
                    runtimeCleanups.push(scrollCtrl.destroy);
                })
                .catch(() => {});
        }

        if (
            !prefersReducedMotion() &&
            document.querySelector('canvas[data-canvas-particles], canvas[data-canvas-waves]')
        ) {
            import('./motion/particleCanvas.js')
                .then(({ initAmbientCanvases }) => {
                    runtimeCleanups.push(initAmbientCanvases());
                })
                .catch(() => {});
        }
    }, 900);

    runtimeCleanups.push(cancelIdle);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrapStudioUI);
} else {
    bootstrapStudioUI();
}

window.addEventListener('pageshow', unlockBodyScroll);
window.addEventListener('pagehide', () => {
    runtimeCleanups.forEach((fn) => {
        try {
            if (typeof fn === 'function') fn();
        } catch {
            // ignore teardown error on unload
        }
    });
    runtimeCleanups = [];
});
