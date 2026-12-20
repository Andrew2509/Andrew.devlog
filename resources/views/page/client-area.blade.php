@extends('layouts.app')

@section('title', 'Client Area — Lacak Pesanan Jasa | Andrew.DevLog')
@section('meta_description', 'Lacak status pesanan jasa pembuatan website, setup hosting, migrasi, dan pembayaran Anda di Client Area Andrew.DevLog.')

@section('content')
<div class="relative overflow-hidden bg-gradient-to-b from-[#F8FAFC] via-white to-[#F8FAFC] text-[#0F172A] py-14 sm:py-20 min-h-[70vh]">
    <div class="absolute inset-0 bg-architectural-grid opacity-40 pointer-events-none" aria-hidden="true"></div>
    <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div class="text-center space-y-3">
            <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] text-xs font-semibold">
                <i data-lucide="package-check" class="w-3.5 h-3.5"></i>
                <span>Client Area · Andrew.DevLog</span>
            </span>
            <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight">Lacak Status Pesanan Jasa Anda</h1>
            <p class="text-sm text-[#64748B]">Masukkan Kode Pesanan (contoh: <span class="font-mono text-[#0F172A]">ADL-20261220-XXXX</span>) dan email yang digunakan saat checkout jasa Andrew.DevLog.</p>
        </div>

        @if(session('error') || $lookupError)
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-xs sm:text-sm text-rose-700 font-medium">
                {{ session('error') ?: $lookupError }}
            </div>
        @endif

        <form action="{{ route('client.area') }}" method="GET" class="rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 shadow-[0_22px_50px_-28px_rgba(15,23,42,0.14)] grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Pesanan</label>
                <input type="text" name="order_code" value="{{ request('order_code') }}" placeholder="ADL-YYYYMMDD-XXXX" required
                       class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] text-sm font-mono uppercase focus:outline-none">
            </div>
            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Pemesan</label>
                <input type="email" name="email" value="{{ request('email') }}" placeholder="nama@email.com" required
                       class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] text-sm focus:outline-none">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full h-11 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-semibold shadow-sm shadow-blue-600/20 cursor-pointer transition-colors">
                    Lacak
                </button>
            </div>
        </form>

        @if($myOrders->isNotEmpty())
            <div class="rounded-3xl bg-white border border-slate-200/90 p-6 space-y-4 shadow-2xs">
                <h2 class="font-display text-lg font-bold">Riwayat Pesanan Akun Anda</h2>
                <div class="divide-y divide-slate-100">
                    @foreach($myOrders as $ord)
                        <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-bold text-[#2563EB]">{{ $ord->order_code }}</p>
                                <p class="text-sm font-bold text-[#0F172A]">{{ $ord->service->name ?? 'Jasa Digital' }}</p>
                                <p class="text-xs text-[#64748B]">{{ $ord->created_at->format('d M Y, H:i') }} · {{ $ord->formatted_total }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $ord->status_label }}</span>
                                <a href="{{ route('client.order.show', ['orderCode' => $ord->order_code, 'token' => $ord->tracking_token]) }}"
                                   class="px-3.5 py-2 rounded-xl bg-[#0F172A] hover:bg-[#2563EB] text-white text-xs font-semibold transition-colors">Detail</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="text-center text-xs text-[#64748B]">
            Catatan: Pesanan domain &amp; hosting Hostinger dikelola langsung melalui hPanel akun Hostinger Anda.
        </div>
    </div>
</div>
@endsection
