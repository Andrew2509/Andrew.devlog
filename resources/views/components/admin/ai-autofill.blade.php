@props([
    'formType' => 'pricing',
    'title' => '✨ Isi Form Otomatis dengan AI',
    'description' => 'Jelaskan paket website yang ingin kamu buat. AI akan membantu menentukan harga dan mengisi seluruh kolom secara otomatis.',
    'placeholder' => 'Buatkan paket website Company Profile untuk UMKM dengan harga ekonomis. Memiliki 5 halaman, desain modern, responsive, integrasi WhatsApp, SEO dasar, dan garansi 30 hari.',
    'context' => [],
    'formSelector' => null,
    'examples' => [],
])

@php
    $aiConfigured = app(\App\Services\OpenRouterService::class)->hasApiKey();
    $providerLabel = app(\App\Services\OpenRouterService::class)->getProviderLabel();
    $activeModel = app(\App\Services\OpenRouterService::class)->getModel();
@endphp

<div
    x-data="adminAiAutofill({
        endpoint: @js(route('admin.ai.autofill')),
        settingsUrl: @js(route('admin.ai.settings')),
        formType: @js($formType),
        context: @js($context),
        formSelector: @js($formSelector)
    })"
    data-ai-autofill-panel="{{ $formType }}"
    class="rounded-2xl border border-blue-200/90 bg-gradient-to-br from-blue-50/85 via-white to-indigo-50/50 p-5 sm:p-6 shadow-xs space-y-4"
