@extends('layouts.app')

@section('title', 'Domain Checker - Cek Harga dan Ketersediaan Domain | Andrew.DevLog')
@section('meta_description', 'Cek ketersediaan dan harga domain dengan mudah melalui Andrew.DevLog. Temukan domain terbaik dan lanjutkan pembelian melalui Hostinger.')
@section('meta_keywords', 'domain checker, cek domain, harga domain hostinger, cek ketersediaan domain, beli domain murah, domain id, domain com, andrew devlog')

@section('head')
    @php
        $faqEntities = collect($faqs)->map(fn (array $f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $f['a'],
            ],
        ])->values()->all();

        $domainSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Domain Checker', 'item' => route('domain.checker')],
                    ],
                ],
                [
                    '@type' => 'WebApplication',
                    'name' => 'Andrew.DevLog Domain Checker',
                    'url' => route('domain.checker'),
                    'applicationCategory' => 'UtilitiesApplication',
                    'operatingSystem' => 'All',
                    'description' => 'Cek ketersediaan dan harga domain secara real-time melalui API resmi Hostinger.',
                    'provider' => [
                        '@type' => 'Organization',
                        'name' => setting('site_name', 'Andrew.DevLog Studio'),
                        'url' => url('/'),
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($domainSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div x-data="domainCheckerApp({
        checkEndpoint: @js(route('api.domain.check')),
        suggestionsEndpoint: @js(route('api.domain.suggestions')),
        hostingerDomainsUrl: @js($hostingerDomainsUrl),
        extensions: @js($extensions),
        initialQuery: @js($initialQuery),
    })">

    <!-- 1. HERO SECTION & DOMAIN SEARCH BAR -->
    <section id="hero-section" class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-[#F8FAFC] border-b border-slate-200/80">
        <div class="absolute inset-0 bg-architectural-grid opacity-45 pointer-events-none"></div>
        <div aria-hidden="true" class="absolute -top-24 right-0 w-[440px] h-[440px] rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none"></div>
        <div aria-hidden="true" class="absolute bottom-0 left-0 w-[340px] h-[340px] rounded-full bg-[#0EA5E9]/8 blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14 sm:pt-14 sm:pb-16 relative z-10">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="inline-flex items-center gap-2 text-xs font-medium text-[#64748B]">
                    <li><a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a></li>
                    <li aria-hidden="true" class="text-slate-300">/</li>
                    <li class="text-[#0F172A] font-semibold" aria-current="page">Domain Checker</li>
                </ol>
            </nav>

            <!-- Hero Copy -->
            <div class="max-w-3xl mx-auto text-center space-y-4">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                    <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                    <span>Terintegrasi Langsung dengan Hostinger API Resmi</span>
                </div>

                <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-[#0F172A] leading-[1.12]">
                    Cari Domain <span class="text-[#2563EB]">Impianmu</span>
                </h1>

                <p class="text-base sm:text-lg text-[#64748B] leading-relaxed">
                    Temukan nama domain terbaik untuk bisnis, personal branding, maupun website profesional. Cek ketersediaan dan harga domain langsung melalui Hostinger.
                </p>
            </div>

            <!-- Main Search Card -->
            <div class="max-w-4xl mx-auto mt-8 sm:mt-10">
                <form @submit.prevent="searchDomain()" class="rounded-3xl bg-white border border-slate-200/90 shadow-[0_22px_50px_-26px_rgba(15,23,42,0.16)] p-4 sm:p-6 space-y-5">
                    <!-- Search Bar Row -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative flex-1">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <label for="domain-search-input" class="sr-only">Masukkan nama domain yang ingin dicari</label>
                            <input id="domain-search-input"
                                   x-ref="domainInput"
                                   type="text"
                                   x-model="query"
                                   @input="validationError = ''"
                                   autocomplete="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   placeholder="Ketik nama domain, misal: andrewdevlog atau namabisnis.com"
                                   class="w-full h-13 pl-12 pr-24 rounded-2xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/15 text-sm sm:text-base font-medium text-[#0F172A] placeholder:text-slate-400 outline-none transition-all">
                            <button type="button"
                                    x-show="query.length > 0"
                                    x-cloak
                                    @click="clearInput()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-[#0F172A] hover:bg-slate-200/70 absolute right-2.5 top-1/2 -translate-y-1/2 transition-colors cursor-pointer">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                <span>Hapus</span>
                            </button>
                        </div>

                        <button type="submit"
                                :disabled="loading"
                                class="h-13 px-7 rounded-2xl bg-[#2563EB] hover:bg-[#1D4ED8] disabled:opacity-65 text-white text-sm sm:text-base font-semibold shadow-sm shadow-blue-600/25 inline-flex items-center justify-center gap-2.5 transition-all shrink-0 cursor-pointer">
                            <svg x-show="loading" x-cloak class="animate-spin w-4 h-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <i x-show="!loading" data-lucide="search" class="w-4 h-4"></i>
                            <span x-text="loading ? 'Mengecek...' : 'Cari Domain'">Cari Domain</span>
                        </button>
                    </div>

                    <!-- Inline Validation Error -->
                    <div x-show="validationError" x-cloak role="alert" class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-2.5 flex items-center gap-2.5 text-xs sm:text-sm text-rose-700 font-medium">
                        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                        <span x-text="validationError"></span>
                    </div>

                    <!-- Extension Selector -->
                    <div class="pt-1 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#0F172A]">
                                Pilih Ekstensi (<span class="font-mono text-[#2563EB]" x-text="selectedTlds.length"></span> dipilih):
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="applyTldPreset('popular')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#EFF6FF] text-slate-600 hover:text-[#2563EB] font-semibold transition-colors cursor-pointer">Populer</button>
                                <button type="button" @click="applyTldPreset('indonesia')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#EFF6FF] text-slate-600 hover:text-[#2563EB] font-semibold transition-colors cursor-pointer">Indonesia (.id)</button>
                                <button type="button" @click="applyTldPreset('all')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-[#EFF6FF] text-slate-600 hover:text-[#2563EB] font-semibold transition-colors cursor-pointer">Semua ({{ count($extensions) }})</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach($extensions as $ext)
                                <button type="button"
                                        @click="toggleTld(@js($ext['tld']))"
                                        :aria-pressed="selectedTlds.includes(@js($ext['tld']))"
                                        :class="selectedTlds.includes(@js($ext['tld']))
                                            ? 'bg-[#0F172A] text-white border-[#0F172A] shadow-2xs'
                                            : 'bg-[#F8FAFC] text-slate-700 border-slate-200 hover:border-[#2563EB]/40 hover:bg-white'"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    <span class="font-mono">{{ $ext['label'] }}</span>
                                    @if($ext['registration_formatted'])
                                        <span :class="selectedTlds.includes(@js($ext['tld'])) ? 'text-sky-300' : 'text-[#64748B]'"
                                              class="text-[10px] font-medium">
                                            {{ $ext['registration_formatted'] }}
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- LocalStorage Visitor Search History -->
                    <div x-show="history.length > 0" x-cloak class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400 mr-1">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                                <span>Riwayat:</span>
                            </span>
                            <template x-for="item in history" :key="item.query">
                                <div class="inline-flex items-center rounded-lg bg-slate-50 border border-slate-200/90 overflow-hidden">
                                    <button type="button"
                                            @click="searchDomain(item.query)"
                                            class="px-2.5 py-1 text-[11px] font-mono font-medium text-slate-700 hover:text-[#2563EB] hover:bg-[#EFF6FF] transition-colors cursor-pointer"
                                            x-text="item.query"></button>
                                    <button type="button"
                                            @click="copyDomain(item.domain)"
                                            :title="'Salin ' + item.domain"
                                            aria-label="Salin domain dari riwayat"
                                            class="px-1.5 py-1 text-slate-400 hover:text-[#0F172A] border-l border-slate-200/80 cursor-pointer">
                                        <i data-lucide="copy" class="w-3 h-3"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <button type="button"
                                @click="clearHistory()"
                                class="text-[11px] font-semibold text-slate-400 hover:text-rose-600 transition-colors cursor-pointer">
                            Hapus Riwayat
                        </button>
                    </div>
                </form>

                <!-- Trust Micro-strip -->
                <div class="mt-4 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-[#64748B]">
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="shield-check" class="w-4 h-4 text-[#2563EB]"></i>
                        <span>Checkout Resmi Langsung di Hostinger</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i data-lucide="tag" class="w-4 h-4 text-[#0EA5E9]"></i>
                        <span>Harga Registrasi &amp; Renewal Transparan</span>
                    </span>
                    @if($catalog['last_synced_human'])
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="clock" class="w-4 h-4 text-emerald-600"></i>
                            <span>Sinkronisasi Katalog: {{ $catalog['last_synced_human'] }}</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- 2. LIVE SEARCH RESULTS SECTION -->
    <section id="domain-results" x-show="hasSearched" x-cloak class="py-12 sm:py-16 bg-white border-b border-slate-200/80 scroll-mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

            <!-- Loading Skeleton -->
            <div x-show="loading" class="space-y-5">
                <div class="rounded-3xl bg-[#F8FAFC] border border-slate-200 p-6 sm:p-8 animate-pulse space-y-4">
                    <div class="h-5 w-36 bg-slate-200 rounded-lg"></div>
                    <div class="h-9 w-72 max-w-full bg-slate-200 rounded-xl"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <div class="h-16 bg-slate-200/80 rounded-xl"></div>
                        <div class="h-16 bg-slate-200/80 rounded-xl"></div>
                        <div class="h-16 bg-slate-200/80 rounded-xl"></div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <template x-for="n in 6" :key="n">
                        <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-5 animate-pulse space-y-3">
                            <div class="h-5 w-40 bg-slate-200 rounded"></div>
                            <div class="h-4 w-28 bg-slate-200/80 rounded"></div>
                            <div class="h-10 w-full bg-slate-200/70 rounded-xl mt-4"></div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- API Error Notice -->
            <div x-show="!loading && apiError" class="rounded-2xl bg-amber-50 border border-amber-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-bold text-amber-950">Pengecekan Domain Mengalami Gangguan</p>
                        <p class="text-xs sm:text-sm text-amber-900/90" x-text="apiError"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" @click="searchDomain()" class="px-4 py-2.5 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors cursor-pointer">
                        Coba Cek Ulang
                    </button>
                    <a :href="hostingerDomainsUrl" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl bg-white border border-amber-300 text-amber-950 text-xs font-semibold hover:bg-amber-100/50 transition-colors">
                        Buka Hostinger
                    </a>
                </div>
            </div>

            <!-- Primary Spotlight Card -->
            <template x-if="!loading && primaryResult">
                <div class="rounded-3xl border p-6 sm:p-8 transition-all"
                     :class="primaryResult.status === 'AVAILABLE'
                        ? 'bg-gradient-to-br from-emerald-50/70 via-white to-[#EFF6FF]/60 border-emerald-200 shadow-[0_18px_45px_-28px_rgba(16,185,129,0.28)]'
                        : (primaryResult.status === 'TAKEN'
                            ? 'bg-gradient-to-br from-rose-50/60 via-white to-slate-50 border-rose-200'
                            : 'bg-amber-50/50 border-amber-200')">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        <div class="space-y-3 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-bold"
                                      :class="statusBadgeClasses(primaryResult.status)">
                                    <span class="w-2 h-2 rounded-full" :class="statusDotClasses(primaryResult.status)"></span>
                                    <span x-text="primaryResult.status === 'AVAILABLE' ? 'AVAILABLE — Domain Tersedia' : (primaryResult.status === 'TAKEN' ? 'TAKEN — Sudah Terdaftar' : 'ERROR — Gangguan Pengecekan')"></span>
                                </span>
                                <template x-if="primaryResult.is_premium">
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold">
                                        Domain Premium
                                    </span>
                                </template>
                                <template x-if="primaryResult.pricing?.promo_label">
                                    <span class="px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-[11px] font-bold"
                                          x-text="primaryResult.pricing.promo_label"></span>
                                </template>
                            </div>

                            <h2 class="font-display text-2xl sm:text-4xl font-bold text-[#0F172A] tracking-tight break-all"
                                x-text="primaryResult.domain"></h2>

                            <p class="text-sm text-[#475569]"
                               x-text="primaryResult.status === 'AVAILABLE'
                                    ? 'Selamat! Domain ini tersedia untuk didaftarkan melalui Hostinger.'
                                    : (primaryResult.status === 'TAKEN'
                                        ? 'Domain ini sudah terdaftar. Lihat rekomendasi alternatif domain yang tersedia di bawah.'
                                        : 'Pengecekan status domain ini mengalami gangguan sementara.')"></p>

                            <template x-if="primaryResult.restriction_label">
                                <p class="text-xs text-slate-600 inline-flex items-start gap-1.5 bg-white/80 border border-slate-200 rounded-xl px-3 py-2">
                                    <i data-lucide="info" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                                    <span x-text="primaryResult.restriction_label"></span>
                                </p>
                            </template>
                        </div>

                        <!-- Pricing & Primary Actions -->
                        <div class="flex flex-col sm:flex-row lg:flex-col xl:flex-row items-stretch sm:items-center gap-5 shrink-0">
                            <!-- Registration + Renewal Price Breakdown -->
                            <div class="rounded-2xl bg-white border border-slate-200/90 px-5 py-4 min-w-[230px] space-y-2">
                                <template x-if="primaryResult.pricing?.has_price">
                                    <div class="space-y-1.5">
                                        <div>
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Harga Registrasi</p>
                                            <div class="flex items-baseline gap-2">
                                                <span class="font-display text-2xl font-bold text-[#0F172A]"
                                                      x-text="primaryResult.pricing.registration_formatted || 'Harga belum tersedia'"></span>
                                                <span class="text-xs text-[#64748B]" x-text="'/ ' + primaryResult.pricing.period_label"></span>
                                            </div>
                                        </div>
                                        <div class="pt-1.5 border-t border-slate-100 text-xs text-[#64748B] space-y-0.5">
                                            <p>
                                                Perpanjangan (Renewal):
                                                <span class="font-semibold text-[#0F172A]" x-text="primaryResult.pricing.renewal_formatted ? (primaryResult.pricing.renewal_formatted + ' / ' + primaryResult.pricing.period_label) : 'Harga belum tersedia'"></span>
                                            </p>
                                            <template x-if="primaryResult.pricing.transfer_formatted">
                                                <p>
                                                    Transfer Domain:
                                                    <span class="font-semibold text-[#0F172A]" x-text="primaryResult.pricing.transfer_formatted"></span>
                                                </p>
                                            </template>
                                        </div>
                                        <p class="text-[10px] font-medium pt-1"
                                           :class="primaryResult.pricing.is_official_api ? 'text-emerald-700' : 'text-amber-700'"
                                           x-text="primaryResult.pricing.source_label"></p>
                                    </div>
                                </template>
                                <template x-if="!primaryResult.pricing?.has_price">
                                    <div class="space-y-1.5">
                                        <p class="text-sm font-bold text-slate-700">Harga belum tersedia</p>
                                        <a :href="hostingerDomainsUrl" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#2563EB] hover:underline inline-flex items-center gap-1">
                                            <span>Lihat harga resmi di Hostinger</span>
                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                        </a>
                                    </div>
                                </template>
                            </div>

                            <!-- CTA Buttons -->
                            <div class="flex flex-col gap-2.5 min-w-[210px]">
                                <template x-if="primaryResult.status === 'AVAILABLE' && (primaryResult.affiliate_url || primaryResult.purchase_url)">
                                    <a :href="primaryResult.affiliate_url || primaryResult.purchase_url"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-bold shadow-sm shadow-blue-600/25 transition-colors">
                                        <span>BELI DOMAIN DI HOSTINGER</span>
                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                    </a>
                                </template>

                                <template x-if="primaryResult.status === 'TAKEN'">
                                    <div class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-rose-100/80 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wider cursor-not-allowed">
                                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                                        <span>DOMAIN TIDAK TERSEDIA</span>
                                    </div>
                                </template>

                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button"
                                            @click="copyDomain(primaryResult.domain)"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                                        <i :data-lucide="copiedDomain === primaryResult.domain ? 'check' : 'copy'" class="w-3.5 h-3.5"></i>
                                        <span x-text="copiedDomain === primaryResult.domain ? 'Tersalin!' : 'Salin'"></span>
                                    </button>
                                    <button type="button"
                                            @click="recheckSingle(primaryResult.domain)"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        <span>Cek Ulang</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- VERIFIED ALTERNATIVE RECOMMENDATIONS (Shown when primary is TAKEN) -->
            <template x-if="!loading && primaryResult && primaryResult.status === 'TAKEN'">
                <div class="rounded-3xl bg-[#F8FAFC] border border-slate-200/90 p-6 sm:p-8 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Alternatif Terverifikasi API</p>
                            <h2 class="font-display text-xl sm:text-2xl font-bold text-[#0F172A] mt-0.5">
                                Rekomendasi Domain Alternatif yang Tersedia
                            </h2>
                            <p class="text-xs sm:text-sm text-[#64748B] mt-1">
                                Setiap alternatif di bawah telah dicek langsung melalui Hostinger API dan berstatus tersedia saat ini.
                            </p>
                        </div>
                        <button type="button"
                                @click="loadMoreSuggestions()"
                                :disabled="loadingSuggestions"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-[#EFF6FF] border border-slate-200 hover:border-[#2563EB]/40 text-xs font-semibold text-[#0F172A] hover:text-[#2563EB] transition-colors shrink-0 cursor-pointer">
                            <i data-lucide="sparkles" class="w-4 h-4"></i>
                            <span x-text="loadingSuggestions ? 'Mencari alternatif...' : 'Cari Alternatif Lain'"></span>
                        </button>
                    </div>

                    <div x-show="alternatives.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <template x-for="alt in alternatives" :key="alt.domain">
                            <article class="rounded-2xl bg-white border border-emerald-200/80 p-5 flex flex-col justify-between gap-4 shadow-2xs hover:shadow-md transition-all">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            AVAILABLE
                                        </span>
                                        <template x-if="alt.pricing?.promo_label">
                                            <span class="px-2 py-0.5 rounded-md bg-[#EFF6FF] text-[#2563EB] text-[10px] font-bold" x-text="alt.pricing.promo_label"></span>
                                        </template>
                                    </div>
                                    <h3 class="font-display text-lg font-bold text-[#0F172A] break-all" x-text="alt.domain"></h3>
                                    <div class="text-xs text-[#64748B] space-y-0.5">
                                        <template x-if="alt.pricing?.has_price">
                                            <div>
                                                <p>
                                                    Registrasi:
                                                    <span class="font-bold text-[#0F172A] text-sm" x-text="alt.pricing.registration_formatted"></span>
                                                    <span x-text="'/ ' + alt.pricing.period_label"></span>
                                                </p>
                                                <p>
                                                    Renewal:
                                                    <span class="font-semibold text-slate-700" x-text="alt.pricing.renewal_formatted ? (alt.pricing.renewal_formatted + ' / ' + alt.pricing.period_label) : 'Harga belum tersedia'"></span>
                                                </p>
                                            </div>
                                        </template>
                                        <template x-if="!alt.pricing?.has_price">
                                            <p class="font-medium text-slate-500">Harga belum tersedia — cek di Hostinger</p>
                                        </template>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-slate-100 space-y-2">
                                    <a :href="alt.affiliate_url || alt.purchase_url"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-bold transition-colors">
                                        <span>BELI DOMAIN DI HOSTINGER</span>
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="copyDomain(alt.domain)" class="px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 cursor-pointer" x-text="copiedDomain === alt.domain ? 'Tersalin!' : 'Salin Domain'"></button>
                                        <button type="button" @click="recheckSingle(alt.domain)" class="px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-700 cursor-pointer">Cek Ulang</button>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>
            </template>

            <!-- ALL EXTENSION COMPARISON CARDS -->
            <div x-show="!loading && results.length > 0" class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-xl sm:text-2xl font-bold text-[#0F172A]">
                            Perbandingan Ekstensi (<span x-text="summary.total"></span> dicek)
                        </h2>
                        <p class="text-xs text-[#64748B] mt-0.5">
                            <span class="text-emerald-700 font-semibold" x-text="summary.available + ' tersedia'"></span> ·
                            <span class="text-rose-700 font-semibold" x-text="summary.taken + ' sudah terdaftar'"></span>
                            <template x-if="summary.error > 0">
                                <span> · <span class="text-amber-700 font-semibold" x-text="summary.error + ' gangguan'"></span></span>
                            </template>
                            <template x-if="meta.from_cache">
                                <span class="ml-1 font-mono text-[11px] text-slate-400">· cached</span>
                            </template>
                        </p>
                    </div>

                    <div class="inline-flex p-1 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs font-semibold">
                        <button type="button" @click="resultFilter = 'all'" :class="resultFilter === 'all' ? 'bg-white text-[#0F172A] shadow-2xs' : 'text-slate-500'" class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">Semua</button>
                        <button type="button" @click="resultFilter = 'available'" :class="resultFilter === 'available' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-500'" class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">Tersedia</button>
                        <button type="button" @click="resultFilter = 'taken'" :class="resultFilter === 'taken' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-500'" class="px-3 py-1.5 rounded-lg transition-all cursor-pointer">Terdaftar</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <template x-for="item in filteredResults" :key="item.domain">
                        <article class="rounded-2xl bg-white border p-5 flex flex-col justify-between gap-4 transition-all"
                                 :class="item.status === 'AVAILABLE' ? 'border-slate-200 hover:border-emerald-300 hover:shadow-md' : (item.status === 'TAKEN' ? 'border-slate-200/80 bg-slate-50/40' : 'border-amber-200 bg-amber-50/30')">
                            <div class="space-y-3">
                                <!-- Status & Promo Row -->
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-bold"
                                          :class="statusBadgeClasses(item.status)">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(item.status)"></span>
                                        <span x-text="item.status"></span>
                                    </span>
                                    <template x-if="item.pricing?.promo_label">
                                        <span class="px-2 py-0.5 rounded-md bg-[#EFF6FF] text-[#2563EB] text-[10px] font-bold" x-text="item.pricing.promo_label"></span>
                                    </template>
                                </div>

                                <!-- Full Domain Name -->
                                <div>
                                    <h3 class="font-display text-lg font-bold text-[#0F172A] break-all" x-text="item.domain"></h3>
                                    <p class="text-[11px] text-[#64748B] mt-0.5"
                                       x-text="item.status === 'AVAILABLE' ? 'Domain tersedia untuk didaftarkan.' : (item.status === 'TAKEN' ? 'Domain sudah terdaftar atau tidak tersedia.' : 'Pengecekan mengalami gangguan.')"></p>
                                </div>

                                <!-- Pricing Details (Registration / Renewal / Transfer / Period) -->
                                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/80 p-3.5 space-y-1.5 text-xs">
                                    <template x-if="item.pricing?.has_price">
                                        <div class="space-y-1">
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="text-[#64748B]">Registrasi:</span>
                                                <span class="font-display text-base font-bold text-[#0F172A]">
                                                    <span x-text="item.pricing.registration_formatted || 'Belum tersedia'"></span>
                                                    <span class="font-sans text-[11px] font-normal text-[#64748B]" x-text="'/' + item.pricing.period_label"></span>
                                                </span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[#64748B]">Renewal:</span>
                                                <span class="font-semibold text-slate-700"
                                                      x-text="item.pricing.renewal_formatted ? (item.pricing.renewal_formatted + '/' + item.pricing.period_label) : 'Harga belum tersedia'"></span>
                                            </div>
                                            <template x-if="item.pricing.transfer_formatted">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[#64748B]">Transfer:</span>
                                                    <span class="font-medium text-slate-600" x-text="item.pricing.transfer_formatted"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!item.pricing?.has_price">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-slate-500 font-medium">Harga belum tersedia</span>
                                            <a :href="hostingerDomainsUrl" target="_blank" rel="noopener noreferrer" class="text-[#2563EB] font-semibold hover:underline">Cek Hostinger</a>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="item.restriction_label">
                                    <p class="text-[11px] text-slate-500 leading-relaxed" x-text="item.restriction_label"></p>
                                </template>
                            </div>

                            <!-- Card Footer Actions -->
                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                <template x-if="item.status === 'AVAILABLE' && (item.affiliate_url || item.purchase_url)">
                                    <a :href="item.affiliate_url || item.purchase_url"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs font-bold transition-colors">
                                        <span>BELI DOMAIN</span>
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>
                                </template>

                                <template x-if="item.status === 'TAKEN'">
                                    <div class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
                                        <span>DOMAIN TIDAK TERSEDIA</span>
                                    </div>
                                </template>

                                <template x-if="item.status === 'ERROR'">
                                    <button type="button"
                                            @click="recheckSingle(item.domain)"
                                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-bold transition-colors cursor-pointer">
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        <span>CEK ULANG</span>
                                    </button>
                                </template>

                                <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                                    <button type="button" @click="copyDomain(item.domain)" class="inline-flex items-center gap-1 hover:text-[#2563EB] font-medium cursor-pointer">
                                        <i :data-lucide="copiedDomain === item.domain ? 'check' : 'copy'" class="w-3 h-3"></i>
                                        <span x-text="copiedDomain === item.domain ? 'Tersalin' : 'Salin domain'"></span>
                                    </button>
                                    <a :href="hostingerDomainsUrl" target="_blank" rel="noopener noreferrer" class="hover:text-[#2563EB] font-medium">
                                        Hostinger Resmi &rarr;
                                    </a>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. OFFICIAL HOSTINGER DOMAIN PRICING TABLE -->
    <section id="harga-domain" class="py-14 sm:py-20 bg-[#F8FAFC] border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 mb-8">
                <div class="max-w-2xl space-y-2">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Daftar Harga Ekstensi</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                        Perbandingan Harga Domain Resmi Hostinger
                    </h2>
                    <p class="text-sm text-[#64748B]">
                        Harga registrasi tahun pertama, perpanjangan (renewal), dan transfer ditampilkan secara terpisah dan transparan.
                    </p>
                </div>

                <!-- Category Filter -->
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 lg:pb-0">
                    <button type="button"
                            @click="pricingCategory = 'all'"
                            :class="pricingCategory === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#2563EB]/40'"
                            class="shrink-0 px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer">
                        Semua ({{ count($extensions) }})
                    </button>
                    @foreach($categories as $catKey => $catLabel)
                        <button type="button"
                                @click="pricingCategory = @js($catKey)"
                                :class="pricingCategory === @js($catKey) ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#2563EB]/40'"
                                class="shrink-0 px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer">
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Pricing Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                <template x-for="ext in filteredPricingExtensions" :key="ext.tld">
                    <div class="rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB]/40 p-5 flex flex-col justify-between gap-4 shadow-2xs hover:shadow-md transition-all">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-display text-2xl font-bold text-[#0F172A]" x-text="ext.label"></span>
                                <template x-if="ext.promo_label">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold"
                                          x-text="ext.discount_percent ? ('-' + ext.discount_percent + '%') : 'Promo'"></span>
                                </template>
                            </div>

                            <template x-if="ext.has_price">
                                <div class="space-y-2">
                                    <div>
                                        <p class="text-[11px] text-slate-400 font-medium">Registrasi Tahun Pertama</p>
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="font-display text-xl font-bold text-[#2563EB]" x-text="ext.registration_formatted || 'Harga belum tersedia'"></span>
                                            <span class="text-[11px] text-[#64748B]" x-text="'/ ' + ext.period_label"></span>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-t border-slate-100 space-y-1 text-xs text-[#64748B]">
                                        <div class="flex items-center justify-between">
                                            <span>Renewal</span>
                                            <span class="font-semibold text-[#0F172A]" x-text="ext.renewal_formatted ? (ext.renewal_formatted + '/' + ext.period_label) : 'Belum tersedia'"></span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span>Transfer</span>
                                            <span class="font-medium text-slate-700" x-text="ext.transfer_formatted || '—'"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!ext.has_price">
                                <div class="py-3 text-xs text-slate-500">
                                    <p class="font-semibold text-slate-700">Harga belum tersedia</p>
                                    <p class="mt-0.5">Silakan cek harga terbaru langsung di website resmi Hostinger.</p>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <p class="text-[10px] font-medium truncate"
                               :class="ext.is_official_api ? 'text-emerald-700' : (ext.is_manual ? 'text-amber-700' : 'text-slate-400')"
                               x-text="ext.source_label"></p>
                            <button type="button"
                                    @click="quickCheckExtension(ext.tld)"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#F8FAFC] hover:bg-[#0F172A] border border-slate-200 hover:border-[#0F172A] text-xs font-semibold text-[#0F172A] hover:text-white transition-colors cursor-pointer">
                                <span>Cek <span x-text="ext.label"></span></span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Transparency Footer Note -->
            <div class="mt-7 rounded-2xl bg-white border border-slate-200/80 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#64748B]">
                <div class="flex items-start sm:items-center gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5 sm:mt-0"></i>
                    <span>
                        Harga resmi disinkronkan dari Hostinger Catalog API ({{ $catalog['last_synced_human'] ?: 'menunggu sinkronisasi API' }}). Harga akhir &amp; pajak mengikuti halaman checkout resmi Hostinger.
                    </span>
                </div>
                <a href="{{ $hostingerDomainsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-semibold text-[#2563EB] hover:underline shrink-0">
                    <span>Kunjungi Hostinger Domains</span>
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- 4. FAQ SECTION -->
    <section class="py-14 sm:py-20 bg-white border-b border-slate-200/80">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10 space-y-2">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Pertanyaan Umum</p>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                    FAQ Seputar Domain Checker &amp; Harga Hostinger
                </h2>
            </div>

            <div class="space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] overflow-hidden">
                        <button type="button"
                                @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                                :aria-expanded="(openFaq === {{ $idx }}).toString()"
                                class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-4 text-left cursor-pointer hover:bg-slate-100/70 transition-colors">
                            <span class="font-display text-sm sm:text-base font-bold text-[#0F172A]">{{ $faq['q'] }}</span>
                            <i data-lucide="chevron-down"
                               class="w-4 h-4 text-slate-500 shrink-0 transition-transform duration-200"
                               :class="openFaq === {{ $idx }} ? 'rotate-180 text-[#2563EB]' : ''"></i>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-cloak class="px-5 sm:px-6 pb-5 text-sm text-[#475569] leading-relaxed border-t border-slate-200/70 pt-3.5 bg-white">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 5. CLOSING CTA -->
    <section class="py-14 sm:py-18 bg-[#F8FAFC]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @include('component.affiliate-disclosure')
            <div class="rounded-3xl bg-[#0F172A] text-white p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8 border border-slate-800 relative overflow-hidden">
                <div aria-hidden="true" class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[#2563EB]/25 blur-3xl pointer-events-none"></div>
                <div class="max-w-2xl space-y-2.5 relative z-10">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#22D3EE]">Domain + Website Siap Jalan</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">
                        Sudah Menemukan Domain Terbaik? Wujudkan Websitenya Bersama Kami.
                    </h2>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        Beli domain langsung melalui Hostinger, lalu percayakan desain, pengembangan website, dan setup DNS/SSL kepada Andrew.DevLog Studio.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0 relative z-10">
                    <a href="{{ $hostingerDomainsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors">
                        <span>Beli Domain di Hostinger</span>
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('pesan', ['package' => 'Pembuatan Website + Setup Domain']) }}"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-sm font-semibold transition-colors">
                        <span>Konsultasi Website</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
