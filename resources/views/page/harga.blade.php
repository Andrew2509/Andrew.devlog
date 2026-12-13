@extends('layouts.app')

@section('title', 'Daftar Harga & Kategori Layanan — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Temukan kategori layanan dan paket harga pembuatan website, aplikasi mobile, sistem informasi, hingga joki koding profesional dari Andrew.DevLog.')

@section('content')
@php
    $categories = \App\Models\ServiceCategory::whereNull('parent_id')
        ->with(['children' => function ($q) {
            $q->orderBy('order')->orderBy('name');
        }])
        ->orderBy('order')
        ->orderBy('name')
        ->get();
@endphp

<div x-data="{ search: '' }">
    <!-- Header -->
    <section class="bg-[#FAFAFA] border-b border-zinc-200/80 relative overflow-hidden">
        <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
        <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-65"></canvas>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative z-10">
            <div class="max-w-3xl space-y-4">
                <p data-hero-enter class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">Layanan &amp; Harga</p>
                <h1 data-hero-enter class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950">
                    Pilih kategori layanan sesuai kebutuhan proyek Anda.
                </h1>
                <p data-hero-enter class="text-base sm:text-lg text-zinc-600 leading-relaxed">
                    Klik kategori di bawah untuk melihat rincian paket harga, estimasi fitur, dan perbandingan setiap tingkatan layanan.
                </p>
            </div>

            <div class="mt-8 relative max-w-lg">
                <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <label for="category-search" class="sr-only">Cari kategori layanan</label>
                <input type="text"
                       id="category-search"
                       x-model="search"
                       placeholder="Cari kategori (Website, Mobile, UI/UX, Skripsi...)"
                       class="w-full pl-11 pr-4 py-3 rounded-xl bg-white border border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none transition-all shadow-2xs">
            </div>
        </div>
    </section>

    <!-- Category Directory Grid -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($categories as $category)
                    @php
                        $haystack = strtolower($category->name . ' ' . ($category->description ?? '') . ' ' . $category->children->pluck('name')->implode(' '));
                    @endphp
                    <a href="{{ route('harga.layanan', $category->slug) }}"
                       x-data="{ imgFailed: false }"
                       data-tilt
                       data-tilt-max="4"
                       data-cursor="Buka"
                       x-show="@js($haystack).includes(search.toLowerCase().trim())"
                       x-transition
                       class="studio-card studio-card-hover overflow-hidden flex flex-col group">

                        @if($category->image)
                            <div class="relative h-44 bg-zinc-100 border-b border-zinc-200/80 overflow-hidden" x-show="!imgFailed">
                                <img src="{{ $category->image }}"
                                     alt="{{ $category->name }}"
                                     loading="lazy"
                                     x-on:error="imgFailed = true"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            </div>
                        @endif

                        <div class="p-7 flex-1 flex flex-col">
                            <div class="flex items-center justify-between gap-3 mb-5">
                                <div class="w-11 h-11 rounded-xl bg-primary-50 border border-primary-100 text-primary flex items-center justify-center">
                                    <i class="{{ $category->icon ?: 'fas fa-layer-group' }} text-base"></i>
                                </div>
                                @if($category->children->count() > 0)
                                    <span class="font-mono text-[11px] font-medium text-zinc-500 bg-zinc-100 px-2.5 py-1 rounded-md">
                                        {{ $category->children->count() }} Sub-layanan
                                    </span>
                                @endif
                            </div>

                            <h2 class="font-display text-xl font-bold text-zinc-950 tracking-tight mb-2 group-hover:text-primary transition-colors">
                                {{ $category->name }}
                            </h2>
                            <p class="text-sm text-zinc-600 leading-relaxed mb-6 flex-1">
                                {{ $category->description ?: 'Lihat pilihan paket ' . strtolower($category->name) . ' dengan rincian fitur dan estimasi pengerjaan yang jelas.' }}
                            </p>

                            <div class="pt-4 border-t border-zinc-100 flex items-center justify-between text-xs font-semibold text-zinc-900 group-hover:text-primary transition-colors">
                                <span>Lihat Paket Harga</span>
                                <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5"></i>
                            </div>
                        </div>
                    </a>
                @endforeach

                <!-- Custom Request Card (Always Visible on 'kustom' or empty search) -->
                <div data-tilt
                     data-tilt-max="4"
                     x-show="'request kustom custom khusus konsultasi'.includes(search.toLowerCase().trim()) || search.trim() === ''"
                     class="tilt-dark studio-animated-border rounded-2xl bg-zinc-950 text-white border border-zinc-800 p-7 flex flex-col justify-between">
                    <div>
                        <div class="w-11 h-11 rounded-xl bg-zinc-900 border border-zinc-800 text-primary-light flex items-center justify-center mb-5">
                            <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                        </div>
                        <p class="font-mono text-[11px] uppercase tracking-widest text-primary-light mb-2">Solusi Khusus</p>
                        <h2 class="font-display text-xl font-bold tracking-tight mb-2">Request Kustom</h2>
                        <p class="text-sm text-zinc-400 leading-relaxed mb-6">
                            Punya spesifikasi sistem, integrasi API, atau anggaran tertentu? Diskusikan kebutuhan Anda secara langsung untuk penawaran yang dipersonalisasi.
                        </p>
                    </div>

                    <div class="space-y-2.5 pt-4 border-t border-zinc-800">
                        <a href="{{ route('pesan') }}" class="flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition-colors">
                            <span>Isi Form Penawaran</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin request penawaran kustom.') }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-zinc-900 border border-zinc-800 hover:bg-zinc-800 text-zinc-300 text-xs font-semibold transition-colors">
                            <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                            <span>Chat WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Joki Cross-Link Banner -->
    <section class="py-16 bg-[#FAFAFA] border-t border-zinc-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="studio-card p-8 sm:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <span class="font-mono text-xs font-semibold uppercase tracking-wider text-primary">Joki Development</span>
                    <h2 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Butuh bantuan pengerjaan tugas coding atau mini project cepat?</h2>
                    <p class="text-sm text-zinc-600">Gunakan wizard interaktif 3 langkah untuk memilih layanan, menentukan deadline/urgensi, dan mengirim brief langsung ke tim kami.</p>
                </div>
                <a href="{{ route('joki') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors shrink-0">
                    <i data-lucide="terminal" class="w-4 h-4"></i>
                    <span>Buka Layanan Joki</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