>
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                <i data-lucide="sparkles" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display text-sm sm:text-base font-bold text-slate-900">{{ $title }}</h2>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $aiConfigured ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $aiConfigured ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $aiConfigured ? $providerLabel : 'API Key Belum Diatur' }}
                    </span>
                </div>
                <p class="text-xs sm:text-[13px] text-slate-600 mt-1 leading-relaxed">{{ $description }}</p>
            </div>
        </div>

        <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/90 border border-slate-200/90 text-[11px] font-mono text-slate-500 shrink-0" title="Model AI aktif">
            <i data-lucide="bot" class="w-3.5 h-3.5 text-blue-600"></i>
            <span class="max-w-[170px] truncate">{{ $activeModel }}</span>
        </span>
    </div>

    {{-- Prompt Textarea --}}
    <div class="space-y-2.5">
        <label class="sr-only">Prompt AI Auto-Fill</label>
        <textarea
            x-ref="promptInput"
            x-model="prompt"
            @keydown.ctrl.enter.prevent="generate()"
            @keydown.meta.enter.prevent="generate()"
            :disabled="loading"
            rows="3"
            maxlength="2000"
            placeholder="{{ $placeholder }}"
            class="w-full rounded-xl border border-blue-200/90 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:ring-3 focus:ring-blue-600/15 focus:outline-none transition-all disabled:bg-slate-50 disabled:text-slate-500"
        ></textarea>

        @if(!empty($examples))
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-medium text-slate-500 mr-0.5">Contoh cepat:</span>
                @foreach($examples as $exLabel => $exPrompt)
                    <button
                        type="button"
                        @click="useExample(@js($exPrompt))"
                        :disabled="loading"
                        class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-300 text-[11px] font-medium text-slate-600 hover:text-blue-700 transition-colors cursor-pointer disabled:opacity-50"
                    >
                        {{ $exLabel }}
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Primary Action Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="generate()"
                    :disabled="loading"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer disabled:cursor-wait"
                >
                    <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V1C5.373 1 0 6.373 0 12h4z"></path>
                    </svg>
                    <span x-show="!loading" class="inline-flex"><i data-lucide="sparkles" class="w-4 h-4"></i></span>
                    <span x-text="loading ? 'AI sedang memproses & mengisi form...' : 'Generate & Isi Semua Form'">Generate &amp; Isi Semua Form</span>
                </button>

                <button
                    type="button"
                    @click="clearPrompt()"
                    :disabled="loading || !prompt"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    <span>Bersihkan Prompt</span>
                </button>
            </div>

            <span class="text-[11px] text-slate-400 hidden sm:inline">Ctrl + Enter untuk generate &bull; Tidak otomatis menyimpan ke database</span>
        </div>
    </div>

    {{-- Error Banner --}}
    <div
        x-show="error"
        x-cloak
        role="alert"
        class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs text-red-800"
    >
        <div class="flex items-start gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="font-semibold text-red-900">AI Auto-Fill Gagal Diproses</p>
                <p class="mt-0.5 leading-relaxed" x-text="error"></p>
            </div>
        </div>
        <a
            x-show="['MISSING_API_KEY', 'INVALID_JSON_OUTPUT', 'CONNECTION_TIMEOUT', 'HTTP_401_UNAUTHORIZED', 'HTTP_402_PAYMENT_REQUIRED', 'HTTP_404_MODEL_UNAVAILABLE', 'HTTP_429_RATE_LIMITED', 'HTTP_502', 'HTTP_504'].includes(errorCode)"
            :href="settingsUrl"
            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white border border-red-200 text-red-700 hover:bg-red-100 font-semibold whitespace-nowrap shrink-0"
        >
            <span>Buka Konfigurasi AI</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    {{-- Success, Controls & Pricing Intelligence Strip --}}
    <div
        x-show="lastResult"
        x-cloak
        class="rounded-xl border border-blue-200/80 bg-white/95 p-4 space-y-3"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
                     :class="applied ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200'">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </div>
                <div>
                    <p class="text-xs sm:text-[13px] font-bold text-slate-900">
                        <span x-show="applied">
                            <span x-text="filledFieldNames.length"></span> kolom form berhasil diisi otomatis oleh AI
                        </span>
                        <span x-show="!applied">Perubahan AI telah dibersihkan (hasil terakhir masih tersedia)</span>
                    </p>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Model: <span class="font-mono font-semibold text-slate-700" x-text="lastResult?.meta?.model"></span>
                        <template x-if="lastResult?.meta?.latency_ms">
                            <span> &middot; <span class="font-mono" x-text="(lastResult.meta.latency_ms / 1000).toFixed(1) + 's'"></span></span>
                        </template>
                        &middot; Silakan periksa atau edit manual lalu klik tombol Simpan di bawah.
                    </p>
                </div>
            </div>

            {{-- Post-generation Actions: Regenerate, Apply All, Preview, Clear AI Changes --}}
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="generate()"
                    :disabled="loading"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-xs font-semibold text-blue-700 transition-colors cursor-pointer disabled:opacity-50"
                >
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Regenerate</span>
                </button>

                <button
                    type="button"
                    @click="applyAll()"
                    :disabled="loading"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-xs font-semibold text-emerald-700 transition-colors cursor-pointer disabled:opacity-50"
                >
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Apply All</span>
                </button>

                <button
                    type="button"
                    @click="showPreview = !showPreview"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-700 transition-colors cursor-pointer"
                >
                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                    <span x-text="showPreview ? 'Tutup Preview' : 'Preview'"></span>
                </button>

                <button
                    type="button"
                    @click="clearAiChanges()"
                    :disabled="!applied"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-red-50 border border-slate-200 hover:border-red-200 text-xs font-semibold text-slate-600 hover:text-red-700 transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                >
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Clear AI Changes</span>
                </button>
            </div>
        </div>

        {{-- Pricing Intelligence Analysis Card --}}
        <template x-if="pricingAnalysis">
            <div
                class="rounded-xl p-3.5 border text-xs space-y-2"
                :class="pricingAnalysis.needs_admin_review
                    ? 'bg-amber-50/75 border-amber-200 text-amber-950'
                    : 'bg-emerald-50/75 border-emerald-200 text-emerald-950'"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold">AI Pricing Intelligence</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/90 border border-current/15 font-mono"
                              x-text="pricingAnalysis.recommended_price_formatted"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/80 border border-current/15"
                              x-text="'Kompleksitas: ' + pricingAnalysis.complexity"></span>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold"
                        :class="pricingAnalysis.needs_admin_review
                            ? 'bg-amber-200/70 text-amber-900'
                            : 'bg-emerald-200/70 text-emerald-900'"
                        x-text="pricingAnalysis.price_source === 'admin_specified'
                            ? 'Sesuai Harga Prompt Admin'
                            : (pricingAnalysis.price_source === 'catalog_benchmark'
                                ? 'Rekomendasi Katalog — Mohon Cek Admin'
                                : 'Estimasi Pasar — Perlu Pemeriksaan Admin')"
                    ></span>
                </div>
                <p class="leading-relaxed opacity-90" x-text="pricingAnalysis.rationale"></p>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px] opacity-80">
                    <span><strong>Estimasi Usaha:</strong> <span x-text="pricingAnalysis.estimated_effort"></span></span>
                    <span><strong>Acuan:</strong> <span x-text="pricingAnalysis.benchmark_reference"></span></span>
                </div>
            </div>
        </template>

        {{-- Non-blocking Warnings --}}
        <template x-if="warnings.length > 0">
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 space-y-1">
                <template x-for="(warn, idx) in warnings" :key="idx">
                    <p class="text-[11px] text-amber-800 flex items-start gap-1.5">
                        <span class="font-bold shrink-0">!</span>
                        <span x-text="warn"></span>
                    </p>
                </template>
            </div>
        </template>

        {{-- Optional Collapsible Field Preview --}}
        <div x-show="showPreview" x-cloak class="pt-2 border-t border-slate-100">
            <div class="max-h-60 overflow-y-auto custom-scrollbar divide-y divide-slate-100 text-xs">
                <template x-for="entry in previewEntries" :key="entry.key">
                    <div class="py-1.5 grid grid-cols-1 sm:grid-cols-12 gap-1 sm:gap-3">
                        <span class="sm:col-span-4 font-semibold text-slate-600" x-text="entry.label"></span>
                        <span class="sm:col-span-8 text-slate-900 break-words" x-text="entry.value"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
