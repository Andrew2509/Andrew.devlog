@extends('layouts.admin')

@section('title', 'AI Knowledge Base - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'AI Knowledge Base')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">AI Assistant</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Knowledge Base</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="AI Assistant — Knowledge Base"
    subtitle="Kelola pengetahuan resmi tambahan yang dibaca Andrew AI Assistant (data Layanan, Harga, Joki, dan Portofolio sudah tersinkron otomatis dari database)."
>
    <x-slot:actions>
        <a href="{{ route('admin.ai.knowledge.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Knowledge</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Submodule Tabs --}}
<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.ai.settings') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Konfigurasi AI</a>
    <a href="{{ route('admin.ai.knowledge.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Knowledge Base</a>
    <a href="{{ route('admin.ai.conversations.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Riwayat Chat</a>
    <a href="{{ route('admin.ai.usage') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Statistik Penggunaan</a>
</div>

{{-- Filter Bar --}}
<div class="admin-card mb-6 p-4">
    <form action="{{ route('admin.ai.knowledge.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="relative lg:col-span-5">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul atau isi pengetahuan..." class="admin-input pl-9 py-2 text-xs">
        </div>

        <div class="lg:col-span-3">
            <select name="category" class="admin-select py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach($categories as $catKey => $catLabel)
                    <option value="{{ $catKey }}" {{ request('category') === $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="status" class="admin-select py-2 text-xs">
                <option value="">Semua Status</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2 justify-end">
            <button type="submit" class="admin-btn-primary py-2 px-3.5 text-xs flex-1 lg:flex-none">Terapkan</button>
            @if(request('q') || request('category') || (request('status') !== null && request('status') !== ''))
                <a href="{{ route('admin.ai.knowledge.index') }}" class="admin-btn-secondary py-2 px-3 text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Knowledge Table --}}
<div class="admin-card overflow-hidden">
    <div class="px-6 py-3.5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between text-xs text-slate-500">
        <span><strong class="text-slate-900 tabular-nums">{{ $activeCount }}</strong> aktif dari <strong class="text-slate-900 tabular-nums">{{ $totalCount }}</strong> entri pengetahuan</span>
        <span class="hidden sm:inline">Hanya entri berstatus <strong>Aktif</strong> yang dikirim ke AI</span>
    </div>

    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Judul Pengetahuan</th>
                    <th>Kategori</th>
                    <th class="text-center">Status</th>
                    <th>Terakhir Diubah</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>
                            <div class="max-w-md">
                                <p class="font-semibold text-slate-900">{{ $item->title }}</p>
                                <p class="text-xs text-slate-500 line-clamp-2 mt-0.5">{{ $item->content }}</p>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-admin.status-badge variant="info">{{ $item->category }}</x-admin.status-badge>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <form action="{{ route('admin.ai.knowledge.toggle', $item) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="cursor-pointer transition-opacity hover:opacity-80" title="Klik untuk ubah status aktif">
                                    @if($item->is_active)
                                        <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="neutral" dot>Nonaktif</x-admin.status-badge>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">
                            {{ $item->updated_at->format('d M Y') }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.ai.knowledge.edit', $item) }}" class="admin-icon-btn" title="Edit pengetahuan">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-knowledge-{{ $item->id }}" action="{{ route('admin.ai.knowledge.destroy', $item) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Pengetahuan AI?',
                                            message: 'Entri {{ addslashes($item->title) }} akan dihapus dari basis pengetahuan AI.',
                                            confirmLabel: 'Hapus',
                                            variant: 'danger',
                                            formId: 'delete-knowledge-{{ $item->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus pengetahuan"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state
                                icon="book-open"
                                title="Belum ada entri Knowledge Base tambahan"
                                description="Tambahkan FAQ operasional, jam layanan, atau panduan pemesanan khusus untuk memperkaya jawaban AI tanpa mengubah kode."
                                :actionUrl="route('admin.ai.knowledge.create')"
                                actionLabel="Tambah Knowledge"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $items->links() }}
        </div>
    @endif
</div>
@endsection
