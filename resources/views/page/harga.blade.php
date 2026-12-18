@extends('layouts.app')

@section('title', 'Daftar Harga & Layanan Digital — ' . setting('site_name', 'Andrew.DevLog Studio'))
@section('meta_description', 'Informasi harga dan paket layanan pembuatan website, redesign website, perbaikan error, maintenance berkala, dan pendampingan proyek teknis secara transparan di Andrew.DevLog Studio.')

@section('head')
@php
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Daftar Harga', 'item' => route('harga')],
        ],
    ];
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($mainFaqs)->map(fn ($faq) => [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['a'],
            ],
        ])->values()->all(),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
@php
    $brandLogoWebp = asset('assets/image/optimized/logo-studio-288.webp');
    $brandLogoFallback = asset('assets/image/optimized/logo-studio-576.png');
    $bannerWebp640 = asset('assets/image/optimized/pricing-banner-640.webp');
    $bannerWebp1120 = asset('assets/image/optimized/pricing-banner-1120.webp');
    $bannerWebp1600 = asset('assets/image/optimized/pricing-banner-1600.webp');
    $bannerFallback = asset('assets/image/' . rawurlencode('Banner Teknologi Biru dengan Pria Bersuit.png'));
    $whatsappConsultUrl = whatsapp_url('Halo Andrew.DevLog Studio, saya ingin konsultasi gratis mengenai layanan dan estimasi harga proyek saya.');
    $orderingSteps = [
        [
            'num' => '01',
            'title' => 'Konsultasi kebutuhan',
            'desc' => 'Ceritakan tujuan proyek, target pengguna, serta referensi tampilan atau kendala teknis yang ingin diselesaikan.',
            'icon' => 'message-square',
        ],
        [
            'num' => '02',
            'title' => 'Analisis dan penawaran',
            'desc' => 'Kami memetakan ruang lingkup fitur, teknologi yang tepat, estimasi waktu pengerjaan, dan rincian biaya secara transparan.',
            'icon' => 'file-spreadsheet',
        ],
        [
            'num' => '03',
            'title' => 'Pengembangan dan review',
            'desc' => 'Tim mengerjakan proyek secara terstruktur dengan pembaruan progres berkala serta tahap review dan revisi sesuai kesepakatan.',
            'icon' => 'code-2',
        ],
        [
            'num' => '04',
            'title' => 'Serah terima proyek',
            'desc' => 'Pengujian menyeluruh, deployment sesuai paket, serah terima akses/dokumentasi, serta masa garansi teknis pasca-rilis.',
            'icon' => 'check-circle-2',
        ],
    ];
@endphp

<div
    x-data="{
        search: '',
        openFaq: 0,
        categoriesMeta: @js($categoriesWithStats->map(fn ($item) => [
            'id' => $item['category']->id,
            'haystack' => $item['search_haystack'],
        ])->values()),
        matchesCategory(haystack) {
            const q = this.search.toLowerCase().trim();
            return q === '' || haystack.includes(q);
        },
        get visibleCategoryCount() {
            const q = this.search.toLowerCase().trim();
            if (q === '') return this.categoriesMeta.length;
            return this.categoriesMeta.filter((c) => c.haystack.includes(q)).length;
        }
    }"
