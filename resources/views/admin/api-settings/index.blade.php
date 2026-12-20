@extends('layouts.admin')

@section('title', 'API Settings - Admin')
@section('header_title', 'API Settings')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">Ringkasan Koneksi &amp; Keamanan API</h1>
        <p class="text-sm text-slate-500 mt-0.5">Status seluruh integrasi backend (Hostinger API, Hostinger Affiliate, AI Provider, dan Payment Gateway). API token/secret tidak pernah dikirim ke frontend.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="admin-card p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-bold text-slate-900">Hostinger Official API</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $status['hostinger_api_configured'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $status['hostinger_api_configured'] ? 'Terkonfigurasi' : 'Belum Aktif' }}
                </span>
            </div>
            <dl class="text-xs space-y-1.5 text-slate-600">
                <div>Base URL: <code class="font-mono text-slate-900">{{ $status['hostinger_base_url'] }}</code></div>
                <div>Token: <code class="font-mono text-slate-900">{{ $status['hostinger_token_masked'] ?: 'Belum diisi' }}</code></div>
                <div>Timeout: <code class="font-mono text-slate-900">{{ $status['hostinger_timeout'] }}s</code></div>
            </dl>
            <a href="{{ route('admin.domains.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline pt-1">
                Kelola Token &amp; Koneksi Hostinger &rarr;
            </a>
        </div>

        <div class="admin-card p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-bold text-slate-900">Hostinger Affiliate</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $status['hostinger_affiliate_configured'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $status['hostinger_affiliate_configured'] ? 'Aktif' : 'Menunggu Referral URL' }}
                </span>
            </div>
            <p class="text-xs text-slate-600">Atur Referral URL resmi dan Affiliate ID agar setiap tombol beli produk Hostinger diarahkan ke tautan afiliasi Anda.</p>
            <a href="{{ route('admin.affiliate.settings') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline pt-1">
                Buka Affiliate Settings &rarr;
            </a>
        </div>

        <div class="admin-card p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-bold text-slate-900">AI Configuration (Advisor &amp; Auto-Fill)</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $status['ai_configured'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $status['ai_configured'] ? 'Aktif' : 'Fallback Catalog Mode' }}
                </span>
            </div>
            <dl class="text-xs space-y-1 text-slate-600">
                <div>Provider: <strong>{{ $status['ai_provider'] }}</strong></div>
                <div>Model: <code class="font-mono text-slate-900">{{ $status['ai_model'] }}</code></div>
            </dl>
            <a href="{{ route('admin.ai.settings') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline pt-1">
                Buka AI Configuration &rarr;
            </a>
        </div>

        <div class="admin-card p-6 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-bold text-slate-900">Payment Gateway (Jasa Andrew.DevLog)</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 uppercase">
                    {{ $status['payment_mode'] }}
                </span>
            </div>
            <dl class="text-xs space-y-1 text-slate-600">
                <div>Webhook Secret: <strong>{{ $status['payment_webhook_configured'] ? 'Aktif' : 'Belum di-.env' }}</strong></div>
                <div>Midtrans: <strong>{{ $status['midtrans_configured'] ? 'Aktif' : 'Menunggu key' }}</strong> · Xendit: <strong>{{ $status['xendit_configured'] ? 'Aktif' : 'Menunggu key' }}</strong></div>
            </dl>
            <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline pt-1">
                Buka Payment Management &rarr;
            </a>
        </div>
    </div>

    <div class="admin-card p-6 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-display text-base font-bold text-slate-900">Aktivitas API Terbaru</h2>
            <a href="{{ route('admin.system_logs.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua Log &rarr;</a>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($recentLogs as $log)
                <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-bold text-slate-900">{{ $log->provider }}</span>
                        <span class="font-mono text-slate-500 ml-2">{{ $log->method }} {{ $log->endpoint }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded font-mono {{ $log->success ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $log->status_code ?? ($log->success ? 'OK' : 'ERR') }}</span>
                        <span class="font-mono text-slate-400">{{ $log->latency_ms ?? 0 }}ms</span>
                    </div>
                </div>
            @empty
                <p class="py-4 text-slate-400 text-center">Belum ada log API.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
