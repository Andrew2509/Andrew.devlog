@extends('layouts.app')

@section('title', 'Pesanan ' . $order->order_code . ' | Client Area Andrew.DevLog')
@section('meta_description', 'Detail status pesanan jasa digital ' . $order->order_code . ' di Andrew.DevLog.')

@section('content')
<div class="bg-[#F8FAFC] text-[#111827] py-12 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <a href="{{ route('client.area') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-[#111827]">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Client Area</span>
        </a>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-5 py-4 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-[#111827] text-white p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-mono text-xs text-orange-300">KODE PESANAN JASA</p>
                    <h1 class="font-display text-2xl sm:text-3xl font-extrabold mt-1">{{ $order->order_code }}</h1>
                    <p class="text-xs text-slate-300 mt-1">{{ $order->service->name ?? 'Jasa Digital Andrew.DevLog' }}</p>
                </div>
                <div class="text-right">
                    <span class="inline-flex px-3.5 py-1.5 rounded-full text-xs font-bold {{ $order->status === 'completed' ? 'bg-emerald-500/20 text-emerald-300' : ($order->status === 'paid' || $order->status === 'in_progress' ? 'bg-[#0095FC]/25 text-sky-200' : 'bg-[#FF5A00]/25 text-orange-200') }}">
                        {{ $order->status_label }}
                    </span>
                    <p class="font-display text-2xl font-extrabold text-white mt-2">{{ $order->formatted_total }}</p>
                </div>
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4">
                        <dt class="text-xs text-slate-500">Pemesan</dt>
                        <dd class="font-bold mt-0.5">{{ $order->customer_name }}</dd>
                        <dd class="text-xs text-slate-500">{{ $order->customer_email }} · {{ $order->customer_phone }}</dd>
                    </div>
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4">
                        <dt class="text-xs text-slate-500">Domain &amp; Hosting</dt>
                        <dd class="font-bold mt-0.5">{{ $order->domain_name ?: 'Belum ditentukan' }}</dd>
                        <dd class="text-xs text-slate-500">Provider: {{ $order->hosting_provider ?: '-' }}</dd>
                    </div>
                </dl>

                @if($order->project_notes)
                    <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200 p-4 text-sm">
                        <p class="text-xs font-semibold text-slate-500 mb-1">Catatan Proyek</p>
                        <p class="text-slate-700 whitespace-pre-line">{{ $order->project_notes }}</p>
                    </div>
                @endif

                <!-- Payment Section -->
                <div class="rounded-2xl border border-slate-200 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-base font-bold">Status Pembayaran Jasa</h2>
                        @if($order->latestPayment)
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-mono font-semibold">
                                {{ $order->latestPayment->status_label }} ({{ strtoupper($order->latestPayment->mode) }})
                            </span>
                        @endif
                    </div>

                    @if($order->status === 'pending_payment')
                        <div class="rounded-xl bg-[#FFF3EB] border border-[#FF5A00]/30 p-4 text-xs text-slate-700 leading-relaxed">
                            <p class="font-bold text-[#111827] mb-1">Instruksi Pembayaran Jasa Andrew.DevLog:</p>
                            <p>{{ $paymentInstructions }}</p>
                        </div>

                        <form action="{{ route('client.order.proof', $order->order_code) }}" method="POST" class="space-y-3">
                            @csrf
                            <input type="hidden" name="token" value="{{ $order->tracking_token }}">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Referensi / Bukti Transfer</label>
                                <input type="text" name="proof_note" required placeholder="Contoh: Transfer BCA a.n Budi Rp350.000 tgl 20 Des, Ref 88219"
                                       class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:border-[#FF5A00] focus:outline-none">
                            </div>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#FF5A00] hover:bg-[#E04F00] text-white text-xs font-bold cursor-pointer">
                                Kirim Konfirmasi Pembayaran
                            </button>
                        </form>
                    @endif

                    <div class="pt-2">
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konfirmasi pesanan jasa dengan kode: ' . $order->order_code) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            <span>Hubungi Admin via WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
