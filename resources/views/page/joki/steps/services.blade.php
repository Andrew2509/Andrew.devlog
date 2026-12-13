{{-- STEP 1: Pilih Layanan (dengan dukungan paket dinamis dari database) --}}
<div x-show="step === 1"
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="space-y-8">

    <div class="space-y-1.5">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Step 01 · Pilih Layanan</p>
        <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Layanan apa yang ingin Anda bangun?</h3>
        <p class="text-sm text-[#64748B]">Pilih satu kategori utama di bawah. Field teknis di langkah berikutnya akan menyesuaikan otomatis dengan pilihan Anda.</p>
    </div>

    {{-- Validation Alert Step 1 --}}
    <div x-show="stepError && step === 1"
         x-cloak
         role="alert"
         class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 flex items-center gap-2.5">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
        <span x-text="stepError"></span>
    </div>

    {{-- Service Selection Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <template x-for="service in services" :key="service.id">
            <button type="button"
                    @click="selectService(service, false)"
                    :aria-pressed="(selectedService === service.id).toString()"
                    :class="selectedService === service.id
                        ? 'border-[#2563EB] bg-[#EFF6FF]/60 ring-2 ring-[#2563EB]/20 shadow-[0_14px_30px_-18px_rgba(37,99,235,0.45)]'
                        : 'border-[#E2E8F0] bg-white hover:border-[#2563EB]/40 hover:bg-[#F8FAFC]'"
                    class="text-left p-5 rounded-2xl border transition-all duration-200 flex flex-col justify-between gap-4 cursor-pointer group">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div :class="selectedService === service.id
                                ? 'bg-[#2563EB] text-white border-[#2563EB]'
                                : 'bg-[#EFF6FF] text-[#2563EB] border-[#DBEAFE] group-hover:bg-[#2563EB] group-hover:text-white'"
                             class="w-10 h-10 rounded-xl border flex items-center justify-center transition-colors shrink-0">
                            <i :class="resolveIconClass(service.icon)" class="text-base"></i>
                        </div>
                        <span x-show="selectedService === service.id"
                              x-cloak
                              class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#2563EB] text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                            Dipilih ✓
                        </span>
                    </div>

                    <div>
                        <h4 class="font-display text-base font-bold text-[#111827] group-hover:text-[#2563EB] transition-colors" x-text="service.title"></h4>
                        <p class="text-xs text-[#64748B] leading-relaxed mt-1 line-clamp-2" x-text="service.desc"></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E2E8F0]/80 flex items-center justify-between text-xs w-full">
                    <span class="font-mono font-semibold text-[#334155]" x-text="service.price ? 'Mulai ' + service.price : 'Estimasi Kustom'"></span>
                    <span :class="selectedService === service.id ? 'text-[#2563EB] font-semibold' : 'text-[#64748B] group-hover:text-[#2563EB]'"
                          x-text="selectedService === service.id ? 'Terpilih' : 'Pilih →'"></span>
                </div>
            </button>
        </template>
    </div>

    {{-- Optional DB Packages for Selected Service --}}
    <div id="packages-section"
         x-show="packages.length > 0"
         x-cloak
         x-transition
         class="pt-6 border-t border-[#E2E8F0] space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#0EA5E9]">Paket Tersedia</p>
                <h4 class="font-display text-xl font-bold text-[#111827]">Pilih Paket Pengerjaan <span class="text-red-500">*</span></h4>
            </div>
            <p class="text-xs text-[#64748B]">Sesuaikan cakupan fitur dengan kebutuhan proyek Anda.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-for="pkg in packages" :key="pkg.id">
                <button type="button"
                        @click="selectedPackage = pkg.id; stepError = ''"
                        :aria-pressed="(selectedPackage === pkg.id).toString()"
                        :class="selectedPackage === pkg.id
                            ? 'border-[#2563EB] bg-[#EFF6FF]/60 ring-2 ring-[#2563EB]/20'
                            : 'border-[#E2E8F0] bg-white hover:border-[#2563EB]/40'"
                        class="text-left p-5 rounded-2xl border transition-all flex flex-col justify-between gap-4 cursor-pointer">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h5 class="font-display text-base font-bold text-[#111827]" x-text="pkg.title"></h5>
                            <span x-show="selectedPackage === pkg.id" class="px-2 py-0.5 rounded-full bg-[#2563EB] text-white font-mono text-[10px] font-semibold uppercase">Dipilih</span>
                        </div>
                        <p class="text-xs text-[#64748B] leading-relaxed" x-text="pkg.desc"></p>
                        <ul class="space-y-1.5 pt-1">
                            <template x-for="feature in pkg.features" :key="feature">
                                <li class="flex items-start gap-2 text-xs text-[#334155]">
                                    <span class="text-[#2563EB] font-bold shrink-0">✓</span>
                                    <span x-text="feature"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="pt-3 border-t border-[#E2E8F0]/80 flex items-center justify-between w-full">
                        <span class="font-display text-base font-bold text-[#111827]" x-text="pkg.price"></span>
                        <span class="text-xs font-semibold text-[#2563EB]" x-text="selectedPackage === pkg.id ? 'Terpilih' : 'Pilih Paket →'"></span>
                    </div>
                </button>
            </template>
        </div>
    </div>

    {{-- Step 1 Action Bar --}}
    <div class="pt-4 border-t border-[#E2E8F0] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <p class="text-xs text-[#64748B]">
            <span x-show="!selectedService">Pilih salah satu layanan di atas untuk melanjutkan.</span>
            <span x-show="selectedService" x-cloak>
                Layanan aktif: <strong class="text-[#111827]" x-text="getSelectedServiceTitle()"></strong>
                <template x-if="selectedPackage">
                    <span> · <strong class="text-[#2563EB]" x-text="getSelectedPackageTitle()"></strong></span>
                </template>
            </span>
        </p>

        <button type="button"
                id="joki-step1-next"
                @click="nextFromStep1()"
                class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-xs cursor-pointer">
            <span>Lanjut ke Detail Proyek</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
    </div>
</div>
