@extends('layouts.admin')

@section('title', 'Campaign Management - Admin')
@section('header_title', 'Campaign Management')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">Manajemen Campaign Affiliate</h1>
        <p class="text-sm text-slate-500 mt-0.5">Kelompokkan tautan &amp; promo berdasarkan kampanye UTM untuk mengukur efektivitas halaman asal.</p>
    </div>

    <form action="{{ route('admin.affiliate.campaigns.store') }}" method="POST" class="admin-card p-6 space-y-4">
        @csrf
        <h2 class="font-display text-base font-bold text-slate-900">Buat Campaign Baru</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="admin-label">Nama Campaign *</label>
                <input type="text" name="name" required placeholder="Promo Akhir Tahun Hosting" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Campaign Code / UTM</label>
                <input type="text" name="code" placeholder="promo-akhir-tahun" class="admin-input font-mono">
            </div>
            <div>
                <label class="admin-label">Landing Page Terkait</label>
                <input type="text" name="landing_page" placeholder="/domain-hosting" class="admin-input font-mono">
            </div>
            <div>
                <label class="admin-label">Mulai</label>
                <input type="date" name="starts_at" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Berakhir</label>
                <input type="date" name="ends_at" class="admin-input">
            </div>
            <div>
                <label class="admin-label">Catatan Promo</label>
                <input type="text" name="promo_text" placeholder="Target artikel blog &amp; halaman hosting" class="admin-input">
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Buat Campaign</button>
        </div>
    </form>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Campaign</th>
                        <th class="px-4 py-3.5">UTM / Landing</th>
                        <th class="px-4 py-3.5">Links</th>
                        <th class="px-4 py-3.5">Klik Internal</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($campaigns as $camp)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $camp->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $camp->promo_text ?: $camp->description }}</p>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-slate-600">
                                {{ $camp->code }}
                                <span class="block text-[11px] text-slate-400">{{ $camp->landing_page ?: '-' }}</span>
                            </td>
                            <td class="px-4 py-3.5 font-mono">{{ $camp->links_count }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold">{{ number_format($camp->clicks_count) }}</td>
                            <td class="px-4 py-3.5">
                                <form action="{{ route('admin.affiliate.campaigns.toggle', $camp) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $camp->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                        {{ $camp->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <form action="{{ route('admin.affiliate.campaigns.destroy', $camp) }}" method="POST" onsubmit="return confirm('Hapus campaign ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
