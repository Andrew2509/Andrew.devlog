@extends('layouts.admin')

@section('title', 'Affiliate Links - Admin')
@section('header_title', 'Affiliate Links')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">Manajemen Affiliate Links &amp; Banner</h1>
        <p class="text-sm text-slate-500 mt-0.5">Buat tautan redirect terukur (`/go/{slug}`) untuk produk Hostinger, campaign promo, CTA, dan banner.</p>
    </div>

    <!-- Create Link Form -->
    <form action="{{ route('admin.affiliate.links.store') }}" method="POST" enctype="multipart/form-data" class="admin-card p-6 space-y-4">
        @csrf
        <h2 class="font-display text-base font-bold text-slate-900">Tambah Affiliate Link Baru</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="admin-label">Nama Tautan *</label>
                <input type="text" name="name" required placeholder="Hostinger Premium Promo" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Slug Shortlink (/go/...)</label>
                <input type="text" name="slug" placeholder="hostinger-premium" class="admin-input font-mono">
            </div>
            <div>
                <label class="admin-label">Tipe Produk *</label>
                <select name="product_type" required class="admin-select">
                    @foreach($productTypes as $ptKey => $ptLabel)
                        <option value="{{ $ptKey }}">{{ $ptLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="admin-label">URL Referral Resmi Hostinger *</label>
                <input type="url" name="target_url" required placeholder="https://www.hostinger.com/..." class="admin-input">
            </div>
            <div>
                <label class="admin-label">Campaign Terkait</label>
                <select name="campaign_id" class="admin-select">
                    <option value="">-- Tanpa Campaign --</option>
                    @foreach($campaigns as $camp)
                        <option value="{{ $camp->id }}">{{ $camp->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="admin-label">Teks CTA</label>
                <input type="text" name="cta_text" value="Beli di Hostinger" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Label Promo / Badge</label>
                <input type="text" name="promo_badge" placeholder="Promo Terbaik" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Banner (Opsional, JPG/PNG/WebP)</label>
                <input type="file" name="banner_image" accept="image/*" class="admin-input text-xs">
            </div>
        </div>
        <div class="flex items-center justify-between pt-2">
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked>
                <span>Aktifkan tautan ini</span>
            </label>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                Simpan Affiliate Link
            </button>
        </div>
    </form>

    <!-- Links Table -->
    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Nama &amp; Shortlink</th>
                        <th class="px-4 py-3.5">Produk / Campaign</th>
                        <th class="px-4 py-3.5">Tujuan Resmi</th>
                        <th class="px-4 py-3.5">Klik Internal</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($links as $link)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $link->name }}</p>
                                <a href="{{ $link->redirect_url }}" target="_blank" class="text-[11px] font-mono text-blue-600 hover:underline">/go/{{ $link->slug }}</a>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">{{ $link->product_type }}</span>
                                @if($link->campaign)
                                    <span class="block text-slate-500 mt-0.5">{{ $link->campaign->name }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 max-w-xs truncate text-xs font-mono text-slate-500">{{ $link->target_url }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900">{{ number_format($link->clicks_count) }}</td>
                            <td class="px-4 py-3.5">
                                <form action="{{ route('admin.affiliate.links.toggle', $link) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $link->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                        {{ $link->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <form action="{{ route('admin.affiliate.links.destroy', $link) }}" method="POST" onsubmit="return confirm('Hapus affiliate link ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada affiliate link kustom.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
