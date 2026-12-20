@extends('layouts.admin')

@section('title', 'Dashboard Overview - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Dashboard')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate">Dashboard Overview</span>
@endsection

@section('admin_content')
@php
    $trend = $stats['monthly_trend'] ?? [];
    $maxTrend = 1;
    foreach ($trend as $point) {
        $maxTrend = max($maxTrend, (int) $point['inquiries'], (int) $point['portfolios']);
    }
    $totalTrendEvents = collect($trend)->sum(fn ($p) => $p['inquiries'] + $p['portfolios']);
    $integrations = $stats['integrations'] ?? [];
    $maxCategoryTotal = max(1, (int) optional($stats['portfolio_by_category']->first())->total);
@endphp

<x-admin.page-header
    title="Dashboard Overview"
    subtitle="Ringkasan data aktual konten studio, pesan masuk, dan status integrasi sistem."
>
    <x-slot:actions>
        <a href="{{ route('admin.portfolio.create') }}" class="admin-btn-secondary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Project Baru</span>
        </a>
        <a href="{{ route('admin.pricing.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Paket Harga</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Primary KPI Cards (100% Real DB Telemetry) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <x-admin.stat-card
        label="Total Portfolio"
        :value="number_format($stats['total_portfolio'])"
        icon="briefcase"
        tone="blue"
        :subtext="$stats['featured_portfolio'] . ' project ditandai Featured'"
        :href="route('admin.portfolio.index')"
    />

    <x-admin.stat-card
        label="Pesan Masuk (Inbox)"
        :value="number_format($stats['total_inquiries'])"
        icon="inbox"
        :tone="$stats['new_inquiries_count'] > 0 ? 'amber' : 'emerald'"
        :badge="$stats['new_inquiries_count'] > 0 ? $stats['new_inquiries_count'] . ' Baru' : 'Semua Dibaca'"
        :subtext="$stats['read_inquiries_count'] . ' pesan sudah ditinjau'"
        :href="route('admin.inquiries.index')"
    />

    <x-admin.stat-card
        label="Paket Harga & Kategori"
        :value="number_format($stats['total_prices'])"
        icon="credit-card"
        tone="sky"
        :subtext="$stats['total_categories'] . ' kategori · ' . $stats['popular_prices_count'] . ' paket populer'"
        :href="route('admin.pricing.index')"
    />

    <x-admin.stat-card
        label="Mitra & Tech Stack"
        :value="number_format($stats['total_clients'])"
        icon="handshake"
        tone="emerald"
        :subtext="$stats['partners_count'] . ' mitra · ' . $stats['techs_count'] . ' teknologi'"
        :href="route('admin.clients.index')"
    />
</div>

