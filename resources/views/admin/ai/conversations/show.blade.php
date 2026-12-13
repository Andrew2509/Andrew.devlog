@extends('layouts.admin')

@section('title', 'Transkrip Percakapan #' . $conversation->id . ' - Admin')
@section('header_title', 'Transkrip Chat #' . $conversation->id)

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.ai.conversations.index') }}" class="text-slate-500 hover:text-slate-900">Riwayat Chat AI</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">#{{ $conversation->id }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    :title="'Percakapan #' . $conversation->id"
    :subtitle="'Sesi anonim: ' . $conversation->masked_session . ' · Dimulai ' . $conversation->created_at->format('d M Y, H:i')"
    :backUrl="route('admin.ai.conversations.index')"
    backLabel="Kembali ke Riwayat Chat"
>
    <x-slot:actions>
        <form id="delete-this-conv" action="{{ route('admin.ai.conversations.destroy', $conversation) }}" method="POST" class="inline">
            @csrf
            @method('DELETE')
            <button
                type="button"
                @click="$dispatch('admin-confirm', {
                    title: 'Hapus Percakapan Ini?',
                    message: 'Seluruh pesan dalam percakapan #{{ $conversation->id }} akan dihapus secara permanen.',
                    confirmLabel: 'Hapus Percakapan',
                    variant: 'danger',
                    formId: 'delete-this-conv'
                })"
                class="admin-btn-secondary text-red-600 border-red-200 hover:bg-red-50"
            >
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span>Hapus</span>
            </button>
        </form>
    </x-slot:actions>
</x-admin.page-header>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Transcript Feed --}}
    <div class="lg:col-span-8 admin-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-display text-sm font-bold text-slate-900">Transkrip Pesan ({{ $conversation->messages->count() }})</h2>
            <x-admin.status-badge :variant="$conversation->status === 'active' ? 'success' : 'neutral'" dot>
                {{ $conversation->status === 'active' ? 'Aktif' : 'Direset' }}
            </x-admin.status-badge>
        </div>

        <div class="p-6 bg-slate-50/70 space-y-4">
            @forelse($conversation->messages as $msg)
                <div class="{{ $msg->role === 'user' ? 'flex justify-end' : 'flex justify-start' }}">
                    <div class="max-w-[85%] space-y-1.5">
                        <div class="flex items-center gap-2 {{ $msg->role === 'user' ? 'justify-end' : '' }}">
                            <span class="text-[11px] font-semibold {{ $msg->role === 'user' ? 'text-blue-600' : 'text-slate-600' }}">
                                {{ $msg->role === 'user' ? 'Pengunjung' : 'Andrew AI Assistant' }}
                            </span>
                            <span class="text-[10px] font-mono text-slate-400">{{ $msg->created_at->format('H:i:s') }}</span>
                            @if($msg->role === 'assistant' && $msg->status !== 'completed')
                                <x-admin.status-badge variant="warning">{{ $msg->error_code ?: 'Fallback' }}</x-admin.status-badge>
                            @endif
                        </div>

                        <div class="{{ $msg->role === 'user'
                            ? 'bg-blue-600 text-white rounded-2xl rounded-tr-sm px-4 py-3 text-sm leading-relaxed'
                            : 'bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-tl-sm px-4 py-3 text-sm leading-relaxed' }} whitespace-pre-line">
                            {{ $msg->content }}
                        </div>

                        @if($msg->role === 'assistant')
                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-mono text-slate-400 px-1">
                                @if($msg->model)
                                    <span>Model: {{ $msg->model }}</span>
                                @endif
                                @if($msg->total_tokens)
                                    <span>Tokens: {{ number_format($msg->total_tokens) }}</span>
                                @endif
                                @if($msg->latency_ms)
                                    <span>Latency: {{ number_format($msg->latency_ms) }}ms</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <x-admin.empty-state icon="message-square" title="Tidak ada pesan dalam sesi ini" />
            @endforelse
        </div>
    </div>

    {{-- Metadata Summary --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="admin-card p-6">
            <h2 class="font-display text-sm font-bold text-slate-900 mb-4">Ringkasan Sesi</h2>
            <dl class="space-y-3.5 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-400">ID Percakapan</dt>
                    <dd class="font-mono font-semibold text-slate-900 mt-0.5">#{{ $conversation->id }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Identitas Sesi (Anonim)</dt>
                    <dd class="font-mono text-xs text-slate-700 mt-0.5">{{ $conversation->masked_session }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Total Token Terpakai</dt>
                    <dd class="font-mono font-semibold text-slate-900 mt-0.5 tabular-nums">
                        {{ number_format((int) $conversation->messages->sum('total_tokens')) }} token
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Waktu Mulai</dt>
                    <dd class="text-xs text-slate-700 mt-0.5">{{ $conversation->created_at->format('d F Y, H:i') }} WIB</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Aktivitas Terakhir</dt>
                    <dd class="text-xs text-slate-700 mt-0.5">
                        {{ ($conversation->last_message_at ?: $conversation->updated_at)->format('d F Y, H:i') }} WIB
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>
@endsection
