<!-- Step 2: Detail Proyek -->
<div x-show="step === 2" x-transition class="max-w-3xl mx-auto">
    <div class="studio-card p-7 sm:p-10 space-y-7">
        <div class="border-b border-zinc-100 pb-5">
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-primary mb-1" x-text="getSelectedServiceTitle()"></p>
            <h2 class="font-display text-2xl font-bold text-zinc-950">Ceritakan detail proyek Anda</h2>
            <p class="text-sm text-zinc-600 mt-1">Berikan spesifikasi sejelas mungkin agar kami bisa memberi estimasi waktu dan biaya yang akurat.</p>
        </div>

        <div class="space-y-5">
            <!-- Judul -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-zinc-700" for="joki-title">Judul Proyek / Tugas <span class="text-red-500">*</span></label>
                <input id="joki-title" type="text" x-model="formData.title" placeholder="Contoh: Sistem Manajemen Inventaris Gudang Berbasis Web"
                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Deadline -->
                <div x-show="selectedServiceSlug !== 'bantuan-tugas-koding'" class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700" for="joki-deadline">Target Selesai (Deadline) <span class="text-red-500">*</span></label>
                    <input id="joki-deadline" type="date" x-model="formData.deadline"
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                </div>

                <!-- Urgensi (Tugas Kuliah) -->
                <div x-show="selectedServiceSlug === 'bantuan-tugas-koding'" class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700" for="joki-urgency">Tingkat Urgensi <span class="text-red-500">*</span></label>
                    <select id="joki-urgency" x-model="formData.urgency"
                            class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                        <option value="">Pilih Tingkat Urgensi</option>
                        <option value="Sangat Mendesak (Hari Ini)">Sangat Mendesak (Hari Ini)</option>
                        <option value="Mendesak (1-2 Hari)">Mendesak (1-2 Hari)</option>
                        <option value="Santai (>3 Hari)">Normal (&gt;3 Hari)</option>
                    </select>
                </div>

                <!-- Tech Stack -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700" for="joki-tech">Teknologi / Bahasa (Opsional)</label>
                    <input id="joki-tech" type="text" x-model="formData.tech" placeholder="Contoh: Laravel, React, Python, Flutter"
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                </div>
            </div>

            <!-- UI/UX Specific -->
            <div x-show="selectedServiceSlug === 'desain-uiux-aplikasi'" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Tipe Desain <span class="text-red-500">*</span></label>
                    <select x-model="formData.designType" class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                        <option value="">Pilih Tipe</option>
                        <option value="Redesign (Existing)">Redesign (Aplikasi Lama)</option>
                        <option value="Brand New (Dari Nol)">Brand New (Dari Nol)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Estimasi Jumlah Screen <span class="text-red-500">*</span></label>
                    <input type="number" x-model="formData.designScope" placeholder="Misal: 10"
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                </div>
            </div>

            <!-- API Backend Specific -->
            <div x-show="selectedServiceSlug === 'pengembangan-api-backend'" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Tipe API <span class="text-red-500">*</span></label>
                    <select x-model="formData.apiType" class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                        <option value="">Pilih Tipe</option>
                        <option value="RESTful API">RESTful API</option>
                        <option value="GraphQL">GraphQL</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Estimasi Endpoint <span class="text-red-500">*</span></label>
                    <input type="number" x-model="formData.endpointCount" placeholder="Misal: 15"
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                </div>
            </div>

            <!-- Mobile App Specific -->
            <div x-show="selectedServiceSlug === 'pembuatan-aplikasi-mobile'" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Platform <span class="text-red-500">*</span></label>
                    <select x-model="formData.mobilePlatform" class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                        <option value="">Pilih Platform</option>
                        <option value="Android Only">Android Only</option>
                        <option value="iOS Only">iOS Only</option>
                        <option value="Cross-Platform (Android & iOS)">Cross-Platform (Android &amp; iOS)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700">Estimasi Jumlah Screen <span class="text-red-500">*</span></label>
                    <input type="number" x-model="formData.screenCount" placeholder="Misal: 20"
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary outline-none text-sm font-medium text-zinc-900">
                </div>
            </div>

            <!-- Deskripsi -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-zinc-700" for="joki-desc">Deskripsi &amp; Fitur Utama <span class="text-red-500">*</span></label>
                <textarea id="joki-desc" x-model="formData.description" rows="5" placeholder="Jelaskan alur aplikasi, modul wajib, atau detail tugas yang perlu dikerjakan..."
                          class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 resize-y transition-all"></textarea>
            </div>

            <!-- Budget -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-zinc-700" for="joki-budget">Estimasi Budget (Opsional)</label>
                <input id="joki-budget" type="text" x-model="formData.budget" placeholder="Misal: Rp 500rb - 1,5jt"
                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center gap-3 pt-4 border-t border-zinc-100">
            <button type="button" @click="step = 1; window.scrollTo({ top: 0, behavior: 'smooth' });"
                    class="px-6 py-3 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-700 text-sm font-semibold transition-colors cursor-pointer">
                ← Kembali
            </button>
            <button type="button"
                    @click="if (isStep2Valid()) { step = 3; window.scrollTo({ top: 0, behavior: 'smooth' }); }"
                    :disabled="!isStep2Valid()"
                    :class="isStep2Valid() ? 'bg-zinc-950 hover:bg-primary text-white cursor-pointer' : 'bg-zinc-200 text-zinc-500 cursor-not-allowed'"
                    class="flex-1 py-3 px-6 rounded-xl text-sm font-semibold transition-colors">
                Lanjut ke Konfirmasi →
            </button>
        </div>
    </div>
</div>
