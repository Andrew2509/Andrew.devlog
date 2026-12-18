@extends('layouts.app')

@section('title', setting('site_name', 'Andrew.DevLog') . ' — Profil & Tautan Resmi')
@section('meta_description', 'Profil lengkap, layanan digital, dan tautan resmi Andrew.DevLog (' . setting('sosmed_full_name', 'Princenton Andrew Brightly Masrikat') . ').')

@section('needs_fontawesome', '1')

@section('content')
@php
    $storedLinks = setting('sosmed_links');
    $baseMetadata = [
        ['id' => 0, 'icon' => 'globe', 'icon_color' => 'text-primary'],
        ['id' => 1, 'icon' => 'fa-brands fa-whatsapp', 'icon_color' => 'text-emerald-600'],
        ['id' => 2, 'icon' => 'tag', 'icon_color' => 'text-amber-600'],
        ['id' => 3, 'icon' => 'briefcase', 'icon_color' => 'text-primary'],
        ['id' => 4, 'icon' => 'fa-brands fa-github', 'icon_color' => 'text-zinc-900'],
        ['id' => 5, 'icon' => 'fa-brands fa-linkedin-in', 'icon_color' => 'text-blue-600'],
        ['id' => 6, 'icon' => 'mail', 'icon_color' => 'text-rose-600'],
    ];

    $defaultLinks = [
        ['id' => 0, 'title' => 'Website Resmi Andrew.DevLog', 'url' => route('home')],
        ['id' => 1, 'title' => 'Konsultasi Project via WhatsApp', 'url' => whatsapp_url()],
        ['id' => 2, 'title' => 'Daftar Harga & Paket Layanan', 'url' => route('harga')],
        ['id' => 3, 'title' => 'Portofolio Project Terbaru', 'url' => route('portfolio')],
        ['id' => 4, 'title' => 'GitHub Repository', 'url' => setting('social_github') ?: 'https://github.com/AndrewMasrikat'],
        ['id' => 5, 'title' => 'LinkedIn Profile', 'url' => setting('social_linkedin') ?: 'https://linkedin.com/in/andrewmasrikat'],
        ['id' => 6, 'title' => 'Kirim Email Penawaran Kerja Sama', 'url' => 'mailto:' . site_email()],
    ];

    if ($storedLinks) {
        $parsedLinks = json_decode($storedLinks, true) ?: [];
        $links = collect($parsedLinks)->map(function ($stored) use ($baseMetadata) {
            $meta = collect($baseMetadata)->firstWhere('id', $stored['id'] ?? null);
            $merged = array_merge([
                'icon' => 'link',
                'icon_color' => 'text-zinc-600',
            ], $meta ?? [], $stored);

            // Normalize legacy /portfolio typo to /portofolio
            if (isset($merged['url']) && rtrim($merged['url'], '/') === '/portfolio') {
                $merged['url'] = route('portfolio');
            }
            return $merged;
        });
    } else {
        $links = collect($defaultLinks)->map(function ($def) use ($baseMetadata) {
            $meta = collect($baseMetadata)->firstWhere('id', $def['id']);
            return array_merge($def, $meta ?? []);
        });
    }

    $links = $links->map(function ($link) {
        $url = strtolower((string) ($link['url'] ?? ''));
        $isBisnis = in_array($link['id'] ?? -1, [0, 1, 2, 3], true)
            || str_contains($url, 'wa.me')
            || str_contains($url, 'harga')
            || str_contains($url, 'portofolio')
            || str_contains($url, 'pesan');
        $link['category'] = $isBisnis ? 'bisnis' : 'sosial';
        $link['is_external'] = str_starts_with($url, 'http') || str_starts_with($url, 'mailto:');
        return $link;
    });

    $baseServices = [
        ['id' => 'web', 'icon' => 'globe'],
        ['id' => 'app', 'icon' => 'smartphone'],
        ['id' => 'uiux', 'icon' => 'pen-tool'],
        ['id' => 'api', 'icon' => 'database'],
        ['id' => 'seo', 'icon' => 'trending-up'],
        ['id' => 'redesign', 'icon' => 'palette'],
        ['id' => 'repair', 'icon' => 'wrench'],
        ['id' => 'maintenance', 'icon' => 'shield-check'],
    ];

    $defaultServices = [
        ['id' => 'web', 'name' => 'Web Development', 'desc' => 'Pembuatan website company profile, e-commerce, landing page, hingga sistem informasi custom.'],
        ['id' => 'app', 'name' => 'Mobile App Development', 'desc' => 'Pengembangan aplikasi Android & iOS berkualitas tinggi yang responsif dan user-friendly.'],
        ['id' => 'uiux', 'name' => 'UI/UX Design', 'desc' => 'Perancangan antarmuka modern, estetis, dan terstruktur untuk pengalaman pengguna terbaik.'],
        ['id' => 'api', 'name' => 'Backend & API', 'desc' => 'Arsitektur server, manajemen database, dan integrasi RESTful API yang aman.'],
        ['id' => 'seo', 'name' => 'SEO Optimization', 'desc' => 'Optimasi teknis mesin pencari untuk meningkatkan visibilitas dan trafik organik.'],
        ['id' => 'redesign', 'name' => 'Redesign Website', 'desc' => 'Pembaruan UI/UX dan kode website lama menjadi lebih modern, cepat, dan responsif.'],
        ['id' => 'repair', 'name' => 'Perbaikan Website', 'desc' => 'Penyelesaian bug, error server, atau perbaikan layout agar website kembali optimal.'],
        ['id' => 'maintenance', 'name' => 'Maintenance Website', 'desc' => 'Pemeliharaan sistem, pembaruan keamanan, dan backup berkala untuk stabilitas jangka panjang.'],
    ];

    $storedServices = setting('sosmed_services');
    if ($storedServices) {
        $parsedServices = json_decode($storedServices, true) ?: [];
        $finalServices = collect($parsedServices)->map(function ($stored) use ($baseServices) {
            $base = collect($baseServices)->firstWhere('id', $stored['id'] ?? '');
            return array_merge(['icon' => 'star'], $base ?? [], $stored);
        });
    } else {
        $finalServices = collect($defaultServices)->map(function ($def) use ($baseServices) {
            $base = collect($baseServices)->firstWhere('id', $def['id']);
            return array_merge($def, $base ?? []);
        });
    }
