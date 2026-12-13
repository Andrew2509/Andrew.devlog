<!-- Step 3: Konfirmasi -->
<div x-show="step === 3" x-transition class="max-w-xl mx-auto">
    <div class="studio-card p-7 sm:p-10 space-y-6">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                <i data-lucide="send" class="w-5 h-5"></i>
            </div>
            <h2 class="font-display text-2xl font-bold text-zinc-950">Konfirmasi &amp; Kirim Brief</h2>
            <p class="text-sm text-zinc-600">Ringkasan akan langsung diteruskan via WhatsApp untuk estimasi dan konfirmasi jadwal pengerjaan.</p>
        </div>

        <!-- Ringkasan Pilihan -->
        <div class="rounded-xl bg-zinc-50 border border-zinc-200/80 p-4 space-y-2 text-xs">
            <div class="flex justify-between gap-3">
                <span class="text-zinc-500">Layanan</span>
                <span class="font-semibold text-zinc-900 text-right" x-text="getSelectedServiceTitle()"></span>
            </div>
            <div x-show="selectedPackage" class="flex justify-between gap-3">
                <span class="text-zinc-500">Paket</span>
                <span class="font-semibold text-zinc-900 text-right" x-text="getSelectedPackageTitle()"></span>
            </div>
            <div class="flex justify-between gap-3">
                <span class="text-zinc-500">Judul Proyek</span>
                <span class="font-semibold text-zinc-900 text-right truncate max-w-[220px]" x-text="formData.title"></span>
            </div>
        </div>

        <div x-show="validationError" x-cloak class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="validationError"></div>

        <div class="space-y-4">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-zinc-700" for="joki-name">Nama Lengkap <span class="text-red-500">*</span></label>
                <input id="joki-name" type="text" x-model="formData.name" placeholder="Nama lengkap Anda"
                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900">
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-zinc-700" for="joki-wa">Nomor WhatsApp Aktif <span class="text-red-500">*</span></label>
                <input id="joki-wa" type="tel" x-model="formData.whatsapp" placeholder="0812xxxxxxxx"
                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900">
            </div>
        </div>

        <div class="space-y-3 pt-2">
            <button type="button"
                    @click="sendOrder()"
                    class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors flex items-center justify-center gap-2.5 cursor-pointer shadow-xs">
                <i class="fa-brands fa-whatsapp text-base"></i>
                <span>Kirim Brief via WhatsApp</span>
            </button>
            <button type="button"
                    @click="step = 2; window.scrollTo({ top: 0, behavior: 'smooth' });"
                    class="w-full py-2.5 text-xs font-semibold text-zinc-500 hover:text-zinc-900 transition-colors cursor-pointer">
                ← Ubah Detail Proyek
            </button>
        </div>
    </div>
</div>
