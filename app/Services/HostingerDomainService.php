<?php

namespace App\Services;

use App\Models\ApiLog;
use App\Models\DomainExtension;
use App\Models\DomainSearchLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HostingerDomainService
{
    public const PRICING_CACHE_KEY = 'hostinger.domain_pricing_map.v1';

    private const RESTRICTION_LABELS = [
        'co_id_legal_documents' => 'Memerlukan dokumen legalitas badan usaha Indonesia (NIB/SIUP/Akta).',
        'web_id_legal_documents' => 'Memerlukan verifikasi identitas KTP/SIM Indonesia.',
        'ac_id_legal_documents' => 'Khusus lembaga pendidikan tinggi resmi Indonesia.',
        'sch_id_legal_documents' => 'Khusus sekolah resmi Indonesia.',
        'or_id_legal_documents' => 'Memerlukan dokumen organisasi/komunitas resmi.',
        'v2.requires_ssl_certificate' => 'Ekstensi ini mewajibkan HTTPS / sertifikat SSL aktif di browser modern.',
    ];

    private const FALLBACK_ALTERNATIVE_TLDS = [
        'com', 'id', 'net', 'org', 'online', 'tech', 'my.id', 'co.id', 'dev', 'site',
    ];

    public function getApiToken(): ?string
    {
        try {
            $settingToken = trim((string) setting('hostinger_api_token', ''));
            if ($settingToken !== '') {
                return $this->stripBearerPrefix($settingToken);
            }
        } catch (Throwable) {
            // Settings table may not be migrated yet in early CLI boot
        }

        $envToken = trim((string) config('services.hostinger.api_token', ''));
        if ($envToken !== '') {
            return $this->stripBearerPrefix($envToken);
        }

        return null;
    }

    public function hasApiToken(): bool
    {
        return $this->getApiToken() !== null;
    }

    public function getMaskedToken(): ?string
    {
        $token = $this->getApiToken();
        if (!$token) {
            return null;
        }
        $len = strlen($token);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($token, 0, 4) . str_repeat('•', min(12, $len - 8)) . substr($token, -4);
    }

    public function getTokenSource(): string
    {
        try {
            if (trim((string) setting('hostinger_api_token', '')) !== '') {
                return 'settings';
            }
        } catch (Throwable) {
            // ignore
        }

        if (trim((string) config('services.hostinger.api_token', '')) !== '') {
            return 'env';
        }

        return 'none';
    }

    public function getBaseUrl(): string
    {
        try {
            $custom = trim((string) setting('hostinger_api_base_url', ''));
            if ($custom !== '' && filter_var($custom, FILTER_VALIDATE_URL)) {
                return rtrim($custom, '/');
            }
        } catch (Throwable) {
            // ignore
        }

        return rtrim((string) config('services.hostinger.base_url', 'https://developers.hostinger.com'), '/');
    }

    public function getTimeout(): int
    {
        try {
            $custom = setting('hostinger_api_timeout');
            if ($custom !== null && $custom !== '' && is_numeric($custom)) {
                return max(5, min(30, (int) $custom));
            }
        } catch (Throwable) {
            // ignore
        }

        return max(5, min(30, (int) config('services.hostinger.timeout', 15)));
    }

    public function getMaxTldsPerRequest(): int
    {
        return max(1, min(16, (int) config('services.hostinger.max_tlds_per_request', 16)));
    }

    public function getDomainsLandingUrl(): string
    {
        return (string) config('services.hostinger.domains_url', 'https://www.hostinger.com/domains');
    }

    /**
     * Build an official Hostinger domain purchase URL carrying the verified domain name.
     * Never invents undocumented checkout endpoints.
     */
    public function buildPurchaseUrl(string $domain): string
    {
        $customBase = null;
        try {
            $customBase = trim((string) setting('hostinger_purchase_base_url', ''));
        } catch (Throwable) {
            $customBase = null;
        }

        $base = $customBase !== '' && filter_var($customBase, FILTER_VALIDATE_URL)
            ? $customBase
            : (string) config('services.hostinger.purchase_base_url', 'https://www.hostinger.com/domain-name-search');

        $separator = str_contains($base, '?') ? '&' : '?';

        return $base . $separator . 'domain=' . rawurlencode(strtolower(trim($domain)));
    }

    /**
     * Validate and normalize user domain input (supports bare SLD or full domain with multi-part TLD).
     *
     * @return array{
     *   valid: bool,
     *   error?: string,
     *   error_code?: string,
     *   sld?: string,
     *   requested_tld?: string|null,
     *   normalized_query?: string
     * }
     */
    public function parseDomainInput(string $rawInput): array
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return [
                'valid' => false,
                'error_code' => 'EMPTY_DOMAIN',
                'error' => 'Nama domain tidak boleh kosong. Masukkan nama bisnis atau merek Anda.',
            ];
        }

        if (preg_match('/\s/', $trimmed)) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_WHITESPACE',
                'error' => 'Nama domain tidak boleh mengandung spasi. Gunakan huruf, angka, atau tanda hubung (-).',
            ];
        }

        $clean = strtolower($trimmed);
        $clean = preg_replace('#^https?://#i', '', $clean);
        $clean = preg_replace('#^www\.#i', '', $clean);
        $clean = explode('/', $clean)[0];
        $clean = explode('?', $clean)[0];
        $clean = explode('#', $clean)[0];
        $clean = trim($clean, '.');

        if ($clean === '') {
            return [
                'valid' => false,
                'error_code' => 'EMPTY_DOMAIN',
                'error' => 'Nama domain tidak valid. Masukkan nama domain yang ingin dicek.',
            ];
        }

        if (str_contains($clean, '..')) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_CHARACTERS',
                'error' => 'Format domain tidak valid (terdapat tanda titik berurutan).',
            ];
        }

        if (!preg_match('/^[a-z0-9.-]+$/', $clean)) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_CHARACTERS',
                'error' => 'Nama domain hanya boleh berisi huruf (a-z), angka (0-9), dan tanda hubung (-).',
            ];
        }

        $sld = $clean;
        $requestedTld = null;

        if (str_contains($clean, '.')) {
            $knownTlds = $this->getAllKnownTldsSortedByLength();
            $matchedTld = null;

            foreach ($knownTlds as $known) {
                $suffix = '.' . $known;
                if (str_ends_with($clean, $suffix) && strlen($clean) > strlen($suffix)) {
                    $matchedTld = $known;
                    $sld = substr($clean, 0, -strlen($suffix));
                    break;
                }
            }

            if ($matchedTld !== null) {
                $requestedTld = $matchedTld;
            } else {
                $parts = explode('.', $clean, 2);
                $sld = $parts[0];
                $requestedTld = $parts[1] ?? null;
            }
        }

        // Reject subdomain inputs like a.b.com — domain checker checks root second-level domain names
        if (str_contains($sld, '.')) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_SUBDOMAIN',
                'error' => 'Masukkan nama domain utama tanpa subdomain (contoh: namabisnis atau namabisnis.com).',
            ];
        }

        if (strlen($sld) < 2 || strlen($sld) > 63) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_LENGTH',
                'error' => 'Panjang nama domain harus antara 2 hingga 63 karakter.',
            ];
        }

        if (str_starts_with($sld, '-') || str_ends_with($sld, '-')) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_HYPHEN',
                'error' => 'Nama domain tidak boleh diawali atau diakhiri dengan tanda hubung (-).',
            ];
        }

        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])$/', $sld)) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_CHARACTERS',
                'error' => 'Format nama domain tidak valid. Gunakan huruf, angka, dan tanda hubung di tengah.',
            ];
        }

        if ($requestedTld !== null && !preg_match('/^[a-z]{2,}(?:\.[a-z]{2,})?$/', $requestedTld)) {
            return [
                'valid' => false,
                'error_code' => 'INVALID_TLD',
                'error' => 'Ekstensi domain tidak valid (contoh yang benar: .com, .id, .co.id).',
            ];
        }

        return [
            'valid' => true,
            'sld' => $sld,
            'requested_tld' => $requestedTld,
            'normalized_query' => $requestedTld ? "{$sld}.{$requestedTld}" : $sld,
        ];
    }

    /**
     * Get all active supported extensions with transparent pricing arrays (cached as plain arrays).
     * Automatically attempts a lightweight background catalog sync when token is configured and DB has no synced prices yet.
     *
     * @return array{
     *   extensions: array<int, array<string, mixed>>,
     *   by_tld: array<string, array<string, mixed>>,
     *   last_synced_at: string|null,
     *   last_synced_human: string|null,
     *   has_official_pricing: bool,
     *   api_configured: bool
     * }
     */
    public function getPricingCatalog(bool $allowAutoSync = true): array
    {
        if (!Schema::hasTable('domain_extensions')) {
            return [
                'extensions' => [],
                'by_tld' => [],
                'last_synced_at' => null,
                'last_synced_human' => null,
                'has_official_pricing' => false,
                'api_configured' => $this->hasApiToken(),
            ];
        }

        $cached = Cache::get(self::PRICING_CACHE_KEY);
        if (is_array($cached) && !empty($cached['extensions'])) {
            $cached['api_configured'] = $this->hasApiToken();
            return $cached;
        }

        $models = DomainExtension::active()->ordered()->get();
        $hasAnySynced = $models->contains(fn (DomainExtension $ext) => $ext->api_synced_at !== null);

        if ($allowAutoSync && !$hasAnySynced && $this->hasApiToken()) {
            $this->syncCatalogPricing(false);
            $models = DomainExtension::active()->ordered()->get();
        }

        $extensions = [];
        $byTld = [];
        $latestSync = null;
        $hasOfficial = false;

        foreach ($models as $ext) {
            $item = $ext->toPricingArray();
            $extensions[] = $item;
            $byTld[$item['tld']] = $item;

            if ($item['is_official_api']) {
                $hasOfficial = true;
            }
            if ($ext->api_synced_at && ($latestSync === null || $ext->api_synced_at->gt($latestSync))) {
                $latestSync = $ext->api_synced_at;
            }
        }

        $payload = [
            'extensions' => $extensions,
            'by_tld' => $byTld,
            'last_synced_at' => $latestSync?->toIso8601String(),
            'last_synced_human' => $latestSync ? ($latestSync->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB') : null,
            'has_official_pricing' => $hasOfficial,
            'api_configured' => $this->hasApiToken(),
        ];

        $ttl = max(60, (int) config('services.hostinger.pricing_cache_ttl', 3600));
        Cache::put(self::PRICING_CACHE_KEY, $payload, $ttl);

        return $payload;
    }

    public static function forgetPricingCache(): void
    {
        Cache::forget(self::PRICING_CACHE_KEY);
    }

    /**
     * Sync official Hostinger Domain Catalog pricing (registration, renewal, transfer, item_id, currency)
     * directly from GET /api/billing/v1/catalog?category=DOMAIN.
     *
     * @return array<string, mixed>
     */
    public function syncCatalogPricing(bool $force = false): array
    {
        $token = $this->getApiToken();
        if (!$token) {
            return [
                'ok' => false,
                'error_code' => 'MISSING_API_TOKEN',
                'message' => 'HOSTINGER_API_TOKEN belum dikonfigurasi pada backend.',
                'synced_count' => 0,
            ];
        }

        if (!$force && Cache::has('hostinger.catalog_sync_cooldown')) {
            return [
                'ok' => true,
                'message' => 'Sinkronisasi katalog baru saja dilakukan.',
                'synced_count' => 0,
                'cached' => true,
            ];
        }

        $startedAt = microtime(true);

        try {
            $response = Http::baseUrl($this->getBaseUrl())
                ->withToken($token)
                ->acceptJson()
                ->connectTimeout(6)
                ->timeout($this->getTimeout())
                ->get('/api/billing/v1/catalog', [
                    'category' => 'DOMAIN',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Hostinger catalog sync connection failed', ['error' => $this->sanitizeErrorMessage($e->getMessage())]);

            return [
                'ok' => false,
                'error_code' => 'API_UNREACHABLE',
                'message' => 'Tidak dapat terhubung ke Hostinger Catalog API (timeout atau jaringan terputus).',
                'synced_count' => 0,
            ];
        } catch (Throwable $e) {
            Log::warning('Hostinger catalog sync unexpected failure', ['error' => $this->sanitizeErrorMessage($e->getMessage())]);

            return [
                'ok' => false,
                'error_code' => 'API_ERROR',
                'message' => 'Terjadi gangguan saat menyinkronkan katalog harga Hostinger.',
                'synced_count' => 0,
            ];
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        ApiLog::record(
            'hostinger',
            '/api/billing/v1/catalog?category=DOMAIN',
            'GET',
            $response->status(),
            $response->successful(),
            $latencyMs,
            $response->successful() ? null : ('HTTP_' . $response->status()),
            $response->successful() ? 'Sinkronisasi katalog domain berhasil.' : 'Gagal sinkronisasi katalog domain.'
        );

        if ($response->status() === 401 || $response->status() === 403) {
            return [
                'ok' => false,
                'error_code' => 'INVALID_API_TOKEN',
                'message' => 'Token Hostinger API tidak valid atau tidak memiliki izin akses katalog.',
                'synced_count' => 0,
                'latency_ms' => $latencyMs,
            ];
        }

        if (!$response->successful()) {
            return [
                'ok' => false,
                'error_code' => 'HTTP_' . $response->status(),
                'message' => 'Hostinger Catalog API merespons HTTP ' . $response->status() . '.',
                'synced_count' => 0,
                'latency_ms' => $latencyMs,
            ];
        }

        $items = $response->json();
        if (!is_array($items)) {
            return [
                'ok' => false,
                'error_code' => 'INVALID_RESPONSE',
                'message' => 'Format respons katalog Hostinger tidak sesuai.',
                'synced_count' => 0,
                'latency_ms' => $latencyMs,
            ];
        }

        // Index registration & transfer catalog entries by compact TLD slug (e.g., co.id -> coid)
        $regByCompact = [];
        $transferByCompact = [];

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['id']) || !is_array($item['prices'] ?? null)) {
                continue;
            }
            $idLower = strtolower((string) $item['id']);

            if (preg_match('/-domain-([a-z0-9]+)$/', $idLower, $m)) {
                $compact = $m[1];
                $selectedPrice = $this->pickOneYearPrice($item['prices']);
                if ($selectedPrice !== null) {
                    $regByCompact[$compact] = [
                        'item_id' => (string) $item['id'],
                        'price_id' => (string) ($selectedPrice['id'] ?? ''),
                        'currency' => strtoupper((string) ($selectedPrice['currency'] ?? 'IDR')),
                        'period' => max(1, (int) ($selectedPrice['period'] ?? 1)),
                        'period_unit' => (string) ($selectedPrice['period_unit'] ?: 'year'),
                        'registration' => $this->convertMinorUnits($selectedPrice['first_period_price'] ?? $selectedPrice['price'] ?? null, (string) ($selectedPrice['currency'] ?? 'IDR')),
                        'renewal' => $this->convertMinorUnits($selectedPrice['price'] ?? null, (string) ($selectedPrice['currency'] ?? 'IDR')),
                    ];
                }
            } elseif (preg_match('/-domaintransfer-([a-z0-9]+)$/', $idLower, $m)) {
                $compact = $m[1];
                $firstPrice = $item['prices'][0] ?? null;
                if (is_array($firstPrice) && isset($firstPrice['price'])) {
                    $transferByCompact[$compact] = $this->convertMinorUnits(
                        $firstPrice['price'],
                        (string) ($firstPrice['currency'] ?? 'IDR')
                    );
                }
            }
        }

        $synced = 0;
        $now = now();
        $extensions = DomainExtension::all();

        foreach ($extensions as $ext) {
            $compact = str_replace('.', '', $ext->normalized_tld);
            $reg = $regByCompact[$compact] ?? null;
            $transfer = $transferByCompact[$compact] ?? null;

            if ($reg !== null || $transfer !== null) {
                $updates = ['api_synced_at' => $now];
                if ($reg !== null) {
                    $updates['catalog_item_id'] = $reg['item_id'];
                    $updates['catalog_price_id'] = $reg['price_id'] ?: null;
                    $updates['currency'] = $reg['currency'];
                    $updates['period'] = $reg['period'];
                    $updates['period_unit'] = $reg['period_unit'];
                    $updates['api_registration_price'] = $reg['registration'];
                    $updates['api_renewal_price'] = $reg['renewal'];
                    $updates['api_has_promo'] = $reg['registration'] !== null
                        && $reg['renewal'] !== null
                        && $reg['registration'] > 0
                        && $reg['registration'] < $reg['renewal'];
                }
                if ($transfer !== null) {
                    $updates['api_transfer_price'] = $transfer;
                }
                $ext->update($updates);
                $synced++;
            }
        }

        self::forgetPricingCache();
        Cache::put('hostinger.catalog_sync_cooldown', true, 30);

        return [
            'ok' => true,
            'message' => "Berhasil menyinkronkan harga resmi {$synced} ekstensi domain dari Hostinger Catalog API.",
            'synced_count' => $synced,
            'catalog_total' => count($items),
            'latency_ms' => $latencyMs,
            'synced_at' => $now->toIso8601String(),
        ];
    }

    /**
     * Check domain availability across requested/active Hostinger-supported TLDs and enrich with verified pricing.
     *
     * @param  array<int, string>  $requestedTlds
     * @return array<string, mixed>
     */
    public function checkAvailability(
        string $rawInput,
        array $requestedTlds = [],
        ?string $ipAddress = null,
        bool $includeSuggestionsIfTaken = true
    ): array {
        $parsed = $this->parseDomainInput($rawInput);
        if (!$parsed['valid']) {
            return [
                'ok' => false,
                'status_code' => 422,
                'error_code' => $parsed['error_code'],
                'message' => $parsed['error'],
            ];
        }

        $sld = $parsed['sld'];
        $explicitTld = $parsed['requested_tld'];

        $catalog = $this->getPricingCatalog(true);
        $activeTlds = array_keys($catalog['by_tld']);

        // Normalize requested TLDs against active Hostinger-supported extensions
        $selectedTlds = [];
        $unsupportedRequested = [];

        foreach ($requestedTlds as $rawTld) {
            $cleanTld = ltrim(strtolower(trim((string) $rawTld)), '.');
            if ($cleanTld === '') {
                continue;
            }
            if (empty($activeTlds) || in_array($cleanTld, $activeTlds, true)) {
                $selectedTlds[] = $cleanTld;
            } else {
                $unsupportedRequested[] = '.' . $cleanTld;
            }
        }

        if ($explicitTld !== null) {
            if (!empty($activeTlds) && !in_array($explicitTld, $activeTlds, true)) {
                return [
                    'ok' => false,
                    'status_code' => 422,
                    'error_code' => 'UNSUPPORTED_TLD',
                    'message' => "Ekstensi .{$explicitTld} belum diaktifkan pada katalog Domain Checker. Pilih salah satu ekstensi Hostinger yang tersedia.",
                    'supported_tlds' => array_map(static fn (string $t) => '.' . $t, $activeTlds),
                ];
            }
            array_unshift($selectedTlds, $explicitTld);
        }

        if (empty($selectedTlds)) {
            $selectedTlds = !empty($activeTlds) ? $activeTlds : ['com', 'net', 'org', 'id', 'co.id'];
        } elseif ($explicitTld !== null && count($selectedTlds) === 1) {
            // Also include popular comparison extensions when user typed a full domain like namabisnis.com
            foreach (array_slice($activeTlds, 0, 8) as $cmpTld) {
                $selectedTlds[] = $cmpTld;
            }
        }

        $selectedTlds = array_values(array_unique($selectedTlds));
        $maxTlds = $this->getMaxTldsPerRequest();
        $selectedTlds = array_slice($selectedTlds, 0, $maxTlds);
        $primaryTld = $explicitTld ?: ($selectedTlds[0] ?? 'com');

        $token = $this->getApiToken();
        if (!$token) {
            $this->recordSearchLog([
                'query' => $parsed['normalized_query'],
                'domain_label' => $sld,
                'primary_tld' => $primaryTld,
                'tlds_checked' => $selectedTlds,
                'total_checked' => count($selectedTlds),
                'error_count' => count($selectedTlds),
                'status' => 'error',
                'error_code' => 'MISSING_API_TOKEN',
                'error_message' => 'HOSTINGER_API_TOKEN belum dikonfigurasi.',
                'ip_hash' => $ipAddress ? hash('sha256', $ipAddress . config('app.key')) : null,
            ]);

            return [
                'ok' => false,
                'status_code' => 503,
                'error_code' => 'MISSING_API_TOKEN',
                'message' => 'Layanan Domain Checker belum terhubung ke Hostinger API. Administrator perlu mengonfigurasi HOSTINGER_API_TOKEN.',
            ];
        }

        $sortedForKey = $selectedTlds;
        sort($sortedForKey);
        $cacheKey = 'hostinger.domain_avail.v1.' . sha1($sld . '|' . implode(',', $sortedForKey));

        $startedAt = microtime(true);
        $fromCache = false;
        $rawItems = Cache::get($cacheKey);

        if (is_array($rawItems)) {
            $fromCache = true;
        } else {
            $apiCall = $this->callHostingerAvailability($token, $sld, $selectedTlds, false);
            if (!$apiCall['ok']) {
                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
                $this->recordSearchLog([
                    'query' => $parsed['normalized_query'],
                    'domain_label' => $sld,
                    'primary_tld' => $primaryTld,
                    'tlds_checked' => $selectedTlds,
                    'total_checked' => count($selectedTlds),
                    'error_count' => count($selectedTlds),
                    'status' => 'error',
                    'error_code' => $apiCall['error_code'],
                    'error_message' => $apiCall['message'],
                    'latency_ms' => $latencyMs,
                    'ip_hash' => $ipAddress ? hash('sha256', $ipAddress . config('app.key')) : null,
                ]);

                return [
                    'ok' => false,
                    'status_code' => $apiCall['status_code'] ?? 502,
                    'error_code' => $apiCall['error_code'],
                    'message' => $apiCall['message'],
                    'results' => $this->buildErrorFallbackResults($sld, $selectedTlds, $primaryTld, $catalog['by_tld']),
                ];
            }

            $rawItems = $apiCall['items'];
            $ttl = max(30, (int) config('services.hostinger.availability_cache_ttl', 180));
            Cache::put($cacheKey, $rawItems, $ttl);
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        // Map API results cleanly preserving requested TLD order (primary first)
        $indexedByDomain = [];
        foreach ($rawItems as $item) {
            if (is_array($item) && !empty($item['domain'])) {
                $indexedByDomain[strtolower((string) $item['domain'])] = $item;
            }
        }

        $results = [];
        $availableCount = 0;
        $takenCount = 0;
        $errorCount = 0;

        foreach ($selectedTlds as $tld) {
            $fqdn = "{$sld}.{$tld}";
            $apiRow = $indexedByDomain[$fqdn] ?? null;
            $pricing = $catalog['by_tld'][$tld] ?? $this->emptyPricingForTld($tld);

            if ($apiRow === null) {
                $status = 'ERROR';
                $isAvailable = false;
                $isPremium = false;
                $restriction = null;
                $errorCount++;
            } elseif (!empty($apiRow['is_available'])) {
                $status = 'AVAILABLE';
                $isAvailable = true;
                $isPremium = (bool) ($apiRow['is_premium'] ?? false);
                $restriction = $apiRow['restriction'] ?? null;
                $availableCount++;
            } else {
                $status = 'TAKEN';
                $isAvailable = false;
                $isPremium = (bool) ($apiRow['is_premium'] ?? false);
                $restriction = $apiRow['restriction'] ?? null;
                $takenCount++;
            }

            $results[] = $this->formatDomainCard(
                domain: $fqdn,
                sld: $sld,
                tld: $tld,
                isPrimary: $tld === $primaryTld,
                status: $status,
                isAvailable: $isAvailable,
                isPremium: $isPremium,
                restriction: is_string($restriction) ? $restriction : null,
                pricing: $pricing,
            );
        }

        $primaryResult = collect($results)->firstWhere('is_primary', true) ?? ($results[0] ?? null);
        $alternatives = [];

        if ($includeSuggestionsIfTaken && $primaryResult && $primaryResult['status'] === 'TAKEN') {
            // 1. Verified available extensions from current check
            foreach ($results as $row) {
                if (!$row['is_primary'] && $row['status'] === 'AVAILABLE') {
                    $alternatives[] = $row;
                }
            }

            // 2. If fewer than 4 verified alternatives, fetch additional verified alternatives via Hostinger API
            if (count($alternatives) < 4) {
                $extra = $this->suggestAlternatives(
                    $primaryResult['domain'],
                    array_column($results, 'domain'),
                    6
                );
                if (!empty($extra['suggestions'])) {
                    foreach ($extra['suggestions'] as $sug) {
                        $alternatives[] = $sug;
                    }
                }
            }

            $alternatives = array_slice($alternatives, 0, 8);
        }

        $this->recordSearchLog([
            'query' => $parsed['normalized_query'],
            'domain_label' => $sld,
            'primary_tld' => $primaryTld,
            'tlds_checked' => $selectedTlds,
            'total_checked' => count($results),
            'available_count' => $availableCount,
            'taken_count' => $takenCount,
            'error_count' => $errorCount,
            'status' => $errorCount > 0 ? ($availableCount + $takenCount > 0 ? 'partial_error' : 'error') : ($fromCache ? 'cache_hit' : 'success'),
            'latency_ms' => $latencyMs,
            'from_cache' => $fromCache,
            'results_snapshot' => array_map(static fn (array $r) => [
                'domain' => $r['domain'],
                'status' => $r['status'],
            ], array_slice($results, 0, 8)),
            'ip_hash' => $ipAddress ? hash('sha256', $ipAddress . config('app.key')) : null,
        ]);

        return [
            'ok' => true,
            'query' => $parsed['normalized_query'],
            'sld' => $sld,
            'primary_tld' => $primaryTld,
            'primary' => $primaryResult,
            'results' => $results,
            'alternatives' => $alternatives,
            'summary' => [
                'total' => count($results),
                'available' => $availableCount,
                'taken' => $takenCount,
                'error' => $errorCount,
            ],
            'meta' => [
                'from_cache' => $fromCache,
                'latency_ms' => $latencyMs,
                'pricing_last_synced_at' => $catalog['last_synced_at'],
                'pricing_last_synced_human' => $catalog['last_synced_human'],
                'has_official_pricing' => $catalog['has_official_pricing'],
                'hostinger_domains_url' => $this->getDomainsLandingUrl(),
                'unsupported_ignored' => $unsupportedRequested,
            ],
        ];
    }

    /**
     * Fetch verified available domain alternatives via Hostinger's official availability & AI suggestion endpoints.
     *
     * @param  array<int, string>  $excludeDomains
     * @return array<string, mixed>
     */
    public function suggestAlternatives(string $rawDomain, array $excludeDomains = [], int $limit = 6): array
    {
        $parsed = $this->parseDomainInput($rawDomain);
        if (!$parsed['valid']) {
            return [
                'ok' => false,
                'error_code' => $parsed['error_code'],
                'message' => $parsed['error'],
                'suggestions' => [],
            ];
        }

        $token = $this->getApiToken();
        if (!$token) {
            return [
                'ok' => false,
                'error_code' => 'MISSING_API_TOKEN',
                'message' => 'HOSTINGER_API_TOKEN belum dikonfigurasi.',
                'suggestions' => [],
            ];
        }

        $limit = max(1, min(10, $limit));
        $sld = $parsed['sld'];
        $baseDomain = $parsed['normalized_query'];
        $excludeSet = array_fill_keys(array_map('strtolower', $excludeDomains), true);
        $excludeSet[strtolower($baseDomain)] = true;

        $catalog = $this->getPricingCatalog(true);
        $suggestions = [];

        // 1. Check other popular Hostinger-supported TLDs for the exact same SLD via /api/domains/v1/availability
        $candidateTlds = array_values(array_filter(
            array_unique(array_merge(self::FALLBACK_ALTERNATIVE_TLDS, array_keys($catalog['by_tld']))),
            function (string $tld) use ($sld, $excludeSet, $catalog) {
                if (!empty($catalog['by_tld']) && !isset($catalog['by_tld'][$tld])) {
                    return false;
                }
                return !isset($excludeSet["{$sld}.{$tld}"]);
            }
        ));
        $candidateTlds = array_slice($candidateTlds, 0, 6);

        if (!empty($candidateTlds)) {
            $availRes = $this->callHostingerAvailability($token, $sld, $candidateTlds, false);
            if ($availRes['ok']) {
                foreach ($availRes['items'] as $item) {
                    if (!is_array($item) || empty($item['domain']) || empty($item['is_available'])) {
                        continue;
                    }
                    $fqdn = strtolower((string) $item['domain']);
                    if (isset($excludeSet[$fqdn])) {
                        continue;
                    }
                    $excludeSet[$fqdn] = true;
                    $parts = $this->splitDomainParts($fqdn);
                    $pricing = $catalog['by_tld'][$parts['tld']] ?? $this->emptyPricingForTld($parts['tld']);
                    $suggestions[] = $this->formatDomainCard(
                        domain: $fqdn,
                        sld: $parts['sld'],
                        tld: $parts['tld'],
                        isPrimary: false,
                        status: 'AVAILABLE',
                        isAvailable: true,
                        isPremium: (bool) ($item['is_premium'] ?? false),
                        restriction: is_string($item['restriction'] ?? null) ? $item['restriction'] : null,
                        pricing: $pricing,
                    );
                }
            }
        }

        // 2. Supplement with Hostinger's official AI alternative-names endpoint when more suggestions are needed
        if (count($suggestions) < $limit) {
            $remaining = $limit - count($suggestions);
            $aiCacheKey = 'hostinger.domain_suggest.v1.' . sha1($baseDomain . '|' . $remaining);
            $aiItems = Cache::get($aiCacheKey);

            if (!is_array($aiItems)) {
                try {
                    $res = Http::baseUrl($this->getBaseUrl())
                        ->withToken($token)
                        ->acceptJson()
                        ->connectTimeout(5)
                        ->timeout($this->getTimeout())
                        ->post('/api/domains/v1/availability/alternatives-from-domain', [
                            'domain' => str_contains($baseDomain, '.') ? $baseDomain : "{$sld}.com",
                            'limit' => min(6, $remaining + 2),
                        ]);

                    if ($res->successful() && is_array($res->json())) {
                        $aiItems = $res->json();
                        Cache::put($aiCacheKey, $aiItems, 300);
                    } else {
                        $aiItems = [];
                    }
                } catch (Throwable) {
                    $aiItems = [];
                }
            }

            foreach ($aiItems as $item) {
                $fqdn = is_string($item)
                    ? strtolower(trim($item))
                    : (is_array($item) && !empty($item['domain']) ? strtolower(trim((string) $item['domain'])) : '');

                if ($fqdn === '' || !str_contains($fqdn, '.') || isset($excludeSet[$fqdn])) {
                    continue;
                }
                if (is_array($item) && array_key_exists('is_available', $item) && !$item['is_available']) {
                    continue;
                }

                $excludeSet[$fqdn] = true;
                $parts = $this->splitDomainParts($fqdn);
                $pricing = $catalog['by_tld'][$parts['tld']] ?? $this->emptyPricingForTld($parts['tld']);

                $suggestions[] = $this->formatDomainCard(
                    domain: $fqdn,
                    sld: $parts['sld'],
                    tld: $parts['tld'],
                    isPrimary: false,
                    status: 'AVAILABLE',
                    isAvailable: true,
                    isPremium: (bool) (is_array($item) ? ($item['is_premium'] ?? false) : false),
                    restriction: is_array($item) && is_string($item['restriction'] ?? null) ? $item['restriction'] : null,
                    pricing: $pricing,
                );

                if (count($suggestions) >= $limit) {
                    break;
                }
            }
        }

        return [
            'ok' => true,
            'domain' => $baseDomain,
            'suggestions' => array_slice($suggestions, 0, $limit),
        ];
    }

    /**
     * Test live connectivity and token authentication against Hostinger API for Admin Dashboard.
     *
     * @return array<string, mixed>
     */
    public function testConnection(): array
    {
        $token = $this->getApiToken();
        if (!$token) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'HOSTINGER_API_TOKEN belum diisi di .env maupun pengaturan admin.',
                'token_source' => 'none',
            ];
        }

        $startedAt = microtime(true);

        try {
            $res = Http::baseUrl($this->getBaseUrl())
                ->withToken($token)
                ->acceptJson()
                ->connectTimeout(6)
                ->timeout($this->getTimeout())
                ->get('/api/billing/v1/catalog', [
                    'category' => 'DOMAIN',
                    'name' => '.COM*',
                ]);
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Gagal terhubung ke developers.hostinger.com (timeout / jaringan).',
                'token_source' => $this->getTokenSource(),
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status' => 'error',
                'message' => 'Terjadi error tak terduga saat menghubungi Hostinger API.',
                'token_source' => $this->getTokenSource(),
            ];
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        ApiLog::record(
            'hostinger',
            '/api/billing/v1/catalog?category=DOMAIN&name=.COM*',
            'GET',
            $res->status(),
            $res->successful(),
            $latencyMs,
            $res->successful() ? null : ('HTTP_' . $res->status()),
            $res->successful() ? 'Uji koneksi Hostinger API berhasil.' : 'Uji koneksi Hostinger API gagal.'
        );

        if ($res->status() === 401 || $res->status() === 403) {
            return [
                'ok' => false,
                'status' => 'unauthorized',
                'message' => 'Token Hostinger API ditolak (HTTP ' . $res->status() . '). Periksa validitas token di hPanel Hostinger.',
                'latency_ms' => $latencyMs,
                'token_source' => $this->getTokenSource(),
            ];
        }

        if (!$res->successful()) {
            return [
                'ok' => false,
                'status' => 'error',
                'message' => 'Hostinger API merespons HTTP ' . $res->status() . '.',
                'latency_ms' => $latencyMs,
                'token_source' => $this->getTokenSource(),
            ];
        }

        return [
            'ok' => true,
            'status' => 'connected',
            'message' => 'Terhubung ke Hostinger API resmi (' . $latencyMs . ' ms).',
            'latency_ms' => $latencyMs,
            'token_source' => $this->getTokenSource(),
        ];
    }

    /**
     * @param  array<int, string>  $tlds
     * @return array{ok: bool, items?: array<int, mixed>, error_code?: string, message?: string, status_code?: int}
     */
    private function callHostingerAvailability(string $token, string $sld, array $tlds, bool $withAlternatives = false): array
    {
        try {
            $response = Http::baseUrl($this->getBaseUrl())
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(6)
                ->timeout($this->getTimeout())
                ->post('/api/domains/v1/availability', [
                    'domain' => $sld,
                    'tlds' => array_values($tlds),
                    'with_alternatives' => $withAlternatives,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Hostinger availability timeout/unreachable', [
                'domain_label' => $sld,
                'error' => $this->sanitizeErrorMessage($e->getMessage()),
            ]);

            return [
                'ok' => false,
                'status_code' => 504,
                'error_code' => 'API_TIMEOUT',
                'message' => 'Koneksi ke Hostinger API mengalami timeout atau tidak dapat dijangkau. Silakan coba lagi sebentar lagi.',
            ];
        } catch (Throwable $e) {
            Log::warning('Hostinger availability unexpected error', [
                'domain_label' => $sld,
                'error' => $this->sanitizeErrorMessage($e->getMessage()),
            ]);

            return [
                'ok' => false,
                'status_code' => 502,
                'error_code' => 'API_UNREACHABLE',
                'message' => 'Terjadi gangguan saat menghubungi Hostinger API. Silakan coba beberapa saat lagi.',
            ];
        }

        $isSuccess = $response->successful();
        ApiLog::record(
            'hostinger',
            '/api/domains/v1/availability',
            'POST',
            $response->status(),
            $isSuccess,
            null,
            $isSuccess ? null : ('HTTP_' . $response->status()),
            $isSuccess ? "Cek ketersediaan domain ({$sld})." : 'Gagal mengecek ketersediaan domain.'
        );

        if ($response->status() === 401 || $response->status() === 403) {
            Log::warning('Hostinger API rejected token', ['status' => $response->status()]);

            return [
                'ok' => false,
                'status_code' => 503,
                'error_code' => 'INVALID_API_TOKEN',
                'message' => 'Autentikasi ke layanan Hostinger API gagal. Silakan hubungi administrator website.',
            ];
        }

        if ($response->status() === 422) {
            $bodyMsg = (string) ($response->json('message') ?? 'Nama domain atau ekstensi tidak diterima oleh Hostinger API.');

            return [
                'ok' => false,
                'status_code' => 422,
                'error_code' => 'VALIDATION_ERROR',
                'message' => $this->sanitizeErrorMessage($bodyMsg),
            ];
        }

        if ($response->status() === 429) {
            return [
                'ok' => false,
                'status_code' => 429,
                'error_code' => 'UPSTREAM_RATE_LIMITED',
                'message' => 'Batas permintaan pengecekan domain sementara tercapai. Mohon tunggu 30 detik lalu coba lagi.',
            ];
        }

        if (!$response->successful()) {
            return [
                'ok' => false,
                'status_code' => 502,
                'error_code' => 'HTTP_' . $response->status(),
                'message' => 'Layanan pengecekan domain Hostinger sedang mengalami gangguan (HTTP ' . $response->status() . ').',
            ];
        }

        $data = $response->json();
        if (!is_array($data)) {
            return [
                'ok' => false,
                'status_code' => 502,
                'error_code' => 'INVALID_RESPONSE',
                'message' => 'Respons Hostinger API tidak dapat diproses.',
            ];
        }

        return [
            'ok' => true,
            'items' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $pricing
     * @return array<string, mixed>
     */
    private function formatDomainCard(
        string $domain,
        string $sld,
        string $tld,
        bool $isPrimary,
        string $status,
        bool $isAvailable,
        bool $isPremium,
        ?string $restriction,
        array $pricing
    ): array {
        $affiliateUrl = null;
        if ($isAvailable) {
            try {
                $affiliateUrl = route('affiliate.go.product', ['type' => 'domain', 'ref' => $domain]);
            } catch (Throwable) {
                $affiliateUrl = $this->buildPurchaseUrl($domain);
            }
        }

        return [
            'domain' => $domain,
            'sld' => $sld,
            'tld' => $tld,
            'extension_label' => '.' . $tld,
            'is_primary' => $isPrimary,
            'status' => $status,
            'is_available' => $isAvailable,
            'is_premium' => $isPremium,
            'restriction' => $restriction,
            'restriction_label' => $restriction ? (self::RESTRICTION_LABELS[$restriction] ?? 'Memerlukan persyaratan registrasi khusus dari registri.') : null,
            'pricing' => $pricing,
            'purchase_url' => $isAvailable ? $this->buildPurchaseUrl($domain) : null,
            'affiliate_url' => $affiliateUrl,
            'hostinger_domains_url' => $this->getDomainsLandingUrl(),
        ];
    }

    /**
     * @param  array<int, string>  $tlds
     * @param  array<string, array<string, mixed>>  $pricingByTld
     * @return array<int, array<string, mixed>>
     */
    private function buildErrorFallbackResults(string $sld, array $tlds, string $primaryTld, array $pricingByTld): array
    {
        return array_map(function (string $tld) use ($sld, $primaryTld, $pricingByTld) {
            return $this->formatDomainCard(
                domain: "{$sld}.{$tld}",
                sld: $sld,
                tld: $tld,
                isPrimary: $tld === $primaryTld,
                status: 'ERROR',
                isAvailable: false,
                isPremium: false,
                restriction: null,
                pricing: $pricingByTld[$tld] ?? $this->emptyPricingForTld($tld),
            );
        }, $tlds);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPricingForTld(string $tld): array
    {
        return [
            'tld' => $tld,
            'label' => '.' . $tld,
            'currency' => 'IDR',
            'period' => 1,
            'period_unit' => 'year',
            'period_label' => 'tahun',
            'registration_price' => null,
            'registration_formatted' => null,
            'renewal_price' => null,
            'renewal_formatted' => null,
            'normal_price' => null,
            'normal_formatted' => null,
            'transfer_price' => null,
            'transfer_formatted' => null,
            'has_promo' => false,
            'discount_percent' => null,
            'promo_label' => null,
            'catalog_item_id' => null,
            'catalog_price_id' => null,
            'source' => 'unavailable',
            'source_label' => 'Harga belum tersedia',
            'is_official_api' => false,
            'is_manual' => false,
            'has_price' => false,
            'updated_at' => null,
            'updated_human' => null,
        ];
    }

    /**
     * @param  array<int, mixed>  $prices
     * @return array<string, mixed>|null
     */
    private function pickOneYearPrice(array $prices): ?array
    {
        $fallback = null;
        foreach ($prices as $price) {
            if (!is_array($price)) {
                continue;
            }
            if ($fallback === null) {
                $fallback = $price;
            }
            if ((int) ($price['period'] ?? 0) === 1 && strtolower((string) ($price['period_unit'] ?? '')) === 'year') {
                return $price;
            }
        }

        return $fallback;
    }

    private function convertMinorUnits(mixed $rawCents, string $currency): ?int
    {
        if (!is_numeric($rawCents)) {
            return null;
        }
        $intVal = (int) $rawCents;
        if ($intVal <= 0) {
            return null;
        }

        // Hostinger Billing Catalog returns prices in cents (1/100 of major currency unit)
        // e.g. IDR 15990000 -> Rp159.900; USD 1799 -> keep cents for USD formatting or divide by 100 for IDR
        if (strtoupper($currency) === 'IDR') {
            return (int) round($intVal / 100);
        }

        return $intVal;
    }

    /**
     * @return array<int, string>
     */
    private function getAllKnownTldsSortedByLength(): array
    {
        $tlds = ['co.id', 'web.id', 'my.id', 'ac.id', 'or.id', 'sch.id', 'biz.id', 'com', 'net', 'org', 'info', 'biz', 'online', 'site', 'store', 'shop', 'tech', 'dev', 'app', 'id'];

        try {
            if (Schema::hasTable('domain_extensions')) {
                $dbTlds = DomainExtension::pluck('tld')
                    ->map(static fn ($t) => ltrim(strtolower(trim((string) $t)), '.'))
                    ->filter()
                    ->all();
                $tlds = array_values(array_unique(array_merge($tlds, $dbTlds)));
            }
        } catch (Throwable) {
            // ignore
        }

        usort($tlds, static fn (string $a, string $b) => strlen($b) <=> strlen($a));

        return $tlds;
    }

    /**
     * @return array{sld: string, tld: string}
     */
    private function splitDomainParts(string $fqdn): array
    {
        $lower = strtolower(trim($fqdn));
        foreach ($this->getAllKnownTldsSortedByLength() as $known) {
            $suffix = '.' . $known;
            if (str_ends_with($lower, $suffix) && strlen($lower) > strlen($suffix)) {
                return [
                    'sld' => substr($lower, 0, -strlen($suffix)),
                    'tld' => $known,
                ];
            }
        }

        $parts = explode('.', $lower, 2);

        return [
            'sld' => $parts[0],
            'tld' => $parts[1] ?? 'com',
        ];
    }

    private function stripBearerPrefix(string $token): string
    {
        $clean = trim($token);
        $clean = preg_replace('/^Authorization:\s*/i', '', $clean);
        $clean = preg_replace('/^Bearer\s+/i', '', $clean);

        return trim((string) $clean);
    }

    private function sanitizeErrorMessage(string $message): string
    {
        $token = $this->getApiToken();
        if ($token && $token !== '') {
            $message = str_replace($token, '[REDACTED]', $message);
        }

        return mb_substr(trim($message), 0, 450);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function recordSearchLog(array $attributes): void
    {
        try {
            if (!Schema::hasTable('domain_search_logs')) {
                return;
            }
            DomainSearchLog::create($attributes);
        } catch (Throwable) {
            // Never fail a public domain search because of logging
        }
    }
}
