@extends('layouts.app')

@section('title', 'Joki Development — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Layanan joki coding profesional untuk tugas kuliah, tugas akhir, mini project, API backend, hingga pengembangan aplikasi mobile & web.')

@section('content')
<div x-data="jokiData()" x-cloak class="min-h-screen bg-[#FAFAFA] pb-20">

    <!-- Header & Stepper -->
    <section class="bg-white border-b border-zinc-200/80 relative overflow-hidden">
        <div class="absolute inset-0 bg-architectural-grid opacity-50 pointer-events-none"></div>
        <div class="absolute -top-24 left-1/3 w-96 h-96 rounded-full bg-primary/6 blur-3xl animate-mesh-drift pointer-events-none"></div>
        <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-60"></canvas>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 relative z-10">
            <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
                <span data-hero-enter class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-50 border border-primary-100 font-mono text-[11px] font-semibold uppercase tracking-wider text-primary">
                    <i data-lucide="terminal" class="w-3.5 h-3.5"></i>
                    Joki Development
                </span>
                <h1 data-hero-enter class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                    Selesaikan proyek coding atau tugas Anda tepat waktu.
                </h1>
                <p data-hero-enter class="text-sm sm:text-base text-zinc-600">
                    Pilih kategori layanan, isi spesifikasi teknis dan deadline, lalu kirim brief langsung ke konsultan kami.
                </p>
            </div>

            <!-- 3-Step Indicator -->
            <div class="max-w-lg mx-auto">
                <div class="grid grid-cols-3 gap-2 relative items-center">
                    <div class="absolute left-[16%] right-[16%] top-4.5 h-0.5 bg-zinc-200">
                        <div class="h-full bg-primary transition-all duration-500" :style="'width: ' + ((step - 1) * 50) + '%'"></div>
                    </div>

                    <template x-for="i in [1, 2, 3]" :key="i">
                        <div class="relative z-10 flex flex-col items-center gap-2">
                            <button type="button"
                                    @click="if (step > i) step = i"
                                    :class="step >= i ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-400 border-zinc-200'"
                                    class="w-9 h-9 rounded-xl border-2 flex items-center justify-center font-mono text-xs font-semibold transition-all cursor-pointer">
                                <span x-show="step <= i" x-text="'0' + i"></span>
                                <span x-show="step > i" aria-label="Selesai">✓</span>
                            </button>
                            <span :class="step >= i ? 'text-zinc-950 font-semibold' : 'text-zinc-400 font-medium'"
                                  class="text-xs"
                                  x-text="i === 1 ? 'Pilih Layanan' : (i === 2 ? 'Detail Proyek' : 'Konfirmasi')"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Wizard Steps -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        @include('page.joki.steps.services')
        @include('page.joki.steps.details')
        @include('page.joki.steps.confirmation')
    </div>
</div>
@endsection

