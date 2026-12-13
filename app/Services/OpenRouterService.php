<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterService
{
    public const DEFAULT_FREE_MODEL = 'openrouter/free';
    public const HEALTH_CACHE_KEY = 'ai_openrouter_last_health';

    public const RECOMMENDED_FREE_MODELS = [
        'openrouter/free' => 'OpenRouter Free Router (Otomatis model gratis terbaik)',
        'meta-llama/llama-3.3-70b-instruct:free' => 'Meta Llama 3.3 70B Instruct (:free)',
        'google/gemma-3-27b-it:free' => 'Google Gemma 3 27B IT (:free)',
        'qwen/qwen3-32b:free' => 'Qwen 3 32B (:free)',
        'mistralai/mistral-small-3.1-24b-instruct:free' => 'Mistral Small 3.1 24B Instruct (:free)',
    ];

    public function isEnabled(): bool
    {
        return setting('ai_chat_enabled', '1') === '1';
    }

    public function getApiKey(): string
    {
        $dbKey = trim((string) setting('ai_openrouter_api_key', ''));
        if ($dbKey !== '') {
            return $dbKey;
        }

        return trim((string) config('services.openrouter.api_key', ''));
    }

    public function hasApiKey(): bool
    {
        return $this->getApiKey() !== '';
    }

    public function getModel(): string
    {
        $configured = trim((string) setting('ai_openrouter_model', ''));
        if ($configured === '') {
            $configured = trim((string) config('services.openrouter.model', self::DEFAULT_FREE_MODEL));
        }

        return self::isFreeModel($configured) ? $configured : self::DEFAULT_FREE_MODEL;
    }

    public static function isFreeModel(string $model): bool
    {
        $clean = trim($model);
        if ($clean === '') {
            return false;
        }

        return $clean === self::DEFAULT_FREE_MODEL || str_ends_with($clean, ':free');
    }

    public function getProvider(): string
    {
        return trim((string) setting('ai_provider', 'openrouter')) ?: 'openrouter';
    }

    public function getBaseUrl(): string
    {
        $dbBase = trim((string) setting('ai_openrouter_base_url', ''));
        $raw = $dbBase !== '' ? $dbBase : (string) config('services.openrouter.base_url', 'https://openrouter.ai/api/v1');

        return rtrim($raw, '/');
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
        $val = (int) setting('ai_max_tokens', 450);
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
        $model = $this->getModel();
        $apiKey = $this->getApiKey();

        if ($apiKey === '') {
            return $this->fallbackResult($model, $startedAt, 'MISSING_API_KEY', 'Layanan AI belum dikonfigurasi oleh administrator.');
        }

        if (!self::isFreeModel($model)) {
            return $this->fallbackResult($model, $startedAt, 'NON_FREE_MODEL_BLOCKED', 'Model yang dipilih bukan model gratis.');
        }

        $endpoint = $this->getBaseUrl() . '/chat/completions';
        $siteUrl = $this->getSiteUrl();
        $appName = $this->getAppName();
        $timeout = max(5, min(45, (int) config('services.openrouter.timeout', 25)));

        try {
            $response = Http::withToken($apiKey)
                ->withHeaders([
                    'HTTP-Referer' => $siteUrl,
                    'X-Title' => $appName,
                    'Accept' => 'application/json',
                ])
                ->connectTimeout(8)
                ->timeout($timeout)
                ->post($endpoint, [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => $this->getTemperature(),
                    'max_tokens' => $this->getMaxTokens(),
                ]);
        } catch (ConnectionException $e) {
            Log::warning('OpenRouter connection/timeout error', ['message' => $e->getMessage()]);
            return $this->fallbackResult($model, $startedAt, 'CONNECTION_TIMEOUT', 'Koneksi ke OpenRouter timeout atau terputus.');
        } catch (\Throwable $e) {
            Log::error('OpenRouter unexpected exception', ['message' => $e->getMessage()]);
            return $this->fallbackResult($model, $startedAt, 'UNEXPECTED_ERROR', 'Terjadi kesalahan internal saat menghubungi OpenRouter.');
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

            Log::warning('OpenRouter API error response', [
                'status' => $httpCode,
                'model' => $model,
                'error_code' => $errorCode,
            ]);

            $adminNote = match ($httpCode) {
                401 => 'OpenRouter API Key tidak valid atau ditolak (HTTP 401).',
                402 => 'Batas kredit/billing OpenRouter tercapai (HTTP 402). Pastikan menggunakan model gratis.',
                404 => "Model {$model} sedang tidak tersedia di OpenRouter (HTTP 404).",
                429 => 'Batas permintaan gratis OpenRouter sementara penuh (HTTP 429).',
                default => "Penyedia AI OpenRouter merespons error HTTP {$httpCode}.",
            };

            return $this->fallbackResult($model, $startedAt, $errorCode, $adminNote, $httpCode === 429);
        }

        $payload = $response->json();
        $content = data_get($payload, 'choices.0.message.content');

        if (is_array($content)) {
            $content = collect($content)
                ->map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part)
                ->implode("\n");
        }

        $reply = trim((string) $content);
        if ($reply === '') {
            Log::warning('OpenRouter returned empty or malformed completion payload', ['model' => $model]);
            return $this->fallbackResult($model, $startedAt, 'MALFORMED_RESPONSE', 'Respons dari OpenRouter kosong atau tidak sesuai format.');
        }

        $usedModel = trim((string) data_get($payload, 'model', $model)) ?: $model;
        $promptTokens = data_get($payload, 'usage.prompt_tokens');
        $completionTokens = data_get($payload, 'usage.completion_tokens');
        $totalTokens = data_get($payload, 'usage.total_tokens');

        $this->recordHealth(true, $usedModel, null, 'Layanan AI terhubung normal.');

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
