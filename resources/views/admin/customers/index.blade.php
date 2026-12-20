@extends('layouts.admin')

@section('title', 'Customers - Admin')
@section('header_title', 'Customers')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">Daftar Pelanggan Jasa Digital</h1>
        <p class="text-sm text-slate-500 mt-0.5">Ringkasan pelanggan yang pernah memesan jasa Andrew.DevLog beserta total transaksi jasa internal.</p>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Pelanggan</th>
                        <th class="px-4 py-3.5">WhatsApp</th>
                        <th class="px-4 py-3.5">Jumlah Pesanan</th>
                        <th class="px-4 py-3.5">Total Transaksi Jasa</th>
                        <th class="px-5 py-3.5">Pesanan Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $cust)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $cust->customer_name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $cust->customer_email }}</p>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs">{{ $cust->customer_phone }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold">{{ $cust->orders_count }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold text-emerald-700">Rp{{ number_format((int) $cust->total_spend, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $cust->last_order_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada pelanggan jasa terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
