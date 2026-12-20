@extends('layouts.admin')

@section('title', 'Digital Services - Admin')
@section('header_title', 'Digital Services')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Jasa Digital Andrew.DevLog</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola layanan internal (pembuatan website, instalasi WordPress, setup domain/hosting, migrasi, optimasi kecepatan) yang dijual langsung dengan checkout internal.</p>
        </div>
        <a href="{{ route('admin.digital_services.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Layanan Digital</span>
        </a>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Layanan</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Harga Jasa</th>
                        <th class="px-4 py-3.5">Estimasi</th>
                        <th class="px-4 py-3.5">Pesanan</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($services as $srv)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $srv->name }}</p>
                                <p class="text-[11px] font-mono text-slate-400">/jasa-digital/{{ $srv->slug }}/checkout</p>
                            </td>
                            <td class="px-4 py-3.5 text-xs">{{ $srv->category_label }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900">{{ $srv->formatted_price }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $srv->estimated_days }}</td>
                            <td class="px-4 py-3.5 font-mono">{{ $srv->orders_count }}</td>
                            <td class="px-4 py-3.5">
                                <form action="{{ route('admin.digital_services.toggle', $srv) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer {{ $srv->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                        {{ $srv->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.digital_services.edit', $srv) }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit</a>
                                <form action="{{ route('admin.digital_services.destroy', $srv) }}" method="POST" class="inline" onsubmit="return confirm('Hapus layanan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada layanan digital.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
