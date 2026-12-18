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
            return $this->buildProviderFailure($formType, $response);
        }

        $decoded = $this->extractJsonObject((string) $response['reply']);

        // Fast strict retry ONCE if model replied with prose/non-JSON and first call was quick (< 11s)
        if (!is_array($decoded) && (int) ($response['latency_ms'] ?? 0) < 11000) {
            $retryMessages = $payload['messages'];
            $retryMessages[] = [
                'role' => 'user',
                'content' => 'PERHATIAN: Keluarkan HANYA 1 objek JSON valid murni (diawali { dan diakhiri }) tanpa penjelasan, tanpa markdown, dan tanpa blok thinking.',
            ];

            $retry = $this->aiProvider->generateJson(
                $retryMessages,
                min($payload['max_tokens'], 1100),
                0.1
            );

            if ($retry['ok']) {
                $response = $retry;
                $decoded = $this->extractJsonObject((string) $retry['reply']);
            }
        }

        if (!is_array($decoded)) {
            $model = (string) ($response['model'] ?? 'unknown');
            $provider = $this->aiProvider->getProviderLabel();

            Log::warning('Admin AI Auto-Fill returned non-JSON payload', [
                'form_type' => $formType,
                'provider' => $provider,
                'model' => $model,
                'preview' => mb_substr((string) $response['reply'], 0, 320),
            ]);

            return [
                'ok' => false,
                // Use HTTP 422 (not 502) so hosting/CDN proxies never replace our JSON error with a generic 502 HTML page
                'http_status' => 422,
                'form_type' => $formType,
                'error_code' => 'INVALID_JSON_OUTPUT',
                'message' => "Model {$model} ({$provider}) mengembalikan format yang bukan JSON valid. Klik Regenerate atau ganti model AI yang lebih stabil pada menu Konfigurasi AI.",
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
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function buildProviderFailure(string $formType, array $response): array
    {
        $errorCode = (string) ($response['error_code'] ?? 'AI_PROVIDER_ERROR');
        // Keep HTTP 429 for rate limit and 422 for actionable provider errors so edge proxies don't rewrite responses into HTML 502/503 pages
        $httpStatus = $errorCode === 'HTTP_429_RATE_LIMITED' ? 429 : 422;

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

    /**
     * Extract, repair, and decode the primary JSON object from real-world LLM output.
     * Handles <think> blocks, markdown fences, prose wrappers, raw newlines, comments, trailing commas, and truncated endings.
     *
     * @return array<string, mixed>|null
     */
    public function extractJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        // Strip UTF-8 BOM & thinking/reasoning blocks so braces inside reasoning never poison extraction
        $trimmed = ltrim($trimmed, "\xEF\xBB\xBF");
        $stripped = (string) preg_replace('/<(think|thinking|reasoning)\b[^>]*>.*?<\/\1>/is', '', $trimmed);
        $stripped = trim($stripped);
        if ($stripped === '') {
            $stripped = $trimmed;
        }

        // 1. Direct decode / repair on full text
        $direct = $this->decodeWithRepairs($stripped);
        if (is_array($direct)) {
            return $direct;
        }

        // 2. Markdown ```json ... ``` or ``` ... ``` fences (try last fence first since models often draft then emit final JSON)
        if (preg_match_all('/```(?:json)?\s*([\s\S]*?)\s*```/i', $stripped, $matches) && !empty($matches[1])) {
            foreach (array_reverse($matches[1]) as $block) {
                $parsed = $this->decodeWithRepairs(trim($block));
                if (is_array($parsed)) {
                    return $parsed;
                }
            }
        }

        // 3. Extract balanced { ... } candidates properly respecting string literals & escapes
        $candidates = $this->findBalancedJsonObjects($stripped);
        usort($candidates, static fn (string $a, string $b) => strlen($b) <=> strlen($a));
        foreach ($candidates as $candidate) {
            $parsed = $this->decodeWithRepairs($candidate);
            if (is_array($parsed)) {
                return $parsed;
            }
        }

        // 4. Last-resort repair for truncated JSON starting from the first `{` (e.g. cut off at max_tokens)
        $firstBrace = strpos($stripped, '{');
        if ($firstBrace !== false) {
            $tail = substr($stripped, $firstBrace);
            $repairedTruncated = $this->closeTruncatedJson($tail);
            if ($repairedTruncated !== null) {
                $parsed = $this->decodeWithRepairs($repairedTruncated);
                if (is_array($parsed)) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeWithRepairs(string $json): ?array
    {
        $json = trim($json);
        if ($json === '' || $json[0] !== '{') {
            return null;
        }

        $parsed = json_decode($json, true);
        if (is_array($parsed)) {
            return $parsed;
        }

        // Repair 1: escape raw literal newlines/tabs inside JSON string literals & strip JS comments outside strings
        $cleaned = $this->sanitizeJsonSyntax($json);
        $parsed = json_decode($cleaned, true);
        if (is_array($parsed)) {
            return $parsed;
        }

        // Repair 2: remove trailing commas before closing } or ]
        $noTrailing = (string) preg_replace('/,\s*([}\]])/', '$1', $cleaned);
        $parsed = json_decode($noTrailing, true);
        if (is_array($parsed)) {
            return $parsed;
        }

        return null;
    }

    /**
     * Walk JSON text character-by-character to escape raw control chars inside strings and strip JS comments outside strings.
     */
    private function sanitizeJsonSyntax(string $input): string
    {
        $len = strlen($input);
        $out = '';
        $inString = false;
        $escaped = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $input[$i];

            if ($inString) {
                if ($escaped) {
                    $out .= $ch;
                    $escaped = false;
                    continue;
                }
                if ($ch === '\\') {
                    $out .= $ch;
                    $escaped = true;
                    continue;
                }
                if ($ch === '"') {
                    $out .= $ch;
                    $inString = false;
                    continue;
                }
                if ($ch === "\n") {
                    $out .= '\\n';
                    continue;
                }
                if ($ch === "\r") {
                    continue;
                }
                if ($ch === "\t") {
                    $out .= '\\t';
                    continue;
                }
                $ord = ord($ch);
                if ($ord < 0x20) {
                    continue;
                }
                $out .= $ch;
                continue;
            }

            // Outside string: strip // line comments and /* ... */ block comments
            if ($ch === '/' && $i + 1 < $len) {
                $next = $input[$i + 1];
                if ($next === '/') {
                    $i += 2;
                    while ($i < $len && $input[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                if ($next === '*') {
                    $end = strpos($input, '*/', $i + 2);
                    if ($end !== false) {
                        $i = $end + 1;
                        continue;
                    }
                }
            }

            if ($ch === '"') {
                $inString = true;
            }
            $out .= $ch;
        }

        return $out;
    }

    /**
     * Find all balanced top-level { ... } substrings while respecting strings and escape sequences.
     *
     * @return array<int, string>
     */
    private function findBalancedJsonObjects(string $text): array
    {
        $results = [];
        $len = strlen($text);
        $depth = 0;
        $start = -1;
        $inString = false;
        $escaped = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }

            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === '{') {
                if ($depth === 0) {
                    $start = $i;
                }
                $depth++;
            } elseif ($ch === '}') {
                if ($depth > 0) {
                    $depth--;
                    if ($depth === 0 && $start !== -1) {
                        $results[] = substr($text, $start, $i - $start + 1);
                        $start = -1;
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Attempt to close an object truncated near max_tokens by trimming dangling tokens and closing open delimiters.
     */
    private function closeTruncatedJson(string $raw): ?string
    {
        $cleaned = rtrim($this->sanitizeJsonSyntax($raw));
        if ($cleaned === '' || $cleaned[0] !== '{') {
            return null;
        }

        $len = strlen($cleaned);
        $stack = [];
        $inString = false;
        $escaped = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $cleaned[$i];
            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }
            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === '{') {
                $stack[] = '}';
            } elseif ($ch === '[') {
                $stack[] = ']';
            } elseif (($ch === '}' || $ch === ']') && !empty($stack)) {
                array_pop($stack);
            }
        }

        if (empty($stack) && !$inString) {
            return $cleaned;
        }

        // Trim back to last safe separator if truncated mid-key or mid-value
        $working = $cleaned;
        if ($inString) {
            if ($escaped) {
                $working = substr($working, 0, -1);
            }
            $working .= '"';
        }

        // Remove trailing comma or dangling key: without value
        $working = (string) preg_replace('/,\s*"[^"]*"\s*:\s*$/', '', $working);
        $working = (string) preg_replace('/,\s*"[^"]*"\s*$/', '', $working);
        $working = rtrim($working, " \t\n\r,:");

        // Recompute stack on cleaned prefix
        $stack = [];
        $inString = false;
        $escaped = false;
        $wLen = strlen($working);
        for ($i = 0; $i < $wLen; $i++) {
            $ch = $working[$i];
            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                }
                continue;
            }
            if ($ch === '"') {
                $inString = true;
            } elseif ($ch === '{') {
                $stack[] = '}';
            } elseif ($ch === '[') {
                $stack[] = ']';
            } elseif (($ch === '}' || $ch === ']') && !empty($stack)) {
                array_pop($stack);
            }
        }

        while (!empty($stack)) {
            $working .= array_pop($stack);
        }

        return $working;
    }
}
