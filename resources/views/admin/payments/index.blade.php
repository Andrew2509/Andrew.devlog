@extends('layouts.admin')

@section('title', 'Payment Management - Admin')
@section('header_title', 'Payment Management')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">Manajemen Pembayaran Jasa Andrew.DevLog</h1>
        <p class="text-sm text-slate-500 mt-0.5">Konfigurasi mode sandbox/production &amp; verifikasi pembayaran khusus jasa digital internal Andrew.DevLog (bukan pembayaran produk Hostinger).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <form action="{{ route('admin.payments.settings.update') }}" method="POST" class="lg:col-span-5 admin-card p-6 space-y-4">
            @csrf
            <h2 class="font-display text-base font-bold text-slate-900">Konfigurasi Payment Gateway</h2>
            <div>
                <label class="admin-label">Mode Environment</label>
                <select name="payment_gateway_mode" class="admin-select">
                    <option value="sandbox" {{ $paymentConfig['mode'] === 'sandbox' ? 'selected' : '' }}>Sandbox (Testing Aman)</option>
                    <option value="production" {{ $paymentConfig['mode'] === 'production' ? 'selected' : '' }}>Production (Live)</option>
                </select>
            </div>
            <div>
                <label class="admin-label">Default Metode</label>
                <select name="payment_default_gateway" class="admin-select">
                    <option value="manual_transfer" {{ $paymentConfig['default_gateway'] === 'manual_transfer' ? 'selected' : '' }}>Manual Transfer / QRIS</option>
                    <option value="midtrans" {{ $paymentConfig['default_gateway'] === 'midtrans' ? 'selected' : '' }}>Midtrans</option>
                    <option value="xendit" {{ $paymentConfig['default_gateway'] === 'xendit' ? 'selected' : '' }}>Xendit</option>
                </select>
            </div>
            <div>
                <label class="admin-label">Instruksi Transfer / QRIS di Client Area</label>
                <textarea name="payment_bank_instructions" rows="3" placeholder="Masukkan nomor rekening resmi atau instruksi QRIS..." class="admin-textarea">{{ $paymentConfig['bank_instructions'] }}</textarea>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[11px] space-y-1 text-slate-600">
                <p>Webhook Secret (`.env`): <strong>{{ $paymentConfig['webhook_secret_configured'] ? 'Terkonfigurasi' : 'Belum diatur (PAYMENT_WEBHOOK_SECRET)' }}</strong></p>
                <p>Midtrans Server Key: <strong>{{ $paymentConfig['midtrans_configured'] ? 'Terkonfigurasi' : 'Belum diatur' }}</strong></p>
                <p>Xendit Secret Key: <strong>{{ $paymentConfig['xendit_configured'] ? 'Terkonfigurasi' : 'Belum diatur' }}</strong></p>
                <p class="font-mono text-[10px] text-slate-400">Callback URL: {{ url('/api/payments/callback/{gateway}') }}</p>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Pengaturan Pembayaran</button>
        </form>

        <div class="lg:col-span-7 admin-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="font-display text-base font-bold text-slate-900">Daftar Pembayaran Jasa</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Bukti / Ref</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $pay)
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-blue-600">
                                    {{ $pay->order?->order_code ?? '-' }}
                                    <span class="block text-[10px] text-slate-400 font-normal">{{ $pay->gateway }} · {{ $pay->mode }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono font-bold">Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-slate-600 max-w-[180px] truncate">{{ $pay->proof_note ?: ($pay->payment_reference ?: '-') }}</td>
                                <td class="px-4 py-3">
                                    <form action="{{ route('admin.payments.update_status', $pay) }}" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <select name="status" class="rounded-lg border border-slate-200 text-[11px] px-2 py-1">
                                            @foreach(\App\Models\ServicePayment::STATUSES as $sk => $sl)
                                                <option value="{{ $sk }}" {{ $pay->status === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-semibold cursor-pointer">OK</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada pembayaran jasa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $payments->links() }}</div>
        </div>
    </div>
</div>
@endsection
