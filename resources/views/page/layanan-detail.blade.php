@extends('layouts.app')

@section('title', $profile['seo_title'] ?? ($currentCategory->display_name . ' — Harga Layanan ' . setting('site_name', 'Andrew.DevLog Studio')))
@section('meta_description', $profile['seo_description'] ?? ($currentCategory->description ?: 'Pilihan paket harga ' . $currentCategory->display_name . ' profesional dan transparan dari Andrew.DevLog Studio.'))

@section('head')
@php
    $crumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Daftar Harga', 'item' => route('harga')],
    ];
    if ($currentCategory->parent_id && $activeParent) {
        $crumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $activeParent->display_name, 'item' => route('harga.layanan', $activeParent->slug)];
        $crumbItems[] = ['@type' => 'ListItem', 'position' => 4, 'name' => $currentCategory->display_name, 'item' => route('harga.layanan', $currentCategory->slug)];
    } else {
        $crumbItems[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $currentCategory->display_name, 'item' => route('harga.layanan', $currentCategory->slug)];
    }

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $crumbItems,
    ];

    $serviceSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $currentCategory->display_name,
        'description' => $profile['seo_description'] ?? $profile['hero_subtitle'],
        'provider' => [
            '@type' => 'Organization',
            'name' => setting('site_name', 'Andrew.DevLog Studio'),
            'url' => url('/'),
        ],
        'url' => route('harga.layanan', $currentCategory->slug),
    ];

    $faqSchema = !empty($profile['faqs']) ? [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($profile['faqs'])->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
        ])->values()->all(),
    ] : null;
