<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class AdminAiAutofillService
{
    public function __construct(
        private readonly OpenRouterService $aiProvider,
        private readonly AdminAiFormRegistry $registry,
    ) {}

    /**
     * Generate validated, structured form field values from an admin prompt.
     *
     * @param  array<string, mixed>  $currentValues
     * @param  array<string, mixed>  $context
     * @return array{
     *   ok: bool,
     *   http_status: int,
     *   form_type: string,
     *   fields?: array<string, mixed>,
     *   field_labels?: array<string, string>,
     *   meta?: array<string, mixed>,
     *   error_code?: string,
     *   message?: string
     * }
     */
    public function generate(
        string $formType,
        string $prompt,
        array $currentValues = [],
        array $context = []
    ): array {
        if (!AdminAiFormRegistry::isSupported($formType)) {
            return [
                'ok' => false,
                'http_status' => 422,
                'form_type' => $formType,
                'error_code' => 'UNSUPPORTED_FORM_TYPE',
                'message' => 'Tipe form tidak didukung oleh AI Auto-Fill.',
            ];
        }

        $payload = $this->registry->buildPromptPayload($formType, $prompt, $currentValues, $context);

        $response = $this->aiProvider->generateJson(
            $payload['messages'],
            $payload['max_tokens'],
            $payload['temperature']
        );

        if (!$response['ok']) {
            $errorCode = (string) ($response['error_code'] ?? 'AI_PROVIDER_ERROR');
            $httpStatus = match ($errorCode) {
                'MISSING_API_KEY' => 422,
                'HTTP_429_RATE_LIMITED' => 429,
                default => 503,
            };

            $message = trim((string) ($response['admin_note'] ?? ''));
            if ($message === '') {
                $message = 'Gagal menghasilkan data dari penyedia AI. Periksa konfigurasi AI atau coba lagi beberapa saat.';
            }

            Log::warning('Admin AI Auto-Fill provider failure', [
                'form_type' => $formType,
                'error_code' => $errorCode,
                'model' => $response['model'] ?? null,
                'latency_ms' => $response['latency_ms'] ?? null,
            ]);

            return [
                'ok' => false,
                'http_status' => $httpStatus,
                'form_type' => $formType,
                'error_code' => $errorCode,
                'message' => $message,
            ];
        }

        $decoded = $this->extractJsonObject((string) $response['reply']);
        if (!is_array($decoded)) {
            Log::warning('Admin AI Auto-Fill returned non-JSON payload', [
                'form_type' => $formType,
                'model' => $response['model'],
                'preview' => mb_substr((string) $response['reply'], 0, 220),
            ]);

            return [
                'ok' => false,
                'http_status' => 502,
                'form_type' => $formType,
                'error_code' => 'INVALID_JSON_OUTPUT',
                'message' => 'Respons AI tidak berupa JSON yang valid. Silakan klik Regenerate atau coba perjelas prompt.',
            ];
        }

        // Accept either { fields: {...}, meta: {...} } or flat field object
        $rawFields = is_array($decoded['fields'] ?? null) ? $decoded['fields'] : $decoded;
        $rawMeta = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];

        $sanitized = $this->registry->sanitizeOutput(
            $formType,
            $rawFields,
            $rawMeta,
            $prompt,
            $payload['live_context']
        );

        $filledCount = 0;
        foreach ($sanitized['fields'] as $val) {
            if (is_bool($val) || is_int($val) || (is_array($val) && !empty($val)) || (is_string($val) && $val !== '')) {
                $filledCount++;
            }
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'form_type' => $formType,
            'fields' => $sanitized['fields'],
            'field_labels' => $sanitized['field_labels'],
            'meta' => [
                'filled_count' => $filledCount,
                'total_fields' => count($sanitized['fields']),
                'model' => $response['model'],
                'provider' => $this->aiProvider->getProviderLabel(),
                'latency_ms' => $response['latency_ms'],
                'pricing_analysis' => $sanitized['pricing_analysis'],
                'warnings' => $sanitized['warnings'],
                'notes' => is_string($rawMeta['notes'] ?? null) ? trim($rawMeta['notes']) : null,
            ],
        ];
    }

    /**
     * Extract and decode the primary JSON object even when wrapped in markdown fences or extra text.
     *
     * @return array<string, mixed>|null
     */
    private function extractJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        // Strip UTF-8 BOM if present
        $trimmed = ltrim($trimmed, "\xEF\xBB\xBF");

        // 1. Direct decode
        $direct = json_decode($trimmed, true);
        if (is_array($direct)) {
            return $direct;
        }

        // 2. Markdown ```json ... ``` fence extraction
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $trimmed, $m)) {
            $fenced = json_decode(trim($m[1]), true);
            if (is_array($fenced)) {
                return $fenced;
            }
        }

        // 3. Outermost balanced { ... } extraction
        $first = strpos($trimmed, '{');
        $last = strrpos($trimmed, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $slice = substr($trimmed, $first, $last - $first + 1);
            $parsed = json_decode($slice, true);
            if (is_array($parsed)) {
                return $parsed;
            }

            // Tolerate trailing commas before closing } or ]
            $repaired = preg_replace('/,\s*([}\]])/', '$1', $slice);
            if (is_string($repaired)) {
                $parsedRepaired = json_decode($repaired, true);
                if (is_array($parsedRepaired)) {
                    return $parsedRepaired;
                }
            }
        }

        return null;
    }
}
