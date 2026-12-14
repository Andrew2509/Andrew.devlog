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
    Award,
    Bell,
    BookOpen,
    BookOpenCheck,
    Bot,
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
    Coffee,
    Command,
    Copy,
    Cpu,
    CreditCard,
    Database,
    ExternalLink,
    Eye,
    EyeOff,
    FileCheck2,
    FileCode2,
    FileEdit,
    FileSpreadsheet,
    FileText,
    FileWarning,
    Filter,
    FolderOpen,
    Gauge,
    GitBranch,
    Globe,
    GraduationCap,
    Handshake,
    HardDriveDownload,
    Headphones,
    Home,
    Image,
    ImageOff,
    Inbox,
    Info,
    KeyRound,
    Layers,
    Layout,
    LayoutDashboard,
    LayoutGrid,
    LayoutTemplate,
    Link2,
    List,
    ListChecks,
    Lock,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    MinusCircle,
    Monitor,
    Package,
    PackageCheck,
    Palette,
    PanelLeftClose,
    PanelLeftOpen,
    PanelTop,
    Pencil,
    PenTool,
    Phone,
    Plus,
    Presentation,
    RefreshCw,
    Rocket,
    RotateCcw,
    Save,
    Search,
    SearchCheck,
    Send,
    Server,
    Settings,
    Share2,
    Shield,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Smartphone,
    Sparkles,
    Square,
    Star,
    Store,
    Tag,
    Terminal,
    Trash2,
    TrendingUp,
    Upload,
    User,
    UserCircle2,
    Users,
    Wallet,
    WifiOff,
    Wrench,
    X,
    XCircle,
    Zap,
} from 'lucide';
import { prefersReducedMotion, supportsWebGL } from './motion/capabilities.js';
import { initSmoothScroll } from './motion/smoothScroll.js';
import { initMotionSystem } from './motion/gsapSystem.js';
import { initHeroVisual } from './motion/heroVisual.js';
import { initBlogReader } from './motion/blogReader.js';
import { initAmbientCanvases } from './motion/particleCanvas.js';

const iconRegistry = {
    Activity,
    AlertCircle,
    AlertOctagon,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Award,
    Bell,
    BookOpen,
    BookOpenCheck,
    Bot,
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
    Coffee,
    Command,
    Copy,
    Cpu,
    CreditCard,
    Database,
    ExternalLink,
    Eye,
    EyeOff,
    FileCheck2,
    FileCode2,
    FileEdit,
    FileSpreadsheet,
    FileText,
    FileWarning,
    Filter,
    FolderOpen,
    Gauge,
    GitBranch,
    Globe,
    GraduationCap,
    Handshake,
    HardDriveDownload,
    Headphones,
    Home,
    Image,
    ImageOff,
    Inbox,
    Info,
    KeyRound,
    Layers,
    Layout,
    LayoutDashboard,
    LayoutGrid,
    LayoutTemplate,
    Link: Link2,
    Link2,
    List,
    ListChecks,
    Lock,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    MessageSquare,
    Minus,
    MinusCircle,
    Monitor,
    Package,
    PackageCheck,
    Palette,
    PanelLeftClose,
    PanelLeftOpen,
    PanelTop,
    Pencil,
    PenTool,
    Phone,
    Plus,
    Presentation,
    RefreshCw,
    Rocket,
    RotateCcw,
    Save,
    Search,
    SearchCheck,
    Send,
    Server,
    Settings,
    Share2,
    Shield,
    ShieldAlert,
    ShieldCheck,
    ShoppingBag,
    SlidersHorizontal,
    Smartphone,
    Sparkles,
    Square,
    Star,
    Store,
    Tag,
    Terminal,
    Trash2,
    TrendingUp,
    Upload,
    User,
    UserCircle2,
    Users,
    Wallet,
    WifiOff,
    Wrench,
    X,
    XCircle,
    Zap,
};

window.Alpine = Alpine;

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

    const updateNavState = () => {
        if (window.scrollY > 12) {
            nav.classList.add('is-scrolled');
        } else {
            nav.classList.remove('is-scrolled');
        }
    };

    updateNavState();
    window.addEventListener('scroll', updateNavState, { passive: true });
    return () => window.removeEventListener('scroll', updateNavState);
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

function bootstrapStudioUI() {
    unlockBodyScroll();
    window.lucide.createIcons();

    const scrollCtrl = initSmoothScroll();
    const cleanupMotion = initMotionSystem();
    const cleanupHeroVisual = initHeroVisual();
    const cleanupBlogReader = initBlogReader();
    const cleanupCanvases = initAmbientCanvases();
    const cleanupNav = initStickyNavbar();

    window.StudioMotion = {
        lenis: scrollCtrl.lenis,
    };

    runtimeCleanups.push(scrollCtrl.destroy, cleanupMotion, cleanupHeroVisual, cleanupBlogReader, cleanupCanvases, cleanupNav);

    // Dynamically code-split Three.js and start fetching immediately without waiting for slow external fonts
    const heroCanvas = document.getElementById('hero-3d-canvas');
    const heroFallback = document.getElementById('hero-3d-fallback');
    if (heroCanvas) {
        if (supportsWebGL() && !prefersReducedMotion()) {
            import('./motion/hero3d.js')
                .then(({ mountHero3D }) => {
                    const cleanupHero = mountHero3D(heroCanvas, heroFallback);
                    runtimeCleanups.push(cleanupHero);
                })
                .catch(() => {
                    if (heroFallback) heroFallback.classList.remove('hidden');
                });
        } else if (heroFallback) {
            heroFallback.classList.remove('hidden');
        }
    }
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
