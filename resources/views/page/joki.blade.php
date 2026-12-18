@extends('layouts.app')

@section('title', 'Joki Development & Software Engineering — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Layanan pengembangan website, aplikasi mobile, software kustom, UI/UX design, integrasi API, dan bantuan coding profesional oleh Andrew.DevLog Studio.')

@php
    $siteName = setting('site_name', 'Andrew.DevLog');

    $defaultJokiServices = [
        [
            'id' => 'website-development',
            'slug' => 'website-development',
            'title' => 'Website Development',
            'desc' => 'Pembuatan dan pengembangan website profesional, cepat, responsif, dan terstruktur untuk bisnis maupun personal.',
            'icon' => 'fas fa-globe',
            'price' => null,
            'packages' => [],
        ],
        [
            'id' => 'pembuatan-aplikasi-mobile',
            'slug' => 'pembuatan-aplikasi-mobile',
            'title' => 'Mobile Application',
            'desc' => 'Pengembangan aplikasi Android dan cross-platform (Flutter) dengan antarmuka mulus dan arsitektur bersih.',
            'icon' => 'fas fa-mobile-screen-button',
            'price' => null,
            'packages' => [],
        ],
        [
            'id' => 'software-development',
            'slug' => 'software-development',
            'title' => 'Software Development',
            'desc' => 'Pengembangan sistem informasi, dashboard operasional, dan aplikasi kustom sesuai alur kerja bisnis Anda.',
            'icon' => 'fas fa-layer-group',
            'price' => null,
            'packages' => [],
        ],
        [
            'id' => 'desain-uiux-aplikasi',
            'slug' => 'desain-uiux-aplikasi',
            'title' => 'UI/UX Design',
            'desc' => 'Desain antarmuka modern, sistem desain, dan pengalaman pengguna yang intuitif siap implementasi.',
            'icon' => 'fas fa-pen-nib',
            'price' => null,
            'packages' => [],
        ],
        [
            'id' => 'pengembangan-api-backend',
            'slug' => 'pengembangan-api-backend',
            'title' => 'API Integration',
            'desc' => 'Pengembangan REST/GraphQL API, konektivitas antar sistem, payment gateway, hingga integrasi layanan pihak ketiga.',
            'icon' => 'fas fa-plug',
            'price' => null,
            'packages' => [],
        ],
        [
            'id' => 'bantuan-tugas-koding',
            'slug' => 'bantuan-tugas-koding',
            'title' => 'Coding Assistance',
            'desc' => 'Bantuan debugging, konsultasi teknis, pendampingan pembelajaran, dan penyelesaian masalah pemrograman secara terarah.',
            'icon' => 'fas fa-terminal',
            'price' => null,
            'packages' => [],
        ],
    ];

    $dbServicesDecoded = json_decode($services_raw_json ?? '[]', true);
    $activeServices = is_array($dbServicesDecoded) && count($dbServicesDecoded) > 0
        ? $dbServicesDecoded
        : $defaultJokiServices;

    $whyChooseItems = [
        [
            'icon' => 'code',
            'title' => 'Clean Code Architecture',
            'desc' => 'Struktur kode modular, rapi, dan terdokumentasi dengan baik sehingga mudah dikembangkan atau dipelihara kembali.',
        ],
        [
            'icon' => 'smartphone',
            'title' => 'Responsive Development',
            'desc' => 'Antarmuka dibangun dengan pendekatan responsif agar nyaman diakses dari smartphone, tablet, hingga layar desktop lebar.',
        ],
        [
            'icon' => 'cpu',
            'title' => 'Modern Technology Stack',
            'desc' => 'Menggunakan framework dan tool modern yang stabil di lingkungan produksi seperti Laravel, Flutter, Next.js, dan Tailwind CSS.',
        ],
        [
            'icon' => 'layers',
            'title' => 'Structured Workflow',
            'desc' => 'Setiap proyek berjalan melalui tahapan terencana mulai dari konsultasi, brief, estimasi, pengembangan, hingga pengujian.',
        ],
        [
            'icon' => 'message-circle',
            'title' => 'Transparent Communication',
            'desc' => 'Komunikasi progres yang jelas di setiap milestone sehingga Anda selalu mengetahui perkembangan pengerjaan.',
        ],
        [
            'icon' => 'headphones',
            'title' => 'Post-Development Support',
            'desc' => 'Pendampingan serah terima, penyesuaian revisi sesuai kesepakatan ruang lingkup, serta opsi pemeliharaan lanjutan.',
        ],
    ];

    $jokiTechStack = [
        'Flutter',
        'Laravel',
        'PHP',
        'JavaScript',
        'Next.js',
        'MySQL',
        'Tailwind CSS',
        'REST API',
        'Figma',
    ];

    $workflowTimeline = [
        [
            'num' => '01',
            'icon' => 'message-circle',
            'title' => 'Consultation',
            'desc' => 'Diskusi kebutuhan dan tujuan proyek Anda bersama tim kami.',
        ],
        [
            'num' => '02',
            'icon' => 'file-text',
            'title' => 'Project Brief',
            'desc' => 'Pengumpulan spesifikasi, daftar fitur, dan kebutuhan teknis.',
        ],
        [
            'num' => '03',
            'icon' => 'sliders-horizontal',
            'title' => 'Planning & Estimation',
            'desc' => 'Analisis ruang lingkup, lini masa pengerjaan, dan estimasi biaya.',
        ],
        [
            'num' => '04',
            'icon' => 'terminal',
            'title' => 'Development',
            'desc' => 'Proses implementasi desain, kode, database, dan integrasi.',
        ],
        [
            'num' => '05',
            'icon' => 'shield-check',
            'title' => 'Review & Testing',
            'desc' => 'Pengujian fungsi, responsivitas, dan pemeriksaan hasil pengerjaan.',
        ],
        [
            'num' => '06',
            'icon' => 'rocket',
            'title' => 'Delivery',
            'desc' => 'Penyerahan hasil, source code, dan dokumentasi sesuai kesepakatan.',
        ],
    ];

    $faqItems = [
        [
            'q' => 'Bagaimana cara memesan layanan?',
            'a' => 'Anda cukup memilih kategori layanan di form Project Brief pada halaman ini, mengisi detail proyek serta target waktu, meninjau ringkasan brief, lalu mengirimkannya via WhatsApp agar tim kami segera menindaklanjuti.',
        ],
        [
            'q' => 'Teknologi apa saja yang digunakan?',
            'a' => 'Tim kami menangani pengembangan menggunakan Flutter, Laravel, PHP, JavaScript, Next.js, MySQL, Tailwind CSS, REST API, serta perancangan antarmuka dengan Figma.',
        ],
        [
            'q' => 'Apakah bisa request teknologi tertentu?',
            'a' => 'Bisa. Anda dapat menuliskan preferensi framework, bahasa pemrograman, atau arsitektur tertentu pada kolom Teknologi / Bahasa di form Project Brief agar kami evaluasi kecocokan dan ketersediaannya.',
        ],
        [
            'q' => 'Bagaimana menentukan estimasi biaya?',
            'a' => 'Estimasi biaya dihitung secara transparan berdasarkan kompleksitas fitur, jumlah halaman/screen atau endpoint, tingkat urgensi deadline, serta kebutuhan integrasi tambahan. Jika Anda memiliki kisaran budget, Anda dapat mencantumkannya di brief.',
        ],
        [
            'q' => 'Apakah deadline bisa disesuaikan?',
            'a' => 'Target penyelesaian didiskusikan dan disepakati bersama sebelum pengerjaan dimulai agar tetap realistis terhadap ruang lingkup fitur dan kualitas hasil.',
        ],
        [
            'q' => 'Apakah tersedia konsultasi sebelum pengerjaan?',
            'a' => 'Ya. Anda dapat berdiskusi terlebih dahulu melalui WhatsApp atau mengirim Project Brief untuk memetakan spesifikasi, pilihan teknologi, dan estimasi sebelum memutuskan memulai pengerjaan.',
        ],
        [
            'q' => 'Bagaimana proses revisi?',
            'a' => 'Setelah tahap Review & Testing, Anda dapat memeriksa hasil pengerjaan dan menyampaikan catatan penyesuaian sesuai ruang lingkup yang telah disepakati di awal proyek.',
        ],
        [
            'q' => 'Apakah tersedia maintenance setelah proyek selesai?',
            'a' => 'Kami menyediakan pendampingan serah terima serta opsi layanan maintenance atau pengembangan lanjutan berdasarkan kebutuhan dan kesepakatan tersendiri.',
        ],
    ];
