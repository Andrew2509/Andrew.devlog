<?php

namespace Tests\Feature;

use App\Models\DomainExtension;
use App\Models\DomainSearchLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\HostingerDomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DomainCheckerTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET_TEST_TOKEN = 'hostinger-super-secret-token-never-expose-998877';

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Studio',
            'email' => 'admin@andrewdevlog.test',
            'password' => bcrypt('secret1234'),
        ]);
    }

    private function configureHostingerToken(string $token = self::SECRET_TEST_TOKEN): void
    {
        config([
            'services.hostinger.api_token' => $token,
            'services.hostinger.base_url' => 'https://developers.hostinger.com',
            'services.hostinger.timeout' => 10,
            'services.hostinger.purchase_base_url' => 'https://www.hostinger.com/domain-name-search',
        ]);
        Setting::clearCache();
        HostingerDomainService::forgetPricingCache();
    }

    private function fakeCatalogResponse(): array
    {
        return [
            [
                'id' => 'hostingercoid-domain-com',
                'name' => '.COM Domain',
                'category' => 'DOMAIN',
                'prices' => [
                    [
                        'id' => 'hostingercoid-domain-com-idr-1y',
                        'name' => '.COM Domain (billed every year)',
                        'currency' => 'IDR',
                        'price' => 20990000,
                        'first_period_price' => 15990000,
                        'period' => 1,
                        'period_unit' => 'year',
                    ],
                ],
            ],
            [
                'id' => 'hostingercoid-domaintransfer-com',
                'name' => '.COM Domain Transfer',
                'category' => 'DOMAIN',
                'prices' => [
                    [
                        'id' => 'hostingercoid-domaintransfer-com-idr-na',
                        'currency' => 'IDR',
                        'price' => 17390000,
                        'first_period_price' => 0,
                        'period' => 0,
                        'period_unit' => '',
                    ],
                ],
            ],
            [
                'id' => 'hostingercoid-domain-id',
                'name' => '.ID Domain',
                'category' => 'DOMAIN',
                'prices' => [
                    [
                        'id' => 'hostingercoid-domain-id-idr-1y',
                        'currency' => 'IDR',
                        'price' => 25290000,
                        'first_period_price' => 21090000,
                        'period' => 1,
                        'period_unit' => 'year',
                    ],
                ],
            ],
            [
                'id' => 'hostingercoid-domain-net',
                'name' => '.NET Domain',
                'category' => 'DOMAIN',
                'prices' => [
                    [
                        'id' => 'hostingercoid-domain-net-idr-1y',
                        'currency' => 'IDR',
                        'price' => 31290000,
                        'first_period_price' => 26090000,
                        'period' => 1,
                        'period_unit' => 'year',
                    ],
                ],
            ],
            [
                'id' => 'hostingercoid-domain-coid',
                'name' => '.CO.ID Domain',
                'category' => 'DOMAIN',
                'prices' => [
                    [
                        'id' => 'hostingercoid-domain-coid-idr-1y',
                        'currency' => 'IDR',
                        'price' => 29990000,
                        'first_period_price' => 29990000,
                        'period' => 1,
                        'period_unit' => 'year',
                    ],
                ],
            ],
        ];
    }

    public function test_public_domain_checker_page_renders_seo_copy_extensions_and_never_exposes_token(): void
    {
        $this->configureHostingerToken();

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/catalog*' => Http::response($this->fakeCatalogResponse(), 200),
        ]);

        $response = $this->get(route('domain.checker'));

        $response->assertOk()
            ->assertSee('Domain Checker - Cek Harga dan Ketersediaan Domain | Andrew.DevLog')
            ->assertSee('Cek ketersediaan dan harga domain dengan mudah melalui Andrew.DevLog.')
            ->assertSee('Cari Domain')
            ->assertSee('Impianmu')
            ->assertSee('.com')
            ->assertSee('.co.id')
            ->assertSee('.my.id')
            ->assertSee('.web.id')
            ->assertSee('Rp159.900')
            ->assertSee('https://www.hostinger.com/domains')
            ->assertSee('FAQPage')
            ->assertSee('BreadcrumbList')
            ->assertDontSee(self::SECRET_TEST_TOKEN);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/domain-checker');
    }

    public function test_check_available_domain_multiple_extensions_without_tld_and_with_official_pricing(): void
    {
        $this->configureHostingerToken();

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/catalog*' => Http::response($this->fakeCatalogResponse(), 200),
            'https://developers.hostinger.com/api/domains/v1/availability' => Http::response([
                ['domain' => 'andrewdevlog.com', 'is_available' => true, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                ['domain' => 'andrewdevlog.id', 'is_available' => true, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                ['domain' => 'andrewdevlog.co.id', 'is_available' => true, 'is_alternative' => false, 'is_premium' => false, 'restriction' => 'co_id_legal_documents'],
            ], 200),
        ]);

        // Test case 1, 3, 4, 11, 13, 15: bare name without TLD, multiple extensions, official registration + renewal + transfer prices & Hostinger purchase URL
        $res = $this->postJson(route('api.domain.check'), [
            'domain' => 'andrewdevlog',
            'tlds' => ['com', 'id', 'co.id'],
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('sld', 'andrewdevlog')
            ->assertJsonPath('primary.domain', 'andrewdevlog.com')
            ->assertJsonPath('primary.status', 'AVAILABLE')
            ->assertJsonPath('primary.purchase_url', 'https://www.hostinger.com/domain-name-search?domain=andrewdevlog.com')
            ->assertJsonPath('primary.pricing.registration_price', 159900)
            ->assertJsonPath('primary.pricing.renewal_price', 209900)
            ->assertJsonPath('primary.pricing.transfer_price', 173900)
            ->assertJsonPath('primary.pricing.has_promo', true)
            ->assertJsonPath('primary.pricing.is_official_api', true)
            ->assertJsonPath('summary.total', 3)
            ->assertJsonPath('summary.available', 3)
            ->assertJsonPath('summary.taken', 0);

        $this->assertStringNotContainsString(self::SECRET_TEST_TOKEN, (string) $res->getContent());

        // Second identical request should hit cache cleanly
        $cached = $this->getJson(route('api.domain.check', ['domain' => 'andrewdevlog', 'tlds' => 'com,id,co.id']));
        $cached->assertOk()->assertJsonPath('meta.from_cache', true);

        // Search logs persisted safely
        $this->assertDatabaseHas('domain_search_logs', [
            'domain_label' => 'andrewdevlog',
            'available_count' => 3,
        ]);
    }

    public function test_check_taken_domain_with_extension_hides_purchase_button_and_returns_verified_alternatives(): void
    {
        $this->configureHostingerToken();

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/catalog*' => Http::response($this->fakeCatalogResponse(), 200),
            'https://developers.hostinger.com/api/domains/v1/availability' => Http::sequence()
                ->push([
                    ['domain' => 'google.com', 'is_available' => false, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                    ['domain' => 'google.net', 'is_available' => false, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                    ['domain' => 'google.id', 'is_available' => true, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                ], 200)
                ->push([
                    ['domain' => 'google.tech', 'is_available' => true, 'is_alternative' => false, 'is_premium' => false, 'restriction' => null],
                ], 200),
            'https://developers.hostinger.com/api/domains/v1/availability/alternatives-from-domain' => Http::response([
                ['domain' => 'mygooglehub.com', 'is_available' => true, 'is_premium' => false],
                ['domain' => 'googleworks.id', 'is_available' => true, 'is_premium' => false],
            ], 200),
        ]);

        // Test case 2, 5, 15: domain with extension (including https://www. normalization)
        $res = $this->postJson(route('api.domain.check'), [
            'domain' => 'https://www.google.com/search',
            'tlds' => ['com', 'net', 'id'],
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('primary.domain', 'google.com')
            ->assertJsonPath('primary.status', 'TAKEN')
            ->assertJsonPath('primary.purchase_url', null);

        $alternatives = $res->json('alternatives');
        $this->assertNotEmpty($alternatives);
        foreach ($alternatives as $alt) {
            $this->assertSame('AVAILABLE', $alt['status']);
            $this->assertNotEmpty($alt['purchase_url']);
        }
    }

    public function test_input_validation_rejects_empty_spaces_invalid_chars_and_length(): void
    {
        $this->configureHostingerToken();

        // Test case 7: Empty input
        $this->postJson(route('api.domain.check'), ['domain' => ''])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'EMPTY_DOMAIN');

        // Test case 6: Spaces
        $this->postJson(route('api.domain.check'), ['domain' => 'nama bisnis'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_WHITESPACE');

        // Test case 6: Invalid characters
        $this->postJson(route('api.domain.check'), ['domain' => 'bisnis_@#$.com'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_CHARACTERS');

        // Test case 6: Leading/trailing hyphen
        $this->postJson(route('api.domain.check'), ['domain' => '-invalid'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_HYPHEN');

        // Test case 6: Too short
        $this->postJson(route('api.domain.check'), ['domain' => 'a'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_LENGTH');
    }

    public function test_handles_invalid_token_timeout_and_unreachable_hostinger_api_without_leaking_secret(): void
    {
        $this->configureHostingerToken();

        // Pre-seed empty sync timestamp so catalog auto-sync doesn't intercept availability fakes
        DomainExtension::query()->update(['api_synced_at' => now()]);
        HostingerDomainService::forgetPricingCache();

        // Test case 8: Invalid API Token (401)
        Http::fake([
            'https://developers.hostinger.com/api/domains/v1/availability' => Http::response(['message' => 'Unauthenticated'], 401),
        ]);

        $res401 = $this->postJson(route('api.domain.check'), ['domain' => 'tokentest', 'tlds' => ['com']]);
        $res401->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'INVALID_API_TOKEN')
            ->assertJsonPath('results.0.status', 'ERROR');
        $this->assertStringNotContainsString(self::SECRET_TEST_TOKEN, (string) $res401->getContent());
    }

    public function test_handles_api_timeout_and_redacts_token_from_logs(): void
    {
        $this->configureHostingerToken();
        DomainExtension::query()->update(['api_synced_at' => now()]);
        HostingerDomainService::forgetPricingCache();

        // Test case 9: API Timeout (ConnectionException)
        Http::fake([
            'https://developers.hostinger.com/api/domains/v1/availability' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out with token ' . self::SECRET_TEST_TOKEN);
            },
        ]);

        $resTimeout = $this->postJson(route('api.domain.check'), ['domain' => 'timeouttest', 'tlds' => ['com']]);
        $resTimeout->assertStatus(504)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'API_TIMEOUT');
        $this->assertStringNotContainsString(self::SECRET_TEST_TOKEN, (string) $resTimeout->getContent());

        // Verify token is also redacted in logged DB error
        $timeoutLog = DomainSearchLog::where('domain_label', 'timeouttest')->firstOrFail();
        $this->assertStringNotContainsString(self::SECRET_TEST_TOKEN, (string) $timeoutLog->error_message);
    }

    public function test_handles_unreachable_hostinger_api_server_error(): void
    {
        $this->configureHostingerToken();
        DomainExtension::query()->update(['api_synced_at' => now()]);
        HostingerDomainService::forgetPricingCache();

        // Test case 10: Upstream 500 server unreachable
        Http::fake([
            'https://developers.hostinger.com/api/domains/v1/availability' => Http::response(['message' => 'Server Error'], 500),
        ]);

        $this->postJson(route('api.domain.check'), ['domain' => 'downhost', 'tlds' => ['com']])
            ->assertStatus(502)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'HTTP_500');
    }

    public function test_pricing_endpoint_distinguishes_api_manual_and_unavailable_prices_honestly(): void
    {
        $this->configureHostingerToken('');

        // Test case 12 & 14: No API price and no renewal -> clearly marked unavailable ("Harga belum tersedia")
        DomainExtension::where('tld', 'com')->update([
            'api_registration_price' => 159900,
            'api_renewal_price' => null, // Renewal unavailable
            'api_synced_at' => now(),
            'use_manual_pricing' => false,
        ]);

        DomainExtension::where('tld', 'id')->update([
            'api_registration_price' => null,
            'api_renewal_price' => null,
            'manual_registration_price' => 210000,
            'manual_renewal_price' => 255000,
            'manual_updated_at' => now(),
            'use_manual_pricing' => true,
        ]);

        DomainExtension::where('tld', 'biz')->update([
            'api_registration_price' => null,
            'api_renewal_price' => null,
            'manual_registration_price' => null,
            'manual_renewal_price' => null,
            'use_manual_pricing' => false,
        ]);

        HostingerDomainService::forgetPricingCache();

        $res = $this->getJson(route('api.domain.pricing'))->assertOk()->assertJsonPath('ok', true);
        $byTld = collect($res->json('extensions'))->keyBy('tld');

        $this->assertTrue($byTld['com']['is_official_api']);
        $this->assertSame(159900, $byTld['com']['registration_price']);
        $this->assertNull($byTld['com']['renewal_price']);

        $this->assertTrue($byTld['id']['is_manual']);
        $this->assertFalse($byTld['id']['is_official_api']);
        $this->assertStringContainsString('Manual', $byTld['id']['source_label']);

        $this->assertFalse($byTld['biz']['has_price']);
        $this->assertSame('Harga belum tersedia', $byTld['biz']['source_label']);
    }

    public function test_admin_domain_management_sync_stats_extensions_and_secret_protection(): void
    {
        $admin = $this->createAdmin();
        $this->configureHostingerToken();

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/catalog*' => Http::response($this->fakeCatalogResponse(), 200),
        ]);

        // Guest blocked
        $this->get(route('admin.domains.index'))->assertRedirect(route('login'));

        // Sync pricing from official Hostinger Catalog API
        $this->actingAs($admin)
            ->post(route('admin.domains.sync_pricing'))
            ->assertRedirect(route('admin.domains.index'));

        $com = DomainExtension::where('tld', 'com')->firstOrFail();
        $this->assertSame(159900, $com->api_registration_price);
        $this->assertSame(209900, $com->api_renewal_price);
        $this->assertSame(173900, $com->api_transfer_price);
        $this->assertTrue($com->api_has_promo);

        // Connection test endpoint
        $this->actingAs($admin)
            ->postJson(route('admin.domains.test_connection'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'connected');

        // Save all 4 provider fields in Admin Panel & ensure they override .env cleanly while never echoing token
        $this->actingAs($admin)->post(route('admin.domains.settings.update'), [
            'hostinger_api_token' => 'Bearer SECRET-DB-TOKEN-12345',
            'hostinger_api_base_url' => 'https://developers.hostinger.com/',
            'hostinger_api_timeout' => 20,
            'hostinger_purchase_base_url' => 'https://www.hostinger.com/id/domain-murah',
        ])->assertRedirect(route('admin.domains.index'));

        $this->assertSame('SECRET-DB-TOKEN-12345', Setting::getValue('hostinger_api_token'));
        $this->assertSame('https://developers.hostinger.com', Setting::getValue('hostinger_api_base_url'));
        $this->assertSame('20', Setting::getValue('hostinger_api_timeout'));
        $this->assertSame('https://www.hostinger.com/id/domain-murah', Setting::getValue('hostinger_purchase_base_url'));

        $service = app(HostingerDomainService::class);
        $this->assertSame('settings', $service->getTokenSource());
        $this->assertSame('SECRET-DB-TOKEN-12345', $service->getApiToken());
        $this->assertSame('https://developers.hostinger.com', $service->getBaseUrl());
        $this->assertSame(20, $service->getTimeout());
        $this->assertSame('https://www.hostinger.com/id/domain-murah?domain=andrewdevlog.com', $service->buildPurchaseUrl('andrewdevlog.com'));

        $adminPage = $this->actingAs($admin)->get(route('admin.domains.index'));
        $adminPage->assertOk()
            ->assertSee('Provider Domain API — Hostinger')
            ->assertSee('HOSTINGER_API_TOKEN')
            ->assertSee('HOSTINGER_API_BASE_URL')
            ->assertSee('HOSTINGER_DOMAIN_PURCHASE_URL')
            ->assertDontSee(self::SECRET_TEST_TOKEN)
            ->assertDontSee('SECRET-DB-TOKEN-12345');

        // Clearing DB token cleanly falls back to .env
        $this->actingAs($admin)->post(route('admin.domains.settings.update'), [
            'clear_hostinger_api_token' => '1',
            'hostinger_api_base_url' => 'https://developers.hostinger.com',
            'hostinger_api_timeout' => 15,
            'hostinger_purchase_base_url' => 'https://www.hostinger.com/domain-name-search',
        ])->assertRedirect(route('admin.domains.index'));

        $this->assertSame('env', $service->getTokenSource());
        $this->assertSame(self::SECRET_TEST_TOKEN, $service->getApiToken());

        // Toggle extension & update manual fallback price
        $this->actingAs($admin)
            ->postJson(route('admin.domains.extensions.toggle', $com), ['field' => 'is_active'])
            ->assertOk()
            ->assertJson(['success' => true, 'is_active' => false]);

        $this->actingAs($admin)
            ->put(route('admin.domains.extensions.update', $com), [
                'category' => 'popular',
                'sort_order' => 1,
                'is_active' => '1',
                'is_popular' => '1',
                'use_manual_pricing' => '1',
                'manual_registration_price' => 165000,
                'manual_renewal_price' => 215000,
                'manual_note' => 'Verifikasi promo Q4',
            ])->assertRedirect(route('admin.domains.index'));

        $com->refresh();
        $this->assertTrue($com->is_active);
        $this->assertTrue($com->use_manual_pricing);
        $this->assertSame(165000, $com->manual_registration_price);
    }

    public function test_suggestions_endpoint_returns_verified_available_alternatives(): void
    {
        $this->configureHostingerToken();
        DomainExtension::query()->update(['api_synced_at' => now()]);
        HostingerDomainService::forgetPricingCache();

        Http::fake([
            'https://developers.hostinger.com/api/domains/v1/availability' => Http::response([
                ['domain' => 'tokoku.net', 'is_available' => true, 'is_premium' => false],
                ['domain' => 'tokoku.org', 'is_available' => false, 'is_premium' => false],
                ['domain' => 'tokoku.id', 'is_available' => true, 'is_premium' => false],
            ], 200),
            'https://developers.hostinger.com/api/domains/v1/availability/alternatives-from-domain' => Http::response([
                ['domain' => 'tokokuapp.com', 'is_available' => true, 'is_premium' => false],
            ], 200),
        ]);

        $res = $this->getJson(route('api.domain.suggestions', ['domain' => 'tokoku.com', 'limit' => 4]));
        $res->assertOk()
            ->assertJsonPath('ok', true);

        $domains = collect($res->json('suggestions'))->pluck('domain')->all();
        $this->assertContains('tokoku.net', $domains);
        $this->assertContains('tokoku.id', $domains);
        $this->assertNotContains('tokoku.org', $domains);
    }
}
