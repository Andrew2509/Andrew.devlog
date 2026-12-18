{{-- STEP 5: Kirim Brief via WhatsApp (Preview Pesan + Pengiriman Langsung) --}}
<div x-show="step === 5"
     x-cloak
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="max-w-2xl mx-auto space-y-6">

    <div class="text-center space-y-2">
        <div class="w-12 h-12 rounded-2xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center mx-auto mb-3">
            <i data-lucide="send" class="w-5 h-5"></i>
        </div>
        <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Step 05 · Kirim Brief</p>
        <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Brief Proyek Siap Dikirim</h3>
        <p class="text-sm text-[#64748B]">Klik tombol di bawah untuk membuka WhatsApp dengan ringkasan brief yang sudah tersusun rapi.</p>
    </div>

    {{-- Live Formatted WhatsApp Message Preview --}}
    <div class="rounded-2xl bg-[#0B1120] border border-slate-800 overflow-hidden shadow-[0_20px_44px_-24px_rgba(11,17,32,0.5)]">
        <div class="px-4 py-3 bg-slate-900/90 border-b border-white/10 flex items-center justify-between gap-3">
            <span class="font-mono text-[11px] font-semibold text-[#93C5FD] flex items-center gap-2">
                <x-brand-icon name="whatsapp" class="w-4 h-4 text-emerald-400" />
                <span>Preview Pesan WhatsApp</span>
            </span>
            <button type="button"
                    @click="copyBriefText()"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/15 text-[11px] font-semibold text-slate-200 transition-colors cursor-pointer">
                <i data-lucide="copy" class="w-3 h-3"></i>
                <span x-text="briefCopied ? 'Tersalin!' : 'Salin Teks'"></span>
            </button>
        </div>
        <pre id="joki-wa-preview" class="p-4 sm:p-5 text-xs font-mono text-slate-200 leading-relaxed whitespace-pre-wrap break-words max-h-[280px] overflow-y-auto custom-scrollbar" x-text="buildWhatsAppMessage()"></pre>
    </div>

    {{-- Honest Notice After Opening WhatsApp (Never claims delivered before user completes sending) --}}
    <div x-show="whatsappOpened"
         x-cloak
         role="status"
         class="p-4 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-xs text-[#1E3A8A] leading-relaxed flex items-start gap-2.5">
        <i data-lucide="check-circle-2" class="w-4 h-4 text-[#2563EB] shrink-0 mt-0.5"></i>
        <span>Jendela WhatsApp telah dibuka dengan pesan brief Anda. Silakan tekan tombol <strong>Kirim</strong> di aplikasi WhatsApp untuk menyelesaikan pengiriman ke tim Andrew.DevLog.</span>
    </div>

    <div class="space-y-3 pt-2">
        <button type="button"
                id="joki-send-wa-btn"
                @click="sendOrder()"
                class="w-full py-4 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm sm:text-base font-semibold transition-all shadow-[0_14px_30px_-14px_rgba(5,150,105,0.65)] flex items-center justify-center gap-2.5 cursor-pointer">
            <x-brand-icon name="whatsapp" class="w-5 h-5" />
            <span>Kirim Brief via WhatsApp</span>
        </button>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-1">
            <button type="button"
                    @click="goToStep(4)"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#475569] hover:text-[#111827] transition-colors cursor-pointer">
                ← Ubah Data Kontak
            </button>
            <button type="button"
                    @click="goToStep(2)"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-xs font-semibold text-[#475569] hover:text-[#111827] transition-colors cursor-pointer">
                Edit Detail Proyek
            </button>
        </div>
    </div>
</div>
