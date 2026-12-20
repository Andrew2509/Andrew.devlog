<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateClick;
use App\Models\Client;
use App\Models\DigitalService;
use App\Models\HostingPackage;
use App\Models\Inquiry;
use App\Models\JokiPackage;
use App\Models\JokiService;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\ServiceOrder;
use App\Models\Template;
use App\Services\AffiliateService;
use App\Services\BloggerService;
use App\Services\OpenRouterService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(BloggerService $bloggerService, OpenRouterService $openRouterService, AffiliateService $affiliateService)
    {
        $now = Carbon::now();
        $monthlyTrend = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $now->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $monthlyTrend[] = [
                'label' => $monthStart->translatedFormat('M Y'),
                'short_label' => $monthStart->translatedFormat('M'),
                'inquiries' => Inquiry::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
                'portfolios' => Portfolio::whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            ];
        }

        $portfolioByCategory = Portfolio::select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $totalInquiries = Inquiry::count();
        $newInquiriesCount = Inquiry::where('status', 'new')->count();

        $stats = [
            'total_portfolio' => Portfolio::count(),
            'featured_portfolio' => Portfolio::where('is_featured', true)->count(),
            'total_inquiries' => $totalInquiries,
            'new_inquiries_count' => $newInquiriesCount,
            'read_inquiries_count' => max(0, $totalInquiries - $newInquiriesCount),
            'total_prices' => Price::count(),
            'popular_prices_count' => Price::where('is_popular', true)->count(),
            'total_categories' => ServiceCategory::count(),
            'total_clients' => Client::count(),
            'partners_count' => Client::where('type', 'partner')->count(),
            'techs_count' => Client::where('type', 'tech')->count(),
            'total_templates' => Template::count(),
            'active_templates' => Template::where('status', true)->count(),
            'total_joki_services' => JokiService::count(),
            'total_joki_packages' => JokiPackage::count(),
            'affiliate_clicks_30d' => AffiliateClick::where('clicked_at', '>=', now()->subDays(30))->count(),
            'hosting_packages_active' => HostingPackage::active()->count(),
            'digital_services_active' => DigitalService::active()->count(),
            'service_orders_total' => ServiceOrder::count(),
            'service_orders_pending' => ServiceOrder::where('status', 'pending_payment')->count(),
            'latest_inquiries' => Inquiry::with('serviceCategory')->latest()->take(5)->get(),
            'latest_portfolios' => Portfolio::latest()->take(5)->get(),
            'monthly_trend' => $monthlyTrend,
            'portfolio_by_category' => $portfolioByCategory,
            'integrations' => [
                'blogger_configured' => $bloggerService->isConfigured(),
                'orbit_wa_configured' => trim((string) setting('orbit_api_key')) !== '',
                'google_reviews_configured' => trim((string) setting('google_reviews_url')) !== '',
                'openrouter_configured' => $openRouterService->hasApiKey() && $openRouterService->isEnabled(),
                'hostinger_affiliate_configured' => $affiliateService->isAffiliateConfigured(),
            ],
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
