@extends('layouts.app')

@section('title', 'Kebijakan Privasi — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Kebijakan privasi dan perlindungan data pengguna pada platform dan layanan Andrew.DevLog.')

@section('content')
<section class="bg-[#FAFAFA] border-b border-zinc-200/80 py-14 sm:py-18">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">Legal</p>
        <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">Kebijakan Privasi</h1>
        <p class="text-sm text-zinc-500">Terakhir diperbarui: 2 April 2026</p>
    </div>
</section>

<section class="py-14 sm:py-18 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="studio-card p-6 sm:p-10 space-y-10 text-zinc-600 text-sm sm:text-base leading-relaxed">

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">1. Informasi yang Kami Kumpulkan</h2>
                <p>Kami mengumpulkan informasi yang Anda berikan langsung saat mengisi formulir penawaran atau menghubungi kami melalui WhatsApp, meliputi:</p>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Nama Lengkap</li>
                    <li>Alamat Email</li>
                    <li>Nomor Telepon / WhatsApp</li>
                    <li>Detail proyek, spesifikasi teknis, atau dokumen pendukung yang Anda kirimkan</li>
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">2. Penggunaan Informasi</h2>
                <p>Informasi yang terkumpul digunakan secara terbatas untuk:</p>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Menyusun estimasi biaya dan penawaran teknis yang akurat.</li>
                    <li>Menghubungi Anda terkait perkembangan permintaan layanan atau proyek berjalan.</li>
                    <li>Meningkatkan kualitas layanan dan keandalan website {{ setting('site_name', 'Andrew.DevLog') }}.</li>
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">3. Keamanan &amp; Kerahasiaan Data</h2>
                <p>Keamanan data dan repositori kode klien adalah prioritas kami. Transmisi data melalui website dilindungi enkripsi HTTPS/SSL, dan kami tidak menjual, menyewakan, atau menyebarluaskan data pribadi maupun source code klien kepada pihak ketiga tanpa persetujuan eksplisit.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">4. Penggunaan Cookie</h2>
                <p>Website ini menggunakan cookie sesi esensial untuk menjaga fungsionalitas navigasi, preferensi antarmuka, dan keamanan formulir.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">5. Pembaruan Kebijakan</h2>
                <p>{{ setting('site_name', 'Andrew.DevLog') }} berhak memperbarui Kebijakan Privasi ini sewaktu-waktu. Tanggal revisi terbaru akan selalu dicantumkan di bagian atas halaman ini.</p>
            </div>

            <div class="pt-6 border-t border-zinc-200 space-y-4">
                <h2 class="font-display text-xl font-bold text-zinc-950">Hubungi Kami</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <a href="mailto:{{ site_email() }}" class="p-4 rounded-xl bg-zinc-50 border border-zinc-200 hover:border-primary/40 flex items-center gap-3 transition-colors">
                        <i data-lucide="mail" class="w-5 h-5 text-primary shrink-0"></i>
                        <div class="min-w-0">
                            <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">Email</p>
                            <p class="text-sm font-semibold text-zinc-950 truncate">{{ site_email() }}</p>
                        </div>
                    </a>
                    <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener noreferrer" class="p-4 rounded-xl bg-zinc-50 border border-zinc-200 hover:border-emerald-400 flex items-center gap-3 transition-colors">
                        <x-brand-icon name="whatsapp" class="w-5 h-5 text-emerald-600 shrink-0" />
                        <div class="min-w-0">
                            <p class="font-mono text-[10px] uppercase tracking-wider text-zinc-400">WhatsApp</p>
                            <p class="text-sm font-semibold text-zinc-950 truncate">{{ whatsapp_display() }}</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
