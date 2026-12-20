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
<div class="bg-[#F8FAFC] text-[#0F172A] py-12 sm:py-16"
     x-data="{
        tiers: @js($package['pricing_tiers'] ?? []),
        selectedIdx: {{ max(0, count($package['pricing_tiers'] ?? []) - 1) }},
        get activeTier() {
            return this.tiers[this.selectedIdx] || null;
        }
     }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#64748B]" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('marketplace.index') }}" class="hover:text-[#2563EB] transition-colors">Domain &amp; Hosting</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('hosting.category', $package['category']) }}" class="hover:text-[#2563EB] transition-colors">{{ $package['category_label'] }}</a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-[#0F172A]">{{ $package['name'] }}</span>
        </nav>

        <!-- Main Card -->
        <div class="rounded-3xl bg-white border border-slate-200/90 shadow-[0_22px_50px_-28px_rgba(15,23,42,0.12)] overflow-hidden">
            <div class="relative bg-gradient-to-br from-[#F8FAFC] via-white to-[#EFF6FF]/60 border-b border-slate-200/80 p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">{{ $package['category_label'] }}</span>
                        @if($package['is_recommended'])
                            <span class="px-3 py-1 rounded-full bg-[#0F172A] text-white text-xs font-semibold">Rekomendasi Andrew.DevLog</span>
                        @endif
                    </div>
                    <h1 class="font-display text-3xl sm:text-4xl font-bold text-[#0F172A] tracking-tight">{{ $package['name'] }}</h1>
                    <p class="text-sm sm:text-base text-[#64748B] leading-relaxed">{{ $package['description'] ?: $package['tagline'] }}</p>
                    @if($package['use_case_summary'])
                        <p class="text-xs text-[#2563EB] bg-[#EFF6FF] border border-[#BFDBFE] rounded-xl px-3.5 py-2.5 inline-block font-medium">
                            Cocok untuk: {{ $package['use_case_summary'] }}
                        </p>
                    @endif
                </div>

                <!-- Pricing + Affiliate Buy CTA -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-white border border-slate-200/90 text-[#0F172A] p-6 space-y-4 shadow-md">
                        <!-- Duration Selector when tiers exist -->
                        <template x-if="tiers.length > 0">
                            <div class="space-y-3">
                                <p class="text-[11px] font-mono uppercase tracking-wider text-[#64748B] font-semibold">Pilih Periode Langganan</p>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                    <template x-for="(tier, idx) in tiers" :key="idx">
                                        <button type="button"
                                                @click="selectedIdx = idx"
                                                :class="selectedIdx === idx ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-[#F8FAFC] text-slate-700 border-slate-200 hover:border-[#2563EB]/40'"
                                                class="px-2 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors"
                                                x-text="tier.label"></button>
                                    </template>
                                </div>
                                <div class="pt-1">
                                    <p x-show="activeTier && activeTier.normal_monthly" class="text-xs text-slate-400 line-through"
                                       x-text="'Rp' + Number(activeTier?.normal_monthly || 0).toLocaleString('id-ID') + '/bln'"></p>
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-display text-3xl font-bold text-[#0F172A]"
                                              x-text="'Rp' + Number(activeTier?.monthly_price || 0).toLocaleString('id-ID')"></span>
                                        <span class="text-xs text-[#64748B]">/bulan</span>
                                    </div>
                                    <p x-show="activeTier && activeTier.renewal_monthly" class="text-xs text-[#64748B] mt-1"
                                       x-text="'Perpanjangan berikutnya: Rp' + Number(activeTier?.renewal_monthly || 0).toLocaleString('id-ID') + '/bln'"></p>
                                </div>
                            </div>
                        </template>

                        <template x-if="tiers.length === 0">
                            <div>
                                @if($package['monthly_formatted'])
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="font-display text-3xl font-bold">{{ $package['monthly_formatted'] }}</span>
                                        <span class="text-xs text-[#64748B]">/bln</span>
                                    </div>
                                    @if($package['renewal_formatted'])
                                        <p class="text-xs text-[#64748B] mt-1">Renewal: {{ $package['renewal_formatted'] }}/bln</p>
                                    @endif
                                @else
                                    <p class="text-base font-bold text-[#0F172A]">Harga promo tersedia di Hostinger</p>
                                    <p class="text-xs text-[#64748B] mt-0.5">Klik tombol di bawah untuk melihat harga resmi Hostinger terbaru.</p>
                                @endif
                            </div>
                        </template>

                        <p class="text-[11px] text-[#64748B] font-mono">
                            {{ $package['pricing_source_label'] }}
                            @if($package['updated_human']) · {{ $package['updated_human'] }} @endif
                        </p>

                        <a href="{{ $package['affiliate_url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-sm shadow-blue-600/25 transition-colors">
                            <span>Beli Paket di Hostinger</span>
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                        <p class="text-[11px] text-[#64748B] text-center">
                            Pembayaran &amp; aktivasi hosting diproses langsung di platform resmi Hostinger.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Detailed Specifications -->
            <div class="p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-7 space-y-6">
                    <h2 class="font-display text-xl font-bold text-[#0F172A]">Spesifikasi Teknis Paket</h2>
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
                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4">
                                <dt class="text-xs text-[#64748B]">{{ $label }}</dt>
                                <dd class="font-bold text-[#0F172A] mt-1">{{ $val }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if(!empty($package['features']))
                        <div class="space-y-3">
                            <h3 class="font-display text-lg font-bold text-[#0F172A]">Fitur Unggulan</h3>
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
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-5 space-y-4">
                        <div>
                            <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-[#2563EB]">Opsional · Jasa Andrew.DevLog</span>
                            <h3 class="font-display text-lg font-bold text-[#0F172A] mt-1">Butuh Bantuan Setup Setelah Beli Hosting?</h3>
                            <p class="text-xs text-[#64748B] mt-1">
                                Jasa instalasi &amp; konfigurasi dipesan terpisah langsung di Andrew.DevLog.
                            </p>
                        </div>
                        <div class="space-y-2.5">
                            @foreach($setupServices as $srv)
                                <a href="{{ route('jasa.checkout', $srv->slug) }}"
                                   class="block rounded-xl bg-white border border-slate-200 hover:border-[#2563EB] p-3.5 transition-colors">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-[#0F172A]">{{ $srv->name }}</span>
                                        <span class="text-xs font-bold text-[#2563EB] shrink-0">{{ $srv->formatted_price }}</span>
                                    </div>
                                    <p class="text-[11px] text-[#64748B] mt-0.5">{{ $srv->short_description }}</p>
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
                <h2 class="font-display text-xl font-bold text-[#0F172A]">Paket Hosting Lainnya</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach($related as $rel)
                        <a href="{{ $rel['detail_url'] }}" class="rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB] p-5 space-y-2 transition-all shadow-2xs hover:shadow-md">
                            <span class="text-[11px] font-mono text-[#64748B]">{{ $rel['category_label'] }}</span>
                            <h3 class="font-display text-lg font-bold text-[#0F172A]">{{ $rel['name'] }}</h3>
                            <p class="text-sm font-bold text-[#2563EB]">{{ $rel['monthly_formatted'] ?: 'Cek Harga di Hostinger' }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
