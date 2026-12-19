@extends('layouts.app')

@section('title', (setting('site_name') ?: 'Andrew.DevLog') . ' — Creative Technology Studio, Web & App Development')
@section('meta_description', setting('site_description') ?: setting('meta_description') ?: 'Kami membantu bisnis dan individu membangun website, aplikasi, dan solusi digital dengan teknologi modern, desain berkualitas, serta performa yang optimal.')

@section('head')
<link rel="preload"
      as="image"
      type="image/webp"
      imagesrcset="{{ asset('assets/image/optimized/hero-background-640.webp') }} 640w, {{ asset('assets/image/optimized/hero-background-1024.webp') }} 1024w"
      imagesizes="100vw"
      fetchpriority="high">
<link rel="preload"
      as="image"
      type="image/webp"
      imagesrcset="{{ asset('assets/image/optimized/hero-laptop-3d-480.webp') }} 480w, {{ asset('assets/image/optimized/hero-laptop-3d-640.webp') }} 640w, {{ asset('assets/image/optimized/hero-laptop-3d-768.webp') }} 768w, {{ asset('assets/image/optimized/hero-laptop-3d-1152.webp') }} 1152w"
      imagesizes="(max-width: 639px) 350px, (max-width: 1023px) 465px, 600px"
      fetchpriority="high">
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "ProfessionalService",
  "name": "{{ setting('site_name', 'Andrew.DevLog') }}",
  "image": "{{ site_logo_url() }}",
  "@@id": "{{ url('/') }}",
  "url": "{{ url('/') }}",
  "telephone": "{{ whatsapp_number() }}",
  "email": "{{ site_email() }}",
  "address": {
    "@@type": "PostalAddress",
    "streetAddress": "{{ setting('contact_address', 'Surabaya') }}",
    "addressLocality": "Surabaya",
    "addressRegion": "Jawa Timur",
    "postalCode": "60000",
    "addressCountry": "ID"
  },
  "sameAs": [
    "{{ setting('social_instagram', '') }}",
    "{{ setting('social_github', '') }}",
    "{{ setting('social_linkedin', '') }}"
  ],
  "priceRange": "$$",
  "description": "{{ setting('site_description', setting('meta_description', 'Andrew.DevLog melayani jasa pembuatan website profesional, aplikasi web & mobile, software development, UI/UX design, dan optimasi SEO.')) }}"
}
</script>
@endsection

@section('content')
@php
    $partnersList = $partners->isNotEmpty() ? $partners : collect([
        (object)['name' => 'Midtrans', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Duitku', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'iPaymu', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Firebase', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Vercel', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'GitHub', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Hostinger', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'RajaOngkir', 'logo' => null, 'logo_url' => null, 'url' => null],
    ]);

    $techList = $techs->isNotEmpty() ? $techs : collect([
        (object)['name' => 'Flutter', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Laravel', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Next.js', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'React', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Node.js', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'PHP', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'JavaScript', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'MySQL', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Tailwind CSS', 'logo' => null, 'logo_url' => null, 'url' => null],
    ]);

    $studioHighlights = [
        [
            'icon' => 'layers',
            'title' => 'Arsitektur Modern',
            'desc' => 'Clean, scalable, dan mudah dikembangkan.',
        ],
        [
            'icon' => 'smartphone',
            'title' => 'Mobile-First Experience',
            'desc' => 'Tampilan optimal di semua perangkat.',
        ],
        [
            'icon' => 'rocket',
            'title' => 'Development & Deployment',
            'desc' => 'Dari pengembangan hingga siap digunakan.',
        ],
        [
            'icon' => 'headphones',
            'title' => 'Revisi & Support',
            'desc' => 'Dukungan penuh dan revisi sesuai kebutuhan.',
        ],
    ];

    $servicesList = [
        [
            'icon' => 'monitor',
            'title' => 'Website Development',
            'desc' => 'Pembuatan website profesional, cepat, dan responsif untuk bisnis maupun personal.',
            'url' => route('harga'),
            'tag' => 'Web',
        ],
        [
            'icon' => 'smartphone',
            'title' => 'Mobile Application',
            'desc' => 'Pengembangan aplikasi Android dan cross-platform (Flutter) dengan UX mulus.',
            'url' => route('harga'),
            'tag' => 'Mobile',
        ],
        [
            'icon' => 'layers',
            'title' => 'Software Development',
            'desc' => 'Solusi sistem informasi dan software kustom sesuai kebutuhan bisnis atau institusi.',
            'url' => route('pesan'),
            'tag' => 'System',
        ],
        [
            'icon' => 'pen-tool',
            'title' => 'UI/UX Design',
            'desc' => 'Desain antarmuka modern, intuitif, dan user-friendly siap implementasi.',
            'url' => route('portfolio'),
            'tag' => 'Design',
        ],
        [
            'icon' => 'terminal',
            'title' => 'Coding Assistance',
            'desc' => 'Pendampingan pengerjaan tugas koding, API, dan debugging tepat deadline.',
            'url' => route('joki'),
            'tag' => 'Coding',
        ],
        [
            'icon' => 'trending-up',
            'title' => 'SEO Optimization',
            'desc' => 'Optimasi performa Core Web Vitals, struktur semantic, dan visibilitas pencarian.',
            'url' => route('templates'),
            'tag' => 'Growth',
        ],
    ];

    $workflowSteps = [
        [
            'num' => '01',
            'icon' => 'message-circle',
            'tag' => 'Konsultasi Awal',
            'title' => 'Diskusi Kebutuhan & Scope',
            'desc' => 'Ceritakan tujuan website, aplikasi, atau kebutuhan teknis Anda. Kami petakan fitur, arsitektur, dan estimasi waktu secara transparan.',
            'meta' => 'Gratis konsultasi teknis via WhatsApp / Form',
        ],
        [
            'num' => '02',
            'icon' => 'file-text',
            'tag' => 'Desain & Eksekusi',
            'title' => 'Pengembangan Terukur & Berkala',
            'desc' => 'Tim membangun antarmuka UI/UX dan kode modular dengan update progres berkala agar hasil tepat sesuai ekspektasi.',
            'meta' => 'Milestone jelas & arsitektur bersih',
        ],
        [
            'num' => '03',
            'icon' => 'rocket',
            'tag' => 'Serah Terima',
            'title' => 'Review, Demo & Deployment',
            'desc' => 'Anda menguji hasil melalui demo langsung. Setelah final, seluruh source code, panduan instalasi, dan deployment kami serahkan.',
            'meta' => 'Termasuk garansi revisi & pendampingan',
        ],
    ];

    $featuredHeroProject = $portfolios->first();
    $otherProjects = $portfolios->slice(1);
    $projectTotalCount = $portfolioCount ?? $portfolios->count();
