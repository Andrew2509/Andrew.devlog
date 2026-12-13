@extends('layouts.admin')

@section('title', 'Riwayat Chat AI - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Riwayat Chat AI')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">AI Assistant</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Riwayat Chat</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="AI Assistant — Riwayat Percakapan"
    subtitle="Pantau sesi percakapan anonim antara pengunjung dan Andrew AI Assistant untuk evaluasi kualitas jawaban."
/>

{{-- Submodule Tabs --}}
<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.ai.settings') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Konfigurasi AI</a>
    <a href="{{ route('admin.ai.knowledge.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Knowledge Base</a>
    <a href="{{ route('admin.ai.conversations.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Riwayat Chat</a>
    <a href="{{ route('admin.ai.usage') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Statistik Penggunaan</a>
</div>

{{-- Filter Tabs + Search --}}
<div class="admin-card mb-6 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70 w-fit max-w-full overflow-x-auto">
        <a href="{{ route('admin.ai.conversations.index', array_filter(['q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Semua</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-slate-200/70 text-slate-600">{{ $totalCount }}</span>
        </a>
        <a href="{{ route('admin.ai.conversations.index', array_filter(['status' => 'active', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'active' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Aktif</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-blue-50 text-blue-600">{{ $activeCount }}</span>
        </a>
        <a href="{{ route('admin.ai.conversations.index', array_filter(['status' => 'cleared', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-1.5 {{ $status === 'cleared' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <span>Direset</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-slate-200/70 text-slate-600">{{ $clearedCount }}</span>
        </a>
    </div>

    <form action="{{ route('admin.ai.conversations.index') }}" method="GET" class="flex items-center gap-2 w-full md:w-auto">
        @if($status !== 'all')
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="relative flex-1 md:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari topik atau ID percakapan..." class="admin-input pl-9 py-2 text-xs">
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Cari</button>
        @if(request('q') || $status !== 'all')
            <a href="{{ route('admin.ai.conversations.index') }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sesi Pengunjung &amp; Topik Awal</th>
                    <th class="text-center">Jumlah Pesan</th>
                    <th>Status</th>
                    <th>Aktivitas Terakhir</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conversations as $conv)
                    <tr>
                        <td class="font-mono text-xs font-semibold text-slate-500 whitespace-nowrap">#{{ $conv->id }}</td>
                        <td>
                            <div class="max-w-md">
                                <p class="font-semibold text-slate-900 line-clamp-1">{{ $conv->title ?: 'Percakapan Tanpa Judul' }}</p>
                                <p class="text-[11px] font-mono text-slate-400 mt-0.5">Sesi: {{ $conv->masked_session }}</p>
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-mono text-xs font-semibold tabular-nums">
                                {{ $conv->messages_count }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            @if($conv->status === 'active')
                                <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                            @else
                                <x-admin.status-badge variant="neutral">Direset</x-admin.status-badge>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @php $ts = $conv->last_message_at ?: $conv->updated_at; @endphp
                            <p class="text-xs font-medium text-slate-700">{{ $ts->format('d M Y') }}</p>
                            <p class="text-[11px] text-slate-400 font-mono">{{ $ts->format('H:i') }}</p>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.ai.conversations.show', $conv) }}" class="admin-btn-secondary py-1.5 px-3 text-xs">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Transkrip</span>
                                </a>
                                <form id="delete-conv-{{ $conv->id }}" action="{{ route('admin.ai.conversations.destroy', $conv) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Riwayat Percakapan?',
                                            message: 'Seluruh pesan pada percakapan #{{ $conv->id }} akan dihapus secara permanen.',
                                            confirmLabel: 'Hapus Percakapan',
                                            variant: 'danger',
                                            formId: 'delete-conv-{{ $conv->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus percakapan"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-admin.empty-state
                                icon="message-square"
                                title="Belum ada riwayat percakapan AI"
                                description="Percakapan anonim antara pengunjung website dan Andrew AI Assistant akan tercatat otomatis di sini."
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($conversations->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $conversations->links() }}
        </div>
    @endif
</div>
@endsection
