@extends('layouts.admin')

@section('title', 'Click Analytics - Admin')
@section('header_title', 'Click Analytics')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Analitik Klik Affiliate Internal</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Metrik klik keluar menuju Hostinger dalam {{ $days }} hari terakhir. <strong>Catatan:</strong> Klik internal bukan bukti penjualan/komisi — verifikasi komisi dilakukan melalui dashboard resmi Hostinger Affiliate.
            </p>
        </div>
        <div class="flex items-center gap-2">
            @foreach([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari'] as $d => $lbl)
                <a href="{{ route('admin.affiliate.analytics', ['days' => $d]) }}"
                   class="px-3 py-2 rounded-xl text-xs font-semibold border {{ $days === $d ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200' }}">
                    {{ $lbl }}
                </a>
            @endforeach
            <a href="{{ route('admin.affiliate.analytics.export', ['days' => $days]) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                <i data-lucide="hard-drive-download" class="w-4 h-4"></i>
                <span>Ekspor CSV</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="admin-card p-5">
            <p class="text-xs font-semibold text-slate-500">Total Klik ({{ $days }} Hari)</p>
            <p class="font-display text-3xl font-bold text-slate-900 mt-1">{{ number_format($summary['total_clicks']) }}</p>
        </div>
        <div class="admin-card p-5">
            <p class="text-xs font-semibold text-slate-500">Unique Clicks (Visitor Hash)</p>
            <p class="font-display text-3xl font-bold text-blue-600 mt-1">{{ number_format($summary['unique_clicks']) }}</p>
        </div>
        <div class="admin-card p-5">
            <p class="text-xs font-semibold text-slate-500">Produk Terbanyak Diklik</p>
            <p class="text-sm font-bold text-slate-900 mt-2 truncate">{{ optional($summary['per_product']->first())->product_name ?? 'Belum ada klik' }}</p>
        </div>
        <div class="admin-card p-5">
            <p class="text-xs font-semibold text-slate-500">Perangkat Dominan</p>
            <p class="text-sm font-bold text-slate-900 mt-2 uppercase">{{ optional($summary['by_device']->first())->device_type ?? '-' }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="admin-card p-5 space-y-3">
            <h2 class="font-display text-sm font-bold text-slate-900">Klik per Produk</h2>
            @forelse($summary['per_product'] as $row)
                <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100">
                    <span class="font-medium text-slate-700 truncate pr-2">{{ $row->product_name }} <span class="text-slate-400">({{ $row->product_type }})</span></span>
                    <span class="font-mono font-bold text-slate-900">{{ $row->total_clicks }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada data klik.</p>
            @endforelse
        </div>

        <div class="admin-card p-5 space-y-3">
            <h2 class="font-display text-sm font-bold text-slate-900">Klik per Campaign</h2>
            @forelse($summary['per_campaign'] as $row)
                <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100">
                    <span class="font-medium text-slate-700 truncate pr-2">{{ $row->campaign_code }}</span>
                    <span class="font-mono font-bold text-slate-900">{{ $row->total_clicks }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada data campaign.</p>
            @endforelse
        </div>

        <div class="admin-card p-5 space-y-3">
            <h2 class="font-display text-sm font-bold text-slate-900">Klik per Halaman Asal</h2>
            @forelse($summary['per_page'] as $row)
                <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100">
                    <span class="font-mono text-slate-600 truncate pr-2">{{ $row->source_page }}</span>
                    <span class="font-mono font-bold text-slate-900">{{ $row->total_clicks }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada data halaman.</p>
            @endforelse
        </div>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-display text-sm font-bold text-slate-900">Log Klik Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Halaman Asal</th>
                        <th class="px-4 py-3">Perangkat</th>
                        <th class="px-4 py-3">Sumber Traffic</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentClicks as $click)
                        <tr>
                            <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap">{{ optional($click->clicked_at)->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $click->product_name }} <span class="text-slate-400">({{ $click->product_type }})</span></td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $click->source_page ?: '-' }}</td>
                            <td class="px-4 py-3 uppercase text-slate-600">{{ $click->device_type }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $click->traffic_source ?: 'direct' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada klik tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $recentClicks->links() }}</div>
    </div>
</div>
@endsection
