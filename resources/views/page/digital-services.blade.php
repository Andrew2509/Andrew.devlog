@extends('layouts.app')

@section('title', $seo['meta_title'])
@section('meta_description', $seo['meta_description'])

@section('content')
<div class="bg-[#F8FAFC] text-[#0F172A]" x-data="{ activeCat: 'all' }">
    {{-- HERO (Light Architectural Style consistent with Andrew.DevLog) --}}
    <section id="hero-section" class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-[#F8FAFC] py-12 sm:py-18 border-b border-slate-200/80">
        <div class="absolute inset-0 bg-architectural-grid opacity-45 pointer-events-none" aria-hidden="true"></div>
        <div aria-hidden="true" class="absolute -top-24 right-0 w-[420px] h-[420px] rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-[#64748B]">
                <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                <span class="text-slate-300">/</span>
                <span class="text-[#0F172A] font-semibold">Jasa Website &amp; Digital</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-3xl space-y-4">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                        <i data-lucide="code-2" class="w-3.5 h-3.5"></i>
                        <span>Layanan Digital Internal · Andrew.DevLog Studio</span>
                    </span>
                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight leading-[1.12] text-[#0F172A]">
                        Jasa Website, Setup Hosting &amp; <span class="text-[#2563EB]">Optimasi Teknis</span>
                    </h1>
                    <p class="text-sm sm:text-base text-[#64748B] leading-relaxed">
                        Layanan profesional dikerjakan langsung oleh tim Andrew.DevLog — mulai dari pembuatan website bisnis, instalasi WordPress, konfigurasi DNS &amp; hosting, migrasi, hingga optimasi Core Web Vitals. Checkout &amp; pelacakan progres langsung di Client Area.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('client.area') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-[#F8FAFC] border border-slate-200 hover:border-slate-300 text-xs font-semibold text-[#0F172A] transition-colors">
                        <i data-lucide="package-check" class="w-4 h-4 text-[#2563EB]"></i>
                        <span>Client Area (Lacak Pesanan)</span>
                    </a>
                    <a href="{{ route('marketplace.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-xs font-semibold text-white shadow-sm shadow-blue-600/25 transition-colors">
                        <i data-lucide="globe" class="w-4 h-4"></i>
                        <span>Beli Domain &amp; Hosting Dulu</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- TRANSPARENCY BANNER --}}
    <section class="bg-white border-b border-slate-200/80 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3 text-xs text-[#64748B]">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="shield-check" class="w-4 h-4 text-[#2563EB] shrink-0"></i>
                <span>Pembayaran pada halaman ini <strong class="text-[#0F172A]">khusus untuk jasa teknis Andrew.DevLog</strong> dan terpisah sepenuhnya dari pembelian domain/hosting di Hostinger.</span>
            </span>
            <a href="{{ route('harga') }}" class="font-semibold text-[#2563EB] hover:underline">Lihat Paket Custom Lainnya &rarr;</a>
        </div>
    </section>

    {{-- SERVICE CATALOG --}}
    <section class="py-14 sm:py-18">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Category Filter Pills -->
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        @click="activeCat = 'all'"
                        :class="activeCat === 'all' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#2563EB]/50'"
                        class="px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer">
                    Semua Layanan ({{ $services->count() }})
                </button>
                @foreach($categories as $catKey => $catLabel)
                    <button type="button"
                            @click="activeCat = @js($catKey)"
                            :class="activeCat === @js($catKey) ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#2563EB]/50'"
                            class="px-3.5 py-2 rounded-xl border text-xs font-semibold transition-colors cursor-pointer">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($services as $service)
                    <article x-show="activeCat === 'all' || activeCat === @js($service->category)"
                             class="rounded-3xl bg-white border {{ $service->is_featured ? 'border-[#2563EB] ring-2 ring-[#2563EB]/12' : 'border-slate-200/90' }} p-6 flex flex-col justify-between gap-5 shadow-2xs hover:shadow-lg transition-all">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-[11px] font-semibold">
                                    {{ $service->category_label }}
                                </span>
                                @if($service->is_featured)
                                    <span class="px-2.5 py-1 rounded-full bg-[#0F172A] text-white text-[10px] font-bold uppercase">Populer</span>
                                @endif
                            </div>

                            <div>
                                <h2 class="font-display text-xl font-bold text-[#0F172A]">{{ $service->name }}</h2>
                                <p class="text-xs text-[#64748B] mt-1.5 leading-relaxed">{{ $service->short_description }}</p>
                            </div>

                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 flex items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-[10px] uppercase font-mono text-[#64748B] block">{{ $service->price_label ?: 'Biaya Jasa' }}</span>
                                    <span class="font-display text-2xl font-bold text-[#0F172A]">{{ $service->formatted_price }}</span>
                                </div>
                                <span class="text-xs font-semibold text-[#64748B]">{{ $service->estimated_days }}</span>
                            </div>

                            @if(!empty($service->deliverables))
                                <ul class="space-y-1.5 text-xs text-slate-700">
                                    @foreach($service->deliverables as $del)
                                        <li class="flex items-start gap-2">
                                            <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5"></i>
                                            <span>{{ $del }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <a href="{{ route('jasa.checkout', $service->slug) }}"
                               class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl {{ $service->is_featured ? 'bg-[#2563EB] hover:bg-[#1D4ED8]' : 'bg-[#0F172A] hover:bg-[#2563EB]' }} text-white text-xs font-semibold transition-colors">
                                <span>Checkout Jasa Ini</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            @include('component.affiliate-disclosure', ['disclosure' => $disclosure])
        </div>
    </section>
</div>
@endsection
