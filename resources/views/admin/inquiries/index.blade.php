@extends('layouts.admin')

@section('title', 'Pesan Masuk (Inbox) - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Pesan Masuk')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Pesan Masuk</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Pesan Masuk (Inbox)"
    subtitle="Kelola permintaan proyek, konsultasi layanan, dan pertanyaan klien yang masuk."
/>

{{-- Filter Tabs + Search Toolbar --}}
<div class="admin-card mb-6 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70 w-fit max-w-full overflow-x-auto">
        <a href="{{ route('admin.inquiries.index', array_filter(['q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Semua</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $status === 'all' ? 'bg-slate-100 text-slate-700' : 'bg-slate-200/70 text-slate-500' }}">{{ $totalCount }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['status' => 'new', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'new' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Belum Dibaca</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $status === 'new' ? 'bg-blue-50 text-blue-600' : 'bg-slate-200/70 text-slate-500' }}">{{ $newCount }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['status' => 'read', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'read' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Sudah Dibaca</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $status === 'read' ? 'bg-slate-100 text-slate-700' : 'bg-slate-200/70 text-slate-500' }}">{{ $readCount }}</span>
        </a>
    </div>

    <form action="{{ route('admin.inquiries.index') }}" method="GET" class="flex items-center gap-2 w-full md:w-auto">
        @if($status !== 'all')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="relative flex-1 md:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari pengirim, email, layanan..."
                class="admin-input pl-9 py-2 text-xs"
            >
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Cari</button>
        @if(request('q') || $status !== 'all')
            <a href="{{ route('admin.inquiries.index') }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

{{-- Inquiries Data Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Pengirim</th>
                    <th>Layanan & Pesan</th>
                    <th>Status</th>
                    <th>Waktu</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inquiries as $inquiry)
                    <tr class="{{ $inquiry->status === 'new' ? 'bg-blue-50/30' : '' }}">
                        <td>
                            <div class="flex items-center gap-3 min-w-[200px]">
                                <div class="w-9 h-9 rounded-full flex items-center justify-center font-semibold text-xs shrink-0 {{ $inquiry->status === 'new' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                    {{ strtoupper(mb_substr($inquiry->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 truncate max-w-[180px]">{{ $inquiry->name }}</p>
                                    <p class="text-xs text-slate-500 truncate max-w-[200px]">{{ $inquiry->email }}</p>
                                    @if($inquiry->phone)
                                        <p class="text-[11px] font-mono text-slate-400">{{ $inquiry->phone }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="max-w-md">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold mb-1">
                                    {{ $inquiry->service_name ?: ($inquiry->serviceCategory->name ?? 'Konsultasi Umum') }}
                                </span>
                                <p class="text-xs text-slate-600 line-clamp-2">{{ $inquiry->message }}</p>
                            </div>
                        </td>
                        <td>
                            @if($inquiry->status === 'new')
                                <x-admin.status-badge variant="primary" dot>Baru</x-admin.status-badge>
                            @else
                                <x-admin.status-badge variant="neutral">Dibaca</x-admin.status-badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <p class="text-xs font-medium text-slate-700">{{ $inquiry->created_at->format('d M Y') }}</p>
                            <p class="text-[11px] text-slate-400 font-mono">{{ $inquiry->created_at->format('H:i') }}</p>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="admin-btn-secondary py-1.5 px-3 text-xs">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Detail</span>
                                </a>
                                <form id="delete-inquiry-{{ $inquiry->id }}" action="{{ route('admin.inquiries.destroy', $inquiry) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Pesan Ini?',
                                            message: 'Pesan dari {{ addslashes($inquiry->name) }} akan dihapus secara permanen dari inbox.',
                                            confirmLabel: 'Hapus Pesan',
                                            variant: 'danger',
                                            formId: 'delete-inquiry-{{ $inquiry->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus pesan"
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
                                icon="inbox"
                                title="Tidak ada pesan ditemukan"
                                :description="request('q') || $status !== 'all' ? 'Coba ubah kata kunci pencarian atau filter status Anda.' : 'Pesan masuk dari halaman kontak/pesan akan tampil di sini.'"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($inquiries->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $inquiries->links() }}
        </div>
    @endif
</div>
@endsection
