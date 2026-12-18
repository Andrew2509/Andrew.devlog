@extends('layouts.app')

@section('title', 'Syarat & Ketentuan — ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', 'Syarat dan ketentuan penggunaan layanan pembuatan website, aplikasi, dan jasa pengembangan perangkat lunak di Andrew.DevLog.')

@section('content')
<section class="bg-[#FAFAFA] border-b border-zinc-200/80 py-14 sm:py-18">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
        <p class="font-mono text-xs font-semibold uppercase tracking-widest text-primary">Legal</p>
        <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">Syarat &amp; Ketentuan</h1>
        <p class="text-sm text-zinc-500">Terakhir diperbarui: 2 April 2026</p>
    </div>
</section>

<section class="py-14 sm:py-18 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="studio-card p-6 sm:p-10 space-y-10 text-zinc-600 text-sm sm:text-base leading-relaxed">

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">1. Persetujuan Layanan</h2>
                <p>Dengan memesan atau menggunakan layanan {{ setting('site_name', 'Andrew.DevLog') }}, Anda menyetujui Syarat &amp; Ketentuan ini. Ruang lingkup mencakup pembuatan website, redesign, optimasi SEO, pengembangan sistem/aplikasi, serta layanan teknis sesuai kesepakatan awal.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">2. Ketentuan Pembayaran</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Pembayaran uang muka (DP) sebesar 50% dilakukan sebelum pengerjaan dimulai.</li>
                    <li>Pelunasan sisa 50% dilakukan setelah demo disetujui dan sebelum serah terima akses/source code penuh.</li>
                    <li>Harga paket belum mencakup biaya API berbayar, domain/hosting eksternal, atau lisensi pihak ketiga kecuali tercantum secara eksplisit.</li>
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">3. Waktu Pengerjaan</h2>
                <p>Estimasi timeline disampaikan di awal proyek. Keterlambatan penyediaan materi konten (teks, aset visual, atau akses akun) dari pihak klien dapat memengaruhi jadwal rilis final.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">4. Hak Kekayaan Intelektual</h2>
                <p>Setelah pelunasan selesai, seluruh hak penggunaan atas desain dan kode proyek diserahkan sepenuhnya kepada klien. {{ setting('site_name', 'Andrew.DevLog') }} berhak menampilkan cuplikan hasil proyek di portofolio kecuali terdapat perjanjian kerahasiaan (NDA) tertulis.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">5. Garansi &amp; Pemeliharaan</h2>
                <p>Setiap proyek mencakup masa garansi perbaikan bug sesuai ketentuan paket setelah peluncuran. Pemeliharaan lanjutan atau penambahan fitur di luar scope awal akan dihitung terpisah secara transparan.</p>
            </div>

            <div class="space-y-3">
                <h2 class="font-display text-xl font-bold text-zinc-950">6. Batasan Tanggung Jawab</h2>
                <p>{{ setting('site_name', 'Andrew.DevLog') }} tidak bertanggung jawab atas gangguan dari penyedia server pihak ketiga, perubahan algoritma mesin pencari, atau modifikasi kode yang dilakukan pihak luar setelah serah terima penuh.</p>
            </div>

            <div class="pt-6 border-t border-zinc-200 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-zinc-950">Ada pertanyaan?</h2>
                    <p class="text-xs text-zinc-500">Hubungi kami untuk klarifikasi sebelum memulai proyek.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin menanyakan mengenai Syarat & Ketentuan.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                        <x-brand-icon name="whatsapp" class="w-4 h-4" />
                        <span>Chat WhatsApp</span>
                    </a>
                    <a href="mailto:{{ site_email() }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-xs font-semibold transition-colors">
                        <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                        <span>Kirim Email</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
