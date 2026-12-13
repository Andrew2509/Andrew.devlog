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
        'openrouter/free' => 'Auto Fast Free Router (Rekomendasi — Prioritas model gratis tercepat)',
        'nvidia/nemotron-3.5-super-vl:free' => 'NVIDIA Nemotron 3.5 Super (:free — Cepat & bahasa rapi)',
        'nvidia/nemotron-3.5-lightning:free' => 'NVIDIA Nemotron 3.5 Lightning (:free — Ultra cepat)',
        'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free' => 'NVIDIA Nemotron 3 Nano 30B (:free — Ringan & responsif)',
        'google/gemma-4-31b-it:free' => 'Google Gemma 4 31B IT (:free — Bahasa Indonesia natural)',
        'google/gemma-4-26b-a4b-it:free' => 'Google Gemma 4 26B A4B IT (:free — Ringkas & stabil)',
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

            return self::isFreeModel($configured) ? $configured : self::DEFAULT_FREE_MODEL;
        }

        if ($configured === '') {
            $configured = trim((string) config('services.aicoding.model', self::DEFAULT_AICODING_MODEL));
        }

        return $configured !== '' ? $configured : self::DEFAULT_AICODING_MODEL;
    }

    public static function isFreeModel(string $model): bool
    {
        $clean = trim($model);
        if ($clean === '') {
            return false;
        }

        return $clean === self::DEFAULT_FREE_MODEL || str_ends_with($clean, ':free');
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
     * Send chat completion request to OpenRouter using free-only models.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{
     *   ok: bool,
     *   reply: string,
     *   model: string,
     *   prompt_tokens: int|null,
     *   completion_tokens: int|null,
     *   total_tokens: int|null,
     *   latency_ms: int,
     *   status: string,
     *   error_code: string|null
     * }
     */
    public function chat(array $messages): array
    {
        $startedAt = microtime(true);
        $isOpenRouter = $this->isOpenRouter();
        $providerLabel = $this->getProviderLabel();
        $model = $this->getModel();
        $apiKey = $this->getApiKey();

        if ($apiKey === '') {
            return $this->fallbackResult($model, $startedAt, 'MISSING_API_KEY', "API Key {$providerLabel} belum dikonfigurasi oleh administrator.");
        }

        if ($isOpenRouter && !self::isFreeModel($model)) {
            return $this->fallbackResult($model, $startedAt, 'NON_FREE_MODEL_BLOCKED', 'Model OpenRouter yang dipilih bukan model gratis.');
        }

        $endpoint = $this->getCompletionsEndpoint();
        $timeout = max(5, min(45, (int) config('services.ai.timeout', config('services.openrouter.timeout', 25))));

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        $requestPayload = [
            'messages' => $messages,
            'temperature' => $this->getTemperature(),
            'max_tokens' => $this->getMaxTokens(),
        ];

        if ($isOpenRouter) {
            $headers['HTTP-Referer'] = $this->getSiteUrl();
            $headers['X-Title'] = $this->getAppName();
            // Skip slow hidden chain-of-thought reasoning tokens on OpenRouter free models
            $requestPayload['reasoning'] = ['effort' => 'none'];
            $requestPayload['provider'] = ['sort' => 'latency'];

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

            $adminNote = match ($httpCode) {
                401 => "API Key {$providerLabel} tidak valid atau ditolak (HTTP 401).",
                402 => "Batas kredit/billing {$providerLabel} tercapai (HTTP 402).",
                404 => "Model {$model} atau endpoint tidak ditemukan di {$providerLabel} (HTTP 404).",
                429 => "Batas permintaan {$providerLabel} sementara penuh (HTTP 429).",
                default => "Penyedia AI {$providerLabel} merespons error HTTP {$httpCode}.",
            };

            return $this->fallbackResult($model, $startedAt, $errorCode, $adminNote, $httpCode === 429);
        }

        $payload = $response->json();
        $content = data_get($payload, 'choices.0.message.content');

        // Fallback extraction if a partner proxy returns Anthropic-style content blocks
        if ($content === null && is_array(data_get($payload, 'content'))) {
            $content = data_get($payload, 'content');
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
        ];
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
