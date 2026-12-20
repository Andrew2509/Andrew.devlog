@extends('layouts.app')

@section('title', $seo['meta_title'])
@section('meta_description', $seo['meta_description'])

@section('content')
@php
    $hostingAlpineConfig = [
        'packages' => $allPackages,
        'initialCategory' => $activeCategory ?: 'all',
    ];
@endphp

<div class="bg-[#F8FAFC] text-[#111827]"
     x-data="{
        allPackages: @js($allPackages),
        category: @js($activeCategory ?: 'all'),
        useCase: 'all',
        maxPrice: 'all',
        duration: 48,
        featureFilter: 'all',
        compareSlugs: [],

        toggleCompare(slug) {
            const idx = this.compareSlugs.indexOf(slug);
            if (idx >= 0) {
                this.compareSlugs.splice(idx, 1);
            } else if (this.compareSlugs.length < 3) {
                this.compareSlugs.push(slug);
            }
        },

        tierFor(pkg) {
            const tiers = Array.isArray(pkg.pricing_tiers) ? pkg.pricing_tiers : [];
            const exact = tiers.find(t => Number(t.period) === Number(this.duration));
            if (exact) return exact;
            return tiers[tiers.length - 1] || null;
        },

        displayPrice(pkg) {
            const t = this.tierFor(pkg);
            if (t && t.monthly_price) {
                return 'Rp' + Number(t.monthly_price).toLocaleString('id-ID');
            }
            return pkg.monthly_formatted || 'Cek di Hostinger';
        },

        displayRenewal(pkg) {
            const t = this.tierFor(pkg);
            if (t && t.renewal_monthly) {
                return 'Rp' + Number(t.renewal_monthly).toLocaleString('id-ID');
            }
            return pkg.renewal_formatted || null;
        },

        get filtered() {
            return this.allPackages.filter(pkg => {
                if (this.category !== 'all' && pkg.category !== this.category) return false;
                if (this.useCase !== 'all' && !(pkg.recommended_for || []).includes(this.useCase)) return false;
                if (this.maxPrice !== 'all') {
                    const price = pkg.monthly_price || 999999999;
                    if (price > Number(this.maxPrice)) return false;
                }
                if (this.featureFilter === 'daily_backup') {
                    const b = String(pkg.backup_info || '').toLowerCase();
                    if (!b.includes('harian') && !b.includes('daily')) return false;
                } else if (this.featureFilter === 'nvme') {
                    const s = String(pkg.storage || '').toLowerCase();
                    if (!s.includes('nvme')) return false;
                } else if (this.featureFilter === 'dedicated') {
                    if (pkg.category !== 'cloud' && pkg.category !== 'vps') return false;
                }
                return true;
            });
        },

        get comparedPackages() {
            return this.allPackages.filter(p => this.compareSlugs.includes(p.slug));
        }
     }">

    {{-- HERO --}}
    <section id="hero-section" class="bg-[#111827] text-white py-14 sm:py-18 border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('marketplace.index') }}" class="hover:text-white">Domain &amp; Hosting</a>
                <span>/</span>
                <span class="text-white font-semibold">{{ $categoryLabel }}</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-orange-300 text-xs font-mono font-semibold">
                        <i data-lucide="server" class="w-3.5 h-3.5"></i>
                        <span>HOSTING MARKETPLACE — HOSTINGER AFFILIATE</span>
                    </span>
                    <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight">
                        {{ $categoryLabel }}
                    </h1>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        Bandingkan paket Shared Hosting, Cloud Hosting, VPS KVM, WordPress Hosting, dan Business Hosting dari Hostinger. Gunakan filter kebutuhan atau pilih hingga 3 paket untuk dibandingkan berdampingan.
                    </p>
                </div>

                <!-- SEO Category Links -->
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('hosting.index') }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors {{ !$activeCategory ? 'bg-[#FF5A00] border-[#FF5A00] text-white' : 'bg-white/10 border-white/15 text-slate-200 hover:bg-white/15' }}">
                        Semua
                    </a>
                    @foreach($categories as $key => $label)
                        <a href="{{ route('hosting.category', $key) }}"
                           class="px-3.5 py-2 rounded-xl text-xs font-bold border transition-colors {{ $activeCategory === $key ? 'bg-[#FF5A00] border-[#FF5A00] text-white' : 'bg-white/10 border-white/15 text-slate-200 hover:bg-white/15' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- INTERACTIVE FILTER BAR --}}
    <section class="py-6 bg-white border-b border-slate-200 sticky top-[72px] z-20 shadow-2xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-[10px] font-mono uppercase font-semibold text-slate-500 mb-1">Kategori</label>
                <select x-model="category" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-[#111827]">
                    <option value="all">Semua Kategori</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono uppercase font-semibold text-slate-500 mb-1">Kebutuhan Website</label>
                <select x-model="useCase" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-[#111827]">
                    <option value="all">Semua Kebutuhan</option>
                    @foreach($useCases as $uKey => $uLabel)
                        <option value="{{ $uKey }}">{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono uppercase font-semibold text-slate-500 mb-1">Batas Harga / Bln</label>
                <select x-model="maxPrice" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-[#111827]">
                    <option value="all">Semua Harga</option>
                    <option value="50000">&le; Rp50.000 / bln</option>
                    <option value="100000">&le; Rp100.000 / bln</option>
                    <option value="200000">&le; Rp200.000 / bln</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono uppercase font-semibold text-slate-500 mb-1">Durasi Tagihan</label>
                <select x-model.number="duration" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-[#111827]">
                    <option value="48">48 Bulan (Paling Hemat)</option>
                    <option value="24">24 Bulan</option>
                    <option value="12">12 Bulan</option>
                    <option value="1">1 Bulan</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono uppercase font-semibold text-slate-500 mb-1">Fitur Utama</label>
                <select x-model="featureFilter" class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-[#111827]">
                    <option value="all">Semua Fitur</option>
                    <option value="nvme">Penyimpanan NVMe</option>
                    <option value="daily_backup">Backup Harian</option>
                    <option value="dedicated">Resource Dedicated (Cloud/VPS)</option>
                </select>
            </div>
        </div>
    </section>

    {{-- PACKAGES GRID --}}
    <section class="py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">
                    Menampilkan <strong class="text-[#111827]" x-text="filtered.length"></strong> paket hosting
                </p>
                <button type="button"
                        x-show="category !== 'all' || useCase !== 'all' || maxPrice !== 'all' || featureFilter !== 'all'"
                        x-cloak
                        @click="category = 'all'; useCase = 'all'; maxPrice = 'all'; featureFilter = 'all'"
                        class="text-xs font-bold text-[#FF5A00] hover:underline cursor-pointer">
                    Reset Semua Filter
                </button>
            </div>

            <!-- Empty state -->
            <div x-show="filtered.length === 0" x-cloak class="rounded-3xl bg-white border border-slate-200 p-12 text-center space-y-3">
                <i data-lucide="search-x" class="w-10 h-10 text-slate-400 mx-auto"></i>
                <h3 class="font-display text-lg font-bold text-[#111827]">Tidak ada paket yang cocok dengan filter ini</h3>
                <p class="text-xs text-slate-500">Coba longgarkan filter harga/fitur atau gunakan AI Hosting Advisor di bawah.</p>
                <button type="button"
                        @click="category = 'all'; useCase = 'all'; maxPrice = 'all'; featureFilter = 'all'"
                        class="px-4 py-2 rounded-xl bg-[#111827] text-white text-xs font-bold cursor-pointer">
                    Tampilkan Semua Paket
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <template x-for="pkg in filtered" :key="pkg.slug">
                    <article class="rounded-3xl bg-white border p-6 flex flex-col justify-between gap-5 shadow-2xs hover:shadow-lg transition-all"
                             :class="pkg.is_recommended ? 'border-[#FF5A00] ring-2 ring-[#FF5A00]/15' : 'border-slate-200'">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-mono font-semibold" x-text="pkg.category_label"></span>
                                <span x-show="pkg.is_recommended" class="px-2.5 py-1 rounded-full bg-[#FFF3EB] text-[#FF5A00] text-[10px] font-bold uppercase">Rekomendasi</span>
                            </div>

                            <div>
                                <h2 class="font-display text-xl font-bold text-[#111827]" x-text="pkg.name"></h2>
                                <p class="text-xs text-slate-500 mt-1" x-text="pkg.tagline"></p>
                            </div>

                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 space-y-1">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="font-display text-2xl font-extrabold text-[#111827]" x-text="displayPrice(pkg)"></span>
                                    <span x-show="pkg.monthly_formatted" class="text-xs text-slate-500">/bln</span>
                                </div>
                                <p x-show="displayRenewal(pkg)" class="text-[11px] text-slate-500" x-text="'Renewal: ' + displayRenewal(pkg) + '/bln'"></p>
                                <p class="text-[10px] text-slate-400 font-mono" x-text="pkg.pricing_source_label"></p>
                            </div>

                            <dl class="grid grid-cols-2 gap-2 text-xs">
                                <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100">
                                    <dt class="text-[10px] text-slate-400">Storage</dt>
                                    <dd class="font-semibold text-[#111827] mt-0.5" x-text="pkg.storage || '-'"></dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100">
                                    <dt class="text-[10px] text-slate-400">Website</dt>
                                    <dd class="font-semibold text-[#111827] mt-0.5" x-text="pkg.websites_limit || '-'"></dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100">
                                    <dt class="text-[10px] text-slate-400">SSL</dt>
                                    <dd class="font-semibold text-[#111827] mt-0.5" x-text="pkg.ssl_info || 'SSL Gratis'"></dd>
                                </div>
                                <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100">
                                    <dt class="text-[10px] text-slate-400">Backup</dt>
                                    <dd class="font-semibold text-[#111827] mt-0.5" x-text="pkg.backup_info || '-'"></dd>
                                </div>
                            </dl>

                            <p x-show="pkg.use_case_summary" class="text-xs text-slate-600 bg-[#EFF6FF]/60 border border-[#BFDBFE]/60 rounded-xl px-3 py-2" x-text="pkg.use_case_summary"></p>
                        </div>

                        <div class="space-y-2 pt-3 border-t border-slate-100">
                            <a :href="pkg.affiliate_url"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold transition-colors">
                                <span>Pilih Paket di Hostinger</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                            <div class="grid grid-cols-2 gap-2">
                                <a :href="pkg.detail_url"
                                   class="inline-flex items-center justify-center px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700">
                                    Lihat Detail
                                </a>
                                <button type="button"
                                        @click="toggleCompare(pkg.slug)"
                                        :class="compareSlugs.includes(pkg.slug) ? 'bg-[#0095FC] text-white border-[#0095FC]' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
                                        class="inline-flex items-center justify-center px-3 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer"
                                        x-text="compareSlugs.includes(pkg.slug) ? 'Dibandingkan ✓' : 'Bandingkan'"></button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            {{-- SIDE-BY-SIDE COMPARISON PANEL --}}
            <div x-show="comparedPackages.length > 0" x-cloak class="rounded-3xl bg-white border-2 border-[#0095FC] p-6 space-y-4 shadow-lg">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <span class="font-mono text-[11px] font-bold uppercase text-[#0095FC]">Perbandingan Terpilih (<span x-text="comparedPackages.length"></span>/3)</span>
                        <h3 class="font-display text-lg font-bold text-[#111827]">Perbandingan Spesifikasi Berdampingan</h3>
                    </div>
                    <button type="button" @click="compareSlugs = []" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Bersihkan</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="py-2.5 pr-4 text-slate-500">Spesifikasi</th>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <th class="py-2.5 px-3 font-bold text-[#111827]" x-text="cp.name"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">Harga Promo</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3 font-bold text-[#FF5A00]" x-text="displayPrice(cp)"></td>
                                </template>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">Storage</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3" x-text="cp.storage || '-'"></td>
                                </template>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">CPU / RAM</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3" x-text="(cp.cpu_info || '-') + ' / ' + (cp.ram_info || '-')"></td>
                                </template>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">Bandwidth</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3" x-text="cp.bandwidth || '-'"></td>
                                </template>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">Backup &amp; SSL</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3" x-text="(cp.backup_info || '-') + ' · ' + (cp.ssl_info || '-')"></td>
                                </template>
                            </tr>
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-500">Aksi</td>
                                <template x-for="cp in comparedPackages" :key="cp.slug">
                                    <td class="py-2.5 px-3">
                                        <a :href="cp.affiliate_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#FF5A00] text-white font-bold">
                                            Pilih <i data-lucide="external-link" class="w-3 h-3"></i>
                                        </a>
                                    </td>
                                </template>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- AI RECOMMENDER --}}
    <section class="py-12 bg-white border-y border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @include('component.ai-hosting-recommender')
        </div>
    </section>

    {{-- EDUCATIONAL GUIDES + AFFILIATE DISCLOSURE --}}
    <section class="py-14 sm:py-18">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($guides as $g)
                    <article class="rounded-2xl bg-white border border-slate-200 p-6 space-y-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FFF3EB] text-[#FF5A00] flex items-center justify-center">
                            <i data-lucide="book-open" class="w-4 h-4"></i>
                        </span>
                        <h3 class="font-display text-lg font-bold text-[#111827]">{{ $g['title'] }}</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $g['body'] }}</p>
                    </article>
                @endforeach
            </div>

            @include('component.affiliate-disclosure', ['disclosure' => $disclosure])
        </div>
    </section>
</div>
@endsection