@endphp

@section('needs_fontawesome', '1')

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
      imagesrcset="{{ asset('assets/image/optimized/hero-laptop-3d-480.webp') }} 480w, {{ asset('assets/image/optimized/hero-laptop-3d-768.webp') }} 768w, {{ asset('assets/image/optimized/hero-laptop-3d-1152.webp') }} 1152w"
      imagesizes="(max-width: 639px) 355px, (max-width: 1023px) 465px, 600px"
      fetchpriority="high">
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "Service",
  "name": "Joki Development & Software Engineering — {{ $siteName }}",
  "provider": {
    "@@type": "Organization",
    "name": "{{ $siteName }}",
    "url": "{{ route('home') }}"
  },
  "serviceType": ["Website Development", "Mobile Application", "Software Development", "UI/UX Design", "API Integration", "Coding Assistance"],
  "url": "{{ route('joki') }}"
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    @foreach($faqItems as $idx => $faq)
    {
      "@@type": "Question",
      "name": {{ \Illuminate\Support\Js::from($faq['q']) }},
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": {{ \Illuminate\Support\Js::from($faq['a']) }}
      }
    }{{ $idx < count($faqItems) - 1 ? ',' : '' }}
    @endforeach
  ]
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "BreadcrumbList",
  "itemListElement": [
    { "@@type": "ListItem", "position": 1, "name": "Beranda", "item": "{{ route('home') }}" },
    { "@@type": "ListItem", "position": 2, "name": "Joki Development", "item": "{{ route('joki') }}" }
  ]
}
</script>
@endsection

