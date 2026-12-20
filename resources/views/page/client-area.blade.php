@extends('layouts.app')

@section('title', 'Client Area — Lacak Pesanan Jasa | Andrew.DevLog')
@section('meta_description', 'Lacak status pesanan jasa pembuatan website, setup hosting, migrasi, dan pembayaran Anda di Client Area Andrew.DevLog.')

@section('content')
<div class="bg-[#F8FAFC] text-[#111827] py-14 sm:py-20 min-h-[70vh]">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="text-center space-y-2">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#EFF6FF] text-[#0095FC] text-xs font-mono font-semibold">
                <i data-lucide="package-check" class="w-3.5 h-3.5"></i>
                <span>CLIENT AREA — ANDREW.DEVLOG</span>
            </span>
            <h1 class="font-display text-3xl sm:text-4xl font-extrabold">Lacak Status Pesanan Jasa Anda</h1>
            <p class="text-sm text-slate-600">Masukkan Kode Pesanan (contoh: <span class="font-mono">ADL-20261220-XXXXXX</span>) dan email yang digunakan saat checkout jasa Andrew.DevLog.</p>
        </div>

        @if(session('error') || $lookupError)
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs sm:text-sm text-rose-700 font-medium">
                {{ session('error') ?: $lookupError }}
            </div>
        @endif

        <form action="{{ route('client.area') }}" method="GET" class="rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 shadow-sm grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Pesanan</label>
                <input type="text" name="order_code" value="{{ request('order_code') }}" placeholder="ADL-YYYYMMDD-XXXXXX" required
                       class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm font-mono uppercase focus:border-[#FF5A00] focus:outline-none">
            </div>
            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Pemesan</label>
                <input type="email" name="email" value="{{ request('email') }}" placeholder="nama@email.com" required
                       class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#FF5A00] focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full h-11 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold cursor-pointer transition-colors">
                    Lacak
                </button>
            </div>
        </form>

        @if($myOrders->isNotEmpty())
            <div class="rounded-3xl bg-white border border-slate-200 p-6 space-y-4">
                <h2 class="font-display text-lg font-bold">Riwayat Pesanan Akun Anda</h2>
                <div class="divide-y divide-slate-100">
                    @foreach($myOrders as $ord)
                        <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-bold text-[#0095FC]">{{ $ord->order_code }}</p>
                                <p class="text-sm font-bold text-[#111827]">{{ $ord->service->name ?? 'Jasa Digital' }}</p>
                                <p class="text-xs text-slate-500">{{ $ord->created_at->format('d M Y, H:i') }} · {{ $ord->formatted_total }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $ord->status_label }}</span>
                                <a href="{{ route('client.order.show', ['orderCode' => $ord->order_code, 'token' => $ord->tracking_token]) }}"
                                   class="px-3.5 py-2 rounded-xl bg-[#111827] text-white text-xs font-bold hover:bg-[#0095FC]">Detail</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="text-center text-xs text-slate-500">
            Catatan: Pesanan domain &amp; hosting Hostinger dikelola langsung melalui hPanel akun Hostinger Anda.
        </div>
    </div>
</div>
@endsection
