@php
    $recommendEndpoint = route('api.hosting.recommend');
    $quickPrompts = [
        'Saya ingin membuat website toko online dengan 500 produk',
        'Website company profile UMKM dan email bisnis profesional',
        'Website sekolah dengan berita, galeri, dan informasi PPDB',
        'Aplikasi web Laravel + REST API dengan akses SSH / Docker',
        'Blog pribadi & website portfolio untuk personal branding',
    ];
@endphp

<div x-data="{
        need: '',
        loading: false,
        error: '',
        result: null,
        async ask(override = null) {
            if (override !== null) this.need = override;
            const clean = String(this.need || '').trim();
            if (clean.length < 6) {
                this.error = 'Tuliskan kebutuhan website Anda minimal 6 karakter (misal: toko online 500 produk).';
                return;
            }
            this.error = '';
            this.loading = true;
            try {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const res = await fetch(@js($recommendEndpoint), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ need: clean }),
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data || !data.ok) {
                    this.error = data?.message || 'Gagal menganalisis kebutuhan hosting. Silakan coba lagi.';
                    this.result = null;
                    return;
                }
                this.result = data;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            } catch {
                this.error = 'Koneksi terganggu saat meminta rekomendasi AI. Silakan coba lagi.';
            } finally {
                this.loading = false;
            }
        }
    }"
     class="rounded-3xl bg-[#0F172A] text-white p-6 sm:p-8 lg:p-10 shadow-[0_24px_60px_-28px_rgba(15,23,42,0.35)] border border-slate-800 relative overflow-hidden">

    <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[#2563EB]/25 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#0EA5E9]/20 blur-3xl"></div>

    <div class="relative z-10 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div class="space-y-2 max-w-2xl">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2563EB]/20 border border-[#3B82F6]/30 text-[#7DD3FC] text-xs font-mono font-semibold">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-[#22D3EE]"></i>
                    <span>AI HOSTING ADVISOR · TERVERIFIKASI KATALOG</span>
                </span>
                <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    Bingung Pilih Paket Hosting? Tanya AI Rekomendasi Kami
                </h2>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Jelaskan jenis website, estimasi jumlah produk/artikel, atau framework Anda. AI mencocokkan kebutuhan Anda langsung dengan katalog hosting terverifikasi tanpa mengarang harga atau spesifikasi.
                </p>
            </div>
            <a href="{{ route('pesan', ['package' => 'Konsultasi Pemilihan Hosting']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white transition-colors shrink-0">
                <i data-lucide="message-circle" class="w-4 h-4 text-[#22D3EE]"></i>
                <span>Konsultasi Tim Kami</span>
            </a>
        </div>

        <!-- Prompt Form -->
        <form @submit.prevent="ask()" class="space-y-3">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <input type="text"
                           x-model="need"
                           placeholder="Contoh: Saya ingin membuat website toko online dengan 500 produk..."
                           aria-label="Ceritakan kebutuhan website Anda"
                           class="w-full h-13 px-4 rounded-2xl bg-white text-[#0F172A] placeholder:text-slate-400 text-sm font-medium focus:outline-none focus:ring-3 focus:ring-[#2563EB]/40">
                </div>
                <button type="submit"
                        :disabled="loading"
                        class="h-13 px-6 rounded-2xl bg-[#2563EB] hover:bg-[#1D4ED8] disabled:opacity-60 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors shadow-sm shadow-blue-600/30 shrink-0 cursor-pointer">
                    <i data-lucide="sparkles" class="w-4 h-4" x-show="!loading"></i>
                    <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    <span x-text="loading ? 'Menganalisis...' : 'Analisis & Rekomendasikan'"></span>
                </button>
            </div>

            <!-- Quick Example Chips -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-mono text-slate-400">Contoh cepat:</span>
                @foreach($quickPrompts as $sample)
                    <button type="button"
                            @click="ask(@js($sample))"
                            class="px-3 py-1 rounded-full bg-white/8 hover:bg-[#2563EB]/25 border border-white/10 hover:border-[#3B82F6]/40 text-[11px] text-slate-200 transition-colors cursor-pointer">
                        {{ \Illuminate\Support\Str::limit($sample, 48) }}
                    </button>
                @endforeach
            </div>

            <p x-show="error" x-cloak class="text-xs text-rose-300 font-medium flex items-center gap-1.5">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span x-text="error"></span>
            </p>
        </form>

        <!-- AI Recommendation Result -->
        <template x-if="result">
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-800">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#2563EB]/25 text-[#93C5FD] border border-[#3B82F6]/35 text-[11px] font-mono font-semibold"
                                  x-text="result.website_type"></span>
                            <span class="text-[11px] text-slate-400 font-mono"
                                  x-text="result.source === 'ai_grounded' ? 'AI Terverifikasi Katalog' : 'Smart Catalog Matcher'"></span>
                        </div>
                        <p class="text-sm text-slate-200 leading-relaxed" x-text="result.hosting_requirement || result.summary"></p>
                    </div>
                </div>

                <!-- Recommended Packages Grid -->
                <div x-show="Array.isArray(result.recommendations) && result.recommendations.length > 0"
                     class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <template x-for="rec in result.recommendations" :key="rec.package.slug">
                        <div class="rounded-2xl p-5 flex flex-col justify-between gap-4 border transition-all"
                             :class="rec.is_primary ? 'bg-white text-[#0F172A] border-[#2563EB] ring-2 ring-[#2563EB]/25' : 'bg-slate-800/75 text-white border-slate-700'">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                          :class="rec.is_primary ? 'bg-[#2563EB] text-white' : 'bg-slate-700 text-slate-200'"
                                          x-text="rec.is_primary ? 'Rekomendasi Utama' : 'Alternatif #' + rec.rank"></span>
                                    <span class="text-[11px] font-mono"
                                          :class="rec.is_primary ? 'text-[#2563EB] font-semibold' : 'text-[#7DD3FC]'"
                                          x-text="rec.package.category_label"></span>
                                </div>

                                <div>
                                    <h3 class="font-display text-lg font-bold" x-text="rec.package.name"></h3>
                                    <div class="mt-1 flex items-baseline gap-1.5">
                                        <span class="font-display text-xl font-bold"
                                              :class="rec.is_primary ? 'text-[#0F172A]' : 'text-white'"
                                              x-text="rec.package.monthly_formatted || 'Cek Harga Hostinger'"></span>
                                        <span x-show="rec.package.monthly_formatted"
                                              class="text-xs"
                                              :class="rec.is_primary ? 'text-[#64748B]' : 'text-slate-400'">/bln</span>
                                    </div>
                                    <p x-show="rec.package.renewal_formatted"
                                       class="text-[11px] mt-0.5"
                                       :class="rec.is_primary ? 'text-[#64748B]' : 'text-slate-400'"
                                       x-text="'Perpanjangan: ' + rec.package.renewal_formatted + '/bln'"></p>
                                </div>

                                <p class="text-xs leading-relaxed"
                                   :class="rec.is_primary ? 'text-[#475569]' : 'text-slate-300'"
                                   x-text="rec.reason"></p>

                                <!-- Pros -->
                                <div x-show="rec.pros && rec.pros.length" class="space-y-1">
                                    <p class="text-[10px] font-mono uppercase tracking-wider font-semibold"
                                       :class="rec.is_primary ? 'text-emerald-700' : 'text-emerald-400'">Kelebihan</p>
                                    <ul class="space-y-1 text-xs">
                                        <template x-for="(pro, i) in rec.pros" :key="i">
                                            <li class="flex items-start gap-1.5">
                                                <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-500 shrink-0 mt-0.5"></i>
                                                <span x-text="pro"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>

                                <!-- Cons -->
                                <div x-show="rec.cons && rec.cons.length" class="space-y-1">
                                    <p class="text-[10px] font-mono uppercase tracking-wider font-semibold"
                                       :class="rec.is_primary ? 'text-slate-500' : 'text-slate-400'">Pertimbangan</p>
                                    <ul class="space-y-1 text-xs">
                                        <template x-for="(con, i) in rec.cons" :key="i">
                                            <li class="flex items-start gap-1.5">
                                                <i data-lucide="info" class="w-3.5 h-3.5 text-[#0EA5E9] shrink-0 mt-0.5"></i>
                                                <span x-text="con"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <div class="pt-3 border-t space-y-2" :class="rec.is_primary ? 'border-slate-200' : 'border-slate-700'">
                                <a :href="rec.package.affiliate_url"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors"
                                   :class="rec.is_primary ? 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white' : 'bg-[#0EA5E9] hover:bg-[#0284C7] text-white'">
                                    <span>Pilih Paket di Hostinger</span>
                                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                </a>
                                <a :href="rec.package.detail_url"
                                   class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border transition-colors"
                                   :class="rec.is_primary ? 'border-slate-200 text-slate-700 hover:bg-slate-50' : 'border-slate-600 text-slate-200 hover:bg-slate-700/60'">
                                    <span>Lihat Detail Spesifikasi</span>
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Estimated Note + Consultation fallback -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 text-xs text-slate-400">
                    <p x-text="result.estimated_note"></p>
                    <a :href="result.whatsapp_url"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-[#7DD3FC] hover:text-white font-semibold shrink-0">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                        <span>Diskusikan via WhatsApp &rarr;</span>
                    </a>
                </div>
            </div>
        </template>
    </div>
</div>
