<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Inquiry;
use App\Models\JokiPackage;
use App\Models\JokiService;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRedesignTest extends TestCase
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

    public function test_guest_is_redirected_from_admin_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.portfolio.index'))->assertRedirect(route('login'));
        $this->get(route('admin.settings.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke Admin Console');
    }

    public function test_admin_dashboard_renders_real_stats_without_fake_metrics(): void
    {
        $admin = $this->createAdmin();

        Portfolio::create([
            'title' => 'Alpha SaaS Platform',
            'slug' => 'alpha-saas-platform',
            'category' => 'Web Development',
            'image' => 'https://example.com/alpha.png',
            'description' => 'Platform analitik modern.',
            'is_featured' => true,
        ]);

        Inquiry::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'service_name' => 'Website Company Profile',
            'message' => 'Butuh penawaran website perusahaan.',
            'status' => 'new',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Overview')
            ->assertSee('Alpha SaaS Platform')
            ->assertSee('Budi Santoso')
            ->assertSee('Tren Aktivitas 6 Bulan Terakhir')
            ->assertDontSee('Security Level')
            ->assertDontSee('ULTRA');
    }

    public function test_portfolio_crud_and_filtering(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.portfolio.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.portfolio.store'), [
            'title' => 'Portal Pendidikan',
            'category' => 'Web App',
            'image_type' => 'url',
            'image_url' => 'https://example.com/portal.jpg',
            'description' => 'Sistem informasi akademik modern.',
            'link' => 'https://portal.example.com',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.portfolio.index'));

        $portfolio = Portfolio::firstOrFail();
        $this->assertTrue($portfolio->is_featured);

        $this->actingAs($admin)
            ->get(route('admin.portfolio.index', ['q' => 'Portal', 'featured' => '1']))
            ->assertOk()
            ->assertSee('Portal Pendidikan');

        $this->actingAs($admin)->get(route('admin.portfolio.edit', $portfolio))->assertOk();

        $this->actingAs($admin)->put(route('admin.portfolio.update', $portfolio), [
            'title' => 'Portal Pendidikan V2',
            'category' => 'Web App',
            'image_type' => 'url',
            'image_url' => 'https://example.com/portal-v2.jpg',
            'description' => 'Diperbarui.',
            'link' => 'https://portal.example.com',
        ])->assertRedirect(route('admin.portfolio.index'));

        $portfolio->refresh();
        $this->assertSame('Portal Pendidikan V2', $portfolio->title);
        $this->assertFalse($portfolio->is_featured);

        $this->actingAs($admin)->delete(route('admin.portfolio.destroy', $portfolio))
            ->assertRedirect(route('admin.portfolio.index'));
        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_service_categories_and_pricing_crud_and_toggles(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.service_categories.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.service_categories.store'), [
            'name' => 'Web Development',
            'icon' => 'fas fa-code',
            'description' => 'Pengembangan website profesional.',
            'order' => 1,
        ])->assertRedirect(route('admin.service_categories.index'));

        $category = ServiceCategory::firstOrFail();

        $this->actingAs($admin)->get(route('admin.service_categories.index'))->assertOk()->assertSee('Web Development');
        $this->actingAs($admin)->get(route('admin.service_categories.edit', $category))->assertOk();

        // Prevent self-parenting bug
        $this->actingAs($admin)->put(route('admin.service_categories.update', $category), [
            'name' => 'Web Engineering',
            'parent_id' => $category->id,
            'icon' => 'fas fa-laptop-code',
            'order' => 2,
        ])->assertRedirect(route('admin.service_categories.index'));

        $category->refresh();
        $this->assertNull($category->parent_id);

        // Pricing CRUD + Toggle
        $this->actingAs($admin)->get(route('admin.pricing.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.pricing.store'), [
            'service_category_id' => $category->id,
            'service_name' => 'Landing Page Pro',
            'price' => 1500000,
            'features' => "Desain Custom\nGratis Domain\nSEO Dasar",
            'button_text' => 'Mulai Proyek',
            'button_link' => '/pesan',
            'is_visible_home' => '1',
            'is_visible_pricing' => '1',
        ])->assertRedirect(route('admin.pricing.index'));

        $price = Price::firstOrFail();
        $this->assertCount(3, $price->features);

        $this->actingAs($admin)->get(route('admin.pricing.index'))->assertOk()->assertSee('Landing Page Pro');
        $this->actingAs($admin)->get(route('admin.pricing.edit', $price))->assertOk();

        $this->actingAs($admin)->post(route('admin.pricing.toggle', [$price, 'is_popular']))->assertRedirect();
        $this->assertTrue($price->fresh()->is_popular);

        $this->actingAs($admin)->delete(route('admin.pricing.destroy', $price))
            ->assertRedirect(route('admin.pricing.index'));
        $this->assertDatabaseCount('prices', 0);
    }

    public function test_client_uncheck_active_bug_fixed_and_ajax_toggle_works(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.clients.store'), [
            'name' => 'Laravel',
            'type' => 'tech',
            'logo_type' => 'url',
            'logo_url' => 'https://cdn.simpleicons.org/laravel/FF2D20',
            'url' => 'https://laravel.com',
            'order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.clients.index', ['type' => 'tech']));

        $client = Client::firstOrFail();
        $this->assertTrue($client->is_active);

        // Unchecking is_active omits the key in HTML forms — must set is_active = false
        $this->actingAs($admin)->put(route('admin.clients.update', $client), [
            'name' => 'Laravel Framework',
            'type' => 'tech',
            'logo_type' => 'url',
            'logo_url' => 'https://cdn.simpleicons.org/laravel/FF2D20',
            'order' => 2,
        ])->assertRedirect(route('admin.clients.index', ['type' => 'tech']));

        $this->assertFalse($client->fresh()->is_active);

        // AJAX toggle returns updated boolean
        $this->actingAs($admin)
            ->postJson(route('admin.clients.toggle', [$client, 'is_active']))
            ->assertOk()
            ->assertJson(['success' => true, 'is_active' => true]);

        $this->assertTrue($client->fresh()->is_active);

        // Destroy preserves type filter
        $this->actingAs($admin)->delete(route('admin.clients.destroy', $client))
            ->assertRedirect(route('admin.clients.index', ['type' => 'tech']));
    }

    public function test_template_supports_html_and_link_types_without_overwriting(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.templates.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.templates.store'), [
            'name' => 'HTML Starter Kit',
            'type' => 'landing_page',
            'tags' => json_encode(['HTML', 'Tailwind']),
            'content_type' => 'html',
            'content' => '<h1>Hello Studio</h1>',
            'status' => '1',
            'is_new_tab' => '1',
        ])->assertRedirect();

        $template = Template::firstOrFail();
        $this->assertSame('html', $template->content_type);
        $this->assertTrue($template->status);

        $this->actingAs($admin)->get(route('admin.templates.index'))->assertOk()->assertSee('HTML Starter Kit');
        $this->actingAs($admin)->get(route('admin.templates.edit', $template))->assertOk();

        // Update HTML template and turn status off
        $this->actingAs($admin)->put(route('admin.templates.update', $template), [
            'name' => 'HTML Starter Kit Updated',
            'type' => 'landing_page',
            'tags' => json_encode(['HTML']),
            'content_type' => 'html',
            'content' => '<h1>Updated</h1>',
        ])->assertRedirect();

        $template->refresh();
        $this->assertSame('html', $template->content_type);
        $this->assertFalse($template->status);
    }

    public function test_joki_services_packages_and_scoped_package_protection(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.joki.store'), [
            'title' => 'Web Development',
            'icon' => 'fa-code',
            'price' => 'Rp 500k',
            'order' => 1,
            'desc' => 'Pembuatan aplikasi web Laravel.',
        ])->assertRedirect(route('admin.joki.index'));

        $serviceA = JokiService::firstOrFail();
        $serviceB = JokiService::create([
            'title' => 'Mobile App',
            'slug' => 'mobile-app',
            'icon' => 'fa-mobile',
            'price' => 'Rp 800k',
            'order' => 2,
            'desc' => 'Aplikasi Flutter.',
        ]);

        $this->actingAs($admin)->post(route('admin.joki.packages.store', $serviceA), [
            'title' => 'Paket CRUD',
            'price' => 'Rp 750.000',
            'order' => 1,
            'desc' => 'CRUD lengkap.',
            'features' => "Auth\nCRUD\nDeploy",
        ])->assertRedirect(route('admin.joki.packages.index', $serviceA));

        $package = JokiPackage::firstOrFail();

        $this->actingAs($admin)->get(route('admin.joki.index'))->assertOk()->assertSee('Web Development');
        $this->actingAs($admin)->get(route('admin.joki.packages.index', $serviceA))->assertOk()->assertSee('Paket CRUD');
        $this->actingAs($admin)->get(route('admin.joki.packages.edit', [$serviceA, $package]))->assertOk();

        // Cross-service IDOR must return 404
        $this->actingAs($admin)->get(route('admin.joki.packages.edit', [$serviceB, $package]))->assertNotFound();
    }

    public function test_inquiries_inbox_detail_settings_secrets_sosmed_and_blogger(): void
    {
        $admin = $this->createAdmin();

        $inquiry = Inquiry::create([
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'phone' => '085612345678',
            'service_name' => 'UI/UX Design',
            'message' => 'Ingin redesign aplikasi mobile.',
            'status' => 'new',
        ]);

        $this->actingAs($admin)->get(route('admin.inquiries.index', ['status' => 'new']))
            ->assertOk()
            ->assertSee('Siti Rahma');

        $this->actingAs($admin)->get(route('admin.inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('Ingin redesign aplikasi mobile.');

        $this->assertSame('read', $inquiry->fresh()->status);

        // Settings secret protection: never echo raw key, blank input preserves existing key
        Setting::setValue('orbit_api_key', 'TOP-SECRET-ORBIT-KEY-999', 'whatsapp');

        $settingsPage = $this->actingAs($admin)->get(route('admin.settings.index'));
        $settingsPage->assertOk()->assertDontSee('TOP-SECRET-ORBIT-KEY-999');

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'site_name' => 'Andrew.DevLog Studio',
            'orbit_api_key' => '',
            'social_linkedin' => 'https://linkedin.com/in/andrew',
        ])->assertRedirect();

        $this->assertSame('TOP-SECRET-ORBIT-KEY-999', Setting::getValue('orbit_api_key'));
        $this->assertSame('https://linkedin.com/in/andrew', Setting::getValue('social_linkedin'));

        // Explicit clear flag clears secret
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'orbit_api_key' => '',
            'clear_orbit_api_key' => '1',
        ])->assertRedirect();
        $this->assertSame('', Setting::getValue('orbit_api_key'));

        // Sosmed & Blogger pages load cleanly
        $this->actingAs($admin)->get(route('admin.sosmed.about'))->assertOk();
        $this->actingAs($admin)->get(route('admin.sosmed.services'))->assertOk();
        $this->actingAs($admin)->get(route('admin.sosmed.links'))->assertOk();
        $this->actingAs($admin)->get(route('admin.blogger.index'))->assertOk();
    }
}
