@extends('layouts.admin')

@section('title', 'Detail Order ' . $order->order_code . ' - Admin')
@section('header_title', 'Detail Service Order')

@section('admin_content')
<x-admin.page-header
    title="Pesanan {{ $order->order_code }}"
    subtitle="Perbarui status pengerjaan &amp; verifikasi pembayaran jasa."
    :backUrl="route('admin.service_orders.index')"
    backLabel="Kembali ke Service Orders"
/>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-7 admin-card p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <p class="text-xs font-mono text-blue-600 font-bold">{{ $order->order_code }}</p>
                <h2 class="font-display text-xl font-bold text-slate-900">{{ $order->service?->name ?? 'Jasa Digital' }}</h2>
            </div>
            <span class="font-display text-2xl font-extrabold text-slate-900">{{ $order->formatted_total }}</span>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-xs text-slate-400">Nama Pelanggan</dt><dd class="font-semibold">{{ $order->customer_name }}</dd></div>
            <div><dt class="text-xs text-slate-400">Email</dt><dd class="font-semibold">{{ $order->customer_email }}</dd></div>
            <div><dt class="text-xs text-slate-400">WhatsApp</dt><dd class="font-semibold">{{ $order->customer_phone }}</dd></div>
            <div><dt class="text-xs text-slate-400">Domain &amp; Hosting</dt><dd class="font-semibold">{{ $order->domain_name ?: '-' }} ({{ $order->hosting_provider ?: '-' }})</dd></div>
        </dl>

        @if($order->project_notes)
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm">
                <p class="text-xs font-semibold text-slate-500 mb-1">Catatan Proyek</p>
                <p class="whitespace-pre-line text-slate-700">{{ $order->project_notes }}</p>
            </div>
        @endif

        <div class="pt-2">
            <a href="{{ route('client.order.show', ['orderCode' => $order->order_code, 'token' => $order->tracking_token]) }}" target="_blank" class="text-xs font-semibold text-blue-600 hover:underline">
                Buka Tautan Client Area Pelanggan &rarr;
            </a>
        </div>
    </div>

    <div class="lg:col-span-5 space-y-6">
        <form action="{{ route('admin.service_orders.update_status', $order) }}" method="POST" class="admin-card p-6 space-y-4">
            @csrf
            @method('PUT')
            <h3 class="font-display text-base font-bold text-slate-900">Ubah Status Pesanan</h3>
            <select name="status" class="admin-select">
                @foreach($statuses as $k => $lbl)
                    <option value="{{ $k }}" {{ $order->status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
            </select>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Perbarui Status</button>
        </form>

        <div class="admin-card p-6 space-y-3">
            <h3 class="font-display text-base font-bold text-slate-900">Riwayat Pembayaran</h3>
            @forelse($order->payments as $pay)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1">
                    <div class="flex justify-between font-bold">
                        <span>{{ strtoupper($pay->gateway) }} ({{ $pay->mode }})</span>
                        <span>{{ $pay->status_label }}</span>
                    </div>
                    <p class="font-mono text-slate-500">Ref: {{ $pay->payment_reference ?: '-' }}</p>
                    @if($pay->proof_note)
                        <p class="text-slate-700 bg-white border border-slate-200 rounded p-2 mt-1">Bukti: {{ $pay->proof_note }}</p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada record pembayaran.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