@endphp
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($serviceSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@if($faqSchema)
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endsection

@section('content')
@php
    $waNumber = whatsapp_number();
    $bannerWebp640 = asset('assets/image/optimized/pricing-banner-640.webp');
    $bannerWebp1120 = asset('assets/image/optimized/pricing-banner-1120.webp');
    $bannerWebp1600 = asset('assets/image/optimized/pricing-banner-1600.webp');
    $bannerFallback = asset('assets/image/' . rawurlencode('Banner Teknologi Biru dengan Pria Bersuit.png'));
    $packagesMeta = collect($presentedPackages)->map(fn ($pkg) => [
        'id' => $pkg['id'],
        'haystack' => $pkg['search_haystack'],
        'slug' => $pkg['category_slug'],
    ])->values();
    $packagesById = collect($presentedPackages)->mapWithKeys(fn ($pkg) => [
        (string) $pkg['id'] => [
            'id' => $pkg['id'],
            'name' => $pkg['name'],
            'category_id' => $pkg['category_id'],
            'category_name' => $pkg['category_name'],
            'group_label' => $pkg['group_label'],
            'description' => $pkg['description'],
            'price_formatted' => $pkg['price_formatted'],
            'price_prefix' => $pkg['price_prefix'],
            'billing_label' => $pkg['billing_label'],
            'timeline' => $pkg['timeline'],
            'warranty' => $pkg['warranty'],
            'additional_page_fee' => $pkg['additional_page_fee'],
            'inclusions' => $pkg['inclusions'],
            'exclusions' => $pkg['exclusions'],
            'has_domain_conflict' => $pkg['has_domain_conflict'],
        ],
    ]);
    $defaultCustomPayload = [
        'id' => 'custom',
        'name' => 'Penawaran Kustom — ' . $currentCategory->display_name,
        'category_id' => $currentCategory->id,
        'category_name' => $currentCategory->display_name,
        'price_formatted' => 'Hubungi untuk estimasi',
    ];
@endphp

<div
    x-data="{
        search: '',
        activeSubFilter: 'all',
        openFaq: 0,
        detailPkg: null,
        orderOpen: false,
        orderError: '',
        packagesMeta: @js($packagesMeta),
        packagesById: @js($packagesById),
        defaultCustomPayload: @js($defaultCustomPayload),
        waNumber: @js($waNumber),
        orderForm: {
            categoryId: @js($currentCategory->id),
            categoryName: @js($currentCategory->display_name),
            packageName: @js('Konsultasi ' . $currentCategory->display_name),
            priceDisplay: 'Hubungi untuk estimasi',
            selectedAddons: [],
            name: '',
            email: '',
            phone: '',
            description: ''
        },

        matchesPackage(haystack, slug) {
            const q = this.search.toLowerCase().trim();
            if (this.activeSubFilter !== 'all' && slug !== this.activeSubFilter) {
                return false;
            }
            return q === '' || haystack.includes(q);
        },

        get visiblePackageCount() {
            const q = this.search.toLowerCase().trim();
            return this.packagesMeta.filter((p) => {
                if (this.activeSubFilter !== 'all' && p.slug !== this.activeSubFilter) return false;
                return q === '' || p.haystack.includes(q);
            }).length;
        },

        openDetailModal(pkg) {
            if (!pkg) return;
            this.detailPkg = pkg;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        },

        openDetailModalById(id) {
            const pkg = this.packagesById[String(id)];
            if (pkg) this.openDetailModal(pkg);
        },

        openOrderModal(pkg, presetAddon = null) {
            const target = pkg || this.defaultCustomPayload;
            this.orderError = '';
            this.orderForm.categoryId = target.category_id || @js($currentCategory->id);
            this.orderForm.categoryName = target.category_name || @js($currentCategory->display_name);
            this.orderForm.packageName = target.name || @js('Konsultasi ' . $currentCategory->display_name);
            this.orderForm.priceDisplay = target.price_formatted || 'Hubungi untuk estimasi';
            this.orderForm.selectedAddons = presetAddon ? [presetAddon] : [];
            this.orderOpen = true;
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        },

        openOrderModalById(id, presetAddon = null) {
            const pkg = this.packagesById[String(id)];
            this.openOrderModal(pkg || this.defaultCustomPayload, presetAddon);
        },

        toggleAddon(name) {
            const idx = this.orderForm.selectedAddons.indexOf(name);
            if (idx === -1) {
                this.orderForm.selectedAddons.push(name);
            } else {
                this.orderForm.selectedAddons.splice(idx, 1);
            }
        },

        compiledBriefText() {
            const lines = [
                'Halo Andrew.DevLog Studio, saya ingin berkonsultasi / memesan layanan berikut:',
                '',
                'Kategori Layanan: ' + this.orderForm.categoryName,
                'Paket Dipilih: ' + this.orderForm.packageName,
                'Harga Tertera: ' + this.orderForm.priceDisplay,
            ];
            if (this.orderForm.selectedAddons.length > 0) {
                lines.push('Layanan Tambahan (Add-on): ' + this.orderForm.selectedAddons.join(', '));
            }
            if (this.orderForm.name.trim()) {
                lines.push('Nama: ' + this.orderForm.name.trim());
            }
            if (this.orderForm.phone.trim()) {
                lines.push('WhatsApp: ' + this.orderForm.phone.trim());
            }
            lines.push('');
            lines.push('Kebutuhan Proyek:');
            lines.push(this.orderForm.description.trim() || '(Akan dijelaskan saat diskusi)');
            return lines.join('\n');
        },

        continueViaWhatsapp() {
            if (!this.orderForm.name.trim() || !this.orderForm.description.trim()) {
                this.orderError = 'Mohon isi Nama Lengkap dan Deskripsi Kebutuhan Proyek terlebih dahulu agar brief jelas.';
                return;
            }
            this.orderError = '';
            const url = 'https://wa.me/' + this.waNumber + '?text=' + encodeURIComponent(this.compiledBriefText());
            window.open(url, '_blank', 'noopener,noreferrer');
        }
    }"
