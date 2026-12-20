@extends('layouts.admin')

@section('title', 'Commission Reports - Admin')
@section('header_title', 'Commission Reports')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Laporan Komisi Hostinger Affiliate</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Impor CSV atau catat laporan resmi dari dashboard Hostinger Affiliate. Komisi resmi &amp; konversi hanya valid berdasarkan data dashboard resmi Hostinger.
            </p>
        </div>
        <a href="{{ route('admin.affiliate.reports.export') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0">
            <i data-lucide="hard-drive-download" class="w-4 h-4"></i>
            <span>Ekspor CSV</span>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold text-slate-500">Klik Internal Web</p>
            <p class="font-display text-2xl font-bold text-slate-900 mt-1">{{ number_format($totals['internal_clicks']) }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold text-slate-500">Klik Dilaporkan Hostinger</p>
            <p class="font-display text-2xl font-bold text-slate-900 mt-1">{{ number_format($totals['reported_clicks']) }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold text-slate-500">Konversi Resmi</p>
            <p class="font-display text-2xl font-bold text-blue-600 mt-1">{{ number_format($totals['conversions']) }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold text-slate-500">Estimasi Komisi</p>
            <p class="font-display text-xl font-bold text-amber-600 mt-1">Rp{{ number_format($totals['estimated_commission'], 0, ',', '.') }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold text-slate-500">Approved Commission</p>
            <p class="font-display text-xl font-bold text-emerald-600 mt-1">Rp{{ number_format($totals['approved_commission'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Manual Entry -->
        <form action="{{ route('admin.affiliate.reports.store') }}" method="POST" class="admin-card p-6 space-y-4">
            @csrf
            <h2 class="font-display text-base font-bold text-slate-900">Catat Data Resmi Hostinger Affiliate</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="admin-label">Periode Laporan (YYYY-MM) *</label>
                    <input type="text" name="report_period" value="{{ now()->format('Y-m') }}" required class="admin-input font-mono">
                </div>
                <div>
                    <label class="admin-label">Campaign Code</label>
                    <input type="text" name="campaign_code" placeholder="marketplace-main" class="admin-input font-mono">
                </div>
                <div>
                    <label class="admin-label">Klik (Hostinger)</label>
                    <input type="number" name="clicks_reported" min="0" value="0" class="admin-input font-mono">
                </div>
                <div>
                    <label class="admin-label">Konversi Resmi</label>
                    <input type="number" name="conversions_count" min="0" value="0" class="admin-input font-mono">
                </div>
                <div>
                    <label class="admin-label">Estimasi Komisi (IDR)</label>
                    <input type="number" name="estimated_commission" min="0" value="0" class="admin-input font-mono">
                </div>
                <div>
                    <label class="admin-label">Approved Komisi (IDR)</label>
                    <input type="number" name="approved_commission" min="0" value="0" class="admin-input font-mono">
                </div>
            </div>
            <div>
                <label class="admin-label">Catatan</label>
                <input type="text" name="notes" placeholder="Periode pencairan / referensi laporan Hostinger" class="admin-input">
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Laporan</button>
        </form>

        <!-- CSV Import -->
        <form action="{{ route('admin.affiliate.reports.import') }}" method="POST" enctype="multipart/form-data" class="admin-card p-6 space-y-4 flex flex-col justify-between">
            @csrf
            <div class="space-y-3">
                <h2 class="font-display text-base font-bold text-slate-900">Impor CSV dari Dashboard Hostinger Affiliate</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Unggah file CSV dengan header kolom: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded">report_date,campaign_name,clicks_reported,conversions_count,estimated_commission,approved_commission,currency,notes</code>
                </p>
                <input type="file" name="csv_file" accept=".csv,text/csv" required class="admin-input text-xs">
            </div>
            <div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">Impor Laporan CSV</button>
            </div>
        </form>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-4 py-3">Campaign</th>
                        <th class="px-4 py-3">Konversi</th>
                        <th class="px-4 py-3">Estimasi</th>
                        <th class="px-4 py-3">Approved</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reports as $rep)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $rep->report_period }}</td>
                            <td class="px-4 py-3 text-xs">{{ $rep->source }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $rep->campaign_code ?: '-' }}</td>
                            <td class="px-4 py-3 font-mono font-bold">{{ $rep->conversions_count }}</td>
                            <td class="px-4 py-3 font-mono">Rp{{ number_format((float) $rep->estimated_commission, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 font-mono font-bold text-emerald-700">Rp{{ number_format((float) $rep->approved_commission, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">
                                <form action="{{ route('admin.affiliate.reports.destroy', $rep) }}" method="POST" onsubmit="return confirm('Hapus baris laporan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada data laporan komisi yang diimpor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $reports->links() }}</div>
    </div>
</div>
@endsection