{{-- Secondary Marketplace & Affiliate Telemetry Strip --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <a href="{{ route('admin.affiliate.analytics') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                <i data-lucide="trending-up" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Klik Affiliate (30 Hari)</p>
                <p class="text-sm font-bold text-slate-900 tabular-nums">
                    {{ number_format($stats['affiliate_clicks_30d'] ?? 0) }} Klik
                    <span class="text-xs font-normal text-slate-400">({{ ($integrations['hostinger_affiliate_configured'] ?? false) ? 'Affiliate Aktif' : 'Perlu Referral URL' }})</span>
                </p>
            </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
    </a>

    <a href="{{ route('admin.hosting.index') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                <i data-lucide="server" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Katalog Hosting &amp; Jasa</p>
                <p class="text-sm font-bold text-slate-900 tabular-nums">
                    {{ $stats['hosting_packages_active'] ?? 0 }} Hosting · {{ $stats['digital_services_active'] ?? 0 }} Jasa
                </p>
            </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
    </a>

    <a href="{{ route('admin.service_orders.index') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Pesanan Jasa Digital</p>
                <p class="text-sm font-bold text-slate-900 tabular-nums">
                    {{ $stats['service_orders_total'] ?? 0 }} Order
                    <span class="text-xs font-normal text-slate-400">({{ $stats['service_orders_pending'] ?? 0 }} pending bayar)</span>
                </p>
            </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
    </a>
</div>

{{-- Secondary Studio Inventory Strip --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <a href="{{ route('admin.templates.index') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                <i data-lucide="file-code-2" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Katalog Template</p>
                <p class="text-sm font-bold text-slate-900 tabular-nums">
                    {{ $stats['total_templates'] }} Template
                    <span class="text-xs font-normal text-slate-400">({{ $stats['active_templates'] }} aktif)</span>
                </p>
            </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
    </a>

    <a href="{{ route('admin.joki.index') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                <i data-lucide="terminal" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Layanan Joki</p>
                <p class="text-sm font-bold text-slate-900 tabular-nums">
                    {{ $stats['total_joki_services'] }} Layanan
                    <span class="text-xs font-normal text-slate-400">({{ $stats['total_joki_packages'] }} paket)</span>
                </p>
            </div>
        </div>
        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 shrink-0"></i>
    </a>

    <a href="{{ route('admin.blogger.index') }}" class="admin-card-interactive px-5 py-4 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                <i data-lucide="book-open" class="w-4 h-4"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">Publikasi Blog</p>
                <p class="text-sm font-bold text-slate-900">
                    @if(!empty($integrations['blogger_configured']))
                        Blogger API Aktif
                    @else
                        Belum Terhubung
                    @endif
                </p>
            </div>
        </div>
        <x-admin.status-badge :variant="!empty($integrations['blogger_configured']) ? 'success' : 'warning'" dot>
            {{ !empty($integrations['blogger_configured']) ? 'Aktif' : 'Setup' }}
        </x-admin.status-badge>
    </a>
</div>

{{-- Analytics & System Status Row --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    {{-- 6-Month Real Database Activity Chart --}}
    <div class="lg:col-span-8 admin-card p-6 flex flex-col">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <div>
                <h2 class="font-display text-base font-bold text-slate-900">Tren Aktivitas 6 Bulan Terakhir</h2>
                <p class="text-xs text-slate-500 mt-0.5">Perbandingan pesan masuk dan publikasi portfolio berdasarkan data database.</p>
            </div>
            <div class="flex items-center gap-4 text-xs font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-blue-600"></span>
                    Pesan Masuk
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-xs bg-sky-400"></span>
                    Portfolio Baru
                </span>
            </div>
        </div>

        @if($totalTrendEvents > 0)
            <div class="flex-1 flex flex-col justify-end">
                <div class="grid grid-cols-6 gap-3 sm:gap-5 items-end h-52 pt-6 pb-2 border-b border-slate-100">
                    @foreach($trend as $point)
                        @php
                            $inqPct = $point['inquiries'] > 0 ? max(8, round(($point['inquiries'] / $maxTrend) * 100)) : 0;
                            $portPct = $point['portfolios'] > 0 ? max(8, round(($point['portfolios'] / $maxTrend) * 100)) : 0;
                        @endphp
                        <div class="flex flex-col items-center h-full justify-end group">
                            <div class="w-full flex items-end justify-center gap-1.5 sm:gap-2 h-full">
                                <div class="flex flex-col items-center justify-end h-full w-4 sm:w-6">
                                    <span class="text-[10px] font-mono font-semibold text-slate-500 mb-1 opacity-80 group-hover:opacity-100 tabular-nums">{{ $point['inquiries'] }}</span>
                                    <div
                                        class="w-full rounded-t-md bg-blue-600 transition-all duration-300 group-hover:bg-blue-700"
                                        style="height: {{ $inqPct }}%; min-height: {{ $point['inquiries'] > 0 ? '6px' : '2px' }}; opacity: {{ $point['inquiries'] > 0 ? '1' : '0.15' }};"
                                        title="{{ $point['label'] }}: {{ $point['inquiries'] }} pesan masuk"
                                    ></div>
                                </div>
                                <div class="flex flex-col items-center justify-end h-full w-4 sm:w-6">
                                    <span class="text-[10px] font-mono font-semibold text-slate-500 mb-1 opacity-80 group-hover:opacity-100 tabular-nums">{{ $point['portfolios'] }}</span>
                                    <div
                                        class="w-full rounded-t-md bg-sky-400 transition-all duration-300 group-hover:bg-sky-500"
                                        style="height: {{ $portPct }}%; min-height: {{ $point['portfolios'] > 0 ? '6px' : '2px' }}; opacity: {{ $point['portfolios'] > 0 ? '1' : '0.15' }};"
                                        title="{{ $point['label'] }}: {{ $point['portfolios'] }} portfolio"
                                    ></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="grid grid-cols-6 gap-3 sm:gap-5 pt-2.5">
                    @foreach($trend as $point)
                        <span class="text-center text-[11px] font-medium text-slate-500 truncate">{{ $point['short_label'] }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <x-admin.empty-state
                icon="trending-up"
                title="Belum ada aktivitas dalam 6 bulan terakhir"
                description="Grafik otomatis terisi ketika ada pesan klien masuk atau proyek portfolio baru ditambahkan."
                class="py-10"
            />
        @endif
    </div>

    {{-- Right Column: Portfolio Breakdown & Real System Health --}}
    <div class="lg:col-span-4 space-y-6">
        {{-- Category Distribution --}}
        <div class="admin-card p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-sm font-bold text-slate-900">Kategori Portfolio</h2>
                <a href="{{ route('admin.portfolio.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Kelola</a>
            </div>

            @if($stats['portfolio_by_category']->isNotEmpty())
                <div class="space-y-3.5">
                    @foreach($stats['portfolio_by_category'] as $row)
                        @php
                            $barWidth = max(10, round(($row->total / $maxCategoryTotal) * 100));
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-medium text-slate-700 truncate pr-3">{{ $row->category }}</span>
                                <span class="font-mono font-semibold text-slate-500 tabular-nums">{{ $row->total }}</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-blue-600" style="width: {{ $barWidth }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 py-4 text-center">Belum ada data kategori portfolio.</p>
            @endif
        </div>

        {{-- Real Integration & System Status --}}
        <div class="admin-card p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-sm font-bold text-slate-900">Status Integrasi</h2>
                <a href="{{ route('admin.settings.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Konfigurasi</a>
            </div>

            <div class="divide-y divide-slate-100 text-xs">
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-slate-700 font-medium">
                        <i data-lucide="database" class="w-4 h-4 text-slate-400"></i>
                        Database Utama
                    </span>
                    <x-admin.status-badge variant="success" dot>Terhubung</x-admin.status-badge>
                </div>

                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-slate-700 font-medium">
                        <i data-lucide="book-open" class="w-4 h-4 text-slate-400"></i>
                        Google Blogger API
                    </span>
                    @if(!empty($integrations['blogger_configured']))
                        <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                    @else
                        <x-admin.status-badge variant="warning" dot>Belum Diatur</x-admin.status-badge>
                    @endif
                </div>

                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-slate-700 font-medium">
                        <i data-lucide="message-circle" class="w-4 h-4 text-slate-400"></i>
                        Orbit WhatsApp API
                    </span>
                    @if(!empty($integrations['orbit_wa_configured']))
                        <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                    @else
                        <x-admin.status-badge variant="neutral" dot>Belum Diatur</x-admin.status-badge>
                    @endif
                </div>

                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-slate-700 font-medium">
                        <i data-lucide="bot" class="w-4 h-4 text-slate-400"></i>
                        OpenRouter AI Chat
                    </span>
                    @if(!empty($integrations['openrouter_configured']))
                        <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                    @else
                        <x-admin.status-badge variant="warning" dot>Perlu Key</x-admin.status-badge>
                    @endif
                </div>

                <div class="pt-2.5 flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-slate-700 font-medium">
                        <i data-lucide="star" class="w-4 h-4 text-slate-400"></i>
                        Google Reviews Embed
                    </span>
                    @if(!empty($integrations['google_reviews_configured']))
                        <x-admin.status-badge variant="success" dot>Tersedia</x-admin.status-badge>
                    @else
                        <x-admin.status-badge variant="neutral" dot>Opsional</x-admin.status-badge>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Recent Data Row: Latest Portfolios & Latest Inquiries --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Latest Portfolios --}}
    <div class="lg:col-span-7 admin-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Portfolio Terbaru</h2>
                <p class="text-xs text-slate-500">5 proyek terakhir yang dipublikasikan.</p>
            </div>
            <a href="{{ route('admin.portfolio.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Lihat Semua &rarr;</a>
        </div>

        @if($stats['latest_portfolios']->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Proyek</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['latest_portfolios'] as $portfolio)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3 min-w-[180px]">
                                        <div class="w-11 h-9 rounded-lg border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center shrink-0">
                                            @if($portfolio->image_url)
                                                <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="w-full h-full object-cover" loading="lazy">
                                            @else
                                                <i data-lucide="image" class="w-4 h-4 text-slate-400"></i>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate max-w-[200px]">{{ $portfolio->title }}</p>
                                            <p class="text-xs text-slate-400 font-mono">{{ $portfolio->created_at->format('d M Y') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <x-admin.status-badge variant="neutral">{{ $portfolio->category }}</x-admin.status-badge>
                                </td>
                                <td>
                                    @if($portfolio->is_featured)
                                        <x-admin.status-badge variant="primary" dot>Featured</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="neutral">Standard</x-admin.status-badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.portfolio.edit', $portfolio) }}" class="admin-icon-btn" title="Edit proyek">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-admin.empty-state
                icon="briefcase"
                title="Belum ada project portfolio"
                description="Tambahkan karya pertama Anda untuk ditampilkan di website studio."
                :actionUrl="route('admin.portfolio.create')"
                actionLabel="Tambah Project"
            />
        @endif
    </div>

    {{-- Latest Inquiries --}}
    <div class="lg:col-span-5 admin-card overflow-hidden flex flex-col">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-sm font-bold text-slate-900">Pesan Masuk Terbaru</h2>
                <p class="text-xs text-slate-500">Permintaan konsultasi dari halaman publik.</p>
            </div>
            <a href="{{ route('admin.inquiries.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Buka Inbox &rarr;</a>
        </div>

        @if($stats['latest_inquiries']->isNotEmpty())
            <div class="divide-y divide-slate-100 flex-1">
                @foreach($stats['latest_inquiries'] as $inquiry)
                    <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="flex items-start gap-3.5 px-6 py-4 hover:bg-slate-50 transition-colors">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $inquiry->status === 'new' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ strtoupper(mb_substr($inquiry->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-900 truncate flex items-center gap-1.5">
                                    <span>{{ $inquiry->name }}</span>
                                    @if($inquiry->status === 'new')
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0" title="Belum dibaca"></span>
                                    @endif
                                </p>
                                <span class="text-[11px] text-slate-400 shrink-0">{{ $inquiry->created_at->diffForHumans(null, true) }}</span>
                            </div>
                            <p class="text-xs font-medium text-blue-600 truncate mt-0.5">
                                {{ $inquiry->service_name ?: ($inquiry->serviceCategory->name ?? 'Konsultasi Umum') }}
                            </p>
                            <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $inquiry->message }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <x-admin.empty-state
                icon="inbox"
                title="Inbox masih kosong"
                description="Pesan klien yang dikirim melalui formulir konsultasi akan muncul di sini."
            />
        @endif
    </div>
</div>
@endsection
