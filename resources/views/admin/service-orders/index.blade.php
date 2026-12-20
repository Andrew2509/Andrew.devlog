@extends('layouts.admin')

@section('title', 'Service Orders - Admin')
@section('header_title', 'Service Orders')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Pesanan Jasa Digital Andrew.DevLog</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola order jasa internal (terpisah dari transaksi domain/hosting Hostinger).</p>
        </div>
        <a href="{{ route('admin.service_orders.export') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0">
            <i data-lucide="hard-drive-download" class="w-4 h-4"></i>
            <span>Ekspor CSV</span>
        </a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="admin-card p-4">
            <p class="text-xs text-slate-500">Total Order</p>
            <p class="font-display text-2xl font-bold mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-xs text-slate-500">Menunggu Bayar</p>
            <p class="font-display text-2xl font-bold text-amber-600 mt-1">{{ $summary['pending_payment'] }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-xs text-slate-500">Berjalan / Dibayar</p>
            <p class="font-display text-2xl font-bold text-blue-600 mt-1">{{ $summary['in_progress'] }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-xs text-slate-500">Selesai</p>
            <p class="font-display text-2xl font-bold text-emerald-600 mt-1">{{ $summary['completed'] }}</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-xs text-slate-500">Pendapatan Jasa Terbayar</p>
            <p class="font-display text-xl font-bold text-slate-900 mt-1">Rp{{ number_format($summary['paid_revenue'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.service_orders.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ !$statusFilter ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200' }}">Semua</a>
        @foreach($statuses as $stKey => $stLabel)
            <a href="{{ route('admin.service_orders.index', ['status' => $stKey]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $statusFilter === $stKey ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200' }}">{{ $stLabel }}</a>
        @endforeach
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3.5">Order Code</th>
                        <th class="px-4 py-3.5">Pelanggan</th>
                        <th class="px-4 py-3.5">Layanan</th>
                        <th class="px-4 py-3.5">Total</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $ord)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-blue-600">
                                {{ $ord->order_code }}
                                <span class="block text-[10px] text-slate-400 font-normal">{{ $ord->created_at->format('d M Y H:i') }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $ord->customer_name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $ord->customer_email }}</p>
                            </td>
                            <td class="px-4 py-3.5">{{ $ord->service?->name ?? '-' }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold">{{ $ord->formatted_total }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">{{ $ord->status_label }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('admin.service_orders.show', $ord) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-blue-600">Kelola</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada pesanan jasa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
