<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Template;
use App\Models\JokiService;
use App\Services\PortfolioCatalogService;
use App\Services\PricingCatalogService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $portfolios = Portfolio::published()
            ->ordered()
            ->take(6)
            ->get();

        $prices = Price::where('is_visible_home', true)
            ->orderBy('order')
            ->orderBy('price')
            ->take(3)
            ->get();

        if ($prices->isEmpty()) {
            $prices = Price::orderBy('order')->orderBy('price')->take(3)->get();
        }

        $portfolioCount = Portfolio::published()->count();
        $allClients = \App\Models\Client::where('is_active', true)
            ->whereIn('type', ['partner', 'tech'])
            ->orderBy('order')
            ->orderBy('name')
            ->get();
        $partners = $allClients->where('type', 'partner')->values();
        $techs = $allClients->where('type', 'tech')->values();
        $googleReviewsIframe = setting('google_reviews_iframe') ?: 'https://5d994d31ef99443986d2ad9bf3283ff9.elf.site';

        return view('index', compact('portfolios', 'portfolioCount', 'prices', 'partners', 'techs', 'googleReviewsIframe'));
    }

    public function portfolio(PortfolioCatalogService $catalog)
    {
        $portfolios = $catalog->getPublishedProjects();
        $presentedProjects = $portfolios
            ->map(fn (Portfolio $p) => $catalog->presentProject($p))
            ->values()
            ->all();
        $featuredModel = $catalog->resolveFeaturedProject($portfolios);
        $featuredProject = $featuredModel ? $catalog->presentProject($featuredModel) : null;
        $stats = $catalog->computeStats($portfolios);
        $filterCategories = $catalog->getAvailableFilterCategories($portfolios);

        return view('page.portofolio', compact(
            'portfolios',
            'presentedProjects',
            'featuredProject',
            'stats',
            'filterCategories'
        ));
    }

    public function portfolioShow(string $slug, PortfolioCatalogService $catalog)
    {
        $query = Portfolio::where('slug', $slug);
        if (!auth()->check()) {
            $query->published();
        }

        $portfolio = $query->firstOrFail();
        $presented = $catalog->presentProject($portfolio);
        $relatedProjects = $catalog->getRelatedProjects($portfolio, 3)
            ->map(fn (Portfolio $p) => $catalog->presentProject($p))
            ->values()
            ->all();

        return view('page.portofolio-detail', compact('portfolio', 'presented', 'relatedProjects'));
    }

    public function templates()
    {
        $templates = Template::where('status', true)->latest()->get();
        return view('page.templates', compact('templates'));
    }

    public function templatePreview($id)
    {
        $template = Template::findOrFail($id);
        
        // If it's a link, we can just return a redirect or show an error
        // But for modal, we already handle links directly.
        // This is mainly for HTML templates.
        if ($template->content_type === 'link') {
            return redirect($template->content);
        }

        return response($template->content);
    }

    /**
     * Proxy external URL to allow interactive preview in iframe (bypass X-Frame-Options)
     */
    public function externalPreview(Request $request)
    {
        $url = $request->get('url');
        if (!$url) return response('No URL provided', 400);

        try {
            // Enhanced Headers to bypass 406/403/Cloudflare minor rules
            $headers = [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
                'Cache-Control' => 'no-cache',
                'Pragma' => 'no-cache',
                'Sec-Ch-Ua' => '"Not A(Brand";v="99", "Google Chrome";v="121", "Chromium";v="121"',
                'Sec-Ch-Ua-Mobile' => '?0',
                'Sec-Ch-Ua-Platform' => '"Windows"',
                'Sec-Fetch-Dest' => 'document',
                'Sec-Fetch-Mode' => 'navigate',
                'Sec-Fetch-Site' => 'none',
                'Sec-Fetch-User' => '?1',
                'Upgrade-Insecure-Requests' => '1',
            ];

            // Initial fetch
            $response = \Illuminate\Support\Facades\Http::withHeaders($headers)->get($url);
            $html = $response->body();

            // Intelligent Wrapper Extractor 3.0: Optimized for ?item=ID and various iframe patterns
            $iframeRegex = '/<iframe[^>]+(?:id|name)=["\'](?:preview-frame|demo-iframe|preview-iframe|main-iframe)["\'][^>]+src=["\']([^"\']+)["\']/i';
            if (preg_match($iframeRegex, $html, $matches)) {
                $iframeSrc = $matches[1];
                
                // Resolve relative URLs if necessary
                if (!filter_var($iframeSrc, FILTER_VALIDATE_URL)) {
                    $parsedUrl = parse_url($url);
                    $domain = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '');
                    if (str_starts_with($iframeSrc, '/')) {
                        $iframeSrc = $domain . $iframeSrc;
                    } else {
                        $path = dirname($parsedUrl['path'] ?? '/');
                        $iframeSrc = $domain . rtrim($path, '/') . '/' . $iframeSrc;
                    }
                }
                
                $url = $iframeSrc;
                // Re-fetch using the same robust headers, adding Referer to satisfy some strict checks
                $headers['Referer'] = $request->get('url'); 
                $response = \Illuminate\Support\Facades\Http::withHeaders($headers)->get($url);
                $html = $response->body();
            }

            // Inject <base> tag to fix relative links
            $baseUrlParts = parse_url($url);
            $baseHref = ($baseUrlParts['scheme'] ?? 'https') . '://' . ($baseUrlParts['host'] ?? '');
            
            if (isset($baseUrlParts['path'])) {
                $path = $baseUrlParts['path'];
                if (preg_match('/\.[a-z0-9]+$/i', $path)) {
                    $baseHref .= dirname($path);
                } else {
                    $baseHref .= $path;
                }
            }
            $baseHref = rtrim($baseHref, '/') . '/';

            // ATOMIC SANITIZATION 3.0: More aggressive blocking
            // Strip entire script blocks that check for top/self
            $html = preg_replace('/<script\b[^>]*>[\s\S]*?(?:top\s*!==?\s*self|window\.top\s*!==?\s*window\.self|Access Denied|Embedding not allowed|Developer Tools|X-Frame-Options)[\s\S]*?<\/script>/i', '<!-- Removed anti-iframe script -->', $html);

            // Neutralize breakouts and breakout checks
            $html = preg_replace('/if\s*\(\s*(window\.)?top\s*!==?\s*(window\.)?self\s*\)/i', 'if(false)', $html);
            $html = preg_replace('/(window\.)?top\.location\s*=\s*/i', '// blocked breakout: ', $html);
            $html = preg_replace('/document\.write\s*\(\s*["\']Access Denied/i', '// blocked access denied write: ', $html);

            // survival script 3.0 - Injected at the very start of <head>
            $survivalScript = '
            <script>
                (function() {
                    // Spoof browser properties to hide being an iframe/bot
                    try {
                        Object.defineProperty(window, "outerWidth", { get: () => window.innerWidth });
                        Object.defineProperty(window, "outerHeight", { get: () => window.innerHeight });
                        Object.defineProperty(navigator, "webdriver", { get: () => false });
                        window.chrome = { runtime: {}, loadTimes: Date.now, csi: () => {}, getBrowserSearchProxyw: () => {} };
                    } catch(e) {}

                    // Root bypass for frame busting
                    try {
                        Object.defineProperty(window, "top", { get: () => window.self });
                        Object.defineProperty(window, "parent", { get: () => window.self });
                        Object.defineProperty(document, "referrer", { get: () => "' . $url . '" });
                    } catch(e) {}

                    // Prevent error message injection via innerHTML
                    const originalSet = Object.getOwnPropertyDescriptor(Element.prototype, "innerHTML").set;
                    Object.defineProperty(Element.prototype, "innerHTML", {
                        set: function(v) {
                            if (typeof v === "string" && /access denied|developer tools|embedding/i.test(v)) {
                                console.warn("Proxy: Suppressed security message.");
                                return;
                            }
                            originalSet.call(this, v);
                        }
                    });

                    // Neutralize alert/confirm if used for protection
                    window.alert = function(m) { if (!/access denied|embedded/i.test(m)) console.log("Alert:", m); };
                })();
            </script>';

            $baseTag = '<base href="' . $baseHref . '">';
            
            if (stripos($html, '<head>') !== false) {
                $html = preg_replace('/<head>/i', '<head>' . $baseTag . $survivalScript, $html, 1);
            } else {
                $html = $baseTag . $survivalScript . $html;
            }

            return response($html)->header('Content-Type', 'text/html');

        } catch (\Exception $e) {
            return response("Error: Unable to fetch external template. Link may be highly protected. (" . $e->getMessage() . ")", 500);
        }
    }

    public function harga(PricingCatalogService $catalog)
    {
        $categoriesWithStats = $catalog->getMainCategoriesWithStats();
        $mainFaqs = $catalog->getMainPricingFaqs();
        $totalPackages = (int) $categoriesWithStats->sum('package_count');
        $totalCategories = $categoriesWithStats->count();

        return view('page.harga', compact('categoriesWithStats', 'mainFaqs', 'totalPackages', 'totalCategories'));
    }

    public function layanan(string $slug, PricingCatalogService $catalog)
    {
        $currentCategory = $catalog->resolveCategory($slug);
        if (!$currentCategory) {
            abort(404);
        }

        $activeParent = $currentCategory->parent_id
            ? ServiceCategory::find($currentCategory->parent_id)
            : $currentCategory;

        $siblings = $activeParent
            ? $activeParent->children()
                ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))
                ->orderBy('order')
                ->orderBy('name')
                ->get()
            : collect();

        // Include this category and all its active children to show all related prices
        $categoryIds = [$currentCategory->id];
        if (!$currentCategory->parent_id && $siblings->isNotEmpty()) {
            $categoryIds = array_merge($categoryIds, $siblings->pluck('id')->all());
        }

        $prices = Price::with('category')
            ->where('is_visible_pricing', true)
            ->whereIn('service_category_id', $categoryIds)
            ->orderBy('order')
            ->orderBy('price')
            ->get();

        $presentedPackages = $prices
            ->map(fn (Price $p) => $catalog->presentPackage($p, $currentCategory))
            ->values()
            ->all();

        $profile = $catalog->getCategoryProfile($currentCategory, $presentedPackages);
        $comparisonTable = $catalog->buildComparisonTable($currentCategory, $presentedPackages);

        $pricedOnly = collect($presentedPackages)->filter(fn ($p) => !$p['is_custom_price'] && $p['price_numeric'] > 0);
        $startingPrice = $pricedOnly->isNotEmpty() ? (float) $pricedOnly->min('price_numeric') : null;

        // Related parent categories for strong internal linking & SEO
        $relatedCategories = $catalog->getMainCategoriesWithStats()
            ->filter(fn ($item) => $item['category']->id !== ($activeParent?->id ?? $currentCategory->id))
            ->take(4)
            ->values();

        return view('page.layanan-detail', compact(
            'prices',
            'presentedPackages',
            'currentCategory',
            'activeParent',
            'siblings',
            'profile',
            'comparisonTable',
            'startingPrice',
            'relatedCategories'
        ));
    }

    public function pesan()
    {
        $categories = ServiceCategory::whereNull('parent_id')->orderBy('order')->get();
        return view('page.pesan', compact('categories'));
    }
    public function joki()
    {
        $services = JokiService::where('is_active', true)->with('packages')->orderBy('order')->get();
        
        $services_json = $services->map(fn($s) => [
            'id' => $s->id,
            'slug' => $s->slug,
            'title' => $s->title,
            'desc' => $s->desc,
            'icon' => $s->icon,
            'price' => $s->price
        ])->toJson();

        $services_raw_json = $services->toJson();

        return view('page.joki', compact('services_json', 'services_raw_json'));
    }
}
