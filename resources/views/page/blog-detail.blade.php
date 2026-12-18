@extends('layouts.app')

@php
    $siteName = setting('site_name', 'Andrew.DevLog');
    $featuredImage = $article['image'] ?? null;
    $primaryCategory = $article['category'] ?? 'Artikel';
    $articleUrl = url()->current();
@endphp

@section('title', $article['title'] . ' — ' . $siteName . ' Journal')
@section('meta_description', $article['subtitle'])
@section('og_type', 'article')
@if($featuredImage)
    @section('meta_image', $featuredImage)
@endif

@section('head')
@vite(['resources/css/blog.css'])
<meta property="article:published_time" content="{{ $article['published_iso'] }}">
<meta property="article:modified_time" content="{{ $article['updated_iso'] }}">
<meta property="article:section" content="{{ $primaryCategory }}">
@foreach($article['labels'] as $tag)
    <meta property="article:tag" content="{{ $tag }}">
@endforeach

{{-- BlogPosting / Article Structured Data --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "BlogPosting",
  "mainEntityOfPage": {
    "@@type": "WebPage",
    "@@id": "{{ $articleUrl }}"
  },
  "headline": {{ \Illuminate\Support\Js::from($article['title']) }},
  "description": {{ \Illuminate\Support\Js::from($article['subtitle']) }},
  "image": {{ \Illuminate\Support\Js::from($featuredImage ?: site_logo_url()) }},
  "author": {
    "@@type": "Person",
    "name": {{ \Illuminate\Support\Js::from($article['author_name']) }}
  },
  "publisher": {
    "@@type": "Organization",
    "name": {{ \Illuminate\Support\Js::from($siteName) }},
    "logo": {
      "@@type": "ImageObject",
      "url": "{{ site_logo_url() }}"
    }
  },
  "datePublished": "{{ $article['published_iso'] }}",
  "dateModified": "{{ $article['updated_iso'] }}",
  "articleSection": {{ \Illuminate\Support\Js::from($primaryCategory) }},
  "wordCount": {{ (int) $article['word_count'] }}
}
</script>

{{-- Breadcrumb Structured Data --}}
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@@type": "ListItem",
      "position": 1,
      "name": "Beranda",
      "item": "{{ route('home') }}"
    },
    {
      "@@type": "ListItem",
      "position": 2,
      "name": "Blog",
      "item": "{{ route('blog') }}"
    },
    {
      "@@type": "ListItem",
      "position": 3,
      "name": {{ \Illuminate\Support\Js::from($article['title']) }},
      "item": "{{ $articleUrl }}"
    }
  ]
}
</script>
@endsection

