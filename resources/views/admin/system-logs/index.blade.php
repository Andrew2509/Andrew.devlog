@extends('layouts.admin')

@section('title', 'System Logs - Admin')
@section('header_title', 'System Logs')

@section('admin_content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">System &amp; API Logs</h1>
            <p class="text-sm text-slate-500 mt-0.5">Audit permintaan API eksternal (Hostinger, Payment Callback, AI) tanpa pernah menyimpan token/credential rahasia.</p>
        </div>
        <form action="{{ route('admin.system_logs.clear') }}" method="POST" onsubmit="return confirm('Hapus log API lebih lama dari 7 hari?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-red-50 hover:text-red-600 text-xs font-semibold cursor-pointer">
                Bersihkan Log &gt; 7 Hari
            </button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="admin-card p-4"><p class="text-xs text-slate-500">Total Request</p><p class="font-display text-2xl font-bold mt-1">{{ number_format($summary['total']) }}</p></div>
        <div class="admin-card p-4"><p class="text-xs text-slate-500">Berhasil</p><p class="font-display text-2xl font-bold text-emerald-600 mt-1">{{ number_format($summary['success']) }}</p></div>
        <div class="admin-card p-4"><p class="text-xs text-slate-500">Error / Timeout</p><p class="font-display text-2xl font-bold text-rose-600 mt-1">{{ number_format($summary['error']) }}</p></div>
        <div class="admin-card p-4"><p class="text-xs text-slate-500">Rata-rata Latency</p><p class="font-display text-2xl font-bold text-blue-600 mt-1">{{ $summary['avg_ms'] }} ms</p></div>
    </div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Service</th>
                        <th class="px-4 py-3">Endpoint</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Latency</th>
                        <th class="px-4 py-3">Ringkasan Error</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 font-mono text-slate-500 whitespace-nowrap">{{ optional($log->created_at)->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $log->provider }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $log->method }} {{ $log->endpoint }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded font-mono {{ $log->success ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $log->success ? 'OK' : ($log->error_code ?: 'ERROR') }} ({{ $log->status_code ?? '-' }})
                                </span>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-500">{{ $log->latency_ms ?? 0 }} ms</td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $log->message ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada log API tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