@endphp

<!-- 1. HERO SECTION — EXACT ATTACHED BACKGROUND + EDITORIAL + 3D SHOWCASE -->
<section id="hero-section"
         class="relative hero-exact-bg has-hero-bg-img overflow-hidden min-h-[600px] lg:min-h-[680px]">
    <!-- Discoverable High-Priority LCP Background Layer -->
    <picture aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 block">
        <source type="image/webp"
                srcset="{{ asset('assets/image/optimized/hero-background-640.webp') }} 640w, {{ asset('assets/image/optimized/hero-background-1024.webp') }} 1024w"
                sizes="100vw">
        <img src="{{ asset('assets/image/hero-background.jpg') }}"
             alt=""
             width="1024"
             height="576"
             fetchpriority="high"
             decoding="sync"
             class="w-full h-full object-cover object-[64%_top] sm:object-[60%_top] lg:object-top select-none" />
    </picture>

    <!-- Subtle Readability Scrim (protects dark typography on left & mobile without altering blue waves on right) -->
    <div aria-hidden="true" class="absolute inset-0 pointer-events-none z-0 bg-gradient-to-b from-white/70 via-white/45 to-white/95 lg:bg-[radial-gradient(ellipse_50%_68%_at_23%_46%,rgba(255,255,255,0.82)_0%,rgba(255,255,255,0.44)_56%,transparent_100%)]"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 lg:pt-16 pb-10 sm:pb-14 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-6 items-center">

            <!-- LEFT SIDE: Editorial Typography & CTAs -->
            <div class="lg:col-span-6 space-y-6 lg:pr-4">
                <!-- Small Studio Identity Badge -->
                <div data-hero-badge class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/90 border border-[#E5E7EB] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#2563EB]"></span>
                    </span>
                    <span class="text-xs font-semibold tracking-tight text-[#111111]">
                        Creative Technology Studio
                    </span>
                </div>

                <!-- Staggered Editorial Headline (Crisp 3-line Studio Lockup) -->
                <h1 class="font-display text-[2.35rem] sm:text-5xl lg:text-[2.95rem] xl:text-[3.25rem] font-bold tracking-[-0.03em] text-[#111111] leading-[1.09]">
                    <span data-hero-line class="block">We Build Digital</span>
                    <span data-hero-line class="block">
                        <span class="hero-highlight-word">Experiences</span>
                        <span>That</span>
                    </span>
                    <span data-hero-line class="block lg:whitespace-nowrap">Move Businesses Forward.</span>
                </h1>

                <!-- Persuasive Subheadline -->
                <p data-hero-enter class="text-[15px] sm:text-[17px] text-[#525252] leading-relaxed max-w-[530px]">
                    Kami membantu bisnis dan individu membangun website, aplikasi, dan solusi digital dengan teknologi modern, desain berkualitas, serta performa yang optimal.
                </p>

                <!-- Primary & Secondary CTAs -->
                <div data-hero-enter class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                    <a href="{{ route('pesan') }}"
                       data-magnetic
                       class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-[#080B12] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-[0_10px_28px_-10px_rgba(8,11,18,0.5)] hover:shadow-[0_14px_30px_-10px_rgba(37,99,235,0.55)]">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('portfolio') }}"
                       data-magnetic
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-[#F8FAFC] border border-[#E5E7EB] hover:border-zinc-300 text-[#111111] text-sm font-semibold transition-all shadow-2xs">
                        <span>Jelajahi Portfolio</span>
                        <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#737373]"></i>
                    </a>
                </div>

                <!-- Compact Core Service Labels -->
                <div data-hero-enter class="flex flex-wrap items-center gap-2 pt-2">
                    <a href="{{ route('harga') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/90 border border-[#E5E7EB] hover:border-[#2563EB]/40 text-xs font-medium text-[#111111] shadow-2xs transition-colors">
                        <i data-lucide="code" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span>Web Development</span>
                    </a>
                    <a href="{{ route('harga') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/90 border border-[#E5E7EB] hover:border-[#2563EB]/40 text-xs font-medium text-[#111111] shadow-2xs transition-colors">
                        <i data-lucide="smartphone" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span>Mobile Apps</span>
                    </a>
                    <a href="{{ route('joki') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/90 border border-[#E5E7EB] hover:border-[#2563EB]/40 text-xs font-medium text-[#111111] shadow-2xs transition-colors">
                        <i data-lucide="layers" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span>Software</span>
                    </a>
                    <a href="{{ route('templates') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/90 border border-[#E5E7EB] hover:border-[#2563EB]/40 text-xs font-medium text-[#111111] shadow-2xs transition-colors">
                        <i data-lucide="trending-up" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span>SEO</span>
                    </a>
                </div>
            </div>

            <!-- RIGHT SIDE: Layered 3D Hero Visual (Transparent Digital Globe + Floating 3D Laptop) -->
            <div class="lg:col-span-6 relative">
                @include('component.hero-visual')
            </div>
        </div>

        <!-- 2. STUDIO HIGHLIGHTS HORIZONTAL RIBBON -->
        <div data-reveal
             class="mt-6 lg:mt-4 rounded-2xl bg-white/95 backdrop-blur-md border border-[#E5E7EB] shadow-[0_14px_40px_-20px_rgba(15,23,42,0.1)]">
            <div data-stagger-group class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-[#E5E7EB]">
                @foreach($studioHighlights as $item)
                    <div data-stagger-item class="p-5 sm:px-6 sm:py-5 flex items-start gap-3.5 hover:bg-[#F8FAFC]/80 transition-colors first:rounded-t-2xl sm:first:rounded-l-2xl sm:first:rounded-tr-none last:rounded-b-2xl sm:last:rounded-r-2xl sm:last:rounded-bl-none">
                        <div class="w-9 h-9 rounded-xl bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="{{ $item['icon'] }}" class="w-4.5 h-4.5"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-display text-[15px] font-bold text-[#111111] tracking-tight">{{ $item['title'] }}</h2>
                            <p class="text-xs text-[#737373] leading-relaxed mt-1">{{ $item['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- 3. TRUSTED TECHNOLOGY & PARTNERS (2 ROWS: MITRA & TEKNOLOGI) -->
<section id="teknologi" class="relative bg-white border-y border-[#E5E7EB] py-11 overflow-hidden">
    <!-- Subtle Floating Programming Symbols in Parallax -->
    <div aria-hidden="true" data-parallax="-14" class="hidden lg:flex items-center justify-between max-w-7xl mx-auto px-8 absolute inset-0 pointer-events-none font-mono text-xs text-zinc-300/60">
        <span class="-translate-y-8">&lt;architecture /&gt;</span>
        <span class="translate-y-7">{ deploy: "production" }</span>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7 relative z-10">
        <!-- Row 1: Partners / Ecosystem -->
        <div class="flex flex-col md:flex-row md:items-center gap-4 md:gap-8">
            <div class="shrink-0 md:w-44">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-500">Ekosistem</p>
                <p class="text-sm font-bold text-zinc-900">Mitra &amp; Integrasi</p>
            </div>
            <div class="flex-1 marquee-viewport">
                <div class="marquee-track animate-[marquee_38s_linear_infinite] items-center gap-10">
                    @foreach($partnersList as $partner)
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($partner->logo) && !empty($partner->logo_url))
                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" width="88" height="20" loading="lazy" decoding="async" class="h-5 w-auto max-w-[88px] object-contain">
                            @else
                                @include('component.tech-mark', ['name' => $partner->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $partner->name }}</span>
                        </div>
                    @endforeach
                    @foreach($partnersList as $partner)
                        <div aria-hidden="true" class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($partner->logo) && !empty($partner->logo_url))
                                <img src="{{ $partner->logo_url }}" alt="" width="88" height="20" loading="lazy" decoding="async" class="h-5 w-auto max-w-[88px] object-contain">
                            @else
                                @include('component.tech-mark', ['name' => $partner->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $partner->name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="h-px bg-zinc-100"></div>

        <!-- Row 2: Core Tech Stack -->
        <div class="flex flex-col md:flex-row md:items-center gap-4 md:gap-8">
            <div class="shrink-0 md:w-44">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-500">Teknologi</p>
                <p class="text-sm font-bold text-zinc-900">Tech Stack Modern</p>
            </div>
            <div class="flex-1 marquee-viewport">
                <div class="marquee-track animate-[marquee-reverse_42s_linear_infinite] items-center gap-10">
                    @foreach($techList as $tech)
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($tech->logo) && !empty($tech->logo_url))
                                <img src="{{ $tech->logo_url }}" alt="{{ $tech->name }}" width="88" height="20" loading="lazy" decoding="async" class="h-5 w-auto max-w-[88px] object-contain">
                            @else
                                @include('component.tech-mark', ['name' => $tech->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $tech->name }}</span>
                        </div>
                    @endforeach
                    @foreach($techList as $tech)
                        <div aria-hidden="true" class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($tech->logo) && !empty($tech->logo_url))
                                <img src="{{ $tech->logo_url }}" alt="" width="88" height="20" loading="lazy" decoding="async" class="h-5 w-auto max-w-[88px] object-contain">
                            @else
                                @include('component.tech-mark', ['name' => $tech->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $tech->name }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. SERVICES PREVIEW (MODERN EDITORIAL LAYOUT) -->
<section id="layanan" class="py-16 sm:py-24 bg-white border-b border-[#E5E7EB]" x-data="{ scrollRail(dir) { this.$refs.servicesTrack.scrollBy({ left: dir * 320, behavior: 'smooth' }); } }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Split Editorial Header -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-11" data-reveal>
            <div class="max-w-xl space-y-2.5">
                <div class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2563EB]">
                    <span class="w-6 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Layanan Kami</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111111] leading-[1.15]">
                    Solusi Digital untuk Berbagai <span class="text-[#2563EB]">Kebutuhan.</span>
                </h2>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-5 lg:max-w-md">
                <p class="text-sm text-[#737373] leading-relaxed">
                    Beragam layanan pengembangan digital yang siap membantu bisnis, proyek, maupun kebutuhan akademik Anda.
                </p>
                <div class="hidden sm:flex items-center gap-2 shrink-0">
                    <button type="button"
                            @click="scrollRail(-1)"
                            aria-label="Geser layanan sebelumnya"
                            class="w-10 h-10 rounded-full border border-[#E5E7EB] bg-white hover:border-[#2563EB] hover:text-[#2563EB] text-[#737373] flex items-center justify-center transition-colors cursor-pointer">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    </button>
                    <button type="button"
                            @click="scrollRail(1)"
                            aria-label="Geser layanan berikutnya"
                            class="w-10 h-10 rounded-full border border-[#E5E7EB] bg-white hover:border-[#2563EB] hover:text-[#2563EB] text-[#737373] flex items-center justify-center transition-colors cursor-pointer">
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Horizontal Editorial Service Rail (4 visible on desktop, smooth scroll to 6) -->
        <div x-ref="servicesTrack"
             data-stagger-group
             class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:overflow-x-auto lg:snap-x lg:snap-mandatory gap-5 pb-2 no-scrollbar">
            @foreach($servicesList as $svc)
                <a href="{{ $svc['url'] }}"
                   data-stagger-item
                   data-tilt
                   data-tilt-max="4"
                   class="lg:w-[295px] xl:w-[300px] lg:shrink-0 lg:snap-start group rounded-2xl bg-[#F8FAFC] hover:bg-white border border-[#E5E7EB] hover:border-[#2563EB]/40 p-6 flex flex-col justify-between gap-6 transition-all duration-250 hover:shadow-[0_18px_40px_-20px_rgba(37,99,235,0.2)]">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center shrink-0 group-hover:bg-[#2563EB] group-hover:text-white transition-colors">
                            <i data-lucide="{{ $svc['icon'] }}" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-display text-base font-bold text-[#111111] tracking-tight group-hover:text-[#2563EB] transition-colors">
                                {{ $svc['title'] }}
                            </h3>
                            <p class="text-xs text-[#737373] leading-relaxed mt-1.5">
                                {{ $svc['desc'] }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-[#E5E7EB]/80">
                        <span class="font-mono text-[11px] font-medium text-[#737373]">{{ $svc['tag'] }}</span>
                        <span class="w-8 h-8 rounded-full bg-white border border-[#E5E7EB] group-hover:border-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white text-[#737373] flex items-center justify-center transition-all">
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<!-- 5. PORTFOLIO PREVIEW (LARGE SHOWCASE + 3D TILT GRID) -->
<section id="portofolio"
         class="py-18 sm:py-24 bg-[#F8FAFC] border-b border-[#E5E7EB]"
         x-data="{ activeProject: null }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12" data-reveal>
            <div class="max-w-2xl space-y-2.5">
                <div class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2563EB]">
                    <span class="w-6 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Portfolio Pilihan</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111111]">
                    Karya digital yang dirancang untuk <span class="text-[#2563EB]">hasil nyata.</span>
                </h2>
                <p class="text-sm sm:text-base text-[#737373]">
                    Eksplorasi aplikasi web, dashboard bisnis, dan sistem digital yang telah kami bangun.
                </p>
            </div>
            <a href="{{ route('portfolio') }}"
               data-magnetic
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-[#E5E7EB] hover:border-[#2563EB] hover:text-[#2563EB] text-sm font-semibold text-[#111111] transition-colors shrink-0 w-fit shadow-2xs">
                <span>Semua Portofolio</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>

        @if($featuredHeroProject)
            @php
                $heroCategory = $featuredHeroProject->normalized_category;
                $heroDetailUrl = !empty($featuredHeroProject->slug) ? route('portfolio.show', $featuredHeroProject->slug) : route('portfolio');
            @endphp

            <!-- Large Featured Project Showcase -->
            <article data-reveal
                     data-tilt
                     data-tilt-max="3"
                     data-cursor="Detail"
                     class="mb-7 rounded-3xl bg-white border border-[#E5E7EB] overflow-hidden shadow-[0_14px_40px_-24px_rgba(15,23,42,0.12)] group">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <a href="{{ $heroDetailUrl }}" class="lg:col-span-7 relative block aspect-[16/10] lg:aspect-auto min-h-[260px] bg-[#F8FAFC] border-b lg:border-b-0 lg:border-r border-[#E5E7EB] overflow-hidden">
                        @if($featuredHeroProject->image_url)
                            <img src="{{ $featuredHeroProject->image_url }}"
                                 alt="{{ $featuredHeroProject->title }}"
                                 width="800"
                                 height="500"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                        @else
                            @include('component.project-preview', [
                                'title' => $featuredHeroProject->title,
                                'category' => $heroCategory,
                                'slug' => $featuredHeroProject->slug ?: $featuredHeroProject->title,
                            ])
                        @endif
                    </a>

                    <div class="lg:col-span-5 p-7 sm:p-9 flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] font-mono text-[11px] font-semibold">
                                        {{ $heroCategory }}
                                    </span>
                                    <span class="px-2 py-1 rounded-md bg-[#080B12] text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                        Featured
                                    </span>
                                </div>
                                @if($featuredHeroProject->completion_date)
                                    <span class="font-mono text-xs text-[#737373]">{{ $featuredHeroProject->completion_date }}</span>
                                @elseif($featuredHeroProject->created_at)
                                    <span class="font-mono text-xs text-[#737373]">{{ $featuredHeroProject->created_at->format('M Y') }}</span>
                                @endif
                            </div>

                            <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111111] tracking-tight group-hover:text-[#2563EB] transition-colors">
                                <a href="{{ $heroDetailUrl }}">{{ $featuredHeroProject->title }}</a>
                            </h3>
                            <p class="text-sm sm:text-base text-[#737373] leading-relaxed">
                                {{ $featuredHeroProject->summary }}
                            </p>
                        </div>

                        <div class="pt-5 border-t border-[#E5E7EB] flex flex-wrap items-center justify-between gap-3">
                            <a href="{{ $heroDetailUrl }}"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#080B12] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors">
                                <span>Lihat Detail Proyek</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>

                            @if($featuredHeroProject->resolved_link)
                                <a href="{{ $featuredHeroProject->resolved_link }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline">
                                    <span>Kunjungi Live Site</span>
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                            @elseif($featuredHeroProject->resolved_figma_url)
                                <a href="{{ $featuredHeroProject->resolved_figma_url }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline">
                                    <span>Prototipe Figma</span>
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                            @else
                                <a href="{{ route('pesan', ['package' => 'Proyek Serupa: ' . $featuredHeroProject->title]) }}"
                                   class="inline-flex items-center gap-1 text-xs font-semibold text-[#737373] hover:text-[#111111] transition-colors">
                                    <span>Pesan Proyek Serupa</span>
                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </article>

            <!-- Remaining Interactive 3D Tilt Project Cards -->
            @if($otherProjects->isNotEmpty())
                <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($otherProjects as $portfolio)
                        @php
                            $cardCategory = $portfolio->normalized_category;
                            $cardDetailUrl = !empty($portfolio->slug) ? route('portfolio.show', $portfolio->slug) : route('portfolio');
                        @endphp
                        <article data-stagger-item
                                 data-tilt
                                 data-tilt-max="4.5"
                                 data-cursor="Detail"
                                 class="rounded-2xl bg-white border border-[#E5E7EB] hover:border-[#2563EB]/35 overflow-hidden flex flex-col group shadow-2xs hover:shadow-[0_18px_40px_-24px_rgba(37,99,235,0.25)] transition-all">
                            <a href="{{ $cardDetailUrl }}" class="relative block aspect-[16/10] bg-[#F8FAFC] border-b border-[#E5E7EB] overflow-hidden">
                                @if($portfolio->image_url)
                                    <img src="{{ $portfolio->image_url }}"
                                         alt="{{ $portfolio->title }}"
                                         width="640"
                                         height="400"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                @else
                                    @include('component.project-preview', [
                                        'title' => $portfolio->title,
                                        'category' => $cardCategory,
                                        'slug' => $portfolio->slug ?: $portfolio->title,
                                    ])
                                @endif
                            </a>

                            <div class="p-6 flex-1 flex flex-col">
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-1 rounded-md bg-[#EFF6FF] text-[#2563EB] font-mono text-[11px] font-medium">
                                            {{ $cardCategory }}
                                        </span>
                                        @if($portfolio->is_featured)
                                            <span class="px-2 py-1 rounded-md bg-[#080B12] text-white font-mono text-[10px] font-medium uppercase tracking-wider">
                                                Featured
                                            </span>
                                        @endif
                                    </div>
                                    @if($portfolio->completion_date)
                                        <span class="font-mono text-[11px] text-[#737373]">{{ $portfolio->completion_date }}</span>
                                    @elseif($portfolio->created_at)
                                        <span class="font-mono text-[11px] text-[#737373]">{{ $portfolio->created_at->format('M Y') }}</span>
                                    @endif
                                </div>

                                <h3 class="font-display text-lg font-bold text-[#111111] tracking-tight mb-2 group-hover:text-[#2563EB] transition-colors">
                                    <a href="{{ $cardDetailUrl }}">{{ $portfolio->title }}</a>
                                </h3>
                                <p class="text-sm text-[#737373] line-clamp-2 mb-5 flex-1">
                                    {{ $portfolio->summary }}
                                </p>

                                <div class="pt-4 border-t border-[#E5E7EB] flex items-center justify-between gap-3">
                                    <a href="{{ $cardDetailUrl }}"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#111111] hover:text-[#2563EB] transition-colors">
                                        <span>Detail Proyek</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>

                                    @if($portfolio->resolved_link)
                                        <a href="{{ $portfolio->resolved_link }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline">
                                            <span>Live Site</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @elseif($portfolio->resolved_figma_url)
                                        <a href="{{ $portfolio->resolved_figma_url }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline">
                                            <span>Figma</span>
                                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('pesan', ['package' => 'Proyek Serupa: ' . $portfolio->title]) }}"
                                           class="inline-flex items-center gap-1 text-xs font-medium text-[#737373] hover:text-[#111111] transition-colors">
                                            <span>Buat Serupa</span>
                                            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @else
            <div class="rounded-2xl bg-white border border-[#E5E7EB] p-12 text-center">
                <p class="text-sm font-semibold text-[#111111] mb-2">Portofolio Sedang Diperbarui</p>
                <p class="text-sm text-[#737373] mb-6">Lihat katalog template kami atau hubungi langsung untuk melihat studi kasus terbaru.</p>
                <a href="{{ route('templates') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#080B12] text-white text-sm font-semibold hover:bg-[#2563EB] transition-colors">
                    <span>Lihat Katalog Template</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        @endif
    </div>

    <!-- Portfolio Detail Modal -->
    <template x-teleport="body">
        <div x-show="activeProject"
             x-cloak
             @keydown.escape.window="activeProject = null"
             @click.self="activeProject = null"
             class="fixed inset-0 z-[105] bg-[#080B12]/55 backdrop-blur-xs flex items-center justify-center p-4">
            <div x-show="activeProject"
                 x-transition
                 class="bg-white border border-[#E5E7EB] rounded-2xl max-w-xl w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-[#E5E7EB] flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]" x-text="activeProject?.category"></p>
                        <h3 class="font-display text-lg font-bold text-[#111111] truncate" x-text="activeProject?.title"></h3>
                    </div>
                    <button type="button" @click="activeProject = null" aria-label="Tutup detail proyek" class="w-8 h-8 rounded-lg border border-[#E5E7EB] flex items-center justify-center text-[#737373] hover:text-[#111111] cursor-pointer shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="p-6 space-y-5">
                    <template x-if="activeProject?.image_url">
                        <div class="aspect-video rounded-xl overflow-hidden border border-[#E5E7EB] bg-[#F8FAFC]">
                            <img :src="activeProject.image_url" :alt="activeProject.title" class="w-full h-full object-cover">
                        </div>
                    </template>
                    <p class="text-sm text-[#737373] leading-relaxed" x-text="activeProject?.description"></p>
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[#E5E7EB]">
                        <span class="font-mono text-xs text-[#737373]" x-text="activeProject?.date"></span>
                        <div class="flex items-center gap-3">
                            <template x-if="activeProject?.link">
                                <a :href="activeProject.link" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#080B12] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors">
                                    <span>Buka Live Website</span>
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                            </template>
                            <a :href="'{{ route('pesan') }}?package=' + encodeURIComponent('Proyek Serupa: ' + (activeProject?.title || ''))"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#E5E7EB] hover:bg-[#F8FAFC] text-[#111111] text-xs font-semibold transition-colors">
                                <span>Pesan Proyek Serupa</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</section>

<!-- 6. WORKFLOW / PROSES KERJA -->
<section id="proses" class="relative py-18 sm:py-24 bg-white border-b border-[#E5E7EB] overflow-hidden">
    <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-45"></canvas>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-12" data-reveal>
            <div class="max-w-2xl space-y-2.5">
                <div class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2563EB]">
                    <span class="w-6 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Alur Pengerjaan</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111111]">
                    Proses terstruktur, transparan dari awal hingga rilis.
                </h2>
            </div>
            <p class="text-sm sm:text-base text-[#737373] max-w-md">
                Mulai dari diskusi kebutuhan hingga demo dan serah terima source code — tanpa proses berbelit.
            </p>
        </div>

        <!-- Connected Motion Pipeline SVG (Desktop) -->
        <div class="hidden md:block mb-5 px-6" aria-hidden="true">
            <svg viewBox="0 0 900 44" fill="none" class="w-full h-10 overflow-visible">
                <defs>
                    <linearGradient id="workflow-grad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#2563EB" />
                        <stop offset="50%" stop-color="#38BDF8" />
                        <stop offset="100%" stop-color="#2563EB" />
                    </linearGradient>
                </defs>
                <path d="M 150 22 C 260 4, 340 40, 450 22 C 560 4, 640 40, 750 22" stroke="#E5E7EB" stroke-width="2" stroke-dasharray="5 5" />
                <path id="workflow-beam-path" d="M 150 22 C 260 4, 340 40, 450 22 C 560 4, 640 40, 750 22" stroke="url(#workflow-grad)" stroke-width="2.5" stroke-linecap="round" />
                <circle cx="150" cy="22" r="6" fill="#FFFFFF" stroke="#2563EB" stroke-width="2.5" />
                <circle cx="450" cy="22" r="6" fill="#FFFFFF" stroke="#38BDF8" stroke-width="2.5" />
                <circle cx="750" cy="22" r="6" fill="#FFFFFF" stroke="#2563EB" stroke-width="2.5" />
            </svg>
        </div>

        <div data-stagger-group class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($workflowSteps as $step)
                <div data-stagger-item
                     data-tilt
                     data-tilt-max="3.5"
                     class="rounded-2xl bg-[#F8FAFC] hover:bg-white border border-[#E5E7EB] hover:border-[#2563EB]/35 p-7 flex flex-col justify-between transition-all shadow-2xs hover:shadow-[0_16px_38px_-22px_rgba(37,99,235,0.2)]">
                    <div>
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center">
                                <i data-lucide="{{ $step['icon'] }}" class="w-5 h-5"></i>
                            </div>
                            <span class="font-mono text-xs font-semibold text-[#737373] bg-white border border-[#E5E7EB] rounded-md px-2.5 py-1">
                                STEP {{ $step['num'] }}
                            </span>
                        </div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB] mb-2">{{ $step['tag'] }}</p>
                        <h3 class="font-display text-xl font-bold text-[#111111] tracking-tight mb-3">{{ $step['title'] }}</h3>
                        <p class="text-sm text-[#737373] leading-relaxed">{{ $step['desc'] }}</p>
                    </div>

                    <div class="mt-7 pt-4 border-t border-[#E5E7EB] flex items-center gap-2 text-xs font-medium text-[#111111]">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB] shrink-0"></i>
                        <span>{{ $step['meta'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 7. PRICING SECTION -->
<section id="harga" class="py-18 sm:py-24 bg-[#F8FAFC] border-b border-[#E5E7EB]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12" data-reveal>
            <div class="max-w-2xl space-y-2.5">
                <div class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2563EB]">
                    <span class="w-6 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Investasi Transparan</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111111]">
                    Paket harga jelas sesuai skala kebutuhan Anda.
                </h2>
                <p class="text-sm sm:text-base text-[#737373]">
                    Mulai dari landing page ringkas, sistem bisnis terintegrasi, hingga pengembangan aplikasi kustom.
                </p>
            </div>
            <a href="{{ route('harga') }}"
               data-magnetic
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-[#E5E7EB] hover:border-[#2563EB] hover:text-[#2563EB] text-sm font-semibold text-[#111111] transition-colors shrink-0 w-fit shadow-2xs">
                <span>Semua Kategori Harga</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>

        <div data-stagger-group class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
            @forelse($prices as $price)
                @php
                    $isPopular = (bool) $price->is_popular;
                @endphp
                <div data-stagger-item
                     data-tilt
                     data-tilt-max="4"
                     class="rounded-2xl p-7 sm:p-8 flex flex-col justify-between transition-all {{ $isPopular ? 'tilt-dark studio-animated-border bg-[#080B12] text-white border border-zinc-800 shadow-[0_24px_60px_-24px_rgba(8,11,18,0.45)]' : 'bg-white text-[#111111] border border-[#E5E7EB] hover:border-zinc-300 shadow-2xs' }}">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <span class="font-mono text-xs font-semibold uppercase tracking-widest {{ $isPopular ? 'text-[#60A5FA]' : 'text-[#737373]' }}">
                                {{ $price->display_name }}
                            </span>
                            @if($isPopular)
                                <span class="px-2.5 py-1 rounded-full bg-[#2563EB] text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                    {{ $price->badge ?: 'Populer' }}
                                </span>
                            @elseif($price->badge)
                                <span class="px-2.5 py-1 rounded-full bg-[#F8FAFC] border border-[#E5E7EB] text-[#737373] font-mono text-[10px] font-semibold uppercase tracking-wider">
                                    {{ $price->badge }}
                                </span>
                            @endif
                        </div>

                        @if($price->subtitle)
                            <p class="text-sm {{ $isPopular ? 'text-zinc-400' : 'text-[#737373]' }} mb-4">{{ $price->subtitle }}</p>
                        @endif

                        <div class="mb-7 pb-7 border-b {{ $isPopular ? 'border-zinc-800' : 'border-[#E5E7EB]' }}">
                            <p class="font-mono text-[11px] uppercase tracking-wider {{ $isPopular ? 'text-zinc-400' : 'text-[#737373]' }} mb-1">Mulai dari</p>
                            <div class="font-display text-3xl sm:text-4xl font-bold tracking-tight tabular-nums">
                                Rp {{ number_format((float) $price->price, 0, ',', '.') }}
                            </div>
                        </div>

                        <ul class="space-y-3 mb-8">
                            @if(is_array($price->features))
                                @foreach($price->features as $feature)
                                    @php $cleanFeature = trim((string) $feature); @endphp
                                    @if($cleanFeature !== '' && !preg_match('/^[-–—•*\s]+$/u', $cleanFeature))
                                        <li class="flex items-start gap-2.5 text-sm {{ $isPopular ? 'text-zinc-300' : 'text-[#737373]' }}">
                                            <i data-lucide="check" class="w-4 h-4 {{ $isPopular ? 'text-[#60A5FA]' : 'text-[#2563EB]' }} shrink-0 mt-0.5"></i>
                                            <span>{{ $cleanFeature }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <a href="{{ $price->resolved_link }}"
                       data-magnetic
                       class="inline-flex items-center justify-center gap-2 w-full py-3.5 px-5 rounded-xl text-sm font-semibold transition-colors {{ $isPopular ? 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white' : 'bg-[#080B12] hover:bg-[#2563EB] text-white' }}">
                        <span>{{ $price->button_text ?: ($isPopular ? 'Mulai Konsultasi' : 'Pilih Paket Ini') }}</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @empty
                <div class="col-span-full rounded-2xl bg-white border border-[#E5E7EB] p-10 text-center">
                    <p class="text-sm font-semibold text-[#111111] mb-2">Paket Layanan Tersedia via Konsultasi</p>
                    <p class="text-sm text-[#737373] mb-5">Jelajahi kategori layanan atau kirim kebutuhan kustom Anda untuk mendapatkan estimasi harga transparan.</p>
                    <a href="{{ route('harga') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#080B12] text-white text-sm font-semibold hover:bg-[#2563EB] transition-colors">
                        <span>Jelajahi Kategori Layanan</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- 8. VERIFIED TESTIMONIALS (REAL GOOGLE REVIEWS WIDGET — NO FAKE REVIEWS) -->
<section id="testimoni" class="py-18 sm:py-24 bg-white border-b border-[#E5E7EB]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10" data-reveal>
            <div class="max-w-2xl space-y-2.5">
                <div class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2563EB]">
                    <span class="w-6 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Ulasan Terverifikasi</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111111]">
                    Ulasan asli dari klien di Google.
                </h2>
                <p class="text-sm sm:text-base text-[#737373]">
                    Kami menampilkan ulasan yang tersinkronisasi langsung dari Google Reviews tanpa fabrikasi testimoni.
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#F8FAFC] border border-[#E5E7EB] text-xs font-semibold text-[#111111] shrink-0 w-fit">
                <x-brand-icon name="google" class="w-3.5 h-3.5 text-[#2563EB]" />
                <span>Verified Google Reviews Feed</span>
            </div>
        </div>

        <div class="rounded-2xl bg-[#F8FAFC] border border-[#E5E7EB] p-4 sm:p-6 overflow-hidden" data-reveal>
            @if(!empty($googleReviewsIframe))
                <div class="relative w-full overflow-hidden rounded-xl bg-white border border-[#E5E7EB]/60">
                    <iframe
                        data-lazy-iframe="{{ $googleReviewsIframe }}"
                        src="about:blank"
                        title="Ulasan Pelanggan Google Andrew.DevLog"
                        loading="lazy"
                        class="w-full min-h-[340px] sm:min-h-[380px] border-0 bg-white"
                    ></iframe>
                    <noscript>
                        <iframe
                            src="{{ $googleReviewsIframe }}"
                            title="Ulasan Pelanggan Google Andrew.DevLog"
                            class="w-full min-h-[340px] sm:min-h-[380px] border-0 bg-white"
                        ></iframe>
                    </noscript>
                </div>
            @else
                <div class="p-8 text-center text-sm text-[#737373]">
                    Widget ulasan Google belum dikonfigurasi pada pengaturan admin.
                </div>
            @endif
        </div>
    </div>
</section>

<!-- 9. FINAL CTA SECTION (DARK VISUAL #080B12 + INTERACTIVE PARTICLE CONSTELLATION) -->
<section class="py-18 sm:py-24 bg-[#F8FAFC]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl bg-[#080B12] text-white border border-zinc-800 p-8 sm:p-12 lg:p-16 relative overflow-hidden shadow-[0_24px_70px_-28px_rgba(8,11,18,0.55)]">
            <canvas data-canvas-particles data-particle-count="46" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(37,99,235,0.28),transparent_58%)] pointer-events-none"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="max-w-2xl space-y-4">
                    <p class="font-mono text-xs uppercase tracking-widest text-[#60A5FA]">Siap Memulai?</p>
                    <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight">
                        Mari bangun produk digital Anda bersama creative technology studio terpercaya.
                    </h2>
                    <p class="text-sm sm:text-base text-zinc-400">
                        Kirim brief singkat untuk penawaran terstruktur, atau diskusikan langsung melalui WhatsApp bersama tim developer kami.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3.5 shrink-0">
                    <a href="{{ route('pesan') }}"
                       data-magnetic
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors shadow-[0_10px_28px_-10px_rgba(37,99,235,0.7)]">
                        <span>Mulai Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya siap berdiskusi mengenai proyek saya.') }}"
                       data-magnetic
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white/5 border border-white/15 hover:bg-white/10 text-white text-sm font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                        <span>Chat WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
