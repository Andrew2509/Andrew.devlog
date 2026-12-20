<?php

namespace App\Services;

use App\Models\ApiLog;
use App\Models\HostingPackage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HostingerHostingSyncService
{
    public const CACHE_KEY = 'hostinger.hosting_packages_catalog.v1';

    public function __construct(
        private readonly HostingerDomainService $domainService
    ) {}

    /**
     * Sync official Hostinger HOSTING and VPS catalog prices (1m, 1y, 2y, 4y) and verified VPS hardware specs
     * directly from GET /api/billing/v1/catalog.
     *
     * @return array<string, mixed>
     */
    public function syncCatalog(bool $force = false): array
    {
        $token = $this->domainService->getApiToken();
        if (!$token) {
            return [
                'ok' => false,
                'error_code' => 'MISSING_API_TOKEN',
                'message' => 'HOSTINGER_API_TOKEN belum dikonfigurasi. Harga paket hosting tetap bisa dikelola manual oleh admin.',
                'synced_count' => 0,
            ];
        }

        if (!$force && Cache::has('hostinger.hosting_sync_cooldown')) {
            return [
                'ok' => true,
                'message' => 'Sinkronisasi katalog hosting baru saja dilakukan.',
                'synced_count' => 0,
                'cached' => true,
            ];
        }

        $catalogById = [];
        $totalLatency = 0;

        foreach (['HOSTING', 'VPS'] as $category) {
            $startedAt = microtime(true);
            try {
                $response = Http::baseUrl($this->domainService->getBaseUrl())
                    ->withToken($token)
                    ->acceptJson()
                    ->connectTimeout(6)
                    ->timeout($this->domainService->getTimeout())
                    ->get('/api/billing/v1/catalog', ['category' => $category]);
            } catch (ConnectionException $e) {
                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
                ApiLog::record('hostinger', "/api/billing/v1/catalog?category={$category}", 'GET', null, false, $latencyMs, 'API_TIMEOUT', 'Timeout menyinkronkan katalog hosting Hostinger.');

                return [
                    'ok' => false,
                    'error_code' => 'API_TIMEOUT',
                    'message' => 'Koneksi ke Hostinger Catalog API mengalami timeout saat mengambil katalog ' . $category . '.',
                    'synced_count' => 0,
                ];
            } catch (Throwable) {
                return [
                    'ok' => false,
                    'error_code' => 'API_ERROR',
                    'message' => 'Terjadi gangguan saat menyinkronkan katalog ' . $category . ' dari Hostinger.',
                    'synced_count' => 0,
                ];
            }

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $totalLatency += $latencyMs;

            ApiLog::record(
                'hostinger',
                "/api/billing/v1/catalog?category={$category}",
                'GET',
                $response->status(),
                $response->successful(),
                $latencyMs,
                $response->successful() ? null : ('HTTP_' . $response->status()),
                $response->successful() ? "Katalog {$category} berhasil dimuat." : "Gagal memuat katalog {$category}."
            );

            if ($response->status() === 401 || $response->status() === 403) {
                return [
                    'ok' => false,
                    'error_code' => 'INVALID_API_TOKEN',
                    'message' => 'Token Hostinger API ditolak (HTTP ' . $response->status() . ').',
                    'synced_count' => 0,
                ];
            }

            if ($response->successful() && is_array($response->json())) {
                foreach ($response->json() as $item) {
                    if (is_array($item) && !empty($item['id'])) {
                        $catalogById[strtolower((string) $item['id'])] = $item;
                    }
                }
            }
        }

        if (empty($catalogById)) {
            return [
                'ok' => false,
                'error_code' => 'EMPTY_CATALOG',
                'message' => 'Tidak ada item hosting/VPS yang diterima dari katalog Hostinger.',
                'synced_count' => 0,
            ];
        }

        $synced = 0;
        $now = now();

        foreach (HostingPackage::all() as $pkg) {
            $itemId = strtolower(trim((string) ($pkg->catalog_item_id ?? '')));
            if ($itemId === '' || !isset($catalogById[$itemId])) {
                continue;
            }

            // Do not overwrite prices explicitly pinned to manual mode by admin
            $item = $catalogById[$itemId];
            $tiers = $this->extractPricingTiers($item['prices'] ?? []);
            if (empty($tiers)) {
                continue;
            }

            // Select best promotional multi-year tier (48m or 24m) for headline monthly display,
            // while storing ALL tiers (1m, 12m, 24m, 48m) transparently.
            $bestTier = $tiers['48'] ?? $tiers['24'] ?? $tiers['12'] ?? reset($tiers);

            $updates = [
                'pricing_tiers' => array_values($tiers),
                'api_synced_at' => $now,
            ];

            if ($pkg->pricing_source !== 'manual') {
                $updates['currency'] = $bestTier['currency'];
                $updates['monthly_price'] = $bestTier['first_monthly_price'];
                $updates['normal_monthly_price'] = $bestTier['normal_monthly_price'];
                $updates['renewal_monthly_price'] = $bestTier['normal_monthly_price'];
                $updates['discount_percent'] = $bestTier['discount_percent'];
                $updates['billing_period_months'] = $bestTier['months'];
                $updates['pricing_source'] = 'hostinger_api';
            }

            // Sync verified hardware metadata when present in Hostinger VPS catalog
            $meta = is_array($item['metadata'] ?? null) ? $item['metadata'] : null;
            if ($meta) {
                if (!empty($meta['cpus'])) {
                    $updates['cpu_info'] = $meta['cpus'] . ' vCPU';
                }
                if (!empty($meta['memory']) && is_numeric($meta['memory'])) {
                    $gb = (int) round(((int) $meta['memory']) / 1024);
                    $updates['ram_info'] = $gb . ' GB RAM';
                }
                if (!empty($meta['disk_space']) && is_numeric($meta['disk_space'])) {
                    $gb = (int) round(((int) $meta['disk_space']) / 1024);
                    $updates['storage'] = $gb . ' GB NVMe Disk';
                }
                if (!empty($meta['bandwidth']) && is_numeric($meta['bandwidth'])) {
                    $tb = (int) round(((int) $meta['bandwidth']) / 1024 / 1024);
                    $updates['bandwidth'] = $tb . ' TB Bandwidth';
                }
            }

            $pkg->update($updates);
            $synced++;
        }

        self::forgetCache();
        Cache::put('hostinger.hosting_sync_cooldown', true, 30);

        return [
            'ok' => true,
            'message' => "Berhasil menyinkronkan harga resmi {$synced} paket hosting/VPS dari Hostinger Catalog API.",
            'synced_count' => $synced,
            'latency_ms' => $totalLatency,
        ];
    }

    /**
     * Load active hosting packages (auto-syncing once if API token configured & no synced records yet).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCatalog(bool $allowAutoSync = true): array
    {
        if (!Schema::hasTable('hosting_packages')) {
            return [];
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $packages = HostingPackage::active()->ordered()->get();
        $hasSynced = $packages->contains(fn (HostingPackage $p) => $p->api_synced_at !== null);

        if ($allowAutoSync && !$hasSynced && $this->domainService->hasApiToken()) {
            $this->syncCatalog(false);
            $packages = HostingPackage::active()->ordered()->get();
        }

        $data = $packages->map(fn (HostingPackage $p) => $p->toCardArray())->values()->all();
        Cache::put(self::CACHE_KEY, $data, 1800);

        return $data;
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<int, mixed>  $rawPrices
     * @return array<string, array<string, mixed>>
     */
    private function extractPricingTiers(array $rawPrices): array
    {
        $tiers = [];

        foreach ($rawPrices as $row) {
            if (!is_array($row) || empty($row['period']) || empty($row['price'])) {
                continue;
            }
            $period = (int) $row['period'];
            $unit = strtolower((string) ($row['period_unit'] ?? 'month'));
            $months = $unit === 'year' ? ($period * 12) : $period;
            if ($months <= 0) {
                continue;
            }

            $currency = strtoupper((string) ($row['currency'] ?? 'IDR'));
            $divisor = $currency === 'IDR' ? 100 : 1;
            $normalTotal = (int) round(((int) $row['price']) / $divisor);
            $firstTotal = (int) round(((int) ($row['first_period_price'] ?? $row['price'])) / $divisor);

            $normalMonthly = (int) round($normalTotal / $months);
            $firstMonthly = (int) round($firstTotal / $months);
            $discount = ($normalTotal > 0 && $firstTotal < $normalTotal)
                ? (int) round((($normalTotal - $firstTotal) / $normalTotal) * 100)
                : 0;

            $label = match ($months) {
                1 => '1 Bulan',
                12 => '12 Bulan (1 Tahun)',
                24 => '24 Bulan (2 Tahun)',
                48 => '48 Bulan (4 Tahun)',
                default => "{$months} Bulan",
            };

            $tiers[(string) $months] = [
                'price_id' => (string) ($row['id'] ?? ''),
                'months' => $months,
                'label' => $label,
                'currency' => $currency,
                'first_total' => $firstTotal,
                'normal_total' => $normalTotal,
                'first_monthly_price' => $firstMonthly,
                'normal_monthly_price' => $normalMonthly,
                'discount_percent' => $discount,
            ];
        }

        ksort($tiers, SORT_NUMERIC);

        return $tiers;
    }
}
