@extends('layouts.app')

@section('title', $packageModel->seo_title ?: ($package['name'] . ' Hostinger — Spesifikasi & Harga | Andrew.DevLog'))
@section('meta_description', $packageModel->seo_description ?: ('Detail spesifikasi, harga promo, renewal, dan rekomendasi penggunaan ' . $package['name'] . ' di Andrew.DevLog.'))

@section('head')
@if($package['monthly_price'])
@php
    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $package['name'] . ' (Hostinger)',
        'description' => $package['description'] ?: $package['tagline'],
        'category' => $package['category_label'],
        'brand' => ['@type' => 'Brand', 'name' => 'Hostinger'],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => $package['currency'] ?: 'IDR',
            'price' => (string) $package['monthly_price'],
            'url' => url()->current(),
            'availability' => 'https://schema.org/InStock',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endsection

@section('content')
<div class="bg-[#F8FAFC] text-[#111827] py-12 sm:py-16"
     x-data="{
        tiers: @js($package['pricing_tiers'] ?? []),
        selectedIdx: {{ max(0, count($package['pricing_tiers'] ?? []) - 1) }},
        get activeTier() {
            return this.tiers[this.selectedIdx] || null;
        }
     }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('marketplace.index') }}" class="hover:text-[#111827]">Domain &amp; Hosting</a>
            <span>/</span>
            <a href="{{ route('hosting.index') }}" class="hover:text-[#111827]">Hosting</a>
            <span>/</span>
            <a href="{{ route('hosting.category', $package['category']) }}" class="hover:text-[#111827]">{{ $package['category_label'] }}</a>
            <span>/</span>
            <span class="font-semibold text-[#111827]">{{ $package['name'] }}</span>
        </nav>

        <!-- Main Card -->
        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-[#111827] text-white p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-white/10 text-orange-300 text-xs font-mono font-semibold">{{ $package['category_label'] }}</span>
                        @if($package['is_recommended'])
                            <span class="px-3 py-1 rounded-full bg-[#FF5A00] text-white text-xs font-bold">Rekomendasi Andrew.DevLog</span>
                        @endif
                    </div>
                    <h1 class="font-display text-3xl sm:text-4xl font-extrabold">{{ $package['name'] }}</h1>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">{{ $package['description'] ?: $package['tagline'] }}</p>
                    @if($package['use_case_summary'])
                        <p class="text-xs text-sky-300 bg-[#0095FC]/15 border border-[#0095FC]/30 rounded-xl px-3.5 py-2.5 inline-block">
                            Cocok untuk: {{ $package['use_case_summary'] }}
                        </p>
                    @endif
                </div>

                <!-- Pricing + Affiliate Buy CTA -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-white text-[#111827] p-6 space-y-4 shadow-xl">
                        <!-- Duration Selector when tiers exist -->
                        <template x-if="tiers.length > 0">
                            <div class="space-y-3">
                                <p class="text-[11px] font-mono uppercase tracking-wider text-slate-500 font-semibold">Pilih Periode Langganan</p>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                    <template x-for="(tier, idx) in tiers" :key="idx">
                                        <button type="button"
                                                @click="selectedIdx = idx"
                                                :class="selectedIdx === idx ? 'bg-[#111827] text-white border-[#111827]' : 'bg-slate-50 text-slate-700 border-slate-200'"
                                                class="px-2 py-1.5 rounded-lg border text-xs font-bold cursor-pointer"
                                                x-text="tier.label"></button>
                                    </template>
                                </div>
                                <div class="pt-1">
                                    <p x-show="activeTier && activeTier.normal_monthly" class="text-xs text-slate-400 line-through"
                                       x-text="'Rp' + Number(activeTier?.normal_monthly || 0).toLocaleString('id-ID') + '/bln'"></p>
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-display text-3xl font-extrabold text-[#111827]"
                                              x-text="'Rp' + Number(activeTier?.monthly_price || 0).toLocaleString('id-ID')"></span>
                                        <span class="text-xs text-slate-500">/bulan</span>
                                    </div>
                                    <p x-show="activeTier && activeTier.renewal_monthly" class="text-xs text-slate-500 mt-1"
                                       x-text="'Perpanjangan berikutnya: Rp' + Number(activeTier?.renewal_monthly || 0).toLocaleString('id-ID') + '/bln'"></p>
                                </div>
                            </div>
                        </template>

                        <template x-if="tiers.length === 0">
                            <div>
                                @if($package['monthly_formatted'])
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-display text-3xl font-extrabold">{{ $package['monthly_formatted'] }}</span>
                                        <span class="text-xs text-slate-500">/bln</span>
                                    </div>
                                    @if($package['renewal_formatted'])
                                        <p class="text-xs text-slate-500 mt-1">Renewal: {{ $package['renewal_formatted'] }}/bln</p>
                                    @endif
                                @else
                                    <p class="text-base font-bold text-[#111827]">Harga promo tersedia di Hostinger</p>
                                    <p class="text-xs text-slate-500 mt-0.5">Klik tombol di bawah untuk melihat harga resmi Hostinger terbaru.</p>
                                @endif
                            </div>
                        </template>

                        <p class="text-[11px] text-slate-500 font-mono">
                            {{ $package['pricing_source_label'] }}
                            @if($package['updated_human']) · {{ $package['updated_human'] }} @endif
                        </p>

                        <a href="{{ $package['affiliate_url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-sm font-bold shadow-md shadow-[#FF5A00]/25 transition-colors">
                            <span>Beli Paket di Hostinger</span>
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                        <p class="text-[11px] text-slate-500 text-center">
                            Pembayaran &amp; aktivasi hosting diproses langsung di platform resmi Hostinger.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Detailed Specifications -->
            <div class="p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-7 space-y-6">
                    <h2 class="font-display text-xl font-bold text-[#111827]">Spesifikasi Teknis Paket</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        @php
                            $specRows = array_filter([
                                'Kapasitas Storage' => $package['storage'],
                                'Bandwidth' => $package['bandwidth'],
                                'Jumlah Website' => $package['websites_limit'],
                                'Akun Email' => $package['email_accounts'],
                                'Sertifikat SSL' => $package['ssl_info'],
                                'Sistem Backup' => $package['backup_info'],
                                'Database' => $package['database_info'],
                                'CPU' => $package['cpu_info'],
                                'RAM' => $package['ram_info'],
                            ]);
                        @endphp
                        @foreach($specRows as $label => $val)
                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4">
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="font-bold text-[#111827] mt-1">{{ $val }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if(!empty($package['features']))
                        <div class="space-y-3">
                            <h3 class="font-display text-lg font-bold text-[#111827]">Fitur Unggulan</h3>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-sm text-slate-700">
                                @foreach($package['features'] as $feat)
                                    <li class="flex items-start gap-2">
                                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <!-- Separate Track B: Andrew.DevLog Technical Setup Services -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-5 space-y-4">
                        <div>
                            <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#0095FC]">Opsional — Jasa Andrew.DevLog</span>
                            <h3 class="font-display text-lg font-bold text-[#111827] mt-1">Butuh Bantuan Setup Setelah Beli Hosting?</h3>
                            <p class="text-xs text-slate-600 mt-1">
                                Jasa instalasi &amp; konfigurasi dipesan terpisah langsung di Andrew.DevLog.
                            </p>
                        </div>
                        <div class="space-y-2.5">
                            @foreach($setupServices as $srv)
                                <a href="{{ route('jasa.checkout', $srv->slug) }}"
                                   class="block rounded-xl bg-white border border-slate-200 hover:border-[#0095FC] p-3.5 transition-colors">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[#111827]">{{ $srv->name }}</span>
                                        <span class="text-xs font-extrabold text-[#0095FC] shrink-0">{{ $srv->formatted_price }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $srv->short_description }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('component.affiliate-disclosure', ['disclosure' => $disclosure])

        @if(!empty($related))
            <div class="space-y-4">
                <h2 class="font-display text-xl font-bold text-[#111827]">Paket Hosting Lainnya</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach($related as $rel)
                        <a href="{{ $rel['detail_url'] }}" class="rounded-2xl bg-white border border-slate-200 hover:border-[#FF5A00] p-5 space-y-2 transition-all">
                            <span class="text-[11px] font-mono text-slate-500">{{ $rel['category_label'] }}</span>
                            <h3 class="font-display text-lg font-bold text-[#111827]">{{ $rel['name'] }}</h3>
                            <p class="text-sm font-bold text-[#FF5A00]">{{ $rel['monthly_formatted'] ?: 'Cek Harga di Hostinger' }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
