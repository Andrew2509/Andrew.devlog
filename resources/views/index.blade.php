@extends('layouts.app')

@section('title', setting('site_name', 'Andrew.DevLog') . ' — Jasa Pembuatan Website Profesional, Aplikasi & Joki Coding')
@section('meta_description', setting('site_description', setting('meta_description', 'Andrew.DevLog melayani jasa pembuatan website profesional, aplikasi web & mobile, template siap pakai, optimasi SEO, dan joki coding terpercaya.')))

@section('head')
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
  "description": "{{ setting('site_description', setting('meta_description', 'Andrew.DevLog melayani jasa pembuatan website profesional, aplikasi web, dan optimasi SEO.')) }}"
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
        (object)['name' => 'Laravel', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Next.js', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'React', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Node.js', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'PHP', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'JavaScript', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'MySQL', 'logo' => null, 'logo_url' => null, 'url' => null],
        (object)['name' => 'Tailwind CSS', 'logo' => null, 'logo_url' => null, 'url' => null],
    ]);
@endphp

<!-- 1. HERO SECTION (IMMERSIVE 3D + INTERACTIVE WORKSPACE) -->
<section id="hero-section" data-cursor="Drag 3D" class="relative bg-[#FAFAFA] border-b border-zinc-200/80 overflow-hidden">
    <!-- Subtle Architectural Grid & Moving Ambient Depth Aura -->
    <div class="absolute inset-0 bg-architectural-grid opacity-70 pointer-events-none"></div>
    <div class="absolute -top-24 -right-24 w-[460px] h-[460px] rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
    <div class="absolute -bottom-32 left-1/4 w-[380px] h-[380px] rounded-full bg-indigo-500/6 blur-3xl pointer-events-none"></div>

    <!-- Real-Time Interactive Three.js 3D WebGL Stage -->
    <canvas id="hero-3d-canvas" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-[1]"></canvas>

    <!-- Progressive CSS 3D Isometric Fallback (displayed automatically if WebGL disabled or reduced-motion) -->
    <div id="hero-3d-fallback" aria-hidden="true" class="hidden absolute inset-0 overflow-hidden pointer-events-none z-[1]">
        <div class="hidden lg:flex items-center justify-end max-w-7xl mx-auto h-full px-8">
            <div class="w-80 h-80 rounded-full border border-primary/20 iso-stage-3d flex items-center justify-center bg-gradient-to-br from-primary/5 to-transparent">
                <div class="w-52 h-52 rounded-2xl border border-zinc-300/80 bg-white/40 backdrop-blur-xs flex items-center justify-center font-mono text-xs text-primary/70">
                    &lt;studio-3d-core /&gt;
                </div>
            </div>
        </div>
    </div>

    <!-- Protective Readability Scrim on Left Editorial Column -->
    <div class="absolute inset-y-0 left-0 w-full lg:w-[64%] bg-gradient-to-r from-[#FAFAFA]/94 via-[#FAFAFA]/80 to-transparent pointer-events-none z-[2]"></div>
    <div class="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-white/90 to-transparent pointer-events-none z-[2]"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">

            <!-- Left Editorial Copy -->
            <div class="lg:col-span-7 space-y-7">
                <div data-hero-enter class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/95 border border-zinc-200 shadow-2xs backdrop-blur-xs">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="font-mono text-[11px] font-medium uppercase tracking-wider text-zinc-700">
                        {{ setting('hero_badge', 'Arsitek Digital Terbaik 2026') }}
                    </span>
                </div>

                <h1 data-hero-enter class="font-display text-4xl sm:text-5xl lg:text-[3.5rem] font-bold tracking-tight text-zinc-950 leading-[1.08]">
                    {{ setting('hero_title_1', 'Jasa Pembuatan') }}
                    <span class="text-primary">{{ setting('hero_title_2', 'Website & Aplikasi') }}</span>
                    <span class="block mt-1 text-zinc-800">{{ setting('hero_title_3', 'Joki Coding & SEO') }}</span>
                </h1>

                <p data-hero-enter class="text-base sm:text-lg text-zinc-600 leading-relaxed max-w-2xl">
                    {{ setting('hero_subtitle', 'Tingkatkan konversi dan visibilitas online bisnis Anda dengan website berkinerja tinggi, arsitektur kode rapi, dan solusi pengembangan perangkat lunak yang terpercaya.') }}
                </p>

                <!-- Clear Primary & Secondary CTAs (with Magnetic Micro-Interaction) -->
                <div data-hero-enter class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 pt-1">
                    <a href="{{ route('pesan') }}"
                       data-magnetic
                       data-cursor="Mulai"
                       class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors shadow-sm">
                        <span>Mulai Konsultasi Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ route('portfolio') }}"
                       data-magnetic
                       data-cursor="Karya"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white/95 border border-zinc-200 hover:border-zinc-300 hover:bg-zinc-50 text-zinc-900 text-sm font-semibold transition-colors backdrop-blur-xs">
                        <i data-lucide="briefcase" class="w-4 h-4 text-zinc-500"></i>
                        <span>Lihat Portofolio</span>
                    </a>
                    <a href="{{ route('joki') }}"
                       data-cursor="Joki"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-3.5 text-sm font-semibold text-zinc-600 hover:text-primary transition-colors">
                        <i data-lucide="terminal" class="w-4 h-4"></i>
                        <span>Joki Coding</span>
                    </a>
                </div>

                <!-- Concise Trust Capability Bar -->
                <div data-hero-enter class="pt-4 border-t border-zinc-200/80 grid grid-cols-3 gap-4 max-w-lg">
                    <div>
                        <p class="font-mono text-xs text-zinc-400 uppercase tracking-wider">Arsitektur</p>
                        <p class="text-sm font-semibold text-zinc-900 mt-0.5">Clean &amp; Scalable</p>
                    </div>
                    <div>
                        <p class="font-mono text-xs text-zinc-400 uppercase tracking-wider">Responsif</p>
                        <p class="text-sm font-semibold text-zinc-900 mt-0.5">Mobile-First UI</p>
                    </div>
                    <div>
                        <p class="font-mono text-xs text-zinc-400 uppercase tracking-wider">Dukungan</p>
                        <p class="text-sm font-semibold text-zinc-900 mt-0.5">Revisi &amp; Handover</p>
                    </div>
                </div>
            </div>

            <!-- Right Interactive Studio Workspace Preview (3D Tilt + Synchronized with Three.js Stage) -->
            <div data-hero-enter class="lg:col-span-5 relative" x-data="{ activeTab: 'web', switchTab(t) { this.activeTab = t; window.dispatchEvent(new CustomEvent('hero:tab-change', { detail: t })); } }">
                <div data-tilt
                     data-tilt-max="4.5"
                     data-cursor="Explore"
                     class="tilt-dark studio-animated-border bg-zinc-950/95 backdrop-blur-md text-zinc-100 rounded-2xl border border-zinc-800 shadow-[0_24px_60px_-20px_rgba(9,9,11,0.45)] overflow-hidden">
                    <!-- Window Header -->
                    <div class="px-4 py-3 border-b border-zinc-800/90 bg-zinc-900/75 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-zinc-700"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-zinc-700"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-zinc-700"></span>
                        </div>
                        <span class="font-mono text-[11px] text-zinc-400 truncate">andrew-devlog.studio — 3D workspace</span>
                        <span class="inline-flex items-center gap-1.5 font-mono text-[10px] text-emerald-400">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            WEBGL
                        </span>
                    </div>

                    <!-- Mode Switcher Tabs (drives live Three.js accent & camera focus) -->
                    <div class="px-4 pt-4 flex items-center gap-1.5">
                        <button type="button"
                                @click="switchTab('web')"
                                :class="activeTab === 'web' ? 'bg-zinc-800 text-white border-zinc-700' : 'text-zinc-400 border-transparent hover:text-zinc-200'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors cursor-pointer">
                            Web &amp; SaaS
                        </button>
                        <button type="button"
                                @click="switchTab('joki')"
                                :class="activeTab === 'joki' ? 'bg-zinc-800 text-white border-zinc-700' : 'text-zinc-400 border-transparent hover:text-zinc-200'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors cursor-pointer">
                            Joki &amp; Tugas
                        </button>
                        <button type="button"
                                @click="switchTab('seo')"
                                :class="activeTab === 'seo' ? 'bg-zinc-800 text-white border-zinc-700' : 'text-zinc-400 border-transparent hover:text-zinc-200'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors cursor-pointer">
                            Template &amp; SEO
                        </button>
                    </div>

                    <!-- Tab Content Panels -->
                    <div class="p-5 space-y-5">
                        <div x-show="activeTab === 'web'" class="space-y-4">
                            <div class="rounded-xl bg-zinc-900 border border-zinc-800 p-4 font-mono text-xs space-y-2">
                                <div class="flex items-center justify-between text-zinc-500">
                                    <span>stack.config.ts</span>
                                    <span class="text-primary-light">production</span>
                                </div>
                                <p class="text-zinc-300"><span class="text-zinc-500">01</span> framework: <span class="text-emerald-400">'Laravel / Next.js'</span>,</p>
                                <p class="text-zinc-300"><span class="text-zinc-500">02</span> uiSystem: <span class="text-emerald-400">'Responsive + Accessible'</span>,</p>
                                <p class="text-zinc-300"><span class="text-zinc-500">03</span> integration: <span class="text-emerald-400">'Payment · WA · REST API'</span></p>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Deliverable</p>
                                    <p class="text-sm font-semibold text-white mt-1">Source Code + Deploy</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Target</p>
                                    <p class="text-sm font-semibold text-white mt-1">Bisnis &amp; Startup</p>
                                </div>
                            </div>
                            <a href="{{ route('harga') }}" class="flex items-center justify-between px-4 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition-colors">
                                <span>Lihat Kategori &amp; Paket Website</span>
                                <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <div x-show="activeTab === 'joki'" x-cloak class="space-y-4">
                            <div class="rounded-xl bg-zinc-900 border border-zinc-800 p-4 font-mono text-xs space-y-2">
                                <div class="flex items-center justify-between text-zinc-500">
                                    <span>joki-pipeline.sh</span>
                                    <span class="text-amber-400">confidential</span>
                                </div>
                                <p class="text-zinc-300"><span class="text-zinc-500">$</span> scope: Web, Mobile, API, UI/UX, Tugas IT</p>
                                <p class="text-zinc-300"><span class="text-zinc-500">$</span> output: Clean Repo + Video Demo + Docs</p>
                                <p class="text-emerald-400"><span class="text-zinc-500">✓</span> Privasi identitas &amp; revisi terjamin</p>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Alur Order</p>
                                    <p class="text-sm font-semibold text-white mt-1">3 Step Wizard</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Timeline</p>
                                    <p class="text-sm font-semibold text-white mt-1">Fleksibel / Kilat</p>
                                </div>
                            </div>
                            <a href="{{ route('joki') }}" class="flex items-center justify-between px-4 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition-colors">
                                <span>Mulai Order Joki Coding</span>
                                <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <div x-show="activeTab === 'seo'" x-cloak class="space-y-4">
                            <div class="rounded-xl bg-zinc-900 border border-zinc-800 p-4 font-mono text-xs space-y-2">
                                <div class="flex items-center justify-between text-zinc-500">
                                    <span>templates-audit.json</span>
                                    <span class="text-emerald-400">ready-to-ship</span>
                                </div>
                                <p class="text-zinc-300"><span class="text-zinc-500">01</span> catalog: Company, E-Commerce, Landing</p>
                                <p class="text-zinc-300"><span class="text-zinc-500">02</span> seo: Semantic HTML + Schema + Sitemap</p>
                                <p class="text-zinc-300"><span class="text-zinc-500">03</span> launch: Siap kustomisasi sesuai brand</p>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Desain</p>
                                    <p class="text-sm font-semibold text-white mt-1">Live Preview</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-zinc-900/70 border border-zinc-800">
                                    <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Optimasi</p>
                                    <p class="text-sm font-semibold text-white mt-1">Core Web Vitals</p>
                                </div>
                            </div>
                            <a href="{{ route('templates') }}" class="flex items-center justify-between px-4 py-3 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition-colors">
                                <span>Jelajahi Katalog Template</span>
                                <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <!-- Live Interactive Orbit Hint -->
                <div class="hidden sm:flex items-center justify-between px-4 py-2 mt-3 rounded-xl bg-white/80 border border-zinc-200/80 backdrop-blur-xs text-[11px] font-mono text-zinc-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        <span>3D Stage Interaktif</span>
                    </span>
                    <span class="text-zinc-400">Gerakkan kursor / drag untuk rotasi objek</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. TRUSTED TECHNOLOGY & PARTNERS -->
