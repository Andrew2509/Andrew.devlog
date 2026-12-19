@extends('layouts.app')

@section('title', 'Portofolio Karya — ' . setting('site_name', 'Andrew.DevLog Studio'))
@section('meta_description', 'Jelajahi portofolio resmi Andrew.DevLog Studio: website pendidikan, aplikasi mobile Flutter, desain UI/UX, platform top-up game, dan integrasi API yang dibangun dengan kualitas produksi.')
@section('meta_keywords', 'portofolio website, studi kasus web development, aplikasi mobile flutter, ui ux design, api integration, andrew devlog studio')
@section('meta_image', asset('assets/image/optimized/portfolio-founder-820.jpg'))

@section('head')
    <link rel="preload"
          as="image"
          href="{{ asset('assets/image/optimized/portfolio-founder-820.webp') }}"
          imagesrcset="{{ asset('assets/image/optimized/portfolio-founder-540.webp') }} 540w, {{ asset('assets/image/optimized/portfolio-founder-820.webp') }} 820w, {{ asset('assets/image/optimized/portfolio-founder-1100.webp') }} 1100w"
          imagesizes="(max-width: 1023px) 92vw, 44vw"
          type="image/webp"
          fetchpriority="high">
    @php
        $portfolioSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Beranda',
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => 'Portofolio',
                            'item' => route('portfolio'),
                        ],
                    ],
                ],
                [
                    '@type' => 'CollectionPage',
                    'name' => 'Portofolio Karya — ' . setting('site_name', 'Andrew.DevLog Studio'),
                    'description' => 'Kumpulan proyek website, aplikasi mobile, UI/UX, dan integrasi API oleh Andrew.DevLog Studio.',
                    'url' => route('portfolio'),
                    'numberOfItems' => $stats['total'] ?? count($presentedProjects),
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($portfolioSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
@php
    $projectsForJs = collect($presentedProjects)->map(fn (array $p) => [
        'id' => $p['id'],
        'category' => $p['category'],
        'search' => $p['search_index'],
    ])->values()->all();
@endphp

<div x-data="{
        selectedCategory: 'all',
        search: '',
        projects: @js($projectsForJs),
        matches(id) {
            const item = this.projects.find(p => p.id === id);
            if (!item) return false;
            const catOk = this.selectedCategory === 'all' || item.category === this.selectedCategory;
            const q = this.search.trim().toLowerCase();
            const searchOk = q === '' || item.search.includes(q);
            return catOk && searchOk;
        },
        get visibleCount() {
            const q = this.search.trim().toLowerCase();
            return this.projects.filter(item => {
                const catOk = this.selectedCategory === 'all' || item.category === this.selectedCategory;
                const searchOk = q === '' || item.search.includes(q);
                return catOk && searchOk;
            }).length;
        },
        resetFilters() {
            this.selectedCategory = 'all';
            this.search = '';
        }
    }">

    <!-- 1. PORTFOLIO HERO SECTION -->
    <section id="hero-section" class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-[#F8FAFC] border-b border-slate-200/80">
        <!-- Subtle architectural grid & soft blue radial depth -->
        <div class="absolute inset-0 bg-architectural-grid opacity-45 pointer-events-none"></div>
        <div aria-hidden="true" class="absolute -top-24 right-0 w-[460px] h-[460px] rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none"></div>
        <div aria-hidden="true" class="absolute bottom-0 left-0 w-[340px] h-[340px] rounded-full bg-[#0EA5E9]/8 blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 sm:pt-14 sm:pb-16 lg:pt-16 lg:pb-20 relative z-10">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="inline-flex items-center gap-2 text-xs font-medium text-[#64748B]">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300">/</li>
                    <li class="text-[#0F172A] font-semibold" aria-current="page">Portofolio</li>
                </ol>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 xl:gap-12 items-center">
                <!-- Left Column: Copy & Actions -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                        <span>Portofolio Resmi · Andrew.DevLog Studio</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-4xl lg:text-[44px] xl:text-[50px] font-bold tracking-tight text-[#0F172A] leading-[1.12]">
                        Karya Digital yang Mengubah Ide Menjadi <span class="text-[#2563EB]">Solusi Nyata.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-2xl">
                        Jelajahi berbagai website, aplikasi mobile, sistem bisnis, dan solusi digital yang dikembangkan oleh Andrew.DevLog Studio dengan fokus pada fungsi, pengalaman pengguna, dan kualitas implementasi.
                    </p>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-3.5 pt-1">
                        <a href="#daftar-proyek"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-sm shadow-blue-600/20 transition-all">
                            <span>Jelajahi Proyek</span>
                            <i data-lucide="arrow-down" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ route('pesan') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 hover:border-[#2563EB] text-[#0F172A] hover:text-[#2563EB] text-sm font-semibold transition-all">
                            <span>Mulai Proyek Bersama Kami</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2 text-xs text-[#64748B]">
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#0EA5E9]"></i>
                            <span>Arsitektur Kode Rapi</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#0EA5E9]"></i>
                            <span>Responsif Desktop &amp; Mobile</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#0EA5E9]"></i>
                            <span>Studi Kasus Terverifikasi</span>
                        </span>
                    </div>
                </div>

                <!-- Right Column: Separate Responsive Founder Illustration (Actual Project Asset) -->
                <div class="lg:col-span-5">
                    <div class="relative max-w-lg mx-auto lg:max-w-none">
                        <div aria-hidden="true" class="absolute -inset-2 rounded-[28px] bg-gradient-to-tr from-[#2563EB]/15 via-[#0EA5E9]/10 to-[#22D3EE]/15 blur-xl opacity-80"></div>
                        <figure class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-[#EFF6FF] via-white to-[#E0F2FE] border border-blue-200/80 shadow-[0_22px_50px_-22px_rgba(37,99,235,0.28)]">
                            <picture>
                                <source type="image/webp"
                                        srcset="{{ asset('assets/image/optimized/portfolio-founder-540.webp') }} 540w, {{ asset('assets/image/optimized/portfolio-founder-820.webp') }} 820w, {{ asset('assets/image/optimized/portfolio-founder-1100.webp') }} 1100w"
                                        sizes="(max-width: 1023px) 92vw, 42vw">
                                <img src="{{ asset('assets/image/optimized/portfolio-founder-820.jpg') }}"
                                     alt="Ilustrasi Founder Andrew.DevLog Studio — Software & Web Engineering"
                                     width="820"
                                     height="525"
                                     fetchpriority="high"
                                     decoding="async"
                                     class="w-full h-auto block object-cover aspect-[1130/724]">
                            </picture>
                            <figcaption class="px-4 py-3 bg-white/95 border-t border-slate-200/80 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-[#0F172A] truncate">Andrew.DevLog Studio</p>
                                    <p class="text-[11px] text-[#64748B] truncate">Full-Stack Web, Mobile &amp; API Engineering</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] font-mono text-[10px] font-semibold text-[#2563EB]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#0EA5E9]"></span>
                                    <span>{{ $stats['total'] }} Karya</span>
                                </span>
                            </figcaption>
                        </figure>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. PORTFOLIO STATISTICS (100% REAL PUBLISHED DB METRICS) -->
    <section aria-label="Statistik Portofolio" class="bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                @foreach($stats['cards'] as $card)
                    <div x-data="{
                            target: {{ (int) $card['value'] }},
                            shown: {{ (int) $card['value'] }},
                            animated: false,
                            animate() {
                                if (this.animated || this.target <= 1 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                this.animated = true;
                                const duration = 550;
                                const start = performance.now();
                                const tick = (now) => {
                                    const p = Math.min((now - start) / duration, 1);
                                    this.shown = Math.round(1 + (this.target - 1) * (1 - Math.pow(1 - p, 3)));
                                    if (p < 1) requestAnimationFrame(tick);
                                };
                                requestAnimationFrame(tick);
                            }
                        }"
                        x-init="if ('IntersectionObserver' in window) { const io = new IntersectionObserver((entries) => { if (entries[0].isIntersecting) { animate(); io.disconnect(); } }, { threshold: 0.3 }); io.observe($el); }"
                        class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 sm:p-5 flex items-start gap-3.5 hover:border-blue-300/70 transition-colors">
                        <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center shrink-0">
                            <i data-lucide="{{ $card['icon'] }}" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight leading-none" x-text="shown">{{ $card['value'] }}</p>
                            <p class="text-xs sm:text-sm font-semibold text-[#0F172A] mt-1.5 leading-snug">{{ $card['label'] }}</p>
                            <p class="text-[11px] text-[#64748B] mt-0.5">{{ $card['hint'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3. FEATURED PROJECT SPOTLIGHT -->
    @if($featuredProject)
        <section aria-labelledby="featured-project-heading" class="py-12 sm:py-16 bg-[#F8FAFC] border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB] mb-1.5">Sorotan Utama</p>
                        <h2 id="featured-project-heading" class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                            Proyek Unggulan Terverifikasi
                        </h2>
                    </div>
                    <p class="text-sm text-[#64748B] max-w-md">
                        Dipilih berdasarkan kelengkapan implementasi, kejelasan fungsi, serta kualitas dokumentasi proyek.
                    </p>
                </div>

                <article class="rounded-3xl bg-white border border-slate-200 shadow-[0_18px_45px_-26px_rgba(15,23,42,0.14)] overflow-hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                        <!-- Visual Showcase Frame -->
                        <div class="lg:col-span-7 bg-gradient-to-br from-slate-100 via-[#EFF6FF]/60 to-slate-100 p-5 sm:p-7 flex items-center justify-center border-b lg:border-b-0 lg:border-r border-slate-200/80">
                            <a href="{{ $featuredProject['detail_url'] }}" class="block w-full group">
                                @if($featuredProject['has_image'])
                                    <div class="rounded-2xl overflow-hidden bg-white border border-slate-200/90 shadow-md">
                                        <!-- Minimal Studio Window Header -->
                                        <div class="h-8 px-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                            </div>
                                            <span class="font-mono text-[10px] text-[#64748B] truncate max-w-[240px]">
                                                {{ $featuredProject['live_url'] ? parse_url($featuredProject['live_url'], PHP_URL_HOST) : 'portofolio/' . $featuredProject['slug'] }}
                                            </span>
                                            <span class="font-mono text-[10px] font-semibold text-[#2563EB] uppercase">Featured</span>
                                        </div>
                                        <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                                            <img src="{{ $featuredProject['image_url'] }}"
                                                 alt="Tampilan proyek unggulan {{ $featuredProject['title'] }}"
                                                 width="800"
                                                 height="500"
                                                 loading="lazy"
                                                 decoding="async"
                                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                        </div>
                                    </div>
                                @else
                                    <div class="rounded-2xl overflow-hidden border border-slate-200/90 shadow-md aspect-[16/10]">
                                        @include('component.project-preview', [
                                            'title' => $featuredProject['title'],
                                            'category' => $featuredProject['category'],
                                            'slug' => $featuredProject['slug'],
                                        ])
                                    </div>
                                @endif
                            </a>
                        </div>

                        <!-- Featured Project Metadata & Summary -->
                        <div class="lg:col-span-5 p-6 sm:p-8 lg:p-9 flex flex-col justify-between gap-6">
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                                        {{ $featuredProject['category'] }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-semibold {{ $featuredProject['status']['badge_class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $featuredProject['status']['dot_class'] }}"></span>
                                        {{ $featuredProject['status']['label'] }}
                                    </span>
                                    @if($featuredProject['completion_date'])
                                        <span class="font-mono text-xs text-[#64748B] ml-auto">{{ $featuredProject['completion_date'] }}</span>
                                    @endif
                                </div>

                                <h3 class="font-display text-2xl sm:text-[26px] font-bold text-[#0F172A] tracking-tight leading-snug">
                                    <a href="{{ $featuredProject['detail_url'] }}" class="hover:text-[#2563EB] transition-colors">
                                        {{ $featuredProject['title'] }}
                                    </a>
                                </h3>

                                <p class="text-sm sm:text-[15px] text-[#64748B] leading-relaxed">
                                    {{ $featuredProject['summary'] }}
                                </p>

                                @if(!empty($featuredProject['technologies']))
                                    <div class="pt-1">
                                        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Teknologi Utama</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach(array_slice($featuredProject['technologies'], 0, 6) as $tech)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $tech['tone'] }}">
                                                    <i data-lucide="{{ $tech['icon'] }}" class="w-3 h-3"></i>
                                                    {{ $tech['label'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-5 border-t border-slate-200/80 flex flex-wrap items-center gap-3">
                                <a href="{{ $featuredProject['detail_url'] }}"
                                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs sm:text-sm font-semibold transition-colors">
                                    <span>Lihat Detail Proyek</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </a>

                                @if($featuredProject['live_url'])
                                    <a href="{{ $featuredProject['live_url'] }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white hover:bg-[#EFF6FF] border border-slate-200 hover:border-[#2563EB]/40 text-[#2563EB] text-xs sm:text-sm font-semibold transition-colors">
                                        <span>Live Demo</span>
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>
                                @elseif($featuredProject['figma_url'])
                                    <a href="{{ $featuredProject['figma_url'] }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white hover:bg-fuchsia-50 border border-slate-200 hover:border-fuchsia-300 text-fuchsia-700 text-xs sm:text-sm font-semibold transition-colors">
                                        <i data-lucide="figma" class="w-3.5 h-3.5"></i>
                                        <span>Prototipe Figma</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    @endif

    <!-- 4. FILTER, SEARCH & PROJECT CATALOG GRID -->
    <section id="daftar-proyek" class="py-14 sm:py-20 bg-white scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB] mb-1.5">Katalog Proyek</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                        Semua Karya &amp; Studi Kasus
                    </h2>
                </div>
                <p class="text-xs sm:text-sm font-medium text-[#64748B]">
                    Menampilkan <span class="font-bold text-[#0F172A]" x-text="visibleCount">{{ count($presentedProjects) }}</span> dari <span class="font-bold text-[#0F172A]">{{ count($presentedProjects) }}</span> proyek
                </p>
            </div>

            <!-- Filter Pills & Search Toolbar -->
            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-3.5 sm:p-4 mb-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <!-- Category Pills (Horizontally scrollable on mobile) -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5 lg:pb-0" role="tablist" aria-label="Filter kategori proyek">
                    @foreach($filterCategories as $filter)
                        <button type="button"
                                role="tab"
                                :aria-selected="selectedCategory === @js($filter['value'])"
                                @click="selectedCategory = @js($filter['value'])"
                                :class="selectedCategory === @js($filter['value'])
                                    ? 'bg-[#0F172A] text-white border-[#0F172A] shadow-xs'
                                    : 'bg-white text-[#64748B] border-slate-200 hover:border-[#2563EB]/40 hover:text-[#0F172A]'"
                                class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                            <span>{{ $filter['label'] }}</span>
                            <span :class="selectedCategory === @js($filter['value']) ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-600'"
                                  class="px-1.5 py-0.5 rounded-md font-mono text-[10px]">
                                {{ $filter['count'] }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <!-- Search Input with Clear Button -->
                <div class="relative w-full lg:w-80 shrink-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <label for="portfolio-search" class="sr-only">Cari berdasarkan judul, kategori, atau teknologi</label>
                    <input id="portfolio-search"
                           type="text"
                           x-model="search"
                           placeholder="Cari judul, kategori, atau teknologi..."
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-white border border-slate-200 text-sm text-[#0F172A] placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none transition-all">
                    <button type="button"
                            x-show="search.trim().length > 0"
                            x-cloak
                            @click="search = ''"
                            aria-label="Bersihkan pencarian"
                            class="w-7 h-7 rounded-lg text-slate-400 hover:text-[#0F172A] hover:bg-slate-100 flex items-center justify-center absolute right-2 top-1/2 -translate-y-1/2 transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>

            @if(!empty($presentedProjects))
                <!-- Project Cards Grid -->
                <div x-show="visibleCount > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7">
                    @foreach($presentedProjects as $project)
                        <article id="project-{{ $project['id'] }}"
                                 x-show="matches({{ $project['id'] }})"
                                 class="rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB]/40 shadow-[0_2px_10px_-4px_rgba(15,23,42,0.06)] hover:shadow-[0_18px_38px_-22px_rgba(37,99,235,0.28)] hover:-translate-y-0.5 transition-all duration-250 overflow-hidden flex flex-col group">

                            <!-- Cover Thumbnail (16:10 consistent ratio) -->
                            <a href="{{ $project['detail_url'] }}" class="relative block aspect-[16/10] bg-slate-100 border-b border-slate-200/80 overflow-hidden">
                                @if($project['has_image'])
                                    <img src="{{ $project['image_url'] }}"
                                         alt="Tampilan proyek {{ $project['title'] }}"
                                         width="640"
                                         height="400"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                                @else
                                    @include('component.project-preview', [
                                        'title' => $project['title'],
                                        'category' => $project['category'],
                                        'slug' => $project['slug'],
                                    ])
                                @endif

                                @if($project['is_featured'])
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#0F172A]/90 backdrop-blur-xs text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                        Featured
                                    </span>
                                @endif
                            </a>

                            <!-- Card Body -->
                            <div class="p-6 flex-1 flex flex-col">
                                <!-- Category, Status & Year -->
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                    <span class="px-2.5 py-1 rounded-lg bg-[#EFF6FF] text-[#2563EB] text-[11px] font-semibold">
                                        {{ $project['category'] }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-semibold {{ $project['status']['badge_class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $project['status']['dot_class'] }}"></span>
                                            {{ $project['status']['label'] }}
                                        </span>
                                        @if($project['completion_date'])
                                            <span class="font-mono text-[11px] text-slate-400">{{ $project['completion_date'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Title -->
                                <h3 class="font-display text-lg font-bold text-[#0F172A] tracking-tight leading-snug mb-2 group-hover:text-[#2563EB] transition-colors">
                                    <a href="{{ $project['detail_url'] }}">
                                        {{ $project['title'] }}
                                    </a>
                                </h3>

                                <!-- Concise 2-3 Sentence Summary -->
                                <p class="text-sm text-[#64748B] leading-relaxed line-clamp-3 mb-4 flex-1">
                                    {{ $project['summary'] }}
                                </p>

                                <!-- Verified Technology Tags -->
                                @if(!empty($project['technologies']))
                                    <div class="flex flex-wrap items-center gap-1.5 mb-5">
                                        @foreach(array_slice($project['technologies'], 0, 4) as $tech)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200/80 text-[11px] font-medium text-slate-700">
                                                {{ $tech['label'] }}
                                            </span>
                                        @endforeach
                                        @if(count($project['technologies']) > 4)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-mono text-slate-500">
                                                +{{ count($project['technologies']) - 4 }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <!-- Consistent Card Actions -->
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3 mt-auto">
                                    <a href="{{ $project['detail_url'] }}"
                                       class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0F172A] hover:text-[#2563EB] transition-colors">
                                        <span>Lihat Detail</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>

                                    @if($project['live_url'])
                                        <a href="{{ $project['live_url'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline">
                                            <span>Live Demo</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @elseif($project['figma_url'])
                                        <a href="{{ $project['figma_url'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-fuchsia-700 hover:underline">
                                            <i data-lucide="figma" class="w-3.5 h-3.5"></i>
                                            <span>Prototipe</span>
                                        </a>
                                    @else
                                        <a href="{{ $project['order_url'] }}"
                                           class="inline-flex items-center gap-1 text-xs font-medium text-[#64748B] hover:text-[#0F172A] transition-colors">
                                            <span>Buat Serupa</span>
                                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Empty Search / Filter State -->
                <div x-show="visibleCount === 0"
                     x-cloak
                     class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-10 sm:p-14 text-center max-w-xl mx-auto">
                    <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 flex items-center justify-center mx-auto mb-4 text-[#2563EB]">
                        <i data-lucide="search-x" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-display text-lg font-bold text-[#0F172A] mb-2">Proyek Tidak Ditemukan</h3>
                    <p class="text-sm text-[#64748B] mb-6">
                        Tidak ada proyek yang cocok dengan pencarian <span class="font-semibold text-[#0F172A]" x-text="search ? '&ldquo;' + search + '&rdquo;' : 'kategori ini'"></span>. Coba gunakan kata kunci lain seperti nama proyek atau teknologi (mis. Flutter, Laravel, Figma).
                    </p>
                    <button type="button"
                            @click="resetFilters()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs sm:text-sm font-semibold transition-colors cursor-pointer">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>Reset Filter &amp; Pencarian</span>
                    </button>
                </div>
            @else
                <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-12 text-center max-w-xl mx-auto">
                    <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 flex items-center justify-center mx-auto mb-4 text-[#2563EB]">
                        <i data-lucide="folder-open" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-display text-xl font-bold text-[#0F172A] mb-2">Portofolio Sedang Diperbarui</h3>
                    <p class="text-sm text-[#64748B] mb-6">Karya terbaru sedang disiapkan untuk dipublikasikan. Anda dapat menghubungi kami secara langsung untuk meminta studi kasus yang relevan dengan kebutuhan bisnis Anda.</p>
                    <a href="{{ route('pesan') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    <!-- 5. CLOSING CALL TO ACTION -->
    <section class="py-14 sm:py-20 bg-[#F8FAFC] border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-[#0F172A] text-white p-8 sm:p-12 lg:p-14 border border-slate-800 relative overflow-hidden">
                <div aria-hidden="true" class="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-[#2563EB]/25 blur-3xl pointer-events-none"></div>
                <div aria-hidden="true" class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#22D3EE]/15 blur-3xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                    <div class="max-w-2xl space-y-3">
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#22D3EE]">Kolaborasi Proyek</p>
                        <h2 class="font-display text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight leading-tight">
                            Punya Ide Proyek yang Ingin Diwujudkan?
                        </h2>
                        <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                            Ceritakan kebutuhan digital Anda. Andrew.DevLog Studio siap membantu merancang dan mengembangkan solusi yang sesuai dengan kebutuhan proyek Anda.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3.5 shrink-0">
                        <a href="{{ route('pesan') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-sm shadow-blue-600/25 transition-colors">
                            <span>Mulai Proyek</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog Studio, saya baru melihat halaman portofolio dan ingin berkonsultasi mengenai rencana proyek saya.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-slate-800/90 hover:bg-slate-800 border border-slate-700 text-white text-sm font-semibold transition-colors">
                            <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                            <span>Konsultasi WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
