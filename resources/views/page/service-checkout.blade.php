@extends('layouts.app')

@section('title', 'Checkout Jasa: ' . $service->name . ' | Andrew.DevLog')
@section('meta_description', 'Formulir pemesanan & checkout jasa ' . $service->name . ' oleh Andrew.DevLog Studio.')

@section('content')
<div class="bg-[#F8FAFC] text-[#0F172A] py-12 sm:py-16">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <nav class="flex items-center gap-2 text-xs font-medium text-[#64748B]">
            <a href="{{ route('home') }}" class="hover:text-[#2563EB]">Beranda</a>
            <span class="text-slate-300">/</span>
            <a href="{{ route('jasa.website') }}" class="hover:text-[#2563EB]">Jasa Digital</a>
            <span class="text-slate-300">/</span>
            <span class="font-semibold text-[#0F172A]">Checkout {{ $service->name }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Checkout Form -->
            <form action="{{ route('jasa.checkout.store') }}" method="POST" class="lg:col-span-7 rounded-3xl bg-white border border-slate-200/90 p-6 sm:p-8 space-y-5 shadow-2xs">
                @csrf
                <input type="hidden" name="digital_service_id" value="{{ $service->id }}">

                <div>
                    <span class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]">Checkout Internal Andrew.DevLog</span>
                    <h1 class="font-display text-2xl font-bold text-[#0F172A] mt-1">Data Pemesanan Jasa</h1>
                    <p class="text-xs text-[#64748B] mt-1">
                        Mode pembayaran aktif: <strong class="uppercase text-[#0F172A]">{{ $paymentMode }}</strong>. Setelah checkout, Anda langsung mendapatkan kode pelacakan untuk Client Area.
                    </p>
                </div>

                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-700 space-y-1">
                        @foreach($errors->all() as $err)
                            <p>&bull; {{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap *</label>
                        <input type="text" name="customer_name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Aktif *</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor WhatsApp *</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="0812xxxxxxxx" required
                               class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Domain (Opsional)</label>
                        <input type="text" name="domain_name" value="{{ old('domain_name') }}" placeholder="contoh: bisnisanda.com"
                               class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Penyedia Hosting Saat Ini (Opsional)</label>
                    <input type="text" name="hosting_provider" value="{{ old('hosting_provider', 'Hostinger') }}" placeholder="Misal: Hostinger Premium / Belum punya"
                           class="w-full h-11 px-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Kebutuhan Proyek</label>
                    <textarea name="project_notes" rows="4" placeholder="Jelaskan referensi website, halaman yang diinginkan, atau detail teknis lainnya..."
                              class="w-full p-3.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 text-sm focus:outline-none">{{ old('project_notes') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Metode Pembayaran Jasa Andrew.DevLog *</label>
                    <div class="space-y-2">
                        @foreach($paymentMethods as $pmKey => $pmLabel)
                            <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-[#2563EB] cursor-pointer bg-[#F8FAFC]">
                                <input type="radio" name="payment_method" value="{{ $pmKey }}" {{ old('payment_method', 'manual_transfer') === $pmKey ? 'checked' : '' }} class="text-[#2563EB] focus:ring-[#2563EB]">
                                <span class="text-xs sm:text-sm font-semibold text-[#0F172A]">{{ $pmLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Mandatory Business Model Separation Consent -->
                <label class="flex items-start gap-3 p-4 rounded-2xl bg-[#EFF6FF] border border-[#BFDBFE] cursor-pointer">
                    <input type="checkbox" name="agree_separation" value="1" {{ old('agree_separation') ? 'checked' : '' }} required class="mt-0.5 rounded text-[#2563EB] focus:ring-[#2563EB]">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        Saya memahami bahwa pembayaran ini <strong class="text-[#0F172A]">khusus untuk jasa teknis Andrew.DevLog</strong> dan <strong class="text-[#0F172A]">tidak termasuk biaya pembelian domain/hosting Hostinger</strong> (produk Hostinger dibayar langsung melalui website resmi Hostinger).
                    </span>
                </label>

                <button type="submit"
                        class="w-full h-12 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold inline-flex items-center justify-center gap-2 shadow-sm shadow-blue-600/25 transition-colors cursor-pointer">
                    <span>Buat Pesanan Jasa Sekarang</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <!-- Order Summary -->
            <aside class="lg:col-span-5 space-y-5">
                <div class="rounded-3xl bg-[#0F172A] text-white p-6 space-y-5 border border-slate-800">
                    <div>
                        <span class="text-[11px] font-mono uppercase text-[#7DD3FC]">{{ $service->category_label }}</span>
                        <h2 class="font-display text-xl font-bold mt-1">{{ $service->name }}</h2>
                        <p class="text-xs text-slate-300 mt-1">{{ $service->short_description }}</p>
                    </div>

                    <div class="py-4 border-y border-slate-800 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Estimasi Pengerjaan</span>
                            <span class="font-semibold">{{ $service->estimated_days }}</span>
                        </div>
                        <div class="flex justify-between items-baseline">
                            <span class="text-slate-400">Total Biaya Jasa</span>
                            <span class="font-display text-2xl font-bold text-[#7DD3FC]">{{ $service->formatted_price }}</span>
                        </div>
                    </div>

                    @if(!empty($service->deliverables))
                        <div class="space-y-2">
                            <p class="text-xs font-mono uppercase text-slate-400">Yang Termasuk</p>
                            <ul class="space-y-1.5 text-xs text-slate-200">
                                @foreach($service->deliverables as $del)
                                    <li class="flex items-start gap-2">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-400 shrink-0 mt-0.5"></i>
                                        <span>{{ $del }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                @include('component.affiliate-disclosure', ['disclosure' => $disclosure])
            </aside>
        </div>
    </div>
</div>
@endsection
