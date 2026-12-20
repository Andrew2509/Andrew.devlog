@extends('layouts.app')

@section('title', $seo['meta_title'])
@section('meta_description', $seo['meta_description'])

@section('content')
@php
    $domainConfig = [
        'checkEndpoint' => route('api.domain.check'),
        'suggestionsEndpoint' => route('api.domain.suggestions'),
        'hostingerDomainsUrl' => route('affiliate.go.product', ['type' => 'domain']),
        'extensions' => $extensions,
        'initialQuery' => request()->query('q', ''),
    ];
    $tldLabel = $activeExtension ? $activeExtension['label'] : 'Domain Resmi';
@endphp

<div class="bg-[#F8FAFC] text-[#111827]" x-data="domainCheckerApp(@js($domainConfig))">
    {{-- HERO --}}
    <section id="hero-section" class="bg-[#111827] text-white py-14 sm:py-18 border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <a href="{{ route('marketplace.index') }}" class="hover:text-white">Domain &amp; Hosting</a>
                <span>/</span>
                <a href="{{ route('domain.index') }}" class="hover:text-white">Domain</a>
                @if($activeExtension)
                    <span>/</span>
                    <span class="text-white font-semibold">{{ $activeExtension['label'] }}</span>
                @endif
            </nav>

            <div class="max-w-3xl space-y-3">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-orange-300 text-xs font-mono font-semibold">
                    <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                    <span>{{ $activeExtension ? ('EKSTENSI DOMAIN ' . strtoupper($activeExtension['label'])) : 'KATALOG & CEK DOMAIN RESMI HOSTINGER' }}</span>
                </span>
                <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight">
                    @if($activeExtension)
                        Cek &amp; Daftar Domain <span class="text-[#FF5A00]">{{ $activeExtension['label'] }}</span>
                    @else
                        Cek Ketersediaan &amp; Harga <span class="text-[#FF5A00]">Domain Resmi</span>
                    @endif
                </h1>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                    @if($activeExtension)
                        Periksa ketersediaan nama domain {{ $activeExtension['label'] }} secara real-time melalui Hostinger API, bandingkan biaya registrasi serta renewal, lalu selesaikan pendaftaran langsung di Hostinger.
                    @else
                        Temukan ekstensi domain ideal untuk bisnis, personal branding, sekolah, atau toko online Anda. Perbandingan harga registrasi &amp; perpanjangan transparan.
                    @endif
                </p>
            </div>

            <!-- Live Search Bar -->
            <form @submit.prevent="searchDomain(null, @js($activeExtension ? [$activeExtension['tld'], 'com', 'id', 'net', 'org'] : null))"
                  class="rounded-2xl bg-white p-3 sm:p-4 flex flex-col sm:flex-row gap-3 shadow-xl">
                <input x-ref="domainInput"
                       type="text"
                       x-model="query"
                       placeholder="{{ $activeExtension ? ('Contoh: namabisnis' . $activeExtension['label']) : 'Masukkan nama domain impian Anda...' }}"
                       class="flex-1 h-12 px-4 rounded-xl bg-[#F8FAFC] border border-slate-200 text-sm text-[#111827] font-medium focus:outline-none focus:border-[#FF5A00]">
                <button type="submit"
                        :disabled="loading"
                        class="h-12 px-6 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-sm font-bold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer shrink-0">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span x-text="loading ? 'Mengecek...' : 'Cek Domain'"></span>
                </button>
            </form>

            <p x-show="validationError || apiError" x-cloak class="text-xs font-semibold text-rose-300" x-text="validationError || apiError"></p>

            @if($activeExtension)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="rounded-2xl bg-white/8 border border-white/12 p-4">
                        <p class="text-[11px] font-mono uppercase text-slate-400">Harga Registrasi</p>
                        <p class="font-display text-2xl font-bold text-white mt-1">{{ $activeExtension['registration_formatted'] ?: 'Cek Hostinger' }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">/ {{ $activeExtension['period_label'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/8 border border-white/12 p-4">
                        <p class="text-[11px] font-mono uppercase text-slate-400">Harga Perpanjangan (Renewal)</p>
                        <p class="font-display text-2xl font-bold text-white mt-1">{{ $activeExtension['renewal_formatted'] ?: 'Cek Hostinger' }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">/ {{ $activeExtension['period_label'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-white/8 border border-white/12 p-4 flex flex-col justify-between">
                        <div>
                            <p class="text-[11px] font-mono uppercase text-slate-400">Status Sumber Harga</p>
                            <p class="text-xs font-semibold text-emerald-300 mt-1">{{ $activeExtension['source_label'] }}</p>
                        </div>
                        <a href="{{ route('affiliate.go.product', ['type' => 'domain', 'ref' => $activeExtension['tld']]) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-[#FF8A4C] hover:text-white">
                            <span>Daftar {{ $activeExtension['label'] }} di Hostinger</span>
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- LIVE RESULTS --}}
    <section x-show="hasSearched && !loading && results.length > 0" x-cloak class="py-10 bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <h2 class="font-display text-xl font-bold text-[#111827]">Hasil Pengecekan Domain</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="item in results" :key="item.domain">
                    <div class="rounded-2xl border p-4 flex flex-col justify-between gap-3 bg-white"
                         :class="item.status === 'AVAILABLE' ? 'border-emerald-200' : 'border-slate-200 bg-slate-50/50'">
                        <div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border" :class="statusBadgeClasses(item.status)" x-text="item.status"></span>
                            <h3 class="font-display text-lg font-bold text-[#111827] mt-1 break-all" x-text="item.domain"></h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="item.pricing?.registration_formatted ? ('Registrasi: ' + item.pricing.registration_formatted) : 'Harga cek di Hostinger'"></p>
                        </div>
                        <template x-if="item.status === 'AVAILABLE'">
                            <a :href="item.affiliate_url || item.purchase_url" target="_blank" rel="noopener noreferrer"
                               class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold">
                                <span>Beli di Hostinger</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                        </template>
                        <template x-if="item.status !== 'AVAILABLE'">
                            <span class="w-full text-center px-3 py-2 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold">Domain Tidak Tersedia</span>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </section>

    {{-- ALL EXTENSIONS TABLE & EDUCATIONAL CONTENT --}}
    <section class="py-14 sm:py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#111827]">Daftar Harga Ekstensi Domain</h2>
                    @if(!empty($catalog['last_synced_human']))
                        <p class="text-xs text-slate-500 mt-1">Pembaruan terakhir: {{ $catalog['last_synced_human'] }}</p>
                    @endif
                </div>
                <a href="{{ route('domain.checker') }}" class="text-xs font-bold text-[#0095FC] hover:underline">Buka Domain Checker Lengkap &rarr;</a>
            </div>

            <div class="overflow-x-auto rounded-2xl bg-white border border-slate-200 shadow-2xs">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-[#111827] text-white">
                        <tr>
                            <th class="px-5 py-3.5">Ekstensi</th>
                            <th class="px-4 py-3.5">Registrasi</th>
                            <th class="px-4 py-3.5">Perpanjangan (Renewal)</th>
                            <th class="px-4 py-3.5">Transfer</th>
                            <th class="px-5 py-3.5 text-right">Halaman</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($extensions as $ext)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-5 py-3.5 font-mono font-bold text-[#111827]">{{ $ext['label'] }}</td>
                                <td class="px-4 py-3.5 font-bold text-[#FF5A00]">{{ $ext['registration_formatted'] ?: 'Harga belum tersedia' }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $ext['renewal_formatted'] ?: 'Harga belum tersedia' }}</td>
                                <td class="px-4 py-3.5 text-slate-600">{{ $ext['transfer_formatted'] ?: '-' }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('domain.extension', $ext['tld']) }}" class="text-xs font-bold text-[#0095FC] hover:underline">Detail {{ $ext['label'] }} &rarr;</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Educational Guide: Cara Memilih Domain -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <article class="rounded-2xl bg-white border border-slate-200 p-5 space-y-2">
                    <h3 class="font-display text-base font-bold text-[#111827]">1. Singkat &amp; Mudah Diingat</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Hindari tanda hubung atau angka yang membingungkan agar pengunjung mudah mengetik ulang merek Anda.</p>
                </article>
                <article class="rounded-2xl bg-white border border-slate-200 p-5 space-y-2">
                    <h3 class="font-display text-base font-bold text-[#111827]">2. Pilih Ekstensi Sesuai Target</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Gunakan <strong>.com</strong> untuk jangkauan global, <strong>.id / .co.id</strong> untuk kredibilitas bisnis Indonesia, atau <strong>.dev / .tech</strong> untuk produk teknologi.</p>
                </article>
                <article class="rounded-2xl bg-white border border-slate-200 p-5 space-y-2">
                    <h3 class="font-display text-base font-bold text-[#111827]">3. Perhatikan Biaya Renewal</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">Selalu bandingkan harga registrasi tahun pertama dan harga perpanjangan tahunan agar anggaran bisnis tetap transparan.</p>
                </article>
            </div>

            @include('component.affiliate-disclosure', ['disclosure' => $disclosure])
        </div>
    </section>
</div>
@endsection
