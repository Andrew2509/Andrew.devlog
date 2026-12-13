@extends('layouts.app')

@section('title', 'Blog & Artikel Teknis — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Artikel teknis, panduan web engineering, optimasi SEO, dan wawasan digital dari tim Andrew.DevLog.')

@section('content')
<!-- Header -->
<section class="bg-[#FAFAFA] border-b border-zinc-200/80 relative overflow-hidden">
    <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>
    <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
    <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-65"></canvas>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative z-10">
        <div class="max-w-3xl space-y-4">
            <p data-hero-enter class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">DevLog Journal</p>
            <h1 data-hero-enter class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950">
                Wawasan teknik, arsitektur web, dan strategi digital.
            </h1>
            <p data-hero-enter class="text-base sm:text-lg text-zinc-600 leading-relaxed">
                Catatan praktis seputar pengembangan website modern, performa aplikasi, dan optimasi SEO untuk bisnis Anda.
            </p>
        </div>
    </div>
</section>

<!-- Blog Content -->
<section class="py-16 sm:py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(isset($error))
            <div class="studio-card p-10 sm:p-12 max-w-2xl mx-auto text-center space-y-5">
                <div class="w-12 h-12 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-600 flex items-center justify-center mx-auto">
                    <i data-lucide="book-open" class="w-5 h-5"></i>
                </div>
                <div class="space-y-2">
                    <h2 class="font-display text-2xl font-bold text-zinc-950">Publikasi Artikel Sedang Disiapkan</h2>
                    <p class="text-sm text-zinc-600 leading-relaxed">{{ $error }}</p>
                </div>
                <div class="flex flex-col sm:flex-row justify-center gap-3 pt-2">
                    <a href="{{ route('portfolio') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                        <span>Jelajahi Portofolio</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('pesan') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-900 text-sm font-semibold transition-colors">
                        <span>Konsultasi Proyek</span>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                @forelse($posts as $post)
                    @php
                        $images = $post->getImages();
                        $image = !empty($images) ? $images[0]->getUrl() : null;
                        $labels = $post->getLabels();
                    @endphp
                    <article data-tilt data-tilt-max="4" data-cursor="Baca" class="studio-card studio-card-hover overflow-hidden flex flex-col group">
                        <div class="relative aspect-[16/10] bg-zinc-100 border-b border-zinc-200/80 overflow-hidden">
                            @if($image)
                                <img src="{{ $image }}" alt="{{ $post->getTitle() }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            @else
                                @include('component.project-preview', [
                                    'title' => $post->getTitle(),
                                    'category' => !empty($labels) ? $labels[0] : 'Artikel',
                                    'slug' => $post->getId(),
                                ])
                            @endif

                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-zinc-950/85 text-white font-mono text-[10px] font-medium uppercase tracking-wider">
                                {{ !empty($labels) ? $labels[0] : 'Artikel' }}
                            </span>
                        </div>

                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex items-center gap-3 font-mono text-[11px] text-zinc-400 mb-3">
                                <span class="flex items-center gap-1.5">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                    {{ date('d M Y', strtotime($post->getPublished())) }}
                                </span>
                                <span>·</span>
                                <span class="truncate">{{ $post->getAuthor()->getDisplayName() }}</span>
                            </div>

                            <h2 class="font-display text-lg font-bold text-zinc-950 tracking-tight mb-3 group-hover:text-primary transition-colors line-clamp-2">
                                <a href="{{ route('blog.show', $post->getId()) }}">
                                    {{ $post->getTitle() }}
                                </a>
                            </h2>

                            <p class="text-sm text-zinc-600 leading-relaxed mb-6 line-clamp-3 flex-1">
                                {{ \Illuminate\Support\Str::limit(trim(strip_tags($post->getContent())), 150) }}
                            </p>

                            <div class="pt-4 border-t border-zinc-100">
                                <a href="{{ route('blog.show', $post->getId()) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-950 hover:text-primary transition-colors">
                                    <span>Baca Artikel</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full studio-card p-12 text-center max-w-xl mx-auto">
                        <p class="text-sm font-semibold text-zinc-900 mb-1">Belum ada artikel yang dipublikasikan</p>
                        <p class="text-sm text-zinc-500">Silakan cek kembali nanti untuk tulisan terbaru dari tim Andrew.DevLog.</p>
                    </div>
                @endforelse
            </div>

            @if($nextPageToken || $prevPageToken)
                <div class="mt-14 flex justify-center gap-3">
                    @if($prevPageToken)
                        <a href="{{ route('blog', ['page' => $prevPageToken]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-zinc-200 hover:bg-zinc-50 text-sm font-semibold text-zinc-900 transition-colors">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                            <span>Sebelumnya</span>
                        </a>
                    @endif
                    @if($nextPageToken)
                        <a href="{{ route('blog', ['page' => $nextPageToken]) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                            <span>Berikutnya</span>
                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
