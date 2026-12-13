{{-- STEP 4: Konfirmasi (Nama Lengkap & Nomor WhatsApp Aktif) --}}
<div x-show="step === 4"
     x-cloak
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="max-w-2xl mx-auto space-y-7">

    <div class="space-y-1.5 text-center">
        <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Step 04 · Konfirmasi Kontak</p>
        <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Siapa yang dapat kami hubungi?</h3>
        <p class="text-sm text-[#64748B]">Masukkan nama lengkap dan nomor WhatsApp aktif Anda agar konsultan Andrew.DevLog dapat menindaklanjuti brief ini.</p>
    </div>

    <div x-show="stepError && step === 4"
         x-cloak
         role="alert"
         class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 flex items-center gap-2.5">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
        <span x-text="stepError"></span>
    </div>

    <div class="space-y-5">
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-name">
                Nama Lengkap <span class="text-red-500">*</span>
            </label>
            <input id="joki-name"
                   type="text"
                   autocomplete="name"
                   x-model="formData.name"
                   @input="clearError('name')"
                   placeholder="Masukkan nama lengkap Anda"
                   :class="errors.name ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB]'"
                   class="w-full px-4 py-3.5 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            <p x-show="errors.name" x-cloak class="text-xs font-medium text-red-600" x-text="errors.name"></p>
        </div>

        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-wa">
                Nomor WhatsApp Aktif <span class="text-red-500">*</span>
            </label>
            <input id="joki-wa"
                   type="tel"
                   autocomplete="tel"
                   x-model="formData.whatsapp"
                   @input="clearError('whatsapp')"
                   placeholder="Contoh: 0812xxxxxxxx atau 62812xxxxxxxx"
                   :class="errors.whatsapp ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB]'"
                   class="w-full px-4 py-3.5 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            <p x-show="errors.whatsapp" x-cloak class="text-xs font-medium text-red-600" x-text="errors.whatsapp"></p>
            <p class="text-[11px] text-[#64748B]">Nomor Anda hanya digunakan untuk komunikasi terkait brief proyek ini.</p>
        </div>
    </div>

    <div class="pt-5 border-t border-[#E2E8F0] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <button type="button"
                @click="goToStep(3)"
                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#334155] text-sm font-semibold transition-colors cursor-pointer">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Review</span>
        </button>

        <button type="button"
                id="joki-step4-next"
                @click="nextFromStep4()"
                class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-xs cursor-pointer">
            <span>Siapkan Pesan WhatsApp</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
    </div>
</div>
