<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterService
{
    public const PROVIDER_AICODING = 'aicoding';
    public const PROVIDER_OPENROUTER = 'openrouter';

    public const DEFAULT_AICODING_BASE_URL = 'https://partner.api-github.com/v1';
    public const DEFAULT_AICODING_MODEL = 'sonnet-55';
    public const DEFAULT_FREE_MODEL = 'openrouter/free';
    public const HEALTH_CACHE_KEY = 'ai_openrouter_last_health';
    public const OPENROUTER_MODELS_CACHE_KEY = 'ai_openrouter_models_catalog_v1';

    /**
     * Strictly free fast-first fallback chain for OpenRouter (max 3 entries per OpenRouter API limit).
     */
    public const FAST_FREE_FALLBACK_MODELS = [
        'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free',
        'nvidia/nemotron-3.5-lightning:free',
        'openrouter/free',
    ];

    public const RECOMMENDED_AICODING_MODELS = [
        'sonnet-55' => 'Sonnet 55 (Default AI Coding Partner API)',
    ];

    public const RECOMMENDED_FREE_MODELS = [
        'openrouter/free' => 'Free Models Router (Otomatis model gratis)',
        'openrouter/auto' => 'Auto Router (Otomatis pilih model terbaik)',
        'openrouter/auto-code' => 'Auto Code (Router khusus coding & teknis)',
        'openrouter/pareto-code' => 'Pareto Code Router',
        'openrouter/fusion' => 'OpenRouter Fusion Router',
        'openrouter/auto-beta' => 'Auto Router (Beta)',
        'openrouter/bodybuilder' => 'Body Builder Router (Beta)',
        'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free' => 'NVIDIA Nemotron 3 Nano Omni (:free)',
        'nvidia/nemotron-3.5-lightning:free' => 'NVIDIA Nemotron 3.5 Lightning (:free)',
        'nvidia/nemotron-3.5-super-vl:free' => 'NVIDIA Nemotron 3.5 Super VL (:free)',
        'nvidia/nemotron-3-ultra-550b-a55b:free' => 'NVIDIA Nemotron 3 Ultra 550B (:free)',
        'google/gemma-4-31b-it:free' => 'Google Gemma 4 31B (:free)',
        'google/gemma-4-26b-a4b-it:free' => 'Google Gemma 4 26B A4B (:free)',
        'meta/muse-ember-1.1:free' => 'Meta Muse Ember 1.1 (:free)',
        'recursive/flint-v1.1:free' => 'Recursive Flint 1.1 (:free)',
        '~recursive/flint-latest:free' => 'Recursive Flint Latest (:free)',
        'liquid/lfm-3-1.7b:free' => 'LiquidAI LFM3 1.7B (:free)',
    ];

    public function isEnabled(): bool
    {
        return setting('ai_chat_enabled', '1') === '1';
    }

    public function getProvider(): string
    {
        $configured = trim((string) setting('ai_provider', ''));
        if ($configured === '') {
            $configured = trim((string) config('services.ai.provider', self::PROVIDER_AICODING));
        }

        return in_array($configured, [self::PROVIDER_AICODING, self::PROVIDER_OPENROUTER], true)
            ? $configured
            : self::PROVIDER_AICODING;
    }

    public function isOpenRouter(): bool
    {
        return $this->getProvider() === self::PROVIDER_OPENROUTER;
    }

    public function getProviderLabel(): string
    {
        return $this->isOpenRouter() ? 'OpenRouter' : 'AI Coding Partner API';
    }

    public function getApiKey(): string
    {
        $dbKey = trim((string) setting('ai_openrouter_api_key', ''));
        if ($dbKey !== '') {
            return $dbKey;
        }

        if ($this->isOpenRouter()) {
            return trim((string) config('services.openrouter.api_key', ''));
        }

        return trim((string) config('services.aicoding.api_key', ''));
    }

    public function hasEnvApiKey(): bool
    {
        if ($this->isOpenRouter()) {
            return trim((string) config('services.openrouter.api_key', '')) !== '';
        }

        return trim((string) config('services.aicoding.api_key', '')) !== '';
    }

    public function hasApiKey(): bool
    {
        return $this->getApiKey() !== '';
    }

    public function getModel(): string
    {
        $configured = trim((string) setting('ai_openrouter_model', ''));

        if ($this->isOpenRouter()) {
            if ($configured === '') {
                $configured = trim((string) config('services.openrouter.model', self::DEFAULT_FREE_MODEL));
            }

            return self::isAllowedOpenRouterModel($configured, $this->isAllowPaidOpenRouterModels())
                ? $configured
                : self::DEFAULT_FREE_MODEL;
        }

        if ($configured === '') {
            $configured = trim((string) config('services.aicoding.model', self::DEFAULT_AICODING_MODEL));
        }

        return $configured !== '' ? $configured : self::DEFAULT_AICODING_MODEL;
    }

    public function isAllowPaidOpenRouterModels(): bool
    {
        return setting('ai_openrouter_allow_paid', '0') === '1';
    }

    public static function isFreeModel(string $model): bool
    {
        $clean = trim($model);
        if ($clean === '') {
            return false;
        }

        return $clean === self::DEFAULT_FREE_MODEL || str_ends_with($clean, ':free');
    }

    public static function isOpenRouterRouterModel(string $model): bool
    {
        $clean = trim($model);

        return str_starts_with($clean, 'openrouter/');
    }

    public static function isAllowedOpenRouterModel(string $model, bool $allowPaid = false): bool
    {
        $clean = trim($model);
        if ($clean === '') {
            return false;
        }

        if ($allowPaid) {
            return true;
        }

        return self::isFreeModel($clean) || self::isOpenRouterRouterModel($clean);
    }

    /**
     * Build static fallback catalog of OpenRouter routers & verified free models.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildFallbackOpenRouterCatalog(): array
    {
        $items = [];
        foreach (self::RECOMMENDED_FREE_MODELS as $id => $name) {
            $isFree = self::isFreeModel($id);
            $isRouter = self::isOpenRouterRouterModel($id);
            $items[] = [
                'id' => $id,
                'name' => $name,
                'context_length' => null,
                'is_free' => $isFree,
                'is_router' => $isRouter,
                'category' => $isFree ? 'free' : ($isRouter ? 'router' : 'paid'),
                'price_label' => $isFree ? 'Gratis' : ($isRouter ? 'Auto Router' : 'Berbayar'),
            ];
        }

        return $items;
    }

    /**
     * Fetch ALL live models from OpenRouter API (free, routers like auto/auto-code, and paid), cached 15 minutes.
     *
     * @return array{source: string, total: int, free_count: int, router_count: int, models: array<int, array<string, mixed>>}
     */
    public function fetchOpenRouterModels(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::OPENROUTER_MODELS_CACHE_KEY);
        }

        $cached = Cache::get(self::OPENROUTER_MODELS_CACHE_KEY);
        if (is_array($cached) && !empty($cached['models'])) {
            return $cached;
        }

        $modelsUrl = 'https://openrouter.ai/api/v1/models';

        try {
            $req = Http::withHeaders(['Accept' => 'application/json'])
                ->connectTimeout(5)
                ->timeout(8);

            if ($this->isOpenRouter() && $this->hasApiKey()) {
                $req = $req->withToken($this->getApiKey());
            }

            $response = $req->get($modelsUrl);
            if ($response->successful()) {
                $rawData = $response->json('data');
                if (is_array($rawData) && count($rawData) > 0) {
                    $models = [];
                    foreach ($rawData as $m) {
                        $id = trim((string) ($m['id'] ?? ''));
                        if ($id === '') {
                            continue;
                        }

                        $promptPrice = (string) data_get($m, 'pricing.prompt', '');
                        $completionPrice = (string) data_get($m, 'pricing.completion', '');
                        $isZeroPrice = in_array($promptPrice, ['0', '0.0'], true) && in_array($completionPrice, ['0', '0.0'], true);
                        $isRouter = self::isOpenRouterRouterModel($id);
                        $isFree = self::isFreeModel($id) || ($isZeroPrice && !$isRouter);

                        $category = $isFree ? 'free' : ($isRouter ? 'router' : 'paid');
                        $priceLabel = 'Berbayar';
                        if ($isFree) {
                            $priceLabel = 'Gratis';
                        } elseif ($isRouter) {
                            $priceLabel = 'Auto Router';
                        } elseif (is_numeric($promptPrice) && (float) $promptPrice > 0) {
                            $perMillion = (float) $promptPrice * 1_000_000;
                            $priceLabel = '$' . number_format($perMillion, $perMillion < 1 ? 2 : 1) . '/1M';
                        }

                        $ctx = is_numeric($m['context_length'] ?? null) ? (int) $m['context_length'] : null;

                        $models[] = [
                            'id' => $id,
                            'name' => trim((string) ($m['name'] ?? $id)),
                            'context_length' => $ctx,
                            'is_free' => $isFree,
                            'is_router' => $isRouter,
                            'category' => $category,
                            'price_label' => $priceLabel,
                        ];
                    }

                    // Sort: openrouter/free -> openrouter/auto -> openrouter/auto-code -> other routers -> free models -> paid
                    $priorityIds = [
                        'openrouter/free' => 0,
                        'openrouter/auto' => 1,
                        'openrouter/auto-code' => 2,
                        'openrouter/pareto-code' => 3,
                        'openrouter/fusion' => 4,
                        'openrouter/auto-beta' => 5,
                        'openrouter/bodybuilder' => 6,
                    ];

                    usort($models, static function (array $a, array $b) use ($priorityIds): int {
                        $rankA = $priorityIds[$a['id']] ?? ($a['is_router'] ? 10 : ($a['is_free'] ? 20 : 30));
                        $rankB = $priorityIds[$b['id']] ?? ($b['is_router'] ? 10 : ($b['is_free'] ? 20 : 30));
                        if ($rankA !== $rankB) {
                            return $rankA <=> $rankB;
                        }

                        return strcasecmp($a['id'], $b['id']);
                    });

                    $result = [
                        'source' => 'live',
                        'total' => count($models),
                        'free_count' => count(array_filter($models, static fn ($m) => $m['is_free'])),
                        'router_count' => count(array_filter($models, static fn ($m) => $m['is_router'])),
                        'models' => $models,
                    ];

                    Cache::put(self::OPENROUTER_MODELS_CACHE_KEY, $result, now()->addMinutes(15));

                    return $result;
                }
            }
        } catch (\Throwable $e) {
            Log::info('Unable to fetch live OpenRouter models catalog; using fallback list.', ['message' => $e->getMessage()]);
        }

        $fallback = $this->buildFallbackOpenRouterCatalog();

        return [
            'source' => 'fallback',
            'total' => count($fallback),
            'free_count' => count(array_filter($fallback, static fn ($m) => $m['is_free'])),
            'router_count' => count(array_filter($fallback, static fn ($m) => $m['is_router'])),
            'models' => $fallback,
        ];
    }

    public function getBaseUrl(): string
    {
        $dbBase = trim((string) setting('ai_openrouter_base_url', ''));
        if ($dbBase !== '') {
            return rtrim($dbBase, '/');
        }

        if ($this->isOpenRouter()) {
            return rtrim((string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1'), '/');
        }

        return rtrim((string) config('services.aicoding.base_url', self::DEFAULT_AICODING_BASE_URL), '/');
    }

    public function getCompletionsEndpoint(): string
    {
        $base = $this->getBaseUrl();

        return str_ends_with($base, '/chat/completions')
            ? $base
            : $base . '/chat/completions';
    }

    public function getSiteUrl(): string
    {
        $dbSite = trim((string) setting('ai_openrouter_site_url', ''));
        if ($dbSite !== '') {
            return $dbSite;
        }

        return trim((string) config('services.openrouter.site_url', '')) ?: url('/');
    }

    public function getAppName(): string
    {
        $dbApp = trim((string) setting('ai_openrouter_app_name', ''));
        if ($dbApp !== '') {
            return $dbApp;
        }

        return trim((string) config('services.openrouter.app_name', '')) ?: setting('site_name', 'Andrew.DevLog Studio');
    }

    public function getMaxTokens(): int
    {
        $val = (int) setting('ai_max_tokens', 350);
        return max(120, min(1000, $val));
    }

    public function getTemperature(): float
    {
        $val = (float) setting('ai_temperature', 0.4);
        return max(0.0, min(1.0, $val));
    }

    public function getRateLimitPerMinute(): int
    {
        $val = (int) setting('ai_rate_limit_per_min', 12);
        return max(3, min(60, $val));
    }

    public function getWelcomeMessage(): string
    {
        $custom = trim((string) setting('ai_welcome_message', ''));
        return $custom !== '' ? $custom : AiKnowledgeContextService::DEFAULT_WELCOME_MESSAGE;
    }

    public function getLastHealth(): ?array
    {
        $health = Cache::get(self::HEALTH_CACHE_KEY);
        return is_array($health) ? $health : null;
    }

    /**
     * Send chat completion request to the configured AI provider.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array{max_tokens?: int, temperature?: float, timeout?: int}  $options
     * @return array{
     *   ok: bool,
     *   reply: string,
     *   model: string,
     *   prompt_tokens: int|null,
     *   completion_tokens: int|null,
     *   total_tokens: int|null,
     *   latency_ms: int,
     *   status: string,
     *   error_code: string|null,
     *   admin_note?: string|null
     * }
     */
    public function chat(array $messages, array $options = []): array
    {
        $startedAt = microtime(true);
        $isOpenRouter = $this->isOpenRouter();
        $providerLabel = $this->getProviderLabel();
        $model = $this->getModel();
        $apiKey = $this->getApiKey();

        if ($apiKey === '') {
            return $this->fallbackResult($model, $startedAt, 'MISSING_API_KEY', "API Key {$providerLabel} belum dikonfigurasi oleh administrator.");
        }

        if ($isOpenRouter && !self::isAllowedOpenRouterModel($model, $this->isAllowPaidOpenRouterModels())) {
            return $this->fallbackResult($model, $startedAt, 'NON_FREE_MODEL_BLOCKED', 'Model OpenRouter yang dipilih memerlukan izin model berbayar.');
        }

        $endpoint = $this->getCompletionsEndpoint();
        $defaultTimeout = (int) config('services.ai.timeout', config('services.openrouter.timeout', 25));
        $timeout = max(5, min(60, (int) ($options['timeout'] ?? $defaultTimeout)));
        $temperature = isset($options['temperature'])
            ? max(0.0, min(1.0, (float) $options['temperature']))
            : $this->getTemperature();
        $maxTokens = isset($options['max_tokens'])
            ? max(120, min(3200, (int) $options['max_tokens']))
            : $this->getMaxTokens();
        $jsonMode = (bool) ($options['json_mode'] ?? false);

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $requestPayload = [
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ];

        if ($jsonMode) {
            $requestPayload['response_format'] = ['type' => 'json_object'];
        }

        if ($isOpenRouter) {
            $headers['HTTP-Referer'] = $this->getSiteUrl();
            $headers['X-Title'] = $this->getAppName();

            if (self::isFreeModel($model)) {
                // Skip slow hidden chain-of-thought reasoning tokens on OpenRouter free models
                $requestPayload['reasoning'] = ['effort' => 'none'];
                $requestPayload['provider'] = ['sort' => 'latency'];
            }

            if ($model === self::DEFAULT_FREE_MODEL) {
                $freeChain = array_values(array_filter(
                    self::FAST_FREE_FALLBACK_MODELS,
                    static fn (string $m) => self::isFreeModel($m)
                ));
                $requestPayload['models'] = array_slice($freeChain, 0, 3);
            } else {
                $requestPayload['model'] = $model;
            }
        } else {
            // Standard OpenAI-compatible Chat Completions payload (e.g. partner.api-github.com / sonnet-55)
            $requestPayload['model'] = $model;
        }

        try {
            $http = Http::withToken($apiKey)
                ->withHeaders($headers)
                ->connectTimeout(8)
                ->timeout($timeout);

            $response = $http->post($endpoint, $requestPayload);

            // Some specialized OpenRouter :free models require reasoning enabled and reject effort=none with HTTP 400 (zero quota consumed).
            if ($isOpenRouter && $response->status() === 400 && isset($requestPayload['reasoning']) && str_contains(strtolower((string) $response->body()), 'reasoning')) {
                unset($requestPayload['reasoning']);
                $response = $http->post($endpoint, $requestPayload);
            }

            // Some proxies or free models reject response_format=json_object with HTTP 400/422 -> retry cleanly without it.
            if ($jsonMode && in_array($response->status(), [400, 422], true) && isset($requestPayload['response_format'])) {
                unset($requestPayload['response_format']);
                $response = $http->post($endpoint, $requestPayload);
            }
        } catch (ConnectionException $e) {
            Log::warning('AI provider connection/timeout error', ['provider' => $this->getProvider(), 'message' => $e->getMessage()]);
            return $this->fallbackResult($model, $startedAt, 'CONNECTION_TIMEOUT', "Koneksi ke {$providerLabel} timeout atau terputus.");
        } catch (\Throwable $e) {
            Log::error('AI provider unexpected exception', ['provider' => $this->getProvider(), 'message' => $e->getMessage()]);
            return $this->fallbackResult($model, $startedAt, 'UNEXPECTED_ERROR', "Terjadi kesalahan internal saat menghubungi {$providerLabel}.");
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if (!$response->successful()) {
            $httpCode = $response->status();
            $errorCode = match ($httpCode) {
                401 => 'HTTP_401_UNAUTHORIZED',
                402 => 'HTTP_402_PAYMENT_REQUIRED',
                404 => 'HTTP_404_MODEL_UNAVAILABLE',
                429 => 'HTTP_429_RATE_LIMITED',
                default => "HTTP_{$httpCode}_PROVIDER_ERROR",
            };

            Log::warning('AI provider API error response', [
                'provider' => $this->getProvider(),
                'status' => $httpCode,
                'model' => $model,
                'error_code' => $errorCode,
            ]);

            $upstreamDetail = trim((string) (data_get($response->json(), 'error.metadata.raw') ?? data_get($response->json(), 'error.message') ?? ''));
            if ($upstreamDetail !== '') {
                $upstreamDetail = preg_replace('/sk-[a-zA-Z0-9\-_]+/', '[REDACTED]', $upstreamDetail);
                $upstreamDetail = ' Detail: ' . mb_substr((string) $upstreamDetail, 0, 140);
            }

            $adminNote = match ($httpCode) {
                401 => "API Key {$providerLabel} tidak valid atau ditolak (HTTP 401).{$upstreamDetail}",
                402 => "Batas kredit/billing {$providerLabel} tercapai (HTTP 402). Pilih model gratis (:free) atau isi saldo kredit.{$upstreamDetail}",
                404 => "Model {$model} atau endpoint tidak ditemukan di {$providerLabel} (HTTP 404).{$upstreamDetail}",
                429 => "Batas permintaan {$providerLabel} sementara penuh (HTTP 429). Coba pilih model lain di daftar model atau tunggu sebentar.{$upstreamDetail}",
                default => "Penyedia AI {$providerLabel} merespons error HTTP {$httpCode}.{$upstreamDetail}",
            };

            return $this->fallbackResult($model, $startedAt, $errorCode, $adminNote, $httpCode === 429);
        }

        $payload = $response->json();
        $content = data_get($payload, 'choices.0.message.content');

        // Fallback extraction if a partner proxy returns Anthropic-style content blocks
        if ($content === null && is_array(data_get($payload, 'content'))) {
            $content = data_get($payload, 'content');
        }

        // Last-resort fallback for reasoning models that emit JSON inside reasoning field when content is blank
        if (($content === null || (is_string($content) && trim($content) === '')) && $jsonMode) {
            $reasoning = data_get($payload, 'choices.0.message.reasoning')
                ?? data_get($payload, 'choices.0.message.reasoning_content');
            if (is_string($reasoning) && str_contains($reasoning, '{')) {
                $content = $reasoning;
            }
        }

        if (is_array($content)) {
            $content = collect($content)
                ->map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part)
                ->implode("\n");
        }

        $reply = trim((string) preg_replace("/\n{3,}/", "\n\n", (string) $content));
        if ($reply === '') {
            Log::warning('AI provider returned empty or malformed completion payload', ['provider' => $this->getProvider(), 'model' => $model]);
            return $this->fallbackResult($model, $startedAt, 'MALFORMED_RESPONSE', "Respons dari {$providerLabel} kosong atau tidak sesuai format.");
        }

        $usedModel = trim((string) data_get($payload, 'model', $model)) ?: $model;
        $promptTokens = data_get($payload, 'usage.prompt_tokens') ?? data_get($payload, 'usage.input_tokens');
        $completionTokens = data_get($payload, 'usage.completion_tokens') ?? data_get($payload, 'usage.output_tokens');
        $totalTokens = data_get($payload, 'usage.total_tokens');
        if ($totalTokens === null && is_numeric($promptTokens) && is_numeric($completionTokens)) {
            $totalTokens = (int) $promptTokens + (int) $completionTokens;
        }

        $this->recordHealth(true, $usedModel, null, "Layanan AI ({$providerLabel}) terhubung normal.");

        return [
            'ok' => true,
            'reply' => $reply,
            'model' => $usedModel,
            'prompt_tokens' => is_numeric($promptTokens) ? (int) $promptTokens : null,
            'completion_tokens' => is_numeric($completionTokens) ? (int) $completionTokens : null,
            'total_tokens' => is_numeric($totalTokens) ? (int) $totalTokens : null,
            'latency_ms' => $latencyMs,
            'status' => 'completed',
            'error_code' => null,
            'admin_note' => null,
        ];
    }

    /**
     * Request a structured JSON generation tailored for admin form auto-fill.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function generateJson(array $messages, int $maxTokens = 1200, float $temperature = 0.2): array
    {
        return $this->chat($messages, [
            'max_tokens' => $maxTokens,
            'temperature' => $temperature,
            'timeout' => min(24, max(15, (int) config('services.ai.timeout', 22))),
            'json_mode' => true,
        ]);
    }

    public function testConnection(): array
    {
        $result = $this->chat([
            ['role' => 'system', 'content' => 'Jawab sangat singkat dengan kata OK.'],
            ['role' => 'user', 'content' => 'Ping'],
        ]);

        return [
            'ok' => $result['ok'],
            'model' => $result['model'],
            'latency_ms' => $result['latency_ms'],
            'error_code' => $result['error_code'],
            'health' => $this->getLastHealth(),
        ];
    }

    private function fallbackResult(
        string $model,
        float $startedAt,
        string $errorCode,
        string $adminNote,
        bool $isRateLimit = false
    ): array {
        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->recordHealth(false, $model, $errorCode, $adminNote);

        $whatsappUrl = whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi langsung dengan admin.');
        $reply = $isRateLimit
            ? "Maaf, AI Assistant sedang menerima banyak permintaan saat ini. Silakan tunggu sebentar dan coba kembali, atau hubungi admin kami langsung melalui WhatsApp: {$whatsappUrl}"
            : "Maaf, AI Assistant sedang mengalami gangguan sementara. Silakan coba beberapa saat lagi atau hubungi admin kami langsung melalui WhatsApp: {$whatsappUrl}";

        return [
            'ok' => false,
            'reply' => $reply,
            'model' => $model,
            'prompt_tokens' => null,
            'completion_tokens' => null,
            'total_tokens' => null,
            'latency_ms' => $latencyMs,
            'status' => 'fallback',
            'error_code' => $errorCode,
            'admin_note' => $adminNote,
        ];
    }

    private function recordHealth(bool $healthy, string $model, ?string $errorCode, string $message): void
    {
        Cache::put(self::HEALTH_CACHE_KEY, [
            'healthy' => $healthy,
            'model' => $model,
            'error_code' => $errorCode,
            'message' => $message,
            'checked_at' => now()->toIso8601String(),
        ], now()->addHours(12));
    }
}
