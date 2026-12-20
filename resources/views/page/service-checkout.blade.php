@extends('layouts.app')

@section('title', 'Checkout Jasa: ' . $service->name . ' | Andrew.DevLog')
@section('meta_description', 'Formulir pemesanan & checkout jasa ' . $service->name . ' oleh Andrew.DevLog Studio.')

@section('content')
<div class="bg-[#F8FAFC] text-[#111827] py-12 sm:py-16">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <nav class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('jasa.website') }}" class="hover:text-[#111827]">Jasa Digital</a>
            <span>/</span>
            <span class="font-semibold text-[#111827]">Checkout {{ $service->name }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Checkout Form -->
            <form action="{{ route('jasa.checkout.store') }}" method="POST" class="lg:col-span-7 rounded-3xl bg-white border border-slate-200 p-6 sm:p-8 space-y-5 shadow-sm">
                @csrf
                <input type="hidden" name="digital_service_id" value="{{ $service->id }}">

                <div>
                    <span class="font-mono text-[11px] font-bold uppercase tracking-wider text-[#0095FC]">Checkout Internal Andrew.DevLog</span>
                    <h1 class="font-display text-2xl font-bold text-[#111827] mt-1">Data Pemesanan Jasa</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Mode pembayaran aktif: <strong class="uppercase">{{ $paymentMode }}</strong>. Setelah checkout, Anda langsung mendapatkan kode pelacakan untuk Client Area.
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
                               class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Aktif *</label>
                        <input type="email" name="customer_email" value="{{ old('customer_email', auth()->user()->email ?? '') }}" required
                               class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor WhatsApp *</label>
                        <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="0812xxxxxxxx" required
                               class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Domain (Opsional)</label>
                        <input type="text" name="domain_name" value="{{ old('domain_name') }}" placeholder="contoh: bisnisanda.com"
                               class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Penyedia Hosting Saat Ini (Opsional)</label>
                    <input type="text" name="hosting_provider" value="{{ old('hosting_provider', 'Hostinger') }}" placeholder="Misal: Hostinger Premium / Belum punya"
                           class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan / Kebutuhan Proyek</label>
                    <textarea name="project_notes" rows="4" placeholder="Jelaskan referensi website, halaman yang diinginkan, atau detail teknis lainnya..."
                              class="w-full p-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#0095FC] focus:outline-none">{{ old('project_notes') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Metode Pembayaran Jasa Andrew.DevLog *</label>
                    <div class="space-y-2">
                        @foreach($paymentMethods as $pmKey => $pmLabel)
                            <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-[#0095FC] cursor-pointer bg-[#F8FAFC]">
                                <input type="radio" name="payment_method" value="{{ $pmKey }}" {{ old('payment_method', 'manual_transfer') === $pmKey ? 'checked' : '' }} class="text-[#FF5A00] focus:ring-[#FF5A00]">
                                <span class="text-xs sm:text-sm font-semibold text-[#111827]">{{ $pmLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Mandatory Business Model Separation Consent -->
                <label class="flex items-start gap-3 p-4 rounded-2xl bg-[#FFF3EB] border border-[#FF5A00]/30 cursor-pointer">
                    <input type="checkbox" name="agree_separation" value="1" {{ old('agree_separation') ? 'checked' : '' }} required class="mt-0.5 rounded text-[#FF5A00] focus:ring-[#FF5A00]">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        Saya memahami bahwa pembayaran ini <strong>khusus untuk jasa teknis Andrew.DevLog</strong> dan <strong>tidak termasuk biaya pembelian domain/hosting Hostinger</strong> (produk Hostinger dibayar langsung melalui website resmi Hostinger).
                    </span>
                </label>

                <button type="submit"
                        class="w-full h-12 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-sm font-bold inline-flex items-center justify-center gap-2 shadow-md shadow-[#FF5A00]/20 transition-colors cursor-pointer">
                    <span>Buat Pesanan Jasa Sekarang</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <!-- Order Summary -->
            <aside class="lg:col-span-5 space-y-5">
                <div class="rounded-3xl bg-[#111827] text-white p-6 space-y-5">
                    <div>
                        <span class="text-[11px] font-mono uppercase text-orange-300">{{ $service->category_label }}</span>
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
                            <span class="font-display text-2xl font-extrabold text-[#FF5A00]">{{ $service->formatted_price }}</span>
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
