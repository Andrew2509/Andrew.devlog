@extends('layouts.app')

@section('title', $seo['meta_title'])
@section('meta_description', $seo['meta_description'])

@section('content')
<div class="bg-[#F8FAFC] text-[#111827]" x-data="{ activeCat: 'all' }">
    {{-- HERO --}}
    <section id="hero-section" class="bg-[#111827] text-white py-14 sm:py-20 border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-3xl space-y-4">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white/10 text-[#5CC2FF] text-xs font-mono font-semibold">
                    <i data-lucide="code-2" class="w-3.5 h-3.5"></i>
                    <span>LAYANAN DIGITAL INTERNAL — ANDREW.DEVLOG STUDIO</span>
                </span>
                <h1 class="font-display text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                    Jasa Website, Setup Hosting &amp; <span class="text-[#FF5A00]">Optimasi Teknis</span>
                </h1>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                    Layanan profesional dikerjakan langsung oleh tim Andrew.DevLog — mulai dari pembuatan website bisnis, instalasi WordPress, konfigurasi DNS &amp; hosting, migrasi, hingga optimasi Core Web Vitals. Checkout &amp; pelacakan progres langsung di Client Area.
                </p>
            </div>

            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ route('client.area') }}"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-xs font-bold text-white transition-colors">
                    <i data-lucide="package-check" class="w-4 h-4 text-[#FF5A00]"></i>
                    <span>Client Area (Lacak Pesanan)</span>
                </a>
                <a href="{{ route('marketplace.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-xs font-bold text-white transition-colors">
                    <i data-lucide="globe" class="w-4 h-4"></i>
                    <span>Beli Domain &amp; Hosting Dulu</span>
                </a>
            </div>
        </div>
    </section>

    {{-- TRANSPARENCY BANNER --}}
    <section class="bg-white border-b border-slate-200 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="shield-check" class="w-4 h-4 text-[#0095FC]"></i>
                <span>Pembayaran pada halaman ini <strong>khusus untuk jasa teknis Andrew.DevLog</strong> dan terpisah sepenuhnya dari pembelian domain/hosting di Hostinger.</span>
            </span>
            <a href="{{ route('harga') }}" class="font-bold text-[#0095FC] hover:underline">Lihat Paket Custom Lainnya &rarr;</a>
        </div>
    </section>

    {{-- SERVICE CATALOG --}}
    <section class="py-14 sm:py-18">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Category Filter Pills -->
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        @click="activeCat = 'all'"
                        :class="activeCat === 'all' ? 'bg-[#111827] text-white border-[#111827]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#0095FC]'"
                        class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors cursor-pointer">
                    Semua Layanan ({{ $services->count() }})
                </button>
                @foreach($categories as $catKey => $catLabel)
                    <button type="button"
                            @click="activeCat = @js($catKey)"
                            :class="activeCat === @js($catKey) ? 'bg-[#111827] text-white border-[#111827]' : 'bg-white text-slate-700 border-slate-200 hover:border-[#0095FC]'"
                            class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-colors cursor-pointer">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($services as $service)
                    <article x-show="activeCat === 'all' || activeCat === @js($service->category)"
                             class="rounded-3xl bg-white border {{ $service->is_featured ? 'border-[#0095FC] ring-2 ring-[#0095FC]/10' : 'border-slate-200' }} p-6 flex flex-col justify-between gap-5 shadow-2xs hover:shadow-lg transition-all">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-[#EFF6FF] text-[#0095FC] text-[11px] font-semibold">
                                    {{ $service->category_label }}
                                </span>
                                @if($service->is_featured)
                                    <span class="px-2.5 py-1 rounded-full bg-[#FFF3EB] text-[#FF5A00] text-[10px] font-bold uppercase">Populer</span>
                                @endif
                            </div>

                            <div>
                                <h2 class="font-display text-xl font-bold text-[#111827]">{{ $service->name }}</h2>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">{{ $service->short_description }}</p>
                            </div>

                            <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-4 flex items-baseline justify-between gap-2">
                                <div>
                                    <span class="text-[10px] uppercase font-mono text-slate-500 block">{{ $service->price_label ?: 'Biaya Jasa' }}</span>
                                    <span class="font-display text-2xl font-extrabold text-[#111827]">{{ $service->formatted_price }}</span>
                                </div>
                                <span class="text-xs font-semibold text-slate-500">{{ $service->estimated_days }}</span>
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
                               class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold transition-colors">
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
