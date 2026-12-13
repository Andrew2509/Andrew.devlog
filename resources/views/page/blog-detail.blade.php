@extends('layouts.app')

@php
    $plainExcerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($post->getContent() ?? ''))), 155);
    $images = $post->getImages();
    $featuredImage = !empty($images) ? $images[0]->getUrl() : null;
@endphp

@section('title', $post->getTitle() . ' — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', $plainExcerpt)
@section('og_type', 'article')
@if($featuredImage)
    @section('meta_image', $featuredImage)
@endif

@section('content')
<article class="bg-[#FAFAFA] py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- Back Navigation -->
        <a href="{{ route('blog') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-600 hover:text-primary mb-8 transition-colors">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Kembali ke Blog</span>
        </a>

        <!-- Article Header -->
        <header class="space-y-6 mb-10">
            <div class="flex flex-wrap items-center gap-2.5">
                @if(!empty($post->getLabels()))
                    @foreach($post->getLabels() as $label)
                        <span class="px-2.5 py-1 rounded-md bg-primary-50 border border-primary-100 text-primary font-mono text-[11px] font-semibold uppercase tracking-wider">{{ $label }}</span>
                    @endforeach
                @endif
                <span class="font-mono text-xs text-zinc-500 flex items-center gap-1.5">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    {{ date('d M Y', strtotime($post->getPublished())) }}
                </span>
            </div>

            <h1 class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-bold tracking-tight text-zinc-950 leading-[1.15]">
                {{ $post->getTitle() }}
            </h1>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-2 border-t border-zinc-200">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-zinc-950 text-white flex items-center justify-center font-display font-bold text-sm">
                        {{ substr($post->getAuthor()->getDisplayName() ?? 'A', 0, 1) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-zinc-950">{{ $post->getAuthor()->getDisplayName() }}</p>
                        <p class="text-xs text-zinc-500">Penulis · Andrew.DevLog</p>
                    </div>
                </div>

                <!-- Functional Share Actions -->
                <div x-data="{ copied: false }" class="flex items-center gap-2">
                    <button type="button"
                            @click="navigator.clipboard.writeText('{{ url()->current() }}'); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-zinc-200 hover:border-zinc-300 text-xs font-medium text-zinc-700 transition-colors cursor-pointer">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span x-text="copied ? 'Tersalin!' : 'Salin Link'"></span>
                    </button>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($post->getTitle()) }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke X" class="w-8 h-8 rounded-lg bg-white border border-zinc-200 hover:border-zinc-300 flex items-center justify-center text-zinc-700 transition-colors">
                        <i class="fa-brands fa-x-twitter text-xs"></i>
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Facebook" class="w-8 h-8 rounded-lg bg-white border border-zinc-200 hover:border-zinc-300 flex items-center justify-center text-zinc-700 transition-colors">
                        <i class="fa-brands fa-facebook-f text-xs"></i>
                    </a>
                    <a href="https://api.whatsapp.com/send?text={{ urlencode($post->getTitle() . ' ' . url()->current()) }}" target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke WhatsApp" class="w-8 h-8 rounded-lg bg-white border border-zinc-200 hover:border-zinc-300 flex items-center justify-center text-emerald-600 transition-colors">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                    </a>
                </div>
            </div>
        </header>

        @if($featuredImage)
            <div class="mb-8 rounded-2xl overflow-hidden border border-zinc-200 bg-white">
                <img src="{{ $featuredImage }}" alt="{{ $post->getTitle() }}" class="w-full h-auto">
            </div>
        @endif

        <!-- Article Body -->
        <div class="studio-card p-6 sm:p-10 mb-10">
            <div class="article-content">
                {!! $post->getContent() !!}
            </div>
        </div>

        <!-- Comments Section -->
        <section class="studio-card p-6 sm:p-8 mb-12 space-y-6">
            <div class="flex items-center justify-between border-b border-zinc-100 pb-4">
                <h2 class="font-display text-xl font-bold text-zinc-950 flex items-center gap-2.5">
                    <i data-lucide="message-circle" class="w-5 h-5 text-primary"></i>
                    <span>Komentar</span>
                    <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 font-mono text-xs">{{ count($comments) }}</span>
                </h2>
            </div>

            <div class="space-y-4">
                @forelse($comments as $comment)
                    @php
                        $author = $comment->getAuthor();
                        $authorImage = !empty($author->getImage()) ? $author->getImage()->getUrl() : null;
                        if ($authorImage && str_starts_with($authorImage, '//')) {
                            $authorImage = 'https:' . $authorImage;
                        }
                    @endphp
                    <div class="p-5 rounded-xl bg-zinc-50 border border-zinc-200/70 flex gap-4">
                        <div class="w-10 h-10 rounded-xl bg-white border border-zinc-200 overflow-hidden shrink-0 flex items-center justify-center font-bold text-xs text-zinc-700">
                            @if($authorImage)
                                <img src="{{ $authorImage }}" alt="{{ $author->getDisplayName() }}" class="w-full h-full object-cover">
                            @else
                                {{ substr($author->getDisplayName() ?? 'U', 0, 1) }}
                            @endif
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <h3 class="text-sm font-bold text-zinc-900">
                                    @if($author->getUrl())
                                        <a href="{{ $author->getUrl() }}" target="_blank" rel="noopener noreferrer" class="hover:text-primary">{{ $author->getDisplayName() }}</a>
                                    @else
                                        {{ $author->getDisplayName() }}
                                    @endif
                                </h3>
                                <span class="font-mono text-[11px] text-zinc-400">{{ date('d M Y, H:i', strtotime($comment->getPublished())) }}</span>
                            </div>
                            <div class="text-sm text-zinc-600 leading-relaxed prose prose-sm max-w-none">
                                {!! $comment->getContent() !!}
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500 py-4 text-center">Belum ada komentar di artikel ini.</p>
                @endforelse
            </div>

            <div class="pt-4 border-t border-zinc-100">
                <h3 class="text-sm font-bold text-zinc-900 mb-3">Tulis Komentar Baru</h3>
                <div class="rounded-xl overflow-hidden border border-zinc-200 bg-white">
                    <iframe
                        src="https://www.blogger.com/comment-iframe.g?blogID={{ $blogId }}&postID={{ $post->getId() }}&parent={{ urlencode(url()->current()) }}"
                        title="Form Komentar Blogger"
                        loading="lazy"
                        class="w-full min-h-[300px] border-0"
                    ></iframe>
                </div>
            </div>
        </section>

        <!-- Related Articles -->
        @if(isset($otherPosts) && count($otherPosts) > 0)
            <section class="space-y-6">
                <h2 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Artikel Lainnya</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
                    @foreach($otherPosts as $otherPost)
                        @php
                            $otherImages = $otherPost->getImages();
                            $otherImage = !empty($otherImages) ? $otherImages[0]->getUrl() : null;
                        @endphp
                        <article class="studio-card studio-card-hover overflow-hidden flex flex-col group">
                            <div class="aspect-video bg-zinc-100 border-b border-zinc-200/80 overflow-hidden">
                                @if($otherImage)
                                    <img src="{{ $otherImage }}" alt="{{ $otherPost->getTitle() }}" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    @include('component.project-preview', [
                                        'title' => $otherPost->getTitle(),
                                        'category' => 'Artikel',
                                        'slug' => $otherPost->getId(),
                                    ])
                                @endif
                            </div>
                            <div class="p-4 flex-1 flex flex-col justify-between">
                                <h3 class="font-display text-sm font-bold text-zinc-900 group-hover:text-primary transition-colors line-clamp-2 mb-3">
                                    <a href="{{ route('blog.show', $otherPost->getId()) }}">{{ $otherPost->getTitle() }}</a>
                                </h3>
                                <p class="font-mono text-[11px] text-zinc-400">{{ date('d M Y', strtotime($otherPost->getPublished())) }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
