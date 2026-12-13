@extends('layouts.admin')

@section('title', 'Konfigurasi AI Assistant - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Konfigurasi AI')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">AI Assistant</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Konfigurasi AI</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Konfigurasi Andrew AI Assistant"
    subtitle="Kelola kredensial & endpoint AI Provider (AI Coding Partner API / OpenRouter), pesan sambutan, parameter respons, dan rate limit langsung dari Admin Panel."
>
    <x-slot:actions>
        <form action="{{ route('admin.ai.settings.test') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="admin-btn-secondary">
                <i data-lucide="zap" class="w-4 h-4 text-blue-600"></i>
                <span>Uji Koneksi</span>
            </button>
        </form>
        <a href="{{ route('admin.ai.knowledge.index') }}" class="admin-btn-secondary">
            <i data-lucide="book-open" class="w-4 h-4"></i>
            <span>Knowledge Base</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- AI Submodule Tabs --}}
<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.ai.settings') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Konfigurasi AI</a>
    <a href="{{ route('admin.ai.knowledge.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Knowledge Base</a>
    <a href="{{ route('admin.ai.conversations.index') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Riwayat Chat</a>
    <a href="{{ route('admin.ai.usage') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Statistik Penggunaan</a>
</div>

{{-- Provider Health & API Status Notice --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="admin-card p-4 flex items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-slate-500">Status Widget Publik</p>
            <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $enabled ? 'Aktif di Website' : 'Dinonaktifkan' }}</p>
        </div>
        <x-admin.status-badge :variant="$enabled ? 'success' : 'neutral'" dot>{{ $enabled ? 'Aktif' : 'Off' }}</x-admin.status-badge>
    </div>

    <div class="admin-card p-4 flex items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-slate-500">Sumber API Key</p>
            <p class="mt-0.5 text-sm font-bold text-slate-900">
                @if($hasDbKey)
                    Tersimpan di Admin Panel
                @elseif($hasEnvKey)
                    Fallback dari .env
                @else
                    Belum Diisi
                @endif
            </p>
        </div>
        <x-admin.status-badge :variant="$hasAnyKey ? 'success' : 'warning'" dot>{{ $hasAnyKey ? 'Siap' : 'Wajib Diisi' }}</x-admin.status-badge>
    </div>

    <div class="admin-card p-4 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium text-slate-500">Status Terakhir Provider</p>
            <p class="mt-0.5 text-xs font-semibold text-slate-800 truncate">
                {{ $lastHealth['message'] ?? 'Belum ada pengujian koneksi' }}
            </p>
        </div>
        @if($lastHealth)
            <x-admin.status-badge :variant="!empty($lastHealth['healthy']) ? 'success' : 'warning'" dot>
                {{ !empty($lastHealth['healthy']) ? 'Normal' : ($lastHealth['error_code'] ?? 'Gangguan') }}
            </x-admin.status-badge>
        @else
            <x-admin.status-badge variant="neutral">Standby</x-admin.status-badge>
        @endif
    </div>
</div>

@if($lastHealth && empty($lastHealth['healthy']))
    <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3 text-sm text-amber-900">
        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
        <div>
            <p class="font-semibold">Peringatan Provider {{ $providerLabel }} ({{ $lastHealth['error_code'] ?? 'ERROR' }})</p>
            <p class="text-xs text-amber-800 mt-0.5">{{ $lastHealth['message'] }} — Pengunjung sementara menerima pesan fallback ramah dan diarahkan ke WhatsApp.</p>
        </div>
    </div>
@endif