@section('content')
<article id="blog-article-root" class="bg-white text-[#111827]">

    {{-- =====================================================
         1. EDITORIAL ARTICLE HEADER (Clean Light Magazine Surface)
         ===================================================== --}}
    <header class="relative border-b border-[#E2E8F0] blog-editorial-hero overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 sm:pt-12 pb-10 sm:pb-14 relative z-10">

            {{-- (1) Breadcrumb Navigation --}}
            <nav aria-label="Breadcrumb" class="mb-7">
                <ol class="flex flex-wrap items-center gap-2 text-xs font-medium text-[#64748B]">
                    <li>
                        <a href="{{ route('home') }}" class="hover:text-[#2563EB] transition-colors">Beranda</a>
                    </li>
                    <li aria-hidden="true" class="text-[#CBD5E1]">/</li>
                    <li>
                        <a href="{{ route('blog') }}" class="hover:text-[#2563EB] transition-colors">Blog</a>
                    </li>
                    @if(!empty($article['labels']))
                        <li aria-hidden="true" class="text-[#CBD5E1]">/</li>
                        <li>
                            <a href="{{ route('blog', ['category' => $primaryCategory]) }}" class="hover:text-[#2563EB] transition-colors">{{ $primaryCategory }}</a>
                        </li>
                    @endif
                    <li aria-hidden="true" class="text-[#CBD5E1]">/</li>
                    <li aria-current="page" class="text-[#111827] font-semibold truncate max-w-[240px] sm:max-w-md">{{ $article['title'] }}</li>
                </ol>
            </nav>

            <div class="max-w-4xl space-y-6">
                {{-- (2) Category Badges & Reading Metadata --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    @if(!empty($article['labels']))
                        @foreach($article['labels'] as $label)
                            <a href="{{ route('blog', ['category' => $label]) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EFF6FF] hover:bg-[#DBEAFE] border border-[#DBEAFE] text-[#2563EB] font-mono text-[11px] font-semibold uppercase tracking-wider transition-colors">
                                {{ $label }}
                            </a>
                        @endforeach
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] font-mono text-[11px] font-semibold uppercase tracking-wider">
                            Artikel
                        </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 text-xs font-mono text-[#64748B] pl-1">
                        <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <time datetime="{{ $article['published_iso'] }}">{{ $article['published_formatted'] }}</time>
                    </span>

                    <span class="text-[#CBD5E1]" aria-hidden="true">•</span>

                    <span class="inline-flex items-center gap-1.5 text-xs font-mono text-[#64748B]">
                        <i data-lucide="clock" class="w-3.5 h-3.5 text-[#0EA5E9]"></i>
                        <span>{{ $article['reading_time'] }} menit baca</span>
                    </span>
                </div>

                {{-- (3) Article Title --}}
                <h1 class="font-display text-3xl sm:text-4xl lg:text-[2.9rem] font-bold tracking-[-0.03em] text-[#111827] leading-[1.13]">
                    {{ $article['title'] }}
                </h1>

                {{-- (4) Article Subtitle / Standfirst --}}
                @if(!empty($article['subtitle']))
                    <p class="text-base sm:text-lg text-[#64748B] leading-relaxed max-w-3xl">
                        {{ $article['subtitle'] }}
                    </p>
                @endif

                {{-- (5–7) Author Bar + Compact Quick Share --}}
                <div class="pt-5 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        @if($article['author_avatar'])
                            <img src="{{ $article['author_avatar'] }}"
                                 alt="{{ $article['author_name'] }}"
                                 class="w-11 h-11 rounded-full object-cover border border-[#E2E8F0] shadow-2xs shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-full bg-[#111827] text-white flex items-center justify-center font-display font-bold text-sm shrink-0">
                                {{ $article['author_initial'] }}
                            </div>
                        @endif
                        <div>
                            <p class="text-sm font-bold text-[#111827]">{{ $article['author_name'] }}</p>
                            <p class="text-xs text-[#64748B]">Penulis · {{ $siteName }} Editorial</p>
                        </div>
                    </div>

                    <div x-data="{ copied: false }" class="flex items-center gap-2">
                        <button type="button"
                                @click="navigator.clipboard?.writeText(@js($articleUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/50 hover:text-[#2563EB] text-xs font-semibold text-[#334155] transition-colors cursor-pointer shadow-2xs">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span x-text="copied ? 'Link Tersalin!' : 'Salin Link'"></span>
                        </button>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode($articleUrl) }}&text={{ urlencode($article['title']) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Bagikan ke X"
                           class="w-9 h-9 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/50 hover:text-[#111827] flex items-center justify-center text-[#64748B] transition-colors">
                            <x-brand-icon name="x" class="w-3.5 h-3.5" />
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($articleUrl) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Bagikan ke LinkedIn"
                           class="w-9 h-9 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/50 hover:text-[#2563EB] flex items-center justify-center text-[#64748B] transition-colors">
                            <x-brand-icon name="linkedin" class="w-3.5 h-3.5" />
                        </a>
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($article['title'] . ' ' . $articleUrl) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Bagikan ke WhatsApp"
                           class="w-9 h-9 rounded-xl bg-white border border-[#E2E8F0] hover:border-emerald-300 hover:text-emerald-600 flex items-center justify-center text-emerald-600 transition-colors">
                            <x-brand-icon name="whatsapp" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- =====================================================
         2. MAIN READING AREA (Article Body + Sticky TOC Sidebar)
         ===================================================== --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">

        {{-- (8) Featured Article Image --}}
        @if($featuredImage)
            <figure class="max-w-5xl mb-10 sm:mb-12">
                <div class="rounded-3xl overflow-hidden border border-[#E2E8F0] bg-[#F8FAFC] shadow-[0_20px_50px_-30px_rgba(15,23,42,0.16)]">
                    <img src="{{ $featuredImage }}"
                         alt="{{ $article['title'] }}"
                         fetchpriority="high"
                         decoding="async"
                         class="w-full max-h-[540px] object-cover block">
                </div>
                <figcaption class="mt-3 text-xs text-[#64748B] flex items-center justify-between gap-4 px-1">
                    <span>{{ $article['title'] }}</span>
                    <span class="font-mono text-[11px] shrink-0">{{ $siteName }} Journal</span>
                </figcaption>
            </figure>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">

            {{-- LEFT / MAIN READING COLUMN (Optimal ~720px reading measure) --}}
            <div class="lg:col-span-8 min-w-0">

                {{-- Mobile & Tablet Collapsible Table of Contents --}}
                @if(!empty($toc))
                    <div x-data="{ open: false }" class="lg:hidden mb-8 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] overflow-hidden">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left cursor-pointer">
                            <span class="inline-flex items-center gap-2 text-xs font-mono font-semibold uppercase tracking-wider text-[#111827]">
                                <i data-lucide="list" class="w-4 h-4 text-[#2563EB]"></i>
                                <span>Daftar Isi ({{ count($toc) }})</span>
                            </span>
                            <i data-lucide="chevron-down" :class="open ? 'rotate-180' : ''" class="w-4 h-4 text-[#64748B] transition-transform"></i>
                        </button>
                        <nav x-show="open" x-cloak aria-label="Daftar isi artikel" class="px-5 pb-4 pt-1 border-t border-[#E2E8F0]/80">
                            <ul class="space-y-2 text-sm">
                                @foreach($toc as $heading)
                                    <li class="{{ $heading['level'] === 3 ? 'pl-4' : '' }}">
                                        <a href="#{{ $heading['id'] }}"
                                           @click="open = false"
                                           class="block py-1 text-[#64748B] hover:text-[#2563EB] transition-colors">
                                            {{ $heading['text'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                @endif

                {{-- (9) Article Content Body --}}
                <div id="editorial-article-body" class="editorial-prose max-w-[740px]">
                    {!! $processedContent !!}
                </div>

                {{-- (13) Bottom Share Article & Tags Strip --}}
                <div class="max-w-[740px] mt-12 pt-8 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    @if(!empty($article['labels']))
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-mono uppercase tracking-wider text-[#64748B] mr-1">Topik:</span>
                            @foreach($article['labels'] as $label)
                                <a href="{{ route('blog', ['category' => $label]) }}"
                                   class="px-3 py-1 rounded-full bg-[#F8FAFC] hover:bg-[#EFF6FF] border border-[#E2E8F0] hover:border-[#2563EB]/30 text-xs font-medium text-[#334155] hover:text-[#2563EB] transition-colors">
                                    #{{ $label }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-[#64748B] mr-1">Bagikan:</span>
                        <button type="button"
                                @click="navigator.clipboard?.writeText(@js($articleUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#F8FAFC] hover:bg-[#EFF6FF] border border-[#E2E8F0] hover:border-[#2563EB]/40 text-xs font-semibold text-[#111827] hover:text-[#2563EB] transition-colors cursor-pointer">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span x-text="copied ? 'Tersalin!' : 'Salin URL'"></span>
                        </button>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode($articleUrl) }}&text={{ urlencode($article['title']) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke X"
                           class="w-9 h-9 rounded-xl bg-[#F8FAFC] hover:bg-[#111827] hover:text-white border border-[#E2E8F0] flex items-center justify-center text-[#475569] transition-colors">
                            <x-brand-icon name="x" class="w-3.5 h-3.5" />
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode($articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke LinkedIn"
                           class="w-9 h-9 rounded-xl bg-[#F8FAFC] hover:bg-[#2563EB] hover:text-white border border-[#E2E8F0] flex items-center justify-center text-[#475569] transition-colors">
                            <x-brand-icon name="linkedin" class="w-3.5 h-3.5" />
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke Facebook"
                           class="w-9 h-9 rounded-xl bg-[#F8FAFC] hover:bg-[#2563EB] hover:text-white border border-[#E2E8F0] flex items-center justify-center text-[#475569] transition-colors">
                            <x-brand-icon name="facebook" class="w-3.5 h-3.5" />
                        </a>
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($article['title'] . ' ' . $articleUrl) }}"
                           target="_blank" rel="noopener noreferrer" aria-label="Bagikan ke WhatsApp"
                           class="w-9 h-9 rounded-xl bg-[#F8FAFC] hover:bg-emerald-600 hover:text-white border border-[#E2E8F0] flex items-center justify-center text-emerald-600 transition-colors">
                            <x-brand-icon name="whatsapp" class="w-4 h-4" />
                        </a>
                    </div>
                </div>

                {{-- (12) Author Information Card --}}
                <section aria-label="Tentang penulis" class="max-w-[740px] mt-10 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] p-6 sm:p-7 flex flex-col sm:flex-row items-start gap-5">
                    @if($article['author_avatar'])
                        <img src="{{ $article['author_avatar'] }}" alt="{{ $article['author_name'] }}" loading="lazy" class="w-14 h-14 rounded-2xl object-cover border border-[#E2E8F0] shrink-0">
                    @else
                        <div class="w-14 h-14 rounded-2xl bg-[#111827] text-white flex items-center justify-center font-display font-bold text-lg shrink-0">
                            {{ $article['author_initial'] }}
                        </div>
                    @endif
                    <div class="space-y-2 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-[10px] font-semibold uppercase tracking-widest text-[#2563EB]">Ditulis Oleh</span>
                        </div>
                        <h2 class="font-display text-lg font-bold text-[#111827]">{{ $article['author_name'] }}</h2>
                        <p class="text-sm text-[#64748B] leading-relaxed">
                            Tim engineering &amp; konten teknis di {{ $siteName }} yang berfokus pada pengembangan website modern, aplikasi skalabel, arsitektur kode bersih, dan optimasi SEO.
                        </p>
                        <div class="pt-1 flex flex-wrap items-center gap-4 text-xs font-semibold">
                            <a href="{{ route('blog') }}" class="text-[#2563EB] hover:text-[#1D4ED8] transition-colors">Lihat Semua Artikel &rarr;</a>
                            <a href="{{ route('pesan') }}" class="text-[#111827] hover:text-[#2563EB] transition-colors">Diskusi Proyek</a>
                        </div>
                    </div>
                </section>

                {{-- (14) Previous & Next Article Navigation --}}
                @if($prevArticle || $nextArticle)
                    <nav aria-label="Navigasi artikel sebelumnya dan berikutnya" class="max-w-[740px] mt-10 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @if($prevArticle)
                            <a href="{{ $prevArticle['url'] }}" class="group rounded-2xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/40 hover:bg-[#F8FAFC] p-5 flex flex-col justify-between gap-2 transition-all">
                                <span class="inline-flex items-center gap-1.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748B] group-hover:text-[#2563EB]">
                                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                                    <span>Artikel Sebelumnya</span>
                                </span>
                                <span class="font-display text-sm sm:text-base font-bold text-[#111827] group-hover:text-[#2563EB] transition-colors line-clamp-2">
                                    {{ $prevArticle['title'] }}
                                </span>
                            </a>
                        @else
                            <div class="hidden sm:block"></div>
                        @endif

                        @if($nextArticle)
                            <a href="{{ $nextArticle['url'] }}" class="group rounded-2xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/40 hover:bg-[#F8FAFC] p-5 flex flex-col justify-between gap-2 sm:text-right sm:items-end transition-all">
                                <span class="inline-flex items-center gap-1.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748B] group-hover:text-[#2563EB]">
                                    <span>Artikel Berikutnya</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </span>
                                <span class="font-display text-sm sm:text-base font-bold text-[#111827] group-hover:text-[#2563EB] transition-colors line-clamp-2">
                                    {{ $nextArticle['title'] }}
                                </span>
                            </a>
                        @endif
                    </nav>
                @endif

                {{-- Comments Section (Blogger Native Comments Preserved) --}}
                <section aria-label="Komentar pembaca" class="max-w-[740px] mt-12 rounded-2xl bg-white border border-[#E2E8F0] p-6 sm:p-8 space-y-6">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-4">
                        <h2 class="font-display text-xl font-bold text-[#111827] flex items-center gap-2.5">
                            <i data-lucide="message-circle" class="w-5 h-5 text-[#2563EB]"></i>
                            <span>Diskusi &amp; Komentar</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-[#64748B] font-mono text-xs">{{ count($comments) }}</span>
                        </h2>
                    </div>

                    <div class="space-y-4">
                        @forelse($comments as $comment)
                            @php
                                $cAuthor = $comment->getAuthor();
                                $cAvatar = !empty($cAuthor->getImage()) ? $cAuthor->getImage()->getUrl() : null;
                                if ($cAvatar && str_starts_with($cAvatar, '//')) {
                                    $cAvatar = 'https:' . $cAvatar;
                                }
                            @endphp
                            <div class="p-5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]/80 flex gap-4">
                                <div class="w-10 h-10 rounded-xl bg-white border border-[#E2E8F0] overflow-hidden shrink-0 flex items-center justify-center font-bold text-xs text-[#334155]">
                                    @if($cAvatar)
                                        <img src="{{ $cAvatar }}" alt="{{ $cAuthor->getDisplayName() }}" loading="lazy" class="w-full h-full object-cover">
                                    @else
                                        {{ mb_strtoupper(mb_substr($cAuthor->getDisplayName() ?? 'U', 0, 1)) }}
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                        <h3 class="text-sm font-bold text-[#111827]">
                                            @if($cAuthor->getUrl())
                                                <a href="{{ $cAuthor->getUrl() }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#2563EB]">{{ $cAuthor->getDisplayName() }}</a>
                                            @else
                                                {{ $cAuthor->getDisplayName() }}
                                            @endif
                                        </h3>
                                        <span class="font-mono text-[11px] text-[#64748B]">{{ date('d M Y, H:i', strtotime($comment->getPublished())) }}</span>
                                    </div>
                                    <div class="text-sm text-[#475569] leading-relaxed">
                                        {!! $comment->getContent() !!}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-[#64748B] py-4 text-center">Belum ada komentar. Jadilah yang pertama berbagi pandangan atau pertanyaan.</p>
                        @endforelse
                    </div>

                    @if(!empty($blogId))
                        @php
                            $bloggerCommentUrl = (method_exists($post, 'getUrl') && $post->getUrl())
                                ? $post->getUrl() . '#comments'
                                : 'https://www.blogger.com/comment/fullpage/post/' . $blogId . '/' . $article['id'];
                        @endphp
                        <div class="pt-5 border-t border-[#E2E8F0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <h3 class="text-sm font-bold text-[#111827]">Ingin Menambahkan Komentar atau Pertanyaan?</h3>
                                <p class="text-xs text-[#64748B]">Komentar baru dipublikasikan langsung melalui halaman diskusi Blogger dan otomatis tersinkronisasi ke sini.</p>
                            </div>
                            <a href="{{ $bloggerCommentUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors shrink-0">
                                <span>Tulis Komentar di Blogger</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    @endif
                </section>
            </div>

            {{-- RIGHT STICKY EDITORIAL SIDEBAR: (10) Table of Contents + Reading Progress + CTA --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-6">

                {{-- Table of Contents Card --}}
                @if(!empty($toc))
                    <div id="article-toc-card" class="hidden lg:block rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] p-6">
                        <div class="flex items-center justify-between gap-3 pb-3.5 mb-4 border-b border-[#E2E8F0]">
                            <span class="inline-flex items-center gap-2 font-mono text-[11px] font-semibold uppercase tracking-widest text-[#111827]">
                                <i data-lucide="list" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                                <span>On This Page</span>
                            </span>
                            <span id="article-read-percent" class="font-mono text-[11px] font-semibold text-[#2563EB]">0%</span>
                        </div>

                        <nav id="article-toc" aria-label="Daftar isi artikel" class="max-h-[55vh] overflow-y-auto custom-scrollbar pr-1">
                            <ul class="space-y-1 border-l border-[#E2E8F0]">
                                @foreach($toc as $heading)
                                    <li>
                                        <a href="#{{ $heading['id'] }}"
                                           data-toc-link="{{ $heading['id'] }}"
                                           class="toc-link block py-1.5 border-l-2 -ml-px border-transparent text-[13px] leading-snug text-[#64748B] hover:text-[#111827] transition-all {{ $heading['level'] === 3 ? 'pl-6 text-xs' : 'pl-3.5 font-medium' }}">
                                            {{ $heading['text'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                    </div>
                @endif

                {{-- Editorial Project Callout --}}
                <div class="rounded-2xl bg-gradient-to-br from-[#F8FAFC] to-[#EFF6FF]/65 border border-[#E2E8F0] p-6 space-y-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-[#E2E8F0] font-mono text-[10px] font-semibold uppercase tracking-wider text-[#2563EB]">
                        Andrew.DevLog Studio
                    </span>
                    <h3 class="font-display text-lg font-bold text-[#111827] leading-snug">
                        Butuh tim teknis untuk membangun proyek digital Anda?
                    </h3>
                    <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">
                        Kami membantu pengembangan website, aplikasi mobile, sistem kustom, hingga optimasi performa &amp; SEO.
                    </p>
                    <a href="{{ route('pesan') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors">
                        <span>Konsultasi Proyek</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>

                {{-- Back to Journal Link --}}
                <a href="{{ route('blog') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white hover:bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#334155] hover:text-[#2563EB] transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Andrew.DevLog Journal</span>
                </a>
            </aside>
        </div>
    </div>

    {{-- =====================================================
         3. (11) RELATED ARTICLES SECTION
         ===================================================== --}}
    @if(!empty($relatedArticles) && count($relatedArticles) > 0)
        <section aria-label="Artikel terkait" class="py-14 sm:py-18 bg-[#F8FAFC] border-t border-[#E2E8F0]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-9">
                    <div class="space-y-1.5">
                        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Bacaan Selanjutnya</p>
                        <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Artikel Terkait</h2>
                    </div>
                    <a href="{{ route('blog') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-[#2563EB] hover:text-[#1D4ED8] transition-colors">
                        <span>Lihat Semua Artikel</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
                    @foreach($relatedArticles as $rel)
                        <article class="group rounded-2xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/35 hover:-translate-y-0.5 hover:shadow-[0_18px_38px_-22px_rgba(37,99,235,0.18)] transition-all duration-300 overflow-hidden flex flex-col">
                            <a href="{{ $rel['url'] }}" class="relative block aspect-[16/10] bg-[#F8FAFC] border-b border-[#E2E8F0] overflow-hidden">
                                @if($rel['image'])
                                    <img src="{{ $rel['image'] }}" alt="{{ $rel['title'] }}" loading="lazy" decoding="async" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]">
                                @else
                                    @include('component.blog-cover-fallback', [
                                        'title' => $rel['title'],
                                        'category' => $rel['category'],
                                    ])
                                @endif
                                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-white/92 backdrop-blur-md border border-white/60 text-[#2563EB] font-mono text-[10px] font-semibold uppercase tracking-wider shadow-2xs">
                                    {{ $rel['category'] }}
                                </span>
                            </a>
                            <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-2.5">
                                    <div class="flex items-center gap-2 font-mono text-[11px] text-[#64748B]">
                                        <span>{{ $rel['published_formatted'] }}</span>
                                        <span class="text-[#CBD5E1]">•</span>
                                        <span>{{ $rel['reading_time'] }} menit baca</span>
                                    </div>
                                    <h3 class="font-display text-base sm:text-lg font-bold text-[#111827] group-hover:text-[#2563EB] transition-colors line-clamp-2 leading-snug">
                                        <a href="{{ $rel['url'] }}">{{ $rel['title'] }}</a>
                                    </h3>
                                    <p class="text-sm text-[#64748B] line-clamp-2 leading-relaxed">{{ $rel['excerpt'] }}</p>
                                </div>
                                <div class="pt-3 border-t border-[#F1F5F9] flex items-center justify-between text-xs">
                                    <span class="font-medium text-[#64748B] truncate">{{ $rel['author_name'] }}</span>
                                    <a href="{{ $rel['url'] }}" class="font-semibold text-[#111827] group-hover:text-[#2563EB] transition-colors shrink-0">Baca &rarr;</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</article>
@endsection
