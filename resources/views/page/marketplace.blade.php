@extends('layouts.app')

@section('title', $seo['meta_title'])
@section('meta_description', $seo['meta_description'])

@section('head')
@php
    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn (array $f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs),
    ];
    $domainQuickTlds = ['com', 'net', 'org', 'id', 'co.id', 'info', 'site', 'online', 'store'];
    $domainCheckerConfig = [
        'checkEndpoint' => route('api.domain.check'),
        'suggestionsEndpoint' => route('api.domain.suggestions'),
        'hostingerDomainsUrl' => route('affiliate.go.product', ['type' => 'domain']),
        'extensions' => array_values(array_filter(
            $domainCatalog['extensions'] ?? [],
            static fn ($e) => in_array($e['tld'], $domainQuickTlds, true)
        )),
        'initialQuery' => request()->query('q', ''),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div class="bg-[#F8FAFC] text-[#111827]">

    {{-- 1. HERO SECTION --}}
    <section id="hero-section" class="relative overflow-hidden bg-[#111827] text-white border-b border-slate-800">
        <div class="pointer-events-none absolute inset-0 opacity-25" style="background-image: radial-gradient(circle at 20% 20%, rgba(255,90,0,0.35), transparent 45%), radial-gradient(circle at 80% 10%, rgba(0,149,252,0.3), transparent 40%);"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-16 sm:pt-20 sm:pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-mono font-semibold text-orange-300">
                        <span class="w-2 h-2 rounded-full bg-[#FF5A00]"></span>
                        <span>Andrew.DevLog — Domain, Hosting &amp; Digital Services</span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.1] text-white">
                        Temukan Domain dan Hosting Terbaik untuk <span class="text-[#FF5A00]">Website Anda.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                        Mulai bangun website profesional dengan pilihan domain dan hosting Hostinger yang sesuai kebutuhan — dilengkapi cek ketersediaan real-time, perbandingan transparan, AI rekomendasi hosting, dan jasa setup resmi dari Andrew.DevLog.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="#cari-domain"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-sm font-bold shadow-lg shadow-[#FF5A00]/25 transition-colors">
                            <i data-lucide="search" class="w-4 h-4"></i>
                            <span>Cari Domain</span>
                        </a>
                        <a href="#paket-hosting"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#0095FC] hover:bg-[#007CD4] text-white text-sm font-bold transition-colors">
                            <i data-lucide="server" class="w-4 h-4"></i>
                            <span>Lihat Paket Hosting</span>
                        </a>
                        <a href="{{ route('jasa.website') }}"
                           class="inline-flex items-center gap-2 px-5 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-white text-sm font-semibold transition-colors">
                            <i data-lucide="wrench" class="w-4 h-4 text-orange-300"></i>
                            <span>Konsultasi Website</span>
                        </a>
                    </div>

                    <!-- Trust Indicators -->
                    <div class="pt-3 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-400">
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-400"></i>
                            <span>Checkout Domain &amp; Hosting Resmi di Hostinger</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="sparkles" class="w-4 h-4 text-[#FF5A00]"></i>
                            <span>AI Advisor Berbasis Katalog Nyata</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <i data-lucide="code-2" class="w-4 h-4 text-[#0095FC]"></i>
                            <span>Tersedia Jasa Setup &amp; Pembuatan Website</span>
                        </span>
                    </div>
                </div>

                <!-- Right Summary Card: 2-Track Transparent Model -->
                <div class="lg:col-span-5">
                    <div class="rounded-3xl bg-white/5 border border-white/12 p-6 sm:p-7 backdrop-blur-sm space-y-5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[11px] uppercase tracking-widest text-slate-400">Model Layanan Transparan</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 text-[11px] font-semibold">2 Jalur Terpisah</span>
                        </div>

                        <div class="space-y-3">
                            <div class="rounded-2xl bg-white/8 border border-white/10 p-4 flex items-start gap-3.5">
                                <span class="w-9 h-9 rounded-xl bg-[#FF5A00]/20 text-[#FF8A4C] flex items-center justify-center shrink-0">
                                    <i data-lucide="globe" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">1. Domain &amp; Hosting via Hostinger Affiliate</p>
                                    <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                        Bandingkan di Andrew.DevLog, lalu checkout &amp; bayar langsung di platform resmi Hostinger dengan garansi &amp; kepemilikan akun penuh milik Anda.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-2xl bg-white/8 border border-white/10 p-4 flex items-start gap-3.5">
                                <span class="w-9 h-9 rounded-xl bg-[#0095FC]/20 text-[#5CC2FF] flex items-center justify-center shrink-0">
                                    <i data-lucide="rocket" class="w-4 h-4"></i>
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-white">2. Jasa Digital &amp; Setup Andrew.DevLog</p>
                                    <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                        Pembuatan website, instalasi WordPress, setting DNS, migrasi &amp; optimasi kecepatan dipesan dan dilacak lewat Client Area Andrew.DevLog.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1 text-xs">
                            <a href="{{ route('client.area') }}" class="text-[#5CC2FF] hover:text-white font-semibold inline-flex items-center gap-1">
                                <span>Buka Client Area</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('domain.checker') }}" class="text-slate-300 hover:text-white font-medium">
                                Domain Checker Lengkap &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. DOMAIN SEARCH ENGINE (Live Hostinger Availability API) --}}
    <section id="cari-domain" x-data="domainCheckerApp(@js($domainCheckerConfig))" class="py-14 sm:py-16 border-b border-slate-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div class="space-y-1.5">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#FF5A00]">Domain Search Engine</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827]">
                        Cek Ketersediaan Nama Domain Secara Real-Time
                    </h2>
                    <p class="text-sm text-slate-600">
                        Ketik nama merek Anda tanpa ekstensi. Ketersediaan dicek langsung ke Hostinger API dan dapat berubah sebelum pendaftaran selesai di Hostinger.
                    </p>
                </div>
                <a href="{{ route('domain.checker') }}" class="text-xs font-bold text-[#0095FC] hover:underline inline-flex items-center gap-1 shrink-0">
                    <span>Lihat Semua 16+ Ekstensi Domain</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <form @submit.prevent="searchDomain()" class="rounded-3xl bg-[#F8FAFC] border border-slate-200 p-4 sm:p-6 space-y-4 shadow-sm">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400">
                            <i data-lucide="globe" class="w-5 h-5"></i>
                        </span>
                        <input x-ref="domainInput"
                               type="text"
                               x-model="query"
                               placeholder="Masukkan nama domain impian Anda, misal: andrewdevlog"
                               autocomplete="off"
                               class="w-full h-13 pl-12 pr-10 rounded-xl bg-white border border-slate-200 focus:border-[#FF5A00] focus:ring-2 focus:ring-[#FF5A00]/20 text-sm sm:text-base font-medium text-[#111827] focus:outline-none">
                        <button x-show="query.length > 0"
                                x-cloak
                                type="button"
                                @click="clearInput()"
                                aria-label="Hapus input"
                                class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <button type="submit"
                            :disabled="loading"
                            class="h-13 px-7 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] disabled:opacity-60 text-white text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors shrink-0 cursor-pointer">
                        <i data-lucide="search" class="w-4 h-4" x-show="!loading"></i>
                        <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                        <span x-text="loading ? 'Mengecek...' : 'Cari Domain'"></span>
                    </button>
                </div>

                <!-- Extension Pills -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500 mr-1">Ekstensi:</span>
                    @foreach($domainCheckerConfig['extensions'] as $ext)
                        <button type="button"
                                @click="toggleTld(@js($ext['tld']))"
                                :class="selectedTlds.includes(@js($ext['tld'])) ? 'bg-[#111827] text-white border-[#111827]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#FF5A00]/50'"
                                class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5">
                            <span class="font-mono">{{ $ext['label'] }}</span>
                            @if($ext['registration_formatted'])
                                <span :class="selectedTlds.includes(@js($ext['tld'])) ? 'text-orange-300' : 'text-slate-500'" class="text-[10px]">
                                    {{ $ext['registration_formatted'] }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <p x-show="validationError || apiError" x-cloak class="text-xs font-semibold text-rose-600 flex items-center gap-1.5">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                    <span x-text="validationError || apiError"></span>
                </p>
            </form>

            <!-- Live Search Results -->
            <div x-show="hasSearched && !loading && results.length > 0" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                    <p>
                        Hasil pengecekan: <strong class="text-emerald-700" x-text="summary.available + ' tersedia'"></strong> ·
                        <strong class="text-rose-700" x-text="summary.taken + ' sudah terdaftar'"></strong>
                    </p>
                    <span class="text-[11px] text-slate-500">Ketersediaan domain dapat berubah sewaktu-waktu sebelum pembayaran di Hostinger.</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="item in results" :key="item.domain">
                        <div class="rounded-2xl border p-4 flex flex-col justify-between gap-3 bg-white"
                             :class="item.status === 'AVAILABLE' ? 'border-emerald-200 shadow-2xs' : 'border-slate-200 bg-slate-50/50'">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                          :class="statusBadgeClasses(item.status)">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClasses(item.status)"></span>
                                        <span x-text="item.status"></span>
                                    </span>
                                    <h3 class="font-display text-lg font-bold text-[#111827] mt-1.5 break-all" x-text="item.domain"></h3>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="font-display text-base font-bold text-[#111827]"
                                       x-text="item.pricing?.registration_formatted || 'Cek Hostinger'"></p>
                                    <p x-show="item.pricing?.renewal_formatted" class="text-[10px] text-slate-500"
                                       x-text="'Renewal ' + item.pricing.renewal_formatted"></p>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
                                <template x-if="item.status === 'AVAILABLE' && (item.affiliate_url || item.purchase_url)">
                                    <a :href="item.affiliate_url || item.purchase_url"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold transition-colors">
                                        <span>Beli di Hostinger</span>
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>
                                </template>
                                <template x-if="item.status !== 'AVAILABLE'">
                                    <span class="flex-1 inline-flex items-center justify-center px-3 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold">
                                        Tidak Tersedia
                                    </span>
                                </template>
                                <button type="button"
                                        @click="copyDomain(item.domain)"
                                        class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                                        x-text="copiedDomain === item.domain ? 'Tersalin' : 'Salin'"></button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Alternatives if primary taken -->
                <template x-if="alternatives.length > 0">
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4 space-y-3">
                        <p class="text-xs font-bold text-[#111827]">Alternatif Tersedia Terverifikasi:</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="alt in alternatives" :key="alt.domain">
                                <a :href="alt.affiliate_url || alt.purchase_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-emerald-200 hover:border-[#FF5A00] text-xs font-semibold text-[#111827] transition-colors">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span x-text="alt.domain"></span>
                                    <span x-show="alt.pricing?.registration_formatted" class="text-slate-500 font-mono" x-text="alt.pricing.registration_formatted"></span>
                                    <i data-lucide="external-link" class="w-3 h-3 text-[#FF5A00]"></i>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- 3. HOSTING PACKAGES SHOWCASE --}}
    <section id="paket-hosting" class="py-16 sm:py-20 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#0095FC]">Rekomendasi Hosting Hostinger</span>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold text-[#111827] tracking-tight">
                        Paket Hosting Unggulan untuk Setiap Skala Website
                    </h2>
                    <p class="text-sm text-slate-600">
                        Data katalog dapat disinkronkan dari Hostinger Billing API atau diperbarui admin sesuai halaman resmi Hostinger. Harga promo &amp; perpanjangan ditampilkan terpisah.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach($hostingCategories as $catKey => $catName)
                        <a href="{{ route('hosting.category', $catKey) }}"
                           class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#0095FC] hover:text-[#0095FC] text-xs font-semibold text-slate-700 transition-colors">
                            {{ $catName }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($featuredPackages as $pkg)
                    <article class="rounded-3xl bg-white border {{ $pkg['is_recommended'] ? 'border-[#FF5A00] ring-2 ring-[#FF5A00]/15' : 'border-slate-200' }} p-6 flex flex-col justify-between gap-5 shadow-sm hover:shadow-lg transition-all">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-mono font-semibold">
                                    {{ $pkg['category_label'] }}
                                </span>
                                @if($pkg['is_recommended'])
                                    <span class="px-2.5 py-1 rounded-full bg-[#FFF3EB] text-[#FF5A00] text-[10px] font-bold uppercase">
                                        Direkomendasikan
                                    </span>
                                @elseif($pkg['discount_percent'])
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                        Hemat {{ $pkg['discount_percent'] }}%
                                    </span>
                                @endif
                            </div>

                            <div>
                                <h3 class="font-display text-xl font-bold text-[#111827]">{{ $pkg['name'] }}</h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $pkg['tagline'] }}</p>
                            </div>

                            <!-- Price Box -->
                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 space-y-1">
                                @if($pkg['monthly_formatted'])
                                    @if($pkg['normal_formatted'])
                                        <p class="text-xs text-slate-400 line-through">{{ $pkg['normal_formatted'] }}/bln</p>
                                    @endif
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-display text-2xl font-extrabold text-[#111827]">{{ $pkg['monthly_formatted'] }}</span>
                                        <span class="text-xs text-slate-500">/bln</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">
                                        Periode {{ $pkg['billing_period_months'] }} bln
                                        @if($pkg['renewal_formatted'])
                                            · Renewal {{ $pkg['renewal_formatted'] }}/bln
                                        @endif
                                    </p>
                                @else
                                    <p class="text-sm font-bold text-slate-700">Harga cek di Hostinger</p>
                                    <p class="text-[11px] text-slate-500">Klik tombol untuk promo resmi terbaru</p>
                                @endif
                                @if($pkg['updated_human'])
                                    <p class="text-[10px] text-slate-400 pt-1 font-mono">Update: {{ $pkg['updated_human'] }}</p>
                                @endif
                            </div>

                            <!-- Key Specs -->
                            <ul class="space-y-2 text-xs text-slate-700">
                                @if($pkg['cpu_info'] || $pkg['ram_info'])
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="cpu" class="w-3.5 h-3.5 text-[#0095FC] shrink-0"></i>
                                        <span>{{ trim(($pkg['cpu_info'] ?? '') . ' · ' . ($pkg['ram_info'] ?? ''), ' ·') }}</span>
                                    </li>
                                @endif
                                @if($pkg['storage'])
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="database" class="w-3.5 h-3.5 text-[#FF5A00] shrink-0"></i>
                                        <span>{{ $pkg['storage'] }}</span>
                                    </li>
                                @endif
                                @if($pkg['websites_limit'])
                                    <li class="flex items-center gap-2">
                                        <i data-lucide="globe" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                                        <span>{{ $pkg['websites_limit'] }}</span>
                                    </li>
                                @endif
                                @foreach(array_slice($pkg['features'] ?? [], 0, 3) as $feat)
                                    <li class="flex items-start gap-2">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5"></i>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="space-y-2 pt-3 border-t border-slate-100">
                            <a href="{{ $pkg['affiliate_url'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl {{ $pkg['is_recommended'] ? 'bg-[#FF5A00] hover:bg-[#E04F00]' : 'bg-[#111827] hover:bg-[#0095FC]' }} text-white text-xs font-bold transition-colors">
                                <span>Pilih Paket di Hostinger</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ $pkg['detail_url'] }}"
                               class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
                                <span>Lihat Detail &amp; Spesifikasi</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="text-center">
                <a href="{{ route('hosting.index') }}"
                   class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-white border border-slate-300 hover:border-[#111827] text-sm font-bold text-[#111827] transition-colors shadow-2xs">
                    <span>Lihat Semua {{ count($hostingPackages) }} Paket &amp; Filter Interaktif</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- 4. AI HOSTING RECOMMENDATION --}}
    <section id="ai-rekomendasi" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('component.ai-hosting-recommender')
        </div>
    </section>

    {{-- 5. DOMAIN PRICING PREVIEW + HOSTING COMPARISON TABLE --}}
    <section id="perbandingan" class="py-16 sm:py-20 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
            <!-- Domain Pricing Cards -->
            <div class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#FF5A00]">Harga Domain</span>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] mt-1">
                            Ekstensi Domain Populer &amp; Resmi
                        </h2>
                        @if(!empty($domainCatalog['last_synced_human']))
                            <p class="text-xs text-slate-500 mt-1">
                                Terakhir diperbarui: {{ $domainCatalog['last_synced_human'] }} · Harga registrasi &amp; renewal ditampilkan terpisah.
                            </p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('domain.extension', 'com') }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold hover:border-[#0095FC]">.com</a>
                        <a href="{{ route('domain.extension', 'id') }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold hover:border-[#0095FC]">.id</a>
                        <a href="{{ route('domain.index') }}" class="px-3.5 py-1.5 rounded-lg bg-[#111827] text-white text-xs font-semibold hover:bg-[#0095FC] transition-colors">Semua Domain &rarr;</a>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach(array_slice($domainCatalog['extensions'] ?? [], 0, 6) as $ext)
                        <a href="{{ route('domain.extension', $ext['tld']) }}"
                           class="rounded-2xl bg-white border border-slate-200 hover:border-[#FF5A00] p-4 flex flex-col justify-between gap-2 transition-all shadow-2xs hover:shadow-md">
                            <span class="font-display text-xl font-extrabold text-[#111827]">{{ $ext['label'] }}</span>
                            <div>
                                <p class="text-sm font-bold text-[#FF5A00]">
                                    {{ $ext['registration_formatted'] ?: 'Cek Hostinger' }}
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Renewal: {{ $ext['renewal_formatted'] ?: 'Cek Hostinger' }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Hosting Comparison Matrix -->
            <div class="space-y-5">
                <div>
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#0095FC]">Perbandingan Paket</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] mt-1">
                        Tabel Perbandingan Hosting Hostinger
                    </h2>
                </div>

                <div class="overflow-x-auto rounded-3xl bg-white border border-slate-200 shadow-sm">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-[#111827] text-white">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Paket Hosting</th>
                                <th class="px-4 py-4 font-semibold">Kategori</th>
                                <th class="px-4 py-4 font-semibold">Harga Promo / bln</th>
                                <th class="px-4 py-4 font-semibold">Renewal / bln</th>
                                <th class="px-4 py-4 font-semibold">Storage / Spec</th>
                                <th class="px-4 py-4 font-semibold">SSL &amp; Backup</th>
                                <th class="px-5 py-4 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($hostingPackages as $pkg)
                                <tr class="hover:bg-[#F8FAFC] transition-colors">
                                    <td class="px-5 py-4">
                                        <a href="{{ $pkg['detail_url'] }}" class="font-bold text-[#111827] hover:text-[#FF5A00]">
                                            {{ $pkg['name'] }}
                                        </a>
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $pkg['use_case_summary'] }}</p>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                            {{ $pkg['category_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap font-bold text-[#111827]">
                                        {{ $pkg['monthly_formatted'] ?: 'Cek di Hostinger' }}
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-slate-600">
                                        {{ $pkg['renewal_formatted'] ?: 'Cek di Hostinger' }}
                                    </td>
                                    <td class="px-4 py-4 text-slate-700">
                                        {{ $pkg['storage'] ?: '-' }}
                                        @if($pkg['ram_info'])
                                            <span class="block text-[11px] text-slate-500">{{ $pkg['cpu_info'] }} · {{ $pkg['ram_info'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-700">
                                        <span>{{ $pkg['ssl_info'] ?: 'SSL Gratis' }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ $pkg['backup_info'] ?: '-' }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <a href="{{ $pkg['affiliate_url'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold transition-colors">
                                            <span>Pilih</span>
                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. JASA DIGITAL ANDREW.DEVLOG (TRACK B - INTERNAL CHECKOUT) --}}
    <section id="jasa-digital" class="py-16 sm:py-20 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="space-y-2 max-w-2xl">
                    <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#0095FC]">Layanan Internal Andrew.DevLog</span>
                    <h2 class="font-display text-2xl sm:text-4xl font-bold text-[#111827] tracking-tight">
                        Butuh Bantuan Setup, Migrasi, atau Pembuatan Website?
                    </h2>
                    <p class="text-sm text-slate-600">
                        Setelah membeli domain/hosting di Hostinger, Anda dapat memesan jasa teknis Andrew.DevLog secara terpisah dengan checkout aman dan pelacakan progres di Client Area.
                    </p>
                </div>
                <a href="{{ route('jasa.website') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#111827] hover:bg-[#0095FC] text-white text-xs font-bold transition-colors shrink-0">
                    <span>Lihat Semua Jasa Digital</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($digitalServices as $srv)
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-5 flex flex-col justify-between gap-4 hover:border-[#0095FC] transition-colors">
                        <div class="space-y-3">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#EFF6FF] text-[#0095FC] text-[11px] font-semibold">
                                {{ $srv->category_label }}
                            </span>
                            <h3 class="font-display text-lg font-bold text-[#111827]">{{ $srv->name }}</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $srv->short_description }}</p>
                            <div>
                                <p class="font-display text-xl font-extrabold text-[#111827]">{{ $srv->formatted_price }}</p>
                                <p class="text-[11px] text-slate-500">Estimasi {{ $srv->estimated_days }}</p>
                            </div>
                        </div>
                        <a href="{{ route('jasa.checkout', $srv->slug) }}"
                           class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#0095FC] hover:bg-[#007CD4] text-white text-xs font-bold transition-colors">
                            <span>Pesan Jasa Ini</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. KEUNGGULAN & CARA PEMBELIAN --}}
    <section class="py-16 sm:py-20 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10">
            <div class="lg:col-span-5 space-y-4">
                <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#FF5A00]">Alur Sederhana</span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827]">
                    Cara Pembelian Domain, Hosting &amp; Jasa Setup
                </h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Kami menjaga transparansi penuh: akun domain dan hosting 100% atas nama email Anda sendiri di Hostinger, sedangkan tim Andrew.DevLog membantu implementasi teknisnya.
                </p>
                <div class="pt-2">
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konsultasi pembelian domain, hosting, dan pembuatan website.') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#111827] hover:bg-[#FF5A00] text-white text-xs font-bold transition-colors">
                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                        <span>Konsultasi Gratis via WhatsApp</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @php
                    $steps = [
                        ['num' => '01', 'title' => 'Cek Domain & Bandingkan Paket', 'desc' => 'Gunakan Domain Search atau AI Hosting Advisor untuk memilih nama domain dan spesifikasi server yang paling cocok.'],
                        ['num' => '02', 'title' => 'Checkout Resmi di Hostinger', 'desc' => 'Klik tombol pilih paket untuk menuju tautan afiliasi resmi Hostinger dan selesaikan pembayaran langsung di Hostinger.'],
                        ['num' => '03', 'title' => 'Opsional: Pesan Jasa Andrew.DevLog', 'desc' => 'Jika butuh instalasi WordPress, setting DNS, migrasi, atau pembuatan website custom, checkout jasa terpisah di Andrew.DevLog.'],
                        ['num' => '04', 'title' => 'Pantau Progres di Client Area', 'desc' => 'Lacak status pengerjaan jasa Anda secara transparan dengan kode pesanan unik di Client Area Andrew.DevLog.'],
                    ];
                @endphp
                @foreach($steps as $s)
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-2">
                        <span class="font-mono text-xs font-extrabold text-[#FF5A00]">STEP {{ $s['num'] }}</span>
                        <h3 class="font-display text-base font-bold text-[#111827]">{{ $s['title'] }}</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $s['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. FAQ & AFFILIATE DISCLOSURE & FINAL CTA --}}
    <section class="py-16 sm:py-20 bg-white">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="text-center space-y-2">
                <span class="font-mono text-xs font-bold uppercase tracking-widest text-[#0095FC]">Pertanyaan Umum</span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827]">FAQ Domain, Hosting &amp; Afiliasi</h2>
            </div>

            <div x-data="{ open: 0 }" class="space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] overflow-hidden">
                        <button type="button"
                                @click="open = open === {{ $idx }} ? -1 : {{ $idx }}"
                                class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 cursor-pointer">
                            <span class="font-semibold text-sm text-[#111827]">{{ $faq['q'] }}</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0 transition-transform" :class="open === {{ $idx }} ? 'rotate-180 text-[#FF5A00]' : ''"></i>
                        </button>
                        <div x-show="open === {{ $idx }}" x-cloak class="px-5 pb-4 text-xs sm:text-sm text-slate-600 leading-relaxed border-t border-slate-200/70 pt-3">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>

            @include('component.affiliate-disclosure', ['disclosure' => $disclosure])
        </div>
    </section>
</div>
@endsection
