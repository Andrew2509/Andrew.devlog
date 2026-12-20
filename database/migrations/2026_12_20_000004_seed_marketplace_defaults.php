<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seed baseline affiliate settings, Hostinger catalog-aligned hosting package skeletons
     * (without inventing unverified prices — live prices sync from Hostinger Billing Catalog API),
     * Andrew.DevLog's own digital services, and default SEO page metadata.
     */
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('affiliate_settings') && !DB::table('affiliate_settings')->where('provider', 'hostinger')->exists()) {
            DB::table('affiliate_settings')->insert([
                'provider' => 'hostinger',
                'affiliate_id' => null,
                'referral_url' => null,
                'default_campaign' => 'marketplace-main',
                'disclosure_text' => 'Beberapa tautan pada halaman ini merupakan tautan afiliasi. Jika Anda melakukan pembelian produk domain atau hosting melalui tautan tersebut, Andrew.DevLog dapat menerima komisi dari Hostinger tanpa biaya tambahan bagi Anda. Seluruh pembayaran dan aktivasi produk Hostinger diselesaikan langsung di platform resmi Hostinger.',
                'utm_source' => 'andrewdevlog',
                'utm_medium' => 'affiliate',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('affiliate_campaigns') && !DB::table('affiliate_campaigns')->where('code', 'marketplace-main')->exists()) {
            DB::table('affiliate_campaigns')->insert([
                'name' => 'Marketplace Domain & Hosting Utama',
                'slug' => 'marketplace-domain-hosting-utama',
                'code' => 'marketplace-main',
                'description' => 'Kampanye rujukan utama dari halaman /domain-hosting, /hosting, dan /domain-checker.',
                'landing_page' => '/domain-hosting',
                'cta_text' => 'Pilih Paket di Hostinger',
                'promo_text' => 'Cek harga promo terbaru langsung di Hostinger',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Seed Hostinger catalog-mapped hosting packages (exact catalog_item_id from Hostinger API v10.1.3).
        // Prices start NULL until synced live from Hostinger Catalog API or configured by admin.
        if (Schema::hasTable('hosting_packages')) {
            $packages = [
                [
                    'catalog_item_id' => 'hostingercoid-hosting-starter',
                    'name' => 'Single Web Hosting',
                    'slug' => 'single-web-hosting',
                    'category' => 'shared',
                    'tagline' => 'Pilihan hemat untuk memulai 1 website personal atau landing page pertama.',
                    'description' => 'Paket Shared Hosting dasar dari Hostinger untuk website sederhana, portofolio pribadi, atau landing page awal. Harga aktual mengikuti katalog resmi Hostinger API.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis (Sesuai Paket Hostinger)',
                    'use_case_summary' => 'Cocok untuk blog pemula, portofolio pribadi, dan landing page 1 domain.',
                    'recommended_for' => json_encode(['portfolio', 'blog', 'landing-page']),
                    'features' => json_encode([
                        'Panel kontrol hPanel yang mudah digunakan',
                        'Dukungan WordPress & PHP modern',
                        'SSL Gratis & proteksi keamanan dasar',
                        'Spesifikasi lengkap mengikuti halaman resmi Hostinger',
                    ]),
                    'is_featured' => false,
                    'is_recommended' => false,
                    'sort_order' => 1,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-hosting-premium',
                    'name' => 'Premium Web Hosting',
                    'slug' => 'premium-web-hosting',
                    'category' => 'shared',
                    'tagline' => 'Paket paling populer untuk UMKM, company profile, dan multi-website.',
                    'description' => 'Paket Shared & WordPress Hosting favorit untuk website bisnis, profil perusahaan, website sekolah, dan portofolio multi-proyek.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis Unlimited',
                    'backup_info' => 'Backup Mingguan (Sesuai Paket Hostinger)',
                    'use_case_summary' => 'Ideal untuk UMKM, website company profile, sekolah, gereja, dan blog berkembang.',
                    'recommended_for' => json_encode(['company-profile', 'portfolio', 'blog', 'sekolah', 'gereja']),
                    'features' => json_encode([
                        'Mendukung banyak website dalam satu akun hosting',
                        'Optimasi LiteSpeed & manajemen WordPress',
                        'Email bisnis & SSL Gratis',
                        'Backup berkala & migrasi website',
                    ]),
                    'is_featured' => true,
                    'is_recommended' => true,
                    'sort_order' => 2,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-hosting-unlimited',
                    'name' => 'Business Web Hosting',
                    'slug' => 'business-web-hosting',
                    'category' => 'business',
                    'tagline' => 'Performa lebih tinggi dengan NVMe & backup harian untuk toko online dan bisnis aktif.',
                    'description' => 'Paket Business / Unlimited Web Hosting dari Hostinger yang dirancang untuk website bisnis bertumbuh, WooCommerce / toko online, dan trafik menengah.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis Unlimited',
                    'backup_info' => 'Backup Harian (Sesuai Paket Hostinger)',
                    'use_case_summary' => 'Direkomendasikan untuk toko online UMKM, portal organisasi, dan website bisnis trafik menengah.',
                    'recommended_for' => json_encode(['toko-online', 'company-profile', 'berita', 'sekolah']),
                    'features' => json_encode([
                        'Penyimpanan NVMe cepat untuk loading website optimal',
                        'Backup harian & CDN bawaan (sesuai paket resmi)',
                        'Cocok untuk WooCommerce dan katalog ratusan produk',
                        'Staging & manajemen WordPress terkelola',
                    ]),
                    'is_featured' => true,
                    'is_recommended' => true,
                    'sort_order' => 3,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-hosting-premium',
                    'name' => 'Managed WordPress Hosting',
                    'slug' => 'managed-wordpress-hosting',
                    'category' => 'wordpress',
                    'tagline' => 'Lingkungan teroptimasi khusus WordPress & WooCommerce dengan LiteSpeed Cache.',
                    'description' => 'Rekomendasi paket WordPress terkelola Hostinger dengan instalasi 1-klik, pembaruan otomatis, dan akselerasi LiteSpeed.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis Unlimited',
                    'backup_info' => 'Backup Otomatis Berkala',
                    'use_case_summary' => 'Pilihan praktis bagi pengguna WordPress, blog editorial, profil lembaga, dan toko WooCommerce.',
                    'recommended_for' => json_encode(['blog', 'company-profile', 'toko-online', 'berita']),
                    'features' => json_encode([
                        'Instalasi WordPress 1-klik melalui hPanel',
                        'Akselerasi LiteSpeed Cache untuk WordPress',
                        'Pembaruan keamanan otomatis & WP-CLI',
                        'Dukungan penuh plugin WooCommerce & SEO',
                    ]),
                    'is_featured' => false,
                    'is_recommended' => false,
                    'sort_order' => 4,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-hosting-cloudeconomy',
                    'name' => 'Cloud Startup (Pro)',
                    'slug' => 'cloud-startup',
                    'category' => 'cloud',
                    'tagline' => 'Resource dedicated terkelola untuk toko online besar, portal berita, dan bisnis skala tinggi.',
                    'description' => 'Paket Cloud Hosting terkelola dari Hostinger yang menggabungkan kemudahan hPanel dengan kekuatan resource dedicated.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis + IP Dedicated',
                    'backup_info' => 'Backup Harian Otomatis',
                    'use_case_summary' => 'Sangat sesuai untuk toko online 500+ produk, website berita trafik tinggi, dan aplikasi Laravel bisnis.',
                    'recommended_for' => json_encode(['toko-online', 'berita', 'web-app', 'company-profile']),
                    'features' => json_encode([
                        'Resource cloud dedicated dengan stabilitas tinggi',
                        'Alamat IP Dedicated & CDN terintegrasi',
                        'Backup harian otomatis & dukungan prioritas',
                        'Siap untuk e-commerce besar dan aplikasi web aktif',
                    ]),
                    'is_featured' => true,
                    'is_recommended' => true,
                    'sort_order' => 5,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-hosting-cloudprofessional',
                    'name' => 'Cloud Professional (Pro Plus)',
                    'slug' => 'cloud-professional',
                    'category' => 'cloud',
                    'tagline' => 'Skalabilitas cloud ekstra untuk portal bertrafik tinggi dan multi-proyek agensi.',
                    'description' => 'Cloud Hosting kelas profesional Hostinger untuk proyek e-commerce skala besar, portal media, dan aplikasi produksi yang membutuhkan kapasitas tinggi.',
                    'billing_period_months' => 48,
                    'ssl_info' => 'SSL Gratis + IP Dedicated',
                    'backup_info' => 'Backup Harian Otomatis',
                    'use_case_summary' => 'Untuk e-commerce besar, portal berita ramai, dan beberapa proyek klien sekaligus.',
                    'recommended_for' => json_encode(['toko-online', 'berita', 'web-app']),
                    'features' => json_encode([
                        'Kapasitas CPU & RAM dedicated lebih tinggi',
                        'Isolasi resource penuh untuk performa konsisten',
                        'Backup harian & keamanan lanjutan',
                        'Dikelola mudah lewat hPanel tanpa sysadmin rumit',
                    ]),
                    'is_featured' => false,
                    'is_recommended' => false,
                    'sort_order' => 6,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-vps-kvm1',
                    'name' => 'VPS KVM 1',
                    'slug' => 'vps-kvm-1',
                    'category' => 'vps',
                    'tagline' => 'Virtual Private Server root access untuk developer, API backend, dan aplikasi custom.',
                    'description' => 'VPS KVM dengan akses root penuh, penyimpanan NVMe, dan fleksibilitas instalasi stack Docker, Laravel, Node.js, maupun database mandiri.',
                    'billing_period_months' => 24,
                    'cpu_info' => '1 vCPU',
                    'ram_info' => '4 GB RAM',
                    'storage' => '50 GB NVMe Disk',
                    'bandwidth' => '4 TB Bandwidth',
                    'ssl_info' => 'Dukungan SSL Mandiri / Let\'s Encrypt',
                    'backup_info' => 'Snapshot & Backup Mingguan',
                    'database_info' => 'Bebas (MySQL / PostgreSQL / Redis)',
                    'use_case_summary' => 'Cocok untuk API backend, bot, aplikasi web Laravel/Node.js, dan proyek developer.',
                    'recommended_for' => json_encode(['web-app', 'api']),
                    'features' => json_encode([
                        'Full Root SSH Access & virtualisasi KVM dedicated',
                        '1 vCPU, 4 GB RAM, 50 GB NVMe, 4 TB Bandwidth (Data API Hostinger)',
                        'Mendukung Docker, Ubuntu, Debian, Laravel, & Node.js',
                        'Firewall & snapshot panel Hostinger',
                    ]),
                    'is_featured' => false,
                    'is_recommended' => false,
                    'sort_order' => 7,
                ],
                [
                    'catalog_item_id' => 'hostingercoid-vps-kvm2',
                    'name' => 'VPS KVM 2',
                    'slug' => 'vps-kvm-2',
                    'category' => 'vps',
                    'tagline' => 'VPS KVM paling seimbang (2 vCPU, 8 GB RAM) untuk SaaS, ERP, dan aplikasi produksi.',
                    'description' => 'Paket VPS KVM 2 Hostinger dengan kapasitas 2 vCPU, 8 GB RAM, 100 GB NVMe, dan 8 TB bandwidth—ideal untuk aplikasi web produksi dan multi-service.',
                    'billing_period_months' => 24,
                    'cpu_info' => '2 vCPU',
                    'ram_info' => '8 GB RAM',
                    'storage' => '100 GB NVMe Disk',
                    'bandwidth' => '8 TB Bandwidth',
                    'ssl_info' => 'Dukungan SSL Mandiri / Let\'s Encrypt',
                    'backup_info' => 'Snapshot & Backup Berkala',
                    'database_info' => 'Bebas (MySQL / PostgreSQL / Redis)',
                    'use_case_summary' => 'Rekomendasi utama untuk aplikasi web custom, SaaS, ERP, dan server API produksi.',
                    'recommended_for' => json_encode(['web-app', 'toko-online', 'api']),
                    'features' => json_encode([
                        '2 vCPU, 8 GB RAM, 100 GB NVMe, 8 TB Bandwidth (Data API Hostinger)',
                        'Full Root SSH Access & Dedicated IPv4/IPv6',
                        'Ideal untuk Laravel, Next.js, Docker, & database produksi',
                        'Jaringan 300 Mbps dengan proteksi DDoS',
                    ]),
                    'is_featured' => true,
                    'is_recommended' => true,
                    'sort_order' => 8,
                ],
            ];

            foreach ($packages as $pkg) {
                if (!DB::table('hosting_packages')->where('slug', $pkg['slug'])->exists()) {
                    DB::table('hosting_packages')->insert(array_merge($pkg, [
                        'currency' => 'IDR',
                        'is_active' => true,
                        'pricing_source' => 'unavailable',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        // Seed Andrew.DevLog's own internal digital services (strictly separate from Hostinger affiliate products)
        if (Schema::hasTable('digital_services')) {
            $services = [
                [
                    'name' => 'Jasa Pembuatan Website Profesional',
                    'slug' => 'jasa-pembuatan-website',
                    'category' => 'website',
                    'short_description' => 'Pengembangan website bisnis, company profile, sekolah, atau toko online modern siap produksi.',
                    'description' => 'Layanan end-to-end pembuatan website profesional oleh tim Andrew.DevLog Studio — mulai dari riset struktur, desain UI/UX responsif, pengembangan kode bersih, hingga optimasi SEO dasar. Domain dan hosting dibeli terpisah langsung oleh klien melalui Hostinger.',
                    'price' => 1500000,
                    'price_label' => 'Mulai Rp1.500.000',
                    'estimated_days' => '7–14 Hari Kerja',
                    'deliverables' => json_encode(['Desain UI/UX Modern & Responsif', 'Integrasi WhatsApp & Form Kontak', 'Optimasi SEO On-Page Dasar', 'Deployment ke Hosting Klien', 'Garansi Perbaikan Bug 30 Hari']),
                    'requirements' => json_encode(['Domain & Hosting aktif (bisa dibeli via Hostinger)', 'Profil bisnis, logo, dan materi konten awal']),
                    'icon' => 'globe',
                    'is_featured' => true,
                    'sort_order' => 1,
                ],
                [
                    'name' => 'Instalasi & Setup WordPress Siap Pakai',
                    'slug' => 'instalasi-wordpress',
                    'category' => 'wordpress',
                    'short_description' => 'Instalasi WordPress bersih, konfigurasi tema, plugin esensial keamanan, SEO, dan cache.',
                    'description' => 'Kami membantu instalasi WordPress dari nol pada hosting Hostinger Anda lengkap dengan konfigurasi HTTPS/SSL, plugin cache LiteSpeed, keamanan dasar, dan struktur halaman awal.',
                    'price' => 350000,
                    'price_label' => 'Rp350.000',
                    'estimated_days' => '1–2 Hari Kerja',
                    'deliverables' => json_encode(['Instalasi WordPress Terbaru', 'Setup SSL HTTPS & Permalink SEO', 'Konfigurasi LiteSpeed Cache & Keamanan', 'Panduan Login & Kelola Konten']),
                    'requirements' => json_encode(['Akun Hosting & Domain aktif di Hostinger']),
                    'icon' => 'layout-template',
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                [
                    'name' => 'Konfigurasi Domain, DNS & Email Bisnis',
                    'slug' => 'konfigurasi-domain-dns',
                    'category' => 'domain-setup',
                    'short_description' => 'Pengaturan nameserver, DNS A/CNAME/MX/SPF/DKIM, SSL, dan email domain profesional.',
                    'description' => 'Bantuan teknis penyambungan domain baru ke hosting, server VPS, atau Cloudflare lengkap dengan verifikasi SSL dan pengaturan email bisnis agar pengiriman tidak masuk spam.',
                    'price' => 150000,
                    'price_label' => 'Rp150.000',
                    'estimated_days' => '1 Hari Kerja',
                    'deliverables' => json_encode(['Konfigurasi Nameserver & DNS Record', 'Aktivasi SSL / HTTPS Redirect', 'Setup Record SPF, DKIM, DMARC Email', 'Verifikasi Propagasi DNS']),
                    'requirements' => json_encode(['Akses DNS / Domain di Hostinger atau registrar klien']),
                    'icon' => 'shield-check',
                    'is_featured' => false,
                    'sort_order' => 3,
                ],
                [
                    'name' => 'Konfigurasi Hosting & Deployment Aplikasi',
                    'slug' => 'konfigurasi-hosting-deploy',
                    'category' => 'hosting-setup',
                    'short_description' => 'Setup server hosting/VPS, database MySQL, PHP/Node.js, dan deployment aplikasi Laravel/Web.',
                    'description' => 'Layanan konfigurasi lingkungan produksi di Shared Hosting, Cloud Hosting, atau VPS KVM Hostinger termasuk setup database, cron job, SSL, dan publikasi source code.',
                    'price' => 300000,
                    'price_label' => 'Rp300.000',
                    'estimated_days' => '1–2 Hari Kerja',
                    'deliverables' => json_encode(['Setup PHP/Node.js & Environment Produksi', 'Konfigurasi Database & Migrasi', 'Aktivasi HTTPS & Optimasi Cache', 'Uji Akses & Verifikasi Error Log']),
                    'requirements' => json_encode(['Source code aplikasi & akses hosting/VPS']),
                    'icon' => 'server',
                    'is_featured' => true,
                    'sort_order' => 4,
                ],
                [
                    'name' => 'Jasa Migrasi Website Zero-Downtime',
                    'slug' => 'migrasi-website',
                    'category' => 'migration',
                    'short_description' => 'Pemindahan file, database, dan DNS website lama ke hosting baru dengan aman.',
                    'description' => 'Migrasi menyeluruh website WordPress, Laravel, atau PHP dari hosting lama ke Hostinger dengan backup penuh sebelum pemindahan agar minim gangguan operasional.',
                    'price' => 400000,
                    'price_label' => 'Rp400.000',
                    'estimated_days' => '1–3 Hari Kerja',
                    'deliverables' => json_encode(['Backup Penuh File & Database', 'Transfer & Sinkronisasi ke Server Baru', 'Pengujian Fungsi & Tautan', 'Pengalihan DNS Terkontrol']),
                    'requirements' => json_encode(['Akses hosting lama dan hosting baru']),
                    'icon' => 'hard-drive-download',
                    'is_featured' => false,
                    'sort_order' => 5,
                ],
                [
                    'name' => 'Optimasi Kecepatan & Core Web Vitals',
                    'slug' => 'optimasi-kecepatan-website',
                    'category' => 'speed-optimization',
                    'short_description' => 'Audit Lighthouse, optimasi gambar WebP, caching, minifikasi CSS/JS, dan percepatan LCP/FCP.',
                    'description' => 'Percepatan performa website produksi untuk meningkatkan skor Google PageSpeed Insights, mempercepat loading mobile, dan memperkuat kualitas SEO teknis.',
                    'price' => 500000,
                    'price_label' => 'Rp500.000',
                    'estimated_days' => '2–4 Hari Kerja',
                    'deliverables' => json_encode(['Audit Lighthouse Sebelum & Sesudah', 'Konversi & Lazy Loading Aset Gambar', 'Optimasi Caching & Kompresi Server', 'Perbaikan Render-Blocking CSS/JS']),
                    'requirements' => json_encode(['URL website & akses source code/admin']),
                    'icon' => 'gauge',
                    'is_featured' => true,
                    'sort_order' => 6,
                ],
                [
                    'name' => 'Maintenance & Keamanan Website Bulanan',
                    'slug' => 'maintenance-website',
                    'category' => 'maintenance',
                    'short_description' => 'Backup rutin, update sistem/plugin, pemantauan uptime, dan perbaikan bug minor berkala.',
                    'description' => 'Layanan perawatan berkala agar website bisnis Anda selalu aman, cepat, dan ter-backup dengan baik tanpa perlu repot mengurus aspek teknis.',
                    'price' => 450000,
                    'price_label' => 'Rp450.000 / bulan',
                    'estimated_days' => 'Berjalan Bulanan',
                    'deliverables' => json_encode(['Backup Berkala File & Database', 'Pembaruan Keamanan & Dependensi', 'Monitoring Error & Uptime', 'Laporan Kesehatan Bulanan']),
                    'requirements' => json_encode(['Website aktif & akses admin/panel']),
                    'icon' => 'wrench',
                    'is_featured' => false,
                    'sort_order' => 7,
                ],
                [
                    'name' => 'Konsultasi Teknis & Arsitektur Website',
                    'slug' => 'konsultasi-teknis',
                    'category' => 'consultation',
                    'short_description' => 'Sesi konsultasi 1-on-1 untuk pemilihan domain, arsitektur hosting, stack teknologi, dan estimasi proyek.',
                    'description' => 'Diskusi terarah bersama engineer Andrew.DevLog untuk menentukan spesifikasi hosting, peta jalan pengembangan aplikasi, atau solusi bottleneck website Anda.',
                    'price' => 150000,
                    'price_label' => 'Rp150.000 / sesi',
                    'estimated_days' => 'Dijadwalkan 60 Menit',
                    'deliverables' => json_encode(['Sesi Diskusi Teknis 60 Menit', 'Rekomendasi Arsitektur & Paket Hosting', 'Ringkasan Action Plan Tertulis']),
                    'requirements' => json_encode(['Gambaran singkat kebutuhan proyek/website']),
                    'icon' => 'headphones',
                    'is_featured' => false,
                    'sort_order' => 8,
                ],
            ];

            foreach ($services as $svc) {
                if (!DB::table('digital_services')->where('slug', $svc['slug'])->exists()) {
                    DB::table('digital_services')->insert(array_merge($svc, [
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        // Seed default SEO management rows
        if (Schema::hasTable('seo_pages')) {
            $seoRows = [
                ['route_key' => 'marketplace', 'path' => '/domain-hosting', 'label' => 'Marketplace Domain & Hosting', 'meta_title' => 'Domain, Hosting & Jasa Website Terbaik | Andrew.DevLog', 'meta_description' => 'Temukan domain dan rekomendasi hosting Hostinger terbaik lengkap dengan perbandingan paket, AI rekomendasi hosting, dan jasa setup profesional oleh Andrew.DevLog.'],
                ['route_key' => 'hosting.index', 'path' => '/hosting', 'label' => 'Katalog Hosting Marketplace', 'meta_title' => 'Perbandingan Paket Hosting Hostinger (Shared, Cloud, VPS) | Andrew.DevLog', 'meta_description' => 'Bandingkan paket Shared Hosting, Cloud Hosting, VPS KVM, WordPress, dan Business Hosting dari Hostinger secara transparan di Andrew.DevLog.'],
                ['route_key' => 'hosting.shared', 'path' => '/hosting/shared', 'label' => 'Shared Hosting', 'meta_title' => 'Rekomendasi Shared Hosting Hemat & Cepat | Andrew.DevLog', 'meta_description' => 'Pelajari spesifikasi dan harga terbaru Shared Hosting Hostinger untuk blog, portofolio, dan website UMKM.'],
                ['route_key' => 'hosting.cloud', 'path' => '/hosting/cloud', 'label' => 'Cloud Hosting', 'meta_title' => 'Rekomendasi Cloud Hosting Dedicated Terkelola | Andrew.DevLog', 'meta_description' => 'Bandingkan paket Cloud Hosting Hostinger untuk toko online besar, portal berita, dan aplikasi bisnis trafik tinggi.'],
                ['route_key' => 'hosting.vps', 'path' => '/hosting/vps', 'label' => 'VPS Hosting', 'meta_title' => 'Rekomendasi VPS Hosting KVM NVMe Root Access | Andrew.DevLog', 'meta_description' => 'Cek spesifikasi CPU, RAM, NVMe, dan harga terbaru VPS KVM Hostinger untuk aplikasi Laravel, Node.js, dan Docker.'],
                ['route_key' => 'domain.index', 'path' => '/domain', 'label' => 'Domain Checker & Harga Domain', 'meta_title' => 'Domain Checker - Cek Harga dan Ketersediaan Domain | Andrew.DevLog', 'meta_description' => 'Cek ketersediaan dan harga domain resmi Hostinger (.com, .id, .co.id, .net, .org, dll) secara real-time di Andrew.DevLog.'],
                ['route_key' => 'domain.com', 'path' => '/domain/com', 'label' => 'Domain .COM', 'meta_title' => 'Cek & Harga Domain .COM Resmi Hostinger | Andrew.DevLog', 'meta_description' => 'Cek ketersediaan dan perbandingan harga registrasi, renewal, serta transfer domain .COM terbaru melalui Hostinger di Andrew.DevLog.'],
                ['route_key' => 'domain.id', 'path' => '/domain/id', 'label' => 'Domain .ID', 'meta_title' => 'Cek & Harga Domain .ID Indonesia Resmi Hostinger | Andrew.DevLog', 'meta_description' => 'Bangun kredibilitas brand Indonesia dengan domain .ID. Cek ketersediaan dan harga resmi Hostinger di Andrew.DevLog.'],
                ['route_key' => 'jasa.website', 'path' => '/jasa-website', 'label' => 'Jasa Website & Digital Services', 'meta_title' => 'Jasa Pembuatan Website, Setup Hosting & Optimasi | Andrew.DevLog', 'meta_description' => 'Pesan jasa pembuatan website, instalasi WordPress, konfigurasi domain/hosting, migrasi, dan optimasi kecepatan langsung bersama Andrew.DevLog Studio.'],
            ];

            foreach ($seoRows as $seo) {
                if (!DB::table('seo_pages')->where('route_key', $seo['route_key'])->exists()) {
                    DB::table('seo_pages')->insert(array_merge($seo, [
                        'robots' => 'index, follow',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive seed down; table removal handled by 000003 migration.
    }
};
