@extends('layouts.admin')

@section('title', 'Hosting Packages - Admin')
@section('header_title', 'Hosting Packages')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Katalog Paket Hosting (Hostinger Affiliate)</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Kelola paket Shared, Cloud, VPS, WordPress, dan Business Hosting. Sinkronkan harga resmi IDR langsung dari Hostinger Billing API atau perbarui manual.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.hosting.sync') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer transition-colors">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Sinkronkan Harga Hostinger API</span>
                </button>
            </form>
            <a href="{{ route('admin.hosting.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Paket</span>
            </a>
        </div>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Paket</th>
                        <th class="px-4 py-3.5 font-semibold">Kategori</th>
                        <th class="px-4 py-3.5 font-semibold">Harga / Bln</th>
                        <th class="px-4 py-3.5 font-semibold">Renewal</th>
                        <th class="px-4 py-3.5 font-semibold">Sumber Harga</th>
                        <th class="px-4 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($packages as $pkg)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">{{ $pkg->name }}</p>
                                <p class="text-[11px] font-mono text-slate-400">{{ $pkg->catalog_item_id ?: ('/' . $pkg->slug) }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">{{ $pkg->category_label }}</span>
                            </td>
                            <td class="px-4 py-4 font-bold text-slate-900 whitespace-nowrap">
                                {{ \App\Models\DomainExtension::formatCurrency($pkg->monthly_price, $pkg->currency) ?: 'Belum ada' }}
                                @if($pkg->discount_percent)
                                    <span class="block text-[10px] font-semibold text-emerald-600">Diskon {{ $pkg->discount_percent }}% ({{ $pkg->billing_period_months }} bln)</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-slate-600 whitespace-nowrap">
                                {{ \App\Models\DomainExtension::formatCurrency($pkg->renewal_monthly_price, $pkg->currency) ?: '-' }}
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <span class="px-2 py-0.5 rounded-md font-medium {{ $pkg->pricing_source === 'hostinger_api' ? 'bg-emerald-50 text-emerald-700' : ($pkg->pricing_source === 'manual' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500') }}">
                                    {{ $pkg->pricing_source }}
                                </span>
                                @if($pkg->updated_human)
                                    <span class="block text-[10px] text-slate-400 mt-0.5">{{ $pkg->updated_human }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    <form action="{{ route('admin.hosting.toggle', [$pkg, 'is_active']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $pkg->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                            {{ $pkg->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.hosting.toggle', [$pkg, 'is_featured']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $pkg->is_featured ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-400' }}">
                                            Featured
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.hosting.toggle', [$pkg, 'is_recommended']) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $pkg->is_recommended ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-400' }}">
                                            Rekomendasi
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.hosting.edit', $pkg) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-xs font-semibold text-slate-700">Edit</a>
                                <form action="{{ route('admin.hosting.destroy', $pkg) }}" method="POST" class="inline" onsubmit="return confirm('Hapus paket hosting ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada paket hosting.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
