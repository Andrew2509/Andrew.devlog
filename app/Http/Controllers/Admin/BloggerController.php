<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BloggerService;
use Google\Service\Blogger\PostList;
use Illuminate\Http\Request;

class BloggerController extends Controller
{
    protected BloggerService $bloggerService;

    public function __construct(BloggerService $bloggerService)
    {
        $this->bloggerService = $bloggerService;
    }

    public function index(Request $request)
    {
        $pageToken = $request->query('page');
        $search = trim((string) $request->query('q', ''));
        $isConfigured = $this->bloggerService->isConfigured();
        $posts = $isConfigured ? $this->bloggerService->getPosts(20, $pageToken) : null;
        if (!$posts instanceof PostList) {
            $posts = null;
        }

        $error = null;
        if (!$isConfigured) {
            $error = 'Integrasi Blogger API belum dikonfigurasi. Tambahkan Blog ID dan API Key di menu Pengaturan Website.';
        } elseif (!$posts) {
            $error = 'Gagal mengambil artikel dari Blogger API. Periksa koneksi jaringan atau validitas API Key dan Blog ID.';
        }

        $items = $posts ? ($posts->getItems() ?? []) : [];

        if ($search !== '' && !empty($items)) {
            $needle = mb_strtolower($search);
            $items = array_values(array_filter($items, function ($post) use ($needle) {
                $title = mb_strtolower((string) $post->getTitle());
                $labels = mb_strtolower(implode(' ', $post->getLabels() ?? []));
                return str_contains($title, $needle) || str_contains($labels, $needle);
            }));
        }

        return view('admin.blogger.index', [
            'posts' => $items,
            'nextPageToken' => $posts ? $posts->getNextPageToken() : null,
            'prevPageToken' => $posts ? $posts->getPrevPageToken() : null,
            'error' => $error,
            'isConfigured' => $isConfigured,
            'search' => $search,
            'blogId' => setting('blogger_blog_id', config('services.blogger.blog_id')),
        ]);
    }
}
