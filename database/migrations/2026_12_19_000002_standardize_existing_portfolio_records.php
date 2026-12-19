<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Non-destructively standardize categories, fix obvious title typos, separate Figma URLs,
     * and enrich the 5 audited existing studio projects when present in the database.
     * Preserves all existing IDs, slugs, images, and never deletes or duplicates records.
     */
    public function up(): void
    {
        if (!Schema::hasTable('portfolios')) {
            return;
        }

        $portfolios = DB::table('portfolios')->get();

        foreach ($portfolios as $row) {
            $haystack = mb_strtolower(trim((string) $row->title . ' ' . (string) $row->slug . ' ' . (string) $row->link));
            $updates = [];

            // 1. Website Portal Pendidikan Bina Citra Insani
            if (str_contains($haystack, 'bina citra') || str_contains($haystack, 'binacitrainsani')) {
                $updates = [
                    'title' => 'Website Portal Pendidikan Bina Citra Insani',
                    'category' => 'Web Development',
                    'short_description' => 'Portal informasi pendidikan terpusat untuk Yayasan Bina Citra Insani (KB, SD, dan SMP) yang memudahkan orang tua dan masyarakat mengakses profil sekolah, agenda, galeri, berita, serta info PPDB.',
                    'description' => 'Website Portal Pendidikan Bina Citra Insani dirancang sebagai pusat informasi digital resmi bagi Perkumpulan Bina Citra Insani yang menaungi jenjang KB/PAUD, SD, dan SMP. Website ini membantu orang tua siswa, calon wali murid, dan masyarakat memperoleh informasi sekolah secara terstruktur—mulai dari profil yayasan, sambutan pimpinan, visi-misi, daftar pendidik dan staf, fasilitas, ekstrakurikuler, agenda kegiatan, galeri foto dan video pembelajaran, berita terkini, hingga informasi PPDB dan donasi.',
                    'problem_description' => 'Informasi sekolah lintas jenjang (KB, SD, dan SMP) sebelumnya tersebar di berbagai kanal komunikasi sehingga orang tua dan calon siswa kesulitan menemukan profil sekolah, agenda terbaru, dokumentasi kegiatan, dan informasi PPDB dalam satu tempat yang rapi.',
                    'objectives' => 'Menghadirkan satu portal resmi sekolah yang informatif, terpercaya, responsif di perangkat seluler, serta memudahkan calon orang tua memahami profil pendidikan dan alur PPDB Bina Citra Insani.',
                    'solution_description' => 'Membangun website portal pendidikan dengan navigasi terstruktur per kelompok informasi (Profil, Informasi & Galeri, Berita & Artikel, PPDB, dan Donasi), tata letak bersih ramah pembaca, serta akses langsung ke kontak WhatsApp dan lokasi sekolah.',
                    'main_features' => json_encode([
                        'Halaman profil sekolah lengkap: Sambutan Ketua Perkumpulan, Visi & Misi, Pendidik/Staf, Fasilitas, dan Ekstrakurikuler',
                        'Pusat informasi kegiatan mencakup Agenda Acara Mendatang, Galeri Foto, dan Galeri Video Unggulan',
                        'Portal Berita & Artikel untuk pembaruan kegiatan sekolah lintas jenjang KB, SD, dan SMP',
                        'Halaman informasi Penerimaan Peserta Didik Baru (PPDB) dan halaman Donasi',
                        'Tampilan responsif untuk desktop dan smartphone dengan tautan cepat ke WhatsApp dan lokasi sekolah',
                    ], JSON_UNESCAPED_UNICODE),
                    'development_process' => json_encode([
                        ['step' => '01', 'title' => 'Pemetaan Struktur Informasi Sekolah', 'desc' => 'Menyusun arsitektur menu lintas jenjang KB, SD, dan SMP agar mudah dijelajahi orang tua.'],
                        ['step' => '02', 'title' => 'Perancangan Antarmuka & Hirarki Konten', 'desc' => 'Merancang tampilan ramah edukasi dengan fokus keterbacaan profil, galeri, dan berita.'],
                        ['step' => '03', 'title' => 'Implementasi Web & Responsivitas', 'desc' => 'Mengembangkan halaman dinamis, galeri dokumentasi, serta optimasi tampilan mobile.'],
                        ['step' => '04', 'title' => 'Publikasi & Verifikasi Domain Live', 'desc' => 'Peluncuran pada domain resmi binacitrainsani.com dan pengujian navigasi publik.'],
                    ], JSON_UNESCAPED_UNICODE),
                    'contribution' => 'Perancangan antarmuka (UI Design), pengembangan frontend dan integrasi halaman portal pendidikan responsif hingga peluncuran pada domain resmi.',
                    'technologies' => json_encode(['PHP', 'Laravel', 'HTML', 'CSS', 'JavaScript', 'MySQL'], JSON_UNESCAPED_UNICODE),
                    'project_status' => 'live',
                    'completion_date' => '2026',
                    'is_featured' => true,
                    'is_published' => true,
                    'display_order' => 1,
                    'seo_title' => 'Website Portal Pendidikan Bina Citra Insani — Studi Kasus Andrew.DevLog Studio',
                    'seo_description' => 'Studi kasus pengembangan portal website resmi Yayasan Pendidikan Bina Citra Insani (KB, SD, SMP) dengan profil sekolah, agenda, galeri, berita, dan informasi PPDB.',
                    'needs_review_note' => 'Mohon verifikasi daftar stack teknologi aktual yang digunakan di produksi dan unggah screenshot langsung tampilan desktop/mobile dari https://binacitrainsani.com untuk mengganti mockup sampul AI bila diinginkan.',
                ];
            }
            // 2. App City Courier
            elseif (str_contains($haystack, 'city corier') || str_contains($haystack, 'city courier')) {
                $updates = [
                    'title' => 'App City Courier',
                    'category' => 'Mobile Application',
                    'short_description' => 'Aplikasi mobile layanan pengiriman lintas platform berbasis Flutter dengan menu Pickup & Dropoff, pelacakan nomor resi, layanan pengiriman beragam, serta arsitektur kode modular.',
                    'description' => 'App City Courier adalah aplikasi mobile layanan pengiriman dan logistik yang dikembangkan menggunakan Flutter untuk mendukung pengalaman lintas platform. Pada tampilan utamanya, pengguna dapat langsung melacak nomor resi, memilih layanan Pickup atau Dropoff, mengakses berbagai kategori pengiriman (Reguler, Dokumen, Cargo, Ci-Food, dan Ci-Ride), memantau laporan serta riwayat pengiriman, hingga melihat informasi pendaftaran mitra kurir.',
                    'problem_description' => 'Pelanggan layanan kurir lokal membutuhkan satu aplikasi seluler yang ringkas untuk memesan penjemputan/pengantaran paket, mengecek nomor resi, dan melihat riwayat pengiriman secara praktis dari smartphone.',
                    'objectives' => 'Membangun aplikasi mobile Flutter berarsitektur bersih dan modular yang siap terintegrasi dengan backend REST API serta mendukung berbagai ukuran layar perangkat.',
                    'solution_description' => 'Mengimplementasikan aplikasi Flutter dengan pemisahan lapisan yang rapi (models, services, pages, utilities, dan widgets), modul autentikasi (email/kata sandi, Google Sign-In, verifikasi OTP, dan lupa kata sandi), penyimpanan lokal SharedPreferences, integrasi REST API, serta antarmuka utama yang intuitif untuk alur pelanggan.',
                    'main_features' => json_encode([
                        'Beranda pelanggan dengan kolom pencarian & pelacakan nomor resi',
                        'Opsi layanan Pickup dan Dropoff serta kategori pengiriman (Reguler, Dokumen, Cargo, Ci-Food, Ci-Ride)',
                        'Navigasi inti Home, Laporan, Riwayat transaksi, dan Profile pengguna',
                        'Modul autentikasi lengkap: Email/Password, Google Sign-In, verifikasi OTP, dan lupa kata sandi',
                        'Arsitektur Flutter modular (models, services, pages, utilities, widgets) dengan integrasi REST API & SharedPreferences',
                    ], JSON_UNESCAPED_UNICODE),
                    'development_process' => json_encode([
                        ['step' => '01', 'title' => 'Perancangan Arsitektur Flutter', 'desc' => 'Menyusun struktur folder modular terpisah antara model data, service API, utilitas, dan komponen UI.'],
                        ['step' => '02', 'title' => 'Implementasi Autentikasi & Sesi', 'desc' => 'Membangun alur masuk email/password, Google Sign-In, OTP, lupa kata sandi, dan penyimpanan lokal.'],
                        ['step' => '03', 'title' => 'Pengembangan Antarmuka Layanan Kurir', 'desc' => 'Mengimplementasikan layar beranda, lacak resi, pilihan Pickup/Dropoff, layanan pengiriman, dan riwayat.'],
                        ['step' => '04', 'title' => 'Integrasi REST API & Responsivitas', 'desc' => 'Menghubungkan endpoint API backend dan menyesuaikan breakpoint layar mobile/tablet.'],
                    ], JSON_UNESCAPED_UNICODE),
                    'contribution' => 'Pengembangan aplikasi mobile Flutter lintas platform, arsitektur clean-layer frontend, implementasi sistem autentikasi & desain responsif, serta integrasi komunikasi REST API.',
                    'technologies' => json_encode(['Flutter', 'Dart', 'REST API'], JSON_UNESCAPED_UNICODE),
                    'project_status' => 'completed',
                    'completion_date' => '2026',
                    'is_published' => true,
                    'display_order' => 2,
                    'seo_title' => 'App City Courier — Studi Kasus Aplikasi Mobile Flutter | Andrew.DevLog Studio',
                    'seo_description' => 'Pengembangan aplikasi mobile layanan pengiriman City Courier berbasis Flutter dengan arsitektur bersih, lacak resi, Pickup/Dropoff, dan integrasi REST API.',
                    'needs_review_note' => 'Belum memiliki tautan demo publik/store; unggah screenshot layar tambahan (estimasi ongkir, tracking, profil kurir) ke galeri dan konfirmasi apakah portal admin di neonflux.my.id merupakan bagian dari proyek ini.',
                ];
            }
            // 3. App OTW Mbengkel
            elseif (str_contains($haystack, 'mbengkel')) {
                $existingLink = trim((string) ($row->link ?? ''));
                $figmaUrl = str_contains($existingLink, 'figma.com') ? $existingLink : ($row->figma_url ?: null);
                $liveLink = str_contains($existingLink, 'figma.com') ? null : ($existingLink !== '' ? $existingLink : null);

                $updates = [
                    'title' => 'App OTW Mbengkel',
                    'category' => 'Mobile Application',
                    'link' => $liveLink,
                    'figma_url' => $figmaUrl,
                    'short_description' => 'Aplikasi mobile dan prototipe UI/UX layanan booking servis bengkel kendaraan yang memudahkan pemilik mobil mengambil antrean servis, memantau status antrean, dan menyimpan data kendaraan.',
                    'description' => 'App OTW Mbengkel adalah rancangan dan pengembangan aplikasi mobile layanan bengkel kendaraan yang dirancang untuk menyederhanakan proses pemesanan servis tanpa harus menunggu lama di lokasi. Melalui antarmuka yang bersih, pemilik kendaraan dapat langsung melakukan Booking Servis, memantau kartu Antrian Anda, mengelola informasi kendaraan pribadi (model, nomor polisi, dan warna mobil), serta melacak aktivitas servis dari satu aplikasi.',
                    'problem_description' => 'Pemilik kendaraan sering menghadapi ketidakpastian waktu tunggu di bengkel dan kesulitan mencatat riwayat maupun jadwal servis rutin kendaraan secara teratur.',
                    'objectives' => 'Merancang pengalaman pengguna (UI/UX) dan antarmuka aplikasi mobile bengkel yang praktis agar pengguna dapat memesan slot servis, melihat antrean berjalan, dan mengakses profil kendaraan dalam beberapa ketukan.',
                    'solution_description' => 'Menyusun alur pengguna interaktif di Figma dan rancangan aplikasi mobile dengan layar beranda berfokus pada aksi utama: kartu Booking Servis, pemantauan Antrian Anda, ringkasan data Mobil Anda (model, nomor polisi, warna), serta navigasi bawah Home, Aktivitas, Kendaraan, dan Profile.',
                    'main_features' => json_encode([
                        'Alur Booking Servis kendaraan secara langsung dari layar beranda',
                        'Kartu pemantauan status Antrian Anda secara ringkas dan mudah dibaca',
                        'Manajemen data kendaraan pribadi (Model, Nomor Polisi, Warna, dan detail kendaraan)',
                        'Navigasi inti Home, Aktivitas servis, Daftar Kendaraan, tombol aksi servis cepat, dan Profile',
                        'Prototipe UI/UX interaktif di Figma untuk validasi alur pengguna Android & iOS',
                    ], JSON_UNESCAPED_UNICODE),
                    'development_process' => json_encode([
                        ['step' => '01', 'title' => 'Riset Alur Pelanggan Bengkel', 'desc' => 'Memetakan perjalanan pengguna mulai dari pemilihan kendaraan, booking servis, hingga cek nomor antrean.'],
                        ['step' => '02', 'title' => 'UI/UX Design & Prototipe Figma', 'desc' => 'Merancang sistem antarmuka mobile modern beserta prototipe klik interaktif di Figma.'],
                        ['step' => '03', 'title' => 'Implementasi Antarmuka Mobile', 'desc' => 'Menerjemahkan komponen desain menjadi tampilan aplikasi lintas platform Android & iOS.'],
                    ], JSON_UNESCAPED_UNICODE),
                    'contribution' => 'Perancangan UI/UX lengkap, pembuatan prototipe interaktif Figma, dan implementasi antarmuka aplikasi mobile OTW Mbengkel.',
                    'technologies' => json_encode(['Figma', 'Flutter', 'Dart'], JSON_UNESCAPED_UNICODE),
                    'project_status' => 'prototype',
                    'completion_date' => '2026',
                    'is_published' => true,
                    'display_order' => 3,
                    'seo_title' => 'App OTW Mbengkel — Aplikasi Booking Servis & UI/UX | Andrew.DevLog Studio',
                    'seo_description' => 'Studi kasus desain UI/UX Figma dan aplikasi mobile OTW Mbengkel untuk booking servis kendaraan, pemantauan antrean bengkel, dan pengelolaan data mobil.',
                    'needs_review_note' => 'Deskripsi sebelumnya terduplikasi dari City Courier dan kini sudah ditulis ulang khusus OTW Mbengkel. Mohon konfirmasi status integrasi backend/API serta unggah screenshot layar booking & aktivitas tambahan ke galeri.',
                ];
            }
            // 4. Web Top-Up Game (Neonflux)
            elseif (str_contains($haystack, 'neonflux') || str_contains($haystack, 'top-up game')) {
                $updates = [
                    'title' => 'Web Top-Up Game (Neonflux)',
                    'category' => 'Web Development',
                    'short_description' => 'Aplikasi web katalog dan pemesanan top-up game dengan antarmuka bertema gelap futuristik, daftar game populer, fitur cek transaksi, kalkulator game, serta desain responsif desktop dan mobile.',
                    'description' => 'Web Top-Up Game (Neonflux) adalah platform website layanan top-up voucher dan item game yang dirancang dengan identitas visual gelap futuristik agar akrab bagi komunitas gamer. Website ini menyediakan katalog game populer, navigasi pemesanan top-up, halaman Cek Transaksi, fitur Kalkulator pendukung game, akses akun pengguna, serta tata letak responsif yang nyaman diakses melalui desktop maupun smartphone.',
                    'problem_description' => 'Pengguna layanan top-up game menginginkan halaman katalog dan alur pemesanan yang cepat dipahami di layar ponsel, dengan pemisahan menu yang jelas antara pemilihan game, pengecekan status transaksi, dan alat bantu kalkulator.',
                    'objectives' => 'Membangun antarmuka website top-up game yang modern, responsif, mudah dinavigasi, dan mendukung pengelolaan katalog produk secara terstruktur.',
                    'solution_description' => 'Merancang UI/UX bertema cyber-dark dan mengembangkan antarmuka web responsif dengan menu utama (Top-Up, Games, Cek Transaksi, Kalkulator, Masuk), banner sorotan promo, serta grid katalog game populer yang rapi di desktop dan mobile.',
                    'main_features' => json_encode([
                        'Katalog game populer dan halaman pemilihan layanan top-up terstruktur',
                        'Menu Cek Transaksi untuk memudahkan pengguna memantau status pesanan',
                        'Fitur Kalkulator pendukung kebutuhan pemain game',
                        'Banner sorotan promosi dan navigasi autentikasi pengguna',
                        'Desain UI bertema gelap futuristik yang responsif untuk desktop dan perangkat mobile',
                    ], JSON_UNESCAPED_UNICODE),
                    'development_process' => json_encode([
                        ['step' => '01', 'title' => 'Perancangan Identitas Visual & UI/UX', 'desc' => 'Menyusun tema warna gelap dengan aksen cyan/neon serta tata letak kartu game yang mudah dipindai.'],
                        ['step' => '02', 'title' => 'Pengembangan Katalog & Alur Pemesanan', 'desc' => 'Membangun struktur halaman katalog game, menu cek transaksi, dan kalkulator.'],
                        ['step' => '03', 'title' => 'Optimasi Responsif Desktop & Mobile', 'desc' => 'Menyesuaikan tampilan banner, grid kartu, dan navigasi agar nyaman di smartphone.'],
                    ], JSON_UNESCAPED_UNICODE),
                    'contribution' => 'Perancangan UI/UX dan pengembangan antarmuka web responsif platform top-up game Neonflux.',
                    'technologies' => json_encode(['Laravel', 'PHP', 'HTML', 'CSS', 'JavaScript', 'MySQL'], JSON_UNESCAPED_UNICODE),
                    'project_status' => 'completed',
                    'completion_date' => '2026',
                    'is_published' => true,
                    'display_order' => 4,
                    'seo_title' => 'Web Top-Up Game (Neonflux) — Studi Kasus Web Development | Andrew.DevLog Studio',
                    'seo_description' => 'Studi kasus perancangan UI/UX dan pengembangan website katalog top-up game Neonflux dengan fitur cek transaksi, kalkulator, dan tampilan responsif.',
                    'needs_review_note' => 'PERLU TINJAUAN ADMIN: URL https://neonflux.my.id saat ini mengarah ke halaman login Admin CityCourier, bukan web Neonflux. Mohon perbarui Live URL, konfirmasi detail metode pembayaran/backend aktual, dan unggah screenshot langsung halaman order/checkout.',
                ];
            }
            // 5. API WhatsApp Orbit
            elseif (str_contains($haystack, 'orbit') || str_contains($haystack, 'whatsapp')) {
                $updates = [
                    'title' => 'API WhatsApp Orbit',
                    'category' => 'API & Integration',
                    'short_description' => 'Solusi portal dan layanan integrasi WhatsApp API untuk UKM dan developer yang membutuhkan otomasi notifikasi aplikasi secara praktis lengkap dengan halaman dokumentasi.',
                    'description' => 'API WhatsApp Orbit dirancang sebagai platform integrasi WhatsApp API yang ditujukan bagi pelaku UKM dan pengembang aplikasi untuk mengotomatiskan pengiriman pesan maupun notifikasi sistem dari aplikasi mereka. Portal webnya menyajikan informasi paket layanan, panduan alur integrasi, serta akses dokumentasi agar pengembang dapat memahami proses implementasi dengan lebih cepat.',
                    'problem_description' => 'Banyak UKM dan pengembang skala kecil-menengah kesulitan mengintegrasikan notifikasi WhatsApp otomatis ke aplikasi internal maupun toko online mereka karena proses teknis integrasi yang belum terstruktur.',
                    'objectives' => 'Menyediakan solusi antarmuka portal dan dokumentasi integrasi WhatsApp API yang jelas, mudah dipahami developer, serta transparan dalam menampilkan opsi paket penggunaan.',
                    'solution_description' => 'Membangun website portal layanan dan presentasi dokumentasi Orbit WhatsApp API dengan penjabaran fitur integrasi, paket berlangganan, serta alur onboarding bagi developer dan pemilik bisnis.',
                    'main_features' => json_encode([
                        'Portal landing layanan integrasi WhatsApp API khusus UKM dan developer',
                        'Penyajian konsep otomasi notifikasi pesan untuk aplikasi bisnis',
                        'Halaman informasi paket layanan dan tombol onboarding cepat',
                        'Akses panduan dan dokumentasi integrasi API bagi pengembang',
                        'Tampilan web modern dan responsif untuk presentasi produk SaaS/API',
                    ], JSON_UNESCAPED_UNICODE),
                    'development_process' => json_encode([
                        ['step' => '01', 'title' => 'Perancangan Konsep Produk & Alur Integrasi', 'desc' => 'Merumuskan struktur informasi layanan API agar mudah dipahami oleh UKM maupun developer.'],
                        ['step' => '02', 'title' => 'Desain Antarmuka Portal & Dokumentasi', 'desc' => 'Merancang landing page SaaS bersih, tabel paket, serta navigasi dokumentasi.'],
                        ['step' => '03', 'title' => 'Implementasi Web & Persiapan Deployment', 'desc' => 'Mengembangkan halaman portal layanan dan menyiapkan struktur integrasi API.'],
                    ], JSON_UNESCAPED_UNICODE),
                    'contribution' => 'Perancangan konsep antarmuka portal SaaS dan pengembangan website layanan integrasi API WhatsApp Orbit.',
                    'technologies' => json_encode(['REST API', 'PHP', 'Laravel', 'JavaScript', 'HTML', 'CSS'], JSON_UNESCAPED_UNICODE),
                    'project_status' => 'archived',
                    'completion_date' => '2026',
                    'is_published' => true,
                    'display_order' => 5,
                    'seo_title' => 'API WhatsApp Orbit — Solusi Integrasi WhatsApp API | Andrew.DevLog Studio',
                    'seo_description' => 'Studi kasus pengembangan portal dan solusi integrasi API WhatsApp Orbit untuk otomasi notifikasi aplikasi UKM dan developer.',
                    'needs_review_note' => 'PERLU TINJAUAN ADMIN: Domain http://orbitwaapi.site saat ini berstatus Parked Domain di Hostinger dan gambar sampul memiliki watermark DreaminaAI. Mohon perbarui URL live/dokumentasi aktual, detail teknis endpoint/autentikasi yang terverifikasi, serta unggah screenshot asli dashboard/API.',
                ];
            } else {
                // Standardize any other existing project's category label cleanly without touching its content
                $normalizedCat = self::normalizeCategory((string) $row->category);
                if ($normalizedCat !== (string) $row->category) {
                    $updates['category'] = $normalizedCat;
                }
            }

            if (!empty($updates)) {
                // Never overwrite fields that an admin already populated with custom case-study content
                if (!empty($row->short_description)) {
                    unset($updates['short_description']);
                }
                if (!empty($row->problem_description)) {
                    unset($updates['problem_description']);
                }
                if (!empty($row->solution_description)) {
                    unset($updates['solution_description']);
                }
                if (!empty($row->technologies)) {
                    unset($updates['technologies']);
                }

                $updates['updated_at'] = now();
                DB::table('portfolios')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Data enrichment migration is non-destructive; intentionally no rollback deletion of portfolio rows.
    }

    private static function normalizeCategory(string $raw): string
    {
        $lower = mb_strtolower(trim($raw));

        return match (true) {
            str_contains($lower, 'api') || str_contains($lower, 'integrasi') || str_contains($lower, 'integration') => 'API & Integration',
            str_contains($lower, 'dashboard') || str_contains($lower, 'business') || str_contains($lower, 'sistem') || str_contains($lower, 'erp') || str_contains($lower, 'saas') => 'Dashboard & Business Systems',
            str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'ios') || str_contains($lower, 'flutter') => 'Mobile Application',
            str_contains($lower, 'ui/ux') || str_contains($lower, 'ux design') || str_contains($lower, 'ui design') && !str_contains($lower, 'web') => 'UI/UX Design',
            str_contains($lower, 'web') || str_contains($lower, 'website') || str_contains($lower, 'commerce') || str_contains($lower, 'landing') => 'Web Development',
            default => trim($raw) !== '' ? trim($raw) : 'Web Development',
        };
    }
};
