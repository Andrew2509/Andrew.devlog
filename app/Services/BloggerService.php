<?php

namespace App\Services;

use Google\Client;
use Google\Service\Blogger;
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
    public function getPosts($maxResults = 10, $pageToken = null)
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $cacheKey = 'blogger_posts_' . md5($this->blogId . '_' . $maxResults . '_' . ($pageToken ?? 'first'));
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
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
            if ($result) {
                Cache::put($cacheKey, $result, now()->addMinutes(5));
            }
            return $result;
        } catch (\Exception $e) {
            Log::error("Blogger API Error (ID: {$this->blogId}): " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get a single post by its ID.
     */
    public function getPost($postId)
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $cacheKey = 'blogger_post_' . md5($this->blogId . '_' . $postId);
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        try {
            $result = $this->blogger->posts->get($this->blogId, $postId, [
                'fetchBody' => true,
                'fetchImages' => true,
            ]);
            if ($result) {
                Cache::put($cacheKey, $result, now()->addMinutes(10));
            }
            return $result;
        } catch (\Exception $e) {
            Log::error("Blogger API Error (Get Post): " . $e->getMessage());
            return null;
        }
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
