<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiLog;
use App\Models\SeoPage;
use App\Services\AffiliateService;
use App\Services\HostingerDomainService;
use App\Services\OpenRouterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MarketplaceOpsController extends Controller
{
    public function seoIndex()
    {
        $pages = SeoPage::orderBy('route_key')->get();

        return view('admin.seo.index', compact('pages'));
    }

    public function seoStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'route_key' => 'required|string|max:80|unique:seo_pages,route_key',
            'path' => 'required|string|max:160',
            'label' => 'required|string|max:120',
            'meta_title' => 'required|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'og_title' => 'nullable|string|max:160',
            'og_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:300',
            'robots' => 'nullable|string|max:60',
        ]);

        SeoPage::create($validated);
        SeoPage::forgetCache();

        return back()->with('success', 'Halaman SEO berhasil ditambahkan.');
    }

    public function seoUpdate(Request $request, SeoPage $seoPage): RedirectResponse
    {
        $validated = $request->validate([
            'meta_title' => 'required|string|max:160',
            'meta_description' => 'nullable|string|max:320',
            'og_title' => 'nullable|string|max:160',
            'og_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:300',
            'robots' => 'nullable|string|max:60',
        ]);

        $seoPage->update($validated);
        SeoPage::forgetCache();

        return back()->with('success', "SEO metadata untuk {$seoPage->path} diperbarui.");
    }

    public function apiSettings(
        HostingerDomainService $domainService,
        AffiliateService $affiliateService,
        OpenRouterService $aiService
    ) {
        $status = [
            'hostinger_api_configured' => $domainService->hasApiToken(),
            'hostinger_token_masked' => $domainService->getMaskedToken(),
            'hostinger_base_url' => $domainService->getBaseUrl(),
            'hostinger_timeout' => $domainService->getTimeout(),
            'hostinger_affiliate_configured' => $affiliateService->isAffiliateConfigured(),
            'ai_configured' => $aiService->hasApiKey(),
            'ai_provider' => $aiService->getProviderLabel(),
            'ai_model' => $aiService->getModel(),
            'payment_mode' => setting('payment_gateway_mode') ?: config('services.payment.mode', 'sandbox'),
            'payment_webhook_configured' => trim((string) config('services.payment.webhook_secret')) !== '',
            'midtrans_configured' => trim((string) config('services.payment.midtrans_server_key')) !== '',
            'xendit_configured' => trim((string) config('services.payment.xendit_secret_key')) !== '',
        ];

        $recentLogs = ApiLog::latest('created_at')->take(10)->get();

        return view('admin.api-settings.index', compact('status', 'recentLogs'));
    }

    public function systemLogs(Request $request)
    {
        $providerFilter = $request->query('provider');
        $successFilter = $request->query('success');

        $logs = ApiLog::query()
            ->when($providerFilter, fn ($q) => $q->where('provider', $providerFilter))
            ->when($successFilter !== null && $successFilter !== '', fn ($q) => $q->where('success', $successFilter === '1'))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $summary = [
            'total' => ApiLog::count(),
            'success' => ApiLog::where('success', true)->count(),
            'error' => ApiLog::where('success', false)->count(),
            'avg_ms' => (int) round((float) (ApiLog::avg('latency_ms') ?? 0)),
        ];

        return view('admin.system-logs.index', compact('logs', 'summary', 'providerFilter', 'successFilter'));
    }

    public function clearApiLogs(): RedirectResponse
    {
        ApiLog::where('created_at', '<', now()->subDays(7))->delete();

        return back()->with('success', 'Log API yang lebih lama dari 7 hari berhasil dibersihkan.');
    }
}
