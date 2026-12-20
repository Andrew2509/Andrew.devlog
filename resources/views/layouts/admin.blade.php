<!DOCTYPE html>
<html lang="id" class="h-full antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin Dashboard - ' . setting('site_name', 'Andrew.DevLog'))</title>

    <link rel="icon" type="image/png" href="{{ site_favicon_url() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('styles')
</head>
@php
    $unreadCount = 0;
    $unreadNotifications = collect();
    try {
        $unreadCount = \App\Models\Inquiry::where('status', 'new')->count();
        $unreadNotifications = \App\Models\Inquiry::where('status', 'new')->latest()->take(5)->get();
    } catch (\Throwable $e) {
        // Fallback safely if table is unavailable during initial install
    }

    $currentUser = auth()->user();
    $userInitials = $currentUser ? strtoupper(mb_substr($currentUser->name, 0, 2)) : 'AD';
    $sosmedActive = request()->routeIs('admin.sosmed.*');
    $aiActive = request()->routeIs('admin.ai.*');
    $affiliateActive = request()->routeIs('admin.affiliate.*');
    $siteName = setting('site_name') ?: 'Andrew.DevLog';
    $brandLogo = asset('assets/image/optimized/logo-studio-288.webp');
@endphp
<body
    data-admin-shell="true"
    class="admin-shell min-h-full"
    x-data="adminShell({
        sosmedOpen: {{ $sosmedActive ? 'true' : 'false' }},
        aiOpen: {{ $aiActive ? 'true' : 'false' }},
        affiliateOpen: {{ $affiliateActive ? 'true' : 'false' }},
        searchItems: @js([
            ['label' => 'Dashboard Overview', 'group' => 'Overview', 'url' => route('admin.dashboard'), 'icon' => 'fa-solid fa-chart-pie'],
            ['label' => 'Domain Management (Hostinger)', 'group' => 'Marketplace', 'url' => route('admin.domains.index'), 'icon' => 'fa-solid fa-globe'],
            ['label' => 'Hosting Packages (Hostinger)', 'group' => 'Marketplace', 'url' => route('admin.hosting.index'), 'icon' => 'fa-solid fa-server'],
            ['label' => 'Affiliate Settings', 'group' => 'Affiliate', 'url' => route('admin.affiliate.settings'), 'icon' => 'fa-solid fa-sliders'],
            ['label' => 'Affiliate Links & Banner', 'group' => 'Affiliate', 'url' => route('admin.affiliate.links.index'), 'icon' => 'fa-solid fa-link'],
            ['label' => 'Campaign Management', 'group' => 'Affiliate', 'url' => route('admin.affiliate.campaigns.index'), 'icon' => 'fa-solid fa-bullhorn'],
            ['label' => 'Click Analytics (Internal)', 'group' => 'Affiliate', 'url' => route('admin.affiliate.analytics'), 'icon' => 'fa-solid fa-chart-line'],
            ['label' => 'Commission Reports', 'group' => 'Affiliate', 'url' => route('admin.affiliate.reports.index'), 'icon' => 'fa-solid fa-coins'],
            ['label' => 'Digital Services (Andrew.DevLog)', 'group' => 'Jasa Digital', 'url' => route('admin.digital_services.index'), 'icon' => 'fa-solid fa-code'],
            ['label' => 'Service Orders', 'group' => 'Jasa Digital', 'url' => route('admin.service_orders.index'), 'icon' => 'fa-solid fa-bag-shopping'],
            ['label' => 'Customers', 'group' => 'Jasa Digital', 'url' => route('admin.customers.index'), 'icon' => 'fa-solid fa-users'],
            ['label' => 'Payment Management', 'group' => 'Jasa Digital', 'url' => route('admin.payments.index'), 'icon' => 'fa-solid fa-wallet'],
            ['label' => 'SEO Management', 'group' => 'Sistem', 'url' => route('admin.seo.index'), 'icon' => 'fa-solid fa-magnifying-glass-chart'],
            ['label' => 'API Settings', 'group' => 'Sistem', 'url' => route('admin.api_settings.index'), 'icon' => 'fa-solid fa-key'],
            ['label' => 'System & API Logs', 'group' => 'Sistem', 'url' => route('admin.system_logs.index'), 'icon' => 'fa-solid fa-list'],
            ['label' => 'AI Assistant — Konfigurasi', 'group' => 'AI Assistant', 'url' => route('admin.ai.settings'), 'icon' => 'fa-solid fa-robot'],
            ['label' => 'AI Assistant — Knowledge Base', 'group' => 'AI Assistant', 'url' => route('admin.ai.knowledge.index'), 'icon' => 'fa-solid fa-book'],
            ['label' => 'AI Assistant — Riwayat Chat', 'group' => 'AI Assistant', 'url' => route('admin.ai.conversations.index'), 'icon' => 'fa-solid fa-comments'],
            ['label' => 'AI Assistant — Statistik Penggunaan', 'group' => 'AI Assistant', 'url' => route('admin.ai.usage'), 'icon' => 'fa-solid fa-chart-line'],
            ['label' => 'Portfolio Manager', 'group' => 'Konten', 'url' => route('admin.portfolio.index'), 'icon' => 'fa-solid fa-briefcase'],
            ['label' => 'Tambah Project Portfolio', 'group' => 'Aksi Cepat', 'url' => route('admin.portfolio.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Kategori Layanan', 'group' => 'Konten', 'url' => route('admin.service_categories.index'), 'icon' => 'fa-solid fa-layer-group'],
            ['label' => 'Tambah Kategori Layanan', 'group' => 'Aksi Cepat', 'url' => route('admin.service_categories.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Pricing & Paket Harga', 'group' => 'Konten', 'url' => route('admin.pricing.index'), 'icon' => 'fa-solid fa-tags'],
            ['label' => 'Tambah Paket Harga', 'group' => 'Aksi Cepat', 'url' => route('admin.pricing.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Manajemen Template', 'group' => 'Konten', 'url' => route('admin.templates.index'), 'icon' => 'fa-solid fa-file-code'],
            ['label' => 'Tambah Template Baru', 'group' => 'Aksi Cepat', 'url' => route('admin.templates.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Blog & Artikel Blogger', 'group' => 'Konten', 'url' => route('admin.blogger.index'), 'icon' => 'fa-solid fa-newspaper'],
            ['label' => 'Layanan Joki & Paket', 'group' => 'Layanan', 'url' => route('admin.joki.index'), 'icon' => 'fa-solid fa-terminal'],
            ['label' => 'Tambah Layanan Joki', 'group' => 'Aksi Cepat', 'url' => route('admin.joki.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Sosmed Bio — About Me', 'group' => 'Bio', 'url' => route('admin.sosmed.about'), 'icon' => 'fa-solid fa-user-pen'],
            ['label' => 'Sosmed Bio — Layanan Saya', 'group' => 'Bio', 'url' => route('admin.sosmed.services'), 'icon' => 'fa-solid fa-sliders'],
            ['label' => 'Sosmed Bio — Daftar Link', 'group' => 'Bio', 'url' => route('admin.sosmed.links'), 'icon' => 'fa-solid fa-link'],
            ['label' => 'Mitra & Teknologi', 'group' => 'Klien', 'url' => route('admin.clients.index'), 'icon' => 'fa-solid fa-handshake'],
            ['label' => 'Tambah Mitra / Teknologi', 'group' => 'Aksi Cepat', 'url' => route('admin.clients.create'), 'icon' => 'fa-solid fa-plus'],
            ['label' => 'Inbox Pesan Masuk', 'group' => 'Komunikasi', 'url' => route('admin.inquiries.index'), 'icon' => 'fa-solid fa-inbox'],
            ['label' => 'Pengaturan Website', 'group' => 'Sistem', 'url' => route('admin.settings.index'), 'icon' => 'fa-solid fa-gear'],
            ['label' => 'Lihat Website Publik', 'group' => 'Publik', 'url' => url('/'), 'icon' => 'fa-solid fa-arrow-up-right-from-square'],
        ])
    })"
    @keydown.window.prevent.ctrl.k="openSearch()"
    @keydown.window.prevent.meta.k="openSearch()"
    @keydown.escape.window="closeAllOverlays()"
>
    <div class="min-h-screen flex bg-[#F8FAFC]">
        {{-- Mobile Backdrop --}}
        <div
            x-show="mobileOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileOpen = false"
            x-cloak
            class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Navigation (Clean Light SaaS Architecture) --}}
        <aside
            :class="[
                collapsed ? 'lg:w-[76px]' : 'lg:w-64',
                mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
            ]"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-all duration-200 ease-out select-none"
        >
            {{-- Brand Header --}}
            <div class="h-16 px-4 border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center min-w-0" aria-label="{{ $siteName }} Admin">
                    <img
                        x-show="!collapsed || mobileOpen"
                        src="{{ $brandLogo }}"
                        alt="{{ $siteName }} Studio"
                        class="h-9 w-auto max-w-[175px] object-contain"
                    >
                    <div
                        x-show="collapsed && !mobileOpen"
                        x-cloak
                        class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-display font-bold text-sm shrink-0 shadow-xs"
                    >
                        AD
                    </div>
                </a>

                <button
                    type="button"
                    @click="mobileOpen = false"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
                    aria-label="Tutup navigasi"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            {{-- Scrollable Navigation Groups --}}
            <nav class="flex-1 overflow-y-auto custom-scrollbar px-3 py-4 space-y-5" aria-label="Menu Admin">
                {{-- 1. Overview --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Overview
                    </p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('admin.dashboard') }}"
                            @mouseenter="showTooltip($event, 'Dashboard')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="layout-dashboard" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Overview</span>
                        </a>
                    </div>
                </div>

                {{-- 1B. Domain, Hosting & Affiliate Marketplace --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Marketplace &amp; Affiliate
                    </p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('admin.domains.index') }}"
                            @mouseenter="showTooltip($event, 'Domain Management')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.domains.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="globe" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Domain Management</span>
                        </a>

                        <a
                            href="{{ route('admin.hosting.index') }}"
                            @mouseenter="showTooltip($event, 'Hosting Packages')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.hosting.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="server" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Hosting Packages</span>
                        </a>

                        <div>
                            <button
                                type="button"
                                @click="if (collapsed && !mobileOpen) { collapsed = false; localStorage.setItem('admin_sidebar_collapsed', '0'); affiliateOpen = true; } else { affiliateOpen = !affiliateOpen; }"
                                @mouseenter="showTooltip($event, 'Hostinger Affiliate')"
                                @mouseleave="hideTooltip()"
                                class="admin-nav-link w-full justify-between {{ $affiliateActive ? 'is-active' : '' }}"
                                :class="collapsed && !mobileOpen ? '!justify-center px-0' : ''"
                                :aria-expanded="affiliateOpen"
                            >
                                <span class="flex items-center gap-[0.7rem] min-w-0">
                                    <i data-lucide="trending-up" class="w-[18px] h-[18px] shrink-0"></i>
                                    <span x-show="!collapsed || mobileOpen" class="truncate">Hostinger Affiliate</span>
                                </span>
                                <i
                                    x-show="!collapsed || mobileOpen"
                                    data-lucide="chevron-down"
                                    class="w-4 h-4 shrink-0 transition-transform duration-150"
                                    :class="affiliateOpen ? 'rotate-180' : ''"
                                ></i>
                            </button>

                            <div
                                x-show="affiliateOpen && (!collapsed || mobileOpen)"
                                x-cloak
                                class="mt-1 ml-4 pl-3 border-l border-slate-200 space-y-0.5"
                            >
                                <a href="{{ route('admin.affiliate.settings') }}" class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.affiliate.settings*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">Affiliate Settings</a>
                                <a href="{{ route('admin.affiliate.links.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.affiliate.links.*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">Affiliate Links</a>
                                <a href="{{ route('admin.affiliate.campaigns.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.affiliate.campaigns.*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">Campaign Management</a>
                                <a href="{{ route('admin.affiliate.analytics') }}" class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.affiliate.analytics*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">Click Analytics</a>
                                <a href="{{ route('admin.affiliate.reports.index') }}" class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.affiliate.reports.*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">Commission Reports</a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 1C. Jasa Digital & Orders (Andrew.DevLog) --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Jasa Digital &amp; Order
                    </p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.digital_services.index') }}" @mouseenter="showTooltip($event, 'Digital Services')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.digital_services.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="code-2" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Digital Services</span>
                        </a>
                        <a href="{{ route('admin.service_orders.index') }}" @mouseenter="showTooltip($event, 'Service Orders')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.service_orders.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="shopping-bag" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Service Orders</span>
                        </a>
                        <a href="{{ route('admin.customers.index') }}" @mouseenter="showTooltip($event, 'Customers')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.customers.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="users" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Customers</span>
                        </a>
                        <a href="{{ route('admin.payments.index') }}" @mouseenter="showTooltip($event, 'Payment Management')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.payments.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="wallet" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Payment Management</span>
                        </a>
                    </div>
                </div>

                {{-- 2. Content Management --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Manajemen Konten
                    </p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('admin.portfolio.index') }}"
                            @mouseenter="showTooltip($event, 'Portfolio')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.portfolio.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="briefcase" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Portfolio</span>
                        </a>

                        <a
                            href="{{ route('admin.service_categories.index') }}"
                            @mouseenter="showTooltip($event, 'Kategori Layanan')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.service_categories.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="layers" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Kategori Layanan</span>
                        </a>

                        <a
                            href="{{ route('admin.pricing.index') }}"
                            @mouseenter="showTooltip($event, 'Paket Harga')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.pricing.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="credit-card" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Paket Harga</span>
                        </a>

                        <a
                            href="{{ route('admin.templates.index') }}"
                            @mouseenter="showTooltip($event, 'Template')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.templates.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="file-code-2" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Template</span>
                        </a>

                        <a
                            href="{{ route('admin.blogger.index') }}"
                            @mouseenter="showTooltip($event, 'Blog & Artikel')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.blogger.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="book-open" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Blog & Artikel</span>
                        </a>
                    </div>
                </div>

                {{-- 3. Project & Bio --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Layanan & Bio
                    </p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('admin.joki.index') }}"
                            @mouseenter="showTooltip($event, 'Layanan Joki')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.joki.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="terminal" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Layanan Joki</span>
                        </a>

                        {{-- Expandable Sosmed Bio Submenu --}}
                        <div>
                            <button
                                type="button"
                                @click="if (collapsed && !mobileOpen) { collapsed = false; localStorage.setItem('admin_sidebar_collapsed', '0'); sosmedOpen = true; } else { sosmedOpen = !sosmedOpen; }"
                                @mouseenter="showTooltip($event, 'Sosmed Bio')"
                                @mouseleave="hideTooltip()"
                                class="admin-nav-link w-full justify-between {{ $sosmedActive ? 'is-active' : '' }}"
                                :class="collapsed && !mobileOpen ? '!justify-center px-0' : ''"
                                :aria-expanded="sosmedOpen"
                            >
                                <span class="flex items-center gap-[0.7rem] min-w-0">
                                    <i data-lucide="share-2" class="w-[18px] h-[18px] shrink-0"></i>
                                    <span x-show="!collapsed || mobileOpen" class="truncate">Sosmed Bio</span>
                                </span>
                                <i
                                    x-show="!collapsed || mobileOpen"
                                    data-lucide="chevron-down"
                                    class="w-4 h-4 shrink-0 transition-transform duration-150"
                                    :class="sosmedOpen ? 'rotate-180' : ''"
                                ></i>
                            </button>

                            <div
                                x-show="sosmedOpen && (!collapsed || mobileOpen)"
                                x-cloak
                                class="mt-1 ml-4 pl-3 border-l border-slate-200 space-y-0.5"
                            >
                                <a href="{{ route('admin.sosmed.about') }}"
                                   class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.sosmed.about') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                    About Me
                                </a>
                                <a href="{{ route('admin.sosmed.services') }}"
                                   class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.sosmed.services') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                    Layanan Saya
                                </a>
                                <a href="{{ route('admin.sosmed.links') }}"
                                   class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.sosmed.links') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                    Daftar Link
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. AI Assistant --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        AI Assistant
                    </p>
                    <div class="space-y-0.5">
                        <button
                            type="button"
                            @click="if (collapsed && !mobileOpen) { collapsed = false; localStorage.setItem('admin_sidebar_collapsed', '0'); aiOpen = true; } else { aiOpen = !aiOpen; }"
                            @mouseenter="showTooltip($event, 'AI Assistant')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link w-full justify-between {{ $aiActive ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? '!justify-center px-0' : ''"
                            :aria-expanded="aiOpen"
                        >
                            <span class="flex items-center gap-[0.7rem] min-w-0">
                                <i data-lucide="bot" class="w-[18px] h-[18px] shrink-0"></i>
                                <span x-show="!collapsed || mobileOpen" class="truncate">AI Assistant</span>
                            </span>
                            <i
                                x-show="!collapsed || mobileOpen"
                                data-lucide="chevron-down"
                                class="w-4 h-4 shrink-0 transition-transform duration-150"
                                :class="aiOpen ? 'rotate-180' : ''"
                            ></i>
                        </button>

                        <div
                            x-show="aiOpen && (!collapsed || mobileOpen)"
                            x-cloak
                            class="mt-1 ml-4 pl-3 border-l border-slate-200 space-y-0.5"
                        >
                            <a href="{{ route('admin.ai.settings') }}"
                               class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.ai.settings*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                Konfigurasi AI
                            </a>
                            <a href="{{ route('admin.ai.knowledge.index') }}"
                               class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.ai.knowledge.*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                Knowledge Base
                            </a>
                            <a href="{{ route('admin.ai.conversations.index') }}"
                               class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.ai.conversations.*') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                Riwayat Chat
                            </a>
                            <a href="{{ route('admin.ai.usage') }}"
                               class="block px-3 py-1.5 rounded-lg text-[13px] font-medium transition-colors {{ request()->routeIs('admin.ai.usage') ? 'text-blue-600 bg-blue-50/80 font-semibold' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }}">
                                Statistik Penggunaan
                            </a>
                        </div>
                    </div>
                </div>

                {{-- 5. Clients & Communication --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Klien & Komunikasi
                    </p>
                    <div class="space-y-0.5">
                        <a
                            href="{{ route('admin.clients.index') }}"
                            @mouseenter="showTooltip($event, 'Mitra & Teknologi')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.clients.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="handshake" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Mitra & Teknologi</span>
                        </a>

                        <a
                            href="{{ route('admin.inquiries.index') }}"
                            @mouseenter="showTooltip($event, 'Pesan Masuk ({{ $unreadCount }} baru)')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link justify-between {{ request()->routeIs('admin.inquiries.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? '!justify-center px-0' : ''"
                        >
                            <span class="flex items-center gap-[0.7rem] min-w-0">
                                <span class="relative shrink-0">
                                    <i data-lucide="inbox" class="w-[18px] h-[18px]"></i>
                                    @if($unreadCount > 0)
                                        <span x-show="collapsed && !mobileOpen" class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-blue-600 ring-2 ring-white"></span>
                                    @endif
                                </span>
                                <span x-show="!collapsed || mobileOpen" class="truncate">Pesan Masuk</span>
                            </span>
                            @if($unreadCount > 0)
                                <span x-show="!collapsed || mobileOpen" class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-blue-600 text-white tabular-nums">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </a>
                    </div>
                </div>

                {{-- 5. System --}}
                <div>
                    <p x-show="!collapsed || mobileOpen" class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        SEO, API &amp; Sistem
                    </p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.seo.index') }}" @mouseenter="showTooltip($event, 'SEO Management')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.seo.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="search-check" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">SEO Management</span>
                        </a>

                        <a href="{{ route('admin.api_settings.index') }}" @mouseenter="showTooltip($event, 'API Settings')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.api_settings.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="key-round" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">API Settings</span>
                        </a>

                        <a href="{{ route('admin.system_logs.index') }}" @mouseenter="showTooltip($event, 'System Logs')" @mouseleave="hideTooltip()" class="admin-nav-link {{ request()->routeIs('admin.system_logs.*') ? 'is-active' : '' }}" :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''">
                            <i data-lucide="activity" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">System Logs</span>
                        </a>

                        <a
                            href="{{ route('admin.settings.index') }}"
                            @mouseenter="showTooltip($event, 'Pengaturan')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="settings" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Pengaturan</span>
                        </a>

                        <button
                            type="button"
                            @click="$dispatch('admin-confirm', {
                                title: 'Bersihkan Cache Sistem?',
                                message: 'Tindakan ini akan membersihkan cache rute, tampilan Blade, dan konfigurasi aplikasi agar perubahan terbaru segera aktif.',
                                confirmLabel: 'Bersihkan Cache',
                                variant: 'primary',
                                url: '{{ route('admin.system.clear_cache') }}'
                            })"
                            @mouseenter="showTooltip($event, 'Bersihkan Cache')"
                            @mouseleave="hideTooltip()"
                            class="admin-nav-link w-full text-left"
                            :class="collapsed && !mobileOpen ? 'justify-center px-0' : ''"
                        >
                            <i data-lucide="refresh-cw" class="w-[18px] h-[18px] shrink-0"></i>
                            <span x-show="!collapsed || mobileOpen" class="truncate">Bersihkan Cache</span>
                        </button>
                    </div>
                </div>
            </nav>

            {{-- Sidebar Footer Profile Strip --}}
            <div class="p-3 border-t border-slate-200/80 shrink-0">
                <div class="flex items-center gap-2.5 p-2 rounded-xl bg-slate-50 border border-slate-200/70" :class="collapsed && !mobileOpen ? 'justify-center p-1.5' : ''">
                    <div class="w-8 h-8 rounded-lg bg-slate-900 text-white font-display font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $userInitials }}
                    </div>
                    <div x-show="!collapsed || mobileOpen" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-900 truncate">{{ $currentUser->name ?? 'Admin' }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $currentUser->email ?? '' }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Dynamic Floating Tooltip for Collapsed Desktop Sidebar --}}
        <div
            x-show="tooltip.visible && collapsed && !mobileOpen"
            x-cloak
            class="admin-tooltip hidden lg:block"
            :style="`top: ${tooltip.y}px; left: ${tooltip.x}px; transform: translateY(-50%);`"
            x-text="tooltip.text"
        ></div>

        {{-- Main Content Wrapper --}}
        <div
            :class="collapsed ? 'lg:pl-[76px]' : 'lg:pl-64'"
            class="flex-1 flex flex-col min-w-0 transition-all duration-200 ease-out"
        >
            {{-- Top Navigation Bar --}}
            <header class="sticky top-0 z-30 h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/90 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                {{-- Left: Toggles + Breadcrumb --}}
                <div class="flex items-center gap-2.5 min-w-0">
                    {{-- Mobile Drawer Button --}}
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50"
                        aria-label="Buka menu navigasi"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    {{-- Desktop Sidebar Collapse Toggle --}}
                    <button
                        type="button"
                        @click="toggleCollapse()"
                        class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors"
                        :title="collapsed ? 'Perluas sidebar' : 'Perkecil sidebar'"
                        aria-label="Toggle sidebar"
                    >
                        <i data-lucide="panel-left-close" class="w-4 h-4" x-show="!collapsed"></i>
                        <i data-lucide="panel-left-open" class="w-4 h-4" x-show="collapsed" x-cloak></i>
                    </button>

                    {{-- Breadcrumb Trail --}}
                    <nav class="flex items-center gap-1.5 text-sm min-w-0 overflow-hidden whitespace-nowrap" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}" class="text-slate-400 hover:text-slate-700 transition-colors shrink-0">
                            <i data-lucide="home" class="w-4 h-4"></i>
                        </a>
                        @hasSection('breadcrumbs')
                            @yield('breadcrumbs')
                        @else
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
                            <span class="font-medium text-slate-700 truncate">@yield('header_title', 'Dashboard')</span>
                        @endif
                    </nav>
                </div>

                {{-- Right: Global Search, Quick Add, Notifications, Live Site, Profile --}}
                <div class="flex items-center gap-2 shrink-0">
                    {{-- Global Command Search Trigger --}}
                    <button
                        type="button"
                        @click="openSearch()"
                        class="inline-flex items-center gap-2 h-9 px-3 rounded-lg border border-slate-200 bg-slate-50/80 hover:bg-slate-100/80 text-slate-500 hover:text-slate-800 text-xs font-medium transition-colors"
                        aria-label="Cari cepat menu admin"
                    >
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Cari cepat...</span>
                        <kbd class="hidden md:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono font-semibold text-slate-400 bg-white border border-slate-200 rounded">Ctrl K</kbd>
                    </button>

                    {{-- Quick Actions Dropdown --}}
                    <div class="relative" @click.outside="quickMenuOpen = false">
                        <button
                            type="button"
                            @click="quickMenuOpen = !quickMenuOpen; notifOpen = false; profileOpen = false;"
                            class="hidden sm:inline-flex items-center gap-1.5 h-9 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors shadow-xs"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Baru</span>
                        </button>

                        <div
                            x-show="quickMenuOpen"
                            x-transition.origin.top.right
                            x-cloak
                            class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-xl py-1.5 z-50"
                        >
                            <p class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tambah Konten</p>
                            <a href="{{ route('admin.portfolio.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="briefcase" class="w-4 h-4 text-slate-400"></i>
                                <span>Project Portfolio</span>
                            </a>
                            <a href="{{ route('admin.pricing.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="credit-card" class="w-4 h-4 text-slate-400"></i>
                                <span>Paket Harga</span>
                            </a>
                            <a href="{{ route('admin.service_categories.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="layers" class="w-4 h-4 text-slate-400"></i>
                                <span>Kategori Layanan</span>
                            </a>
                            <a href="{{ route('admin.templates.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="file-code-2" class="w-4 h-4 text-slate-400"></i>
                                <span>Template Baru</span>
                            </a>
                            <a href="{{ route('admin.joki.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="terminal" class="w-4 h-4 text-slate-400"></i>
                                <span>Layanan Joki</span>
                            </a>
                            <a href="{{ route('admin.clients.create') }}" class="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-blue-600">
                                <i data-lucide="handshake" class="w-4 h-4 text-slate-400"></i>
                                <span>Mitra / Teknologi</span>
                            </a>
                        </div>
                    </div>

                    {{-- Notification Center (Real Unread Inquiries) --}}
                    <div class="relative" @click.outside="notifOpen = false">
                        <button
                            type="button"
                            @click="notifOpen = !notifOpen; quickMenuOpen = false; profileOpen = false;"
                            class="relative inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors"
                            aria-label="Notifikasi pesan masuk"
                        >
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-blue-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white tabular-nums">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="notifOpen"
                            x-transition.origin.top.right
                            x-cloak
                            class="absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden z-50"
                        >
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-900">Pesan Belum Dibaca</span>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $unreadCount > 0 ? 'bg-blue-50 text-blue-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $unreadCount }} baru
                                </span>
                            </div>

                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                @forelse($unreadNotifications as $notif)
                                    <a href="{{ route('admin.inquiries.show', $notif) }}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition-colors">
                                        <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 font-semibold text-xs flex items-center justify-center shrink-0 mt-0.5">
                                            {{ strtoupper(mb_substr($notif->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-xs font-semibold text-slate-900 truncate">{{ $notif->name }}</p>
                                                <span class="text-[11px] text-slate-400 shrink-0">{{ $notif->created_at->diffForHumans(null, true) }}</span>
                                            </div>
                                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ $notif->service_name ?: 'Konsultasi Umum' }}</p>
                                            <p class="text-xs text-slate-400 truncate mt-0.5">{{ \Illuminate\Support\Str::limit($notif->message, 60) }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-8 text-center">
                                        <i data-lucide="check-circle-2" class="w-6 h-6 text-emerald-500 mx-auto mb-2"></i>
                                        <p class="text-xs font-semibold text-slate-700">Semua pesan telah dibaca</p>
                                        <p class="text-xs text-slate-400 mt-0.5">Tidak ada pesan baru yang menunggu.</p>
                                    </div>
                                @endforelse
                            </div>

                            <a href="{{ route('admin.inquiries.index') }}" class="block px-4 py-2.5 text-center text-xs font-semibold text-blue-600 bg-slate-50 hover:bg-slate-100 border-t border-slate-100 transition-colors">
                                Buka Semua Pesan Masuk &rarr;
                            </a>
                        </div>
                    </div>

                    {{-- Live Site Shortcut --}}
                    <a
                        href="{{ url('/') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden md:inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 bg-white text-slate-600 hover:text-blue-600 hover:bg-slate-50 transition-colors"
                        title="Lihat Website Publik"
                        aria-label="Lihat Website Publik"
                    >
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                    </a>

                    {{-- Profile Dropdown --}}
                    <div class="relative" @click.outside="profileOpen = false">
                        <button
                            type="button"
                            @click="profileOpen = !profileOpen; quickMenuOpen = false; notifOpen = false;"
                            class="inline-flex items-center gap-2 h-9 pl-1.5 pr-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition-colors"
                            aria-label="Menu profil"
                        >
                            <span class="w-6 h-6 rounded-md bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center">
                                {{ $userInitials }}
                            </span>
                            <span class="hidden sm:inline text-xs font-semibold text-slate-700 max-w-[110px] truncate">{{ $currentUser->name ?? 'Admin' }}</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                        </button>

                        <div
                            x-show="profileOpen"
                            x-transition.origin.top.right
                            x-cloak
                            class="absolute right-0 mt-2 w-60 bg-white border border-slate-200 rounded-xl shadow-xl py-1.5 z-50"
                        >
                            <div class="px-3.5 py-2.5 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-900 truncate">{{ $currentUser->name ?? 'Admin' }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $currentUser->email ?? '' }}</p>
                            </div>
                            <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <i data-lucide="settings" class="w-4 h-4 text-slate-400"></i>
                                <span>Pengaturan Website</span>
                            </a>
                            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <i data-lucide="globe" class="w-4 h-4 text-slate-400"></i>
                                <span>Lihat Website</span>
                            </a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                                    <i data-lucide="log-out" class="w-4 h-4"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Scrollable Content Area --}}
            <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
                {{-- Centralized Flash Notifications --}}
                @if(session('success'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="mb-6 flex items-start justify-between gap-3 px-4 py-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"
                        role="status"
                    >
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-emerald-600/70 hover:text-emerald-800 p-0.5" aria-label="Tutup notifikasi">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="mb-6 flex items-start justify-between gap-3 px-4 py-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm"
                        role="alert"
                    >
                        <div class="flex items-center gap-2.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-red-600/70 hover:text-red-800 p-0.5" aria-label="Tutup notifikasi">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="mb-6 px-4 py-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm"
                        role="alert"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-2.5">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-red-600 shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="font-semibold">Mohon periksa kembali input berikut:</p>
                                    <ul class="mt-1 list-disc list-inside text-xs text-red-700 space-y-0.5">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <button type="button" @click="show = false" class="text-red-600/70 hover:text-red-800 p-0.5" aria-label="Tutup pesan error">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Page Content --}}
                @yield('admin_content')
            </main>

            <footer class="border-t border-slate-200/80 px-4 sm:px-6 lg:px-8 py-4 text-xs text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} {{ $siteName }} Admin Console.</span>
                <span class="font-mono text-[11px]">Laravel {{ app()->version() }} &middot; PHP {{ PHP_VERSION }}</span>
            </footer>
        </div>
    </div>

    {{-- Global Command Search Modal (Ctrl K) --}}
    <div
        x-show="searchOpen"
        x-cloak
        class="fixed inset-0 z-[85] flex items-start justify-center pt-[12vh] px-4"
        role="dialog"
        aria-modal="true"
        aria-label="Pencarian cepat admin"
    >
        <div
            x-show="searchOpen"
            x-transition.opacity
            @click="searchOpen = false"
            class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"
        ></div>

        <div
            x-show="searchOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="relative z-10 w-full max-w-lg bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden"
        >
            <div class="flex items-center gap-3 px-4 py-3.5 border-b border-slate-100">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 shrink-0"></i>
                <input
                    type="text"
                    x-ref="searchInput"
                    x-model="searchQuery"
                    @keydown.down.prevent="moveSelection(1)"
                    @keydown.up.prevent="moveSelection(-1)"
                    @keydown.enter.prevent="goToSelected()"
                    placeholder="Cari halaman, menu, atau aksi cepat..."
                    class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
                >
                <button type="button" @click="searchOpen = false" class="text-[11px] font-mono px-1.5 py-0.5 rounded border border-slate-200 text-slate-400 hover:text-slate-700">
                    ESC
                </button>
            </div>

            <div class="max-h-80 overflow-y-auto py-2">
                <template x-for="(item, idx) in filteredSearch" :key="item.url + item.label">
                    <a
                        :href="item.url"
                        @mouseenter="activeIndex = idx"
                        class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm transition-colors"
                        :class="activeIndex === idx ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-50'"
                    >
                        <span class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 text-xs"
                                  :class="activeIndex === idx ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500'">
                                <i :class="item.icon"></i>
                            </span>
                            <span class="font-medium truncate" x-text="item.label"></span>
                        </span>
                        <span class="text-[11px] font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 shrink-0" x-text="item.group"></span>
                    </a>
                </template>
                <div x-show="filteredSearch.length === 0" class="px-4 py-8 text-center text-sm text-slate-400">
                    Tidak ada hasil untuk "<span x-text="searchQuery" class="font-semibold text-slate-600"></span>".
                </div>
            </div>
        </div>
    </div>

    {{-- Global Reusable Confirm Dialog --}}
    <x-admin.confirm-modal />

    <script>
        function adminShell(config) {
            return {
                collapsed: localStorage.getItem('admin_sidebar_collapsed') === '1',
                mobileOpen: false,
                sosmedOpen: Boolean(config.sosmedOpen),
                aiOpen: Boolean(config.aiOpen),
                affiliateOpen: Boolean(config.affiliateOpen),
                quickMenuOpen: false,
                notifOpen: false,
                profileOpen: false,
                searchOpen: false,
                searchQuery: '',
                activeIndex: 0,
                searchItems: config.searchItems || [],
                tooltip: { visible: false, text: '', x: 0, y: 0 },

                toggleCollapse() {
                    this.collapsed = !this.collapsed;
                    localStorage.setItem('admin_sidebar_collapsed', this.collapsed ? '1' : '0');
                },

                showTooltip(event, text) {
                    if (!this.collapsed || this.mobileOpen) return;
                    const rect = event.currentTarget.getBoundingClientRect();
                    this.tooltip = {
                        visible: true,
                        text,
                        x: rect.right + 12,
                        y: rect.top + rect.height / 2,
                    };
                },

                hideTooltip() {
                    this.tooltip.visible = false;
                },

                openSearch() {
                    this.searchOpen = true;
                    this.searchQuery = '';
                    this.activeIndex = 0;
                    this.quickMenuOpen = false;
                    this.notifOpen = false;
                    this.profileOpen = false;
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) this.$refs.searchInput.focus();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                closeAllOverlays() {
                    this.searchOpen = false;
                    this.mobileOpen = false;
                    this.quickMenuOpen = false;
                    this.notifOpen = false;
                    this.profileOpen = false;
                },

                get filteredSearch() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (!q) return this.searchItems;
                    return this.searchItems.filter(
                        (item) =>
                            item.label.toLowerCase().includes(q) ||
                            item.group.toLowerCase().includes(q)
                    );
                },

                moveSelection(delta) {
                    const len = this.filteredSearch.length;
                    if (!len) return;
                    this.activeIndex = (this.activeIndex + delta + len) % len;
                },

                goToSelected() {
                    const target = this.filteredSearch[this.activeIndex];
                    if (target && target.url) {
                        window.location.href = target.url;
                    }
                },
            };
        }
    </script>

    @yield('scripts')
    @stack('scripts')
</body>
</html>
