{{-- STEP 2: Detail Proyek (Field Dinamis Sesuai Kategori Layanan + Inline Validation) --}}
<div x-show="step === 2"
     x-cloak
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="space-y-7">

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-[#E2E8F0]">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2">
                <span class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Step 02 · Detail Proyek</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] font-mono text-[10px] font-semibold" x-text="getSelectedServiceTitle()"></span>
            </div>
            <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Ceritakan spesifikasi proyek Anda</h3>
            <p class="text-sm text-[#64748B]">Data tersimpan otomatis saat Anda berpindah langkah. Tanda <span class="text-red-500 font-semibold">*</span> wajib diisi.</p>
        </div>

        <button type="button"
                @click="goToStep(1)"
                class="self-start inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F8FAFC] hover:bg-[#EFF6FF] border border-[#E2E8F0] text-xs font-semibold text-[#475569] hover:text-[#2563EB] transition-colors cursor-pointer shrink-0">
            <span>Ubah Layanan</span>
        </button>
    </div>

    {{-- Summary Error Banner if validation fails --}}
    <div x-show="stepError && step === 2"
         x-cloak
         role="alert"
         class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 flex items-center gap-2.5">
        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
        <span x-text="stepError"></span>
    </div>

    <div class="space-y-5">
        {{-- 1. Judul Proyek / Tugas (Selalu tampil untuk semua kategori) --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-title">
                Judul Proyek / Tugas <span class="text-red-500">*</span>
            </label>
            <input id="joki-title"
                   type="text"
                   x-model="formData.title"
                   @input="clearError('title')"
                   :placeholder="getTitlePlaceholder()"
                   :class="errors.title ? 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-500/15' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB] focus:ring-[#2563EB]/15'"
                   class="w-full px-4 py-3 rounded-xl border focus:ring-4 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            <p x-show="errors.title" x-cloak class="text-xs font-medium text-red-600" x-text="errors.title"></p>
        </div>

        {{-- 2. SERVICE-SPECIFIC DYNAMIC FIELDS (Hanya tampilkan yang relevan dengan kategori terpilih!) --}}

        {{-- A. WEBSITE DEVELOPMENT: Kebutuhan Halaman + Teknologi --}}
        <div x-show="activeServiceType() === 'website'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-page-count">
                    Estimasi Jumlah Halaman / Modul <span class="text-red-500">*</span>
                </label>
                <input id="joki-page-count"
                       type="text"
                       x-model="formData.pageCount"
                       @input="clearError('pageCount')"
                       placeholder="Contoh: 5–7 halaman + Admin Dashboard"
                       :class="errors.pageCount ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                       class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
                <p x-show="errors.pageCount" x-cloak class="text-xs font-medium text-red-600" x-text="errors.pageCount"></p>
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-tech-web">
                    Teknologi / Framework <span class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <input id="joki-tech-web"
                       type="text"
                       x-model="formData.tech"
                       placeholder="Contoh: Laravel, Next.js, Tailwind CSS, MySQL"
                       class="w-full px-4 py-3 rounded-xl bg-white border border-[#E2E8F0] focus:border-[#2563EB] focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            </div>
        </div>

        {{-- B. MOBILE APPLICATION: Platform + Estimasi Jumlah Screen --}}
        <div x-show="activeServiceType() === 'mobile'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-mobile-platform">
                    Platform <span class="text-red-500">*</span>
                </label>
                <select id="joki-mobile-platform"
                        x-model="formData.mobilePlatform"
                        @change="clearError('mobilePlatform')"
                        :class="errors.mobilePlatform ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                        class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                    <option value="">Pilih Platform Target</option>
                    <option value="Android Only">Android Only</option>
                    <option value="iOS Only">iOS Only</option>
                    <option value="Cross-Platform (Android & iOS)">Cross-Platform (Android &amp; iOS)</option>
                </select>
                <p x-show="errors.mobilePlatform" x-cloak class="text-xs font-medium text-red-600" x-text="errors.mobilePlatform"></p>
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-screen-count">
                    Estimasi Jumlah Screen <span class="text-red-500">*</span>
                </label>
                <input id="joki-screen-count"
                       type="number"
                       min="1"
                       x-model="formData.screenCount"
                       @input="clearError('screenCount')"
                       placeholder="Misal: 12"
                       :class="errors.screenCount ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                       class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
                <p x-show="errors.screenCount" x-cloak class="text-xs font-medium text-red-600" x-text="errors.screenCount"></p>
            </div>
            <div class="md:col-span-2 space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-tech-mobile">
                    Teknologi / Framework <span class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <input id="joki-tech-mobile"
                       type="text"
                       x-model="formData.tech"
                       placeholder="Contoh: Flutter, Firebase, REST API Laravel"
                       class="w-full px-4 py-3 rounded-xl bg-white border border-[#E2E8F0] focus:border-[#2563EB] focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            </div>
        </div>

        {{-- C. SOFTWARE DEVELOPMENT: Platform Target + Teknologi --}}
        <div x-show="activeServiceType() === 'software'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-software-platform">
                    Platform / Target Sistem <span class="text-red-500">*</span>
                </label>
                <select id="joki-software-platform"
                        x-model="formData.mobilePlatform"
                        @change="clearError('mobilePlatform')"
                        :class="errors.mobilePlatform ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                        class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                    <option value="">Pilih Platform Sistem</option>
                    <option value="Web-Based Application / SaaS">Web-Based Application / SaaS</option>
                    <option value="Sistem Informasi Internal / ERP">Sistem Informasi Internal / ERP</option>
                    <option value="Desktop Application">Desktop Application</option>
                    <option value="Multi-Platform (Web + Mobile)">Multi-Platform (Web + Mobile)</option>
                </select>
                <p x-show="errors.mobilePlatform" x-cloak class="text-xs font-medium text-red-600" x-text="errors.mobilePlatform"></p>
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-tech-software">
                    Teknologi / Bahasa <span class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <input id="joki-tech-software"
                       type="text"
                       x-model="formData.tech"
                       placeholder="Contoh: Laravel, PHP, JavaScript, MySQL"
                       class="w-full px-4 py-3 rounded-xl bg-white border border-[#E2E8F0] focus:border-[#2563EB] focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            </div>
        </div>

        {{-- D. UI/UX DESIGN: Tipe Desain + Estimasi Jumlah Screen --}}
        <div x-show="activeServiceType() === 'uiux'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-design-type">
                    Tipe Desain <span class="text-red-500">*</span>
                </label>
                <select id="joki-design-type"
                        x-model="formData.designType"
                        @change="clearError('designType')"
                        :class="errors.designType ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                        class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                    <option value="">Pilih Tipe Desain</option>
                    <option value="Redesign (Existing)">Redesign (Produk / Aplikasi Lama)</option>
                    <option value="Brand New (Dari Nol)">Brand New (Dari Nol)</option>
                    <option value="Design System & Prototype">Design System &amp; Interactive Prototype</option>
                </select>
                <p x-show="errors.designType" x-cloak class="text-xs font-medium text-red-600" x-text="errors.designType"></p>
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-design-scope">
                    Estimasi Jumlah Screen <span class="text-red-500">*</span>
                </label>
                <input id="joki-design-scope"
                       type="number"
                       min="1"
                       x-model="formData.designScope"
                       @input="clearError('designScope')"
                       placeholder="Misal: 10"
                       :class="errors.designScope ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                       class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
                <p x-show="errors.designScope" x-cloak class="text-xs font-medium text-red-600" x-text="errors.designScope"></p>
            </div>
        </div>

        {{-- E. API INTEGRATION / BACKEND: Tipe API + Estimasi Endpoint --}}
        <div x-show="activeServiceType() === 'api'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5 p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0]">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-api-type">
                    Tipe API <span class="text-red-500">*</span>
                </label>
                <select id="joki-api-type"
                        x-model="formData.apiType"
                        @change="clearError('apiType')"
                        :class="errors.apiType ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                        class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                    <option value="">Pilih Tipe API</option>
                    <option value="RESTful API">RESTful API</option>
                    <option value="GraphQL">GraphQL</option>
                    <option value="Third-Party & Webhook Integration">Third-Party &amp; Webhook Integration</option>
                </select>
                <p x-show="errors.apiType" x-cloak class="text-xs font-medium text-red-600" x-text="errors.apiType"></p>
            </div>
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-endpoint-count">
                    Estimasi Endpoint <span class="text-red-500">*</span>
                </label>
                <input id="joki-endpoint-count"
                       type="number"
                       min="1"
                       x-model="formData.endpointCount"
                       @input="clearError('endpointCount')"
                       placeholder="Misal: 15"
                       :class="errors.endpointCount ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                       class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
                <p x-show="errors.endpointCount" x-cloak class="text-xs font-medium text-red-600" x-text="errors.endpointCount"></p>
            </div>
            <div class="md:col-span-2 space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-tech-api">
                    Teknologi / Bahasa Backend <span class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <input id="joki-tech-api"
                       type="text"
                       x-model="formData.tech"
                       placeholder="Contoh: Laravel, PHP, Node.js, Payment Gateway, WhatsApp API"
                       class="w-full px-4 py-3 rounded-xl bg-white border border-[#E2E8F0] focus:border-[#2563EB] focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            </div>
        </div>

        {{-- F. CODING ASSISTANCE: Bahasa Pemrograman (Wajib) --}}
        <div x-show="activeServiceType() === 'coding'" x-cloak class="p-4 sm:p-5 rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-tech-coding">
                Teknologi / Bahasa Pemrograman <span class="text-red-500">*</span>
            </label>
            <input id="joki-tech-coding"
                   type="text"
                   x-model="formData.tech"
                   @input="clearError('tech')"
                   placeholder="Contoh: PHP Laravel, Flutter Dart, JavaScript, Python, SQL"
                   :class="errors.tech ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-white focus:border-[#2563EB]'"
                   class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
            <p x-show="errors.tech" x-cloak class="text-xs font-medium text-red-600" x-text="errors.tech"></p>
        </div>

        {{-- 3. Deadline & Tingkat Urgensi (Tetap tersedia dan jelas sesuai layanan) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-deadline">
                    Target Selesai (Deadline)
                    <span x-show="activeServiceType() !== 'coding'" class="text-red-500">*</span>
                    <span x-show="activeServiceType() === 'coding'" x-cloak class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <input id="joki-deadline"
                       type="date"
                       x-model="formData.deadline"
                       @change="clearError('deadline')"
                       :class="errors.deadline ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB]'"
                       class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                <p x-show="errors.deadline" x-cloak class="text-xs font-medium text-red-600" x-text="errors.deadline"></p>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-[#111827]" for="joki-urgency">
                    Tingkat Urgensi
                    <span x-show="activeServiceType() === 'coding'" class="text-red-500">*</span>
                    <span x-show="activeServiceType() !== 'coding'" class="text-[#64748B] font-normal">(Opsional)</span>
                </label>
                <select id="joki-urgency"
                        x-model="formData.urgency"
                        @change="clearError('urgency')"
                        :class="errors.urgency ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB]'"
                        class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] transition-all">
                    <option value="">Pilih Tingkat Urgensi</option>
                    <option value="Sangat Mendesak (Hari Ini)">Sangat Mendesak (Hari Ini)</option>
                    <option value="Mendesak (1-2 Hari)">Mendesak (1–2 Hari)</option>
                    <option value="Normal (>3 Hari)">Normal (&gt;3 Hari)</option>
                    <option value="Fleksibel (Terjadwal)">Fleksibel (Terjadwal)</option>
                </select>
                <p x-show="errors.urgency" x-cloak class="text-xs font-medium text-red-600" x-text="errors.urgency"></p>
            </div>
        </div>

        {{-- 4. Deskripsi & Fitur Utama --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-desc">
                <span x-text="activeServiceType() === 'coding' ? 'Detail Kendala / Spesifikasi Tugas' : 'Deskripsi & Fitur Utama'"></span>
                <span class="text-red-500">*</span>
            </label>
            <textarea id="joki-desc"
                      x-model="formData.description"
                      @input="clearError('description')"
                      rows="5"
                      :placeholder="activeServiceType() === 'coding'
                          ? 'Jelaskan pesan error, alur program, bahasa yang digunakan, atau target perbaikan yang diinginkan...'
                          : 'Jelaskan alur aplikasi, daftar fitur wajib, referensi tampilan, atau target kebutuhan sistem Anda...'"
                      :class="errors.description ? 'border-red-400 bg-red-50/40' : 'border-[#E2E8F0] bg-[#F8FAFC] focus:bg-white focus:border-[#2563EB]'"
                      class="w-full px-4 py-3 rounded-xl border focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] resize-y transition-all"></textarea>
            <p x-show="errors.description" x-cloak class="text-xs font-medium text-red-600" x-text="errors.description"></p>
        </div>

        {{-- 5. Estimasi Budget --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-[#111827]" for="joki-budget">
                Estimasi Budget <span class="text-[#64748B] font-normal">(Opsional)</span>
            </label>
            <input id="joki-budget"
                   type="text"
                   x-model="formData.budget"
                   placeholder="Contoh: Rp 500rb – Rp 2jt"
                   class="w-full px-4 py-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] focus:bg-white focus:border-[#2563EB] focus:ring-4 focus:ring-[#2563EB]/15 outline-none text-sm font-medium text-[#111827] placeholder:text-[#94A3B8] transition-all">
        </div>
    </div>

    {{-- Step 2 Navigation Actions --}}
    <div class="pt-5 border-t border-[#E2E8F0] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <button type="button"
                @click="goToStep(1)"
                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#334155] text-sm font-semibold transition-colors cursor-pointer">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </button>

        <button type="button"
                id="joki-step2-next"
                @click="nextFromStep2()"
                class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-xs cursor-pointer">
            <span>Review Brief</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
    </div>
</div>
