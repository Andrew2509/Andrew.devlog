@extends('layouts.app')

@section('title', 'Andrew.DevLog Journal — Ideas, Insights & Digital Stories')
@section('meta_description', 'Publikasi teknologi Andrew.DevLog: artikel mendalam seputar web development, programming, Laravel, Flutter, JavaScript, UI/UX design, SEO, dan inovasi digital.')

@section('head')
@vite(['resources/css/blog.css'])
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Blog",
  "name": "{{ setting('site_name', 'Andrew.DevLog') }} Journal",
  "description": "Artikel teknologi, pemrograman, pengembangan website modern, tutorial, dan inovasi digital dari tim Andrew.DevLog.",
  "url": "{{ route('blog') }}",
  "publisher": {
    "@@type": "Organization",
    "name": "{{ setting('site_name', 'Andrew.DevLog') }}",
    "logo": {
      "@@type": "ImageObject",
      "url": "{{ site_logo_url() }}"
    }
  }
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@@type": "ListItem",
      "position": 1,
      "name": "Beranda",
      "item": "{{ route('home') }}"
    },
    {
      "@@type": "ListItem",
      "position": 2,
      "name": "Blog",
      "item": "{{ route('blog') }}"
    }
  ]
}
</script>
@endsection

@section('content')
@php
    $articlesData = $articles ?? [];
    $categoriesData = $categories ?? [];
    $featuredData = $featuredArticle ?? null;
    $hasError = isset($error);
@endphp