<div
    class="max-w-4xl"
    x-data="{
        selectedProvider: @js(old('ai_provider', $provider)),
        selectedModel: @js(old('ai_openrouter_model', $model)),
        selectedBaseUrl: @js(old('ai_openrouter_base_url', $baseUrl)),
        allowPaid: @js((bool) old('ai_openrouter_allow_paid', $allowPaidOpenRouter)),
        orModels: @js($fallbackOpenRouterCatalog),
        orSource: 'preset',
        orLoading: false,
        orLoaded: false,
        orFilter: 'free_router',
        orSearch: '',
        orCatalogUrl: @js(route('admin.ai.settings.openrouter_models')),

        init() {
            if (this.selectedProvider === 'openrouter') {
                this.loadOpenRouterModels(false);
            }
        },

        onProviderChange() {
            if (this.selectedProvider === 'aicoding') {
                if (!this.selectedBaseUrl || this.selectedBaseUrl.includes('openrouter.ai')) {
                    this.selectedBaseUrl = 'https://partner.api-github.com/v1';
                }
                if (!this.selectedModel || this.selectedModel.startsWith('openrouter/') || this.selectedModel.endsWith(':free')) {
                    this.selectedModel = 'sonnet-55';
                }
            } else if (this.selectedProvider === 'openrouter') {
                if (!this.selectedBaseUrl || this.selectedBaseUrl.includes('partner.api-github.com')) {
                    this.selectedBaseUrl = 'https://openrouter.ai/api/v1';
                }
                if (!this.selectedModel || this.selectedModel === 'sonnet-55') {
                    this.selectedModel = 'openrouter/free';
                }
                if (!this.orLoaded) {
                    this.loadOpenRouterModels(false);
                }
            }
        },

        async loadOpenRouterModels(forceRefresh = false) {
            this.orLoading = true;
            try {
                const url = forceRefresh ? `${this.orCatalogUrl}?refresh=1` : this.orCatalogUrl;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (res.ok) {
                    const data = await res.json();
                    if (Array.isArray(data.models) && data.models.length > 0) {
                        this.orModels = data.models;
                        this.orSource = data.source || 'live';
                        this.orLoaded = true;
                    }
                }
            } catch {
                // Keep static fallback catalog on network failure
            } finally {
                this.orLoading = false;
            }
        },

        selectOpenRouterModel(m) {
            this.selectedModel = m.id;
            if (m.category === 'paid') {
                this.allowPaid = true;
            }
        },

        formatCtx(ctx) {
            if (!ctx) return '';
            if (ctx >= 1000000) return `${(ctx / 1000000).toFixed(ctx % 1000000 === 0 ? 0 : 1)}M ctx`;
            if (ctx >= 1000) return `${Math.round(ctx / 1000)}K ctx`;
            return `${ctx} ctx`;
        },

        get filteredOrModels() {
            const q = this.orSearch.trim().toLowerCase();
            return this.orModels.filter((m) => {
                if (this.orFilter === 'free_router' && !(m.is_free || m.is_router)) return false;
                if (this.orFilter === 'router' && !m.is_router) return false;
                if (this.orFilter === 'free' && !m.is_free) return false;
                if (q && !m.id.toLowerCase().includes(q) && !(m.name || '').toLowerCase().includes(q)) return false;
                return true;
            });
        },

        get freeRouterCount() {
            return this.orModels.filter((m) => m.is_free || m.is_router).length;
        },

        get routerCount() {
            return this.orModels.filter((m) => m.is_router).length;
        },

        get freeCount() {
            return this.orModels.filter((m) => m.is_free).length;
        }
    }"
