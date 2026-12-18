@extends('layouts.app')

@section('title', 'Portofolio Karya — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Koleksi proyek website, aplikasi web, sistem informasi, dan desain UI/UX yang telah dibangun oleh Andrew.DevLog.')

@section('content')
@php
    $categories = $portfolios->pluck('category')->filter()->unique()->values();
@endphp

<div x-data="{ selectedCategory: 'all', search: '', activeProject: null }">
    <!-- Page Header -->
    <section class="bg-[#FAFAFA] border-b border-zinc-200/80 relative overflow-hidden">
        <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
        <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-65"></canvas>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative z-10">
            <div class="max-w-3xl space-y-4">
                <p data-hero-enter class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">Portofolio</p>
                <h1 data-hero-enter class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950">
                    Karya digital yang dibangun untuk performa dan skalabilitas.
                </h1>
                <p data-hero-enter class="text-base sm:text-lg text-zinc-600 leading-relaxed">
                    Jelajahi berbagai aplikasi web, platform e-commerce, dashboard bisnis, dan perancangan UI/UX yang pernah kami selesaikan.
                </p>
            </div>

            <!-- Filter & Search Controls -->
            <div class="mt-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="selectedCategory = 'all'"
                            :class="selectedCategory === 'all' ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-300 hover:text-zinc-950'"
                            class="px-4 py-2 rounded-full border text-xs font-semibold transition-colors cursor-pointer">
                        Semua ({{ $portfolios->count() }})
                    </button>
                    @foreach($categories as $cat)
                        <button type="button"
                                @click="selectedCategory = @js(strtolower($cat))"
                                :class="selectedCategory === @js(strtolower($cat)) ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200 hover:border-zinc-300 hover:text-zinc-950'"
                                class="px-4 py-2 rounded-full border text-xs font-semibold transition-colors cursor-pointer">
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>

                <div class="relative w-full lg:w-72">
                    <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <label for="portfolio-search" class="sr-only">Cari proyek</label>
                    <input id="portfolio-search"
                           type="text"
                           x-model="search"
                           placeholder="Cari judul atau teknologi..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white border border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none transition-all">
                </div>
            </div>
        </div>
    </section>

    <!-- Portfolio Grid -->
    <section class="py-16 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if($portfolios->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                    @foreach($portfolios as $portfolio)
                        @php
                            $catName = $portfolio->category ?: 'Aplikasi Web';
                            $payload = [
                                'title' => $portfolio->title,
                                'category' => $catName,
                                'description' => $portfolio->description,
                                'image_url' => $portfolio->image_url,
                                'link' => $portfolio->resolved_link,
                                'date' => $portfolio->created_at ? $portfolio->created_at->format('M Y') : '',
                            ];
                        @endphp
                        <article id="project-{{ $portfolio->id }}"
                                 data-tilt
                                 data-tilt-max="4.5"
                                 data-cursor="Detail"
                                 x-show="(selectedCategory === 'all' || selectedCategory === @js(strtolower($catName))) && (@js(strtolower($portfolio->title . ' ' . $catName . ' ' . $portfolio->description)).includes(search.toLowerCase().trim()))"
                                 x-transition
                                 class="studio-card studio-card-hover overflow-hidden flex flex-col group">

                            <div class="relative aspect-[16/10] bg-zinc-100 border-b border-zinc-200/80 overflow-hidden">
                                @if($portfolio->image_url)
                                    <img src="{{ $portfolio->image_url }}"
                                         alt="{{ $portfolio->title }}"
                                         width="640"
                                         height="400"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                @else
                                    @include('component.project-preview', [
                                        'title' => $portfolio->title,
                                        'category' => $catName,
                                        'slug' => $portfolio->slug ?: $portfolio->title,
                                    ])
                                @endif

                            </div>

                            <div class="p-6 flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-1 rounded-md bg-primary-50 text-primary font-mono text-[11px] font-medium">
                                            {{ $catName }}
                                        </span>
                                        @if($portfolio->is_featured)
                                            <span class="px-2 py-1 rounded-md bg-zinc-950 text-white font-mono text-[10px] font-medium uppercase tracking-wider">
                                                Featured
                                            </span>
                                        @endif
                                    </div>
                                    @if($portfolio->created_at)
                                        <span class="font-mono text-[11px] text-zinc-400">{{ $portfolio->created_at->format('M Y') }}</span>
                                    @endif
                                </div>

                                <h2 class="font-display text-lg font-bold text-zinc-950 tracking-tight mb-2 group-hover:text-primary transition-colors">
                                    {{ $portfolio->title }}
                                </h2>
                                <p class="text-sm text-zinc-600 line-clamp-2 mb-5 flex-1">
                                    {{ $portfolio->description }}
                                </p>

                                <div class="pt-4 border-t border-zinc-100 flex items-center justify-between gap-3">
                                    <button type="button"
                                            @click='activeProject = @json($payload)'
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-900 hover:text-primary transition-colors cursor-pointer">
                                        <span>Detail Proyek</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </button>

                                    @if($portfolio->resolved_link)
                                        <a href="{{ $portfolio->resolved_link }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                                            <span>Live Website</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('pesan', ['package' => 'Proyek Serupa: ' . $portfolio->title]) }}"
                                           class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500 hover:text-zinc-900 transition-colors">
                                            <span>Buat Serupa</span>
                                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="studio-card p-14 text-center max-w-xl mx-auto">
                    <div class="w-12 h-12 rounded-xl bg-zinc-100 border border-zinc-200 flex items-center justify-center mx-auto mb-4 text-zinc-500">
                        <i data-lucide="folder-open" class="w-5 h-5"></i>
                    </div>
                    <h2 class="font-display text-xl font-bold text-zinc-950 mb-2">Portofolio Sedang Diperbarui</h2>
                    <p class="text-sm text-zinc-600 mb-6">Karya terbaru sedang disiapkan untuk dipublikasikan. Anda dapat melihat katalog template atau menghubungi kami untuk studi kasus spesifik.</p>
                    <a href="{{ route('pesan') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                        <span>Konsultasi Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @endif
        </div>
    </section>

    <!-- Bottom CTA -->
    <section class="py-16 bg-[#FAFAFA] border-t border-zinc-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-zinc-950 text-white p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8 border border-zinc-800 relative overflow-hidden">
                <canvas data-canvas-particles data-particle-count="36" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>
                <div class="max-w-2xl space-y-2.5 relative z-10">
                    <p class="font-mono text-xs uppercase tracking-widest text-primary-light">Kolaborasi</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">Siap membangun produk digital berikutnya?</h2>
                    <p class="text-sm sm:text-base text-zinc-400">Ceritakan kebutuhan website atau sistem Anda untuk mendapatkan rancangan solusi dan penawaran terbaik.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0 relative z-10">
                    <a href="{{ route('pesan') }}" data-magnetic data-cursor="Mulai" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-sm font-semibold transition-colors">
                        <span>Mulai Proyek Sekarang</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya tertarik membuat proyek baru.') }}" data-magnetic data-cursor="Chat" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-zinc-900 border border-zinc-700 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                        <span>Konsultasi WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Detail Modal -->
    <div x-show="activeProject"
         x-cloak
         @keydown.escape.window="activeProject = null"
         @click.self="activeProject = null"
         class="fixed inset-0 z-[105] bg-zinc-950/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div x-show="activeProject"
             x-transition
             class="bg-white border border-zinc-200 rounded-2xl max-w-xl w-full shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-primary" x-text="activeProject?.category"></p>
                    <h3 class="font-display text-lg font-bold text-zinc-950 truncate" x-text="activeProject?.title"></h3>
                </div>
                <button type="button" @click="activeProject = null" aria-label="Tutup modal" class="w-8 h-8 rounded-lg border border-zinc-200 flex items-center justify-center text-zinc-500 hover:text-zinc-950 cursor-pointer shrink-0">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-5">
                <template x-if="activeProject?.image_url">
                    <div class="aspect-video rounded-xl overflow-hidden border border-zinc-200 bg-zinc-100">
                        <img :src="activeProject.image_url" :alt="activeProject.title" class="w-full h-full object-cover">
                    </div>
                </template>
                <p class="text-sm text-zinc-600 leading-relaxed" x-text="activeProject?.description"></p>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-zinc-100">
                    <span class="font-mono text-xs text-zinc-400" x-text="activeProject?.date"></span>
                    <div class="flex items-center gap-3">
                        <template x-if="activeProject?.link">
                            <a :href="activeProject.link" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-xs font-semibold transition-colors">
                                <span>Buka Live Website</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                        </template>
                        <a :href="'{{ route('pesan') }}?package=' + encodeURIComponent('Proyek Serupa: ' + (activeProject?.title || ''))"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-zinc-200 hover:bg-zinc-50 text-zinc-900 text-xs font-semibold transition-colors">
                            <span>Pesan Proyek Serupa</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