<div x-data="{
        articles: @js($articlesData),
        categories: @js($categoriesData),
        searchQuery: @js($initialQuery ?? ''),
        activeCategory: @js($initialCategory ?? 'all'),
        sortOrder: @js($initialSort ?? 'newest'),
        visibleCount: 11,

        init() {
            window.addEventListener('keydown', (e) => {
                if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
                    e.preventDefault();
                    this.$refs.searchInput?.focus();
                }
            });
        },

        syncUrl() {
            const url = new URL(window.location.href);
            if (this.searchQuery.trim()) url.searchParams.set('q', this.searchQuery.trim());
            else url.searchParams.delete('q');
            if (this.activeCategory !== 'all') url.searchParams.set('category', this.activeCategory);
            else url.searchParams.delete('category');
            if (this.sortOrder !== 'newest') url.searchParams.set('sort', this.sortOrder);
            else url.searchParams.delete('sort');
            window.history.replaceState({}, '', url.toString());
        },

        setCategory(cat) {
            this.activeCategory = cat;
            this.visibleCount = 11;
            this.syncUrl();
            this.$nextTick(() => window.lucide?.createIcons());
        },

        setSort(order) {
            this.sortOrder = order;
            this.syncUrl();
        },

        resetFilters() {
            this.searchQuery = '';
            this.activeCategory = 'all';
            this.sortOrder = 'newest';
            this.visibleCount = 11;
            this.syncUrl();
            this.$nextTick(() => window.lucide?.createIcons());
        },

        loadMore() {
            this.visibleCount += 9;
            this.$nextTick(() => window.lucide?.createIcons());
        },

        get isFiltered() {
            return this.searchQuery.trim().length > 0 || this.activeCategory !== 'all' || this.sortOrder !== 'newest';
        },

        get filteredArticles() {
            const q = this.searchQuery.trim().toLowerCase();
            let list = this.articles.filter((item) => {
                const catMatch = this.activeCategory === 'all'
                    || (item.labels || []).some((l) => l.toLowerCase() === this.activeCategory.toLowerCase());
                if (!catMatch) return false;
                if (!q) return true;
                return (item.search_blob || '').includes(q);
            });

            list = [...list].sort((a, b) => {
                return this.sortOrder === 'oldest'
                    ? (a.timestamp - b.timestamp)
                    : (b.timestamp - a.timestamp);
            });

            return list;
        },

        get featuredStory() {
            if (this.isFiltered || this.filteredArticles.length === 0) return null;
            return this.filteredArticles[0];
        },

        get remainingArticles() {
            if (this.featuredStory) {
                return this.filteredArticles.slice(1);
            }
            return this.filteredArticles;
        },

        get visibleRemaining() {
            return this.remainingArticles.slice(0, this.visibleCount);
        },

        get leadPair() {
            if (this.isFiltered || this.visibleRemaining.length < 3) return [];
            return this.visibleRemaining.slice(0, 2);
        },

        get standardGrid() {
            const offset = this.leadPair.length;
            return this.visibleRemaining.slice(offset, offset + 6);
        },

        get compactDigest() {
            const offset = this.leadPair.length + 6;
            return this.visibleRemaining.slice(offset);
        },

        get hasMore() {
            return this.remainingArticles.length > this.visibleCount;
        }
     }"
     class="bg-white text-[#111827]">

    {{-- =====================================================
         1. BLOG EDITORIAL HERO SECTION
         ===================================================== --}}
    <section class="relative overflow-hidden border-b border-[#E2E8F0] blog-editorial-hero">
        {{-- Lightweight Abstract Technology Editorial Graphics --}}
        <svg aria-hidden="true"
             class="absolute inset-0 w-full h-full pointer-events-none select-none opacity-80"
             viewBox="0 0 1440 460"
             fill="none"
             preserveAspectRatio="xMidYMid slice">
            <defs>
                <pattern id="blogHeroGrid" width="44" height="44" patternUnits="userSpaceOnUse">
                    <path d="M 44 0 L 0 0 0 44" stroke="#CBD5E1" stroke-width="0.65" stroke-opacity="0.38" />
                </pattern>
                <radialGradient id="blogHeroBlueGlow" cx="78%" cy="18%" r="48%">
                    <stop offset="0%" stop-color="#2563EB" stop-opacity="0.14" />
                    <stop offset="52%" stop-color="#0EA5E9" stop-opacity="0.06" />
                    <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                </radialGradient>
                <radialGradient id="blogHeroCyanGlow" cx="14%" cy="84%" r="36%">
                    <stop offset="0%" stop-color="#0EA5E9" stop-opacity="0.08" />
                    <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0" />
                </radialGradient>
            </defs>
            <rect width="1440" height="460" fill="url(#blogHeroGrid)" />
            <rect width="1440" height="460" fill="url(#blogHeroBlueGlow)" />
            <rect width="1440" height="460" fill="url(#blogHeroCyanGlow)" />
            {{-- Minimalist Connected Technology Arcs on Right --}}
            <g stroke="#2563EB" stroke-opacity="0.14" stroke-width="1.2">
                <circle cx="1190" cy="140" r="148" stroke-dasharray="4 6" />
                <circle cx="1190" cy="140" r="96" />
                <path d="M 960 220 Q 1120 120 1350 175" stroke="#0EA5E9" stroke-opacity="0.22" />
            </g>
            <g fill="#2563EB" fill-opacity="0.35">
                <circle cx="1094" cy="140" r="3.5" />
                <circle cx="1286" cy="140" r="3.5" />
                <circle cx="1190" cy="44" r="3.5" />
                <circle cx="1256" cy="212" r="4" fill="#0EA5E9" fill-opacity="0.45" />
            </g>
        </svg>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16 lg:pt-20 pb-12 sm:pb-16 relative z-10">
            <div class="max-w-3xl">
                {{-- Journal Identity Badge --}}
                <div data-hero-badge class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/85 backdrop-blur-md border border-[#E2E8F0] shadow-[0_2px_12px_rgba(15,23,42,0.04)] mb-6">
                    <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                    <span class="text-xs font-semibold tracking-tight text-[#111827]">Andrew.DevLog Journal</span>
                    @if(count($articlesData) > 0)
                        <span class="text-[11px] font-mono text-[#64748B] pl-1.5 border-l border-[#E2E8F0]">{{ count($articlesData) }} Artikel</span>
                    @endif
                </div>

                {{-- Editorial Display Headline --}}
                <h1 data-hero-line class="font-display text-4xl sm:text-5xl lg:text-[3.5rem] font-bold tracking-[-0.03em] text-[#111827] leading-[1.08] mb-5">
                    Ideas, Insights &amp; <span class="text-[#2563EB]">Digital Stories.</span>
                </h1>

                {{-- Description --}}
                <p data-hero-enter class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-2xl mb-8">
                    Eksplorasi mendalam seputar teknologi, rekayasa perangkat lunak, web development, tutorial praktis, dan inovasi digital langsung dari tim engineering Andrew.DevLog.
                </p>

                {{-- Glass Editorial Search Bar --}}
                <div data-hero-enter class="max-w-2xl">
                    <form @submit.prevent="syncUrl()" role="search" aria-label="Cari artikel blog" class="relative group">
                        <div class="relative flex items-center rounded-2xl bg-white/90 backdrop-blur-md border border-[#E2E8F0] focus-within:border-[#2563EB] focus-within:ring-4 focus-within:ring-[#2563EB]/10 shadow-[0_10px_30px_-16px_rgba(15,23,42,0.12)] transition-all">
                            <span class="pl-4 sm:pl-5 text-[#64748B] pointer-events-none flex items-center">
                                <i data-lucide="search" class="w-4.5 h-4.5"></i>
                            </span>
                            <input x-ref="searchInput"
                                   id="blog-search-input"
                                   type="search"
                                   name="q"
                                   x-model.debounce.180ms="searchQuery"
                                   @input="visibleCount = 11; syncUrl()"
                                   placeholder="Cari artikel berdasarkan judul atau kata kunci..."
                                   autocomplete="off"
                                   class="w-full bg-transparent border-0 px-3.5 py-3.5 sm:py-4 text-sm sm:text-[15px] text-[#111827] placeholder:text-[#94A3B8] focus:outline-none focus:ring-0">
                            <div class="pr-3 sm:pr-4 flex items-center gap-2 shrink-0">
                                <button type="button"
                                        x-show="searchQuery.length > 0"
                                        x-cloak
                                        @click="searchQuery = ''; syncUrl(); $refs.searchInput.focus()"
                                        aria-label="Hapus pencarian"
                                        class="w-7 h-7 rounded-lg bg-[#F8FAFC] hover:bg-[#E2E8F0]/70 text-[#64748B] hover:text-[#111827] flex items-center justify-center transition-colors cursor-pointer">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                                <kbd class="hidden sm:inline-flex items-center px-2 py-1 rounded-md bg-[#F8FAFC] border border-[#E2E8F0] font-mono text-[11px] font-medium text-[#64748B]">/</kbd>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Featured Category Quick Navigation (Real categories only) --}}
                @if(count($categoriesData) > 0)
                    <div data-hero-enter class="mt-6 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-[#64748B] mr-1">Topik Populer:</span>
                        <button type="button"
                                @click="setCategory('all')"
                                :class="activeCategory === 'all' ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-sm' : 'bg-white/85 text-[#475569] border-[#E2E8F0] hover:border-[#2563EB]/40 hover:text-[#2563EB]'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-semibold transition-all cursor-pointer">
                            <span>All Articles</span>
                        </button>
                        @foreach(array_slice($categoriesData, 0, 7) as $cat)
                            <button type="button"
                                    @click="setCategory(@js($cat['name']))"
                                    :class="activeCategory === @js($cat['name']) ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-sm' : 'bg-white/85 text-[#475569] border-[#E2E8F0] hover:border-[#2563EB]/40 hover:text-[#2563EB]'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-semibold transition-all cursor-pointer">
                                <span>{{ $cat['name'] }}</span>
                                <span :class="activeCategory === @js($cat['name']) ? 'text-blue-100' : 'text-[#94A3B8]'" class="font-mono text-[10px]">{{ $cat['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- =====================================================
         2. MAIN EDITORIAL CONTENT AREA
         ===================================================== --}}
    <section class="py-12 sm:py-16 lg:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            @if($hasError)
                {{-- Calm Editorial Status Card when Blogger API is unconfigured or unavailable --}}
                <div class="max-w-2xl mx-auto rounded-3xl bg-[#F8FAFC] border border-[#E2E8F0] p-10 sm:p-14 text-center space-y-6">
                    <div class="w-14 h-14 rounded-2xl bg-white border border-[#E2E8F0] text-[#2563EB] shadow-xs flex items-center justify-center mx-auto">
                        <i data-lucide="book-open" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-2.5">
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Andrew.DevLog Journal</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Publikasi Artikel Sedang Disinkronkan</h2>
                        <p class="text-sm sm:text-base text-[#64748B] leading-relaxed max-w-lg mx-auto">{{ $error }}</p>
                    </div>
                    <div class="flex flex-col sm:flex-row justify-center gap-3 pt-2">
                        <a href="{{ route('portfolio') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-colors">
                            <span>Jelajahi Portofolio</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ route('pesan') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#111827] text-sm font-semibold transition-colors">
                            <span>Konsultasi Proyek</span>
                        </a>
                    </div>
                </div>
            @elseif(count($articlesData) === 0)
                <div class="max-w-xl mx-auto rounded-3xl bg-[#F8FAFC] border border-[#E2E8F0] p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-xl bg-white border border-[#E2E8F0] text-[#64748B] flex items-center justify-center mx-auto">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                    </div>
                    <h2 class="font-display text-xl font-bold text-[#111827]">Belum Ada Artikel yang Dipublikasikan</h2>
                    <p class="text-sm text-[#64748B]">Tulisan terbaru dari tim engineering Andrew.DevLog akan segera hadir di sini.</p>
                </div>
            @else
                {{-- ---------------------------------------------------
                     2A. FEATURED ARTICLE (Editorial Lead Story — Unfiltered default)
                     --------------------------------------------------- --}}
                @if($featuredData)
                    <div x-show="!isFiltered && featuredStory" x-transition.opacity.duration.250ms class="mb-14 sm:mb-16">
                        <div class="flex items-center justify-between gap-4 mb-5">
                            <div class="inline-flex items-center gap-2.5">
                                <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                                <span class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Featured Article</span>
                            </div>
                            <span class="font-mono text-xs text-[#64748B]">Pilihan Editor</span>
                        </div>

                        <article class="group relative rounded-3xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/35 shadow-[0_20px_50px_-30px_rgba(15,23,42,0.14)] hover:shadow-[0_26px_60px_-28px_rgba(37,99,235,0.18)] transition-all duration-300 overflow-hidden">
                            <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                                {{-- Large Featured Thumbnail --}}
                                <a href="{{ $featuredData['url'] }}" class="lg:col-span-7 relative block aspect-[16/10] lg:aspect-auto lg:min-h-[380px] bg-[#F8FAFC] overflow-hidden border-b lg:border-b-0 lg:border-r border-[#E2E8F0]">
                                    @if($featuredData['image'])
                                        <img src="{{ $featuredData['image'] }}"
                                             alt="{{ $featuredData['title'] }}"
                                             fetchpriority="high"
                                             decoding="async"
                                             class="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.035]">
                                    @else
                                        @include('component.blog-cover-fallback', [
                                            'title' => $featuredData['title'],
                                            'category' => $featuredData['category'],
                                        ])
                                    @endif

                                    <div class="absolute top-4 left-4 flex flex-wrap gap-2">
                                        <span class="px-3 py-1 rounded-full bg-white/92 backdrop-blur-md border border-white/60 text-[#2563EB] font-mono text-[11px] font-semibold uppercase tracking-wider shadow-xs">
                                            {{ $featuredData['category'] }}
                                        </span>
                                    </div>
                                </a>

                                {{-- Editorial Metadata & Summary --}}
                                <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between gap-6">
                                    <div class="space-y-4">
                                        <div class="flex flex-wrap items-center gap-3 text-xs font-mono text-[#64748B]">
                                            <span class="inline-flex items-center gap-1.5">
                                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                                                {{ $featuredData['published_formatted'] }}
                                            </span>
                                            <span class="text-[#CBD5E1]">•</span>
                                            <span class="inline-flex items-center gap-1.5">
                                                <i data-lucide="clock" class="w-3.5 h-3.5 text-[#0EA5E9]"></i>
                                                {{ $featuredData['reading_time'] }} menit baca
                                            </span>
                                        </div>

                                        <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#111827] leading-[1.2] group-hover:text-[#2563EB] transition-colors">
                                            <a href="{{ $featuredData['url'] }}">
                                                {{ $featuredData['title'] }}
                                            </a>
                                        </h2>

                                        <p class="text-sm sm:text-[15px] text-[#64748B] leading-relaxed line-clamp-4">
                                            {{ $featuredData['excerpt'] }}
                                        </p>
                                    </div>

                                    <div class="pt-5 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-4">
                                        <div class="flex items-center gap-3 min-w-0">
                                            @if($featuredData['author_avatar'])
                                                <img src="{{ $featuredData['author_avatar'] }}" alt="{{ $featuredData['author_name'] }}" class="w-9 h-9 rounded-full object-cover border border-[#E2E8F0] shrink-0" loading="lazy">
                                            @else
                                                <div class="w-9 h-9 rounded-full bg-[#111827] text-white flex items-center justify-center font-display font-bold text-xs shrink-0">
                                                    {{ $featuredData['author_initial'] }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-[#111827] truncate">{{ $featuredData['author_name'] }}</p>
                                                <p class="text-[11px] text-[#64748B]">Andrew.DevLog Editorial</p>
                                            </div>
                                        </div>

                                        <a href="{{ $featuredData['url'] }}"
                                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-xs font-semibold transition-all shadow-xs shrink-0">
                                            <span>Read Article</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                @endif

                {{-- ---------------------------------------------------
                     2B. CATEGORY TABS (WITH ANIMATED UNDERLINE) & SORTING BAR
                     --------------------------------------------------- --}}
                <div class="mb-10 border-b border-[#E2E8F0] pb-1">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        {{-- Category Tabs Rail --}}
                        <nav aria-label="Filter kategori artikel" class="flex items-center gap-1 overflow-x-auto no-scrollbar -mb-px pb-1 lg:pb-0">
                            <button type="button"
                                    @click="setCategory('all')"
                                    :class="activeCategory === 'all' ? 'blog-cat-tab is-active text-[#2563EB]' : 'blog-cat-tab text-[#64748B] hover:text-[#111827]'"
                                    class="relative px-3.5 py-3 text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer shrink-0 inline-flex items-center gap-2">
                                <span>All Articles</span>
                                <span :class="activeCategory === 'all' ? 'bg-[#EFF6FF] text-[#2563EB]' : 'bg-[#F8FAFC] text-[#64748B]'"
                                      class="px-2 py-0.5 rounded-full font-mono text-[11px]"
                                      x-text="articles.length"></span>
                            </button>

                            <template x-for="cat in categories" :key="cat.name">
                                <button type="button"
                                        @click="setCategory(cat.name)"
                                        :class="activeCategory === cat.name ? 'blog-cat-tab is-active text-[#2563EB]' : 'blog-cat-tab text-[#64748B] hover:text-[#111827]'"
                                        class="relative px-3.5 py-3 text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer shrink-0 inline-flex items-center gap-2">
                                    <span x-text="cat.name"></span>
                                    <span :class="activeCategory === cat.name ? 'bg-[#EFF6FF] text-[#2563EB]' : 'bg-[#F8FAFC] text-[#64748B]'"
                                          class="px-2 py-0.5 rounded-full font-mono text-[11px]"
                                          x-text="cat.count"></span>
                                </button>
                            </template>
                        </nav>

                        {{-- Right Controls: Count + Sort + Reset --}}
                        <div class="flex flex-wrap items-center justify-between lg:justify-end gap-3 pb-3 lg:pb-2 shrink-0">
                            <p class="text-xs font-mono text-[#64748B]">
                                <span class="font-semibold text-[#111827]" x-text="filteredArticles.length"></span>
                                artikel ditemukan
                            </p>

                            <div class="inline-flex items-center gap-2">
                                <label for="blog-sort-select" class="sr-only">Urutkan artikel</label>
                                <select id="blog-sort-select"
                                        x-model="sortOrder"
                                        @change="setSort($event.target.value)"
                                        class="rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] hover:border-[#CBD5E1] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 px-3 py-2 text-xs font-semibold text-[#111827] cursor-pointer outline-none transition-colors">
                                    <option value="newest">Terbaru</option>
                                    <option value="oldest">Terlama</option>
                                </select>

                                <button type="button"
                                        x-show="isFiltered"
                                        x-cloak
                                        @click="resetFilters()"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#EFF6FF] hover:bg-[#DBEAFE] text-[#2563EB] text-xs font-semibold transition-colors cursor-pointer">
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                    <span>Reset</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ---------------------------------------------------
                     2C. EMPTY SEARCH / FILTER STATE
                     --------------------------------------------------- --}}
                <div x-show="filteredArticles.length === 0"
                     x-cloak
                     class="rounded-3xl bg-[#F8FAFC] border border-[#E2E8F0] p-12 sm:p-16 text-center max-w-2xl mx-auto my-6 space-y-5">
                    <div class="w-13 h-13 rounded-2xl bg-white border border-[#E2E8F0] text-[#2563EB] flex items-center justify-center mx-auto shadow-2xs">
                        <i data-lucide="search" class="w-5 h-5"></i>
                    </div>
                    <div class="space-y-2">
                        <h3 class="font-display text-xl sm:text-2xl font-bold text-[#111827]">Artikel Tidak Ditemukan</h3>
                        <p class="text-sm text-[#64748B] leading-relaxed max-w-md mx-auto">
                            Tidak ada artikel yang cocok dengan
                            <template x-if="searchQuery.trim().length > 0">
                                <span>kata kunci <strong class="text-[#111827]" x-text="'&ldquo;' + searchQuery.trim() + '&rdquo;'"></strong></span>
                            </template>
                            <template x-if="activeCategory !== 'all'">
                                <span>pada kategori <strong class="text-[#2563EB]" x-text="activeCategory"></strong></span>
                            </template>.
                            Coba kata kunci yang lebih umum atau lihat semua artikel.
                        </p>
                    </div>
                    <button type="button"
                            @click="resetFilters()"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors cursor-pointer">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset Pencarian &amp; Filter</span>
                    </button>
                </div>

                {{-- ---------------------------------------------------
                     2D. VARIED EDITORIAL ARTICLE LAYOUTS
                         1) Large Editorial Pair (2-col)
                         2) Standard Editorial Grid (3-col)
                         3) Compact Digest List (horizontal rows)
                     --------------------------------------------------- --}}
                <div x-show="remainingArticles.length > 0" class="space-y-12">

                    {{-- (1) LARGE EDITORIAL FEATURED PAIR (2-column magazine rhythm) --}}
                    <div x-show="leadPair.length > 0" class="grid grid-cols-1 lg:grid-cols-2 gap-7">
                        <template x-for="item in leadPair" :key="'lead-' + item.id">
                            <article class="group rounded-2xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/35 hover:shadow-[0_20px_44px_-24px_rgba(37,99,235,0.18)] transition-all duration-300 overflow-hidden flex flex-col">
                                <a :href="item.url" class="relative block aspect-[16/9] bg-[#F8FAFC] border-b border-[#E2E8F0] overflow-hidden">
                                    <template x-if="item.image">
                                        <img :src="item.image" :alt="item.title" loading="lazy" decoding="async" class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]">
                                    </template>
                                    <template x-if="!item.image">
                                        <div class="w-full h-full bg-gradient-to-br from-[#F8FAFC] via-[#EFF6FF] to-[#E0F2FE] p-6 flex flex-col justify-between">
                                            <span class="self-end font-mono text-[10px] font-medium uppercase tracking-wider text-[#64748B]">Journal</span>
                                            <p class="font-display text-lg font-bold text-[#111827] line-clamp-2" x-text="item.title"></p>
                                        </div>
                                    </template>
                                    <span class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-full bg-white/92 backdrop-blur-md border border-white/60 text-[#2563EB] font-mono text-[10px] font-semibold uppercase tracking-wider shadow-2xs" x-text="item.category"></span>
                                </a>

                                <div class="p-6 sm:p-7 flex-1 flex flex-col justify-between gap-5">
                                    <div class="space-y-3">
                                        <div class="flex flex-wrap items-center gap-2.5 font-mono text-[11px] text-[#64748B]">
                                            <span x-text="item.published_formatted"></span>
                                            <span class="text-[#CBD5E1]">•</span>
                                            <span x-text="item.reading_time + ' menit baca'"></span>
                                        </div>
                                        <h3 class="font-display text-xl sm:text-2xl font-bold text-[#111827] tracking-tight leading-snug group-hover:text-[#2563EB] transition-colors line-clamp-2">
                                            <a :href="item.url" x-text="item.title"></a>
                                        </h3>
                                        <p class="text-sm text-[#64748B] leading-relaxed line-clamp-3" x-text="item.excerpt"></p>
                                    </div>

                                    <div class="pt-4 border-t border-[#F1F5F9] flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <template x-if="item.author_avatar">
                                                <img :src="item.author_avatar" :alt="item.author_name" loading="lazy" class="w-7 h-7 rounded-full object-cover border border-[#E2E8F0] shrink-0">
                                            </template>
                                            <template x-if="!item.author_avatar">
                                                <span class="w-7 h-7 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-[#111827] font-display text-[11px] font-bold flex items-center justify-center shrink-0" x-text="item.author_initial"></span>
                                            </template>
                                            <span class="text-xs font-semibold text-[#334155] truncate" x-text="item.author_name"></span>
                                        </div>

                                        <a :href="item.url" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:text-[#1D4ED8] transition-colors shrink-0">
                                            <span>Read Article</span>
                                            <span aria-hidden="true" class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- (2) STANDARD 3-COLUMN EDITORIAL CARDS --}}
                    <div x-show="standardGrid.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                        <template x-for="item in standardGrid" :key="'std-' + item.id">
                            <article class="group rounded-2xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/35 hover:-translate-y-0.5 hover:shadow-[0_18px_38px_-22px_rgba(37,99,235,0.18)] transition-all duration-300 overflow-hidden flex flex-col">
                                <a :href="item.url" class="relative block aspect-[16/10] bg-[#F8FAFC] border-b border-[#E2E8F0] overflow-hidden">
                                    <template x-if="item.image">
                                        <img :src="item.image" :alt="item.title" loading="lazy" decoding="async" class="w-full h-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.04]">
                                    </template>
                                    <template x-if="!item.image">
                                        <div class="w-full h-full bg-gradient-to-br from-[#F8FAFC] via-[#EFF6FF] to-[#E0F2FE] p-5 flex flex-col justify-between">
                                            <span class="self-end font-mono text-[10px] font-medium uppercase tracking-wider text-[#64748B]">Journal</span>
                                            <p class="font-display text-sm font-bold text-[#111827] line-clamp-2" x-text="item.title"></p>
                                        </div>
                                    </template>
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/92 backdrop-blur-md border border-white/60 text-[#2563EB] font-mono text-[10px] font-semibold uppercase tracking-wider shadow-2xs" x-text="item.category"></span>
                                </a>

                                <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-4">
                                    <div class="space-y-2.5">
                                        <div class="flex flex-wrap items-center gap-2 font-mono text-[11px] text-[#64748B]">
                                            <span x-text="item.published_formatted"></span>
                                            <span class="text-[#CBD5E1]">•</span>
                                            <span x-text="item.reading_time + ' menit baca'"></span>
                                        </div>

                                        <h3 class="font-display text-lg font-bold text-[#111827] tracking-tight leading-snug group-hover:text-[#2563EB] transition-colors line-clamp-2">
                                            <a :href="item.url" x-text="item.title"></a>
                                        </h3>

                                        <p class="text-sm text-[#64748B] leading-relaxed line-clamp-3" x-text="item.excerpt"></p>
                                    </div>

                                    <div class="pt-4 border-t border-[#F1F5F9] flex items-center justify-between gap-2">
                                        <span class="text-xs font-medium text-[#64748B] truncate" x-text="item.author_name"></span>
                                        <a :href="item.url" class="inline-flex items-center gap-1 text-xs font-semibold text-[#111827] group-hover:text-[#2563EB] transition-colors shrink-0">
                                            <span>Baca</span>
                                            <span aria-hidden="true" class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- (3) COMPACT EDITORIAL LIST (Archive / More Stories) --}}
                    <div x-show="compactDigest.length > 0" class="pt-4">
                        <div class="flex items-center gap-2.5 mb-5">
                            <span class="w-5 h-0.5 rounded-full bg-[#0EA5E9]"></span>
                            <h2 class="font-mono text-xs font-semibold uppercase tracking-widest text-[#64748B]">More Stories &amp; Technical Notes</h2>
                        </div>

                        <div class="divide-y divide-[#E2E8F0] rounded-2xl border border-[#E2E8F0] bg-[#F8FAFC]/50 overflow-hidden">
                            <template x-for="item in compactDigest" :key="'compact-' + item.id">
                                <article class="group p-4 sm:p-5 bg-white hover:bg-[#F8FAFC] transition-colors flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6">
                                    <a :href="item.url" class="w-full sm:w-40 aspect-[16/10] rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] overflow-hidden shrink-0 block">
                                        <template x-if="item.image">
                                            <img :src="item.image" :alt="item.title" loading="lazy" decoding="async" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                        </template>
                                        <template x-if="!item.image">
                                            <div class="w-full h-full bg-gradient-to-br from-[#EFF6FF] to-[#E0F2FE] flex items-center justify-center p-2">
                                                <span class="font-mono text-[10px] font-semibold uppercase text-[#2563EB] text-center" x-text="item.category"></span>
                                            </div>
                                        </template>
                                    </a>

                                    <div class="flex-1 min-w-0 space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-mono text-[#64748B]">
                                            <span class="px-2 py-0.5 rounded-md bg-[#EFF6FF] text-[#2563EB] font-semibold uppercase" x-text="item.category"></span>
                                            <span x-text="item.published_formatted"></span>
                                            <span class="text-[#CBD5E1]">•</span>
                                            <span x-text="item.reading_time + ' menit baca'"></span>
                                        </div>
                                        <h3 class="font-display text-base sm:text-lg font-bold text-[#111827] group-hover:text-[#2563EB] transition-colors line-clamp-1">
                                            <a :href="item.url" x-text="item.title"></a>
                                        </h3>
                                        <p class="text-xs sm:text-sm text-[#64748B] line-clamp-1" x-text="item.excerpt"></p>
                                    </div>

                                    <a :href="item.url" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#111827] group-hover:text-[#2563EB] transition-colors shrink-0 sm:pl-2">
                                        <span>Read</span>
                                        <span aria-hidden="true" class="transition-transform group-hover:translate-x-0.5">&rarr;</span>
                                    </a>
                                </article>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Load More (Client-side batching) + Blogger Server Page Tokens --}}
                <div class="mt-14 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <button type="button"
                            x-show="hasMore"
                            x-cloak
                            @click="loadMore()"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-colors shadow-xs cursor-pointer">
                        <span>Muat Lebih Banyak Artikel</span>
                        <span class="px-2 py-0.5 rounded-full bg-white/15 font-mono text-[11px]" x-text="'+' + Math.min(9, remainingArticles.length - visibleCount)"></span>
                    </button>

                    @if($prevPageToken || $nextPageToken)
                        <div class="flex items-center gap-3">
                            @if($prevPageToken)
                                <a href="{{ route('blog', ['page' => $prevPageToken]) }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#CBD5E1] hover:bg-[#F8FAFC] text-sm font-semibold text-[#111827] transition-colors">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                    <span>Halaman Sebelumnya</span>
                                </a>
                            @endif
                            @if($nextPageToken)
                                <a href="{{ route('blog', ['page' => $nextPageToken]) }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#2563EB] hover:text-[#2563EB] text-sm font-semibold text-[#111827] transition-colors">
                                    <span>Halaman Berikutnya</span>
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- SEO-Friendly Noscript Crawl Fallback --}}
                <noscript>
                    <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach($articlesData as $seoItem)
                            <article class="rounded-2xl border border-[#E2E8F0] p-5">
                                <h3 class="font-display font-bold text-[#111827] mb-2">
                                    <a href="{{ $seoItem['url'] }}">{{ $seoItem['title'] }}</a>
                                </h3>
                                <p class="text-sm text-[#64748B]">{{ $seoItem['excerpt'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </noscript>
            @endif
        </div>
    </section>

    {{-- =====================================================
         3. EDITORIAL STUDIO CTA BAND
         ===================================================== --}}
    <section class="py-14 sm:py-16 bg-[#F8FAFC] border-t border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white border border-[#E2E8F0] p-8 sm:p-10 lg:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-[0_14px_40px_-24px_rgba(15,23,42,0.08)]">
                <div class="max-w-2xl space-y-2.5">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Butuh Implementasi Nyata?</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">
                        Wujudkan website, aplikasi, atau sistem digital bisnis Anda bersama tim kami.
                    </h2>
                    <p class="text-sm sm:text-base text-[#64748B]">
                        Diskusikan kebutuhan teknis, arsitektur, maupun estimasi proyek secara transparan tanpa komitmen awal.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                    <a href="{{ route('pesan') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-colors">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('portfolio') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-[#F8FAFC] border border-[#E2E8F0] text-[#111827] text-sm font-semibold transition-colors">
                        <span>Lihat Portofolio</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
