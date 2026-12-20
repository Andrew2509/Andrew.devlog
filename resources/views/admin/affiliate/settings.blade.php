@extends('layouts.admin')

@section('title', 'Affiliate Settings - Admin')
@section('header_title', 'Affiliate Settings')

@section('admin_content')
<div class="space-y-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Pengaturan Hostinger Affiliate</h1>
            <p class="text-sm text-slate-500 mt-0.5">Masukkan Affiliate ID dan Referral URL resmi yang Anda peroleh dari dashboard Hostinger Affiliate.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $isConfigured ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
            {{ $isConfigured ? 'Affiliate Aktif & Terkonfigurasi' : 'Menunggu Referral URL / Affiliate ID' }}
        </span>
    </div>

    <div class="rounded-2xl bg-blue-50 border border-blue-200 p-4 text-xs text-blue-900 space-y-1">
        <p class="font-bold">Transparansi &amp; Kepatuhan Program Hostinger Affiliate:</p>
        <p>Setiap tombol beli Hostinger di Andrew.DevLog mencatat klik internal terlebih dahulu lalu melakukan redirect 302 ke URL referral resmi Anda. Cookie referral &amp; atribusi komisi 100% ditangani oleh Hostinger tanpa manipulasi cookie.</p>
    </div>

    <form action="{{ route('admin.affiliate.settings.update') }}" method="POST" class="admin-card p-6 sm:p-8 space-y-5">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="admin-label">Hostinger Affiliate ID (Opsional)</label>
                <input type="text" name="affiliate_id" value="{{ old('affiliate_id', $setting->affiliate_id) }}" placeholder="{{ $envAffiliateId ?: 'Dari akun Hostinger Affiliate Anda' }}" class="admin-input font-mono">
                @if($envAffiliateId)
                    <p class="text-[11px] text-slate-400 mt-1">Fallback `.env` terdeteksi: <span class="font-mono">HOSTINGER_AFFILIATE_ID</span> sudah diatur.</p>
                @endif
            </div>
            <div>
                <label class="admin-label">Default Referral URL Resmi Hostinger</label>
                <input type="url" name="referral_url" value="{{ old('referral_url', $setting->referral_url) }}" placeholder="https://hostinger.sjv.io/..." class="admin-input">
                @if($envAffiliateUrl)
                    <p class="text-[11px] text-slate-400 mt-1">Fallback `.env`: <span class="font-mono">{{ $envAffiliateUrl }}</span></p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label class="admin-label">Default Campaign Code</label>
                <input type="text" name="default_campaign" value="{{ old('default_campaign', $setting->default_campaign) }}" class="admin-input font-mono">
            </div>
            <div>
                <label class="admin-label">Default UTM Source</label>
                <input type="text" name="utm_source" value="{{ old('utm_source', $setting->utm_source) }}" class="admin-input font-mono">
            </div>
            <div>
                <label class="admin-label">Default UTM Medium</label>
                <input type="text" name="utm_medium" value="{{ old('utm_medium', $setting->utm_medium) }}" class="admin-input font-mono">
            </div>
        </div>

        <div>
            <label class="admin-label">Teks Pengungkapan Afiliasi (Affiliate Disclosure) *</label>
            <textarea name="disclosure_text" rows="3" required class="admin-textarea">{{ old('disclosure_text', $setting->disclosure_text) }}</textarea>
            <p class="text-[11px] text-slate-500 mt-1">Ditampilkan pada halaman marketplace, domain, hosting, dan artikel terkait.</p>
        </div>

        <div>
            <label class="admin-label">Catatan Internal Admin (Opsional)</label>
            <input type="text" name="notes" value="{{ old('notes', $setting->notes) }}" placeholder="Misal: Link khusus campaign Indonesia" class="admin-input">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $setting->is_active) ? 'checked' : '' }}>
            <span>Aktifkan Redirect Hostinger Affiliate</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                Simpan Pengaturan Affiliate
            </button>
        </div>
    </form>
</div>
@endsection
