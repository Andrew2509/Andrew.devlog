<?php

namespace App\Services;

use App\Models\AffiliateCampaign;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\AffiliateSetting;
use App\Models\HostingPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AffiliateService
{
    public function getSettings(): AffiliateSetting
    {
        return AffiliateSetting::hostinger();
    }

    public function getDisclosure(): string
    {
        try {
            if (!Schema::hasTable('affiliate_settings')) {
                return AffiliateSetting::DEFAULT_DISCLOSURE;
            }

            return $this->getSettings()->disclosure;
        } catch (Throwable) {
            return AffiliateSetting::DEFAULT_DISCLOSURE;
        }
    }

    public function isAffiliateConfigured(): bool
    {
        try {
            if (!Schema::hasTable('affiliate_settings')) {
                return trim((string) config('services.hostinger.affiliate_url', '')) !== '';
            }
            $settings = $this->getSettings();

            return $settings->is_active && $settings->resolved_referral_url !== null;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve official Hostinger destination URL without inventing fake affiliate IDs
     * and without interfering with Hostinger's referral cookie attribution.
     */
    public function resolveTargetUrl(
        string $productType,
        ?string $productRef = null,
        ?AffiliateLink $link = null,
        ?HostingPackage $package = null
    ): string {
        // 1. Explicit AffiliateLink target URL (configured by admin using official Hostinger link)
        if ($link && $link->is_active && filter_var($link->target_url, FILTER_VALIDATE_URL)) {
            return $link->target_url;
        }

        // 2. HostingPackage linked AffiliateLink or explicit custom official referral URL
        if ($package) {
            if ($package->affiliateLink && $package->affiliateLink->is_active && filter_var($package->affiliateLink->target_url, FILTER_VALIDATE_URL)) {
                return $package->affiliateLink->target_url;
            }
            if ($package->custom_referral_url && filter_var($package->custom_referral_url, FILTER_VALIDATE_URL)) {
                return $package->custom_referral_url;
            }
        }

        // 3. Matching active AffiliateLink by product_type + product_ref (or product_type default)
        try {
            if (Schema::hasTable('affiliate_links')) {
                if ($productRef) {
                    $exact = AffiliateLink::where('is_active', true)
                        ->where('product_type', $productType)
                        ->where('product_ref', $productRef)
                        ->first();
                    if ($exact && filter_var($exact->target_url, FILTER_VALIDATE_URL)) {
                        return $exact->target_url;
                    }
                }

                $typeDefault = AffiliateLink::where('is_active', true)
                    ->where('product_type', $productType)
                    ->whereNull('product_ref')
                    ->first();
                if ($typeDefault && filter_var($typeDefault->target_url, FILTER_VALIDATE_URL)) {
                    return $typeDefault->target_url;
                }
            }
        } catch (Throwable) {
            // fallback cleanly
        }

        // 4. Global official Hostinger Affiliate Referral URL from AffiliateSettings or .env
        try {
            if (Schema::hasTable('affiliate_settings')) {
                $settings = $this->getSettings();
                if ($settings->is_active && $settings->resolved_referral_url) {
                    return $settings->resolved_referral_url;
                }
            }
        } catch (Throwable) {
            // fallback cleanly
        }

        // 5. Safe official Hostinger fallback (no fabricated referral ID)
        if ($productType === 'domain') {
            $domainService = app(HostingerDomainService::class);
            if ($productRef && str_contains($productRef, '.')) {
                return $domainService->buildPurchaseUrl($productRef);
            }

            return $domainService->getDomainsLandingUrl();
        }

        if ($productType === 'vps') {
            return 'https://www.hostinger.com/vps-hosting';
        }

        return (string) config('services.hostinger.hosting_url', 'https://www.hostinger.com/web-hosting');
    }

    /**
     * Record internal click event cleanly (never alters cookies or claims a click is a sale).
     */
    public function recordClick(
        Request $request,
        string $productType,
        string $productName,
        string $targetUrl,
        ?AffiliateLink $link = null,
        ?AffiliateCampaign $campaign = null,
        ?HostingPackage $package = null
    ): AffiliateClick {
        $settings = Schema::hasTable('affiliate_settings') ? $this->getSettings() : null;
        $campaignCode = trim((string) $request->query('campaign', ''))
            ?: ($campaign?->code ?? $link?->campaign?->code ?? $settings?->default_campaign);

        $sourcePage = trim((string) $request->query('from', ''))
            ?: $this->extractPathFromReferer((string) $request->headers->get('referer', ''));

        $trafficSource = trim((string) $request->query('utm_source', ''))
            ?: $this->detectTrafficSource((string) $request->headers->get('referer', ''));

        $ip = $request->ip() ?? 'unknown';
        $ua = (string) $request->userAgent();

        $click = AffiliateClick::create([
            'affiliate_link_id' => $link?->id,
            'campaign_id' => $campaign?->id ?? $link?->campaign_id,
            'hosting_package_id' => $package?->id,
            'product_type' => mb_substr($productType, 0, 40),
            'product_name' => mb_substr($productName, 0, 180),
            'target_url' => mb_substr($targetUrl, 0, 1200),
            'source_page' => $sourcePage ? mb_substr($sourcePage, 0, 255) : null,
            'campaign_code' => $campaignCode ? mb_substr($campaignCode, 0, 80) : null,
            'device_type' => $this->detectDeviceType($ua),
            'traffic_source' => mb_substr($trafficSource, 0, 120),
            'ip_hash' => hash('sha256', $ip . '|' . config('app.key')),
            'user_agent_hash' => hash('sha256', $ua),
            'clicked_at' => now(),
        ]);

        if ($link) {
            $link->increment('clicks_count');
        }

        return $click;
    }

    /**
     * Build real internal click analytics report (explicitly distinguishing clicks from Hostinger sales).
     *
     * @return array<string, mixed>
     */
    public function getClickAnalytics(int $days = 30): array
    {
        $since = now()->subDays(max(1, min(365, $days)));
        $base = AffiliateClick::where('clicked_at', '>=', $since);

        $totalClicks = (clone $base)->count();
        $uniqueClicks = (clone $base)->distinct('ip_hash')->count('ip_hash');

        $perProduct = (clone $base)
            ->select('product_name', 'product_type', DB::raw('COUNT(*) as total_clicks'), DB::raw('COUNT(DISTINCT ip_hash) as unique_clicks'))
            ->groupBy('product_name', 'product_type')
            ->orderByDesc('total_clicks')
            ->limit(12)
            ->get();

        $perCampaign = (clone $base)
            ->select(DB::raw("COALESCE(campaign_code, 'tanpa-campaign') as campaign_code"), DB::raw('COUNT(*) as total_clicks'), DB::raw('COUNT(DISTINCT ip_hash) as unique_clicks'))
            ->groupBy('campaign_code')
            ->orderByDesc('total_clicks')
            ->limit(10)
            ->get();

        $perPage = (clone $base)
            ->select(DB::raw("COALESCE(source_page, '/') as source_page"), DB::raw('COUNT(*) as total_clicks'))
            ->groupBy('source_page')
            ->orderByDesc('total_clicks')
            ->limit(10)
            ->get();

        $byDevice = (clone $base)
            ->select('device_type', DB::raw('COUNT(*) as total_clicks'))
            ->groupBy('device_type')
            ->orderByDesc('total_clicks')
            ->get();

        $bySource = (clone $base)
            ->select('traffic_source', DB::raw('COUNT(*) as total_clicks'))
            ->groupBy('traffic_source')
            ->orderByDesc('total_clicks')
            ->limit(8)
            ->get();

        return [
            'days' => $days,
            'total_clicks' => $totalClicks,
            'unique_clicks' => $uniqueClicks,
            'per_product' => $perProduct,
            'per_campaign' => $perCampaign,
            'per_page' => $perPage,
            'by_device' => $byDevice,
            'by_source' => $bySource,
        ];
    }

    private function detectDeviceType(string $ua): string
    {
        $lower = strtolower($ua);
        if ($lower === '' || str_contains($lower, 'bot') || str_contains($lower, 'crawl') || str_contains($lower, 'spider')) {
            return 'bot';
        }
        if (str_contains($lower, 'ipad') || str_contains($lower, 'tablet')) {
            return 'tablet';
        }
        if (str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function extractPathFromReferer(string $referer): ?string
    {
        if ($referer === '') {
            return null;
        }
        $path = parse_url($referer, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    private function detectTrafficSource(string $referer): string
    {
        if ($referer === '') {
            return 'direct';
        }
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($host === '' || $host === $appHost || $host === 'localhost' || $host === '127.0.0.1') {
            return 'internal';
        }

        return $host;
    }
}
