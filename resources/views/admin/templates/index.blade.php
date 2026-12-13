@extends('layouts.admin')

@section('title', 'Manajemen Template - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Template')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Manajemen Template</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Template"
    subtitle="Kelola katalog template website, tautan demo, kode HTML, dan tag pencarian."
>
    <x-slot:actions>
        <a href="{{ route('templates') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Katalog</span>
        </a>
        <a href="{{ route('admin.templates.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Template</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Filter Bar --}}
<div class="admin-card mb-6 p-4">
    <form action="{{ route('admin.templates.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="relative lg:col-span-5">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama template atau URL konten..." class="admin-input pl-9 py-2 text-xs">
        </div>

        <div class="lg:col-span-3">
            <select name="type" class="admin-select py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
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
            @if(request('q') || request('type') || (request('status') !== null && request('status') !== ''))
                <a href="{{ route('admin.templates.index') }}" class="admin-btn-secondary py-2 px-3 text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Template & Tag</th>
                    <th>Kategori</th>
                    <th>Tipe Konten</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $template)
                    @php
                        $tagsList = is_array($template->tags) ? $template->tags : [];
                    @endphp
                    <tr>
                        <td>
                            <div class="min-w-[220px]">
                                <p class="font-semibold text-slate-900">{{ $template->name }}</p>
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @forelse($tagsList as $tag)
                                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-100 text-[11px] font-medium">{{ $tag }}</span>
                                    @empty
                                        <span class="text-[11px] text-slate-400 italic">Tanpa tag</span>
                                    @endforelse
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Dibuat {{ $template->created_at->format('d M Y') }}</p>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <x-admin.status-badge variant="neutral">
                                {{ \App\Models\Template::getTypes()[$template->type] ?? $template->type }}
                            </x-admin.status-badge>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                @if($template->content_type === 'html')
                                    <i data-lucide="code-2" class="w-3.5 h-3.5 text-amber-500"></i>
                                @elseif($template->content_type === 'link')
                                    <i data-lucide="link-2" class="w-3.5 h-3.5 text-blue-600"></i>
                                @else
                                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-emerald-600"></i>
                                @endif
                                <span>{{ \App\Models\Template::getContentTypes()[$template->content_type] ?? $template->content_type }}</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            @if($template->status)
                                <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                            @else
                                <x-admin.status-badge variant="neutral" dot>Nonaktif</x-admin.status-badge>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ $template->content_type === 'link' ? $template->content : route('template.preview', $template->id) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="admin-icon-btn"
                                   title="Lihat Demo">
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="{{ route('admin.templates.edit', $template->id) }}" class="admin-icon-btn" title="Edit template">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-template-{{ $template->id }}" action="{{ route('admin.templates.destroy', $template->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Template?',
                                            message: 'Template {{ addslashes($template->name) }} akan dihapus permanen dari katalog.',
                                            confirmLabel: 'Hapus Template',
                                            variant: 'danger',
                                            formId: 'delete-template-{{ $template->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus template"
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
                                icon="file-code-2"
                                title="Belum ada template"
                                :description="request('q') || request('type') ? 'Tidak ada template yang cocok dengan filter pencarian.' : 'Tambahkan template pertama Anda ke katalog publik.'"
                                :actionUrl="route('admin.templates.create')"
                                actionLabel="Tambah Template"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($templates->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $templates->links() }}
        </div>
    @endif
</div>
@endsection
