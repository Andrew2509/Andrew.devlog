@extends('layouts.admin')

@section('title', 'Statistik Penggunaan AI - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Statistik Penggunaan AI')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">AI Assistant</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Statistik Penggunaan</span>
@endsection

@section('admin_content')
@php
    $maxDaily = 1;
    foreach ($dailyTrend as $d) {
        $maxDaily = max($maxDaily, (int) $d['messages']);
    }
    $total7dMessages = collect($dailyTrend)->sum('messages');
@endphp

<x-admin.page-header
    title="AI Assistant — Statistik Penggunaan"
    subtitle="Data pemakaian aktual percakapan, token OpenRouter, latensi respons, dan log fallback dari database."
>
    <x-slot:actions>
        <a href="{{ route('admin.ai.settings') }}" class="admin-btn-secondary">
            <i data-lucide="settings" class="w-4 h-4"></i>
            <span>Konfigurasi AI</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Submodule Tabs --}}
<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.ai.settings') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Konfigurasi AI</a>
    <a href="{{ route('admin.ai.knowledge.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Knowledge Base</a>
    <a href="{{ route('admin.ai.conversations.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Riwayat Chat</a>
    <a href="{{ route('admin.ai.usage') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Statistik Penggunaan</a>
</div>

{{-- Real KPI Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <x-admin.stat-card
        label="Total Percakapan"
        :value="number_format($totalConversations)"
        icon="message-square"
        tone="blue"
        :subtext="number_format($totalMessages) . ' total pesan tercatat'"
        :href="route('admin.ai.conversations.index')"
    />

    <x-admin.stat-card
        label="Tingkat Sukses AI"
        :value="$successRate !== null ? $successRate . '%' : '—'"
        icon="check-circle-2"
        :tone="$fallbackResponses > 0 ? 'amber' : 'emerald'"
        :subtext="$completedResponses . ' sukses · ' . $fallbackResponses . ' fallback'"
    />

    <x-admin.stat-card
        label="Total Token (Free Tier)"
        :value="number_format($totalTokens)"
        icon="cpu"
        tone="sky"
        :subtext="number_format($totalPromptTokens) . ' prompt · ' . number_format($totalCompletionTokens) . ' output'"
    />

    <x-admin.stat-card
        label="Rata-Rata Latensi"
        :value="$avgLatencyMs > 0 ? number_format($avgLatencyMs) . ' ms' : '—'"
        icon="activity"
        tone="slate"
        subtext="Waktu respons API OpenRouter"
    />
</div>

{{-- 7-Day Trend + Model Breakdown --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    <div class="lg:col-span-8 admin-card p-6 flex flex-col">
        <div class="flex items-center justify-between gap-3 mb-6">
            <div>
                <h2 class="font-display text-base font-bold text-slate-900">Volume Pesan 7 Hari Terakhir</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jumlah pesan pengunjung &amp; balasan AI per hari.</p>
            </div>
            <span class="text-xs font-mono font-semibold text-slate-500 tabular-nums">{{ number_format($total7dMessages) }} pesan</span>
        </div>

        @if($total7dMessages > 0)
            <div class="flex-1 flex flex-col justify-end">
                <div class="grid grid-cols-7 gap-2 sm:gap-4 items-end h-48 pt-6 pb-2 border-b border-slate-100">
                    @foreach($dailyTrend as $day)
                        @php $pct = $day['messages'] > 0 ? max(8, round(($day['messages'] / $maxDaily) * 100)) : 0; @endphp
                        <div class="flex flex-col items-center justify-end h-full">
                            <span class="text-[10px] font-mono font-semibold text-slate-500 mb-1 tabular-nums">{{ $day['messages'] }}</span>
                            <div
                                class="w-full max-w-[34px] rounded-t-md bg-blue-600 transition-all"
                                style="height: {{ $pct }}%; min-height: {{ $day['messages'] > 0 ? '6px' : '2px' }}; opacity: {{ $day['messages'] > 0 ? '1' : '0.15' }};"
                                title="{{ $day['label'] }}: {{ $day['messages'] }} pesan"
                            ></div>
                        </div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 gap-2 sm:gap-4 pt-2.5">
                    @foreach($dailyTrend as $day)
                        <span class="text-center text-[11px] font-medium text-slate-500 truncate">{{ $day['label'] }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <x-admin.empty-state
                icon="trending-up"
                title="Belum ada aktivitas chat dalam 7 hari terakhir"
                description="Grafik otomatis menampilkan data begitu pengunjung mulai berinteraksi dengan Andrew AI Assistant."
                class="py-10"
            />
        @endif
    </div>

    <div class="lg:col-span-4 admin-card p-6">
        <h2 class="font-display text-sm font-bold text-slate-900 mb-4">Model Gratis yang Digunakan</h2>
        @if($modelBreakdown->isNotEmpty())
            <div class="space-y-3.5">
                @foreach($modelBreakdown as $row)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                        <p class="font-mono text-xs font-semibold text-slate-900 truncate" title="{{ $row->model }}">{{ $row->model }}</p>
                        <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                            <span>{{ number_format($row->total) }} respons</span>
                            <span class="font-mono">{{ number_format($row->tokens) }} token</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-500 py-8 text-center">Belum ada data penggunaan model.</p>
        @endif
    </div>
</div>

{{-- Recent Fallback / Error Log --}}
<div class="admin-card overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-sm font-bold text-slate-900">Catatan Gangguan / Fallback Terbaru</h2>
            <p class="text-xs text-slate-500">Menampilkan respons fallback akibat limit OpenRouter (429), timeout, atau kunci API belum diatur.</p>
        </div>
        @if($lastHealth)
            <x-admin.status-badge :variant="!empty($lastHealth['healthy']) ? 'success' : 'warning'" dot>
                {{ !empty($lastHealth['healthy']) ? 'Provider Sehat' : ($lastHealth['error_code'] ?? 'Gangguan') }}
            </x-admin.status-badge>
        @endif
    </div>

    @if($recentErrors->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Percakapan</th>
                        <th>Model</th>
                        <th>Kode Error</th>
                        <th>Latensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentErrors as $err)
                        <tr>
                            <td class="whitespace-nowrap text-xs text-slate-600 font-mono">{{ $err->created_at->format('d M Y H:i') }}</td>
                            <td class="whitespace-nowrap">
                                @if($err->conversation)
                                    <a href="{{ route('admin.ai.conversations.show', $err->conversation) }}" class="text-xs font-semibold text-blue-600 hover:underline">#{{ $err->conversation_id }}</a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="font-mono text-xs text-slate-700">{{ $err->model ?: '-' }}</td>
                            <td>
                                <x-admin.status-badge variant="warning">{{ $err->error_code ?: 'FALLBACK' }}</x-admin.status-badge>
                            </td>
                            <td class="font-mono text-xs text-slate-500">{{ $err->latency_ms ? $err->latency_ms . ' ms' : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <x-admin.empty-state
            icon="check-circle-2"
            title="Tidak ada error atau fallback tercatat"
            description="Jika OpenRouter mengalami rate limit atau timeout, catatan diagnostik akan tampil otomatis di sini."
            class="py-10"
        />
    @endif
</div>
@endsection
