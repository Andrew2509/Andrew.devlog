@extends('layouts.app')

@section('title', $presented['seo_title'])
@section('meta_description', $presented['seo_description'])
@section('meta_keywords', implode(', ', array_filter(array_merge([$presented['title'], $presented['category']], $presented['technology_names'], ['portofolio andrew devlog studio']))))
@section('og_type', 'article')
@section('meta_image', $presented['image_url'] ?: site_logo_url())

@section('head')
    @if($presented['has_image'])
        <link rel="preload" as="image" href="{{ $presented['image_url'] }}" fetchpriority="high">
    @endif
    @php
        $siteName = setting('site_name', 'Andrew.DevLog Studio');
        $detailSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            '@type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Beranda',
                            'item' => url('/'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 2,
                            'name' => 'Portofolio',
                            'item' => route('portfolio'),
                        ],
                        [
                            '@type' => 'ListItem',
                            'position' => 3,
                            'name' => $presented['title'],
                            'item' => $presented['detail_url'],
                        ],
                    ],
                ],
                array_filter([
                    '@type' => 'CreativeWork',
                    'name' => $presented['title'],
                    'description' => $presented['seo_description'],
                    'url' => $presented['detail_url'],
                    'image' => $presented['image_url'] ?: null,
                    'genre' => $presented['category'],
                    'keywords' => !empty($presented['technology_names']) ? implode(', ', $presented['technology_names']) : null,
                    'creator' => [
                        '@type' => 'Organization',
                        'name' => $siteName,
                        'url' => url('/'),
                    ],
                ]),
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($detailSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div x-data="{
        gallery: @js($presented['gallery']),
        lightboxOpen: false,
        activeIndex: 0,
        openLightbox(index) {
            if (!this.gallery.length) return;
            this.activeIndex = Math.max(0, Math.min(index, this.gallery.length - 1));
            this.lightboxOpen = true;
            document.body.classList.add('modal-open');
        },
        closeLightbox() {
            this.lightboxOpen = false;
            document.body.classList.remove('modal-open');
        },
        nextImage() {
            if (this.gallery.length <= 1) return;
            this.activeIndex = (this.activeIndex + 1) % this.gallery.length;
        },
        prevImage() {
            if (this.gallery.length <= 1) return;
            this.activeIndex = (this.activeIndex - 1 + this.gallery.length) % this.gallery.length;
        },
        get currentImage() {
            return this.gallery[this.activeIndex] || null;
        }
    }"
    @keydown.escape.window="if (lightboxOpen) closeLightbox()"
    @keydown.arrow-right.window="if (lightboxOpen) nextImage()"
    @keydown.arrow-left.window="if (lightboxOpen) prevImage()">

    @if(!$presented['is_published'] && auth()->check())
        <div class="bg-amber-50 border-b border-amber-200 text-amber-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs font-medium">
                <span class="inline-flex items-center gap-2">
                    <i data-lucide="eye-off" class="w-4 h-4 text-amber-600"></i>
                    <span>Mode Pratinjau Draft — Proyek ini belum dipublikasikan ke pengunjung umum.</span>
                </span>
                <a href="{{ route('admin.portfolio.edit', $portfolio) }}" class="font-bold text-amber-900 underline hover:text-[#2563EB]">
                    Edit Proyek di Dashboard &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- 1. PROJECT HERO & BREADCRUMB -->
    <section id="hero-section" class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-[#F8FAFC] border-b border-slate-200/80">
        <div class="absolute inset-0 bg-architectural-grid opacity-40 pointer-events-none"></div>
        <div aria-hidden="true" class="absolute -top-24 right-0 w-96 h-96 rounded-full bg-[#2563EB]/8 blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-12 sm:pt-12 sm:pb-16 relative z-10">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-7 flex flex-wrap items-center justify-between gap-3">
                <ol class="inline-flex flex-wrap items-center gap-2 text-xs font-medium text-[#64748B]">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300">/</li>
                    <li>
                        <a href="{{ route('portfolio') }}" class="hover:text-[#2563EB] transition-colors">Portofolio</a>
                    </li>
                    <li aria-hidden="true" class="text-slate-300">/</li>
                    <li class="text-[#0F172A] font-semibold" aria-current="page">{{ $presented['title'] }}</li>
                </ol>

                <a href="{{ route('portfolio') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#64748B] hover:text-[#2563EB] transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Portofolio</span>
                </a>
            </nav>

            <!-- Hero Header -->
            <div class="max-w-4xl space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-lg bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                        {{ $presented['category'] }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg border text-xs font-semibold {{ $presented['status']['badge_class'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $presented['status']['dot_class'] }}"></span>
                        {{ $presented['status']['label'] }}
                    </span>
                    @if($presented['is_featured'])
                        <span class="px-2.5 py-1 rounded-lg bg-[#0F172A] text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                            Featured Project
                        </span>
                    @endif
                    @if($presented['completion_date'])
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 font-mono text-xs text-[#64748B]">
                            <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                            {{ $presented['completion_date'] }}
                        </span>
                    @endif
                </div>

                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-[#0F172A] leading-[1.14]">
                    {{ $presented['title'] }}
                </h1>

                @if($presented['summary'])
                    <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-3xl">
                        {{ $presented['summary'] }}
                    </p>
                @endif

                <!-- Action Buttons -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @if($presented['live_url'])
                        <a href="{{ $presented['live_url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold shadow-sm shadow-blue-600/20 transition-colors">
                            <span>Kunjungi Live Demo</span>
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                    @endif

                    @if($presented['figma_url'])
                        <a href="{{ $presented['figma_url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-700 text-white text-sm font-semibold shadow-sm transition-colors">
                            <i data-lucide="figma" class="w-4 h-4"></i>
                            <span>Buka Prototipe Figma</span>
                        </a>
                    @endif

                    <a href="{{ $presented['order_url'] }}"
                       class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl {{ (!$presented['live_url'] && !$presented['figma_url']) ? 'bg-[#0F172A] hover:bg-[#2563EB] text-white' : 'bg-white hover:bg-slate-50 border border-slate-300 text-[#0F172A] hover:border-[#2563EB] hover:text-[#2563EB]' }} text-sm font-semibold transition-colors">
                        <span>Pesan Proyek Serupa</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <!-- Main Visual Presentation Frame -->
            <div class="mt-10 sm:mt-12">
                @if($presented['has_image'])
                    <div class="rounded-3xl overflow-hidden bg-white border border-slate-200 shadow-[0_24px_60px_-28px_rgba(15,23,42,0.18)]">
                        <!-- Minimal Browser / App Chrome -->
                        <div class="h-10 px-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                            </div>
                            <span class="font-mono text-[11px] text-[#64748B] truncate max-w-md">
                                {{ $presented['live_url'] ?: ('andrewdevlog.studio/portofolio/' . $presented['slug']) }}
                            </span>
                            <button type="button"
                                    @click="openLightbox(0)"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#2563EB] hover:underline cursor-pointer shrink-0">
                                <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                                <span class="hidden sm:inline">Perbesar</span>
                            </button>
                        </div>

                        <div class="relative aspect-[16/9] max-h-[560px] w-full bg-slate-100 overflow-hidden">
                            <button type="button"
                                    @click="openLightbox(0)"
                                    aria-label="Perbesar tampilan utama {{ $presented['title'] }}"
                                    class="block w-full h-full cursor-zoom-in group text-left">
                                <img src="{{ $presented['image_url'] }}"
                                     alt="Tampilan utama proyek {{ $presented['title'] }}"
                                     width="1200"
                                     height="675"
                                     fetchpriority="high"
                                     decoding="async"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.015]">
                            </button>
                        </div>
                    </div>
                @else
                    <div class="rounded-3xl overflow-hidden border border-slate-200 shadow-[0_24px_60px_-28px_rgba(15,23,42,0.14)] aspect-[16/9] max-h-[480px] w-full">
                        @include('component.project-preview', [
                            'title' => $presented['title'],
                            'category' => $presented['category'],
                            'slug' => $presented['slug'],
                        ])
                    </div>
                @endif
            </div>
        </div>
    </section>

    <!-- 2. CASE STUDY CONTENT & TECHNICAL SIDEBAR -->
    <section class="py-14 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">

                <!-- LEFT / MAIN CONTENT (8 Cols) -->
                <div class="lg:col-span-8 space-y-12">

                    <!-- Project Overview -->
                    @if($presented['description'])
                        <div class="space-y-4">
                            <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB]">
                                <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                                <span>Gambaran Umum Proyek</span>
                            </div>
                            <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                                Tentang {{ $presented['title'] }}
                            </h2>
                            <div class="text-sm sm:text-base text-[#475569] leading-relaxed space-y-4">
                                @foreach(preg_split('/\R{2,}/', $presented['description']) as $paragraph)
                                    @if(trim($paragraph) !== '')
                                        <p>{{ trim($paragraph) }}</p>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Problem & Objectives -->
                    @if($presented['problem_description'] || $presented['objectives'])
                        <div class="grid grid-cols-1 {{ ($presented['problem_description'] && $presented['objectives']) ? 'md:grid-cols-2' : '' }} gap-5">
                            @if($presented['problem_description'])
                                <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-6 space-y-3">
                                    <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center">
                                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                                    </div>
                                    <h2 class="font-display text-lg font-bold text-[#0F172A]">Tantangan &amp; Permasalahan</h2>
                                    <p class="text-sm text-[#475569] leading-relaxed">
                                        {{ $presented['problem_description'] }}
                                    </p>
                                </div>
                            @endif

                            @if($presented['objectives'])
                                <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-6 space-y-3">
                                    <div class="w-10 h-10 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] flex items-center justify-center">
                                        <i data-lucide="target" class="w-5 h-5"></i>
                                    </div>
                                    <h2 class="font-display text-lg font-bold text-[#0F172A]">Tujuan Pengembangan</h2>
                                    <p class="text-sm text-[#475569] leading-relaxed">
                                        {{ $presented['objectives'] }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Proposed / Implemented Solution -->
                    @if($presented['solution_description'])
                        <div class="rounded-2xl bg-gradient-to-br from-[#EFF6FF]/70 via-white to-[#F0F9FF]/70 border border-blue-200/80 p-6 sm:p-7 space-y-3">
                            <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB]">
                                <i data-lucide="lightbulb" class="w-4 h-4"></i>
                                <span>Pendekatan Solusi</span>
                            </div>
                            <h2 class="font-display text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">
                                Solusi yang Dirancang &amp; Diimplementasikan
                            </h2>
                            <p class="text-sm sm:text-base text-[#334155] leading-relaxed">
                                {{ $presented['solution_description'] }}
                            </p>
                        </div>
                    @endif

                    <!-- Main Features -->
                    @if(!empty($presented['main_features']))
                        <div class="space-y-5">
                            <div>
                                <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB] mb-1.5">
                                    <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                                    <span>Lingkup Fungsional</span>
                                </div>
                                <h2 class="font-display text-2xl font-bold text-[#0F172A] tracking-tight">
                                    Fitur Utama Proyek
                                </h2>
                            </div>

                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @foreach($presented['main_features'] as $feature)
                                    <li class="rounded-xl bg-white border border-slate-200/90 p-4 flex items-start gap-3 shadow-2xs">
                                        <span class="w-6 h-6 rounded-lg bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        </span>
                                        <span class="text-sm text-[#334155] leading-relaxed">{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Development Process -->
                    @if(!empty($presented['development_process']))
                        <div class="space-y-5">
                            <div>
                                <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB] mb-1.5">
                                    <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                                    <span>Alur Pengerjaan</span>
                                </div>
                                <h2 class="font-display text-2xl font-bold text-[#0F172A] tracking-tight">
                                    Proses Pengembangan
                                </h2>
                            </div>

                            <ol class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($presented['development_process'] as $step)
                                    <li class="rounded-2xl bg-[#F8FAFC] border border-slate-200/80 p-5 space-y-2">
                                        <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-md bg-[#0F172A] text-white font-mono text-[11px] font-bold">
                                            {{ $step['step'] }}
                                        </span>
                                        <h3 class="font-display text-base font-bold text-[#0F172A]">{{ $step['title'] }}</h3>
                                        @if($step['desc'])
                                            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">{{ $step['desc'] }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif

                    <!-- UI/UX Interactive Prototype Section (Only when Figma URL exists) -->
                    @if($presented['figma_url'])
                        <div class="rounded-2xl bg-gradient-to-r from-fuchsia-50 via-white to-[#EFF6FF] border border-fuchsia-200/80 p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                            <div class="space-y-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-fuchsia-100 text-fuchsia-800 text-[11px] font-bold">
                                    <i data-lucide="figma" class="w-3.5 h-3.5"></i>
                                    <span>UI/UX Interactive Prototype</span>
                                </span>
                                <h2 class="font-display text-xl font-bold text-[#0F172A]">
                                    Jelajahi Alur Antarmuka Langsung di Figma
                                </h2>
                                <p class="text-sm text-[#475569]">
                                    Anda dapat mencoba klik alur layar dan navigasi antarmuka {{ $presented['title'] }} melalui prototipe Figma resmi berikut.
                                </p>
                            </div>
                            <a href="{{ $presented['figma_url'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-700 text-white text-sm font-semibold transition-colors">
                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                <span>Buka Figma</span>
                            </a>
                        </div>
                    @endif

                    <!-- Screenshot & Mockup Gallery -->
                    @if(!empty($presented['gallery']))
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <div class="inline-flex items-center gap-2 text-xs font-semibold text-[#2563EB] mb-1.5">
                                        <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                                        <span>Dokumentasi Visual</span>
                                    </div>
                                    <h2 class="font-display text-2xl font-bold text-[#0F172A] tracking-tight">
                                        Galeri Screenshot &amp; Tampilan
                                    </h2>
                                </div>
                                <span class="font-mono text-xs text-[#64748B]">
                                    {{ count($presented['gallery']) }} tampilan · klik untuk perbesar
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($presented['gallery'] as $idx => $shot)
                                    <figure class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 overflow-hidden group">
                                        <button type="button"
                                                @click="openLightbox({{ $idx }})"
                                                aria-label="Lihat penuh: {{ $shot['caption'] }}"
                                                class="relative block w-full aspect-[16/10] bg-slate-100 overflow-hidden cursor-zoom-in">
                                            <img src="{{ $shot['url'] }}"
                                                 alt="{{ $shot['alt'] }}"
                                                 width="640"
                                                 height="400"
                                                 loading="lazy"
                                                 decoding="async"
                                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-[#0F172A]/85 text-white font-mono text-[10px] font-semibold">
                                                {{ $shot['device_label'] }}
                                            </span>
                                            <span class="absolute bottom-3 right-3 w-8 h-8 rounded-lg bg-white/95 text-[#0F172A] shadow-xs flex items-center justify-center opacity-90 group-hover:bg-[#2563EB] group-hover:text-white transition-colors">
                                                <i data-lucide="zoom-in" class="w-4 h-4"></i>
                                            </span>
                                        </button>
                                        <figcaption class="px-4 py-3 text-xs text-[#475569] font-medium border-t border-slate-200/80">
                                            {{ $shot['caption'] }}
                                        </figcaption>
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- RIGHT / STICKY TECHNICAL SIDEBAR (4 Cols) -->
                <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                    <!-- Quick Facts -->
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/90 p-6 space-y-4">
                        <h2 class="font-display text-base font-bold text-[#0F172A]">Informasi Proyek</h2>
                        <dl class="divide-y divide-slate-200/80 text-sm">
                            <div class="py-3 flex items-center justify-between gap-3">
                                <dt class="text-[#64748B]">Kategori</dt>
                                <dd class="font-semibold text-[#0F172A] text-right">{{ $presented['category'] }}</dd>
                            </div>
                            <div class="py-3 flex items-center justify-between gap-3">
                                <dt class="text-[#64748B]">Status</dt>
                                <dd>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md border text-xs font-semibold {{ $presented['status']['badge_class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $presented['status']['dot_class'] }}"></span>
                                        {{ $presented['status']['label'] }}
                                    </span>
                                </dd>
                            </div>
                            @if($presented['completion_date'])
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <dt class="text-[#64748B]">Tahun / Rilis</dt>
                                    <dd class="font-mono font-semibold text-[#0F172A]">{{ $presented['completion_date'] }}</dd>
                                </div>
                            @endif
                            @if($presented['live_url'])
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <dt class="text-[#64748B]">Live Website</dt>
                                    <dd>
                                        <a href="{{ $presented['live_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-[#2563EB] hover:underline">
                                            <span>{{ parse_url($presented['live_url'], PHP_URL_HOST) ?: 'Kunjungi' }}</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </dd>
                                </div>
                            @endif
                            @if($presented['figma_url'])
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <dt class="text-[#64748B]">Prototipe</dt>
                                    <dd>
                                        <a href="{{ $presented['figma_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-fuchsia-700 hover:underline">
                                            <span>Figma Prototype</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <!-- Technology Stack (Only project-specific verified technologies) -->
                    @if(!empty($presented['technologies']))
                        <div class="rounded-2xl bg-white border border-slate-200/90 p-6 space-y-4">
                            <div>
                                <h2 class="font-display text-base font-bold text-[#0F172A]">Teknologi yang Digunakan</h2>
                                <p class="text-xs text-[#64748B] mt-0.5">Stack inti pada implementasi proyek ini.</p>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach($presented['technologies'] as $tech)
                                    <div class="flex items-center gap-2 px-3 py-2.5 rounded-xl border text-xs font-semibold {{ $tech['tone'] }}">
                                        <i data-lucide="{{ $tech['icon'] }}" class="w-4 h-4 shrink-0"></i>
                                        <span class="truncate">{{ $tech['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Project Contribution -->
                    @if($presented['contribution'])
                        <div class="rounded-2xl bg-white border border-slate-200/90 p-6 space-y-2.5">
                            <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB]">
                                <i data-lucide="wrench" class="w-3.5 h-3.5"></i>
                                <span>Kontribusi Pengembangan</span>
                            </div>
                            <p class="text-sm text-[#475569] leading-relaxed">
                                {{ $presented['contribution'] }}
                            </p>
                        </div>
                    @endif

                    <!-- Request Similar Project Sidebar CTA -->
                    <div class="rounded-2xl bg-[#0F172A] text-white p-6 space-y-4 border border-slate-800">
                        <div class="space-y-1.5">
                            <p class="font-mono text-[10px] uppercase tracking-widest text-[#22D3EE]">Bangun Solusi Serupa</p>
                            <h2 class="font-display text-lg font-bold leading-snug">
                                Butuh proyek dengan pendekatan seperti ini?
                            </h2>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Konsultasikan fitur, estimasi waktu, dan rancangan sistem yang paling cocok untuk kebutuhan Anda.
                            </p>
                        </div>
                        <div class="flex flex-col gap-2.5">
                            <a href="{{ $presented['order_url'] }}"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-semibold transition-colors">
                                <span>Mulai Proyek</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ $presented['whatsapp_url'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-semibold transition-colors">
                                <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                                <span>Konsultasi WhatsApp</span>
                            </a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <!-- 3. RELATED PROJECTS -->
    @if(!empty($relatedProjects))
        <section aria-labelledby="related-projects-heading" class="py-14 sm:py-16 bg-[#F8FAFC] border-t border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                    <div>
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB] mb-1">Eksplorasi Lainnya</p>
                        <h2 id="related-projects-heading" class="font-display text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                            Proyek Terkait Lainnya
                        </h2>
                    </div>
                    <a href="{{ route('portfolio') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#2563EB] hover:underline">
                        <span>Lihat Semua Portofolio</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($relatedProjects as $rel)
                        <article class="rounded-2xl bg-white border border-slate-200/90 hover:border-[#2563EB]/40 overflow-hidden flex flex-col group shadow-2xs hover:shadow-md transition-all">
                            <a href="{{ $rel['detail_url'] }}" class="block aspect-[16/10] bg-slate-100 border-b border-slate-200/80 overflow-hidden">
                                @if($rel['has_image'])
                                    <img src="{{ $rel['image_url'] }}"
                                         alt="Tampilan proyek {{ $rel['title'] }}"
                                         width="640"
                                         height="400"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                                @else
                                    @include('component.project-preview', [
                                        'title' => $rel['title'],
                                        'category' => $rel['category'],
                                        'slug' => $rel['slug'],
                                    ])
                                @endif
                            </a>
                            <div class="p-5 flex-1 flex flex-col">
                                <span class="w-fit px-2.5 py-0.5 rounded-md bg-[#EFF6FF] text-[#2563EB] text-[11px] font-semibold mb-2.5">
                                    {{ $rel['category'] }}
                                </span>
                                <h3 class="font-display text-base font-bold text-[#0F172A] group-hover:text-[#2563EB] transition-colors mb-2">
                                    <a href="{{ $rel['detail_url'] }}">{{ $rel['title'] }}</a>
                                </h3>
                                <p class="text-xs sm:text-sm text-[#64748B] line-clamp-2 flex-1 mb-4">
                                    {{ $rel['summary'] }}
                                </p>
                                <a href="{{ $rel['detail_url'] }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0F172A] hover:text-[#2563EB] transition-colors mt-auto">
                                    <span>Lihat Detail</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 4. CLOSING CTA -->
    <section class="py-14 sm:py-18 bg-white border-t border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-[#0F172A] text-white p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8 border border-slate-800 relative overflow-hidden">
                <div aria-hidden="true" class="absolute -top-20 -right-20 w-72 h-72 rounded-full bg-[#2563EB]/25 blur-3xl pointer-events-none"></div>
                <div class="max-w-2xl space-y-2.5 relative z-10">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#22D3EE]">Siap Memulai?</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">
                        Punya Ide Proyek yang Ingin Diwujudkan?
                    </h2>
                    <p class="text-sm sm:text-base text-slate-300">
                        Ceritakan kebutuhan digital Anda. Andrew.DevLog Studio siap membantu merancang dan mengembangkan solusi yang sesuai dengan kebutuhan proyek Anda.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0 relative z-10">
                    <a href="{{ $presented['order_url'] }}"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ $presented['whatsapp_url'] }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-sm font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                        <span>Konsultasi WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. INTERACTIVE GALLERY LIGHTBOX -->
    <template x-teleport="body">
        <div x-show="lightboxOpen"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-label="Penampil gambar proyek"
             @click.self="closeLightbox()"
             class="fixed inset-0 z-[125] bg-[#0F172A]/92 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6">
            <div class="relative w-full max-w-5xl flex flex-col gap-3">
                <!-- Lightbox Top Bar -->
                <div class="flex items-center justify-between gap-4 text-white">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 font-mono text-[11px] font-semibold"
                              x-text="currentImage?.device_label || 'Preview'"></span>
                        <span class="font-mono text-xs text-slate-300"
                              x-text="(activeIndex + 1) + ' / ' + gallery.length"></span>
                    </div>
                    <button type="button"
                            @click="closeLightbox()"
                            aria-label="Tutup lightbox"
                            class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white flex items-center justify-center transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Lightbox Stage -->
                <div class="relative rounded-2xl overflow-hidden bg-slate-950 border border-white/10 flex items-center justify-center min-h-[260px] max-h-[75vh]">
                    <template x-if="currentImage">
                        <img :src="currentImage.url"
                             :alt="currentImage.alt"
                             class="max-w-full max-h-[75vh] w-auto h-auto object-contain">
                    </template>

                    <template x-if="gallery.length > 1">
                        <div>
                            <button type="button"
                                    @click.stop="prevImage()"
                                    aria-label="Gambar sebelumnya"
                                    class="w-10 h-10 rounded-full bg-[#0F172A]/80 hover:bg-[#2563EB] border border-white/15 text-white flex items-center justify-center absolute left-3 top-1/2 -translate-y-1/2 transition-colors cursor-pointer">
                                <i data-lucide="chevron-left" class="w-5 h-5"></i>
                            </button>
                            <button type="button"
                                    @click.stop="nextImage()"
                                    aria-label="Gambar berikutnya"
                                    class="w-10 h-10 rounded-full bg-[#0F172A]/80 hover:bg-[#2563EB] border border-white/15 text-white flex items-center justify-center absolute right-3 top-1/2 -translate-y-1/2 transition-colors cursor-pointer">
                                <i data-lucide="chevron-right" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Caption -->
                <p class="text-center text-xs sm:text-sm text-slate-200 font-medium"
                   x-text="currentImage?.caption || ''"></p>
            </div>
        </div>
    </template>
</div>
@endsection
