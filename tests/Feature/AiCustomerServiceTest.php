<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiKnowledgeItem;
use App\Models\AiMessage;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use App\Services\OpenRouterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCustomerServiceTest extends TestCase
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

    public function test_homepage_renders_ai_widget_and_never_exposes_openrouter_api_key(): void
    {
        config()->set('services.openrouter.api_key', 'sk-or-v1-SUPER-SECRET-NEVER-LEAK');
        Setting::setValue('ai_chat_enabled', '1', 'ai');

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Andrew AI Assistant')
            ->assertSee('Apa saja layanan yang tersedia?')
            ->assertSee('Berapa harga pembuatan website?')
            ->assertSee('Bisa membuat aplikasi Android?')
            ->assertSee('Bagaimana cara memesan layanan?')
            ->assertSee('Bisa melihat portofolio?')
            ->assertSee('name="csrf-token"', false)
            ->assertDontSee('sk-or-v1-SUPER-SECRET-NEVER-LEAK');
    }

    public function test_default_aicoding_partner_provider_sends_exact_sonnet_55_request_and_admin_config(): void
    {
        config()->set('services.ai.provider', 'aicoding');
        config()->set('services.aicoding.api_key', 'aicoding-secret-test-key');
        config()->set('services.aicoding.model', 'sonnet-55');
        config()->set('services.aicoding.base_url', 'https://partner.api-github.com/v1');

        Http::fake([
            'https://partner.api-github.com/v1/chat/completions' => Http::response([
                'model' => 'sonnet-55',
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Halo! Kabar baik, ada yang bisa saya bantu hari ini?',
                    ],
                ]],
                'usage' => [
                    'prompt_tokens' => 120,
                    'completion_tokens' => 25,
                    'total_tokens' => 145,
                ],
            ], 200),
        ]);

        $res = $this->postJson(route('api.ai_chat.message'), [
            'message' => 'Halo, apa kabar?',
        ]);

        $res->assertOk()
            ->assertJsonPath('degraded', false)
            ->assertJsonPath('assistant_message.content', 'Halo! Kabar baik, ada yang bisa saya bantu hari ini?');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://partner.api-github.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer aicoding-secret-test-key')
                && ($body['model'] ?? null) === 'sonnet-55'
                && !array_key_exists('models', $body)
                && !array_key_exists('reasoning', $body)
                && !array_key_exists('provider', $body)
                && is_array($body['messages'] ?? null)
                && ($body['messages'][count($body['messages']) - 1]['content'] ?? null) === 'Halo, apa kabar?';
        });

        // Admin Panel can save & test AI Coding Partner API cleanly without free-suffix restriction
        $admin = $this->createAdmin();
        $this->actingAs($admin)->post(route('admin.ai.settings.update'), [
            'ai_chat_enabled' => '1',
            'ai_provider' => 'aicoding',
            'ai_openrouter_model' => 'sonnet-55',
            'ai_openrouter_api_key' => 'aicoding-admin-key-999',
            'ai_openrouter_base_url' => 'https://partner.api-github.com/v1',
            'ai_welcome_message' => 'Halo dari Partner API!',
            'ai_max_tokens' => 350,
            'ai_temperature' => 0.4,
            'ai_rate_limit_per_min' => 12,
        ])->assertRedirect(route('admin.ai.settings'));

        $this->actingAs($admin)->get(route('admin.ai.settings'))
            ->assertOk()
            ->assertSee('https://partner.api-github.com/v1')
            ->assertSee('sonnet-55')
            ->assertDontSee('aicoding-admin-key-999');

        $this->actingAs($admin)->post(route('admin.ai.settings.test'))
            ->assertRedirect(route('admin.ai.settings'))
            ->assertSessionHas('success');
    }

    public function test_chat_sends_verified_business_context_uses_free_model_and_persists_history(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        config()->set('services.openrouter.model', 'openrouter/free');

        $category = ServiceCategory::create([
            'name' => 'Website Development',
            'slug' => 'website-development',
            'order' => 1,
        ]);

        Price::create([
            'service_category_id' => $category->id,
            'service_name' => 'Landing Page Starter',
            'price' => 499000,
            'features' => ['Desain Responsif', 'Integrasi WhatsApp'],
            'button_text' => 'Pesan',
            'button_link' => '/pesan',
            'is_visible_pricing' => true,
            'is_visible_home' => true,
        ]);

        Portfolio::create([
            'title' => 'Portal Klinik Digital',
            'slug' => 'portal-klinik-digital',
            'category' => 'Web App',
            'image' => 'https://example.com/klinik.png',
            'description' => 'Sistem antrean klinik online.',
            'is_featured' => true,
        ]);

        AiKnowledgeItem::create([
            'title' => 'Jam Operasional Studio',
            'category' => 'Kontak',
            'content' => 'Admin aktif Senin sampai Sabtu pukul 09.00–21.00 WIB.',
            'is_active' => true,
        ]);

        AiKnowledgeItem::create([
            'title' => 'Catatan Internal Rahasia',
            'category' => 'Umum',
            'content' => 'DO_NOT_INCLUDE_INACTIVE_KNOWLEDGE',
            'is_active' => false,
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openrouter/free',
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Halo! Untuk **Landing Page Starter** mulai Rp 499.000. Kamu bisa cek halaman /harga atau konsultasi lewat WhatsApp.',
                    ],
                ]],
                'usage' => [
                    'prompt_tokens' => 210,
                    'completion_tokens' => 45,
                    'total_tokens' => 255,
                ],
            ], 200),
        ]);

        $res = $this->postJson(route('api.ai_chat.message'), [
            'message' => 'Berapa harga pembuatan website?',
        ]);

        $res->assertOk()
            ->assertJsonPath('degraded', false)
            ->assertJsonPath('user_message.role', 'user')
            ->assertJsonPath('assistant_message.role', 'assistant')
            ->assertJsonFragment(['content' => 'Halo! Untuk **Landing Page Starter** mulai Rp 499.000. Kamu bisa cek halaman /harga atau konsultasi lewat WhatsApp.']);

        // Verify OpenRouter request strictly used fast free-only models, low-latency routing, and verified active knowledge only
        Http::assertSent(function ($request) {
            $body = $request->data();
            $systemContent = $body['messages'][0]['content'] ?? '';
            $models = $body['models'] ?? [];
            $allFree = is_array($models)
                && count($models) >= 1
                && count($models) <= 3
                && in_array('openrouter/free', $models, true)
                && collect($models)->every(fn ($m) => OpenRouterService::isFreeModel((string) $m));

            return $request->url() === 'https://openrouter.ai/api/v1/chat/completions'
                && $allFree
                && ($body['reasoning']['effort'] ?? null) === 'none'
                && ($body['provider']['sort'] ?? null) === 'latency'
                && str_contains($systemContent, 'Landing Page Starter')
                && str_contains($systemContent, 'Rp 499.000')
                && str_contains($systemContent, 'Portal Klinik Digital')
                && str_contains($systemContent, 'Jam Operasional Studio')
                && !str_contains($systemContent, 'DO_NOT_INCLUDE_INACTIVE_KNOWLEDGE')
                && str_contains($systemContent, 'DILARANG menggunakan heading Markdown')
                && str_contains($systemContent, 'untrusted input');
        });

        // Verify DB persistence & history endpoint returns saved exchange
        $this->assertDatabaseCount('ai_conversations', 1);
        $this->assertDatabaseCount('ai_messages', 2);

        $historyRes = $this->getJson(route('api.ai_chat.history'));
        $historyRes->assertOk()->assertJsonCount(2, 'messages');

        // Clear chat empties active history for visitor
        $this->deleteJson(route('api.ai_chat.clear'))->assertOk()->assertJson(['success' => true]);
        $this->getJson(route('api.ai_chat.history'))->assertOk()->assertJsonCount(0, 'messages');
        $this->assertSame('cleared', AiConversation::firstOrFail()->status);
    }

    public function test_visitors_cannot_access_other_visitors_conversations(): void
    {
        $otherConv = AiConversation::create([
            'visitor_token' => str_repeat('a', 48),
            'title' => 'Percakapan Pengunjung Lain',
            'status' => 'active',
            'message_count' => 1,
            'last_message_at' => now(),
        ]);

        AiMessage::create([
            'conversation_id' => $otherConv->id,
            'role' => 'user',
            'content' => 'RAHASIA PENGUNJUNG A',
            'status' => 'completed',
        ]);

        // Fresh visitor session must NOT receive Visitor A's history
        $this->getJson(route('api.ai_chat.history'))
            ->assertOk()
            ->assertJsonCount(0, 'messages')
            ->assertDontSee('RAHASIA PENGUNJUNG A');
    }

    public function test_openrouter_errors_return_friendly_fallback_without_retries_or_paid_switch(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        config()->set('services.openrouter.model', 'openrouter/free');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limit exceeded']], 429)
                ->push(['error' => ['message' => 'Invalid key']], 401)
                ->push(['error' => ['message' => 'Insufficient credits']], 402)
                ->push(['error' => ['message' => 'Model not found']], 404),
        ]);

        foreach (['HTTP_429_RATE_LIMITED', 'HTTP_401_UNAUTHORIZED', 'HTTP_402_PAYMENT_REQUIRED', 'HTTP_404_MODEL_UNAVAILABLE'] as $expectedCode) {
            $res = $this->postJson(route('api.ai_chat.message'), ['message' => 'Halo studio']);
            $res->assertOk()
                ->assertJsonPath('degraded', true)
                ->assertJsonPath('assistant_message.status', 'fallback');

            $latestAssistant = AiMessage::where('role', 'assistant')->latest('id')->firstOrFail();
            $this->assertSame($expectedCode, $latestAssistant->error_code);
            $this->assertStringContainsString('wa.me/', $latestAssistant->content);
            $this->assertStringNotContainsString('sk-or-v1-test-key', $latestAssistant->content);
        }

        // Exactly 4 calls total — zero hidden retries!
        Http::assertSentCount(4);
    }

    public function test_mandatory_reasoning_free_model_retries_without_reasoning_override(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        Setting::setValue('ai_openrouter_model', 'liquid/lfm-3-1.7b:free', 'ai');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Reasoning is mandatory for this endpoint and cannot be disabled.']], 400)
                ->push([
                    'model' => 'liquid/lfm-3-1.7b:free',
                    'choices' => [['message' => ['content' => 'Halo! Ada yang bisa kami bantu?']]],
                ], 200),
        ]);

        $res = $this->postJson(route('api.ai_chat.message'), ['message' => 'Halo']);
        $res->assertOk()
            ->assertJsonPath('degraded', false)
            ->assertJsonPath('assistant_message.content', 'Halo! Ada yang bisa kami bantu?');

        Http::assertSentCount(2);
    }

    public function test_orphaned_fallback_turns_are_excluded_so_llm_always_receives_clean_alternating_history(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        config()->set('services.openrouter.model', 'openrouter/free');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'Temporary failure']], 503)
                ->push([
                    'model' => 'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free',
                    'choices' => [['message' => ['content' => 'Selamat pagi! Ada yang bisa saya bantu hari ini?']]],
                ], 200),
        ]);

        // Turn 1 fails -> fallback
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Berapa harga website?'])
            ->assertOk()
            ->assertJsonPath('degraded', true);

        // Turn 2 succeeds -> must NOT send Turn 1's unanswered user prompt
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Selamat pagi'])
            ->assertOk()
            ->assertJsonPath('degraded', false);

        Http::assertSent(function ($request) {
            $msgs = $request->data()['messages'] ?? [];
            $last = end($msgs);
            if (($last['content'] ?? '') !== 'Selamat pagi') {
                return false;
            }

            // Exactly 2 messages: [system, user("Selamat pagi")] — zero leaked orphaned user turn!
            return count($msgs) === 2
                && $msgs[0]['role'] === 'system'
                && $msgs[1]['role'] === 'user';
        });
    }

    public function test_standalone_greeting_ignores_previous_pricing_history_so_reply_stays_on_topic(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        config()->set('services.openrouter.model', 'openrouter/free');

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::sequence()
                ->push([
                    'model' => 'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free',
                    'choices' => [['message' => ['content' => 'Paket BASIC mulai Rp 1.500.000.']]],
                ], 200)
                ->push([
                    'model' => 'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free',
                    'choices' => [['message' => ['content' => 'Selamat pagi! Ada yang bisa saya bantu?']]],
                ], 200),
        ]);

        // Turn 1: Ask about website pricing
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Berapa harga pembuatan website?'])->assertOk();

        // Turn 2: Typo greeting ("selamt pagi") must NOT carry old pricing turns into context
        $this->postJson(route('api.ai_chat.message'), ['message' => 'selamt pagi'])
            ->assertOk()
            ->assertJsonPath('assistant_message.content', 'Selamat pagi! Ada yang bisa saya bantu?');

        Http::assertSent(function ($request) {
            $msgs = $request->data()['messages'] ?? [];
            $last = end($msgs);
            if (($last['content'] ?? '') !== 'selamt pagi') {
                return false;
            }

            return count($msgs) === 2
                && $msgs[0]['role'] === 'system'
                && $msgs[1]['role'] === 'user'
                && $msgs[1]['content'] === 'selamt pagi';
        });
    }

    public function test_input_validation_and_application_rate_limiting(): void
    {
        config()->set('services.ai.provider', 'openrouter');
        config()->set('services.openrouter.api_key', 'sk-or-v1-test-key');
        Setting::setValue('ai_rate_limit_per_min', '3', 'ai');

        $this->postJson(route('api.ai_chat.message'), ['message' => ''])->assertStatus(422);
        $this->postJson(route('api.ai_chat.message'), ['message' => str_repeat('a', 801)])->assertStatus(422);

        // Reset rate-limit bucket so the 3/min burst test starts cleanly
        Cache::flush();

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Siap membantu!']]],
            ], 200),
        ]);

        $this->postJson(route('api.ai_chat.message'), ['message' => 'Pesan 1'])->assertOk();
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Pesan 2'])->assertOk();
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Pesan 3'])->assertOk();
        $this->postJson(route('api.ai_chat.message'), ['message' => 'Pesan 4'])->assertStatus(429);
    }

    public function test_admin_ai_routes_security_free_model_validation_and_crud(): void
    {
        // Guest blocked from admin AI routes
        $this->get(route('admin.ai.settings'))->assertRedirect(route('login'));
        $this->get(route('admin.ai.knowledge.index'))->assertRedirect(route('login'));
        $this->get(route('admin.ai.conversations.index'))->assertRedirect(route('login'));
        $this->get(route('admin.ai.usage'))->assertRedirect(route('login'));

        $admin = $this->createAdmin();

        // Paid model MUST be rejected by server validation
        $this->actingAs($admin)->post(route('admin.ai.settings.update'), [
            'ai_chat_enabled' => '1',
            'ai_provider' => 'openrouter',
            'ai_openrouter_model' => 'openai/gpt-4o',
            'ai_openrouter_base_url' => 'https://openrouter.ai/api/v1',
            'ai_openrouter_site_url' => 'https://andrewdevlog.pabm.space',
            'ai_openrouter_app_name' => 'Andrew.DevLog Studio',
            'ai_welcome_message' => 'Halo!',
            'ai_max_tokens' => 400,
            'ai_temperature' => 0.4,
            'ai_rate_limit_per_min' => 12,
        ])->assertSessionHasErrors('ai_openrouter_model');

        // Valid free model + full provider settings stored via Admin Panel and never echoed back
        $this->actingAs($admin)->post(route('admin.ai.settings.update'), [
            'ai_chat_enabled' => '1',
            'ai_provider' => 'openrouter',
            'ai_openrouter_model' => 'meta-llama/llama-3.3-70b-instruct:free',
            'ai_openrouter_api_key' => 'sk-or-v1-ADMIN-SECRET-888',
            'ai_openrouter_base_url' => 'https://openrouter.ai/api/v1',
            'ai_openrouter_site_url' => 'https://andrewdevlog.pabm.space',
            'ai_openrouter_app_name' => 'Andrew.DevLog Studio Custom',
            'ai_welcome_message' => 'Selamat datang di Andrew.DevLog Studio!',
            'ai_max_tokens' => 450,
            'ai_temperature' => 0.35,
            'ai_rate_limit_per_min' => 10,
        ])->assertRedirect(route('admin.ai.settings'));

        $this->assertSame('sk-or-v1-ADMIN-SECRET-888', Setting::getValue('ai_openrouter_api_key'));
        $this->assertSame('https://andrewdevlog.pabm.space', Setting::getValue('ai_openrouter_site_url'));
        $this->assertSame('Andrew.DevLog Studio Custom', Setting::getValue('ai_openrouter_app_name'));

        $this->actingAs($admin)->get(route('admin.ai.settings'))
            ->assertOk()
            ->assertDontSee('sk-or-v1-ADMIN-SECRET-888')
            ->assertSee('meta-llama/llama-3.3-70b-instruct:free')
            ->assertSee('https://andrewdevlog.pabm.space')
            ->assertSee('Andrew.DevLog Studio Custom');

        // Test Connection button uses saved DB provider headers
        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'meta-llama/llama-3.3-70b-instruct:free',
                'choices' => [['message' => ['content' => 'OK']]],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.ai.settings.test'))
            ->assertRedirect(route('admin.ai.settings'))
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->hasHeader('HTTP-Referer', 'https://andrewdevlog.pabm.space')
                && $request->hasHeader('X-Title', 'Andrew.DevLog Studio Custom')
                && $request->hasHeader('Authorization', 'Bearer sk-or-v1-ADMIN-SECRET-888');
        });

        // Knowledge Base CRUD + Toggle
        $this->actingAs($admin)->get(route('admin.ai.knowledge.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.ai.knowledge.store'), [
            'title' => 'Kebijakan Revisi',
            'category' => 'FAQ',
            'content' => 'Revisi minor menyesuaikan paket yang disepakati bersama klien.',
            'is_active' => '1',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.ai.knowledge.index'));

        $knowledge = AiKnowledgeItem::firstOrFail();
        $this->actingAs($admin)->get(route('admin.ai.knowledge.index'))->assertOk()->assertSee('Kebijakan Revisi');
        $this->actingAs($admin)->get(route('admin.ai.knowledge.edit', $knowledge))->assertOk();

        $this->actingAs($admin)->postJson(route('admin.ai.knowledge.toggle', $knowledge))
            ->assertOk()
            ->assertJson(['success' => true, 'is_active' => false]);

        $this->actingAs($admin)->delete(route('admin.ai.knowledge.destroy', $knowledge))
            ->assertRedirect(route('admin.ai.knowledge.index'));
        $this->assertDatabaseCount('ai_knowledge_items', 0);

        // Conversations & Usage pages render cleanly
        $conv = AiConversation::create([
            'visitor_token' => str_repeat('z', 48),
            'title' => 'Tanya harga aplikasi Android',
            'status' => 'active',
            'message_count' => 2,
            'last_message_at' => now(),
        ]);

        AiMessage::create([
            'conversation_id' => $conv->id,
            'role' => 'user',
            'content' => 'Bisa membuat aplikasi Android?',
            'status' => 'completed',
        ]);
        AiMessage::create([
            'conversation_id' => $conv->id,
            'role' => 'assistant',
            'content' => 'Tentu, kami membangun aplikasi Android dan cross-platform menggunakan Flutter.',
            'model' => 'openrouter/free',
            'prompt_tokens' => 150,
            'completion_tokens' => 30,
            'total_tokens' => 180,
            'latency_ms' => 620,
            'status' => 'completed',
        ]);

        $this->actingAs($admin)->get(route('admin.ai.conversations.index'))->assertOk()->assertSee('Tanya harga aplikasi Android');
        $this->actingAs($admin)->get(route('admin.ai.conversations.show', $conv))->assertOk()->assertSee('Bisa membuat aplikasi Android?');
        $this->actingAs($admin)->get(route('admin.ai.usage'))->assertOk()->assertSee('180');

        $this->actingAs($admin)->delete(route('admin.ai.conversations.destroy', $conv))
            ->assertRedirect(route('admin.ai.conversations.index'));
        $this->assertDatabaseCount('ai_conversations', 0);
    }

    public function test_openrouter_live_models_catalog_supports_auto_router_auto_code_and_all_free_models(): void
    {
        $admin = $this->createAdmin();

        Http::fake([
            'https://openrouter.ai/api/v1/models' => Http::response([
                'data' => [
                    ['id' => 'openai/gpt-4o', 'name' => 'OpenAI GPT-4o', 'context_length' => 128000, 'pricing' => ['prompt' => '0.0000025', 'completion' => '0.00001']],
                    ['id' => 'google/gemma-4-31b-it:free', 'name' => 'Google Gemma 4 31B (free)', 'context_length' => 262144, 'pricing' => ['prompt' => '0', 'completion' => '0']],
                    ['id' => 'openrouter/auto-code', 'name' => 'Auto Code', 'context_length' => 2000000, 'pricing' => ['prompt' => '-1', 'completion' => '-1']],
                    ['id' => 'openrouter/auto', 'name' => 'Auto Router', 'context_length' => 2000000, 'pricing' => ['prompt' => '-1', 'completion' => '-1']],
                    ['id' => 'openrouter/free', 'name' => 'Free Models Router', 'context_length' => 200000, 'pricing' => ['prompt' => '0', 'completion' => '0']],
                ],
            ], 200),
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'model' => 'openrouter/auto-code',
                'choices' => [['message' => ['content' => 'OK']]],
            ], 200),
        ]);

        // Live catalog endpoint returns sorted models: openrouter/free -> openrouter/auto -> openrouter/auto-code -> free -> paid
        $catalogRes = $this->actingAs($admin)->getJson(route('admin.ai.settings.openrouter_models', ['refresh' => 1]));
        $catalogRes->assertOk()
            ->assertJsonPath('source', 'live')
            ->assertJsonPath('total', 5)
            ->assertJsonPath('models.0.id', 'openrouter/free')
            ->assertJsonPath('models.1.id', 'openrouter/auto')
            ->assertJsonPath('models.2.id', 'openrouter/auto-code')
            ->assertJsonPath('models.3.id', 'google/gemma-4-31b-it:free')
            ->assertJsonPath('models.4.id', 'openai/gpt-4o');

        // Admin can save openrouter/auto-code directly without needing allow_paid
        $this->actingAs($admin)->post(route('admin.ai.settings.update'), [
            'ai_chat_enabled' => '1',
            'ai_provider' => 'openrouter',
            'ai_openrouter_model' => 'openrouter/auto-code',
            'ai_openrouter_api_key' => 'sk-or-v1-router-test',
            'ai_openrouter_base_url' => 'https://openrouter.ai/api/v1',
            'ai_openrouter_site_url' => 'https://andrewdevlog.pabm.space',
            'ai_openrouter_app_name' => 'Andrew.DevLog Studio',
            'ai_welcome_message' => 'Halo!',
            'ai_max_tokens' => 350,
            'ai_temperature' => 0.4,
            'ai_rate_limit_per_min' => 12,
        ])->assertRedirect(route('admin.ai.settings'));

        $this->actingAs($admin)->post(route('admin.ai.settings.test'))
            ->assertRedirect(route('admin.ai.settings'))
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://openrouter.ai/api/v1/chat/completions') {
                return false;
            }
            $body = $request->data();

            return ($body['model'] ?? null) === 'openrouter/auto-code'
                && !array_key_exists('models', $body);
        });
    }
}
