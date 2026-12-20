<?php

namespace Tests\Feature;

use App\Models\AffiliateCampaign;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\AffiliateReport;
use App\Models\AffiliateSetting;
use App\Models\ApiLog;
use App\Models\DigitalService;
use App\Models\HostingPackage;
use App\Models\SeoPage;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\HostingerHostingSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AffiliateMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        return User::factory()->create([
            'email' => 'admin@andrewdevlog.test',
        ]);
    }

    public function test_public_marketplace_and_seo_pages_render_cleanly_with_disclosure(): void
    {
        $routes = [
            '/domain-hosting',
            '/hosting',
            '/hosting/shared',
            '/hosting/cloud',
            '/hosting/vps',
            '/hosting/wordpress',
            '/hosting/business',
            '/hosting/paket/premium-web-hosting',
            '/domain',
            '/domain/com',
            '/domain/id',
            '/jasa-website',
            '/client-area',
        ];

        foreach ($routes as $path) {
            $response = $this->get($path);
            $response->assertStatus(200, "Route {$path} failed to render.");
        }

        $this->get('/domain-hosting')
            ->assertSee('Temukan Domain dan Hosting Terbaik')
            ->assertSee('Transparansi &amp; Pengungkapan Afiliasi', false)
            ->assertSee('Andrew.DevLog');

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/domain-hosting')
            ->assertSee('/hosting/vps')
            ->assertSee('/domain/com')
            ->assertSee('/jasa-website');
    }

    public function test_affiliate_redirect_records_click_and_redirects_to_official_referral_url(): void
    {
        AffiliateSetting::hostinger()->update([
            'affiliate_id' => 'andrew-aff-test',
            'referral_url' => 'https://www.hostinger.com/web-hosting?ref=andrewtest',
            'is_active' => true,
        ]);

        $response = $this->from('/domain-hosting')
            ->get('/go/hostinger/hosting/premium-web-hosting');

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('hostinger.com', $location);
        $this->assertStringContainsString('ref=andrewtest', $location);

        $this->assertDatabaseHas('affiliate_clicks', [
            'product_type' => 'hosting',
            'product_name' => 'Premium Web Hosting',
            'source_page' => '/domain-hosting',
        ]);

        // Custom shortlink /go/{slug}
        $campaign = AffiliateCampaign::first();
        $link = AffiliateLink::create([
            'campaign_id' => $campaign?->id,
            'name' => 'Promo Cloud Startup',
            'slug' => 'promo-cloud',
            'product_type' => 'hosting',
            'target_url' => 'https://www.hostinger.com/cloud-hosting?ref=andrewtest',
            'is_active' => true,
        ]);

        $linkRes = $this->get('/go/promo-cloud');
        $linkRes->assertStatus(302);
        $this->assertEquals(1, $link->fresh()->clicks_count);
    }

    public function test_ai_hosting_recommender_validates_prompt_and_returns_verified_catalog_packages(): void
    {
        $this->postJson('/api/hosting/recommend', ['need' => 'hi'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $res = $this->postJson('/api/hosting/recommend', [
            'need' => 'Saya ingin membuat website toko online dengan 500 produk',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonStructure([
                'ok',
                'source',
                'website_type',
                'hosting_requirement',
                'recommendations' => [
                    ['rank', 'is_primary', 'package' => ['slug', 'name', 'affiliate_url'], 'reason'],
                ],
            ]);

        $returnedSlugs = collect($res->json('recommendations'))->pluck('package.slug')->all();
        $dbSlugs = HostingPackage::active()->pluck('slug')->all();
        foreach ($returnedSlugs as $slug) {
            $this->assertContains($slug, $dbSlugs);
        }
    }

    public function test_digital_service_checkout_client_area_and_hmac_payment_callback(): void
    {
        config(['services.payment.webhook_secret' => 'test-webhook-secret-999']);

        $service = DigitalService::active()->firstOrFail();

        // Checkout page loads
        $this->get(route('jasa.checkout', $service->slug))
            ->assertStatus(200)
            ->assertSee($service->name);

        // Rejects checkout if separation consent is not checked
        $this->post(route('jasa.checkout.store'), [
            'digital_service_id' => $service->id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '081234567890',
            'payment_method' => 'manual_transfer',
        ])->assertSessionHasErrors('agree_separation');

        // Valid checkout creates order + payment
        $checkoutRes = $this->post(route('jasa.checkout.store'), [
            'digital_service_id' => $service->id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'customer_phone' => '081234567890',
            'domain_name' => 'budijaya.id',
            'hosting_provider' => 'Hostinger Premium',
            'project_notes' => 'Mohon setup WordPress + SSL',
            'payment_method' => 'midtrans',
            'agree_separation' => '1',
        ]);

        $order = ServiceOrder::firstOrFail();
        $checkoutRes->assertRedirect(route('client.order.show', [
            'orderCode' => $order->order_code,
            'token' => $order->tracking_token,
        ]));

        // Unauthorized access without token is redirected to Client Area
        $this->get(route('client.order.show', ['orderCode' => $order->order_code]))
            ->assertRedirect(route('client.area'));

        // Lookup by order_code + email redirects to authorized view
        $this->get(route('client.area', ['order_code' => $order->order_code, 'email' => 'budi@example.com']))
            ->assertRedirect(route('client.order.show', [
                'orderCode' => $order->order_code,
                'token' => $order->tracking_token,
            ]));

        // Authorized view shows order code
        $this->get(route('client.order.show', ['orderCode' => $order->order_code, 'token' => $order->tracking_token]))
            ->assertStatus(200)
            ->assertSee($order->order_code);

        // Payment proof submission
        $this->post(route('client.order.proof', $order->order_code), [
            'token' => $order->tracking_token,
            'proof_note' => 'Transfer BCA Rp350.000 Ref 123456',
        ])->assertRedirect();
        $this->assertEquals('waiting_verification', $order->fresh()->latestPayment->status);

        // Invalid HMAC callback is rejected (HTTP 401)
        $paymentRef = $order->fresh()->latestPayment->payment_reference;
        $this->postJson('/api/payments/callback/midtrans', [
            'payment_reference' => $paymentRef,
            'status' => 'paid',
        ], ['X-AndrewDevLog-Signature' => 'wrong-sig'])
            ->assertStatus(401);

        // Valid HMAC callback marks order & payment paid
        $validSig = hash_hmac('sha256', $paymentRef . '|paid', 'test-webhook-secret-999');
        $this->postJson('/api/payments/callback/midtrans', [
            'payment_reference' => $paymentRef,
            'status' => 'paid',
        ], ['X-AndrewDevLog-Signature' => $validSig])
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'paid');

        $this->assertEquals('paid', $order->fresh()->status);
        $this->assertEquals('paid', $order->fresh()->latestPayment->status);
    }

    public function test_hostinger_hosting_sync_service_syncs_official_idr_prices_and_vps_metadata(): void
    {
        config([
            'services.hostinger.token' => 'secret-hostinger-bearer-xyz',
            'services.hostinger.base_url' => 'https://developers.hostinger.com',
        ]);

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/catalog?category=HOSTING*' => Http::response([
                [
                    'id' => 'hostingercoid-hosting-premium',
                    'name' => 'Premium Web Hosting',
                    'category' => 'HOSTING',
                    'metadata' => null,
                    'prices' => [
                        ['id' => 'p-1y', 'currency' => 'IDR', 'price' => 57480000, 'first_period_price' => 35880000, 'period' => 1, 'period_unit' => 'year'],
                        ['id' => 'p-4y', 'currency' => 'IDR', 'price' => 275904000, 'first_period_price' => 119520000, 'period' => 4, 'period_unit' => 'year'],
                    ],
                ],
            ], 200),
            'https://developers.hostinger.com/api/billing/v1/catalog?category=VPS*' => Http::response([
                [
                    'id' => 'hostingercoid-vps-kvm2',
                    'name' => 'KVM 2',
                    'category' => 'VPS',
                    'metadata' => [
                        'cpus' => 2,
                        'memory' => 8192,
                        'disk_space' => 102400,
                        'bandwidth' => 8388608,
                        'network' => 1000,
                    ],
                    'prices' => [
                        ['id' => 'v-2y', 'currency' => 'IDR', 'price' => 388560000, 'first_period_price' => 261360000, 'period' => 2, 'period_unit' => 'year'],
                    ],
                ],
            ], 200),
        ]);

        $sync = app(HostingerHostingSyncService::class);
        $res = $sync->syncCatalog(true);

        $this->assertTrue($res['ok']);
        $this->assertGreaterThanOrEqual(2, $res['synced_count']);

        $premium = HostingPackage::where('catalog_item_id', 'hostingercoid-hosting-premium')->firstOrFail();
        $this->assertEquals('hostinger_api', $premium->pricing_source);
        $this->assertEquals(24900, $premium->monthly_price); // 1195200 / 48

        $kvm2 = HostingPackage::where('catalog_item_id', 'hostingercoid-vps-kvm2')->firstOrFail();
        $this->assertEquals('2 vCPU', $kvm2->cpu_info);
        $this->assertEquals('8 GB RAM', $kvm2->ram_info);
        $this->assertEquals('100 GB NVMe Disk', $kvm2->storage);

        // Verify token never leaks into ApiLog
        $allLogsJson = json_encode(ApiLog::all()->toArray());
        $this->assertStringNotContainsString('secret-hostinger-bearer-xyz', (string) $allLogsJson);
    }

    public function test_admin_16_menus_require_auth_and_work_for_admin_with_zero_token_leaks(): void
    {
        config(['services.hostinger.token' => 'TOP-SECRET-API-TOKEN-987654']);

        // Guest redirected to login
        $this->get('/admin/hosting')->assertRedirect('/login');
        $this->get('/admin/affiliate/settings')->assertRedirect('/login');
        $this->get('/admin/service-orders')->assertRedirect('/login');
        $this->get('/admin/api-settings')->assertRedirect('/login');

        $admin = $this->createAdminUser();
        $this->actingAs($admin);

        $adminRoutes = [
            '/admin/dashboard',
            '/admin/domains',
            '/admin/hosting',
            '/admin/hosting/create',
            '/admin/affiliate/settings',
            '/admin/affiliate/links',
            '/admin/affiliate/campaigns',
            '/admin/affiliate/analytics',
            '/admin/affiliate/reports',
            '/admin/digital-services',
            '/admin/digital-services/create',
            '/admin/service-orders',
            '/admin/customers',
            '/admin/payments',
            '/admin/seo',
            '/admin/ai/settings',
            '/admin/api-settings',
            '/admin/system-logs',
        ];

        foreach ($adminRoutes as $url) {
            $res = $this->get($url);
            $res->assertStatus(200, "Admin route {$url} failed.");
            $this->assertStringNotContainsString('TOP-SECRET-API-TOKEN-987654', (string) $res->getContent(), "Token leaked on {$url}");
        }

        // Public page also must not leak token
        $this->assertStringNotContainsString('TOP-SECRET-API-TOKEN-987654', (string) $this->get('/domain-hosting')->getContent());

        // Admin CSV Exports return 200 CSV
        $this->get('/admin/affiliate/analytics/export')->assertStatus(200);
        $this->get('/admin/affiliate/reports/export')->assertStatus(200);
        $this->get('/admin/service-orders/export')->assertStatus(200);

        // Admin CSV Commission Report Import
        $csvContent = "report_period,campaign_code,clicks_reported,conversions_count,estimated_commission,approved_commission,currency,notes\n2026-12,marketplace-main,45,3,900000,600000,IDR,Verified Hostinger payout\n";
        $csvFile = UploadedFile::fake()->createWithContent('hostinger-commissions.csv', $csvContent);
        $this->post('/admin/affiliate/reports/import', ['csv_file' => $csvFile])->assertRedirect();

        $this->assertDatabaseHas('affiliate_reports', [
            'campaign_code' => 'marketplace-main',
            'conversions_count' => 3,
        ]);

        // Admin SEO update
        $seo = SeoPage::firstOrFail();
        $this->put(route('admin.seo.update', $seo), [
            'meta_title' => 'Updated SEO Marketplace Title',
            'meta_description' => 'Updated SEO description for Andrew.DevLog marketplace.',
        ])->assertRedirect();
        $this->assertEquals('Updated SEO Marketplace Title', $seo->fresh()->meta_title);
    }
}