>
    <form action="{{ route('admin.ai.settings.update') }}" method="POST" class="space-y-6">
        @csrf

        {{-- Section 1: Provider Configuration (Manual via Admin Panel) --}}
        <div class="admin-card p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="font-display text-base font-bold text-slate-900">Provider AI &amp; Kredensial API</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Isi langsung lewat Admin Panel tanpa perlu mengedit file <code class="font-mono">.env</code> secara manual.</p>
                </div>
                <x-admin.status-badge variant="primary" dot>
                    <span x-text="selectedProvider === 'openrouter' ? 'OpenRouter Free-First' : 'Partner API (OpenAI-Compatible)'">{{ $provider === 'openrouter' ? 'OpenRouter Free-First' : 'Partner API (OpenAI-Compatible)' }}</span>
                </x-admin.status-badge>
            </div>

            {{-- Master Toggle --}}
            <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Aktifkan Widget Andrew AI Assistant</p>
                    <p class="text-xs text-slate-500 mt-0.5">Tampilkan floating chat AI di pojok kanan bawah seluruh halaman publik website.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="ai_chat_enabled" value="1" class="sr-only peer" {{ old('ai_chat_enabled', $enabled) ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-blue-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                </label>
            </div>

            {{-- Provider + API Key --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="ai_provider" class="admin-label">AI Provider</label>
                    <select name="ai_provider" id="ai_provider" x-model="selectedProvider" @change="onProviderChange()" class="admin-select">
                        <option value="aicoding" {{ old('ai_provider', $provider) === 'aicoding' ? 'selected' : '' }}>AI Coding Partner API (partner.api-github.com)</option>
                        <option value="openrouter" {{ old('ai_provider', $provider) === 'openrouter' ? 'selected' : '' }}>OpenRouter API (Free-First)</option>
                    </select>
                    <p class="admin-help" x-text="selectedProvider === 'openrouter' ? 'Menggunakan OpenRouter Chat Completions khusus model gratis.' : 'Menggunakan endpoint OpenAI-compatible (Authorization: Bearer AICODING_API_KEY).'"></p>
                </div>

                <div>
                    <label for="ai_openrouter_api_key" class="admin-label">
                        API Key
                        <span class="font-mono text-[11px] font-normal text-slate-400 ml-1" x-text="selectedProvider === 'openrouter' ? 'OPENROUTER_API_KEY' : 'AICODING_API_KEY'">{{ $provider === 'openrouter' ? 'OPENROUTER_API_KEY' : 'AICODING_API_KEY' }}</span>
                    </label>
                    <input type="password" name="ai_openrouter_api_key" id="ai_openrouter_api_key" autocomplete="new-password" value=""
                           class="admin-input font-mono text-xs @error('ai_openrouter_api_key') is-invalid @enderror"
                           placeholder="{{ $hasDbKey ? '•••••••••••• (tersimpan, kosongkan untuk mempertahankan)' : ($hasEnvKey ? 'Aktif dari .env — isi di sini untuk override' : 'Masukkan API Key provider...') }}">
                    <p class="admin-help">Disimpan aman di server dan tidak pernah ditampilkan kembali ke browser.</p>
                    @if($hasDbKey)
                        <label class="inline-flex items-center gap-2 mt-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="clear_ai_openrouter_api_key" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                            <span>Hapus API key tersimpan di Admin Panel</span>
                        </label>
                    @endif
                    @error('ai_openrouter_api_key')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Model ID --}}
            <div>
                <label for="ai_openrouter_model" class="admin-label">
                    Model AI <span class="text-red-500">*</span>
                    <span class="font-mono text-[11px] font-normal text-slate-400 ml-1" x-text="selectedProvider === 'openrouter' ? 'OPENROUTER_MODEL' : 'AICODING_MODEL'">{{ $provider === 'openrouter' ? 'OPENROUTER_MODEL' : 'AICODING_MODEL' }}</span>
                </label>
                <input type="text" name="ai_openrouter_model" id="ai_openrouter_model" x-model="selectedModel" value="{{ old('ai_openrouter_model', $model) }}" required
                       class="admin-input font-mono text-xs @error('ai_openrouter_model') is-invalid @enderror"
                       :placeholder="selectedProvider === 'openrouter' ? 'openrouter/free' : 'sonnet-55'">

                {{-- Preset chips for AI Coding Partner API --}}
                <div x-show="selectedProvider === 'aicoding'" class="mt-2 flex flex-wrap gap-1.5">
                    @foreach($recommendedAicodingModels as $mId => $mLabel)
                        <button type="button" @click="selectedModel = @js($mId)"
                                :class="selectedModel === @js($mId) ? 'bg-blue-50 border-blue-300 text-blue-700' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
                                class="px-2.5 py-1 rounded-md border text-[11px] font-mono transition-colors cursor-pointer"
                                title="{{ $mLabel }}">
                            {{ $mId }}
                        </button>
                    @endforeach
                </div>

                {{-- Full Interactive OpenRouter Model Browser (Free, Auto Router, Auto Code, & All Live Models) --}}
                <div x-show="selectedProvider === 'openrouter'" x-cloak class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="orFilter = 'free_router'"
                                    :class="orFilter === 'free_router' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer">
                                Gratis &amp; Router (<span x-text="freeRouterCount"></span>)
                            </button>
                            <button type="button" @click="orFilter = 'router'"
                                    :class="orFilter === 'router' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer">
                                Auto / Auto Code (<span x-text="routerCount"></span>)
                            </button>
                            <button type="button" @click="orFilter = 'free'"
                                    :class="orFilter === 'free' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer">
                                Khusus Gratis (<span x-text="freeCount"></span>)
                            </button>
                            <button type="button" @click="orFilter = 'all'"
                                    :class="orFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                    class="px-2.5 py-1 rounded-lg border text-[11px] font-semibold transition-colors cursor-pointer">
                                Semua Model (<span x-text="orModels.length"></span>)
                            </button>
                        </div>

                        <button type="button" @click="loadOpenRouterModels(true)" :disabled="orLoading"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-semibold text-slate-700 transition-colors cursor-pointer disabled:opacity-50 self-start sm:self-auto">
                            <span x-show="!orLoading">&#x21bb; Muat Ulang Live</span>
                            <span x-show="orLoading" x-cloak>Memuat katalog...</span>
                        </button>
                    </div>

                    <div class="relative">
                        <input type="search" x-model="orSearch" placeholder="Cari model OpenRouter (contoh: auto-code, auto, free, gemma, nemotron, sonnet)..."
                               class="admin-input py-2 text-xs bg-white">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-72 overflow-y-auto pr-1 custom-scrollbar">
                        <template x-for="m in filteredOrModels" :key="m.id">
                            <button
                                type="button"
                                @click="selectOpenRouterModel(m)"
                                :class="selectedModel === m.id
                                    ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-500/30'
                                    : 'bg-white border-slate-200 hover:border-blue-300 hover:bg-blue-50/30'"
                                class="text-left p-2.5 rounded-lg border transition-all cursor-pointer flex flex-col gap-1"
                            >
                                <div class="flex items-center justify-between gap-2 w-full">
                                    <span class="font-mono text-[11px] font-semibold text-slate-900 truncate" x-text="m.id"></span>
                                    <span
                                        :class="m.category === 'free'
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : (m.category === 'router'
                                                ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                : 'bg-amber-50 text-amber-700 border-amber-200')"
                                        class="px-1.5 py-0.5 rounded border text-[10px] font-semibold shrink-0"
                                        x-text="m.price_label"
                                    ></span>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <span class="truncate" x-text="m.name"></span>
                                    <span x-show="m.context_length" class="font-mono text-[10px] text-slate-400 shrink-0" x-text="formatCtx(m.context_length)"></span>
                                </div>
                            </button>
                        </template>
                    </div>

                    <p x-show="filteredOrModels.length === 0" x-cloak class="text-xs text-slate-500 text-center py-4">
                        Tidak ada model yang cocok dengan pencarian "<span x-text="orSearch"></span>".
                    </p>

                    <div class="pt-2 border-t border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="ai_openrouter_allow_paid" value="1" x-model="allowPaid" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span>Izinkan model berbayar OpenRouter (di luar <code class="font-mono">:free</code> &amp; <code class="font-mono">openrouter/*</code>)</span>
                        </label>
                        <span class="text-[10px] font-mono text-slate-400" x-text="orSource === 'live' ? 'Sumber: Live API OpenRouter' : 'Sumber: Preset bawaan'"></span>
                    </div>
                </div>

                <p class="admin-help" x-show="selectedProvider === 'aicoding'">Default model Partner API: <code class="font-mono">sonnet-55</code>. Kamu dapat mengganti ke model lain yang didukung endpoint.</p>
                <p class="admin-help" x-show="selectedProvider === 'openrouter'" x-cloak>Mendukung seluruh model gratis (<code class="font-mono">openrouter/free</code>, <code class="font-mono">:free</code>) serta router OpenRouter (<code class="font-mono">openrouter/auto</code>, <code class="font-mono">openrouter/auto-code</code>). Catatan: <code class="font-mono">openrouter/auto</code> &amp; <code class="font-mono">openrouter/auto-code</code> dapat mengarah ke model berbayar jika saldo kredit OpenRouter tersedia.</p>
                @error('ai_openrouter_model')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            {{-- Base URL (+ Optional OpenRouter Headers) --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-2 border-t border-slate-100">
                <div :class="selectedProvider === 'aicoding' ? 'md:col-span-3' : ''">
                    <label for="ai_openrouter_base_url" class="admin-label">
                        Base URL <span class="text-red-500">*</span>
                        <span class="block font-mono text-[10px] font-normal text-slate-400" x-text="selectedProvider === 'openrouter' ? 'OPENROUTER_BASE_URL' : 'AICODING_BASE_URL'">{{ $provider === 'openrouter' ? 'OPENROUTER_BASE_URL' : 'AICODING_BASE_URL' }}</span>
                    </label>
                    <input type="url" name="ai_openrouter_base_url" id="ai_openrouter_base_url" x-model="selectedBaseUrl" required
                           value="{{ old('ai_openrouter_base_url', $baseUrl) }}"
                           class="admin-input font-mono text-xs @error('ai_openrouter_base_url') is-invalid @enderror"
                           :placeholder="selectedProvider === 'openrouter' ? 'https://openrouter.ai/api/v1' : 'https://partner.api-github.com/v1'">
                    @error('ai_openrouter_base_url')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div x-show="selectedProvider === 'openrouter'" x-cloak>
                    <label for="ai_openrouter_site_url" class="admin-label">
                        Site URL (Referer)
                        <span class="block font-mono text-[10px] font-normal text-slate-400">OPENROUTER_SITE_URL</span>
                    </label>
                    <input type="url" name="ai_openrouter_site_url" id="ai_openrouter_site_url"
                           value="{{ old('ai_openrouter_site_url', $siteUrl) }}"
                           class="admin-input font-mono text-xs @error('ai_openrouter_site_url') is-invalid @enderror"
                           placeholder="https://andrewdevlog.pabm.space">
                    @error('ai_openrouter_site_url')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div x-show="selectedProvider === 'openrouter'" x-cloak>
                    <label for="ai_openrouter_app_name" class="admin-label">
                        App Name (X-Title)
                        <span class="block font-mono text-[10px] font-normal text-slate-400">OPENROUTER_APP_NAME</span>
                    </label>
                    <input type="text" name="ai_openrouter_app_name" id="ai_openrouter_app_name"
                           value="{{ old('ai_openrouter_app_name', $appName) }}"
                           class="admin-input text-xs @error('ai_openrouter_app_name') is-invalid @enderror"
                           placeholder="Andrew.DevLog Studio">
                    @error('ai_openrouter_app_name')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Section 2: Behavior, Welcome Message & Rate Limit --}}
        <div class="admin-card p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-slate-100">
                <h2 class="font-display text-base font-bold text-slate-900">Perilaku Respons &amp; Batas Keamanan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kontrol panjang jawaban, konsistensi faktual, batas request per menit, dan pesan sambutan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label for="ai_max_tokens" class="admin-label">Max Response Tokens <span class="text-red-500">*</span></label>
                    <input type="number" name="ai_max_tokens" id="ai_max_tokens" min="120" max="1000" required
                           value="{{ old('ai_max_tokens', $maxTokens) }}"
                           class="admin-input font-mono @error('ai_max_tokens') is-invalid @enderror">
                    <p class="admin-help">Rekomendasi: 280–400 token untuk respons cepat &amp; ringkas.</p>
                    @error('ai_max_tokens')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="ai_temperature" class="admin-label">Temperature (0.0 – 1.0) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.05" name="ai_temperature" id="ai_temperature" min="0" max="1" required
                           value="{{ old('ai_temperature', $temperature) }}"
                           class="admin-input font-mono @error('ai_temperature') is-invalid @enderror">
                    <p class="admin-help">Lebih rendah (0.3–0.5) lebih faktual.</p>
                    @error('ai_temperature')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="ai_rate_limit_per_min" class="admin-label">Rate Limit (Pesan / Menit) <span class="text-red-500">*</span></label>
                    <input type="number" name="ai_rate_limit_per_min" id="ai_rate_limit_per_min" min="3" max="60" required
                           value="{{ old('ai_rate_limit_per_min', $rateLimitPerMin) }}"
                           class="admin-input font-mono @error('ai_rate_limit_per_min') is-invalid @enderror">
                    <p class="admin-help">Batas maksimal per pengunjung per menit.</p>
                    @error('ai_rate_limit_per_min')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="ai_welcome_message" class="admin-label">Pesan Sambutan Awal (Welcome Message) <span class="text-red-500">*</span></label>
                <textarea name="ai_welcome_message" id="ai_welcome_message" rows="5" required
                          class="admin-textarea @error('ai_welcome_message') is-invalid @enderror">{{ old('ai_welcome_message', $welcomeMessage) }}</textarea>
                <p class="admin-help">Ditampilkan otomatis saat pengunjung membuka chat panel untuk pertama kali.</p>
                @error('ai_welcome_message')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap">
                <span class="text-xs font-mono text-slate-400">Endpoint aktif: {{ $endpointUrl }}</span>
                <button type="submit" class="admin-btn-primary px-6 py-2.5">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Konfigurasi AI</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
