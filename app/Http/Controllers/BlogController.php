<?php

namespace App\Http\Controllers;

use App\Services\BloggerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    protected $blogger;

    public function __construct(BloggerService $blogger)
    {
        $this->blogger = $blogger;
    }

    /**
     * Display the Andrew.DevLog editorial blog index with real articles,
     * dynamic category counts, search, and chronological sorting.
     */
    public function index(Request $request)
    {
        $pageToken = $request->get('page');
        $initialQuery = trim((string) $request->get('q', ''));
        $initialCategory = trim((string) $request->get('category', 'all'));
        $initialSort = in_array($request->get('sort'), ['newest', 'oldest'], true)
            ? $request->get('sort')
            : 'newest';

        // Fetch up to 36 real articles per Blogger page so instant client-side filtering & sorting feel snappy
        $postsResponse = $this->blogger->getPosts(36, $pageToken);

        if (!$postsResponse) {
            return view('page.blog', [
                'posts' => [],
                'articles' => [],
                'featuredArticle' => null,
                'categories' => [],
                'initialQuery' => $initialQuery,
                'initialCategory' => $initialCategory,
                'initialSort' => $initialSort,
                'nextPageToken' => null,
                'prevPageToken' => null,
                'error' => 'Artikel blog belum tersedia atau sedang disinkronkan. Silakan kunjungi kembali beberapa saat lagi atau hubungi tim kami untuk informasi layanan.',
            ]);
        }

        $rawItems = $postsResponse->getItems() ?? [];
        $articles = [];
        $categoryCounts = [];

        foreach ($rawItems as $item) {
            $normalized = $this->normalizeArticle($item);
            $articles[] = $normalized;

            foreach ($normalized['labels'] as $label) {
                $categoryCounts[$label] = ($categoryCounts[$label] ?? 0) + 1;
            }
        }

        // Order categories by frequency descending, then alphabetically
        uksort($categoryCounts, function ($a, $b) use ($categoryCounts) {
            if ($categoryCounts[$a] === $categoryCounts[$b]) {
                return strcasecmp($a, $b);
            }
            return $categoryCounts[$b] <=> $categoryCounts[$a];
        });

        $categories = [];
        foreach ($categoryCounts as $name => $count) {
            $categories[] = [
                'name' => $name,
                'slug' => Str::slug($name),
                'count' => $count,
            ];
        }

        // Validate initial category against real available categories (match by name or slug)
        $resolvedCategory = 'all';
        if ($initialCategory !== '' && strtolower($initialCategory) !== 'all') {
            foreach ($categories as $cat) {
                if (strcasecmp($cat['name'], $initialCategory) === 0 || strcasecmp($cat['slug'], $initialCategory) === 0) {
                    $resolvedCategory = $cat['name'];
                    break;
                }
            }
        }

        $featuredArticle = $articles[0] ?? null;

        return view('page.blog', [
            'posts' => $rawItems,
            'articles' => $articles,
            'featuredArticle' => $featuredArticle,
            'categories' => $categories,
            'initialQuery' => $initialQuery,
            'initialCategory' => $resolvedCategory,
            'initialSort' => $initialSort,
            'nextPageToken' => $postsResponse->getNextPageToken(),
            'prevPageToken' => $postsResponse->getPrevPageToken(),
        ]);
    }

    /**
     * Display a single blog article with extracted TOC, reading metrics,
     * related stories, prev/next article navigation, and Blogger comments.
     */
    public function show($id, Request $request)
    {
        $post = $this->blogger->getPost($id);

        if (!$post) {
            abort(404, 'Postingan tidak ditemukan.');
        }

        $article = $this->normalizeArticle($post);
        [$processedContent, $toc] = $this->prepareArticleBody((string) ($post->getContent() ?? ''), $article['title']);

        // Fetch recent articles to compute related articles + previous/next chronological links
        $recentResponse = $this->blogger->getPosts(25);
        $recentItems = $recentResponse ? ($recentResponse->getItems() ?? []) : [];

        $normalizedList = [];
        $currentIndex = null;
        foreach ($recentItems as $idx => $item) {
            $norm = $this->normalizeArticle($item);
            $normalizedList[] = $norm;
            if ((string) $norm['id'] === (string) $id) {
                $currentIndex = $idx;
            }
        }

        // Blogger returns newest first: index - 1 is newer (next), index + 1 is older (previous)
        $nextArticle = ($currentIndex !== null && isset($normalizedList[$currentIndex - 1]))
            ? $normalizedList[$currentIndex - 1]
            : null;
        $prevArticle = ($currentIndex !== null && isset($normalizedList[$currentIndex + 1]))
            ? $normalizedList[$currentIndex + 1]
            : null;

        // Prioritize related articles sharing labels, then fall back to latest other articles
        $currentLabelsLower = array_map('strtolower', $article['labels']);
        $scoredRelated = [];
        foreach ($normalizedList as $candidate) {
            if ((string) $candidate['id'] === (string) $id) {
                continue;
            }
            $overlap = 0;
            foreach ($candidate['labels'] as $lbl) {
                if (in_array(strtolower($lbl), $currentLabelsLower, true)) {
                    $overlap++;
                }
            }
            $scoredRelated[] = [
                'score' => $overlap,
                'article' => $candidate,
            ];
        }

        usort($scoredRelated, function ($a, $b) {
            if ($a['score'] === $b['score']) {
                return $b['article']['timestamp'] <=> $a['article']['timestamp'];
            }
            return $b['score'] <=> $a['score'];
        });

        $relatedArticles = array_map(fn ($row) => $row['article'], array_slice($scoredRelated, 0, 3));

        // Fetch comments for the post
        $commentsData = $this->blogger->getComments($id);
        $comments = $commentsData ? ($commentsData->getItems() ?? []) : [];

        return view('page.blog-detail', [
            'post' => $post,
            'article' => $article,
            'processedContent' => $processedContent,
            'toc' => $toc,
            'blogId' => $this->blogger->getBlogId(),
            'relatedArticles' => $relatedArticles,
            'prevArticle' => $prevArticle,
            'nextArticle' => $nextArticle,
            'comments' => $comments,
        ]);
    }

    /**
     * Normalize a Blogger Post object into a consistent editorial array
     * without altering any original content or inventing fake metadata.
     */
    protected function normalizeArticle($post): array
    {
        $rawHtml = (string) ($post->getContent() ?? '');
        $plainText = $this->extractPlainText($rawHtml);
        $wordCount = str_word_count($plainText);
        $readingMinutes = max(1, (int) ceil($wordCount / 200));

        // Extract thumbnail: prefer Blogger images API array, fall back to first <img> in body
        $image = null;
        $images = method_exists($post, 'getImages') ? $post->getImages() : null;
        if (!empty($images) && isset($images[0]) && method_exists($images[0], 'getUrl')) {
            $image = $images[0]->getUrl();
        }
        if (!$image && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawHtml, $match)) {
            $image = $match[1];
        }
        if ($image && str_starts_with($image, '//')) {
            $image = 'https:' . $image;
        }

        // Normalize real Blogger labels
        $rawLabels = method_exists($post, 'getLabels') ? ($post->getLabels() ?? []) : [];
        $labels = [];
        foreach ($rawLabels as $lbl) {
            $clean = trim((string) $lbl);
            if ($clean !== '') {
                $labels[] = $clean;
            }
        }
        $primaryCategory = $labels[0] ?? 'Artikel';

        // Author details
        $authorObj = method_exists($post, 'getAuthor') ? $post->getAuthor() : null;
        $authorName = ($authorObj && method_exists($authorObj, 'getDisplayName') && $authorObj->getDisplayName())
            ? $authorObj->getDisplayName()
            : setting('site_name', 'Andrew.DevLog');
        $authorUrl = ($authorObj && method_exists($authorObj, 'getUrl')) ? $authorObj->getUrl() : null;
        $authorAvatar = null;
        if ($authorObj && method_exists($authorObj, 'getImage') && $authorObj->getImage()) {
            $avatarUrl = $authorObj->getImage()->getUrl();
            if ($avatarUrl) {
                $authorAvatar = str_starts_with($avatarUrl, '//') ? 'https:' . $avatarUrl : $avatarUrl;
            }
        }

        // Publication & update timestamps
        $publishedRaw = method_exists($post, 'getPublished') ? $post->getPublished() : null;
        $updatedRaw = method_exists($post, 'getUpdated') ? $post->getUpdated() : $publishedRaw;

        try {
            $publishedCarbon = $publishedRaw ? Carbon::parse($publishedRaw) : Carbon::now();
        } catch (\Exception $e) {
            $publishedCarbon = Carbon::now();
        }

        try {
            $updatedCarbon = $updatedRaw ? Carbon::parse($updatedRaw) : $publishedCarbon;
        } catch (\Exception $e) {
            $updatedCarbon = $publishedCarbon;
        }

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $formattedDate = $publishedCarbon->day . ' ' . ($monthNames[$publishedCarbon->month] ?? $publishedCarbon->format('M')) . ' ' . $publishedCarbon->year;

        // First meaningful subtitle/lead & excerpt derived cleanly from real article content
        $subtitle = Str::limit($plainText, 165);
        $excerpt = Str::limit($plainText, 185);

        $title = html_entity_decode((string) ($post->getTitle() ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'id' => (string) $post->getId(),
            'url' => route('blog.show', $post->getId()),
            'title' => $title,
            'subtitle' => $subtitle,
            'excerpt' => $excerpt,
            'image' => $image,
            'labels' => $labels,
            'category' => $primaryCategory,
            'author_name' => $authorName,
            'author_initial' => mb_strtoupper(mb_substr($authorName, 0, 1)),
            'author_avatar' => $authorAvatar,
            'author_url' => $authorUrl,
            'published_iso' => $publishedCarbon->toIso8601String(),
            'updated_iso' => $updatedCarbon->toIso8601String(),
            'published_formatted' => $formattedDate,
            'timestamp' => $publishedCarbon->timestamp,
            'reading_time' => $readingMinutes,
            'word_count' => $wordCount,
            'search_blob' => mb_strtolower($title . ' ' . implode(' ', $labels) . ' ' . Str::limit($plainText, 600)),
        ];
    }

    /**
     * Convert HTML content into clean single-spaced plain text for excerpts, word counts & search.
     */
    protected function extractPlainText(string $html): string
    {
        $withoutNoise = preg_replace('#<(script|style|pre|code)[^>]*>.*?</\1>#is', ' ', $html);
        $decoded = html_entity_decode(strip_tags((string) $withoutNoise), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $decoded));
    }

    /**
     * Add semantic heading anchor IDs for Table of Contents and ensure lazy-loaded accessible images
     * without altering the author's original article content.
     */
    protected function prepareArticleBody(string $html, string $articleTitle): array
    {
        if (trim($html) === '') {
            return ['', []];
        }

        $toc = [];
        $usedSlugs = [];

        $processed = preg_replace_callback(
            '/<(h[2-3])([^>]*)>(.*?)<\/\1>/is',
            function ($matches) use (&$toc, &$usedSlugs) {
                $tag = strtolower($matches[1]);
                $attrs = $matches[2];
                $innerHtml = $matches[3];
                $plainHeading = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($innerHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                if ($plainHeading === '') {
                    return $matches[0];
                }

                // Preserve existing id attribute if already present
                if (preg_match('/\bid=["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
                    $slug = $idMatch[1];
                } else {
                    $baseSlug = Str::slug($plainHeading) ?: ('section-' . (count($toc) + 1));
                    $slug = $baseSlug;
                    $counter = 2;
                    while (in_array($slug, $usedSlugs, true)) {
                        $slug = $baseSlug . '-' . $counter;
                        $counter++;
                    }
                    $attrs = ' id="' . e($slug) . '"' . $attrs;
                }

                $usedSlugs[] = $slug;
                $toc[] = [
                    'id' => $slug,
                    'text' => $plainHeading,
                    'level' => $tag === 'h2' ? 2 : 3,
                ];

                return '<' . $tag . $attrs . '>' . $innerHtml . '</' . $tag . '>';
            },
            $html
        );

        // Ensure body images have loading="lazy" and non-empty alt text
        $safeTitle = e($articleTitle);
        $processed = preg_replace_callback(
            '/<img\b([^>]*)>/i',
            function ($matches) use ($safeTitle) {
                $attrs = $matches[1];
                if (!preg_match('/\bloading=/i', $attrs)) {
                    $attrs .= ' loading="lazy"';
                }
                if (!preg_match('/\bdecoding=/i', $attrs)) {
                    $attrs .= ' decoding="async"';
                }
                if (!preg_match('/\balt=/i', $attrs)) {
                    $attrs .= ' alt="' . $safeTitle . '"';
                }
                return '<img' . $attrs . '>';
            },
            (string) $processed
        );

        return [(string) $processed, $toc];
    }
}
