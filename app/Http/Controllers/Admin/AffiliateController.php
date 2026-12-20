<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateCampaign;
use App\Models\AffiliateClick;
use App\Models\AffiliateLink;
use App\Models\AffiliateReport;
use App\Services\AffiliateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AffiliateController extends Controller
{
    public function settings(AffiliateService $affiliateService)
    {
        $setting = $affiliateService->getSettings();
        $envAffiliateUrl = config('services.hostinger.affiliate_url');
        $envAffiliateId = config('services.hostinger.affiliate_id');
        $isConfigured = $affiliateService->isAffiliateConfigured();

        return view('admin.affiliate.settings', compact('setting', 'envAffiliateUrl', 'envAffiliateId', 'isConfigured'));
    }

    public function updateSettings(Request $request, AffiliateService $affiliateService): RedirectResponse
    {
        $validated = $request->validate([
            'affiliate_id' => 'nullable|string|max:120',
            'referral_url' => 'nullable|url|max:500',
            'default_campaign' => 'nullable|string|max:100',
            'utm_source' => 'nullable|string|max:80',
            'utm_medium' => 'nullable|string|max:80',
            'disclosure_text' => 'required|string|max:1000',
            'notes' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        $setting = $affiliateService->getSettings();
        $setting->update([
            'affiliate_id' => trim((string) ($validated['affiliate_id'] ?? '')) ?: null,
            'referral_url' => trim((string) ($validated['referral_url'] ?? '')) ?: null,
            'default_campaign' => trim((string) ($validated['default_campaign'] ?? 'marketplace-main')) ?: 'marketplace-main',
            'utm_source' => trim((string) ($validated['utm_source'] ?? 'andrewdevlog')) ?: 'andrewdevlog',
            'utm_medium' => trim((string) ($validated['utm_medium'] ?? 'affiliate')) ?: 'affiliate',
            'disclosure_text' => trim($validated['disclosure_text']),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Pengaturan Hostinger Affiliate berhasil disimpan.');
    }

    public function linksIndex()
    {
        $links = AffiliateLink::with('campaign')->latest()->get();
        $campaigns = AffiliateCampaign::orderBy('name')->get();
        $productTypes = AffiliateLink::PRODUCT_TYPES;

        return view('admin.affiliate.links', compact('links', 'campaigns', 'productTypes'));
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $data = $this->validateLink($request);
        $data['slug'] = $this->uniqueLinkSlug($data['slug'] ?: $data['name']);
        AffiliateLink::create($data);

        return back()->with('success', 'Affiliate link berhasil ditambahkan.');
    }

    public function updateLink(Request $request, AffiliateLink $link): RedirectResponse
    {
        $data = $this->validateLink($request, $link);
        $data['slug'] = $this->uniqueLinkSlug($data['slug'] ?: $data['name'], $link->id);
        $link->update($data);

        return back()->with('success', "Affiliate link {$link->name} berhasil diperbarui.");
    }

    public function toggleLink(AffiliateLink $link): RedirectResponse
    {
        $link->update(['is_active' => !$link->is_active]);

        return back()->with('success', 'Status affiliate link diperbarui.');
    }

    public function destroyLink(AffiliateLink $link): RedirectResponse
    {
        $link->delete();

        return back()->with('success', 'Affiliate link dihapus.');
    }

    public function campaignsIndex()
    {
        $campaigns = AffiliateCampaign::withCount(['links', 'clicks'])->latest()->get();

        return view('admin.affiliate.campaigns', compact('campaigns'));
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:140',
            'slug' => 'nullable|string|max:140',
            'code' => 'nullable|string|max:100',
            'landing_page' => 'nullable|string|max:240',
            'promo_text' => 'nullable|string|max:300',
            'description' => 'nullable|string|max:500',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $slug = Str::slug((string) ($validated['slug'] ?: $validated['name'])) ?: 'campaign';
        if (AffiliateCampaign::withTrashed()->where('slug', $slug)->exists()) {
            $slug .= '-' . random_int(10, 99);
        }

        AffiliateCampaign::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'code' => trim((string) ($validated['code'] ?? $slug)) ?: $slug,
            'landing_page' => $validated['landing_page'] ?: null,
            'promo_text' => $validated['promo_text'] ?: null,
            'description' => $validated['description'] ?: null,
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Campaign affiliate berhasil dibuat.');
    }

    public function updateCampaign(Request $request, AffiliateCampaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:140',
            'code' => 'nullable|string|max:100',
            'landing_page' => 'nullable|string|max:240',
            'promo_text' => 'nullable|string|max:300',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
        ]);

        $campaign->update([
            'name' => trim($validated['name']),
            'code' => trim((string) ($validated['code'] ?? $campaign->slug)) ?: $campaign->slug,
            'landing_page' => $validated['landing_page'] ?: null,
            'promo_text' => $validated['promo_text'] ?: null,
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Campaign affiliate diperbarui.');
    }

    public function toggleCampaign(AffiliateCampaign $campaign): RedirectResponse
    {
        $campaign->update(['is_active' => !$campaign->is_active]);

        return back()->with('success', 'Status campaign diperbarui.');
    }

    public function destroyCampaign(AffiliateCampaign $campaign): RedirectResponse
    {
        $campaign->delete();

        return back()->with('success', 'Campaign dihapus.');
    }

    public function analytics(Request $request, AffiliateService $affiliateService)
    {
        $days = in_array((int) $request->query('days', 30), [7, 30, 90, 365], true)
            ? (int) $request->query('days', 30)
            : 30;

        $summary = $affiliateService->getClickAnalytics($days);
        $recentClicks = AffiliateClick::with(['link', 'campaign'])
            ->latest('clicked_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.affiliate.analytics', compact('summary', 'recentClicks', 'days'));
    }

    public function exportAnalyticsCsv(Request $request): StreamedResponse
    {
        $days = max(1, min(365, (int) $request->query('days', 30)));
        $filename = 'andrewdevlog-affiliate-clicks-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($days) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Clicked At', 'Product Type', 'Product Name', 'Campaign Code', 'Source Page', 'Device', 'Traffic Source', 'Target URL']);

            AffiliateClick::where('clicked_at', '>=', now()->subDays($days))
                ->orderByDesc('clicked_at')
                ->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            optional($row->clicked_at)->toDateTimeString(),
                            $row->product_type,
                            $row->product_name,
                            $row->campaign_code ?? '-',
                            $row->source_page ?? '-',
                            $row->device_type,
                            $row->traffic_source ?? '-',
                            $row->target_url,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function reportsIndex()
    {
        $reports = AffiliateReport::orderByDesc('report_period')->orderByDesc('id')->paginate(25);
        $totals = [
            'internal_clicks' => AffiliateClick::count(),
            'reported_clicks' => (int) AffiliateReport::sum('clicks_reported'),
            'conversions' => (int) AffiliateReport::sum('conversions_count'),
            'estimated_commission' => (float) AffiliateReport::sum('estimated_commission'),
            'approved_commission' => (float) AffiliateReport::sum('approved_commission'),
        ];

        return view('admin.affiliate.reports', compact('reports', 'totals'));
    }

    public function storeReport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'report_period' => 'required|string|max:40',
            'campaign_code' => 'nullable|string|max:120',
            'clicks_reported' => 'nullable|integer|min:0',
            'conversions_count' => 'nullable|integer|min:0',
            'estimated_commission' => 'nullable|numeric|min:0',
            'approved_commission' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'status' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:500',
        ]);

        AffiliateReport::create([
            'report_period' => trim($validated['report_period']),
            'campaign_code' => trim((string) ($validated['campaign_code'] ?? '')) ?: null,
            'source' => 'manual_official_dashboard',
            'clicks_reported' => (int) ($validated['clicks_reported'] ?? 0),
            'conversions_count' => (int) ($validated['conversions_count'] ?? 0),
            'estimated_commission' => (float) ($validated['estimated_commission'] ?? 0),
            'approved_commission' => (float) ($validated['approved_commission'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'IDR')),
            'status' => $validated['status'] ?: 'verified',
            'notes' => $validated['notes'] ?: null,
            'imported_at' => now(),
        ]);

        return back()->with('success', 'Laporan komisi resmi Hostinger berhasil dicatat.');
    }

    public function importReportsCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) {
            return back()->with('error', 'Gagal membaca file CSV.');
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->with('error', 'File CSV kosong.');
        }

        $cols = array_map(static fn ($h) => strtolower(trim((string) $h)), $header);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $assoc = [];
            foreach ($cols as $idx => $name) {
                $assoc[$name] = trim((string) ($row[$idx] ?? ''));
            }

            $period = $assoc['report_period'] ?? $assoc['report_date'] ?? $assoc['date'] ?? now()->format('Y-m');

            AffiliateReport::create([
                'report_period' => mb_substr($period, 0, 40),
                'campaign_code' => ($assoc['campaign_code'] ?? $assoc['campaign_name'] ?? $assoc['campaign'] ?? null) ?: null,
                'source' => 'hostinger_csv_import',
                'clicks_reported' => max(0, (int) ($assoc['clicks_reported'] ?? $assoc['clicks'] ?? 0)),
                'conversions_count' => max(0, (int) ($assoc['conversions_count'] ?? $assoc['conversions'] ?? 0)),
                'estimated_commission' => max(0, (float) ($assoc['estimated_commission'] ?? 0)),
                'approved_commission' => max(0, (float) ($assoc['approved_commission'] ?? 0)),
                'currency' => strtoupper((string) ($assoc['currency'] ?? 'IDR')) ?: 'IDR',
                'status' => ($assoc['status'] ?? 'verified') ?: 'verified',
                'notes' => ($assoc['notes'] ?? null) ?: 'Diimpor dari CSV Dashboard Affiliate Hostinger',
                'imported_at' => now(),
            ]);
            $imported++;
        }

        fclose($handle);

        return back()->with('success', "{$imported} baris laporan komisi resmi berhasil diimpor dari CSV.");
    }

    public function exportReportsCsv(): StreamedResponse
    {
        $filename = 'andrewdevlog-commission-reports-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['report_period', 'source', 'campaign_code', 'clicks_reported', 'conversions_count', 'estimated_commission', 'approved_commission', 'currency', 'status', 'notes']);

            AffiliateReport::orderByDesc('report_period')->orderByDesc('id')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->report_period,
                        $row->source,
                        $row->campaign_code,
                        $row->clicks_reported,
                        $row->conversions_count,
                        $row->estimated_commission,
                        $row->approved_commission,
                        $row->currency,
                        $row->status,
                        $row->notes,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroyReport(AffiliateReport $report): RedirectResponse
    {
        $report->delete();

        return back()->with('success', 'Baris laporan komisi dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLink(Request $request, ?AffiliateLink $existing = null): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:140',
            'slug' => 'nullable|string|max:140',
            'campaign_id' => 'nullable|integer|exists:affiliate_campaigns,id',
            'product_type' => 'required|in:' . implode(',', array_keys(AffiliateLink::PRODUCT_TYPES)),
            'product_ref' => 'nullable|string|max:140',
            'target_url' => 'required|url|max:500',
            'landing_page' => 'nullable|string|max:240',
            'cta_text' => 'nullable|string|max:100',
            'promo_badge' => 'nullable|string|max:100',
            'banner_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $bannerPath = $existing?->banner_image;
        if ($request->hasFile('banner_image')) {
            $bannerPath = $request->file('banner_image')->store('affiliate-banners', 'public');
        }

        return [
            'name' => trim($validated['name']),
            'slug' => Str::slug((string) ($validated['slug'] ?: $validated['name'])),
            'campaign_id' => $validated['campaign_id'] ?: null,
            'product_type' => $validated['product_type'],
            'product_ref' => $validated['product_ref'] ?: null,
            'target_url' => trim($validated['target_url']),
            'landing_page' => $validated['landing_page'] ?: null,
            'cta_text' => $validated['cta_text'] ?: 'Beli di Hostinger',
            'promo_badge' => $validated['promo_badge'] ?: null,
            'banner_image' => $bannerPath,
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function uniqueLinkSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'hostinger-link';
        $candidate = $slug;
        $i = 2;

        while (
            AffiliateLink::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $slug . '-' . $i++;
        }

        return $candidate;
    }
}
