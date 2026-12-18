@extends('layouts.app')

@section('title', 'Minta Penawaran Kustom — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Kirim brief kebutuhan website, aplikasi web, mobile app, atau layanan koding kustom kepada tim Andrew.DevLog.')

@section('content')
<section class="bg-[#FAFAFA] py-14 sm:py-20 border-b border-zinc-200/80 relative overflow-hidden">
    <div class="absolute inset-0 bg-architectural-grid opacity-50 pointer-events-none"></div>
    <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-primary/8 blur-3xl animate-mesh-drift pointer-events-none"></div>
    <canvas data-canvas-waves aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0 opacity-60"></canvas>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">

            <!-- Left Column: Brief Guidance & Studio Promise -->
            <div class="lg:col-span-5 space-y-7">
                <div class="space-y-4">
                    <p data-hero-enter class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">Konsultasi &amp; Penawaran</p>
                    <h1 data-hero-enter class="font-display text-3xl sm:text-5xl font-bold tracking-tight text-zinc-950 leading-[1.1]">
                        Ajukan penawaran kustom untuk proyek Anda.
                    </h1>
                    <p data-hero-enter class="text-base text-zinc-600 leading-relaxed">
                        Isi formulir brief di samping untuk mendapatkan estimasi biaya, arsitektur teknis yang tepat, dan jadwal pengerjaan yang transparan.
                    </p>
                </div>

                <!-- Two Crisp Indicators -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="studio-card p-5 space-y-2">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-primary"></i>
                        <h2 class="font-display font-bold text-zinc-950 text-sm">Presisi Teknis</h2>
                        <p class="text-xs text-zinc-600 leading-relaxed">Rekomendasi tech stack dan struktur sesuai tujuan bisnis Anda.</p>
                    </div>
                    <div class="studio-card p-5 space-y-2">
                        <i data-lucide="zap" class="w-5 h-5 text-primary"></i>
                        <h2 class="font-display font-bold text-zinc-950 text-sm">Respon Cepat</h2>
                        <p class="text-xs text-zinc-600 leading-relaxed">Notifikasi instan ke tim kami untuk tindak lanjut segera.</p>
                    </div>
                </div>

                <!-- Bespoke Studio Brief SLA Panel (with Particle Network Background) -->
                <div data-tilt data-tilt-max="3.5" class="tilt-dark studio-animated-border rounded-2xl bg-zinc-950 text-white border border-zinc-800 p-6 space-y-4 relative overflow-hidden">
                    <canvas data-canvas-particles data-particle-count="28" aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-0"></canvas>
                    <div class="relative z-10 space-y-4">
                        <div class="flex items-center justify-between border-b border-zinc-800 pb-3">
                            <span class="font-mono text-[11px] uppercase tracking-wider text-zinc-400">Alur Penawaran</span>
                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] text-emerald-400">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Aktif
                            </span>
                        </div>
                        <ol class="space-y-2.5 text-xs text-zinc-300">
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-primary-light font-semibold">01</span>
                                <span>Kirim detail brief proyek atau nama paket yang diinginkan.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-primary-light font-semibold">02</span>
                                <span>Kami review kebutuhan fitur dan ajukan estimasi biaya &amp; timeline.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="font-mono text-primary-light font-semibold">03</span>
                                <span>Eksekusi proyek dimulai setelah kesepakatan scope disetujui.</span>
                            </li>
                        </ol>
                    </div>
                </div>

                <!-- Direct WhatsApp Alternative -->
                <div class="studio-card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                            <x-brand-icon name="whatsapp" class="w-5 h-5" />
                        </div>
                        <div>
                            <p class="text-sm font-bold text-zinc-950">Butuh respon lebih cepat?</p>
                            <p class="text-xs text-zinc-500">Diskusi langsung via WhatsApp {{ whatsapp_display() }}</p>
                        </div>
                    </div>
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin diskusi penawaran proyek kustom.') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shrink-0">
                        <span>Chat Sekarang</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            <!-- Right Column: Inquiry Form -->
            <div class="lg:col-span-7">
                <div class="studio-card p-6 sm:p-10">
                    @if(session('success'))
                        <div class="mb-7 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3">
                            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold">Permintaan Terkirim</p>
                                <p class="text-xs text-emerald-700 mt-0.5">{{ session('success') }}</p>
                            </div>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-7 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800">
                            <p class="text-sm font-bold mb-1">Periksa kembali data Anda:</p>
                            <ul class="text-xs list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-zinc-700" for="name">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input id="name"
                                       name="name"
                                       type="text"
                                       value="{{ old('name') }}"
                                       placeholder="Nama lengkap Anda"
                                       required
                                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('name') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                                @error('name')
                                    <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-zinc-700" for="email">Email <span class="text-red-500">*</span></label>
                                <input id="email"
                                       name="email"
                                       type="email"
                                       value="{{ old('email') }}"
                                       placeholder="nama@perusahaan.com"
                                       required
                                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('email') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                                @error('email')
                                    <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-zinc-700" for="phone">Nomor WhatsApp <span class="text-red-500">*</span></label>
                                <input id="phone"
                                       name="phone"
                                       type="tel"
                                       value="{{ old('phone') }}"
                                       placeholder="0812xxxxxxxx"
                                       required
                                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('phone') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                                @error('phone')
                                    <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-zinc-700" for="service_category_id">Kategori Layanan</label>
                                <select name="service_category_id"
                                        id="service_category_id"
                                        class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                                    <option value="">Pilih Layanan Utama</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('service_category_id', request('category_id')) == $category->id ? 'selected' : '' }}>
                                            {{ $category->display_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-1.5 md:col-span-2">
                                <label class="block text-xs font-semibold text-zinc-700" for="service_name">Nama Paket / Layanan (Opsional)</label>
                                <input id="service_name"
                                       name="service_name"
                                       type="text"
                                       value="{{ old('service_name', request('package')) }}"
                                       placeholder="Contoh: Paket PRO / Website Company Profile / Sistem Kasir"
                                       class="w-full px-4 py-3 rounded-xl bg-zinc-50 border border-zinc-200 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-zinc-700" for="message">Deskripsi Proyek <span class="text-red-500">*</span></label>
                            <textarea id="message"
                                      name="message"
                                      rows="5"
                                      required
                                      placeholder="Jelaskan fitur utama, referensi tampilan, atau target waktu peluncuran..."
                                      class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('message') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 resize-y transition-all">{{ old('message') }}</textarea>
                            @error('message')
                                <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                    data-magnetic
                                    data-cursor="Kirim"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors cursor-pointer">
                                <span>Kirim Permintaan Penawaran</span>
                                <i data-lucide="send" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const pkg = urlParams.get('package');
        const categoryId = urlParams.get('category_id');

        const categorySelect = document.getElementById('service_category_id');
        if (categoryId && categorySelect && !categorySelect.value) {
            categorySelect.value = categoryId;
        }

        const serviceNameInput = document.getElementById('service_name');
        const messageArea = document.getElementById('message');

        if (pkg && serviceNameInput && !serviceNameInput.value) {
            serviceNameInput.value = pkg;
        }

        if (pkg && messageArea && !messageArea.value) {
            messageArea.value = `Halo Andrew.DevLog,\n\nSaya tertarik untuk memesan / berkonsultasi mengenai: ${pkg}.\n\nDetail kebutuhan saya:\n- `;
        }
    });
</script>
@endsection
