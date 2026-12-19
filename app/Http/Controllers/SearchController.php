<?php

namespace App\Http\Controllers;

use App\Models\JokiService;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Template;
use App\Services\BloggerService;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    protected $blogger;

    public function __construct(BloggerService $blogger)
    {
        $this->blogger = $blogger;
    }

    public function index(Request $request)
    {
        $query = trim((string) $request->get('q', ''));

        if ($query === '' || strlen($query) < 2) {
            return response()->json([
                'services' => [],
                'portfolio' => [],
                'templates' => [],
                'articles' => [],
            ]);
        }

        // 1. Search Services / Prices & Categories
        $prices = Price::with('category')
            ->where('is_visible_pricing', true)
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('service_name', 'like', "%{$query}%")
                    ->orWhere('subtitle', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get()
            ->map(function ($item) {
                $url = $item->category
                    ? route('harga.layanan', $item->category->slug) . '#package-' . $item->id
                    : $item->resolved_link;

                return [
                    'id' => $item->id,
                    'title' => $item->display_name,
                    'type' => ($item->category ? $item->category->name . ' · ' : '') . 'Rp ' . number_format((float) $item->price, 0, ',', '.'),
                    'icon' => 'tag',
                    'image' => null,
                    'url' => $url,
                ];
            });

        $categories = ServiceCategory::where('name', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->limit(4)
            ->get()
            ->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'title' => $cat->name,
                    'type' => 'Kategori Layanan',
                    'icon' => 'layers',
                    'image' => null,
                    'url' => route('harga.layanan', $cat->slug),
                ];
            });

        $joki = JokiService::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('desc', 'like', "%{$query}%");
            })
            ->limit(3)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => 'Joki Development',
                    'icon' => 'terminal',
                    'image' => null,
                    'url' => route('joki', ['service' => $item->slug]),
                ];
            });

        $services = $categories->concat($prices)->concat($joki)->take(6)->values();

        // 2. Search Portfolio (Published only)
        $portfolio = Portfolio::published()
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('category', 'like', "%{$query}%")
                    ->orWhere('short_description', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('technologies', 'like', "%{$query}%");
            })
            ->ordered()
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'type' => $item->normalized_category ?: 'Portofolio',
                    'icon' => 'briefcase',
                    'image' => $item->image_url,
                    'url' => !empty($item->slug)
                        ? route('portfolio.show', $item->slug)
                        : route('portfolio') . '#project-' . $item->id,
                ];
            });

        // 3. Search Templates
        $templates = Template::where('status', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('type', 'like', "%{$query}%");
            })
            ->limit(4)
            ->get()
            ->map(function ($tpl) {
                $types = Template::getTypes();
                return [
                    'id' => $tpl->id,
                    'title' => $tpl->name,
                    'type' => 'Template · ' . ($types[$tpl->type] ?? $tpl->type),
                    'icon' => 'layout-grid',
                    'image' => $tpl->thumbnail_url ?: null,
                    'url' => route('templates'),
                ];
            });

        // 4. Search Blog Articles (only if Blogger configured to avoid unnecessary slow API failures)
        $articles = [];
        if (setting('blogger_api_key', config('services.blogger.key')) && setting('blogger_blog_id', config('services.blogger.blog_id'))) {
            $blogResults = $this->blogger->searchPosts($query);
            if ($blogResults && isset($blogResults->items)) {
                foreach (array_slice($blogResults->items, 0, 5) as $post) {
                    preg_match('/<img.+src=[\'"](?P<src>.+?)[\'"].*>/i', $post->content ?? '', $matches);
                    $articles[] = [
                        'title' => $post->title,
                        'type' => 'Artikel Blog',
                        'icon' => 'book-open',
                        'image' => $matches['src'] ?? null,
                        'url' => route('blog.show', $post->id),
                    ];
                }
            }
        }

        return response()->json([
            'services' => $services,
            'portfolio' => $portfolio,
            'templates' => $templates,
            'articles' => $articles,
        ]);
    }
}
