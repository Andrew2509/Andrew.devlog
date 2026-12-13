{{-- STEP 3: Review Brief (Ringkasan Menyeluruh Sebelum Konfirmasi Kontak) --}}
<div x-show="step === 3"
     x-cloak
     x-transition:enter="transition ease-out duration-250"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="space-y-7">

    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-[#E2E8F0]">
        <div class="space-y-1.5">
            <p class="font-mono text-[11px] font-semibold uppercase tracking-widest text-[#2563EB]">Step 03 · Review Brief</p>
            <h3 class="font-display text-2xl sm:text-3xl font-bold text-[#111827] tracking-tight">Periksa kembali ringkasan brief Anda</h3>
            <p class="text-sm text-[#64748B]">Pastikan seluruh spesifikasi proyek, target waktu, dan detail fitur sudah sesuai sebelum melanjutkan ke tahap konfirmasi.</p>
        </div>

        <button type="button"
                @click="goToStep(2)"
                class="self-start inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#F8FAFC] hover:bg-[#EFF6FF] border border-[#E2E8F0] text-xs font-semibold text-[#334155] hover:text-[#2563EB] transition-colors cursor-pointer shrink-0">
            <i data-lucide="pen-tool" class="w-3.5 h-3.5"></i>
            <span>Edit Detail</span>
        </button>
    </div>

    {{-- Structured Review Summary Card --}}
    <div class="rounded-2xl bg-[#F8FAFC] border border-[#E2E8F0] overflow-hidden">
        <div class="px-5 sm:px-6 py-4 bg-white border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-full bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] font-mono text-[11px] font-semibold uppercase" x-text="getSelectedServiceTitle()"></span>
                <template x-if="selectedPackage">
                    <span class="px-2.5 py-1 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] text-[#334155] font-mono text-[11px] font-semibold" x-text="getSelectedPackageTitle()"></span>
                </template>
            </div>
            <button type="button" @click="goToStep(1)" class="text-xs font-semibold text-[#2563EB] hover:underline cursor-pointer">Ganti Layanan</button>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            <div>
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B] mb-1">Judul Proyek / Tugas</p>
                <p class="font-display text-lg font-bold text-[#111827]" x-text="formData.title"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-3 border-t border-[#E2E8F0]/80">
                <template x-if="activeServiceType() === 'website' && formData.pageCount">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Kebutuhan Halaman</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.pageCount"></p>
                    </div>
                </template>

                <template x-if="(activeServiceType() === 'mobile' || activeServiceType() === 'software') && formData.mobilePlatform">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Platform</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.mobilePlatform"></p>
                    </div>
                </template>

                <template x-if="activeServiceType() === 'mobile' && formData.screenCount">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Estimasi Screen</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.screenCount + ' screen'"></p>
                    </div>
                </template>

                <template x-if="activeServiceType() === 'uiux' && formData.designType">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Tipe Desain</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.designType"></p>
                    </div>
                </template>

                <template x-if="activeServiceType() === 'uiux' && formData.designScope">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Estimasi Screen</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.designScope + ' screen'"></p>
                    </div>
                </template>

                <template x-if="activeServiceType() === 'api' && formData.apiType">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Tipe API</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.apiType"></p>
                    </div>
                </template>

                <template x-if="activeServiceType() === 'api' && formData.endpointCount">
                    <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                        <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Estimasi Endpoint</p>
                        <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.endpointCount + ' endpoint'"></p>
                    </div>
                </template>

                <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5" x-show="formData.deadline">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Target Selesai</p>
                    <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.deadline"></p>
                </div>

                <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5" x-show="formData.urgency">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Tingkat Urgensi</p>
                    <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.urgency"></p>
                </div>

                <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5" x-show="formData.tech">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Teknologi / Bahasa</p>
                    <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.tech"></p>
                </div>

                <div class="rounded-xl bg-white border border-[#E2E8F0] p-3.5">
                    <p class="font-mono text-[10px] uppercase tracking-wider text-[#64748B]">Estimasi Budget</p>
                    <p class="text-sm font-semibold text-[#111827] mt-1" x-text="formData.budget || 'Didiskusikan bersama tim'"></p>
                </div>
            </div>

            <div class="pt-3 border-t border-[#E2E8F0]/80">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#64748B] mb-2">Deskripsi &amp; Fitur Utama</p>
                <div class="rounded-xl bg-white border border-[#E2E8F0] p-4 text-sm text-[#334155] leading-relaxed whitespace-pre-line" x-text="formData.description"></div>
            </div>
        </div>
    </div>

    {{-- Step 3 Navigation Actions --}}
    <div class="pt-5 border-t border-[#E2E8F0] flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <button type="button"
                @click="goToStep(2)"
                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl border border-[#E2E8F0] bg-white hover:bg-[#F8FAFC] text-[#334155] text-sm font-semibold transition-colors cursor-pointer">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Detail</span>
        </button>

        <button type="button"
                id="joki-step3-next"
                @click="goToStep(4)"
                class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-[#111827] hover:bg-[#2563EB] text-white text-sm font-semibold transition-all shadow-xs cursor-pointer">
            <span>Lanjut ke Konfirmasi</span>
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </button>
    </div>
</div>