>
    @if(session('success'))
        <div class="bg-emerald-50 border-b border-emerald-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between gap-3 text-sm text-emerald-900">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 border-b border-red-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 text-sm text-red-900">
                <p class="font-semibold mb-1">Periksa kembali data brief Anda:</p>
                <ul class="text-xs list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- 1 & 2. BREADCRUMB + CATEGORY HERO -->
    <section class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-white border-b border-slate-200/80">
        <div class="absolute inset-0 bg-architectural-grid opacity-55 pointer-events-none" aria-hidden="true"></div>
        <div class="absolute -top-24 right-0 w-96 h-96 rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 relative z-10">
            <!-- 1. Breadcrumb Navigation -->
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#64748B] mb-7">
                <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
                <a href="{{ route('harga') }}" class="hover:text-[#2563EB] transition-colors">Daftar Harga</a>
                @if($currentCategory->parent_id && $activeParent)
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
                    <a href="{{ route('harga.layanan', $activeParent->slug) }}" class="hover:text-[#2563EB] transition-colors">{{ $activeParent->display_name }}</a>
                @endif
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
                <span class="text-[#0F172A] font-semibold">{{ $currentCategory->display_name }}</span>
            </nav>

            <!-- 2. Category Hero -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-8 space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-[#2563EB] text-xs font-semibold">
                        <i data-lucide="{{ $profile['lucide_icon'] }}" class="w-3.5 h-3.5"></i>
                        <span>{{ $profile['badge'] }}</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-[#0F172A] leading-[1.12]">
                        {{ $currentCategory->display_name }}
                    </h1>

                    <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-2xl">
                        {{ $currentCategory->description ?: $profile['hero_subtitle'] }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="#daftar-paket"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors shadow-[0_10px_24px_-10px_rgba(37,99,235,0.55)]">
                            <span>{{ count($presentedPackages) > 0 ? 'Lihat Daftar Paket' : 'Lihat Ruang Lingkup' }}</span>
                            <i data-lucide="arrow-down" class="w-4 h-4"></i>
                        </a>
                        <button
                            type="button"
                            @click="openOrderModal(defaultCustomPayload)"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-[#F8FAFC] text-[#0F172A] border border-slate-200 hover:border-slate-300 text-sm font-semibold transition-colors cursor-pointer"
                        >
                            <i data-lucide="message-circle" class="w-4 h-4 text-[#2563EB]"></i>
                            <span>Konsultasi &amp; Estimasi</span>
                        </button>
                    </div>
                </div>

                <!-- Verified Category Summary Card -->
                <div class="lg:col-span-4">
                    <div class="rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                            <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Ringkasan Kategori</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#2563EB] font-mono text-[11px] font-semibold">
                                {{ count($presentedPackages) > 0 ? count($presentedPackages) . ' Paket' : 'Konsultasi' }}
                            </span>
                        </div>
                        <div>
                            <p class="text-xs text-[#64748B]">Estimasi Investasi</p>
                            @if($startingPrice !== null)
                                <p class="font-display text-2xl font-bold text-[#0F172A] tabular-nums mt-0.5">
                                    Mulai Rp {{ number_format($startingPrice, 0, ',', '.') }}
                                </p>
                            @else
                                <p class="font-display text-base font-bold text-[#0F172A] mt-1">
                                    Hubungi kami untuk konsultasi dan estimasi biaya.
                                </p>
                            @endif
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-[#64748B]">
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="check" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                                <span>Spesifikasi transparan</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="check" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                                <span>Brief langsung ke tim</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. SERVICE EXPLANATION (UNIQUE PER CATEGORY) -->
    <section class="py-12 sm:py-16 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="max-w-3xl space-y-2.5">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Gambaran Layanan</p>
                <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                    {{ $profile['explanation_title'] }}
                </h2>
                <p class="text-sm sm:text-base text-[#64748B] leading-relaxed">
                    {{ $profile['explanation_body'] }}
                </p>
            </div>

            <!-- Special 9 Repair Categories Grid (Perbaikan Website) -->
            @if(!empty($profile['repair_categories']))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($profile['repair_categories'] as $repair)
                        <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-5 flex items-start gap-3.5 hover:border-blue-200 hover:bg-white transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 border border-blue-100 text-[#2563EB] flex items-center justify-center shrink-0">
                                <i data-lucide="{{ $repair['icon'] }}" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-display text-sm font-bold text-[#0F172A]">{{ $repair['title'] }}</h3>
                                <p class="text-xs text-[#64748B] leading-relaxed mt-1">{{ $repair['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- 4 Category Scope Highlights -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($profile['highlights'] as $hl)
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-5 space-y-2.5">
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-[#2563EB] flex items-center justify-center shadow-2xs">
                            <i data-lucide="{{ $hl['icon'] }}" class="w-4.5 h-4.5"></i>
                        </div>
                        <h3 class="font-display text-sm font-bold text-[#0F172A]">{{ $hl['title'] }}</h3>
                        <p class="text-xs text-[#64748B] leading-relaxed">{{ $hl['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <!-- Category Scope Clarity Box (Redesign vs Rebuild / Maintenance Fair-Use / Academic Ethics) -->
            @if(!empty($profile['comparison_note']))
                <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-6 sm:p-7">
                    <h3 class="font-display text-base sm:text-lg font-bold text-[#0F172A] mb-4">
                        {{ $profile['comparison_note']['title'] }}
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2.5">
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Termasuk dalam Cakupan</p>
                            <ul class="space-y-2">
                                @foreach($profile['comparison_note']['included'] as $item)
                                    <li class="flex items-start gap-2.5 text-sm text-slate-700">
                                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="space-y-2.5">
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Di Luar Cakupan / Ketentuan</p>
                            <ul class="space-y-2">
                                @foreach($profile['comparison_note']['excluded'] as $item)
                                    <li class="flex items-start gap-2.5 text-sm text-[#64748B]">
                                        <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0 mt-0.5"></i>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- 4 & 5. SEARCH, SUBCATEGORY FILTER, SIDEBAR & PACKAGE CARDS -->
    <section id="daftar-paket" class="py-14 sm:py-16 bg-[#F8FAFC] border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Desktop Sidebar -->
                <div class="hidden lg:block lg:col-span-3 sticky top-24 space-y-4">
                    @include('component.category-sidebar', ['currentCategory' => $currentCategory])

                    <div class="rounded-2xl bg-[#0F172A] text-white p-5 space-y-3">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#22D3EE]">Butuh Rekomendasi?</p>
                        <p class="text-sm font-bold leading-snug">Bingung menentukan paket yang paling sesuai?</p>
                        <p class="text-xs text-slate-300 leading-relaxed">Sampaikan kebutuhan Anda dan tim kami bantu petakan paket yang paling efisien.</p>
                        <button
                            type="button"
                            @click="openOrderModal(defaultCustomPayload)"
                            class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-semibold transition-colors cursor-pointer"
                        >
                            <span>Konsultasi Gratis</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>

                <!-- Packages Area -->
                <div class="lg:col-span-9 space-y-6">
                    <!-- 4. Search Package & Feature + Subcategory Tabs -->
                    <div class="rounded-2xl bg-white border border-slate-200/90 p-4 sm:p-5 space-y-4 shadow-2xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-display text-lg font-bold text-[#0F172A]">
                                    Daftar Paket {{ $currentCategory->display_name }}
                                </h2>
                                <p class="text-xs text-[#64748B] mt-0.5">
                                    Cari berdasarkan nama paket atau fitur tertentu (misalnya: Figma, CMS, Laravel, Garansi, Backup).
                                </p>
                            </div>

                            <div class="relative w-full sm:w-72 shrink-0">
                                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <label for="pricing-search" class="sr-only">Cari paket atau fitur</label>
                                <input
                                    id="pricing-search"
                                    type="search"
                                    x-model="search"
                                    placeholder="Cari paket atau fitur..."
                                    class="w-full pl-10 pr-8 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-sm text-[#0F172A] placeholder:text-slate-400 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none transition-all"
                                >
                                <button
                                    type="button"
                                    x-show="search.trim() !== ''"
                                    x-cloak
                                    @click="search = ''"
                                    aria-label="Hapus pencarian"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                                >
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Subcategory Navigation Pills (Mobile + Desktop Quick Jump) -->
                        @if($siblings->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                                <a href="{{ route('harga.layanan', $activeParent->slug) }}"
                                   class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $currentCategory->id === $activeParent->id ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-[#F8FAFC] text-slate-700 border-slate-200 hover:border-blue-300' }}">
                                    Semua {{ $activeParent->display_name }}
                                </a>
                                @foreach($siblings as $sibling)
                                    <a href="{{ route('harga.layanan', $sibling->slug) }}"
                                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $currentCategory->id === $sibling->id ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-[#F8FAFC] text-slate-700 border-slate-200 hover:border-blue-300' }}">
                                        {{ $sibling->display_name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- 5. Package Cards Grid -->
                    @if(count($presentedPackages) > 0)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
                            @foreach($presentedPackages as $pkg)
                                <x-pricing.card :pkg="$pkg" />
                            @endforeach
                        </div>

                        <!-- Empty Search Filter State -->
                        <div x-show="visiblePackageCount === 0" x-cloak class="rounded-2xl bg-white border border-slate-200 p-10 text-center space-y-3">
                            <p class="font-display text-base font-bold text-[#0F172A]">
                                Tidak ada paket yang cocok dengan "<span x-text="search"></span>"
                            </p>
                            <p class="text-sm text-[#64748B]">
                                Coba kata kunci fitur yang lebih umum atau ajukan permintaan kustom untuk kebutuhan Anda.
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                                <button type="button" @click="search = ''; activeSubFilter = 'all'" class="px-4 py-2 rounded-xl bg-[#F8FAFC] border border-slate-200 hover:bg-slate-100 text-xs font-semibold text-[#0F172A] cursor-pointer">
                                    Reset Pencarian
                                </button>
                                <button type="button" @click="openOrderModal(defaultCustomPayload)" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-xs font-semibold text-white cursor-pointer">
                                    Minta Penawaran Kustom
                                </button>
                            </div>
                        </div>
                    @else
                        <!-- Transparent Consultation State when no fixed prices exist (e.g. Jasa Skripsi/Makalah, Web UMKM) -->
                        <div class="rounded-2xl bg-white border border-slate-200 p-8 sm:p-10 text-center space-y-4">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 text-[#2563EB] flex items-center justify-center mx-auto">
                                <i data-lucide="{{ $profile['lucide_icon'] }}" class="w-5 h-5"></i>
                            </div>
                            <h3 class="font-display text-xl font-bold text-[#0F172A]">
                                Hubungi kami untuk konsultasi dan estimasi biaya.
                            </h3>
                            <p class="text-sm text-[#64748B] max-w-xl mx-auto leading-relaxed">
                                Setiap kebutuhan pada layanan {{ $currentCategory->display_name }} memiliki ruang lingkup dan tingkat kompleksitas yang berbeda. Ceritakan kebutuhan Anda agar tim kami dapat menyusun estimasi yang paling sesuai.
                            </p>
                            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                                <button
                                    type="button"
                                    @click="openOrderModal(defaultCustomPayload)"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors cursor-pointer"
                                >
                                    <span>Isi Brief Konsultasi</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </button>
                                <a href="{{ whatsapp_url('Halo Andrew.DevLog Studio, saya ingin konsultasi dan meminta estimasi biaya untuk layanan ' . $currentCategory->display_name . '.') }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-sm font-semibold transition-colors">
                                    <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-600" />
                                    <span>Chat WhatsApp</span>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- 6. PACKAGE COMPARISON TABLE (ONLY ACTUAL PACKAGES IN THIS CATEGORY) -->
    @if($comparisonTable)
        <section id="perbandingan-paket" class="py-14 sm:py-16 bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                    <div class="max-w-2xl space-y-2">
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Perbandingan Paket</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                            Bandingkan spesifikasi setiap paket {{ $currentCategory->display_name }}
                        </h2>
                        <p class="text-sm text-[#64748B]">
                            Geser tabel ke samping pada layar kecil untuk membandingkan fitur, teknologi, dan ketentuan antar paket secara langsung.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-white shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[680px]">
                            <thead>
                                <tr class="bg-[#F8FAFC] border-b border-slate-200">
                                    <th class="py-4 px-5 text-xs font-mono font-semibold uppercase tracking-wider text-[#64748B] w-56 sticky left-0 bg-[#F8FAFC] z-10 border-r border-slate-200/70">
                                        Kriteria
                                    </th>
                                    @foreach($comparisonTable['columns'] as $col)
                                        <th class="py-4 px-5 align-top {{ $col['is_popular'] ? 'bg-blue-50/60' : '' }}">
                                            <div class="space-y-1">
                                                @if($col['is_popular'])
                                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#2563EB] text-white font-mono text-[9px] font-semibold uppercase tracking-wider">Rekomendasi</span>
                                                @endif
                                                <p class="font-display text-sm font-bold text-[#0F172A]">{{ $col['name'] }}</p>
                                                <p class="font-mono text-xs font-bold text-[#2563EB] tabular-nums">{{ $col['price_formatted'] }}</p>
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs sm:text-[13px]">
                                @foreach($comparisonTable['rows'] as $row)
                                    <tr class="hover:bg-[#F8FAFC]/70 transition-colors">
                                        <td class="py-3.5 px-5 font-semibold text-[#0F172A] sticky left-0 bg-white z-10 border-r border-slate-100">
                                            {{ $row['label'] }}
                                        </td>
                                        @foreach($row['values'] as $idx => $cell)
                                            @php $colPopular = $comparisonTable['columns'][$idx]['is_popular'] ?? false; @endphp
                                            <td class="py-3.5 px-5 {{ $colPopular ? 'bg-blue-50/25' : '' }}">
                                                @if($cell['type'] === 'yes')
                                                    <span class="inline-flex items-start gap-1.5 text-slate-800 font-medium">
                                                        <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                                                        <span>{{ $cell['text'] }}</span>
                                                    </span>
                                                @elseif($cell['type'] === 'no')
                                                    <span class="inline-flex items-start gap-1.5 text-slate-400">
                                                        <i data-lucide="minus-circle" class="w-4 h-4 text-slate-300 shrink-0 mt-0.5"></i>
                                                        <span>{{ $cell['text'] }}</span>
                                                    </span>
                                                @elseif($cell['type'] === 'text')
                                                    <span class="font-semibold text-[#0F172A]">{{ $cell['text'] }}</span>
                                                @else
                                                    <span class="text-[#64748B]">{{ $cell['text'] }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- 7. ADDITIONAL SERVICES / ADD-ONS -->
    @if(!empty($profile['addons']))
        <section id="layanan-tambahan" class="py-14 sm:py-16 bg-[#F8FAFC] border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl space-y-2 mb-9">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Layanan Tambahan</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                        Add-On &amp; Penyesuaian Opsional
                    </h2>
                    <p class="text-sm text-[#64748B]">
                        Lengkapi paket pilihan Anda dengan modul tambahan sesuai kebutuhan proyek. Klik add-on untuk menyertakannya langsung ke brief pemesanan.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($profile['addons'] as $addon)
                        <div class="rounded-2xl bg-white border border-slate-200/90 hover:border-blue-300 p-5 flex flex-col justify-between gap-4 transition-all">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-display text-sm sm:text-base font-bold text-[#0F172A]">{{ $addon['name'] }}</h3>
                                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-[#2563EB] flex items-center justify-center shrink-0">
                                        <i data-lucide="plus" class="w-4 h-4"></i>
                                    </span>
                                </div>
                                <p class="text-xs text-[#64748B] leading-relaxed mt-2">{{ $addon['desc'] }}</p>
                            </div>
                            <div class="pt-3.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-[#0F172A]">{{ $addon['price'] ?: 'Hubungi untuk estimasi' }}</span>
                                <button
                                    type="button"
                                    @click="openOrderModal(defaultCustomPayload, @js($addon['name']))"
                                    class="text-xs font-semibold text-[#2563EB] hover:text-[#1D4ED8] cursor-pointer"
                                >
                                    Ajukan &rarr;
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 8. IMPORTANT TERMS -->
    @if(!empty($profile['terms']))
        <section id="ketentuan-layanan" class="py-12 sm:py-14 bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 border border-blue-100 text-[#2563EB] flex items-center justify-center shrink-0">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="font-display text-lg font-bold text-[#0F172A]">Ketentuan Penting {{ $currentCategory->display_name }}</h2>
                            <p class="text-xs text-[#64748B]">Disampaikan di awal agar kolaborasi berjalan transparan dan nyaman.</p>
                        </div>
                    </div>

                    <ul class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @foreach($profile['terms'] as $term)
                            <li class="flex items-start gap-2.5 text-sm text-slate-700 leading-relaxed bg-white border border-slate-200/70 rounded-xl p-4">
                                <i data-lucide="info" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                                <span>{{ $term }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endif

    <!-- 9. CATEGORY FAQ -->
    @if(!empty($profile['faqs']))
        <section id="faq-kategori" class="py-14 sm:py-16 bg-[#F8FAFC] border-b border-slate-200/80">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto space-y-2 mb-10">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">FAQ Layanan</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                        Pertanyaan Seputar {{ $currentCategory->display_name }}
                    </h2>
                </div>

                <div class="space-y-3">
                    @foreach($profile['faqs'] as $idx => $faq)
                        <div class="rounded-2xl bg-white border border-slate-200/90 overflow-hidden" :class="openFaq === {{ $idx }} ? 'border-blue-300 shadow-xs' : ''">
                            <button
                                type="button"
                                @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}"
                                :aria-expanded="(openFaq === {{ $idx }}).toString()"
                                class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 cursor-pointer"
                            >
                                <span class="font-display text-sm sm:text-base font-bold text-[#0F172A]">{{ $faq['q'] }}</span>
                                <span class="w-7 h-7 rounded-lg bg-[#F8FAFC] border border-slate-200 flex items-center justify-center text-[#64748B] shrink-0 transition-transform duration-200" :class="openFaq === {{ $idx }} ? 'rotate-180 bg-blue-50 border-blue-200 text-[#2563EB]' : ''">
                                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                </span>
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-cloak class="px-6 pb-5 pt-0 text-sm text-[#64748B] leading-relaxed border-t border-slate-100">
                                <p class="pt-3.5">{{ $faq['a'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 10. CUSTOM QUOTATION CTA -->
    <section class="py-14 sm:py-16 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-gradient-to-br from-[#F8FBFF] via-white to-[#EFF6FF] border border-blue-200/80 shadow-[0_24px_60px_-24px_rgba(37,99,235,0.22)] relative overflow-hidden lg:min-h-[390px] flex flex-col lg:flex-row lg:items-center">
                <picture aria-hidden="true" class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none">
                    <source type="image/webp" srcset="{{ $bannerWebp1120 }} 1120w, {{ $bannerWebp1600 }} 1600w" sizes="1280px">
                    <img
                        src="{{ $bannerFallback }}"
                        alt=""
                        width="1120"
                        height="560"
                        loading="lazy"
                        decoding="async"
                        class="w-full h-full object-cover object-[right_18%]"
                    >
                </picture>
                <div
                    class="hidden lg:block absolute inset-0 bg-gradient-to-r from-white/92 via-white/55 via-[38%] to-transparent to-[60%] pointer-events-none"
                    aria-hidden="true"
                ></div>

                <div class="relative z-10 w-full lg:w-[58%] xl:w-[55%] p-7 sm:p-10 lg:p-12 space-y-4">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50/95 border border-blue-200/90 font-mono text-[11px] font-semibold text-[#2563EB]">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span>Penawaran Khusus</span>
                    </span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A] leading-tight">
                        Punya spesifikasi {{ $currentCategory->display_name }} di luar daftar paket?
                    </h2>
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-xl">
                        Kirim ringkasan kebutuhan proyek Anda dan dapatkan estimasi biaya serta rekomendasi teknis yang disesuaikan dengan target bisnis Anda.
                    </p>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                        <button
                            type="button"
                            @click="openOrderModal(defaultCustomPayload)"
                            class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-[0_12px_28px_-10px_rgba(37,99,235,0.55)] transition-all cursor-pointer"
                        >
                            <span>Minta Penawaran</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog Studio, saya ingin meminta penawaran kustom untuk layanan ' . $currentCategory->display_name . '.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white/95 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 text-[#0F172A] hover:text-emerald-800 text-sm font-semibold shadow-2xs transition-all">
                            <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-600" />
                            <span>Konsultasi WhatsApp</span>
                        </a>
                    </div>
                </div>

                <div class="lg:hidden relative w-full border-t border-blue-100/80 overflow-hidden">
                    <picture>
                        <source type="image/webp" srcset="{{ $bannerWebp640 }} 640w, {{ $bannerWebp1120 }} 1120w" sizes="(max-width: 639px) 100vw, 768px">
                        <img
                            src="{{ $bannerFallback }}"
                            alt="Penawaran Khusus {{ $currentCategory->display_name }} Andrew.DevLog Studio"
                            width="640"
                            height="320"
                            loading="lazy"
                            decoding="async"
                            class="w-full aspect-[2/1] object-cover object-right-top block"
                        >
                    </picture>
                </div>
            </div>
        </div>
    </section>

    <!-- 11. RELATED SERVICES -->
    @if($relatedCategories->isNotEmpty())
        <section class="py-14 sm:py-16 bg-[#F8FAFC]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Layanan Lainnya</p>
                        <h2 class="font-display text-2xl font-bold tracking-tight text-[#0F172A] mt-1">
                            Jelajahi Kategori Layanan Terkait
                        </h2>
                    </div>
                    <a href="{{ route('harga') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#2563EB] hover:underline">
                        <span>Lihat Semua Kategori</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($relatedCategories as $rel)
                        <a href="{{ $rel['url'] }}"
                           class="group rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB]/50 p-5 flex flex-col justify-between gap-4 transition-all hover:shadow-sm">
                            <div class="space-y-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 text-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white flex items-center justify-center transition-colors">
                                    <i data-lucide="{{ $rel['icon'] }}" class="w-4.5 h-4.5"></i>
                                </div>
                                <h3 class="font-display text-base font-bold text-[#0F172A] group-hover:text-[#2563EB] transition-colors">
                                    {{ $rel['display_name'] }}
                                </h3>
                                <p class="text-xs text-[#64748B] line-clamp-2 leading-relaxed">
                                    {{ $rel['summary'] }}
                                </p>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-semibold text-[#0F172A] group-hover:text-[#2563EB]">
                                <span>
                                    @if($rel['min_price'] !== null)
                                        Mulai Rp {{ number_format($rel['min_price'], 0, ',', '.') }}
                                    @else
                                        Lihat Detail
                                    @endif
                                </span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Reusable Detail & Interactive Order Modals -->
    <x-pricing.order-modal
        :categoryName="$currentCategory->display_name"
        :categoryId="$currentCategory->id"
        :addons="$profile['addons'] ?? []"
    />
</div>
@endsection