@endphp

<div class="bg-[#FAFAFA] py-12 sm:py-16 border-b border-zinc-200/80" x-data="{ filter: 'semua' }">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- Profile Sidebar -->
            <aside class="lg:col-span-4 lg:sticky lg:top-24" data-hero-enter>
                <div data-tilt data-tilt-max="3.5" class="studio-card p-7 space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-zinc-950 border border-zinc-800 p-2.5 flex items-center justify-center shrink-0">
                            <img src="{{ site_logo_url() }}" alt="{{ setting('site_name') ?: 'Andrew.DevLog' }}" width="44" height="44" decoding="async" class="w-full h-full object-contain {{ setting('site_logo') ? '' : 'invert' }}">
                        </div>
                        <div class="min-w-0">
                            <h1 class="font-display text-xl font-bold text-zinc-950 tracking-tight truncate">
                                {{ setting('site_name', 'Andrew.DevLog') }}
                            </h1>
                            <p class="font-mono text-[11px] font-medium text-primary truncate">
                                {{ setting('sosmed_tagline', 'Tech Innovator & Developer') }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1 pt-4 border-t border-zinc-100">
                        <p class="text-xs font-bold text-zinc-900">{{ setting('sosmed_full_name', 'Princenton Andrew Brightly Masrikat') }}</p>
                        <p class="text-xs text-zinc-500 flex items-center gap-1.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary shrink-0"></i>
                            <span>{{ setting('sosmed_location', 'Surabaya, Indonesia') }}</span>
                        </p>
                    </div>

                    <p class="text-sm text-zinc-600 leading-relaxed whitespace-pre-line">
                        {{ setting('sosmed_about', 'Software Developer & Digital Agency yang berfokus membantu bisnis dan individu membangun website, aplikasi web/mobile, serta solusi teknologi yang terstruktur dan scalable.') }}
                    </p>

                    <div class="pt-4 border-t border-zinc-100 flex flex-col gap-2.5">
                        <a href="{{ route('pesan') }}" class="inline-flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-zinc-950 hover:bg-primary text-white text-xs font-semibold transition-colors">
                            <span>Ajukan Penawaran Proyek</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                        <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 w-full py-2.5 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-900 text-xs font-semibold transition-colors">
                            <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-600" />
                            <span>WhatsApp Langsung</span>
                        </a>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <div class="lg:col-span-8 space-y-10">

                <!-- Links Section -->
                <section class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-primary">Direktori</p>
                            <h2 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Tautan &amp; Kanal Resmi</h2>
                        </div>

                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-white border border-zinc-200 w-fit">
                            <button type="button" @click="filter = 'semua'"
                                    :class="filter === 'semua' ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:text-zinc-950'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                Semua
                            </button>
                            <button type="button" @click="filter = 'bisnis'"
                                    :class="filter === 'bisnis' ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:text-zinc-950'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                Bisnis
                            </button>
                            <button type="button" @click="filter = 'sosial'"
                                    :class="filter === 'sosial' ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:text-zinc-950'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer">
                                Sosial
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach($links as $link)
                            <a href="{{ $link['url'] }}"
                               @if($link['is_external']) target="_blank" rel="noopener noreferrer" @endif
                               x-show="filter === 'semua' || filter === @js($link['category'])"
                               x-transition
                               data-tilt
                               data-tilt-max="3.5"
                               data-cursor="Buka"
                               class="studio-card studio-card-hover p-4 flex items-center gap-3.5 group">
                                <div class="w-10 h-10 rounded-xl bg-zinc-50 border border-zinc-200 flex items-center justify-center shrink-0">
                                    @if(str_contains($link['icon'], 'fa-'))
                                        <i class="{{ $link['icon'] }} {{ $link['icon_color'] }} text-base"></i>
                                    @else
                                        <i data-lucide="{{ $link['icon'] }}" class="w-4.5 h-4.5 {{ $link['icon_color'] }}"></i>
                                    @endif
                                </div>
                                <span class="text-sm font-semibold text-zinc-900 group-hover:text-primary transition-colors flex-1 min-w-0 truncate">
                                    {{ $link['title'] }}
                                </span>
                                <i data-lucide="arrow-up-right" class="w-4 h-4 text-zinc-400 group-hover:text-primary shrink-0"></i>
                            </a>
                        @endforeach
                    </div>
                </section>

                <!-- Services Grid -->
                <section class="space-y-5">
                    <div>
                        <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-primary">Kapabilitas</p>
                        <h2 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Bidang Layanan</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($finalServices as $item)
                            <div class="studio-card p-6 space-y-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-primary-50 border border-primary-100 text-primary flex items-center justify-center shrink-0">
                                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i>
                                    </div>
                                    <h3 class="font-display text-base font-bold text-zinc-950">{{ $item['name'] }}</h3>
                                </div>
                                <p class="text-sm text-zinc-600 leading-relaxed">{{ $item['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
