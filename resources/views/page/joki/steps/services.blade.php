<!-- Step 1: Pilih Layanan -->
<div x-show="step === 1" x-transition class="space-y-10">

    <template x-if="services.length > 0">
        <div class="space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <template x-for="service in services" :key="service.id">
                    <button type="button"
                            @click="selectService(service)"
                            :class="selectedService === service.id ? 'border-primary ring-2 ring-primary/15 bg-white shadow-md' : 'border-zinc-200 bg-white hover:border-zinc-300'"
                            class="text-left p-6 rounded-2xl border transition-all flex flex-col justify-between cursor-pointer group">
                        <div>
                            <div :class="selectedService === service.id ? 'bg-primary text-white border-primary' : 'bg-zinc-50 text-zinc-600 border-zinc-200 group-hover:text-primary'"
                                 class="w-11 h-11 rounded-xl border flex items-center justify-center mb-5 transition-colors">
                                <i :class="resolveIconClass(service.icon)" class="text-lg"></i>
                            </div>
                            <h2 class="font-display text-lg font-bold text-zinc-950 mb-2" x-text="service.title"></h2>
                            <p class="text-sm text-zinc-600 leading-relaxed mb-5" x-text="service.desc"></p>
                        </div>

                        <div class="w-full pt-4 border-t border-zinc-100 flex items-center justify-between">
                            <span class="font-mono text-xs font-semibold text-zinc-700" x-text="service.price ? 'Mulai ' + service.price : 'Custom Price'"></span>
                            <span :class="selectedService === service.id ? 'text-primary font-semibold' : 'text-zinc-400'" class="text-xs">
                                <span x-text="selectedService === service.id ? 'Dipilih ✓' : 'Pilih →'"></span>
                            </span>
                        </div>
                    </button>
                </template>
            </div>

            <!-- Paket untuk layanan terpilih -->
            <div id="packages-section" x-show="packages.length > 0" x-transition class="space-y-6 pt-4">
                <div class="border-t border-zinc-200 pt-10">
                    <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary mb-1">Langkah Tambahan</p>
                    <h2 class="font-display text-2xl font-bold text-zinc-950">Pilih Paket Pengerjaan</h2>
                    <p class="text-sm text-zinc-600 mt-1">Sesuaikan cakupan fitur dengan kebutuhan dan anggaran Anda.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <template x-for="pkg in packages" :key="pkg.id">
                        <button type="button"
                                @click="selectedPackage = pkg.id"
                                :class="selectedPackage === pkg.id ? 'border-primary ring-2 ring-primary/15 bg-white shadow-md' : 'border-zinc-200 bg-white hover:border-zinc-300'"
                                class="text-left p-6 rounded-2xl border transition-all flex flex-col justify-between cursor-pointer relative">

                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <h3 class="font-display text-lg font-bold text-zinc-950" x-text="pkg.title"></h3>
                                    <span x-show="selectedPackage === pkg.id" class="px-2.5 py-0.5 rounded-full bg-primary text-white font-mono text-[10px] font-semibold uppercase">Dipilih</span>
                                </div>
                                <p class="text-xs text-zinc-600 mb-5" x-text="pkg.desc"></p>

                                <ul class="space-y-2 mb-6">
                                    <template x-for="feature in pkg.features" :key="feature">
                                        <li class="flex items-start gap-2 text-xs text-zinc-700">
                                            <span class="text-primary font-bold">✓</span>
                                            <span x-text="feature"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <div class="pt-4 border-t border-zinc-100 flex items-center justify-between w-full">
                                <span class="font-display text-lg font-bold text-zinc-950" x-text="pkg.price"></span>
                                <span class="text-xs font-semibold text-primary" x-text="selectedPackage === pkg.id ? 'Terpilih' : 'Pilih Paket →'"></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            <div class="flex justify-center pt-4">
                <button type="button"
                        @click="if (canContinue()) { step = 2; window.scrollTo({ top: 0, behavior: 'smooth' }); }"
                        :disabled="!canContinue()"
                        :class="canContinue() ? 'bg-zinc-950 hover:bg-primary text-white cursor-pointer' : 'bg-zinc-200 text-zinc-500 cursor-not-allowed'"
                        class="px-8 py-3.5 rounded-xl text-sm font-semibold transition-colors inline-flex items-center gap-2">
                    <span>Lanjutkan ke Detail Proyek</span>
                    <span>→</span>
                </button>
            </div>
        </div>
    </template>

    <!-- Graceful Fallback if Joki Services DB is Empty -->
    <template x-if="services.length === 0">
        <div class="studio-card p-8 sm:p-12 max-w-2xl mx-auto text-center space-y-5">
            <div class="w-12 h-12 rounded-xl bg-primary-50 border border-primary-100 text-primary flex items-center justify-center mx-auto">
                <i data-lucide="terminal" class="w-5 h-5"></i>
            </div>
            <div class="space-y-2">
                <h2 class="font-display text-2xl font-bold text-zinc-950">Pemesanan Joki Coding via Konsultasi Langsung</h2>
                <p class="text-sm text-zinc-600 leading-relaxed">
                    Daftar paket joki interaktif sedang diperbarui, namun tim kami siap menerima brief tugas koding, debugging, API, maupun aplikasi kuliah/kerja Anda kapan saja.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row justify-center gap-3 pt-2">
                <a href="{{ route('pesan', ['package' => 'Joki Coding & Tugas IT']) }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                    <span>Kirim Brief Tugas</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
                <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya butuh bantuan Joki Coding / pengerjaan proyek.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-900 text-sm font-semibold transition-colors">
                    <i class="fa-brands fa-whatsapp text-emerald-600"></i>
                    <span>Chat WhatsApp Langsung</span>
                </a>
            </div>
        </div>
    </template>
</div>
