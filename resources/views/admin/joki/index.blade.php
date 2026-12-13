@extends('layouts.admin')

@section('title', 'Layanan Joki - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Layanan Joki')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Layanan Joki</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Layanan Joki"
    subtitle="Kelola kategori layanan development/joki dan paket pengerjaan yang tampil di halaman /joki."
>
    <x-slot:actions>
        <a href="{{ route('joki') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Halaman Joki</span>
        </a>
        <a href="{{ route('admin.joki.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Layanan</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Search Bar --}}
<div class="admin-card mb-6 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <p class="text-xs font-medium text-slate-500">
        Total <span class="font-semibold text-slate-900 tabular-nums">{{ $services->count() }}</span> layanan terdaftar.
    </p>
    <form action="{{ route('admin.joki.index') }}" method="GET" class="flex items-center gap-2 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau deskripsi layanan..." class="admin-input pl-9 py-2 text-xs">
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Cari</button>
        @if(request('q'))
            <a href="{{ route('admin.joki.index') }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th>Harga Dasar</th>
                    <th class="text-center">Urutan</th>
                    <th class="text-center">Paket</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                    @php
                        $rawIcon = trim((string) ($service->icon ?: 'fas fa-code'));
                        $iconClass = str_contains($rawIcon, 'fa-') && !str_contains($rawIcon, ' ') ? 'fas ' . $rawIcon : $rawIcon;
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3.5 min-w-[240px]">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-sm shrink-0">
                                    <i class="{{ $iconClass }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">{{ $service->title }}</p>
                                    <p class="text-xs text-slate-500 truncate max-w-[300px] mt-0.5">{{ $service->desc }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-800">
                            {{ $service->price ?: 'Custom Price' }}
                        </td>
                        <td class="text-center">
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 font-mono text-xs font-semibold">{{ $service->order }}</span>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <a href="{{ route('admin.joki.packages.index', $service) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 hover:border-blue-600 text-xs font-semibold transition-colors">
                                <i data-lucide="package" class="w-3.5 h-3.5"></i>
                                <span>{{ $service->packages_count }} Paket</span>
                            </a>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.joki.edit', $service) }}" class="admin-icon-btn" title="Edit layanan">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-joki-{{ $service->id }}" action="{{ route('admin.joki.destroy', $service) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Layanan Joki?',
                                            message: 'Layanan {{ addslashes($service->title) }} beserta paket terkait akan dihapus permanen.',
                                            confirmLabel: 'Hapus Layanan',
                                            variant: 'danger',
                                            formId: 'delete-joki-{{ $service->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus layanan"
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
                                icon="terminal"
                                title="Belum ada layanan joki"
                                description="Tambahkan kategori layanan development untuk dikelola bersama paket pengerjaannya."
                                :actionUrl="route('admin.joki.create')"
                                actionLabel="Tambah Layanan Joki"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
