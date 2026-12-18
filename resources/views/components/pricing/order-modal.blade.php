@props(['categoryName', 'categoryId', 'addons' => []])

<!-- 1. PACKAGE FULL DETAIL MODAL -->
<div
    x-show="detailPkg"
    x-cloak
    @keydown.escape.window="detailPkg = null"
    @click.self="detailPkg = null"
    role="dialog"
    aria-modal="true"
    aria-label="Detail Spesifikasi Paket"
    class="fixed inset-0 z-[110] bg-[#0F172A]/60 backdrop-blur-xs flex items-center justify-center p-4"
>
    <div
        x-show="detailPkg"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        class="bg-white border border-slate-200 rounded-2xl max-w-2xl w-full max-h-[88vh] flex flex-col shadow-2xl overflow-hidden"
    >
        <div class="px-6 py-4 bg-[#F8FAFC] border-b border-slate-200 flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <p class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB]" x-text="detailPkg?.category_name"></p>
                <h3 class="font-display text-xl font-bold text-[#0F172A] mt-0.5" x-text="detailPkg?.name"></h3>
            </div>
            <button type="button" @click="detailPkg = null" aria-label="Tutup detail paket" class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center cursor-pointer shrink-0">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="p-6 overflow-y-auto space-y-6 custom-scrollbar">
            <!-- Price & Verified Meta Strip -->
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B]" x-text="detailPkg?.price_prefix"></p>
                    <p class="font-display text-2xl font-bold text-[#0F172A] tabular-nums mt-0.5" x-text="detailPkg?.price_formatted"></p>
                    <p x-show="detailPkg?.billing_label" class="text-xs text-[#64748B] mt-0.5" x-text="detailPkg?.billing_label"></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span x-show="detailPkg?.timeline" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-[#0F172A]">
                        <i data-lucide="clock" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span x-text="detailPkg?.timeline"></span>
                    </span>
                    <span x-show="detailPkg?.warranty" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-[#0F172A]">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#2563EB]"></i>
                        <span x-text="detailPkg?.warranty"></span>
                    </span>
                </div>
            </div>

            <p x-show="detailPkg?.description" class="text-sm text-[#64748B] leading-relaxed" x-text="detailPkg?.description"></p>

            <!-- Domain clarification notice when legacy records contain conflicting text -->
            <div x-show="detailPkg?.has_domain_conflict" x-cloak class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 flex items-start gap-2.5">
                <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                <span>Status inklusi domain untuk paket ini akan dikonfirmasi secara tertulis oleh admin pada lembar penawaran sebelum pengerjaan dimulai.</span>
            </div>

            <!-- All Included Features -->
            <div x-show="detailPkg?.inclusions?.length > 0">
                <h4 class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#2563EB] mb-3">
                    Seluruh Fitur Termasuk (<span x-text="detailPkg?.inclusions?.length || 0"></span>)
                </h4>
                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <template x-for="(feat, i) in (detailPkg?.inclusions || [])" :key="i">
                        <li class="flex items-start gap-2 text-sm text-slate-700 bg-[#F8FAFC] border border-slate-200/70 rounded-xl px-3 py-2">
                            <i data-lucide="check" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
                            <span x-text="feat"></span>
                        </li>
                    </template>
                </ul>
            </div>

            <!-- Exclusions / Not Included -->
            <div x-show="detailPkg?.exclusions?.length > 0">
                <h4 class="font-mono text-[11px] font-semibold uppercase tracking-wider text-[#64748B] mb-2.5">
                    Belum Termasuk / Batasan Paket
                </h4>
                <ul class="space-y-1.5">
                    <template x-for="(exc, i) in (detailPkg?.exclusions || [])" :key="i">
                        <li class="flex items-start gap-2 text-xs sm:text-sm text-[#64748B]">
                            <i data-lucide="minus-circle" class="w-4 h-4 text-slate-400 shrink-0 mt-0.5"></i>
                            <span x-text="exc"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <div class="px-6 py-4 bg-[#F8FAFC] border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
            <button type="button" @click="detailPkg = null" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                Tutup
            </button>
            <button
                type="button"
                @click="const p = detailPkg; detailPkg = null; openOrderModal(p)"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors cursor-pointer"
            >
                <span>Pesan Paket Ini</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </div>
</div>

<!-- 2. INTERACTIVE ORDER & QUOTATION BRIEF MODAL -->
<div
    x-show="orderOpen"
    x-cloak
    @keydown.escape.window="orderOpen = false"
    @click.self="orderOpen = false"
    role="dialog"
    aria-modal="true"
    aria-label="Formulir Brief Pemesanan Paket"
    class="fixed inset-0 z-[115] bg-[#0F172A]/65 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
>
    <div
        x-show="orderOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        class="bg-white border border-slate-200 rounded-2xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden"
    >
        <!-- Header -->
        <div class="px-6 py-4 bg-[#0F172A] text-white flex items-start justify-between gap-4 shrink-0">
            <div class="min-w-0">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-[#22D3EE]">Brief Pemesanan &amp; Konsultasi</p>
                <h3 class="font-display text-lg sm:text-xl font-bold truncate mt-0.5" x-text="orderForm.packageName"></h3>
                <p class="text-xs text-slate-300 mt-0.5">
                    <span x-text="orderForm.categoryName"></span> &middot;
                    <span class="font-mono font-semibold text-white" x-text="orderForm.priceDisplay"></span>
                </p>
            </div>
            <button type="button" @click="orderOpen = false" aria-label="Tutup form pemesanan" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer shrink-0">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Body -->
        <form id="pricing-order-inquiry-form" action="{{ route('inquiry.store') }}" method="POST" class="p-6 overflow-y-auto space-y-5 custom-scrollbar">
            @csrf
            <input type="hidden" name="service_category_id" :value="orderForm.categoryId">
            <input type="hidden" name="service_name" :value="orderForm.packageName + ' (' + orderForm.priceDisplay + ')'">
            <input type="hidden" name="message" :value="compiledBriefText()">

            <!-- Selected Package Summary Bar -->
            <div class="rounded-xl bg-blue-50/70 border border-blue-100 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2 text-[#0F172A]">
                    <i data-lucide="package-check" class="w-4 h-4 text-[#2563EB] shrink-0"></i>
                    <span><strong x-text="orderForm.categoryName"></strong> &mdash; <span x-text="orderForm.packageName"></span></span>
                </div>
                <span class="font-mono font-bold text-[#2563EB]" x-text="orderForm.priceDisplay"></span>
            </div>

            <!-- Optional Add-Ons Selector -->
            @if(!empty($addons))
                <div>
                    <label class="block text-xs font-semibold text-[#0F172A] mb-2">
                        Layanan Tambahan / Add-on <span class="font-normal text-[#64748B]">(Opsional)</span>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($addons as $addon)
                            <button
                                type="button"
                                @click="toggleAddon(@js($addon['name']))"
                                :class="orderForm.selectedAddons.includes(@js($addon['name']))
                                    ? 'bg-[#2563EB] text-white border-[#2563EB]'
                                    : 'bg-[#F8FAFC] text-slate-700 border-slate-200 hover:border-blue-300'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors cursor-pointer inline-flex items-center gap-1.5"
                            >
                                <span x-text="orderForm.selectedAddons.includes(@js($addon['name'])) ? '✓' : '+'"></span>
                                <span>{{ $addon['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Essential Contact Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="order-name" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input
                        id="order-name"
                        name="name"
                        type="text"
                        required
                        x-model="orderForm.name"
                        placeholder="Nama Anda / Perusahaan"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none text-sm text-[#0F172A]"
                    >
                </div>

                <div>
                    <label for="order-phone" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nomor WhatsApp Aktif <span class="text-red-500">*</span></label>
                    <input
                        id="order-phone"
                        name="phone"
                        type="tel"
                        required
                        x-model="orderForm.phone"
                        placeholder="0812xxxxxxxx"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none text-sm text-[#0F172A]"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="order-email" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Email <span class="font-normal text-[#64748B]">(Wajib untuk kirim via Form Penawaran)</span></label>
                    <input
                        id="order-email"
                        name="email"
                        type="email"
                        required
                        x-model="orderForm.email"
                        placeholder="nama@domain.com"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none text-sm text-[#0F172A]"
                    >
                </div>
            </div>

            <!-- Project Description -->
            <div>
                <label for="order-desc" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Deskripsi Kebutuhan Proyek <span class="text-red-500">*</span></label>
                <textarea
                    id="order-desc"
                    rows="3"
                    required
                    x-model="orderForm.description"
                    placeholder="Ceritakan singkat jenis usaha/proyek, fitur utama yang diinginkan, URL website lama (jika redesign/perbaikan), atau target waktu..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-slate-200 focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 outline-none text-sm text-[#0F172A] resize-y"
                ></textarea>
            </div>

            <!-- Live Generated Brief Preview -->
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Pratinjau Ringkasan Brief</p>
                <pre class="text-xs text-slate-700 whitespace-pre-wrap font-sans leading-relaxed" x-text="compiledBriefText()"></pre>
            </div>

            <p x-show="orderError" x-cloak class="text-xs font-medium text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2" x-text="orderError"></p>

            <!-- Action Buttons -->
            <div class="pt-2 border-t border-slate-100 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button
                        type="button"
                        @click="continueViaWhatsapp()"
                        class="inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <x-brand-icon name="whatsapp" class="w-4 h-4" />
                        <span>Lanjutkan via WhatsApp</span>
                    </button>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-sm font-semibold transition-colors cursor-pointer"
                    >
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Kirim Form Penawaran</span>
                    </button>
                </div>
                <p class="text-[11px] text-[#64748B] text-center">
                    Pesanan belum bersifat final sebelum admin meninjau brief dan menyepakati rincian penawaran bersama Anda.
                </p>
            </div>
        </form>
    </div>
</div>