@section('content')
<div x-data="jokiStudioApp()" class="bg-white text-[#111827]">

    {{-- =====================================================
         1. HERO SECTION — DEVELOPMENT EXPERIENCE (2 COLUMNS)
         ===================================================== --}}
    <section id="hero-section"
             class="relative hero-exact-bg has-hero-bg-img overflow-hidden border-b border-[#E2E8F0]">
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
        {{-- Readability protection scrim on left & mobile --}}
        <div aria-hidden="true" class="absolute inset-0 pointer-events-none z-0 bg-gradient-to-b from-white/78 via-white/55 to-white/95 lg:bg-[radial-gradient(ellipse_52%_72%_at_24%_48%,rgba(255,255,255,0.88)_0%,rgba(255,255,255,0.52)_58%,transparent_100%)]"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 lg:pt-16 pb-12 sm:pb-16 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-6 items-center">

                {{-- LEFT SIDE: Headline, Copy, CTAs & Service Labels --}}
                <div class="lg:col-span-6 space-y-6 lg:pr-4">
                    <div data-hero-badge class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/90 backdrop-blur-md border border-[#E2E8F0] shadow-[0_2px_12px_rgba(15,23,42,0.05)]">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#0EA5E9] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#2563EB]"></span>
                        </span>
                        <span class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#111827]">
                            SOFTWARE DEVELOPMENT SERVICE
                        </span>
                    </div>

                    <h1 class="font-display text-[2.4rem] sm:text-5xl lg:text-[3.2rem] xl:text-[3.45rem] font-bold tracking-[-0.03em] text-[#111827] leading-[1.08]">
                        <span data-hero-line class="block">Bring Your</span>
                        <span data-hero-line class="block">
                            <span class="text-[#2563EB]">Digital Ideas</span> to Life.
                        </span>
                    </h1>

                    <p data-hero-enter class="text-[15px] sm:text-[17px] text-[#64748B] leading-relaxed max-w-[540px]">
                        Dari pengembangan website dan aplikasi hingga solusi coding dan integrasi API. Kami membantu mewujudkan kebutuhan digital Anda dengan pendekatan yang terstruktur dan teknologi modern.
                    </p>

                    {{-- Primary & Secondary CTAs --}}
                    <div data-hero-enter class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                        <button type="button"
                                data-magnetic
                                @click="scrollToSection('project-brief-wizard')"
                                class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl bg-[#0B1120] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-[0_12px_28px_-10px_rgba(11,17,32,0.5)] hover:shadow-[0_14px_30px_-10px_rgba(37,99,235,0.55)] cursor-pointer">
                            <span>Konsultasi Proyek</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                        <button type="button"
                                data-magnetic
                                @click="scrollToSection('service-categories')"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-white hover:bg-[#F8FAFC] border border-[#E2E8F0] hover:border-[#2563EB]/40 text-[#111827] text-sm font-semibold transition-all shadow-2xs cursor-pointer">
                            <span>Jelajahi Layanan</span>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#64748B]"></i>
                        </button>
                    </div>

                    {{-- Compact Interactive Service Labels --}}
                    <div data-hero-enter class="flex flex-wrap items-center gap-2 pt-2">
                        @foreach([
                            ['label' => 'Web Development', 'icon' => 'code', 'match' => 'website'],
                            ['label' => 'Mobile Application', 'icon' => 'smartphone', 'match' => 'mobile'],
                            ['label' => 'Software Development', 'icon' => 'layers', 'match' => 'software'],
                            ['label' => 'API Integration', 'icon' => 'server', 'match' => 'api'],
                            ['label' => 'UI/UX Design', 'icon' => 'pen-tool', 'match' => 'uiux'],
                        ] as $pill)
                            <button type="button"
                                    @click="pickServiceByType('{{ $pill['match'] }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/90 hover:bg-[#EFF6FF] border border-[#E2E8F0] hover:border-[#2563EB]/40 text-xs font-medium text-[#111827] hover:text-[#2563EB] shadow-2xs transition-all cursor-pointer">
                                <i data-lucide="{{ $pill['icon'] }}" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                                <span>{{ $pill['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- RIGHT SIDE: Floating 3D Laptop, Rotating Blue Digital Globe & Glass Code Snippets --}}
                <div class="lg:col-span-6 relative">
                    @include('component.joki-hero-visual')
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================
         2. SERVICE CATEGORY SECTION (6 MODERN SERVICE CARDS)
         ===================================================== --}}
    <section id="service-categories" class="py-16 sm:py-22 bg-white border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-12" data-reveal>
                <div class="max-w-2xl space-y-2.5">
                    <div class="inline-flex items-center gap-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">
                        <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                        <span>Kategori Layanan</span>
                    </div>
                    <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111827] leading-[1.15]">
                        Solusi Engineering untuk Setiap <span class="text-[#2563EB]">Tahap Produk.</span>
                    </h2>
                </div>
                <p class="text-sm sm:text-base text-[#64748B] leading-relaxed max-w-md">
                    Pilih layanan yang paling sesuai untuk langsung mengisi Project Brief yang disesuaikan dengan kebutuhan teknis Anda.
                </p>
            </div>

            <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($activeServices as $svc)
                    <article data-stagger-item
                             data-tilt
                             data-tilt-max="4"
                             class="group rounded-2xl bg-[#F8FAFC] hover:bg-white border border-[#E2E8F0] hover:border-[#2563EB]/40 p-6 sm:p-7 flex flex-col justify-between gap-6 transition-all duration-300 hover:shadow-[0_20px_44px_-24px_rgba(37,99,235,0.22)]">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white flex items-center justify-center transition-colors shadow-2xs">
                                    <i class="{{ str_contains($svc['icon'] ?? '', ' ') ? $svc['icon'] : 'fas ' . ($svc['icon'] ?: 'fa-code') }} text-lg"></i>
                                </div>
                                @if(!empty($svc['price']))
                                    <span class="px-2.5 py-1 rounded-full bg-white border border-[#E2E8F0] font-mono text-[11px] font-semibold text-[#334155]">
                                        Mulai {{ $svc['price'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="space-y-2">
                                <h3 class="font-display text-xl font-bold text-[#111827] tracking-tight group-hover:text-[#2563EB] transition-colors">
                                    {{ $svc['title'] }}
                                </h3>
                                <p class="text-sm text-[#64748B] leading-relaxed">
                                    {{ $svc['desc'] }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#E2E8F0]/80 flex items-center justify-between gap-3">
                            <button type="button"
                                    @click="pickServiceFromCatalog(@js($svc['id']))"
                                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#111827] group-hover:text-[#2563EB] transition-colors cursor-pointer">
                                <span>Buat Brief Layanan Ini</span>
                                <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-1"></i>
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================
         3. PROJECT BRIEF 5-STEP INTERACTIVE WIZARD (PRIORITAS UTAMA)
         ===================================================== --}}
    <section id="project-brief-wizard" class="py-16 sm:py-22 bg-[#F8FAFC] border-b border-[#E2E8F0] relative overflow-hidden">
        <div aria-hidden="true" class="absolute inset-0 bg-architectural-grid opacity-35 pointer-events-none"></div>

        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center max-w-2xl mx-auto space-y-3 mb-10" data-reveal>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-[#E2E8F0] font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    <span>Interactive Project Brief</span>
                </span>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111827]">
                    Mulai Brief Proyek Anda dalam <span class="text-[#2563EB]">5 Langkah Mudah.</span>
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Isi kebutuhan teknis Anda secara terstruktur. Seluruh isian tersimpan saat berpindah langkah dan otomatis terformat untuk konsultasi via WhatsApp.
                </p>
            </div>

            {{-- Modern 5-Step Progress Indicator --}}
            <div class="mb-8 rounded-2xl bg-white border border-[#E2E8F0] p-4 sm:p-5 shadow-[0_10px_30px_-20px_rgba(15,23,42,0.08)]">
                {{-- Progress Bar Rail --}}
                <div class="flex items-center justify-between text-xs font-mono text-[#64748B] mb-3">
                    <span>Progres Brief</span>
                    <span class="font-semibold text-[#2563EB]" x-text="'Step ' + step + ' dari 5 (' + Math.round((step / 5) * 100) + '%)'"></span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-[#EFF6FF] overflow-hidden mb-5">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#2563EB] to-[#0EA5E9] transition-all duration-500 ease-out"
                         :style="'width: ' + ((step / 5) * 100) + '%'"></div>
                </div>

                {{-- 5 Step Nodes --}}
                <div class="grid grid-cols-5 gap-1.5 sm:gap-3">
                    <template x-for="item in stepMeta" :key="item.num">
                        <button type="button"
                                @click="if (item.num < step) goToStep(item.num)"
                                :disabled="item.num > step"
                                :class="item.num === step
                                    ? 'bg-[#EFF6FF] border-[#2563EB] text-[#2563EB]'
                                    : (item.num < step
                                        ? 'bg-white border-[#BFDBFE] text-[#111827] hover:bg-[#F8FAFC] cursor-pointer'
                                        : 'bg-[#F8FAFC] border-[#E2E8F0] text-[#94A3B8] cursor-not-allowed')"
                                class="rounded-xl border px-2 py-2.5 sm:px-3 sm:py-2.5 flex flex-col sm:flex-row items-center justify-center sm:justify-start gap-1.5 sm:gap-2.5 text-center sm:text-left transition-all">
                            <span :class="item.num === step
                                    ? 'bg-[#2563EB] text-white'
                                    : (item.num < step ? 'bg-emerald-600 text-white' : 'bg-[#E2E8F0] text-[#64748B]')"
                                  class="w-6 h-6 rounded-lg font-mono text-[11px] font-bold flex items-center justify-center shrink-0 transition-colors">
                                <span x-show="item.num >= step" x-text="'0' + item.num"></span>
                                <span x-show="item.num < step" aria-label="Selesai">✓</span>
                            </span>
                            <span class="text-[10px] sm:text-xs font-semibold leading-tight truncate max-w-full" x-text="item.label"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Main Wizard Surface Card --}}
            <div class="rounded-3xl bg-white border border-[#E2E8F0] shadow-[0_24px_60px_-30px_rgba(15,23,42,0.12)] p-6 sm:p-8 lg:p-10">
                @include('page.joki.steps.services')
                @include('page.joki.steps.details')
                @include('page.joki.steps.review')
                @include('page.joki.steps.confirmation')
                @include('page.joki.steps.send')
            </div>
        </div>
    </section>

    {{-- =====================================================
         4. WHY CHOOSE ANDREW.DEVLOG
         ===================================================== --}}
    <section id="keunggulan" class="py-16 sm:py-22 bg-white border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl space-y-2.5 mb-12" data-reveal>
                <div class="inline-flex items-center gap-2.5 font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">
                    <span class="w-5 h-0.5 rounded-full bg-[#2563EB]"></span>
                    <span>Why Choose Andrew.DevLog</span>
                </div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111827]">
                    Standar Engineering yang <span class="text-[#2563EB]">Rapi &amp; Transparan.</span>
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Setiap proyek ditangani dengan perhatian penuh pada kualitas arsitektur kode, kenyamanan pengguna, dan komunikasi yang jelas.
                </p>
            </div>

            <div data-stagger-group class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($whyChooseItems as $item)
                    <div data-stagger-item
                         class="rounded-2xl bg-[#F8FAFC] hover:bg-white border border-[#E2E8F0] hover:border-[#2563EB]/35 p-6 space-y-4 transition-all duration-250 hover:shadow-[0_16px_36px_-22px_rgba(37,99,235,0.2)]">
                        <div class="w-11 h-11 rounded-xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center">
                            <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                        </div>
                        <div class="space-y-1.5">
                            <h3 class="font-display text-lg font-bold text-[#111827] tracking-tight">{{ $item['title'] }}</h3>
                            <p class="text-sm text-[#64748B] leading-relaxed">{{ $item['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================
         5. TECHNOLOGY STACK SHOWCASE
         ===================================================== --}}
    <section id="tech-stack" class="py-14 sm:py-16 bg-[#F8FAFC] border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8" data-reveal>
                <div class="space-y-1.5">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Technology Stack</p>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">
                        Teknologi Modern yang Kami Gunakan
                    </h2>
                </div>
                <p class="text-sm text-[#64748B] max-w-md">
                    Stack teruji untuk pengembangan aplikasi web, mobile, API, dan desain antarmuka modern.
                </p>
            </div>

            <div data-stagger-group class="flex flex-wrap items-center gap-3">
                @foreach($jokiTechStack as $techName)
                    <div data-stagger-item
                         class="inline-flex items-center gap-2.5 px-4 py-3 rounded-xl bg-white border border-[#E2E8F0] hover:border-[#2563EB]/45 hover:-translate-y-0.5 hover:shadow-[0_12px_26px_-16px_rgba(37,99,235,0.35)] transition-all duration-200">
                        @include('component.tech-mark', ['name' => $techName])
                        <span class="text-sm font-semibold text-[#111827] whitespace-nowrap">{{ $techName }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================
         6. DEVELOPMENT WORKFLOW (6-STAGE TIMELINE)
            Desktop: Horizontal Timeline | Mobile: Vertical Timeline
         ===================================================== --}}
    <section id="workflow" class="py-16 sm:py-22 bg-white border-b border-[#E2E8F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto space-y-2.5 mb-14" data-reveal>
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">Development Workflow</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111827]">
                    Alur Pengerjaan Proyek yang <span class="text-[#2563EB]">Terukur.</span>
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Enam tahapan sistematis dari diskusi ide pertama hingga serah terima akhir.
                </p>
            </div>

            {{-- Desktop Horizontal Timeline (lg+) --}}
            <div class="hidden lg:block relative">
                <div aria-hidden="true" class="absolute top-6 left-8 right-8 h-0.5 bg-gradient-to-r from-[#DBEAFE] via-[#2563EB]/50 to-[#0EA5E9]/60"></div>
                <div data-stagger-group class="grid grid-cols-6 gap-5 relative z-10">
                    @foreach($workflowTimeline as $stage)
                        <div data-stagger-item class="group flex flex-col">
                            <div class="flex items-center gap-3 mb-5">
                                <div class="w-12 h-12 rounded-2xl bg-white border-2 border-[#2563EB] text-[#2563EB] group-hover:bg-[#2563EB] group-hover:text-white flex items-center justify-center font-mono text-xs font-bold shadow-[0_8px_20px_-10px_rgba(37,99,235,0.45)] transition-colors">
                                    {{ $stage['num'] }}
                                </div>
                            </div>
                            <div class="flex-1 rounded-2xl bg-[#F8FAFC] group-hover:bg-white border border-[#E2E8F0] group-hover:border-[#2563EB]/35 p-5 space-y-2 transition-all">
                                <div class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#EFF6FF] text-[#2563EB] mb-1">
                                    <i data-lucide="{{ $stage['icon'] }}" class="w-4 h-4"></i>
                                </div>
                                <h3 class="font-display text-base font-bold text-[#111827] leading-snug">{{ $stage['title'] }}</h3>
                                <p class="text-xs text-[#64748B] leading-relaxed">{{ $stage['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Mobile & Tablet Vertical Timeline (<lg) --}}
            <div class="lg:hidden relative pl-8 space-y-5 before:content-[''] before:absolute before:left-[15px] before:top-3 before:bottom-3 before:w-0.5 before:bg-gradient-to-b before:from-[#2563EB] before:via-[#0EA5E9] before:to-[#DBEAFE]">
                @foreach($workflowTimeline as $stage)
                    <div class="relative">
                        <span class="absolute -left-8 top-4 w-8 h-8 rounded-xl bg-[#2563EB] text-white font-mono text-[11px] font-bold flex items-center justify-center shadow-xs">
                            {{ $stage['num'] }}
                        </span>
                        <div class="rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] p-5 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <i data-lucide="{{ $stage['icon'] }}" class="w-4 h-4 text-[#2563EB]"></i>
                                <h3 class="font-display text-base font-bold text-[#111827]">{{ $stage['title'] }}</h3>
                            </div>
                            <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">{{ $stage['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================
         7. INTERACTIVE FAQ ACCORDION
         ===================================================== --}}
    <section id="faq" class="py-16 sm:py-22 bg-[#F8FAFC] border-b border-[#E2E8F0]">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto space-y-2.5 mb-12" data-reveal>
                <p class="font-mono text-xs font-semibold uppercase tracking-widest text-[#2563EB]">FAQ</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-[#111827]">
                    Pertanyaan yang Sering Diajukan
                </h2>
                <p class="text-sm sm:text-base text-[#64748B]">
                    Informasi ringkas mengenai alur pemesanan, teknologi, estimasi biaya, hingga dukungan pasca pengerjaan.
                </p>
            </div>

            <div x-data="{ openFaq: 0 }" class="space-y-3">
                @foreach($faqItems as $index => $faq)
                    <div class="rounded-2xl bg-white border transition-colors"
                         :class="openFaq === {{ $index }} ? 'border-[#2563EB]/45 shadow-[0_12px_30px_-20px_rgba(37,99,235,0.22)]' : 'border-[#E2E8F0] hover:border-[#CBD5E1]'">
                        <button type="button"
                                @click="openFaq = openFaq === {{ $index }} ? null : {{ $index }}"
                                :aria-expanded="(openFaq === {{ $index }}).toString()"
                                class="w-full px-5 sm:px-6 py-4 sm:py-5 flex items-center justify-between gap-4 text-left cursor-pointer">
                            <span class="font-display text-sm sm:text-base font-bold text-[#111827]"
                                  :class="openFaq === {{ $index }} ? 'text-[#2563EB]' : ''">{{ $faq['q'] }}</span>
                            <span :class="openFaq === {{ $index }} ? 'bg-[#2563EB] text-white rotate-180' : 'bg-[#F8FAFC] text-[#64748B]'"
                                  class="w-8 h-8 rounded-lg border border-[#E2E8F0] flex items-center justify-center shrink-0 transition-all duration-200">
                                <i data-lucide="chevron-down" class="w-4 h-4"></i>
                            </span>
                        </button>
                        <div x-show="openFaq === {{ $index }}"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="px-5 sm:px-6 pb-5 pt-0 text-sm text-[#64748B] leading-relaxed border-t border-[#F1F5F9]">
                            <p class="pt-3.5">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =====================================================
         8. FINAL CTA SECTION (SOFT BLUE + DECORATIVE TECH RINGS)
         ===================================================== --}}
    <section class="py-16 sm:py-22 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative rounded-3xl overflow-hidden border border-[#DBEAFE] bg-gradient-to-br from-[#EFF6FF] via-[#F8FAFC] to-[#FFFFFF] p-8 sm:p-12 lg:p-16 text-center shadow-[0_24px_60px_-30px_rgba(37,99,235,0.22)]">
                {{-- Subtle Ambient Glow & Abstract Tech Rings --}}
                <svg aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none opacity-75" viewBox="0 0 1200 400" fill="none" preserveAspectRatio="xMidYMid slice">
                    <circle cx="130" cy="70" r="140" stroke="#2563EB" stroke-opacity="0.12" stroke-width="1.2" stroke-dasharray="5 6" />
                    <circle cx="1070" cy="330" r="170" stroke="#0EA5E9" stroke-opacity="0.15" stroke-width="1.2" />
                    <circle cx="1070" cy="330" r="110" stroke="#2563EB" stroke-opacity="0.12" stroke-width="1" stroke-dasharray="4 5" />
                </svg>

                <div class="relative z-10 max-w-2xl mx-auto space-y-5">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/90 border border-[#DBEAFE] font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">
                        Andrew.DevLog Studio
                    </span>
                    <h2 class="font-display text-3xl sm:text-4xl lg:text-[2.75rem] font-bold tracking-tight text-[#111827] leading-[1.12]">
                        Ready to Build Something <span class="text-[#2563EB]">Great?</span>
                    </h2>
                    <p class="text-sm sm:text-base text-[#64748B] leading-relaxed">
                        Ceritakan ide dan kebutuhan proyek Anda. Mari diskusikan solusi digital yang tepat bersama Andrew.DevLog.
                    </p>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 pt-3">
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin berkonsultasi mengenai kebutuhan proyek pengembangan software saya.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           data-magnetic
                           class="inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-xl bg-[#0B1120] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-sm">
                            <x-brand-icon name="whatsapp" class="w-4 h-4" />
                            <span>Mulai Konsultasi</span>
                        </a>
                        <button type="button"
                                data-magnetic
                                @click="scrollToSection('project-brief-wizard')"
                                class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white hover:bg-[#F8FAFC] border border-[#E2E8F0] hover:border-[#2563EB]/40 text-[#111827] text-sm font-semibold transition-all cursor-pointer">
                            <span>Kirim Project Brief</span>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#2563EB]"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
function jokiStudioApp() {
    const activeServicesData = @js($activeServices);
    const whatsappDestination = @js(whatsapp_number());

    return {
        step: 1,
        selectedService: null,
        selectedServiceSlug: null,
        selectedPackage: null,
        stepError: '',
        errors: {},
        briefCopied: false,
        whatsappOpened: false,

        stepMeta: [
            { num: 1, label: 'Pilih Layanan' },
            { num: 2, label: 'Detail Proyek' },
            { num: 3, label: 'Review Brief' },
            { num: 4, label: 'Konfirmasi' },
            { num: 5, label: 'Kirim Brief' },
        ],

        formData: {
            title: '',
            description: '',
            deadline: '',
            urgency: '',
            pageCount: '',
            designType: '',
            designScope: '',
            apiType: '',
            endpointCount: '',
            mobilePlatform: '',
            screenCount: '',
            budget: '',
            tech: '',
            name: '',
            whatsapp: '',
        },

        services: activeServicesData.map((s) => ({
            id: s.id,
            slug: s.slug,
            title: s.title,
            desc: s.desc,
            icon: s.icon,
            price: s.price,
        })),
        services_raw: activeServicesData,
        packages: [],

        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const serviceSlug = urlParams.get('service');
            if (serviceSlug && Array.isArray(this.services_raw)) {
                const match = this.services_raw.find((s) => String(s.slug).toLowerCase() === serviceSlug.toLowerCase());
                if (match) {
                    this.selectService(match, false);
                }
            }
        },

        scrollToSection(id) {
            const el = document.getElementById(id);
            if (!el) return;
            const top = el.getBoundingClientRect().top + window.scrollY - 88;
            window.scrollTo({ top, behavior: 'smooth' });
        },

        resolveIconClass(icon) {
            if (!icon) return 'fas fa-code';
            if (icon.includes('fas ') || icon.includes('fab ') || icon.includes('far ') || icon.includes('fa-solid')) {
                return icon;
            }
            return 'fas ' + icon;
        },

        /**
         * Resolves both legacy DB slugs and modern category titles into canonical dynamic field sets.
         */
        activeServiceType() {
            const slug = String(this.selectedServiceSlug || '').toLowerCase();
            const title = String(this.getSelectedServiceTitle() || '').toLowerCase();
            const hay = `${slug} ${title}`;

            if (slug === 'bantuan-tugas-koding' || hay.includes('coding') || hay.includes('joki') || hay.includes('tugas') || hay.includes('debug')) {
                return 'coding';
            }
            if (slug === 'desain-uiux-aplikasi' || hay.includes('ui/ux') || hay.includes('uiux') || hay.includes('desain') || hay.includes('design')) {
                return 'uiux';
            }
            if (slug === 'pengembangan-api-backend' || hay.includes('api') || hay.includes('backend') || hay.includes('integrasi')) {
                return 'api';
            }
            if (slug === 'pembuatan-aplikasi-mobile' || hay.includes('mobile') || hay.includes('android') || hay.includes('flutter') || hay.includes('ios')) {
                return 'mobile';
            }
            if (hay.includes('software') || hay.includes('sistem') || hay.includes('desktop') || hay.includes('erp')) {
                return 'software';
            }
            return 'website';
        },

        getTitlePlaceholder() {
            const type = this.activeServiceType();
            const map = {
                website: 'Contoh: Website Company Profile & Portal Pemesanan Online',
                mobile: 'Contoh: Aplikasi Mobile Absensi Karyawan & Tracking Lapangan',
                software: 'Contoh: Sistem Informasi Manajemen Inventaris & Kasir',
                uiux: 'Contoh: Redesign UI/UX Aplikasi Fintech & Design System Figma',
                api: 'Contoh: Integrasi REST API Midtrans & WhatsApp Notification Service',
                coding: 'Contoh: Debugging Error Autentikasi Laravel & Optimasi Query SQL',
            };
            return map[type] || 'Contoh: Sistem Manajemen Proyek Berbasis Web';
        },

        selectService(service, scrollPackages = true) {
            this.selectedService = service.id;
            this.selectedServiceSlug = service.slug;
            this.selectedPackage = null;
            this.stepError = '';
            this.errors = {};

            const raw = this.services_raw.find((s) => s.id === service.id);
            this.packages = raw && Array.isArray(raw.packages)
                ? raw.packages.map((p) => ({
                    id: p.id,
                    title: p.title,
                    desc: p.desc,
                    features: Array.isArray(p.features) ? p.features : [],
                    price: p.price,
                }))
                : [];

            if (scrollPackages && this.packages.length > 0) {
                this.$nextTick(() => this.scrollToSection('packages-section'));
            }
        },

        pickServiceFromCatalog(serviceId) {
            const found = this.services_raw.find((s) => s.id === serviceId);
            if (found) {
                this.selectService(found, false);
                this.step = this.packages.length > 0 ? 1 : 2;
                this.$nextTick(() => {
                    this.scrollToSection('project-brief-wizard');
                    window.lucide?.createIcons();
                });
            }
        },

        pickServiceByType(typeKey) {
            const found = this.services_raw.find((s) => {
                const hay = `${s.slug || ''} ${s.title || ''}`.toLowerCase();
                if (typeKey === 'website') return hay.includes('web');
                if (typeKey === 'mobile') return hay.includes('mobile') || hay.includes('flutter');
                if (typeKey === 'software') return hay.includes('software') || hay.includes('sistem');
                if (typeKey === 'api') return hay.includes('api') || hay.includes('backend');
                if (typeKey === 'uiux') return hay.includes('ui') || hay.includes('desain') || hay.includes('design');
                return hay.includes('coding') || hay.includes('tugas');
            }) || this.services_raw[0];

            if (found) {
                this.pickServiceFromCatalog(found.id);
            }
        },

        getSelectedServiceTitle() {
            const s = this.services.find((i) => i.id === this.selectedService);
            return s ? s.title : '';
        },

        getSelectedPackageTitle() {
            if (!this.selectedPackage) return '';
            const p = this.packages.find((i) => i.id === this.selectedPackage);
            return p ? p.title : '';
        },

        clearError(field) {
            if (this.errors[field]) {
                delete this.errors[field];
            }
            if (Object.keys(this.errors).length === 0) {
                this.stepError = '';
            }
        },

        goToStep(targetStep) {
            this.stepError = '';
            this.step = targetStep;
            this.$nextTick(() => {
                this.scrollToSection('project-brief-wizard');
                window.lucide?.createIcons();
            });
        },

        nextFromStep1() {
            if (!this.selectedService) {
                this.stepError = 'Silakan pilih satu kategori layanan terlebih dahulu.';
                return;
            }
            if (this.packages.length > 0 && !this.selectedPackage) {
                this.stepError = 'Silakan pilih salah satu paket pengerjaan yang tersedia untuk layanan ini.';
                this.$nextTick(() => this.scrollToSection('packages-section'));
                return;
            }
            this.goToStep(2);
        },

        nextFromStep2() {
            const errs = {};
            const type = this.activeServiceType();

            if (!this.formData.title.trim()) {
                errs.title = 'Judul proyek atau tugas wajib diisi.';
            }

            if (type === 'website' && !this.formData.pageCount.trim()) {
                errs.pageCount = 'Estimasi jumlah halaman atau modul wajib diisi.';
            }
            if (type === 'mobile') {
                if (!this.formData.mobilePlatform) errs.mobilePlatform = 'Pilih platform target aplikasi mobile.';
                if (!this.formData.screenCount || Number(this.formData.screenCount) < 1) errs.screenCount = 'Masukkan estimasi jumlah screen.';
            }
            if (type === 'software' && !this.formData.mobilePlatform) {
                errs.mobilePlatform = 'Pilih platform target software / sistem.';
            }
            if (type === 'uiux') {
                if (!this.formData.designType) errs.designType = 'Pilih tipe desain yang dibutuhkan.';
                if (!this.formData.designScope || Number(this.formData.designScope) < 1) errs.designScope = 'Masukkan estimasi jumlah screen desain.';
            }
            if (type === 'api') {
                if (!this.formData.apiType) errs.apiType = 'Pilih tipe API yang dibutuhkan.';
                if (!this.formData.endpointCount || Number(this.formData.endpointCount) < 1) errs.endpointCount = 'Masukkan estimasi jumlah endpoint.';
            }
            if (type === 'coding') {
                if (!this.formData.tech.trim()) errs.tech = 'Sebutkan bahasa pemrograman atau teknologi terkait kendala Anda.';
                if (!this.formData.urgency) errs.urgency = 'Pilih tingkat urgensi pengerjaan.';
            } else if (!this.formData.deadline) {
                errs.deadline = 'Target selesai (deadline) wajib diisi.';
            }

            if (!this.formData.description.trim()) {
                errs.description = 'Mohon jelaskan deskripsi dan fitur utama proyek Anda.';
            }

            this.errors = errs;
            if (Object.keys(errs).length > 0) {
                this.stepError = 'Beberapa kolom wajib belum dilengkapi. Mohon periksa tanda merah di bawah.';
                return;
            }

            this.goToStep(3);
        },

        nextFromStep4() {
            const errs = {};
            const cleanedWa = this.formData.whatsapp.replace(/[^\d+]/g, '');

            if (!this.formData.name.trim()) {
                errs.name = 'Nama lengkap wajib diisi.';
            }
            if (cleanedWa.length < 9) {
                errs.whatsapp = 'Masukkan nomor WhatsApp aktif yang valid (minimal 9 digit).';
            }

            this.errors = errs;
            if (Object.keys(errs).length > 0) {
                this.stepError = 'Mohon lengkapi nama lengkap dan nomor WhatsApp aktif Anda.';
                return;
            }

            this.whatsappOpened = false;
            this.goToStep(5);
        },

        buildWhatsAppMessage() {
            const type = this.activeServiceType();
            const lines = [
                '*PROJECT BRIEF — ANDREW.DEVLOG STUDIO*',
                '',
                `Kategori Layanan : ${this.getSelectedServiceTitle()}`,
            ];

            if (this.selectedPackage) {
                lines.push(`Paket Dipilih    : ${this.getSelectedPackageTitle()}`);
            }

            lines.push(`Judul Proyek     : ${this.formData.title}`);

            if (type === 'website' && this.formData.pageCount) {
                lines.push(`Jumlah Halaman   : ${this.formData.pageCount}`);
            }
            if ((type === 'mobile' || type === 'software') && this.formData.mobilePlatform) {
                lines.push(`Platform         : ${this.formData.mobilePlatform}`);
            }
            if (type === 'mobile' && this.formData.screenCount) {
                lines.push(`Estimasi Screen  : ${this.formData.screenCount} screen`);
            }
            if (type === 'uiux') {
                if (this.formData.designType) lines.push(`Tipe Desain      : ${this.formData.designType}`);
                if (this.formData.designScope) lines.push(`Estimasi Screen  : ${this.formData.designScope} screen`);
            }
            if (type === 'api') {
                if (this.formData.apiType) lines.push(`Tipe API         : ${this.formData.apiType}`);
                if (this.formData.endpointCount) lines.push(`Estimasi Endpoint: ${this.formData.endpointCount} endpoint`);
            }

            if (this.formData.tech.trim()) {
                lines.push(`Teknologi/Bahasa : ${this.formData.tech.trim()}`);
            }
            if (this.formData.deadline) {
                lines.push(`Target Deadline  : ${this.formData.deadline}`);
            }
            if (this.formData.urgency) {
                lines.push(`Tingkat Urgensi  : ${this.formData.urgency}`);
            }
            if (this.formData.budget.trim()) {
                lines.push(`Estimasi Budget  : ${this.formData.budget.trim()}`);
            }

            lines.push('');
            lines.push('*Deskripsi & Fitur Utama:*');
            lines.push(this.formData.description.trim());
            lines.push('');
            lines.push('*Data Kontak:*');
            lines.push(`Nama     : ${this.formData.name.trim()}`);
            lines.push(`WhatsApp : ${this.formData.whatsapp.trim()}`);

            return lines.join('\n');
        },

        async copyBriefText() {
            const text = this.buildWhatsAppMessage();
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                this.briefCopied = true;
                setTimeout(() => { this.briefCopied = false; }, 2000);
            } catch (_) {}
        },

        sendOrder() {
            const msg = this.buildWhatsAppMessage();
            const waUrl = `https://wa.me/${whatsappDestination}?text=${encodeURIComponent(msg)}`;
            window.open(waUrl, '_blank', 'noopener,noreferrer');
            this.whatsappOpened = true;
        },
    };
}
</script>
@endsection
