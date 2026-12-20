<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\ServiceCategory;
use App\Services\BloggerService;

class SitemapController extends Controller
{
    protected $blogger;

    public function __construct(BloggerService $blogger)
    {
        $this->blogger = $blogger;
    }

    public function index()
    {
        $urls = [];

        $urls[] = [
            'loc' => url('/'),
            'lastmod' => now()->startOfMonth()->format('Y-m-d'),
            'priority' => '1.0',
            'changefreq' => 'daily',
        ];

        $staticPages = [
            ['path' => '/portofolio', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/domain-checker', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['path' => '/templates', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/harga', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['path' => '/joki', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['path' => '/blog', 'priority' => '0.8', 'changefreq' => 'daily'],
            ['path' => '/pesan', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['path' => '/me', 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['path' => '/privacy', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['path' => '/terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach ($staticPages as $page) {
            $urls[] = [
                'loc' => url($page['path']),
                'lastmod' => now()->startOfWeek()->format('Y-m-d'),
                'priority' => $page['priority'],
                'changefreq' => $page['changefreq'],
            ];
        }

        // Dynamic Published Portfolios (/portofolio/{slug})
        $portfolios = Portfolio::published()->ordered()->get();
        foreach ($portfolios as $project) {
            if (!empty($project->slug)) {
                $urls[] = [
                    'loc' => route('portfolio.show', $project->slug),
                    'lastmod' => $project->updated_at ? $project->updated_at->format('Y-m-d') : now()->format('Y-m-d'),
                    'priority' => $project->is_featured ? '0.8' : '0.7',
                    'changefreq' => 'monthly',
                ];
            }
        }

        // Dynamic Service Categories (/harga/{slug})
        $categories = ServiceCategory::where(function ($q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        })->get();
        foreach ($categories as $category) {
            $urls[] = [
                'loc' => route('harga.layanan', $category->slug),
                'lastmod' => $category->updated_at ? $category->updated_at->format('Y-m-d') : now()->format('Y-m-d'),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        // Dynamic Blog Posts from Blogger
        if (setting('blogger_api_key', config('services.blogger.key')) && setting('blogger_blog_id', config('services.blogger.blog_id'))) {
            $posts = $this->blogger->getPosts(50);
            if ($posts && $posts->getItems()) {
                foreach ($posts->getItems() as $post) {
                    $updatedAt = isset($post->updated) ? date('Y-m-d', strtotime($post->updated)) : now()->format('Y-m-d');
                    $urls[] = [
                        'loc' => route('blog.show', ['id' => $post->id]),
                        'lastmod' => $updatedAt,
                        'priority' => '0.6',
                        'changefreq' => 'monthly',
                    ];
                }
            }
        }

        return response()->view('sitemap', compact('urls'))
            ->header('Content-Type', 'text/xml');
    }
}