@section('scripts')
<script>
function jokiData() {
    return {
        step: 1,
        selectedService: null,
        selectedServiceSlug: null,
        selectedPackage: null,
        validationError: '',

        formData: {
            title: '',
            description: '',
            deadline: '',
            urgency: '',
            designType: '',
            designScope: '',
            apiType: '',
            endpointCount: '',
            mobilePlatform: '',
            screenCount: '',
            budget: '',
            tech: '',
            name: '',
            whatsapp: ''
        },
        services: {!! $services_json !!},
        services_raw: {!! $services_raw_json !!},
        packages: [],

        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const serviceSlug = urlParams.get('service');

            if (serviceSlug && Array.isArray(this.services_raw)) {
                const service = this.services_raw.find((s) => s.slug === serviceSlug);
                if (service) {
                    this.selectService(service);
                }
            }
        },

        resolveIconClass(icon) {
            if (!icon) return 'fas fa-code';
            if (icon.includes('fas ') || icon.includes('fab ') || icon.includes('far ') || icon.includes('fa-solid')) {
                return icon;
            }
            return 'fas ' + icon;
        },

        selectService(service) {
            this.selectedService = service.id;
            this.selectedServiceSlug = service.slug;
            this.selectedPackage = null;

            const raw = this.services_raw.find((s) => s.id === service.id);
            this.packages = raw && Array.isArray(raw.packages)
                ? raw.packages.map((p) => ({
                    id: p.id,
                    title: p.title,
                    desc: p.desc,
                    features: Array.isArray(p.features) ? p.features : [],
                    price: p.price
                }))
                : [];

            if (this.packages.length > 0) {
                this.$nextTick(() => {
                    const el = document.getElementById('packages-section');
                    if (el) {
                        const top = el.getBoundingClientRect().top + window.scrollY - 96;
                        window.scrollTo({ top, behavior: 'smooth' });
                    }
                });
            }
        },

        getSelectedServiceTitle() {
            const s = this.services.find((i) => i.id === this.selectedService);
            return s ? s.title : '';
        },

        getSelectedPackageTitle() {
            if (!this.selectedPackage) return '';
            const p = this.packages.find((i) => i.id === this.selectedPackage);
            return p ? p.title : '';
        },

        canContinue() {
            if (!this.selectedService) return false;
            if (this.packages.length > 0 && !this.selectedPackage) return false;
            return true;
        },

        isStep2Valid() {
            if (!this.formData.title.trim() || !this.formData.description.trim()) return false;

            if (this.selectedServiceSlug === 'bantuan-tugas-koding' && !this.formData.urgency) return false;
            if (this.selectedServiceSlug === 'desain-uiux-aplikasi' && (!this.formData.designType || !this.formData.designScope)) return false;
            if (this.selectedServiceSlug === 'pengembangan-api-backend' && (!this.formData.apiType || !this.formData.endpointCount)) return false;
            if (this.selectedServiceSlug === 'pembuatan-aplikasi-mobile' && (!this.formData.mobilePlatform || !this.formData.screenCount)) return false;
            if (this.selectedServiceSlug !== 'bantuan-tugas-koding' && !this.formData.deadline) return false;

            return true;
        },

        isStep3Valid() {
            return this.formData.name.trim().length > 0 && this.formData.whatsapp.trim().length >= 8;
        },

        sendOrder() {
            if (!this.isStep3Valid()) {
                this.validationError = 'Mohon lengkapi nama lengkap dan nomor WhatsApp aktif Anda.';
                return;
            }
            this.validationError = '';

            let msg = `*ORDER JOKI DEVELOPMENT — ANDREW.DEVLOG*\n\n` +
                      `Layanan: ${this.getSelectedServiceTitle()}\n`;

            if (this.selectedPackage) {
                msg += `Paket: ${this.getSelectedPackageTitle()}\n`;
            }

            if (this.selectedServiceSlug === 'bantuan-tugas-koding') msg += `Urgensi: ${this.formData.urgency}\n`;
            if (this.selectedServiceSlug === 'desain-uiux-aplikasi') msg += `Desain: ${this.formData.designType} (${this.formData.designScope} screen)\n`;
            if (this.selectedServiceSlug === 'pengembangan-api-backend') msg += `API: ${this.formData.apiType} (${this.formData.endpointCount} endpoint)\n`;
            if (this.selectedServiceSlug === 'pembuatan-aplikasi-mobile') msg += `Platform: ${this.formData.mobilePlatform} (${this.formData.screenCount} screen)\n`;

            msg += `Judul: ${this.formData.title}\n` +
                   (this.selectedServiceSlug !== 'bantuan-tugas-koding' ? `Deadline: ${this.formData.deadline}\n` : '') +
                   `Tech Stack: ${this.formData.tech || '-'}\n` +
                   `Estimasi Budget: ${this.formData.budget || '-'}\n\n` +
                   `Deskripsi:\n${this.formData.description}\n\n` +
                   `Nama: ${this.formData.name}\n` +
                   `WhatsApp: ${this.formData.whatsapp}`;

            window.open(`https://wa.me/{{ whatsapp_number() }}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
        }
    };
}
</script>
@endsection
