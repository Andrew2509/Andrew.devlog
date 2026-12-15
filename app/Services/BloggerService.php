<?php

namespace App\Services;

use Google\Client;
use Google\Model;
use Google\Service\Blogger;
use Google\Service\Blogger\Post;
use Google\Service\Blogger\PostList;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BloggerService
{
    protected $client;
    protected $blogger;
    protected $blogId;
    protected $apiKey;

    public function __construct()
    {
        $this->client = new Client();

        // Prioritas pengaturan: Database Setting -> Config (.env)
        $this->apiKey = trim((string) setting('blogger_api_key', config('services.blogger.key')));
        $this->blogId = trim((string) setting('blogger_blog_id', config('services.blogger.blog_id')));

        if ($this->apiKey !== '') {
            $this->client->setDeveloperKey($this->apiKey);
        }

        $this->blogger = new Blogger($this->client);
    }

    /**
     * Check whether Blogger credentials are configured.
     */
    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->blogId !== '';
    }

    /**
     * Get the active Blog ID.
     */
    public function getBlogId()
    {
        return $this->blogId;
    }

    /**
     * Get list of posts from Blogger.
     */
    public function getPosts($maxResults = 10, $pageToken = null): ?PostList
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $cacheKey = $this->postsCacheKey($maxResults, $pageToken);
        $cached = $this->hydrateCachedModel($cacheKey, PostList::class);
        if ($cached instanceof PostList) {
            return $cached;
        }

        try {
            $optParams = [
                'maxResults' => $maxResults,
                'fetchBodies' => true,
                'fetchImages' => true,
            ];

            if ($pageToken) {
                $optParams['pageToken'] = $pageToken;
            }

            $result = $this->blogger->posts->listPosts($this->blogId, $optParams);
            if ($result instanceof PostList) {
                $this->storeModelInCache($cacheKey, $result, now()->addMinutes(5));
                return $result;
            }

            return null;
        } catch (\Exception $e) {
            Log::error("Blogger API Error (ID: {$this->blogId}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get a single post by its ID.
     */
    public function getPost($postId): ?Post
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $cacheKey = $this->postCacheKey($postId);
        $cached = $this->hydrateCachedModel($cacheKey, Post::class);
        if ($cached instanceof Post) {
            return $cached;
        }

        try {
            $result = $this->blogger->posts->get($this->blogId, $postId, [
                'fetchBody' => true,
                'fetchImages' => true,
            ]);
            if ($result instanceof Post) {
                $this->storeModelInCache($cacheKey, $result, now()->addMinutes(10));
                return $result;
            }

            return null;
        } catch (\Exception $e) {
            Log::error("Blogger API Error (Get Post): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Build the cache key for a paginated posts list.
     */
    public function postsCacheKey($maxResults = 10, $pageToken = null): string
    {
        return 'blogger_posts_v2_' . md5($this->blogId . '_' . $maxResults . '_' . ($pageToken ?? 'first'));
    }

    /**
     * Build the cache key for a single post.
     */
    public function postCacheKey($postId): string
    {
        return 'blogger_post_v2_' . md5($this->blogId . '_' . $postId);
    }

    /**
     * Store a Google API Model in cache as a plain array so it stays safe under
     * Laravel 13's `cache.serializable_classes = false` hardening.
     */
    public function storeModelInCache(string $cacheKey, Model $model, $ttl): void
    {
        $encoded = json_encode($model->toSimpleObject());
        if ($encoded === false) {
            return;
        }

        $payload = json_decode($encoded, true);
        if (is_array($payload)) {
            Cache::put($cacheKey, $payload, $ttl);
        }
    }

    /**
     * Rehydrate a cached Google API Model from a plain array and self-heal
     * any legacy or corrupted cache entries (such as __PHP_Incomplete_Class).
     *
     * @template T of Model
     * @param  class-string<T>  $modelClass
     * @return T|null
     */
    protected function hydrateCachedModel(string $cacheKey, string $modelClass): ?Model
    {
        $cached = Cache::get($cacheKey);
        if ($cached === null) {
            return null;
        }

        if ($cached instanceof $modelClass) {
            return $cached;
        }

        if (is_array($cached)) {
            try {
                return new $modelClass($cached);
            } catch (\Throwable $e) {
                Log::warning("Blogger cache hydration failed for {$cacheKey}: " . $e->getMessage());
                Cache::forget($cacheKey);
                return null;
            }
        }

        // Purge legacy serialized PHP objects / __PHP_Incomplete_Class values
        Cache::forget($cacheKey);
        return null;
    }

    /**
     * Get comments for a specific post.
     */
    public function getComments($postId)
    {
        if (!$this->isConfigured()) {
            return null;
        }

        try {
            $optParams = [
                'fetchBodies' => true,
                'maxResults' => 100,
            ];

            return $this->blogger->comments->listComments($this->blogId, $postId, $optParams);
        } catch (\Exception $e) {
            Log::error("Blogger API Error (Get Comments): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Search posts by query.
     */
    public function searchPosts($query)
    {
        if (!$this->isConfigured()) {
            return null;
        }

        try {
            return $this->blogger->posts->search($this->blogId, $query, ['fetchBodies' => true]);
        } catch (\Exception $e) {
            Log::error("Blogger API Error (Search Posts): " . $e->getMessage());
            return null;
        }
    }
}
