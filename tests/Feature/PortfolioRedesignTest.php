<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PortfolioRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Studio',
            'email' => 'admin@andrewdevlog.test',
            'password' => bcrypt('secret1234'),
        ]);
    }

    public function test_portfolio_index_renders_hero_founder_real_stats_filters_featured_and_cta(): void
    {
        Portfolio::create([
            'title' => 'Website Portal Pendidikan Bina Citra Insani',
            'slug' => 'website-portal-pendidikan-bina-citra-insani',
            'category' => 'Web Development',
            'short_description' => 'Portal resmi pendidikan Yayasan Bina Citra Insani untuk jenjang KB, SD, dan SMP.',
            'description' => 'Portal informasi sekolah lengkap untuk orang tua dan masyarakat.',
            'technologies' => ['Laravel', 'PHP', 'MySQL'],
            'link' => 'https://binacitrainsani.com',
            'completion_date' => '2026',
            'project_status' => 'live',
            'is_featured' => true,
            'is_published' => true,
            'display_order' => 1,
        ]);

        Portfolio::create([
            'title' => 'App OTW Mbengkel',
            'slug' => 'app-otw-mbengkel',
            'category' => 'Mobile Application',
            'short_description' => 'Aplikasi mobile booking servis bengkel dan pemantauan antrean kendaraan.',
            'description' => 'Aplikasi booking servis kendaraan untuk pemilik mobil.',
            'technologies' => ['Figma', 'Flutter', 'Dart'],
            'figma_url' => 'https://www.figma.com/proto/example-otw-mbengkel',
            'completion_date' => '2026',
            'project_status' => 'prototype',
            'is_featured' => false,
            'is_published' => true,
            'display_order' => 2,
        ]);

        Portfolio::create([
            'title' => 'API WhatsApp Orbit',
            'slug' => 'api-whatsapp-orbit',
            'category' => 'API & Integration',
            'short_description' => 'Portal integrasi WhatsApp API untuk UKM dan developer.',
            'description' => 'Integrasi notifikasi WhatsApp untuk aplikasi bisnis.',
            'technologies' => ['REST API', 'Laravel'],
            'project_status' => 'archived',
            'is_featured' => false,
            'is_published' => true,
            'display_order' => 3,
        ]);

        // Unpublished draft must NOT appear in public portfolio or stats
        Portfolio::create([
            'title' => 'Draft Rahasia Internal',
            'slug' => 'draft-rahasia-internal',
            'category' => 'Dashboard & Business Systems',
            'description' => 'Belum dipublikasikan.',
            'is_published' => false,
        ]);

        $response = $this->get(route('portfolio'));

        $response->assertOk()
            ->assertSee('Karya Digital yang Mengubah Ide Menjadi')
            ->assertSee('Solusi Nyata.')
            ->assertSee('Jelajahi Proyek')
            ->assertSee('Mulai Proyek Bersama Kami')
            ->assertSee('portfolio-founder-820.webp')
            ->assertSee('Total Proyek Terpublikasi')
            ->assertSee('Semua Proyek')
            ->assertSee('Web Development')
            ->assertSee('Mobile Application')
            ->assertSee('API &amp; Integration', false)
            ->assertDontSee('Dashboard &amp; Business Systems', false)
            ->assertSee('Proyek Unggulan Terverifikasi')
            ->assertSee('Website Portal Pendidikan Bina Citra Insani')
            ->assertSee('App OTW Mbengkel')
            ->assertSee('API WhatsApp Orbit')
            ->assertDontSee('Draft Rahasia Internal')
            ->assertSee('/portofolio/website-portal-pendidikan-bina-citra-insani')
            ->assertSee('https://www.figma.com/proto/example-otw-mbengkel')
            ->assertSee('Punya Ide Proyek yang Ingin Diwujudkan?')
            ->assertSee('Konsultasi WhatsApp')
            ->assertSee('BreadcrumbList')
            ->assertDontSee('AggregateRating');
    }

    public function test_portfolio_detail_page_renders_full_case_study_gallery_related_and_hides_drafts(): void
    {
        $main = Portfolio::create([
            'title' => 'App OTW Mbengkel',
            'slug' => 'app-otw-mbengkel',
            'category' => 'Mobile Application',
            'short_description' => 'Aplikasi mobile booking servis kendaraan dengan fitur antrean dan manajemen mobil.',
            'description' => 'App OTW Mbengkel membantu pemilik kendaraan melakukan booking servis tanpa antre lama di bengkel.',
            'problem_description' => 'Waktu tunggu bengkel yang tidak pasti menyulitkan pemilik kendaraan.',
            'objectives' => 'Menyediakan alur booking servis dan pemantauan antrean dari smartphone.',
            'solution_description' => 'Merancang UI/UX Figma dan aplikasi mobile dengan kartu Booking Servis serta Antrian Anda.',
            'main_features' => ['Booking Servis', 'Antrian Anda', 'Manajemen Mobil Anda'],
            'development_process' => [
                ['step' => '01', 'title' => 'Riset Pengguna', 'desc' => 'Pemetaan alur pelanggan bengkel.'],
                ['step' => '02', 'title' => 'Desain Figma', 'desc' => 'Pembuatan prototipe interaktif.'],
            ],
            'contribution' => 'Perancangan UI/UX lengkap dan prototipe Figma.',
            'technologies' => ['Figma', 'Flutter', 'Dart'],
            'image' => 'https://example.com/otw-cover.webp',
            'gallery' => [
                ['path' => 'https://example.com/otw-booking.webp', 'caption' => 'Layar Booking Servis', 'device' => 'mobile'],
            ],
            'figma_url' => 'https://www.figma.com/proto/otw-mbengkel',
            'completion_date' => '2026',
            'project_status' => 'prototype',
            'seo_title' => 'App OTW Mbengkel — Studi Kasus Mobile',
            'seo_description' => 'Studi kasus desain UI/UX dan aplikasi mobile OTW Mbengkel.',
            'is_published' => true,
        ]);

        $related = Portfolio::create([
            'title' => 'App City Courier',
            'slug' => 'app-city-courier',
            'category' => 'Mobile Application',
            'description' => 'Aplikasi mobile kurir lintas platform Flutter.',
            'is_published' => true,
        ]);

        $draft = Portfolio::create([
            'title' => 'Proyek Draft',
            'slug' => 'proyek-draft',
            'category' => 'Web Development',
            'description' => 'Masih dalam draft.',
            'is_published' => false,
        ]);

        $res = $this->get(route('portfolio.show', $main->slug));
        $res->assertOk()
            ->assertSee('App OTW Mbengkel — Studi Kasus Mobile')
            ->assertSee('Tantangan &amp; Permasalahan', false)
            ->assertSee('Tujuan Pengembangan')
            ->assertSee('Solusi yang Dirancang &amp; Diimplementasikan', false)
            ->assertSee('Booking Servis')
            ->assertSee('Riset Pengguna')
            ->assertSee('Perancangan UI/UX lengkap dan prototipe Figma.')
            ->assertSee('Layar Booking Servis')
            ->assertSee('https://www.figma.com/proto/otw-mbengkel')
            ->assertSee('Proyek Terkait Lainnya')
            ->assertSee($related->title)
            ->assertSee('BreadcrumbList');

        // Draft must return 404 for guests, 200 with preview banner for authenticated admin
        $this->get(route('portfolio.show', $draft->slug))->assertNotFound();
        $this->get(route('portfolio.show', 'slug-tidak-ditemukan'))->assertNotFound();

        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->get(route('portfolio.show', $draft->slug))
            ->assertOk()
            ->assertSee('Mode Pratinjau Draft');
    }

    public function test_sitemap_and_search_include_published_portfolio_detail_urls_only(): void
    {
        Portfolio::create([
            'title' => 'App City Courier',
            'slug' => 'app-city-courier',
            'category' => 'Mobile Application',
            'technologies' => ['Flutter', 'Dart'],
            'description' => 'Aplikasi mobile logistik.',
            'is_published' => true,
        ]);

        Portfolio::create([
            'title' => 'Secret Draft Project',
            'slug' => 'secret-draft-project',
            'category' => 'Web Development',
            'technologies' => ['Flutter'],
            'description' => 'Hidden.',
            'is_published' => false,
        ]);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk()
            ->assertSee('/portofolio/app-city-courier')
            ->assertDontSee('/portofolio/secret-draft-project');

        // Search by technology ("Flutter") matches published project and links to /portofolio/{slug}
        $search = $this->getJson('/api/search?q=Flutter');
        $search->assertOk()
            ->assertJsonFragment([
                'title' => 'App City Courier',
                'url' => route('portfolio.show', 'app-city-courier'),
            ])
            ->assertJsonMissing(['title' => 'Secret Draft Project']);
    }

    public function test_admin_portfolio_full_case_study_crud_gallery_toggles_and_audit_banner(): void
    {
        $admin = $this->createAdmin();

        $cover = UploadedFile::fake()->image('cover-bci.png', 800, 500);
        $extraShot = UploadedFile::fake()->image('mobile-bci.png', 400, 800);

        $this->actingAs($admin)->post(route('admin.portfolio.store'), [
            'title' => 'Website Portal Pendidikan Test',
            'slug' => 'portal-pendidikan-test',
            'category' => 'Web Development',
            'image_type' => 'file',
            'image' => $cover,
            'short_description' => 'Portal informasi sekolah responsif.',
            'description' => 'Deskripsi lengkap portal informasi pendidikan.',
            'problem_description' => 'Informasi sekolah tersebar.',
            'objectives' => 'Menyatukan informasi dalam satu portal.',
            'solution_description' => 'Portal web responsif dengan galeri dan PPDB.',
            'main_features' => "Profil Sekolah\nAgenda Kegiatan\nInfo PPDB",
            'development_process' => "Analisis | Pemetaan struktur menu\nImplementasi | Pengembangan halaman responsif",
            'contribution' => 'Desain UI dan pengembangan full-stack.',
            'technologies' => json_encode(['Laravel', 'PHP', 'MySQL']),
            'completion_date' => '2026',
            'project_status' => 'live',
            'link' => 'https://binacitrainsani.com',
            'figma_url' => 'https://www.figma.com/proto/test-portal',
            'seo_title' => 'Portal Pendidikan Test SEO',
            'seo_description' => 'Meta deskripsi portal pendidikan test.',
            'display_order' => 1,
            'is_featured' => '1',
            'is_published' => '1',
            'needs_review_note' => 'Mohon unggah screenshot halaman PPDB.',
            'gallery_submitted' => '1',
            'gallery_files' => [$extraShot],
            'gallery_file_captions' => ['Tampilan Mobile Beranda'],
            'gallery_file_devices' => ['mobile'],
        ])->assertRedirect(route('admin.portfolio.index'));

        $portfolio = Portfolio::where('slug', 'portal-pendidikan-test')->firstOrFail();
        $this->assertSame(['Laravel', 'PHP', 'MySQL'], $portfolio->technologies);
        $this->assertCount(3, $portfolio->main_features);
        $this->assertCount(2, $portfolio->development_process);
        $this->assertCount(1, $portfolio->gallery);
        $this->assertTrue($portfolio->is_published);
        $this->assertTrue($portfolio->is_featured);

        $storedCover = $portfolio->image;
        $storedGalleryFile = $portfolio->gallery[0]['path'];
        $this->assertTrue(File::exists(public_path('assets/image/portfolios/' . $storedCover)));
        $this->assertTrue(File::exists(public_path('assets/image/portfolios/' . $storedGalleryFile)));

        // Admin index shows audit alert banner because needs_review_note is set
        $this->actingAs($admin)
            ->get(route('admin.portfolio.index'))
            ->assertOk()
            ->assertSee('Audit Kelengkapan Data Portfolio')
            ->assertSee('Mohon unggah screenshot halaman PPDB.');

        // Quick toggle Draft / Published via AJAX
        $this->actingAs($admin)
            ->postJson(route('admin.portfolio.toggle', [$portfolio, 'is_published']))
            ->assertOk()
            ->assertJson(['success' => true, 'is_published' => false]);
        $this->assertFalse($portfolio->fresh()->is_published);

        // Update removing gallery image & clearing review note
        $this->actingAs($admin)->put(route('admin.portfolio.update', $portfolio), [
            'title' => 'Website Portal Pendidikan Test',
            'slug' => 'portal-pendidikan-test',
            'category' => 'Web Development',
            'image_type' => 'file',
            'description' => 'Deskripsi diperbarui.',
            'is_published' => '1',
            'needs_review_note' => '',
            'gallery_submitted' => '1',
            'gallery_existing' => [
                ['path' => $storedGalleryFile, 'caption' => 'Hapus', 'device' => 'mobile', 'remove' => '1'],
            ],
        ])->assertRedirect(route('admin.portfolio.index'));

        $portfolio->refresh();
        $this->assertCount(0, $portfolio->gallery);
        $this->assertFalse(File::exists(public_path('assets/image/portfolios/' . $storedGalleryFile)));

        // Cleanup cover via destroy
        $this->actingAs($admin)->delete(route('admin.portfolio.destroy', $portfolio))
            ->assertRedirect(route('admin.portfolio.index'));
        $this->assertFalse(File::exists(public_path('assets/image/portfolios/' . $storedCover)));
    }

    public function test_standardization_migration_rewrites_existing_five_studio_projects_without_deletion(): void
    {
        // Insert raw unstandardized records mirroring production DB before migration
        DB::table('portfolios')->insert([
            [
                'title' => 'Website Portal Pendidikan Bina Citra Insani',
                'slug' => 'website-portal-pendidikan-bina-citra-insani',
                'category' => 'Web Development / UI Design',
                'image' => 'bci.png',
                'description' => 'Old BCI description.',
                'link' => 'https://binacitrainsani.com',
                'is_featured' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'App City Corier',
                'slug' => 'app-city-corier',
                'category' => 'Mobile App Developer',
                'image' => 'city.png',
                'description' => 'Old City Corier description.',
                'link' => null,
                'is_featured' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'App OTWMbengkel',
                'slug' => 'app-otwmbengkel',
                'category' => 'Mobile App Developer/UI Design',
                'image' => 'otw.jpg',
                'description' => 'Copy-pasted City Courier description bug.',
                'link' => 'https://www.figma.com/proto/3diCkOMU3a2fWu7wauGYKM/PROJEK-KP--Copy-',
                'is_featured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Web Top-Up Game (Neonflux)',
                'slug' => 'web-top-up-game-neonflux',
                'category' => 'Web Development/Ui Design',
                'image' => 'neonflux.png',
                'description' => 'Transaksi otomatis 24 jam non-stop.',
                'link' => 'https://neonflux.my.id',
                'is_featured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Api WhatsApp Orbit',
                'slug' => 'api-whatsapp-orbit',
                'category' => 'Web Development',
                'image' => 'orbit.jpg',
                'description' => 'Old Orbit WA API description.',
                'link' => 'http://orbitwaapi.site',
                'is_featured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $migration = require database_path('migrations/2026_12_19_000002_standardize_existing_portfolio_records.php');
        $migration->up();

        // All 5 records preserved, zero deleted, zero duplicated
        $this->assertDatabaseCount('portfolios', 5);

        $bci = Portfolio::where('slug', 'website-portal-pendidikan-bina-citra-insani')->firstOrFail();
        $this->assertSame('Web Development', $bci->category);
        $this->assertSame('live', $bci->project_status);

        $city = Portfolio::where('slug', 'app-city-corier')->firstOrFail();
        $this->assertSame('App City Courier', $city->title);
        $this->assertSame('Mobile Application', $city->category);

        $otw = Portfolio::where('slug', 'app-otwmbengkel')->firstOrFail();
        $this->assertSame('App OTW Mbengkel', $otw->title);
        $this->assertSame('Mobile Application', $otw->category);
        $this->assertNull($otw->link);
        $this->assertStringContainsString('figma.com/proto', (string) $otw->figma_url);
        $this->assertStringContainsString('Booking Servis', (string) $otw->description);
        $this->assertStringNotContainsString('City Courier', (string) $otw->description);

        $neonflux = Portfolio::where('slug', 'web-top-up-game-neonflux')->firstOrFail();
        $this->assertSame('Web Development', $neonflux->category);
        $this->assertStringNotContainsString('24 jam', (string) $neonflux->description);
        $this->assertStringContainsString('CityCourier', (string) $neonflux->needs_review_note);

        $orbit = Portfolio::where('slug', 'api-whatsapp-orbit')->firstOrFail();
        $this->assertSame('API WhatsApp Orbit', $orbit->title);
        $this->assertSame('API & Integration', $orbit->category);
        $this->assertStringContainsString('Parked Domain', (string) $orbit->needs_review_note);
    }
}
