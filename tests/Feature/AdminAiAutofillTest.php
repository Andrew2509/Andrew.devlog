<?php

namespace Tests\Feature;

use App\Models\JokiService;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAiAutofillTest extends TestCase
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

    private function configureTestAiProvider(): void
    {
        config([
            'services.ai.provider' => 'aicoding',
            'services.aicoding.api_key' => 'test-secret-key-do-not-leak',
            'services.aicoding.model' => 'sonnet-55',
            'services.aicoding.base_url' => 'https://partner.api-github.com/v1',
        ]);
        Setting::clearCache();
    }

    public function test_guest_cannot_access_ai_autofill_endpoint(): void
    {
        $this->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket website company profile UMKM.',
        ])->assertStatus(401)
            ->assertJsonPath('ok', false);
    }

    public function test_all_dashboard_forms_render_ai_autofill_component_without_exposing_api_key(): void
    {
        $this->configureTestAiProvider();
        $admin = $this->createAdmin();

        $category = ServiceCategory::create([
            'name' => 'Company Profile',
            'slug' => 'company-profile',
            'order' => 1,
            'is_active' => true,
        ]);

        $jokiService = JokiService::create([
            'title' => 'Joki Web Laravel',
            'slug' => 'joki-web-laravel',
            'desc' => 'Bantuan tugas dan proyek web Laravel.',
            'icon' => 'fas fa-code',
            'price' => 'Mulai Rp 150.000',
            'order' => 1,
        ]);

        // Pricing create page must contain exact requested UI copy and all 18 existing fields
        $pricingPage = $this->actingAs($admin)->get(route('admin.pricing.create'));
        $pricingPage->assertOk()
            ->assertSee('✨ Isi Form Otomatis dengan AI')
            ->assertSee('Jelaskan paket website yang ingin kamu buat. AI akan membantu menentukan harga dan mengisi seluruh kolom secara otomatis.')
            ->assertSee('Generate &amp; Isi Semua Form', false)
            ->assertSee('Bersihkan Prompt')
            ->assertSee('name="service_category_id"', false)
            ->assertSee('name="service_name"', false)
            ->assertSee('name="short_description"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="price_type"', false)
            ->assertSee('name="billing_cycle"', false)
            ->assertSee('name="badge"', false)
            ->assertSee('name="order"', false)
            ->assertSee('name="estimated_timeline"', false)
            ->assertSee('name="warranty_info"', false)
            ->assertSee('name="button_text"', false)
            ->assertSee('name="button_link"', false)
            ->assertSee('name="features"', false)
            ->assertSee('name="exclusions"', false)
            ->assertSee('name="is_popular"', false)
            ->assertSee('name="is_visible_home"', false)
            ->assertSee('name="is_visible_pricing"', false)
            ->assertSee('name="is_joki"', false)
            ->assertDontSee('test-secret-key-do-not-leak');

        // Verify extended dashboard forms all include AI Auto-Fill cleanly
        $routes = [
            route('admin.portfolio.create'),
            route('admin.service_categories.create'),
            route('admin.templates.create'),
            route('admin.blogger.index'),
            route('admin.joki.create'),
            route('admin.joki.packages.create', $jokiService),
            route('admin.ai.knowledge.create'),
            route('admin.clients.create'),
            route('admin.sosmed.about'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('data-ai-autofill-panel', false)
                ->assertDontSee('test-secret-key-do-not-leak');
        }
    }

    public function test_pricing_autofill_populates_all_fields_uses_existing_category_and_never_saves_to_db(): void
    {
        $this->configureTestAiProvider();
        $admin = $this->createAdmin();

        $landing = ServiceCategory::create(['name' => 'Landing Page', 'slug' => 'landing-page', 'order' => 1, 'is_active' => true]);
        $compro = ServiceCategory::create(['name' => 'Company Profile', 'slug' => 'company-profile', 'order' => 2, 'is_active' => true]);
        $ecom = ServiceCategory::create(['name' => 'E-Commerce', 'slug' => 'e-commerce', 'order' => 3, 'is_active' => true]);

        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::response([
                'model' => 'sonnet-55',
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'fields' => [
                                'service_category_id' => $compro->id,
                                'service_name' => 'Company Profile UMKM Ekonomis',
                                'short_description' => 'Website profil perusahaan modern dan hemat untuk UMKM.',
                                'price' => 1250000,
                                'price_type' => 'starting',
                                'billing_cycle' => 'one_time',
                                'badge' => 'Hemat UMKM',
                                'order' => 1,
                                'estimated_timeline' => '7 Hari Kerja',
                                'warranty_info' => 'Garansi Bug 30 Hari',
                                'button_text' => 'Pesan Sekarang',
                                'button_link' => '/pesan',
                                'features' => [
                                    '5 Halaman Utama (Beranda, Tentang, Layanan, Galeri, Kontak)',
                                    'Desain Modern & Responsive Mobile-First',
                                    'Integrasi Tombol WhatsApp',
                                    'Optimasi SEO Dasar',
                                ],
                                'exclusions' => [
                                    'Belum termasuk domain .com/.id',
                                    'Belum termasuk hosting/VPS',
                                ],
                                // AI attempts to set is_popular=true even though prompt did not ask -> guard must keep default false
                                'is_popular' => true,
                                'is_visible_home' => true,
                                'is_visible_pricing' => true,
                                'is_joki' => false,
                            ],
                            'meta' => [
                                'pricing_analysis' => [
                                    'price_source' => 'market_estimate',
                                    'needs_admin_review' => true,
                                    'complexity' => 'Dasar',
                                    'estimated_effort' => '5–7 hari kerja (5 halaman statis/dinamis ringan)',
                                    'benchmark_reference' => 'Estimasi kompetitif UMKM Indonesia',
                                    'rationale' => 'Harga ekonomis Rp 1.250.000 ideal untuk 5 halaman UMKM dengan integrasi WhatsApp dan SEO dasar.',
                                ],
                            ],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket website Company Profile untuk UMKM dengan harga ekonomis. Memiliki 5 halaman, desain modern, responsive, integrasi WhatsApp, SEO dasar, dan garansi 30 hari.',
        ]);

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('form_type', 'pricing')
            ->assertJsonPath('fields.service_category_id', (string) $compro->id)
            ->assertJsonPath('fields.service_name', 'Company Profile UMKM Ekonomis')
            ->assertJsonPath('fields.price', 1250000)
            ->assertJsonPath('fields.price_type', 'starting')
            ->assertJsonPath('fields.billing_cycle', 'one_time')
            ->assertJsonPath('fields.badge', 'Hemat UMKM')
            ->assertJsonPath('fields.estimated_timeline', '7 Hari Kerja')
            ->assertJsonPath('fields.warranty_info', 'Garansi Bug 30 Hari')
            ->assertJsonPath('fields.button_text', 'Pesan Sekarang')
            ->assertJsonPath('fields.button_link', '/pesan')
            ->assertJsonPath('fields.is_popular', false)
            ->assertJsonPath('fields.is_visible_home', true)
            ->assertJsonPath('fields.is_visible_pricing', true)
            ->assertJsonPath('fields.is_joki', false)
            ->assertJsonPath('meta.pricing_analysis.needs_admin_review', true);

        // AI must NEVER save records automatically or create new categories
        $this->assertSame(0, Price::count());
        $this->assertSame(3, ServiceCategory::count());

        // Verify generated fields pass real PriceController::store() validation seamlessly when admin submits
        $fields = $response->json('fields');
        $storePayload = [
            'service_category_id' => $fields['service_category_id'],
            'service_name' => $fields['service_name'],
            'short_description' => $fields['short_description'],
            'price' => $fields['price'],
            'price_type' => $fields['price_type'],
            'billing_cycle' => $fields['billing_cycle'],
            'badge' => $fields['badge'],
            'order' => $fields['order'],
            'estimated_timeline' => $fields['estimated_timeline'],
            'warranty_info' => $fields['warranty_info'],
            'button_text' => $fields['button_text'],
            'button_link' => $fields['button_link'],
            'features' => implode("\n", $fields['features']),
            'exclusions' => implode("\n", $fields['exclusions']),
            'is_visible_home' => $fields['is_visible_home'] ? '1' : null,
            'is_visible_pricing' => $fields['is_visible_pricing'] ? '1' : null,
        ];

        $this->actingAs($admin)
            ->post(route('admin.pricing.store'), array_filter($storePayload, fn ($v) => $v !== null))
            ->assertRedirect(route('admin.pricing.index'));

        $this->assertDatabaseHas('prices', [
            'service_category_id' => $compro->id,
            'service_name' => 'Company Profile UMKM Ekonomis',
            'price' => 1250000,
        ]);
    }

    public function test_pricing_autofill_preserves_admin_explicit_price_and_rejects_hallucinated_category(): void
    {
        $this->configureTestAiProvider();
        $admin = $this->createAdmin();

        $ecom = ServiceCategory::create(['name' => 'E-Commerce', 'slug' => 'e-commerce', 'order' => 1, 'is_active' => true]);

        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::response([
                'model' => 'sonnet-55',
                'choices' => [[
                    'message' => [
                        'content' => "```json\n" . json_encode([
                            'fields' => [
                                'service_category_id' => 99999, // Hallucinated invalid ID
                                'service_name' => 'Toko Online UMKM Starter',
                                'short_description' => 'Toko online sederhana untuk UMKM.',
                                'price' => 3500000, // AI tried to override admin's Rp 1.750.000
                                'price_type' => 'fixed',
                                'billing_cycle' => 'default',
                                'features' => ['Katalog Produk', 'Checkout WhatsApp'],
                                'is_popular' => true,
                                'is_visible_home' => false,
                            ],
                        ], JSON_UNESCAPED_UNICODE) . "\n```",
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket website toko online sederhana untuk UMKM dengan harga Rp 1.750.000, jadikan paket populer, dan jangan tampil di beranda.',
        ]);

        $response->assertOk()
            ->assertJsonPath('fields.service_category_id', (string) $ecom->id)
            ->assertJsonPath('fields.price', 1750000)
            ->assertJsonPath('fields.billing_cycle', '')
            ->assertJsonPath('fields.is_popular', true)
            ->assertJsonPath('fields.is_visible_home', false)
            ->assertJsonPath('meta.pricing_analysis.price_source', 'admin_specified')
            ->assertJsonPath('meta.pricing_analysis.needs_admin_review', false);

        $this->assertSame(1, ServiceCategory::count());
    }

    public function test_extended_dashboard_forms_generate_sanitized_outputs(): void
    {
        $this->configureTestAiProvider();
        $admin = $this->createAdmin();

        $jokiService = JokiService::create([
            'title' => 'Joki Web Laravel',
            'slug' => 'joki-web-laravel',
            'desc' => 'Joki aplikasi web Laravel.',
            'icon' => 'fas fa-code',
            'order' => 1,
        ]);

        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::sequence()
                ->push(['model' => 'sonnet-55', 'choices' => [['message' => ['content' => json_encode([
                    'fields' => [
                        'title' => 'Sistem Kasir Kopi Nusantara',
                        'category' => 'Web Application',
                        'link' => 'https://fabricated-demo.example.com', // Must be stripped because not in prompt
                        'description' => 'Aplikasi POS berbasis web untuk operasional kedai kopi.',
                        'is_featured' => true,
                    ],
                ])]]]], 200)
                ->push(['model' => 'sonnet-55', 'choices' => [['message' => ['content' => json_encode([
                    'fields' => [
                        'name' => 'SaaS Modern Starter',
                        'type' => 'landing_page',
                        'tags' => ['SaaS', 'Tailwind', 'Responsive'],
                        'content_type' => 'html',
                        'content' => '<section><h1>SaaS Starter</h1></section>',
                        'status' => true,
                        'is_new_tab' => true,
                    ],
                ])]]]], 200)
                ->push(['model' => 'sonnet-55', 'choices' => [['message' => ['content' => json_encode([
                    'fields' => [
                        'title' => '7 Manfaat Website Company Profile untuk UMKM',
                        'labels' => 'UMKM, Website, SEO',
                        'meta_description' => 'Pelajari 7 manfaat penting memiliki website company profile untuk meningkatkan kredibilitas UMKM.',
                        'excerpt' => 'Website company profile membantu UMKM tampil lebih profesional.',
                        'content_html' => '<h2>Kenapa UMKM Butuh Website?</h2><p>Konten artikel.</p><script>alert(1)</script>',
                    ],
                ])]]]], 200)
                ->push(['model' => 'sonnet-55', 'choices' => [['message' => ['content' => json_encode([
                    'fields' => [
                        'title' => 'Paket CRUD Multi-Role',
                        'price' => 'Rp 650.000',
                        'order' => 2,
                        'desc' => 'Sistem CRUD Laravel lengkap dengan login multi-role.',
                        'features' => ['CRUD Lengkap', 'Login Multi-Role', 'Penjelasan Alur Kode'],
                    ],
                ])]]]], 200),
        ]);

        // 1. Portfolio
        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'portfolio',
            'prompt' => 'Proyek sistem kasir kedai kopi berbasis web, tandai sebagai proyek unggulan.',
        ])->assertOk()
            ->assertJsonPath('fields.title', 'Sistem Kasir Kopi Nusantara')
            ->assertJsonPath('fields.link', '')
            ->assertJsonPath('fields.is_featured', true);

        // 2. Template
        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'template',
            'prompt' => 'Buatkan template HTML landing page SaaS modern.',
        ])->assertOk()
            ->assertJsonPath('fields.type', 'landing_page')
            ->assertJsonPath('fields.content_type', 'html')
            ->assertJsonPath('fields.tags.0', 'SaaS');

        // 3. Blog article (must strip <script> tags cleanly)
        $blogRes = $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'blog_article',
            'prompt' => 'Buatkan artikel SEO tentang manfaat website company profile untuk UMKM.',
        ])->assertOk()
            ->assertJsonPath('fields.title', '7 Manfaat Website Company Profile untuk UMKM');
        $this->assertStringNotContainsString('<script>', (string) $blogRes->json('fields.content_html'));

        // 4. Joki Package with parent service context
        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'joki_package',
            'prompt' => 'Buatkan paket joki CRUD Laravel multi-role.',
            'context' => ['joki_service_id' => $jokiService->id],
        ])->assertOk()
            ->assertJsonPath('fields.title', 'Paket CRUD Multi-Role')
            ->assertJsonPath('fields.price', 'Rp 650.000');
    }

    public function test_handles_missing_api_key_and_malformed_ai_json_gracefully(): void
    {
        $admin = $this->createAdmin();

        // Missing API key -> HTTP 422 with clean guidance
        config([
            'services.ai.provider' => 'aicoding',
            'services.aicoding.api_key' => '',
        ]);
        Setting::clearCache();

        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket landing page UMKM ekonomis.',
        ])->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'MISSING_API_KEY')
            ->assertJsonStructure(['ok', 'error_code', 'message', 'settings_url']);

        // Non-JSON response -> HTTP 422 INVALID_JSON_OUTPUT (never 502 so hosting/CDN proxies don't replace JSON body)
        $this->configureTestAiProvider();
        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::response([
                'model' => 'sonnet-55',
                'choices' => [['message' => ['content' => 'Maaf, saya tidak bisa membuat JSON saat ini.']]],
            ], 200),
        ]);

        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket landing page UMKM ekonomis.',
        ])->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error_code', 'INVALID_JSON_OUTPUT');
    }

    public function test_autofill_repairs_think_tags_raw_newlines_truncated_json_and_response_format_400(): void
    {
        $this->configureTestAiProvider();
        $admin = $this->createAdmin();

        $compro = ServiceCategory::create(['name' => 'Company Profile', 'slug' => 'company-profile', 'order' => 1, 'is_active' => true]);

        // Simulate provider rejecting response_format with HTTP 400, then returning <think> + raw newline + truncated closing brace
        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'response_format is not supported by this model']], 400)
                ->push([
                    'model' => 'sonnet-55',
                    'choices' => [[
                        'message' => [
                            'content' => "<think>Drafting {\"test\": 1} before final answer...</think>\n{\"fields\": {\"service_category_id\": {$compro->id}, \"service_name\": \"Company Profile UMKM\", \"short_description\": \"Website modern\nuntuk UMKM.\", \"price\": 1200000, \"features\": [\"5 Halaman\", \"WhatsApp\",",
                        ],
                    ]],
                ], 200),
        ]);

        $this->actingAs($admin)->postJson(route('admin.ai.autofill'), [
            'form_type' => 'pricing',
            'prompt' => 'Buatkan paket website company profile UMKM ekonomis.',
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('fields.service_category_id', (string) $compro->id)
            ->assertJsonPath('fields.service_name', 'Company Profile UMKM')
            ->assertJsonPath('fields.price', 1200000);
    }
}