>
    <!-- SECTION 1: HERO -->
    <section class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-white border-b border-slate-200/80">
        <div class="absolute inset-0 bg-architectural-grid opacity-55 pointer-events-none" aria-hidden="true"></div>
        <div class="absolute -top-28 right-0 w-[460px] h-[460px] rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none" aria-hidden="true"></div>
        <div class="absolute bottom-0 -left-24 w-[320px] h-[320px] rounded-full bg-[#0EA5E9]/8 blur-3xl pointer-events-none" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24 relative z-10">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-[#64748B] mb-7">
                <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
                <span class="text-[#0F172A] font-semibold">Daftar Harga</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left Copy -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-100 text-[#2563EB] text-xs font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        <span>Katalog Harga &amp; Layanan · Andrew.DevLog Studio</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-[#0F172A] leading-[1.12]">
                        Investasi Digital yang Tepat untuk <span class="text-[#2563EB]">Kebutuhan Anda.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-2xl">
                        Temukan layanan dan paket pengembangan digital yang sesuai dengan kebutuhan bisnis, personal, maupun proyek Anda. Informasi harga dan fitur disajikan secara transparan agar Anda dapat menentukan pilihan dengan lebih mudah.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="#kategori-layanan"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-[0_12px_28px_-10px_rgba(37,99,235,0.55)] transition-all">
                            <span>Lihat Paket Harga</span>
                            <i data-lucide="arrow-down" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ route('pesan') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-[#F8FAFC] text-[#0F172A] border border-slate-200 hover:border-slate-300 text-sm font-semibold transition-all">
                            <i data-lucide="message-circle" class="w-4 h-4 text-[#2563EB]"></i>
                            <span>Konsultasi Gratis</span>
                        </a>
                    </div>

                    <!-- Trust Micro-Points (Factual, non-exaggerated) -->
                    <div class="pt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-[#64748B]">
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB]"></i>
                            <span>Rincian fitur &amp; batasan jelas</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB]"></i>
                            <span>Penawaran kustom fleksibel</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB]"></i>
                            <span>Konsultasi sebelum pengerjaan</span>
                        </span>
                    </div>
                </div>

                <!-- Right Subtle Tech Visual: Studio Pricing Overview Card -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-[0_24px_60px_-24px_rgba(15,23,42,0.14)] overflow-hidden">
                        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="px-2 py-1 rounded-lg bg-white/95 inline-flex items-center shrink-0">
                                    <picture>
                                        <source type="image/webp" srcset="{{ $brandLogoWebp }}">
                                        <img src="{{ $brandLogoFallback }}" alt="Andrew.DevLog Studio" width="60" height="20" decoding="async" class="h-5 w-auto object-contain">
                                    </picture>
                                </span>
                                <span class="font-mono text-[11px] text-slate-300 truncate">pricing.catalog</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#22D3EE]/15 text-[#22D3EE] font-mono text-[10px] font-semibold shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#22D3EE]"></span>
                                Transparan
                            </span>
                        </div>

                        <div class="p-6 space-y-5 bg-gradient-to-br from-white via-white to-[#F8FAFC]">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/80 p-3.5">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Kategori Layanan</p>
                                    <p class="font-display text-2xl font-bold text-[#0F172A] mt-1 tabular-nums">{{ $totalCategories }}</p>
                                    <p class="text-[11px] text-[#64748B] mt-0.5">Bidang utama</p>
                                </div>
                                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/80 p-3.5">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Paket Aktif</p>
                                    <p class="font-display text-2xl font-bold text-[#2563EB] mt-1 tabular-nums">{{ $totalPackages > 0 ? $totalPackages : 'Kustom' }}</p>
                                    <p class="text-[11px] text-[#64748B] mt-0.5">Tersedia di katalog</p>
                                </div>
                            </div>

                            <div class="space-y-2.5">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B]">Cakupan Layanan Studio</p>
                                @foreach($categoriesWithStats->take(5) as $preview)
                                    <a href="{{ $preview['url'] }}"
                                       class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-white hover:bg-blue-50/70 border border-slate-200/80 hover:border-blue-200 transition-colors group">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <i data-lucide="{{ $preview['icon'] }}" class="w-4 h-4 text-[#2563EB] shrink-0"></i>
                                            <span class="text-xs font-semibold text-[#0F172A] group-hover:text-[#2563EB] truncate">{{ $preview['display_name'] }}</span>
                                        </span>
                                        <span class="font-mono text-[11px] font-semibold text-[#64748B] shrink-0">
                                            @if($preview['min_price'] !== null)
                                                Rp {{ number_format($preview['min_price'], 0, ',', '.') }}
                                            @else
                                                Konsultasi
                                            @endif
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: SERVICE CATEGORY GRID -->
    <section id="kategori-layanan" class="py-16 sm:py-20 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-10">
                <div class="max-w-2xl space-y-2">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Kategori Layanan</p>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#0F172A]">
                        Pilih layanan sesuai tujuan proyek Anda
                    </h2>
                    <p class="text-sm sm:text-base text-[#64748B]">
                        Klik salah satu kategori untuk melihat daftar paket, perbandingan fitur, layanan tambahan, serta ketentuan masing-masing layanan.
                    </p>
                </div>

                <!-- Search Categories & Services -->
                <div class="relative w-full md:w-80 shrink-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <label for="category-search" class="sr-only">Cari kategori atau layanan</label>
                    <input
                        id="category-search"
                        type="search"
                        x-model="search"
                        placeholder="Cari kategori (Website, Redesign, Maintenance...)"
                        class="w-full pl-10 pr-9 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 text-sm text-[#0F172A] placeholder:text-slate-400 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none transition-all"
                    >
                    <button
                        type="button"
                        x-show="search.trim() !== ''"
                        x-cloak
                        @click="search = ''"
                        aria-label="Hapus pencarian"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($categoriesWithStats as $item)
                    @php
                        $category = $item['category'];
                    @endphp
                    <article
                        x-show="matchesCategory(@js($item['search_haystack']))"
                        x-transition
                        class="group rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB]/50 shadow-[0_2px_10px_-4px_rgba(15,23,42,0.06)] hover:shadow-[0_20px_44px_-22px_rgba(37,99,235,0.28)] transition-all duration-200 flex flex-col overflow-hidden"
                    >
                        <div class="p-6 sm:p-7 flex-1 flex flex-col">
                            <!-- Icon + Package Count Badge -->
                            <div class="flex items-start justify-between gap-3 mb-5">
                                <div class="w-12 h-12 rounded-xl bg-blue-50 border border-blue-100 text-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if($item['package_count'] > 0)
                                        <span class="px-2.5 py-1 rounded-full bg-[#F8FAFC] border border-slate-200 font-mono text-[11px] font-semibold text-[#0F172A]">
                                            {{ $item['package_count'] }} Paket
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 font-mono text-[11px] font-semibold text-sky-700">
                                            Konsultasi
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Title & Summary -->
                            <h3 class="font-display text-xl font-bold text-[#0F172A] tracking-tight group-hover:text-[#2563EB] transition-colors">
                                {{ $item['display_name'] }}
                            </h3>
                            <p class="mt-2.5 text-sm text-[#64748B] leading-relaxed flex-1">
                                {{ $item['summary'] }}
                            </p>

                            <!-- Subcategories preview chips -->
                            @if($item['children']->isNotEmpty())
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach($item['children']->take(4) as $child)
                                        <a href="{{ route('harga.layanan', $child->slug) }}"
                                           class="px-2.5 py-1 rounded-lg bg-[#F8FAFC] hover:bg-blue-50 border border-slate-200/80 hover:border-blue-200 text-[11px] font-medium text-[#64748B] hover:text-[#2563EB] transition-colors">
                                            {{ $child->display_name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <!-- Verified Starting Price + CTA -->
                            <div class="mt-6 pt-5 border-t border-slate-100 flex items-end justify-between gap-4">
                                <div>
                                    @if($item['min_price'] !== null)
                                        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B]">Mulai dari</p>
                                        <p class="font-display text-lg font-bold text-[#0F172A] tabular-nums mt-0.5">
                                            Rp {{ number_format($item['min_price'], 0, ',', '.') }}
                                        </p>
                                    @else
                                        <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B]">Estimasi Biaya</p>
                                        <p class="text-sm font-semibold text-[#0F172A] mt-0.5">Sesuai Konsultasi</p>
                                    @endif
                                </div>

                                <a href="{{ $item['url'] }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors shrink-0">
                                    <span>Lihat Paket</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl bg-[#F8FAFC] border border-slate-200 p-10 text-center space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center mx-auto">
                            <i data-lucide="layers" class="w-5 h-5"></i>
                        </div>
                        <h3 class="font-display text-lg font-bold text-[#0F172A]">Katalog Kategori Sedang Diperbarui</h3>
                        <p class="text-sm text-[#64748B] max-w-md mx-auto">
                            Anda tetap dapat menghubungi kami secara langsung untuk konsultasi kebutuhan proyek dan mendapatkan estimasi biaya yang transparan.
                        </p>
                        <div class="pt-2">
                            <a href="{{ route('pesan') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors">
                                <span>Minta Penawaran</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Empty Search Result State -->
            <div x-show="search.trim() !== '' && visibleCategoryCount === 0" x-cloak class="mt-6 rounded-2xl bg-[#F8FAFC] border border-slate-200 p-10 text-center space-y-3">
                <p class="font-display text-base font-bold text-[#0F172A]">
                    Kategori "<span x-text="search"></span>" tidak ditemukan
                </p>
                <p class="text-sm text-[#64748B]">
                    Coba kata kunci lain atau ajukan kebutuhan spesifik Anda melalui penawaran kustom.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <button type="button" @click="search = ''" class="px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-[#0F172A] cursor-pointer">
                        Reset Pencarian
                    </button>
                    <a href="{{ route('pesan') }}" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-xs font-semibold text-white">
                        Minta Penawaran Kustom
                    </a>
                </div>
            </div>

            <!-- Compact Joki Cross-Link Banner -->
            <div class="mt-10 rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-start gap-4 max-w-2xl">
                    <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 text-[#2563EB] flex items-center justify-center shrink-0">
                        <i data-lucide="terminal" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]">Joki &amp; Bantuan Teknis</p>
                        <h3 class="font-display text-lg font-bold text-[#0F172A] mt-0.5">Butuh bantuan tugas coding, API, aplikasi mobile, atau UI/UX?</h3>
                        <p class="text-sm text-[#64748B] mt-1">Jelajahi halaman Joki Development untuk melihat layanan teknis satuan dan formulir brief terstruktur.</p>
                    </div>
                </div>
                <a href="{{ route('joki') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-[#0F172A] text-[#0F172A] hover:text-white border border-slate-200 hover:border-[#0F172A] text-xs font-semibold transition-colors shrink-0">
                    <span>Lihat Layanan Joki</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- SECTION 3: CUSTOM SOLUTION -->
    <section class="py-16 sm:py-20 bg-[#F8FAFC] border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-gradient-to-br from-[#F8FBFF] via-white to-[#EFF6FF] border border-blue-200/80 shadow-[0_24px_60px_-24px_rgba(37,99,235,0.22)] relative overflow-hidden lg:min-h-[410px] flex flex-col lg:flex-row lg:items-center">
                <!-- Desktop Full-Bleed Banner Background (Subject clearly framed on right) -->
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
                <!-- Soft Left Readability Wash (Leaves right character & 3D UI crisp and unobstructed) -->
                <div
                    class="hidden lg:block absolute inset-0 bg-gradient-to-r from-white/92 via-white/55 via-[38%] to-transparent to-[60%] pointer-events-none"
                    aria-hidden="true"
                ></div>

                <!-- Left Content Area -->
                <div class="relative z-10 w-full lg:w-[58%] xl:w-[55%] p-7 sm:p-10 lg:p-12 xl:p-14 space-y-5">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50/95 border border-blue-200/90 font-mono text-[11px] font-semibold text-[#2563EB] shadow-2xs">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span>Solusi Kustom &amp; Enterprise</span>
                    </span>

                    <h2 class="font-display text-2xl sm:text-4xl font-bold tracking-tight leading-[1.15] text-[#0F172A]">
                        Butuh Solusi yang <span class="text-[#2563EB]">Lebih Spesifik?</span>
                    </h2>

                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed max-w-xl">
                        Setiap proyek memiliki kebutuhan yang berbeda. Jika kebutuhan Anda belum tercantum dalam daftar paket, kami dapat membantu menyusun penawaran berdasarkan fitur, teknologi, dan ruang lingkup proyek.
                    </p>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                        <a href="{{ route('pesan') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-[0_12px_28px_-10px_rgba(37,99,235,0.55)] transition-all">
                            <span>Minta Penawaran</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ $whatsappConsultUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white/95 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 text-[#0F172A] hover:text-emerald-800 text-sm font-semibold shadow-2xs transition-all">
                            <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-600" />
                            <span>Konsultasi WhatsApp</span>
                        </a>
                    </div>
                </div>

                <!-- Mobile / Tablet Unobstructed Banner Preview -->
                <div class="lg:hidden relative w-full border-t border-blue-100/80 overflow-hidden">
                    <picture>
                        <source type="image/webp" srcset="{{ $bannerWebp640 }} 640w, {{ $bannerWebp1120 }} 1120w" sizes="(max-width: 639px) 100vw, 768px">
                        <img
                            src="{{ $bannerFallback }}"
                            alt="Konsultasi Solusi Digital Kustom Andrew.DevLog Studio"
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

    <!-- SECTION 4: HOW IT WORKS (4-STEP PROCESS) -->
    <section id="cara-pemesanan" class="py-16 sm:py-20 bg-white border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl space-y-2 mb-12">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Alur Pemesanan</p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#0F172A]">
                    Empat langkah sederhana memulai proyek Anda
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Proses kerja yang rapi dan komunikatif sejak diskusi awal hingga serah terima proyek.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($orderingSteps as $step)
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-6 flex flex-col justify-between hover:border-blue-200 hover:bg-white hover:shadow-sm transition-all">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-5">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-100 text-[#2563EB] flex items-center justify-center">
                                    <i data-lucide="{{ $step['icon'] }}" class="w-5 h-5"></i>
                                </div>
                                <span class="font-mono text-xs font-bold text-[#2563EB] bg-white border border-slate-200 px-2.5 py-1 rounded-lg">
                                    {{ $step['num'] }}
                                </span>
                            </div>
                            <h3 class="font-display text-base font-bold text-[#0F172A] mb-2">
                                {{ $step['title'] }}
                            </h3>
                            <p class="text-sm text-[#64748B] leading-relaxed">
                                {{ $step['desc'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 5: FAQ -->
    <section id="faq-harga" class="py-16 sm:py-20 bg-[#F8FAFC] border-b border-slate-200/80">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-12">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Pertanyaan Umum</p>
                <h2 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#0F172A]">
                    Informasi Penting Sebelum Memesan
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Jawaban jujur dan transparan seputar harga, domain &amp; hosting, revisi, hingga garansi pengerjaan.
                </p>
            </div>

            <div class="space-y-3">
                @foreach($mainFaqs as $index => $faq)
                    <div class="rounded-2xl bg-white border border-slate-200/90 overflow-hidden transition-colors" :class="openFaq === {{ $index }} ? 'border-blue-300 shadow-xs' : ''">
                        <button
                            type="button"
                            @click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                            :aria-expanded="(openFaq === {{ $index }}).toString()"
                            class="w-full px-6 py-4.5 text-left flex items-center justify-between gap-4 cursor-pointer"
                        >
                            <span class="font-display text-sm sm:text-base font-bold text-[#0F172A]">{{ $faq['q'] }}</span>
                            <span class="w-7 h-7 rounded-lg bg-[#F8FAFC] border border-slate-200 flex items-center justify-center text-[#64748B] shrink-0 transition-transform duration-200" :class="openFaq === {{ $index }} ? 'rotate-180 bg-blue-50 border-blue-200 text-[#2563EB]' : ''">
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </span>
                        </button>
                        <div x-show="openFaq === {{ $index }}" x-cloak class="px-6 pb-5 pt-0 text-sm text-[#64748B] leading-relaxed border-t border-slate-100">
                            <p class="pt-3.5">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 6: FINAL CTA -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-gradient-to-br from-blue-50 via-[#F8FAFC] to-sky-50 border border-blue-100 p-8 sm:p-12 text-center space-y-5">
                <h2 class="font-display text-2xl sm:text-4xl font-bold tracking-tight text-[#0F172A]">
                    Sudah Menemukan Layanan yang Anda Butuhkan?
                </h2>
                <p class="text-sm sm:text-base text-[#64748B] max-w-2xl mx-auto leading-relaxed">
                    Diskusikan kebutuhan proyek Anda bersama Andrew.DevLog Studio dan dapatkan rekomendasi solusi yang sesuai.
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    <a href="{{ route('pesan') }}"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-[0_12px_28px_-10px_rgba(37,99,235,0.5)] transition-colors">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog Studio, saya ingin mendiskusikan kebutuhan proyek saya.') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-emerald-50 text-[#0F172A] hover:text-emerald-800 border border-slate-200 hover:border-emerald-200 text-sm font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-600" />
                        <span>Chat WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