<section class="relative bg-white border-b border-zinc-200/80 py-11 overflow-hidden">
    <!-- Subtle Floating Programming Symbols in Parallax -->
    <div aria-hidden="true" data-parallax="-14" class="hidden lg:flex items-center justify-between max-w-7xl mx-auto px-8 absolute inset-0 pointer-events-none font-mono text-xs text-zinc-300/60">
        <span class="-translate-y-8">&lt;architecture /&gt;</span>
        <span class="translate-y-7">{ deploy: "production" }</span>
    </div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7 relative z-10">
        <!-- Row 1: Partners / Ecosystem -->
        <div class="flex flex-col md:flex-row md:items-center gap-4 md:gap-8">
            <div class="shrink-0 md:w-44">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-400">Ekosistem</p>
                <p class="text-sm font-bold text-zinc-900">Mitra &amp; Integrasi</p>
            </div>
            <div class="flex-1 marquee-viewport">
                <div class="marquee-track animate-[marquee_38s_linear_infinite] items-center gap-10">
                    @foreach($partnersList as $partner)
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($partner->logo) && !empty($partner->logo_url))
                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" class="h-5 w-auto max-w-[88px] object-contain" loading="lazy">
                            @else
                                @include('component.tech-mark', ['name' => $partner->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $partner->name }}</span>
                        </div>
                    @endforeach
                    @foreach($partnersList as $partner)
                        <div aria-hidden="true" class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($partner->logo) && !empty($partner->logo_url))
                                <img src="{{ $partner->logo_url }}" alt="" class="h-5 w-auto max-w-[88px] object-contain" loading="lazy">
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
                <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-400">Teknologi</p>
                <p class="text-sm font-bold text-zinc-900">Tech Stack Modern</p>
            </div>
            <div class="flex-1 marquee-viewport">
                <div class="marquee-track animate-[marquee-reverse_42s_linear_infinite] items-center gap-10">
                    @foreach($techList as $tech)
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($tech->logo) && !empty($tech->logo_url))
                                <img src="{{ $tech->logo_url }}" alt="{{ $tech->name }}" class="h-5 w-auto max-w-[88px] object-contain" loading="lazy">
                            @else
                                @include('component.tech-mark', ['name' => $tech->name])
                            @endif
                            <span class="text-sm font-semibold tracking-tight text-zinc-800 whitespace-nowrap">{{ $tech->name }}</span>
                        </div>
                    @endforeach
                    @foreach($techList as $tech)
                        <div aria-hidden="true" class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border border-zinc-200/70 bg-zinc-50/60 text-zinc-700 hover:border-zinc-300 hover:bg-white transition-colors shrink-0">
                            @if(!empty($tech->logo) && !empty($tech->logo_url))
                                <img src="{{ $tech->logo_url }}" alt="" class="h-5 w-auto max-w-[88px] object-contain" loading="lazy">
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

