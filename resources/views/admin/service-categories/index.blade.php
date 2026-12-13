@extends('layouts.admin')

@section('title', 'Kategori Layanan - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Kategori Layanan')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Kategori Layanan</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Kategori Layanan"
    subtitle="Kelompokkan layanan studio, hierarki kategori induk/subkategori, ikon, dan urutan tampilan."
>
    <x-slot:actions>
        <a href="{{ route('admin.service_categories.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Kategori</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Search Toolbar --}}
<div class="admin-card mb-6 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <p class="text-xs font-medium text-slate-500">
        Total <span class="font-semibold text-slate-900 tabular-nums">{{ $categories->count() }}</span> kategori terdaftar.
    </p>
    <form action="{{ route('admin.service_categories.index') }}" method="GET" class="flex items-center gap-2 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau slug kategori..." class="admin-input pl-9 py-2 text-xs">
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Cari</button>
        @if(request('q'))
            <a href="{{ route('admin.service_categories.index') }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

{{-- Categories Grid --}}
@if($categories->isNotEmpty())
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($categories as $category)
            @php
                $rawIcon = trim((string) ($category->icon ?: 'fas fa-layer-group'));
                $iconClass = str_contains($rawIcon, 'fa-') && !str_contains($rawIcon, ' ') ? 'fas ' . $rawIcon : $rawIcon;
            @endphp
            <div class="admin-card-interactive p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($category->image)
                                <img src="{{ $category->image }}" alt="{{ $category->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0" loading="lazy">
                            @else
                                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-base shrink-0">
                                    <i class="{{ $iconClass }}"></i>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-display text-base font-bold text-slate-900 truncate">{{ $category->name }}</h3>
                                <p class="text-[11px] font-mono text-slate-400 truncate">/{{ $category->slug }}</p>
                            </div>
                        </div>

                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono text-[11px] font-semibold shrink-0">
                            #{{ $category->order }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed line-clamp-2 min-h-[2.25rem]">
                        {{ $category->description ?: 'Belum ada deskripsi singkat untuk kategori ini.' }}
                    </p>
                </div>

                <div class="pt-3.5 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($category->parent)
                            <x-admin.status-badge variant="info">Sub: {{ $category->parent->name }}</x-admin.status-badge>
                        @else
                            <x-admin.status-badge variant="primary">Induk</x-admin.status-badge>
                        @endif
                        <x-admin.status-badge variant="neutral">{{ $category->prices_count ?? 0 }} paket</x-admin.status-badge>
                    </div>

                    <div class="inline-flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('admin.service_categories.edit', $category) }}" class="admin-icon-btn" title="Edit kategori">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </a>
                        <form id="delete-category-{{ $category->id }}" action="{{ route('admin.service_categories.destroy', $category) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button
                                type="button"
                                @click="$dispatch('admin-confirm', {
                                    title: 'Hapus Kategori Layanan?',
                                    message: 'Kategori {{ addslashes($category->name) }} akan dihapus secara permanen.',
                                    confirmLabel: 'Hapus Kategori',
                                    variant: 'danger',
                                    formId: 'delete-category-{{ $category->id }}'
                                })"
                                class="admin-icon-btn admin-icon-btn-danger"
                                title="Hapus kategori"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="admin-card">
        <x-admin.empty-state
            icon="layers"
            title="Belum ada kategori layanan"
            :description="request('q') ? 'Tidak ada kategori yang sesuai dengan pencarian Anda.' : 'Tambahkan kategori layanan pertama untuk mengelompokkan paket harga studio.'"
            :actionUrl="route('admin.service_categories.create')"
            actionLabel="Tambah Kategori"
        />
    </div>
@endif
@endsection
