@extends('layouts.admin')

@section('title', 'Domain Management - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Domain Management')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Domain Management</span>
@endsection

@section('admin_content')
<div x-data="{
        testing: false,
        testResult: null,
        editingExt: null,
        showTokenInput: false,
        providerBaseUrl: @js(old('hostinger_api_base_url', $apiBaseUrl)),
        providerTimeout: @js(old('hostinger_api_timeout', $apiTimeout)),
        providerPurchaseUrl: @js(old('hostinger_purchase_base_url', $purchaseBaseUrl)),
        resetProviderDefaults() {
            this.providerBaseUrl = 'https://developers.hostinger.com';
            this.providerTimeout = 15;
            this.providerPurchaseUrl = 'https://www.hostinger.com/domain-name-search';
        },
        async runConnectionTest() {
            this.testing = true;
            this.testResult = null;
            try {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const res = await fetch(@js(route('admin.domains.test_connection')), {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                this.testResult = await res.json();
            } catch {
                this.testResult = { ok: false, message: 'Gagal menjalankan uji koneksi ke server.' };
            } finally {
                this.testing = false;
            }
        }
    }">

    <x-admin.page-header
        title="Domain Management (Hostinger API)"
        subtitle="Kelola ekstensi domain, sinkronisasi harga resmi Hostinger Catalog API, statistik pencarian, dan status koneksi API."
    >
        <x-slot:actions>
            <a href="{{ route('domain.checker') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>Lihat Domain Checker</span>
            </a>
            <form action="{{ route('admin.domains.sync_pricing') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="admin-btn-primary">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Sinkronkan Harga Hostinger</span>
                </button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- 1. REAL METRICS SUMMARY --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Pencarian</p>
            <p class="font-display text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_searches']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ $stats['searches_today'] }} hari ini</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Domain Tersedia</p>
            <p class="font-display text-2xl font-bold text-emerald-700 mt-1">{{ number_format($stats['total_available']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Total hasil AVAILABLE</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-600">Tidak Tersedia</p>
            <p class="font-display text-2xl font-bold text-rose-700 mt-1">{{ number_format($stats['total_taken']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Total hasil TAKEN</p>
        </div>
        <div class="admin-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Error API</p>
            <p class="font-display text-2xl font-bold text-amber-700 mt-1">{{ number_format($stats['total_errors']) }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Insiden / timeout</p>
        </div>
        <div class="admin-card p-4 col-span-2 lg:col-span-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-600">Ekstensi Aktif</p>
            <p class="font-display text-2xl font-bold text-slate-900 mt-1">{{ $stats['active_extensions'] }} <span class="text-sm font-normal text-slate-400">/ {{ $stats['total_extensions'] }}</span></p>
            <p class="text-xs text-slate-500 mt-0.5">{{ $stats['synced_extensions'] }} tersinkron API</p>
        </div>
    </div>

    {{-- 2. PROVIDER CONFIGURATION & API CONNECTION STATUS --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <div class="lg:col-span-7 admin-card p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="globe" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">Provider Domain API — Hostinger</h2>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono text-[10px] font-semibold text-slate-600">OpenAPI v10.1.3</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Atur kredensial dan endpoint Hostinger langsung dari Admin Panel tanpa perlu edit file <code class="font-mono">.env</code>.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if($apiConfigured)
                        <x-admin.status-badge variant="success" dot>
                            {{ $tokenSource === 'settings' ? 'Aktif (Admin Panel)' : 'Aktif (Fallback .env)' }}
                        </x-admin.status-badge>
                    @else
                        <x-admin.status-badge variant="warning" dot>Belum Diisi</x-admin.status-badge>
                    @endif
                </div>
            </div>

            {{-- Sync & Connection Strip --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-xs">
                <div class="space-y-0.5">
                    <p class="font-semibold text-slate-800">Sinkronisasi Katalog Harga Terakhir:</p>
                    <p class="text-slate-500">{{ $lastSyncedHuman ?: 'Belum pernah disinkronkan dari Hostinger Catalog API' }}</p>
                </div>
                <button type="button"
                        @click="runConnectionTest()"
                        :disabled="testing"
                        class="admin-btn-secondary py-2 px-3.5 text-xs">
                    <i data-lucide="activity" class="w-3.5 h-3.5"></i>
                    <span x-text="testing ? 'Menguji koneksi...' : 'Uji Koneksi Hostinger API'">Uji Koneksi Hostinger API</span>
                </button>
            </div>

            <div x-show="testResult" x-cloak class="rounded-xl px-4 py-3 text-xs font-medium border"
                 :class="testResult?.ok ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
                <span x-text="testResult?.message"></span>
            </div>

            {{-- Full 4-Field Provider Configuration Form --}}
            <form action="{{ route('admin.domains.settings.update') }}" method="POST" class="space-y-4">
                @csrf

                {{-- 1. HOSTINGER_API_TOKEN --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label for="hostinger_api_token" class="admin-label mb-0 flex items-center gap-1.5">
                            <span>Hostinger API Token</span>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">HOSTINGER_API_TOKEN</code>
                        </label>
                        <a href="https://hpanel.hostinger.com/profile/api" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
                            <span>Ambil Token di hPanel</span>
                            <i data-lucide="external-link" class="w-3 h-3"></i>
                        </a>
                    </div>
                    <div class="relative">
                        <input :type="showTokenInput ? 'text' : 'password'"
                               name="hostinger_api_token"
                               id="hostinger_api_token"
                               autocomplete="new-password"
                               class="admin-input pr-11 text-xs font-mono @error('hostinger_api_token') is-invalid @enderror"
                               placeholder="{{ $hasSettingsToken ? '•••••••••••• (tersimpan di Admin Panel — kosongkan untuk mempertahankan)' : ($hasEnvToken ? '•••••••••••• (menggunakan fallback .env — isi di sini untuk override)' : 'Masukkan token API Hostinger (boleh dengan atau tanpa Bearer)') }}">
                        <button type="button"
                                @click="showTokenInput = !showTokenInput"
                                aria-label="Tampilkan atau sembunyikan input token"
                                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 flex items-center justify-center absolute right-1.5 top-1/2 -translate-y-1/2 cursor-pointer">
                            <i :data-lucide="showTokenInput ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                        </button>
                    </div>
                    @error('hostinger_api_token')<p class="admin-error">{{ $message }}</p>@enderror
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>Disimpan aman di backend &amp; tidak pernah dikirim ke browser pengunjung.</span>
                        @if($hasSettingsToken)
                            <label class="inline-flex items-center gap-1.5 text-rose-600 font-medium cursor-pointer">
                                <input type="checkbox" name="clear_hostinger_api_token" value="1" class="rounded border-rose-300">
                                <span>Hapus token Admin Panel</span>
                            </label>
                        @endif
                    </div>
                </div>

                {{-- 2 & 3. HOSTINGER_API_BASE_URL + HOSTINGER_API_TIMEOUT --}}
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                    <div class="sm:col-span-8">
                        <label for="hostinger_api_base_url" class="admin-label flex items-center gap-1.5">
                            <span>Base URL API</span>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">HOSTINGER_API_BASE_URL</code>
                        </label>
                        <input type="url"
                               name="hostinger_api_base_url"
                               id="hostinger_api_base_url"
                               x-model="providerBaseUrl"
                               required
                               class="admin-input text-xs font-mono @error('hostinger_api_base_url') is-invalid @enderror"
                               placeholder="https://developers.hostinger.com">
                        @error('hostinger_api_base_url')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-4">
                        <label for="hostinger_api_timeout" class="admin-label flex items-center gap-1.5">
                            <span>Timeout (detik)</span>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">TIMEOUT</code>
                        </label>
                        <input type="number"
                               name="hostinger_api_timeout"
                               id="hostinger_api_timeout"
                               x-model="providerTimeout"
                               min="5"
                               max="30"
                               required
                               class="admin-input text-xs font-mono @error('hostinger_api_timeout') is-invalid @enderror"
                               placeholder="15">
                        @error('hostinger_api_timeout')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- 4. HOSTINGER_DOMAIN_PURCHASE_URL --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label for="hostinger_purchase_base_url" class="admin-label mb-0 flex items-center gap-1.5">
                            <span>URL Pembelian Hostinger</span>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono text-slate-600">HOSTINGER_DOMAIN_PURCHASE_URL</code>
                        </label>
                        <div class="flex items-center gap-1.5 text-[10px]">
                            <button type="button" @click="providerPurchaseUrl = 'https://www.hostinger.com/domain-name-search'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-700 font-semibold cursor-pointer">Global (.com)</button>
                            <button type="button" @click="providerPurchaseUrl = 'https://www.hostinger.com/id/domain-murah'" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-700 font-semibold cursor-pointer">Indonesia (/id)</button>
                        </div>
                    </div>
                    <input type="url"
                           name="hostinger_purchase_base_url"
                           id="hostinger_purchase_base_url"
                           x-model="providerPurchaseUrl"
                           required
                           class="admin-input text-xs font-mono @error('hostinger_purchase_base_url') is-invalid @enderror"
                           placeholder="https://www.hostinger.com/domain-name-search">
                    @error('hostinger_purchase_base_url')<p class="admin-error">{{ $message }}</p>@enderror
                    <p class="text-[11px] text-slate-500 mt-1">Nama domain yang tersedia otomatis diteruskan ke parameter <code class="font-mono">?domain=...</code> saat pengunjung klik tombol Beli Domain.</p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <button type="button"
                            @click="resetProviderDefaults()"
                            class="text-xs font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
                        Reset Endpoint Default
                    </button>
                    <button type="submit" class="admin-btn-primary py-2.5 px-5 text-xs">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Konfigurasi Provider</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Top Queries & Quick Add Extension --}}
        <div class="lg:col-span-5 space-y-6">
            <div class="admin-card p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Kata Kunci Domain Terpopuler</h2>
                @if($topQueries->isNotEmpty())
                    <ul class="divide-y divide-slate-100 text-xs">
                        @foreach($topQueries as $top)
                            <li class="py-2 flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-slate-800">{{ $top->domain_label }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">{{ $top->search_count }}x dicari</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-slate-500">Belum ada riwayat pencarian domain dari pengunjung.</p>
                @endif
            </div>

            <div class="admin-card p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Ekstensi Domain Baru</h2>
                <form action="{{ route('admin.domains.extensions.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-4">
                        <label for="new_tld" class="admin-label">TLD</label>
                        <input type="text" name="tld" id="new_tld" required placeholder="io / biz.id" class="admin-input py-2 text-xs font-mono">
                    </div>
                    <div class="sm:col-span-5">
                        <label for="new_category" class="admin-label">Kategori</label>
                        <select name="category" id="new_category" class="admin-select py-2 text-xs">
                            @foreach($categories as $cKey => $cLabel)
                                <option value="{{ $cKey }}">{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <button type="submit" class="admin-btn-primary w-full py-2 text-xs">Tambah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 3. EXTENSIONS & PRICING MANAGEMENT --}}
    <div class="admin-card overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar Ekstensi &amp; Harga Domain</h2>
                <p class="text-xs text-slate-500 mt-0.5">Harga resmi disinkronkan dari Hostinger Catalog API. Anda dapat menambahkan harga manual cadangan dengan label verifikasi transparan.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ekstensi</th>
                        <th>Registrasi (Thn 1)</th>
                        <th>Renewal (/thn)</th>
                        <th>Transfer</th>
                        <th>Sumber &amp; Pembaruan</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($extensions as $ext)
                        @php $p = $ext->toPricingArray(); @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-900">{{ $ext->label }}</span>
                                    @if($ext->is_popular)
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-semibold">Populer</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-400">{{ $p['category_label'] }} · #{{ $ext->sort_order }}</p>
                            </td>
                            <td class="whitespace-nowrap font-semibold text-slate-900">
                                {{ $p['registration_formatted'] ?: 'Belum tersedia' }}
                            </td>
                            <td class="whitespace-nowrap text-slate-700">
                                {{ $p['renewal_formatted'] ?: 'Belum tersedia' }}
                            </td>
                            <td class="whitespace-nowrap text-slate-600 text-xs">
                                {{ $p['transfer_formatted'] ?: '—' }}
                            </td>
                            <td>
                                @if($p['is_official_api'])
                                    <x-admin.status-badge variant="success">Hostinger API</x-admin.status-badge>
                                @elseif($p['is_manual'])
                                    <x-admin.status-badge variant="warning">Manual (Perlu Verifikasi)</x-admin.status-badge>
                                @else
                                    <x-admin.status-badge variant="neutral">Belum Tersedia</x-admin.status-badge>
                                @endif
                                @if($p['updated_human'])
                                    <p class="text-[10px] text-slate-400 mt-1">{{ $p['updated_human'] }}</p>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('admin.domains.extensions.toggle', $ext) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="field" value="is_active">
                                    <button type="submit" class="cursor-pointer">
                                        @if($ext->is_active)
                                            <x-admin.status-badge variant="success" dot>Aktif</x-admin.status-badge>
                                        @else
                                            <x-admin.status-badge variant="neutral">Nonaktif</x-admin.status-badge>
                                        @endif
                                    </button>
                                </form>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @php
                                    $editPayload = [
                                        'id' => $ext->id,
                                        'label' => $ext->label,
                                        'action' => route('admin.domains.extensions.update', $ext),
                                        'category' => $ext->category,
                                        'sort_order' => $ext->sort_order,
                                        'is_active' => $ext->is_active,
                                        'is_popular' => $ext->is_popular,
                                        'use_manual_pricing' => $ext->use_manual_pricing,
                                        'manual_registration_price' => $ext->manual_registration_price,
                                        'manual_renewal_price' => $ext->manual_renewal_price,
                                        'manual_transfer_price' => $ext->manual_transfer_price,
                                        'manual_promo_label' => $ext->manual_promo_label,
                                        'manual_note' => $ext->manual_note,
                                    ];
                                @endphp
                                <button type="button"
                                        @click='editingExt = @json($editPayload)'
                                        class="admin-icon-btn"
                                        title="Edit ekstensi & harga manual">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- 4. SEARCH HISTORY & ERROR LOGS --}}
    <div class="admin-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Riwayat Pencarian Domain &amp; Log API</h2>
                <p class="text-xs text-slate-500 mt-0.5">Rekam jejak pencarian tanpa menyimpan data pribadi pengunjung.</p>
            </div>
            <form action="{{ route('admin.domains.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari domain / error..." class="admin-input py-1.5 text-xs w-44">
                <select name="status" class="admin-select py-1.5 text-xs w-36">
                    <option value="">Semua Status</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Sukses (Live)</option>
                    <option value="cache_hit" {{ request('status') === 'cache_hit' ? 'selected' : '' }}>Cache Hit</option>
                    <option value="partial_error" {{ request('status') === 'partial_error' ? 'selected' : '' }}>Partial Error</option>
                    <option value="error" {{ request('status') === 'error' ? 'selected' : '' }}>Error API</option>
                </select>
                <button type="submit" class="admin-btn-primary py-1.5 px-3 text-xs">Filter</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Query Domain</th>
                        <th>Hasil</th>
                        <th>Status &amp; Latency</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-xs text-slate-500">
                                {{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                            </td>
                            <td>
                                <p class="font-mono text-xs font-bold text-slate-900">{{ $log->query }}</p>
                                <p class="text-[11px] text-slate-400">{{ $log->total_checked }} ekstensi dicek</p>
                            </td>
                            <td class="whitespace-nowrap text-xs">
                                <span class="text-emerald-700 font-semibold">{{ $log->available_count }} tersedia</span> ·
                                <span class="text-rose-700 font-semibold">{{ $log->taken_count }} terdaftar</span>
                                @if($log->error_count > 0)
                                    · <span class="text-amber-700 font-semibold">{{ $log->error_count }} error</span>
                                @endif
                            </td>
                            <td>
                                @if($log->status === 'error')
                                    <x-admin.status-badge variant="danger" dot>{{ $log->error_code ?: 'ERROR' }}</x-admin.status-badge>
                                    @if($log->error_message)
                                        <p class="text-[11px] text-rose-600 mt-1 max-w-xs truncate" title="{{ $log->error_message }}">{{ $log->error_message }}</p>
                                    @endif
                                @elseif($log->status === 'cache_hit')
                                    <x-admin.status-badge variant="neutral">Cache Hit</x-admin.status-badge>
                                @else
                                    <x-admin.status-badge variant="success" dot>Sukses</x-admin.status-badge>
                                @endif
                                @if($log->latency_ms !== null)
                                    <span class="ml-1.5 font-mono text-[10px] text-slate-400">{{ $log->latency_ms }} ms</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <form action="{{ route('admin.domains.logs.destroy', $log) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="admin-icon-btn admin-icon-btn-danger" title="Hapus log">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-xs text-slate-500">
                                Belum ada riwayat pencarian domain.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- EDIT EXTENSION / MANUAL PRICING MODAL --}}
    <template x-teleport="body">
        <div x-show="editingExt"
             x-cloak
             @click.self="editingExt = null"
             @keydown.escape.window="editingExt = null"
             class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div x-show="editingExt" class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">
                        Edit Ekstensi <span class="font-mono text-blue-600" x-text="editingExt?.label"></span>
                    </h3>
                    <button type="button" @click="editingExt = null" class="text-slate-400 hover:text-slate-800 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form :action="editingExt?.action" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="admin-label">Kategori</label>
                            <select name="category" x-model="editingExt.category" class="admin-select text-xs">
                                @foreach($categories as $cKey => $cLabel)
                                    <option value="{{ $cKey }}">{{ $cLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="admin-label">Urutan Tampil</label>
                            <input type="number" name="sort_order" x-model="editingExt.sort_order" min="0" max="999" class="admin-input text-xs">
                        </div>
                    </div>

                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-amber-900">Override Harga Manual (Opsional)</p>
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-900 cursor-pointer">
                                <input type="checkbox" name="use_manual_pricing" value="1" :checked="editingExt?.use_manual_pricing" class="rounded border-amber-400">
                                <span>Aktifkan Harga Manual</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-amber-800">Jika diaktifkan, website akan menandai harga secara transparan sebagai "Harga Manual Admin (Perlu Verifikasi di Hostinger)".</p>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="admin-label text-[11px]">Registrasi (IDR)</label>
                                <input type="number" name="manual_registration_price" x-model="editingExt.manual_registration_price" min="0" class="admin-input py-1.5 text-xs" placeholder="159900">
                            </div>
                            <div>
                                <label class="admin-label text-[11px]">Renewal (IDR)</label>
                                <input type="number" name="manual_renewal_price" x-model="editingExt.manual_renewal_price" min="0" class="admin-input py-1.5 text-xs" placeholder="209900">
                            </div>
                            <div>
                                <label class="admin-label text-[11px]">Transfer (IDR)</label>
                                <input type="number" name="manual_transfer_price" x-model="editingExt.manual_transfer_price" min="0" class="admin-input py-1.5 text-xs" placeholder="173900">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <input type="text" name="manual_promo_label" x-model="editingExt.manual_promo_label" placeholder="Label promo (opsional)" class="admin-input py-1.5 text-xs">
                            <input type="text" name="manual_note" x-model="editingExt.manual_note" placeholder="Catatan sumber harga..." class="admin-input py-1.5 text-xs">
                        </div>
                    </div>

                    <div class="flex items-center gap-6 pt-1 text-xs font-semibold text-slate-700">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" :checked="editingExt?.is_active" class="rounded border-slate-300 text-blue-600">
                            <span>Tampilkan di Domain Checker</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_popular" value="1" :checked="editingExt?.is_popular" class="rounded border-slate-300 text-blue-600">
                            <span>Tandai Populer</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2.5">
                        <button type="button" @click="editingExt = null" class="admin-btn-secondary py-2 px-4 text-xs">Batal</button>
                        <button type="submit" class="admin-btn-primary py-2 px-4 text-xs">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
