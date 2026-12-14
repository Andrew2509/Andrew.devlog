<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function seedProductionLikeCatalog(): array
    {
        $pembuatan = ServiceCategory::create([
            'name' => 'Pembuatan Website',
            'slug' => 'pembuatan-website',
            'icon' => 'fas fa-globe',
            'order' => 1,
        ]);

        $landing = ServiceCategory::create([
            'parent_id' => $pembuatan->id,
            'name' => 'Web Landing Page',
            'slug' => 'web-landing-page',
            'order' => 1,
        ]);

        $compro = ServiceCategory::create([
            'parent_id' => $pembuatan->id,
            'name' => 'Web Company Profile',
            'slug' => 'web-company-profile',
            'order' => 2,
        ]);

        $redesign = ServiceCategory::create([
            'name' => 'Redesign Website',
            'slug' => 'redesign-website',
            'icon' => 'fas fa-paint-brush',
            'order' => 2,
        ]);

        // Deliberate legacy typo slug & name from production to test standardization + alias resolution
        $perbaikan = ServiceCategory::create([
            'name' => 'Perbaikan Webiste',
            'slug' => 'perbaikan-webiste',
            'icon' => 'fas fa-tools',
            'order' => 3,
        ]);

        $maintenance = ServiceCategory::create([
            'name' => 'Maintenance Website',
            'slug' => 'maintenance-website',
            'icon' => 'fas fa-shield-alt',
            'order' => 4,
        ]);

        $skripsi = ServiceCategory::create([
            'name' => 'Jasa Skripsi/Makalah',
            'slug' => 'jasa-skripsimakalah',
            'icon' => 'fas fa-graduation-cap',
            'order' => 5,
        ]);

        Price::create([
            'service_category_id' => $landing->id,
            'service_name' => 'Landing Page',
            'subtitle' => 'Full scale digital solutions',
            'price' => 990000,
            'features' => [
                'Belum termasuk harga Domain',
                'Gratis Domain .com',
                'Pengerjaan 7 - 14 Hari',
                'Dibantu Pembuatan 1 Halaman',
                'Halaman Tambahan Rp 150.000 / Halaman',
                'Tanpa Akses Admin Panel',
                '-',
            ],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $landing->id,
            'service_name' => 'Landing Page Panel',
            'price' => 1400000,
            'is_popular' => true,
            'features' => [
                'Pengerjaan 7 - 14 Hari',
                'Full Akses Admin Panel',
                'Menggunakan Framework PHP Laravel',
                'Dibantu Pembuatan 1 Halaman',
                'Halaman Tambahan Rp 150.000 / Halaman',
                'Belum termasuk harga Domain',
            ],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 2,
        ]);

        Price::create([
            'service_category_id' => $compro->id,
            'service_name' => 'Custom Statis',
            'price' => 1000000,
            'features' => [
                'Garansi 1 Bulan',
                'Belum Termasuk Hosting/VPS',
                'Design UIUX by Figma',
                'Wireframing & Prototype',
                'Tanpa Content Management System',
                '-',
                'Harga untuk 1 Halaman',
                'Penambahan Rp 200.000 / Halaman',
            ],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 3,
        ]);

        Price::create([
            'service_category_id' => $redesign->id,
            'service_name' => 'Custom Statis',
            'price' => 2500000,
            'features' => ['Garansi 1 Bulan', 'Belum Termasuk Hosting/VPS', 'Design UIUX by Figma', 'Harga untuk 1 Halaman', 'Penambahan Rp 800.000 / Halaman'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $redesign->id,
            'service_name' => 'Custom Dinamis (with Figma)',
            'price' => 15000000,
            'is_popular' => true,
            'features' => ['Garansi 1 Bulan', 'Belum Termasuk Hosting/VPS', 'Design UIUX with Figma', 'Content Management System', 'Harga untuk 5 Halaman', 'Penambahan 1,5jt per Halaman'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 2,
        ]);

        Price::create([
            'service_category_id' => $perbaikan->id,
            'service_name' => 'Perbaikan Website HTML',
            'price' => 250000,
            'features' => ['Garansi 1 Bulan', 'Perbaikan Website Tidak Bisa di Akses', 'Perbaikan Error 404', 'Perbaikan Error 500', '-', 'Khusus HTML'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $perbaikan->id,
            'service_name' => 'Perbaikan PHP/CI/Laravel/React/JS',
            'price' => 599998,
            'is_popular' => true,
            'features' => ['Garansi 1 Bulan', 'Perbaikan Website Tidak Bisa di Akses', 'Perbaikan Critical Error', 'Perbaikan Error Handling', 'Khusus PHP/CI/Laravel/React/JS'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 2,
        ]);

        Price::create([
            'service_category_id' => $maintenance->id,
            'service_name' => 'Custom Newbie',
            'price' => 600000,
            'features' => ['Pengecekan Hosting', 'Perawatan Website / Sistem', 'Backup Data per 1 Bulan', 'Tidak Dapat Artikel SEO', 'Update Produk Maks 10 Produk'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $maintenance->id,
            'service_name' => 'Advanced',
            'price' => 3799999,
            'is_popular' => true,
            'features' => ['Monitoring Hosting/Server/VPS', 'Backup Data per 1 Bulan', 'Unlimited Update Konten', 'Bisa Bayar Bulanan', 'Minimum Kontrak 1 Tahun'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'order' => 2,
        ]);

        return compact('pembuatan', 'landing', 'compro', 'redesign', 'perbaikan', 'maintenance', 'skripsi');
    }

    public function test_main_pricing_page_renders_all_required_sections_verified_prices_and_standardized_spelling(): void
    {
        $this->seedProductionLikeCatalog();

        $res = $this->get(route('harga'));

        $res->assertOk()
            ->assertSee('Investasi Digital yang Tepat untuk')
            ->assertSee('Lihat Paket Harga')
            ->assertSee('Konsultasi Gratis')
            ->assertSee('Pembuatan Website')
            ->assertSee('Redesign Website')
            ->assertSee('Perbaikan Website')
            ->assertDontSee('Perbaikan Webiste')
            ->assertSee('Maintenance Website')
            ->assertSee('Jasa Skripsi/Makalah')
            ->assertSee('Rp 990.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 600.000')
            ->assertSeeText('Butuh Solusi yang Lebih Spesifik?')
            ->assertSee('Banner%20Teknologi%20Biru%20dengan%20Pria%20Bersuit.png', false)
            ->assertSee('Konsultasi kebutuhan')
            ->assertSee('Analisis dan penawaran')
            ->assertSee('Pengembangan dan review')
            ->assertSee('Serah terima proyek')
            ->assertSee('Sudah Menemukan Layanan yang Anda Butuhkan?')
            ->assertSee('application/ld+json', false)
            ->assertSee('FAQPage', false);
    }

    public function test_all_five_category_detail_routes_and_spelling_alias_render_unique_content_and_comparison(): void
    {
        $this->seedProductionLikeCatalog();

        // 1. Pembuatan Website (parent aggregates children + comparison table + cleaned features)
        $this->get('/harga/pembuatan-website')
            ->assertOk()
            ->assertSee('Pembuatan Website')
            ->assertSee('Rp 990.000')
            ->assertSee('Rp 1.400.000')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Desain UI/UX by Figma')
            ->assertSee('Bandingkan spesifikasi setiap paket Pembuatan Website')
            ->assertSee('Catatan / Belum Termasuk')
            ->assertDontSee('Full scale digital solutions');

        // 2. Redesign Website (distinguishes Redesign vs Rebuild + standardizes 1,5jt -> Rp 1.500.000)
        $this->get('/harga/redesign-website')
            ->assertOk()
            ->assertSee('Perbedaan Redesign Website vs Membangun dari Nol')
            ->assertSee('Rp 2.500.000')
            ->assertSee('Rp 15.000.000')
            ->assertSee('Rp 1.500.000 per Halaman')
            ->assertSee('Bandingkan spesifikasi setiap paket Redesign Website');

        // 3. Perbaikan Website works on BOTH legacy typo slug (/harga/perbaikan-webiste) AND clean slug (/harga/perbaikan-website)
        foreach (['/harga/perbaikan-webiste', '/harga/perbaikan-website'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Perbaikan Website')
                ->assertDontSee('Perbaikan Webiste')
                ->assertSee('9 Kategori Kendala Website yang Kami Tangani')
                ->assertSee('White Screen / Blank Page')
                ->assertSee('Error HTTP 401 / 404 / 500 / 503')
                ->assertSee('Rp 250.000')
                ->assertSee('Rp 599.998')
                ->assertSee('Tidak Bisa Diakses');
        }

        // 4. Maintenance Website defines "Unlimited" fairly & shows clear operating hours
        $this->get('/harga/maintenance-website')
            ->assertOk()
            ->assertSee('Perawatan Berkala vs Perawatan Sekali Jalan')
            ->assertSee('Kejelasan Operasional Kontrak')
            ->assertSee('Rp 600.000')
            ->assertSee('Rp 3.799.999')
            ->assertSee('Senin–Jumat');

        // 5. Jasa Skripsi/Makalah presents ethical academic assistance & transparent consultation CTA when no fixed prices
        $this->get('/harga/jasa-skripsimakalah')
            ->assertOk()
            ->assertSee('Komitmen Integritas Akademik')
            ->assertSee('Bimbingan &amp; Tutoring Pemrograman', false)
            ->assertSee('Hubungi kami untuk konsultasi dan estimasi biaya.');
    }

    public function test_admin_pricing_and_category_enhanced_fields_validation_and_hygiene_audit(): void
    {
        $cats = $this->seedProductionLikeCatalog();
        $admin = User::factory()->create([
            'name' => 'Admin Studio',
            'email' => 'pricing-admin@andrewdevlog.test',
            'password' => bcrypt('secret123'),
        ]);

        // Index shows hygiene warning for seeded contradictory domain / dash-only features
        $this->actingAs($admin)->get(route('admin.pricing.index'))
            ->assertOk()
            ->assertSee('Audit Kualitas Data Paket')
            ->assertSee('Konflik fitur domain');

        // Validation blocks published package containing only "-" dash placeholder
        $this->actingAs($admin)->post(route('admin.pricing.store'), [
            'service_category_id' => $cats['landing']->id,
            'service_name' => 'Paket Kosong',
            'price' => 500000,
            'features' => "-\n---",
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => '1',
        ])->assertSessionHasErrors('features');

        // Creating package with full enhanced metadata persists cleanly
        $this->actingAs($admin)->post(route('admin.pricing.store'), [
            'service_category_id' => $cats['landing']->id,
            'service_name' => 'Landing Page Growth',
            'short_description' => 'Dirancang untuk konversi iklan bisnis.',
            'price' => 1750000,
            'price_type' => 'fixed',
            'billing_cycle' => 'one_time',
            'badge' => 'Terbaru',
            'estimated_timeline' => '7 Hari Kerja',
            'warranty_info' => 'Garansi 1 Bulan',
            'features' => "Desain responsif mobile-first\nIntegrasi WhatsApp CTA\n-",
            'exclusions' => "Belum termasuk biaya iklan\nBelum termasuk Domain",
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'order' => 5,
            'is_visible_pricing' => '1',
        ])->assertRedirect(route('admin.pricing.index'));

        $created = Price::where('service_name', 'Landing Page Growth')->firstOrFail();
        $this->assertSame('fixed', $created->price_type);
        $this->assertSame('one_time', $created->billing_cycle);
        $this->assertSame('7 Hari Kerja', $created->estimated_timeline);
        $this->assertSame(['Desain responsif mobile-first', 'Integrasi WhatsApp CTA'], $created->features);
        $this->assertSame(['Belum termasuk biaya iklan', 'Belum termasuk Domain'], $created->exclusions);

        // Category SEO, add-ons, FAQs & active toggle persist via Admin Category update
        $this->actingAs($admin)->put(route('admin.service_categories.update', $cats['skripsi']), [
            'name' => 'Jasa Skripsi/Makalah',
            'slug' => 'jasa-skripsimakalah',
            'order' => 5,
            'is_active' => '1',
            'seo_title' => 'Bimbingan Teknis Skripsi & Makalah — Andrew.DevLog Studio',
            'seo_description' => 'Konsultasi pemrograman dan review dokumen etis.',
            'addons_text' => "Sesi Simulasi Sidang | Latihan tanya jawab teknis | Hubungi untuk estimasi",
            'faqs_text' => "Apakah ada sesi penjelasan kode? | Ya, seluruh kode dijelaskan bersama.",
        ])->assertRedirect(route('admin.service_categories.index'));

        $cats['skripsi']->refresh();
        $this->assertSame('Bimbingan Teknis Skripsi & Makalah — Andrew.DevLog Studio', $cats['skripsi']->seo_title);
        $this->assertCount(1, $cats['skripsi']->addons);
        $this->assertCount(1, $cats['skripsi']->faqs);
    }
}
