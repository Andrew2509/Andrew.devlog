@extends('layouts.admin')

@section('title', 'Daftar Portfolio - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Portfolio')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Portfolio</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Portfolio"
    subtitle="Kelola showcase proyek, studi kasus, dan karya digital yang tampil di website publik."
>
    <x-slot:actions>
        <a href="{{ route('portfolio') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Publik</span>
        </a>
        <a href="{{ route('admin.portfolio.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Project</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Filter & Search Bar --}}
<div class="admin-card mb-6 p-4">
    <form action="{{ route('admin.portfolio.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="relative lg:col-span-5">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul project, kategori, atau deskripsi..." class="admin-input pl-9 py-2 text-xs">
        </div>

        <div class="lg:col-span-3">
            <select name="category" class="admin-select py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="featured" class="admin-select py-2 text-xs">
                <option value="">Semua Status</option>
                <option value="1" {{ request('featured') === '1' ? 'selected' : '' }}>Featured</option>
                <option value="0" {{ request('featured') === '0' ? 'selected' : '' }}>Standard</option>
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2 justify-end">
            <button type="submit" class="admin-btn-primary py-2 px-3.5 text-xs flex-1 lg:flex-none">Terapkan</button>
            @if(request()->hasAny(['q', 'category', 'featured']) && (request('q') || request('category') || request('featured') !== null && request('featured') !== ''))
                <a href="{{ route('admin.portfolio.index') }}" class="admin-btn-secondary py-2 px-3 text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Data Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Project</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($portfolios as $portfolio)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3.5 min-w-[240px]">
                                <div class="w-16 h-12 rounded-lg border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                                    @if($portfolio->image_url)
                                        <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="w-full h-full object-cover" loading="lazy">
                                    @else
                                        <i data-lucide="image" class="w-4 h-4 text-slate-400"></i>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 truncate max-w-[260px]">{{ $portfolio->title }}</p>
                                    @if($portfolio->resolved_link)
                                        <a href="{{ $portfolio->resolved_link }}" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1 mt-0.5 truncate max-w-[240px]">
                                            <span class="truncate">{{ $portfolio->resolved_link }}</span>
                                            <i data-lucide="external-link" class="w-3 h-3 shrink-0"></i>
                                        </a>
                                    @else
                                        <p class="text-xs text-slate-400 mt-0.5">Tanpa tautan live</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <x-admin.status-badge variant="neutral">{{ $portfolio->category }}</x-admin.status-badge>
                        </td>
                        <td>
                            @if($portfolio->is_featured)
                                <x-admin.status-badge variant="primary" dot>Featured</x-admin.status-badge>
                            @else
                                <x-admin.status-badge variant="neutral">Standard</x-admin.status-badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500">
                            {{ $portfolio->created_at->format('d M Y') }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.portfolio.edit', $portfolio) }}" class="admin-icon-btn" title="Edit project">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-portfolio-{{ $portfolio->id }}" action="{{ route('admin.portfolio.destroy', $portfolio) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Project Portfolio?',
                                            message: 'Project {{ addslashes($portfolio->title) }} dan gambar lokal terkait akan dihapus permanen.',
                                            confirmLabel: 'Hapus Project',
                                            variant: 'danger',
                                            formId: 'delete-portfolio-{{ $portfolio->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus project"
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
                                icon="briefcase"
                                title="Belum ada project portfolio"
                                :description="request('q') || request('category') ? 'Tidak ada proyek yang cocok dengan filter pencarian.' : 'Mulai publikasikan karya digital studio Anda sekarang.'"
                                :actionUrl="route('admin.portfolio.create')"
                                actionLabel="Tambah Project Baru"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($portfolios->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $portfolios->links() }}
        </div>
    @endif
</div>
@endsection
