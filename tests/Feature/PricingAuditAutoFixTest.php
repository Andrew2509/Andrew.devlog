<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use App\Services\PricingCatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PricingAuditAutoFixTest extends TestCase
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

    public function test_guest_cannot_trigger_pricing_audit_autofix(): void
    {
        $this->postJson(route('admin.pricing.audit.autofix'))
            ->assertStatus(401)
            ->assertJsonPath('ok', false);
    }

    public function test_batch_ai_autofix_resolves_all_audit_issues_without_altering_numeric_prices(): void
    {
        $admin = $this->createAdmin();

        $catPerbaikan = ServiceCategory::create(['name' => 'Perbaikan Website', 'slug' => 'perbaikan-website', 'order' => 1, 'is_active' => true]);
        $catLanding = ServiceCategory::create(['name' => 'Landing Page', 'slug' => 'landing-page', 'order' => 2, 'is_active' => true]);

        $pDash = Price::create([
            'service_category_id' => $catPerbaikan->id,
            'service_name' => 'Perbaikan Webiste HTML',
            'price' => 350000,
            'features' => ['Perbaikan Bug HTML & CSS', '-', '—', 'Belum termasuk hosting'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
        ]);

        $pDomainConflict = Price::create([
            'service_category_id' => $catLanding->id,
            'service_name' => 'Landing Page Panel',
            'price' => 1200000,
            'features' => ['Desain Responsif', 'Admin Panel Laravel', 'Gratis Domain', 'Belum termasuk harga Domain'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
        ]);

        $pNoCategory = Price::create([
            'service_category_id' => null,
            'service_name' => 'Landing Page Promo',
            'price' => 750000,
            'features' => ['1 Halaman Fokus Konversi', '-'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
        ]);

        config([
            'services.ai.provider' => 'aicoding',
            'services.aicoding.api_key' => 'test-key-123',
            'services.aicoding.model' => 'sonnet-55',
            'services.aicoding.base_url' => 'https://partner.api-github.com/v1',
        ]);
        Setting::clearCache();

        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::response([
                'model' => 'sonnet-55',
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'fixes' => [
                                [
                                    'id' => $pDash->id,
                                    'service_category_id' => $catPerbaikan->id,
                                    'short_description' => 'Perbaikan bug tampilan dan struktur HTML/CSS website.',
                                    'features' => ['Perbaikan Bug HTML & CSS'],
                                    'exclusions' => ['Belum termasuk hosting'],
                                    'summary' => 'Baris strip kosong dihapus dan batasan hosting dipisahkan.',
                                ],
                                [
                                    'id' => $pDomainConflict->id,
                                    'service_category_id' => $catLanding->id,
                                    'features' => ['Desain Responsif', 'Admin Panel Laravel'],
                                    'exclusions' => ['Belum termasuk biaya domain & hosting'],
                                    'summary' => 'Konflik klaim domain diselesaikan sesuai standar studio.',
                                ],
                                [
                                    'id' => $pNoCategory->id,
                                    'service_category_id' => $catLanding->id,
                                    'features' => ['1 Halaman Fokus Konversi'],
                                    'exclusions' => [],
                                    'summary' => 'Dihubungkan ke kategori Landing Page dan strip dihapus.',
                                ],
                            ],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ], 200),
        ]);

        // Index page renders the AI auto-fix button
        $this->actingAs($admin)
            ->get(route('admin.pricing.index'))
            ->assertOk()
            ->assertSee('Perbaiki Semua dengan AI')
            ->assertSee('data-pricing-audit-panel', false);

        // Trigger batch auto-fix
        $res = $this->actingAs($admin)
            ->postJson(route('admin.pricing.audit.autofix'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'ai')
            ->assertJsonPath('fixed_count', 3)
            ->assertJsonPath('remaining_count', 0);

        $pDash->refresh();
        $pDomainConflict->refresh();
        $pNoCategory->refresh();

        // Numeric prices MUST remain untouched
        $this->assertEquals(350000, (int) $pDash->price);
        $this->assertEquals(1200000, (int) $pDomainConflict->price);
        $this->assertEquals(750000, (int) $pNoCategory->price);

        // Data quality fixes verified
        $this->assertSame('Perbaikan Website HTML', $pDash->service_name);
        $this->assertSame(['Perbaikan Bug HTML & CSS'], $pDash->features);
        $this->assertSame(['Belum termasuk hosting'], $pDash->exclusions);

        $this->assertNotContains('Gratis Domain', $pDomainConflict->features);
        $this->assertNotContains('Belum termasuk harga Domain', $pDomainConflict->features);
        $this->assertNotEmpty($pDomainConflict->exclusions);

        $this->assertSame($catLanding->id, (int) $pNoCategory->service_category_id);
        $this->assertSame(['1 Halaman Fokus Konversi'], $pNoCategory->features);

        // Re-running audit must report ZERO remaining issues!
        $remaining = app(PricingCatalogService::class)->auditPriceIssues(Price::with('category')->get());
        $this->assertCount(0, $remaining);
    }

    public function test_single_package_autofix_succeeds_even_when_ai_api_key_is_missing(): void
    {
        $admin = $this->createAdmin();
        $cat = ServiceCategory::create(['name' => 'Custom Statis', 'slug' => 'custom-statis', 'order' => 1, 'is_active' => true]);

        $price = Price::create([
            'service_category_id' => $cat->id,
            'service_name' => 'Custom Statis',
            'price' => 900000,
            'features' => ['Desain Custom Figma', '-', 'Gratis Domain', 'Belum termasuk harga Domain'],
            'button_text' => 'Pesan Sekarang',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
        ]);

        config(['services.ai.provider' => 'aicoding', 'services.aicoding.api_key' => '']);
        Setting::clearCache();

        $this->actingAs($admin)
            ->postJson(route('admin.pricing.audit.autofix'), ['price_id' => $price->id])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'rule_fallback')
            ->assertJsonPath('fixed_count', 1)
            ->assertJsonPath('remaining_count', 0);

        $price->refresh();
        $this->assertEquals(900000, (int) $price->price);
        $this->assertSame(['Desain Custom Figma'], $price->features);
        $this->assertContains('Belum termasuk harga Domain', $price->exclusions);
    }
}
