<?php

namespace Tests\Feature;

use App\Models\JokiPackage;
use App\Models\JokiService;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiteRoutesAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/portofolio',
            '/templates',
            '/harga',
            '/joki',
            '/blog',
            '/pesan',
            '/me',
            '/privacy',
            '/terms',
            '/login',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }
    }

    public function test_dynamic_service_category_pricing_and_search_api(): void
    {
        $category = ServiceCategory::create([
            'name' => 'Pembuatan Website',
            'slug' => 'pembuatan-website',
            'icon' => 'fas fa-globe',
            'description' => 'Website profesional untuk bisnis.',
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $category->id,
            'service_name' => 'Paket Bisnis Pro',
            'price' => 3500000,
            'features' => ['5 Halaman', 'Optimasi SEO'],
            'is_popular' => true,
            'is_visible_home' => true,
            'is_visible_pricing' => true,
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'order' => 1,
        ]);

        Portfolio::create([
            'title' => 'Portal SaaS Logistik',
            'slug' => 'portal-saas-logistik',
            'category' => 'Web App Design',
            'image' => '',
            'description' => 'Dashboard monitoring armada logistik.',
            'link' => 'https://example.com',
            'is_featured' => true,
        ]);

        Template::create([
            'name' => 'Agency Minimal Kit',
            'type' => 'company_profile',
            'tags' => ['Modern', 'Agency'],
            'content_type' => 'link',
            'content' => 'https://example.com/demo',
            'status' => true,
            'is_new_tab' => true,
        ]);

        $this->get('/harga/pembuatan-website')
            ->assertStatus(200)
            ->assertSee('Paket Bisnis Pro')
            ->assertSee('3.500.000');

        $this->get('/harga/tidak-ada')->assertStatus(404);

        $searchServices = $this->getJson('/api/search?q=Bisnis');
        $searchServices->assertStatus(200)
            ->assertJsonStructure(['services', 'portfolio', 'templates', 'articles'])
            ->assertJsonFragment(['title' => 'Paket Bisnis Pro']);

        $searchPortfolio = $this->getJson('/api/search?q=Logistik');
        $searchPortfolio->assertStatus(200)
            ->assertJsonFragment(['title' => 'Portal SaaS Logistik']);

        $searchTemplate = $this->getJson('/api/search?q=Agency');
        $searchTemplate->assertStatus(200)
            ->assertJsonFragment(['title' => 'Agency Minimal Kit']);
    }

    public function test_joki_page_renders_active_services_and_packages(): void
    {
        $service = JokiService::create([
            'title' => 'Bantuan Tugas Koding',
            'slug' => 'bantuan-tugas-koding',
            'desc' => 'Penyelesaian tugas pemrograman cepat.',
            'icon' => 'fa-code',
            'price' => 'Rp 100k',
            'order' => 1,
            'is_active' => true,
        ]);

        JokiPackage::create([
            'joki_service_id' => $service->id,
            'title' => 'Reguler',
            'desc' => 'Pengerjaan standar',
            'features' => ['Source Code', 'Penjelasan Singkat'],
            'price' => 'Rp 150.000',
            'order' => 1,
        ]);

        $this->get('/joki')
            ->assertStatus(200)
            ->assertSee('Bantuan Tugas Koding')
            ->assertSee('Reguler');
    }

    public function test_inquiry_form_submission_and_validation(): void
    {
        $this->post('/inquiry', [])->assertSessionHasErrors(['name', 'email', 'phone', 'message']);

        $response = $this->post('/inquiry', [
            'name' => 'Calon Klien Uji',
            'email' => 'klien@example.com',
            'phone' => '081234567890',
            'service_name' => 'Paket Bisnis Pro',
            'message' => 'Butuh website company profile modern.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('inquiries', [
            'name' => 'Calon Klien Uji',
            'email' => 'klien@example.com',
            'service_name' => 'Paket Bisnis Pro',
        ]);
    }

    public function test_sitemap_contains_expected_routes(): void
    {
        ServiceCategory::create([
            'name' => 'Web Development',
            'slug' => 'web-development',
            'order' => 1,
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $response->assertSee('/harga/web-development');
        $response->assertSee('/templates');
        $response->assertSee('/joki');
    }

    public function test_admin_auth_and_protected_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@andrew.devlog',
            'password' => Hash::make('password'),
        ]);

        Portfolio::create([
            'title' => 'Admin Portfolio Item',
            'slug' => 'admin-portfolio-item',
            'category' => 'Web Development',
            'image' => 'portfolios/missing.jpg',
            'description' => 'Sample portfolio.',
            'link' => '#',
            'is_featured' => true,
        ]);

        $this->post('/login', [
            'email' => 'admin@andrew.devlog',
            'password' => 'password',
        ])->assertRedirect('/admin/dashboard');

        $this->actingAs($admin);

        foreach ([
            '/admin/dashboard',
            '/admin/portfolio',
            '/admin/pricing',
            '/admin/service-categories',
            '/admin/joki',
            '/admin/templates',
            '/admin/clients',
            '/admin/inquiries',
            '/admin/settings',
        ] as $adminRoute) {
            $this->get($adminRoute)->assertStatus(200);
        }
    }
}
