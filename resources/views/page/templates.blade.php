@extends('layouts.app')

@section('title', 'Katalog Template Website — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Koleksi template website responsif dan modern untuk company profile, e-commerce, landing page, dan portofolio bisnis Anda.')

@section('content')
@php
    $types = \App\Models\Template::getTypes();
@endphp

<div x-data="{ selectedType: 'all', search: '' }">
    <!-- Header -->
    <section class="bg-[#FAFAFA] border-b border-zinc-200/80 relative overflow-hidden">
        <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
        <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-65"></canvas>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative z-10">
            <div class="max-w-3xl space-y-4">
                <span data-hero-enter class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-50 border border-primary-100 font-mono text-[11px] font-semibold uppercase tracking-wider text-primary">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                    Template Siap Pakai
                </span>
                <h1 data-hero-enter class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950">
                    Pilih desain website siap deploy untuk bisnis Anda.
                </h1>
                <p data-hero-enter class="text-base sm:text-lg text-zinc-600 leading-relaxed">
                    Katalog desain responsif, cepat, dan terstruktur yang dapat langsung dikustomisasi sesuai identitas brand Anda.
                </p>
            </div>

            <!-- Filter Tabs & Search -->
            <div class="mt-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="selectedType = 'all'"
                            :class="selectedType === 'all' ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-300 hover:text-zinc-950'"
                            class="px-4 py-2 rounded-full border text-xs font-semibold transition-colors cursor-pointer">
                        Semua ({{ $templates->count() }})
                    </button>
                    @foreach($types as $typeKey => $typeLabel)
                        <button type="button"
                                @click="selectedType = @js($typeKey)"
                                :class="selectedType === @js($typeKey) ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-300 hover:text-zinc-950'"
                                class="px-4 py-2 rounded-full border text-xs font-semibold transition-colors cursor-pointer">
                            {{ $typeLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="relative w-full lg:w-72">
                    <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <label for="template-search" class="sr-only">Cari template</label>
                    <input id="template-search"
                           type="text"
                           x-model="search"
                           placeholder="Cari nama atau tag template..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white border border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none transition-all">
                </div>
            </div>
        </div>
    </section>

    <!-- Templates Grid -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($templates->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                    @foreach($templates as $template)
                        @php
                            $typeName = $types[$template->type] ?? $template->type;
                            $tagsList = is_array($template->tags) ? $template->tags : [];
                            $searchHaystack = strtolower($template->name . ' ' . $typeName . ' ' . implode(' ', $tagsList));
                            $thumbnail = null;
                            if ($template->thumbnail_url) {
                                $thumbnail = $template->thumbnail_url;
                            } elseif ($template->content_type === 'link' && $template->content) {
                                $thumbnail = 'https://s.wordpress.com/mshots/v1/' . urlencode($template->content) . '?w=800';
                            }
                            $previewHref = $template->content_type === 'link' ? $template->content : route('template.preview', $template->id);
                        @endphp

                        <article x-data="{ imgFailed: false }"
                                 data-tilt
                                 data-tilt-max="4.5"
                                 data-cursor="Pratinjau"
                                 x-show="(selectedType === 'all' || selectedType === @js($template->type)) && (@js($searchHaystack).includes(search.toLowerCase().trim()))"
                                 x-transition
                                 class="studio-card studio-card-hover overflow-hidden flex flex-col group">

                            <div class="relative aspect-[16/10] bg-zinc-100 border-b border-zinc-200/80 overflow-hidden">
                                @if($thumbnail)
                                    <img src="{{ $thumbnail }}"
                                         alt="{{ $template->name }}"
                                         width="640"
                                         height="400"
                                         loading="lazy"
                                         decoding="async"
                                         x-show="!imgFailed"
                                         x-on:error="imgFailed = true"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                    <div x-show="imgFailed" x-cloak class="w-full h-full">
                                        @include('component.project-preview', [
                                            'title' => $template->name,
                                            'category' => $typeName,
                                            'slug' => $template->name,
                                        ])
                                    </div>
                                @else
                                    @include('component.project-preview', [
                                        'title' => $template->name,
                                        'category' => $typeName,
                                        'slug' => $template->name,
                                    ])
                                @endif

                                @if($loop->first)
                                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-primary text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                        Terbaru
                                    </span>
                                @endif
                            </div>

                            <div class="p-6 flex-1 flex flex-col">
                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                    <span class="px-2.5 py-1 rounded-md bg-zinc-100 text-zinc-700 font-mono text-[11px] font-medium">
                                        {{ $typeName }}
                                    </span>
                                    @foreach(array_slice($tagsList, 0, 3) as $tag)
                                        <span class="px-2.5 py-1 rounded-md bg-primary-50 text-primary font-mono text-[11px] font-medium">
                                            {{ $tag }}
                                        </span>
                                    @endforeach
                                </div>

                                <h2 class="font-display text-lg font-bold text-zinc-950 tracking-tight mb-4 group-hover:text-primary transition-colors">
                                    {{ $template->name }}
                                </h2>

                                <div class="mt-auto pt-4 border-t border-zinc-100 flex items-center justify-between gap-3">
                                    <a href="{{ $previewHref }}"
                                       target="{{ $template->is_new_tab ? '_blank' : '_self' }}"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-950 hover:text-primary transition-colors">
                                        <span>{{ $template->content_type === 'link' ? 'Pratinjau Langsung' : 'Buka Detail' }}</span>
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>

                                    <a href="{{ route('pesan', ['package' => 'Template: ' . $template->name]) }}"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                                        <span>Gunakan Template</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="studio-card p-12 text-center max-w-xl mx-auto">
                    <div class="w-12 h-12 rounded-xl bg-zinc-100 border border-zinc-200 flex items-center justify-center mx-auto mb-4 text-zinc-500">
                        <i data-lucide="layout-grid" class="w-5 h-5"></i>
                    </div>
                    <h2 class="font-display text-xl font-bold text-zinc-950 mb-2">Katalog Template Sedang Disiapkan</h2>
                    <p class="text-sm text-zinc-600 mb-6">Kami terus menambahkan desain baru secara berkala. Jika Anda membutuhkan desain khusus sesuai kebutuhan bisnis, kami siap merancangnya dari nol.</p>
                    <div class="flex flex-col sm:flex-row justify-center gap-3">
                        <a href="{{ route('pesan') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                            <span>Request Desain Kustom</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ route('portfolio') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-900 text-sm font-semibold transition-colors">
                            <span>Lihat Portofolio</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- Quality Standards Strip -->
    <section class="py-16 bg-[#FAFAFA] border-t border-zinc-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-12">
                <div class="studio-card p-6 space-y-2.5">
                    <i data-lucide="smartphone" class="w-5 h-5 text-primary"></i>
                    <h3 class="font-display font-bold text-zinc-950 text-base">Responsif Penuh</h3>
                    <p class="text-xs text-zinc-600 leading-relaxed">Tampilan presisi dari layar mobile 320px hingga desktop lebar.</p>
                </div>
                <div class="studio-card p-6 space-y-2.5">
                    <i data-lucide="zap" class="w-5 h-5 text-primary"></i>
                    <h3 class="font-display font-bold text-zinc-950 text-base">Performa Tinggi</h3>
                    <p class="text-xs text-zinc-600 leading-relaxed">Struktur asset ringan dan siap dioptimasi untuk Core Web Vitals.</p>
                </div>
                <div class="studio-card p-6 space-y-2.5">
                    <i data-lucide="code" class="w-5 h-5 text-primary"></i>
                    <h3 class="font-display font-bold text-zinc-950 text-base">Kode Terstruktur</h3>
                    <p class="text-xs text-zinc-600 leading-relaxed">Mudah dikustomisasi untuk brand warna, font, maupun fitur baru.</p>
                </div>
                <div class="studio-card p-6 space-y-2.5">
                    <i data-lucide="headphones" class="w-5 h-5 text-primary"></i>
                    <h3 class="font-display font-bold text-zinc-950 text-base">Bantuan Setup</h3>
                    <p class="text-xs text-zinc-600 leading-relaxed">Tersedia layanan instalasi domain, hosting, dan penyesuaian konten.</p>
                </div>
            </div>

            <!-- Single Clean CTA Card -->
            <div class="rounded-3xl bg-zinc-950 text-white p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8 border border-zinc-800 relative overflow-hidden">
                <canvas data-canvas-particles data-particle-count="36" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>
                <div class="max-w-2xl space-y-2 relative z-10">
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">Butuh template yang disesuaikan dengan bisnis Anda?</h2>
                    <p class="text-sm sm:text-base text-zinc-400">Konsultasikan kebutuhan tampilan dan fitur Anda bersama tim kami atau bandingkan paket harga yang tersedia.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0 relative z-10">
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konsultasi terkait template website.') }}" data-magnetic data-cursor="Chat" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-sm font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4" />
                        <span>Konsultasi via WhatsApp</span>
                    </a>
                    <a href="{{ route('harga') }}" data-magnetic data-cursor="Harga" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-zinc-900 border border-zinc-700 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                        <span>Lihat Daftar Harga</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