<!-- 3. WORKFLOW / CONNECTED 3D PIPELINE -->
<section id="proses" class="relative py-20 sm:py-28 bg-[#FAFAFA] border-b border-zinc-200/80 overflow-hidden">
    <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-75"></canvas>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-14" data-reveal>
            <div class="max-w-2xl space-y-3">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">01 / Alur Pengerjaan</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                    Proses terstruktur, transparan dari awal hingga rilis.
                </h2>
            </div>
            <p class="text-sm sm:text-base text-zinc-600 max-w-md">
                Mulai dari diskusi kebutuhan hingga demo dan serah terima source code — tanpa proses berbelit.
            </p>
        </div>

        @php
            $steps = [
                [
                    'num' => '01',
                    'icon' => 'message-circle',
                    'tag' => 'Konsultasi Awal',
                    'title' => 'Diskusi Kebutuhan & Scope',
                    'desc' => 'Ceritakan tujuan website, aplikasi, atau spesifikasi tugas koding Anda. Kami bantu petakan fitur, tech stack, dan estimasi waktu yang realistis.',
                    'meta' => 'Gratis konsultasi teknis via WhatsApp / Form',
                ],
                [
                    'num' => '02',
                    'icon' => 'file-text',
                    'tag' => 'Kesepakatan',
                    'title' => 'Penawaran Jelas & Mulai Eksekusi',
                    'desc' => 'Setelah scope dan biaya disepakati dengan DP ringan, tim langsung membangun arsitektur dan UI/UX dengan update progres berkala.',
                    'meta' => 'Timeline terukur & milestone transparan',
                ],
                [
                    'num' => '03',
                    'icon' => 'rocket',
                    'tag' => 'Serah Terima',
                    'title' => 'Review, Demo & Final Handover',
                    'desc' => 'Anda menguji hasil melalui demo langsung. Setelah sesuai dan direvisi bila perlu, seluruh source code dan panduan instalasi kami serahkan.',
                    'meta' => 'Termasuk video demo & garansi revisi',
                ],
            ];
        @endphp

        <!-- Connected Motion Pipeline Nodes SVG (Desktop) -->
        <div class="hidden md:block mb-5 px-6" aria-hidden="true">
            <svg viewBox="0 0 900 44" fill="none" class="w-full h-10 overflow-visible">
                <defs>
                    <linearGradient id="workflow-grad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#2563EB" />
                        <stop offset="50%" stop-color="#38BDF8" />
                        <stop offset="100%" stop-color="#10B981" />
                    </linearGradient>
                </defs>
                <!-- Base track centered over card columns (150, 450, 750) -->
                <path d="M 150 22 C 260 4, 340 40, 450 22 C 560 4, 640 40, 750 22" stroke="#E4E4E7" stroke-width="2" stroke-dasharray="5 5" />
                <!-- Animated SVG Progress Beam -->
                <path id="workflow-beam-path" d="M 150 22 C 260 4, 340 40, 450 22 C 560 4, 640 40, 750 22" stroke="url(#workflow-grad)" stroke-width="2.5" stroke-linecap="round" />
                <!-- Connected Glowing Nodes -->
                <circle cx="150" cy="22" r="6" fill="#FFFFFF" stroke="#2563EB" stroke-width="2.5" />
                <circle cx="450" cy="22" r="6" fill="#FFFFFF" stroke="#38BDF8" stroke-width="2.5" />
                <circle cx="750" cy="22" r="6" fill="#FFFFFF" stroke="#10B981" stroke-width="2.5" />
            </svg>
        </div>

        <div data-stagger-group class="grid grid-cols-1 md:grid-cols-3 gap-6 relative">
            @foreach($steps as $step)
                <div data-stagger-item
                     data-tilt
                     data-tilt-max="4"
                     data-cursor="Step {{ $step['num'] }}"
                     class="studio-card studio-card-hover p-7 sm:p-8 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-6">
                            <div class="w-11 h-11 rounded-xl bg-primary-50 border border-primary-100 text-primary flex items-center justify-center shadow-2xs">
                                <i data-lucide="{{ $step['icon'] }}" class="w-5 h-5"></i>
                            </div>
                            <span class="font-mono text-xs font-semibold text-zinc-400 border border-zinc-200 rounded-md px-2.5 py-1">
                                STEP {{ $step['num'] }}
                            </span>
                        </div>
                        <p class="font-mono text-[11px] font-medium uppercase tracking-wider text-primary mb-2">{{ $step['tag'] }}</p>
                        <h3 class="font-display text-xl font-bold text-zinc-950 tracking-tight mb-3">{{ $step['title'] }}</h3>
                        <p class="text-sm text-zinc-600 leading-relaxed">{{ $step['desc'] }}</p>
                    </div>

                    <div class="mt-7 pt-4 border-t border-zinc-100 flex items-center gap-2 text-xs font-medium text-zinc-700">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>{{ $step['meta'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 4. WHY CHOOSE US (3D BENTO ARCHITECTURE & CUSTOM SVG GRAPHICS) -->
<section id="keunggulan" class="py-20 sm:py-28 bg-white border-b border-zinc-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl space-y-3 mb-14" data-reveal>
            <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">02 / Standar Kualitas</p>
            <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                Dibangun untuk performa, keamanan, dan kemudahan maintenance.
            </h2>
            <p class="text-sm sm:text-base text-zinc-600">
                Setiap proyek ditangani dengan standar rekayasa perangkat lunak modern — bukan hasil copy-paste template mentah.
            </p>
        </div>

        <div data-stagger-group class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Bento Card 1 (Wide 7 cols with Inline Isometric SVG Blueprint) -->
            <div data-stagger-item data-tilt data-tilt-max="3.5" class="lg:col-span-7 studio-card studio-card-hover p-7 sm:p-9 flex flex-col justify-between gap-6 overflow-hidden">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-center">
                    <div class="sm:col-span-8 space-y-4">
                        <div class="w-11 h-11 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-900 flex items-center justify-center">
                            <i data-lucide="code" class="w-5 h-5"></i>
                        </div>
                        <h3 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Kode Bersih, Modular &amp; Terstruktur</h3>
                        <p class="text-sm sm:text-base text-zinc-600 leading-relaxed">
                            Struktur proyek mengikuti konvensi industri terbaru sehingga mudah dikembangkan ulang, aman untuk jangka panjang, dan siap dideploy ke server produksi Anda.
                        </p>
                    </div>
                    <!-- Custom Isometric SVG Layer Illustration -->
                    <div class="hidden sm:flex sm:col-span-4 justify-center" aria-hidden="true">
                        <svg viewBox="0 0 140 120" fill="none" class="w-32 h-28 animate-float-slow">
                            <polygon points="70,12 124,38 70,64 16,38" fill="#EFF6FF" stroke="#2563EB" stroke-width="1.5" />
                            <polygon points="70,38 124,64 70,90 16,64" fill="#FFFFFF" stroke="#18181B" stroke-width="1.5" />
                            <polygon points="70,64 124,90 70,116 16,90" fill="#FAFAFA" stroke="#D4D4D8" stroke-width="1.5" />
                            <circle cx="70" cy="38" r="4" fill="#2563EB" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-xl bg-zinc-50 border border-zinc-200/80 p-4 font-mono text-xs text-zinc-600 flex flex-wrap items-center justify-between gap-3">
                    <span>PSR-12 · Modular Components · Zero Dead Code</span>
                    <span class="px-2.5 py-1 rounded bg-white border border-zinc-200 text-zinc-900 font-semibold">Maintainable</span>
                </div>
            </div>

            <!-- Bento Card 2 (Dark Contrast 5 cols + Custom SVG Performance Pulse) -->
            <div data-stagger-item data-tilt data-tilt-max="4" class="tilt-dark lg:col-span-5 rounded-2xl bg-zinc-950 text-white border border-zinc-800 p-7 sm:p-9 flex flex-col justify-between gap-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 rounded-xl bg-zinc-900 border border-zinc-800 text-primary-light flex items-center justify-center">
                            <i data-lucide="zap" class="w-5 h-5"></i>
                        </div>
                        <svg viewBox="0 0 120 32" fill="none" class="w-28 h-8 opacity-80" aria-hidden="true">
                            <path d="M2 22 L28 22 L38 8 L48 26 L60 14 L74 14 L84 4 L96 20 L118 20" stroke="#38BDF8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h3 class="font-display text-2xl font-bold tracking-tight">Eksekusi Cepat &amp; Tepat Deadline</h3>
                    <p class="text-sm sm:text-base text-zinc-400 leading-relaxed">
                        Untuk peluncuran bisnis maupun tenggat tugas yang ketat, alur kerja kami menjaga kecepatan pengerjaan tanpa mengorbankan pengujian dan stabilitas sistem.
                    </p>
                </div>

                <div class="pt-4 border-t border-zinc-800 flex items-center justify-between text-xs font-mono text-zinc-400">
                    <span>Rapid Prototyping &amp; Delivery</span>
                    <span class="text-emerald-400">On-Schedule</span>
                </div>
            </div>

            <!-- Bento Card 3 (5 cols) -->
            <div data-stagger-item data-tilt data-tilt-max="4" class="lg:col-span-5 studio-card studio-card-hover p-7 sm:p-9 flex flex-col justify-between gap-6">
                <div class="space-y-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-700 flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Privasi &amp; Kerahasiaan 100%</h3>
                    <p class="text-sm sm:text-base text-zinc-600 leading-relaxed">
                        Data bisnis, kredensial, dokumen, hingga repositori source code Anda dijaga ketat dan tidak pernah dibagikan kepada pihak luar.
                    </p>
                </div>

                <div class="pt-4 border-t border-zinc-100 flex items-center gap-2 text-xs font-medium text-zinc-700">
                    <i data-lucide="lock" class="w-4 h-4 text-zinc-500"></i>
                    <span>Perlindungan data &amp; non-disclosure terjaga</span>
                </div>
            </div>

            <!-- Bento Card 4 (Wide 7 cols) -->
            <div data-stagger-item data-tilt data-tilt-max="3.5" class="lg:col-span-7 studio-card studio-card-hover p-7 sm:p-9 flex flex-col justify-between gap-6">
                <div class="space-y-4">
                    <div class="w-11 h-11 rounded-xl bg-primary-50 border border-primary-100 text-primary flex items-center justify-center">
                        <i data-lucide="refresh-cw" class="w-5 h-5"></i>
                    </div>
                    <h3 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Revisi Sesuai Scope &amp; Pendampingan Penuh</h3>
                    <p class="text-sm sm:text-base text-zinc-600 leading-relaxed max-w-xl">
                        Belum sesuai ekspektasi awal? Kami menyediakan revisi sesuai kesepakatan serta panduan instalasi, video demo, dan dukungan teknis agar Anda langsung siap pakai.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 text-xs font-medium">Panduan Instalasi</span>
                    <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 text-xs font-medium">Video Demo</span>
                    <span class="px-3 py-1 rounded-full bg-zinc-100 text-zinc-700 text-xs font-medium">Garansi Bug Fix</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. PORTFOLIO SECTION -->
<section id="portofolio"
         class="py-20 sm:py-28 bg-[#FAFAFA] border-b border-zinc-200/80"
         x-data="{ activeProject: null }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14" data-reveal>
            <div class="max-w-2xl space-y-3">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">03 / Karya Pilihan</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                    Portofolio proyek yang dirancang untuk hasil nyata.
                </h2>
                <p class="text-sm sm:text-base text-zinc-600">
                    Jelajahi aplikasi web, sistem informasi, hingga antarmuka produk yang telah kami bangun.
                </p>
            </div>
            <a href="{{ route('portfolio') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-zinc-200 hover:border-zinc-300 text-sm font-semibold text-zinc-900 transition-colors shrink-0 w-fit">
                <span>Semua Portofolio</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        </div>

        @if($portfolios->isNotEmpty())
            <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($portfolios as $portfolio)
                    @php
                        $projectPayload = [
                            'title' => $portfolio->title,
                            'category' => $portfolio->category ?: 'Aplikasi Web',
                            'description' => $portfolio->description,
                            'image_url' => $portfolio->image_url,
                            'link' => $portfolio->resolved_link,
                            'date' => $portfolio->created_at ? $portfolio->created_at->format('M Y') : '',
                        ];
                    @endphp
                    <article data-stagger-item
                             data-tilt
                             data-tilt-max="4.5"
                             data-cursor="Detail"
                             class="studio-card studio-card-hover overflow-hidden flex flex-col group">
                        <div class="relative aspect-[16/10] bg-zinc-100 border-b border-zinc-200/80 overflow-hidden">
                            @if($portfolio->image_url)
                                <img src="{{ $portfolio->image_url }}"
                                     alt="{{ $portfolio->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                            @else
                                @include('component.project-preview', [
                                    'title' => $portfolio->title,
                                    'category' => $portfolio->category ?: 'Aplikasi Web',
                                    'slug' => $portfolio->slug ?: $portfolio->title,
                                ])
                            @endif

                        </div>

                        <div class="p-6 flex-1 flex flex-col">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-md bg-primary-50 text-primary font-mono text-[11px] font-medium">
                                        {{ $portfolio->category ?: 'Aplikasi Web' }}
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

                            <h3 class="font-display text-lg font-bold text-zinc-950 tracking-tight mb-2 group-hover:text-primary transition-colors">
                                {{ $portfolio->title }}
                            </h3>
                            <p class="text-sm text-zinc-600 line-clamp-2 mb-5 flex-1">
                                {{ $portfolio->description }}
                            </p>

                            <div class="pt-4 border-t border-zinc-100 flex items-center justify-between gap-3">
                                <button type="button"
                                        @click='activeProject = @json($projectPayload)'
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-900 hover:text-primary transition-colors cursor-pointer">
                                    <span>Detail Proyek</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </button>

                                @if($portfolio->resolved_link)
                                    <a href="{{ $portfolio->resolved_link }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                                        <span>Live Site</span>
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
            <div class="studio-card p-12 text-center">
                <p class="text-sm font-semibold text-zinc-900 mb-2">Portofolio Sedang Diperbarui</p>
                <p class="text-sm text-zinc-500 mb-6">Lihat katalog template kami atau hubungi langsung untuk melihat studi kasus terbaru.</p>
                <a href="{{ route('templates') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-semibold hover:bg-primary transition-colors">
                    <span>Lihat Katalog Template</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        @endif
    </div>

    <!-- Portfolio Detail Modal -->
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
                <button type="button" @click="activeProject = null" aria-label="Tutup detail proyek" class="w-8 h-8 rounded-lg border border-zinc-200 flex items-center justify-center text-zinc-500 hover:text-zinc-950 cursor-pointer shrink-0">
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
</section>

<!-- 6. PRICING SECTION -->
<section id="harga" class="py-20 sm:py-28 bg-white border-b border-zinc-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-14" data-reveal>
            <div class="max-w-2xl space-y-3">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">04 / Investasi Transparan</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                    Paket harga jelas sesuai skala kebutuhan Anda.
                </h2>
                <p class="text-sm sm:text-base text-zinc-600">
                    Mulai dari landing page ringkas, sistem bisnis terintegrasi, hingga pendampingan tugas koding.
                </p>
            </div>
            <a href="{{ route('harga') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-white border border-zinc-200 hover:border-zinc-300 text-sm font-semibold text-zinc-900 transition-colors shrink-0 w-fit">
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
                     data-cursor="Pilih"
                     class="rounded-2xl p-7 sm:p-8 flex flex-col justify-between transition-all {{ $isPopular ? 'tilt-dark studio-animated-border bg-zinc-950 text-white border border-zinc-800 shadow-[0_20px_50px_-20px_rgba(9,9,11,0.35)]' : 'bg-white text-zinc-900 border border-zinc-200 hover:border-zinc-300' }}">
                    <div>
                        <div class="flex items-center justify-between gap-3 mb-5">
                            <span class="font-mono text-xs font-semibold uppercase tracking-widest {{ $isPopular ? 'text-primary-light' : 'text-zinc-500' }}">
                                {{ $price->display_name }}
                            </span>
                            @if($isPopular)
                                <span class="px-2.5 py-1 rounded-full bg-primary text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                    {{ $price->badge ?: 'Populer' }}
                                </span>
                            @elseif($price->badge)
                                <span class="px-2.5 py-1 rounded-full bg-zinc-100 text-zinc-700 font-mono text-[10px] font-semibold uppercase tracking-wider">
                                    {{ $price->badge }}
                                </span>
                            @endif
                        </div>

                        @if($price->subtitle)
                            <p class="text-sm {{ $isPopular ? 'text-zinc-400' : 'text-zinc-600' }} mb-4">{{ $price->subtitle }}</p>
                        @endif

                        <div class="mb-7 pb-7 border-b {{ $isPopular ? 'border-zinc-800' : 'border-zinc-100' }}">
                            <p class="font-mono text-[11px] uppercase tracking-wider {{ $isPopular ? 'text-zinc-400' : 'text-zinc-500' }} mb-1">Mulai dari</p>
                            <div class="font-display text-3xl sm:text-4xl font-bold tracking-tight tabular-nums">
                                Rp {{ number_format((float) $price->price, 0, ',', '.') }}
                            </div>
                        </div>

                        <ul class="space-y-3 mb-8">
                            @if(is_array($price->features))
                                @foreach($price->features as $feature)
                                    @if(trim((string) $feature) !== '')
                                        <li class="flex items-start gap-2.5 text-sm {{ $isPopular ? 'text-zinc-300' : 'text-zinc-600' }}">
                                            <i data-lucide="check" class="w-4 h-4 {{ $isPopular ? 'text-primary-light' : 'text-primary' }} shrink-0 mt-0.5"></i>
                                            <span>{{ trim($feature) }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            @endif
                        </ul>
                    </div>

                    <a href="{{ $price->resolved_link }}"
                       data-magnetic
                       data-cursor="Pilih"
                       class="inline-flex items-center justify-center gap-2 w-full py-3.5 px-5 rounded-xl text-sm font-semibold transition-colors {{ $isPopular ? 'bg-primary hover:bg-primary-dark text-white' : 'bg-zinc-950 hover:bg-primary text-white' }}">
                        <span>{{ $price->button_text ?: ($isPopular ? 'Mulai Konsultasi' : 'Pilih Paket Ini') }}</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @empty
                <div class="col-span-full studio-card p-10 text-center">
                    <p class="text-sm font-semibold text-zinc-900 mb-2">Paket Layanan Tersedia via Konsultasi</p>
                    <p class="text-sm text-zinc-500 mb-5">Jelajahi kategori layanan atau kirim kebutuhan kustom Anda untuk mendapatkan estimasi harga transparan.</p>
                    <a href="{{ route('harga') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 text-white text-sm font-semibold hover:bg-primary transition-colors">
                        <span>Jelajahi Kategori Layanan</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            @endforelse
        </div>
    </div>
</section>

<!-- 7. VERIFIED TESTIMONIALS (REAL GOOGLE REVIEWS WIDGET — NO FAKE REVIEWS) -->
<section id="testimoni" class="py-20 sm:py-28 bg-[#FAFAFA] border-b border-zinc-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-12" data-reveal>
            <div class="max-w-2xl space-y-3">
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">05 / Ulasan Terverifikasi</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                    Ulasan asli dari klien di Google.
                </h2>
                <p class="text-sm sm:text-base text-zinc-600">
                    Kami menampilkan ulasan yang tersinkronisasi langsung dari Google Reviews tanpa fabrikasi testimoni.
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-zinc-200 text-xs font-semibold text-zinc-700 shrink-0 w-fit">
                <i class="fa-brands fa-google text-primary"></i>
                <span>Verified Google Reviews Feed</span>
            </div>
        </div>

        <div class="studio-card p-4 sm:p-6 overflow-hidden" data-reveal>
            @if(!empty($googleReviewsIframe))
                <div class="relative w-full overflow-hidden rounded-xl bg-white">
                    <iframe
                        src="{{ $googleReviewsIframe }}"
                        title="Ulasan Pelanggan Google Andrew.DevLog"
                        loading="lazy"
                        class="w-full min-h-[340px] sm:min-h-[380px] border-0 bg-white"
                    ></iframe>
                </div>
            @else
                <div class="p-8 text-center text-sm text-zinc-500">
                    Widget ulasan Google belum dikonfigurasi pada pengaturan admin.
                </div>
            @endif
        </div>
    </div>
</section>

<!-- 8. FINAL CTA SECTION (PARTICLE NETWORK CANVAS) -->
<section class="py-20 sm:py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-3xl bg-zinc-950 text-white border border-zinc-800 p-8 sm:p-12 lg:p-16 relative overflow-hidden">
            <canvas data-canvas-particles data-particle-count="48" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(37,99,235,0.22),transparent_55%)] pointer-events-none"></div>
            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="max-w-2xl space-y-4">
                    <p class="font-mono text-xs uppercase tracking-widest text-primary-light">Siap Eksekusi?</p>
                    <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight">
                        Mari wujudkan website atau sistem digital Anda dengan standar terbaik.
                    </h2>
                    <p class="text-sm sm:text-base text-zinc-400">
                        Kirim brief singkat untuk penawaran terstruktur, atau diskusikan langsung melalui WhatsApp bersama developer kami.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3.5 shrink-0">
                    <a href="{{ route('pesan') }}"
                       data-magnetic
                       data-cursor="Brief"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-primary hover:bg-primary-dark text-white text-sm font-semibold transition-colors">
                        <span>Kirim Brief Proyek</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya siap berdiskusi mengenai proyek saya.') }}"
                       data-magnetic
                       data-cursor="Chat"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-zinc-900 border border-zinc-700 hover:bg-zinc-800 text-white text-sm font-semibold transition-colors">
                        <i class="fa-brands fa-whatsapp text-emerald-400 text-base"></i>
                        <span>Chat WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
