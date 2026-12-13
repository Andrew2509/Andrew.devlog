<?php

namespace Tests\Feature;

use App\Services\BloggerService;
use Google\Service\Blogger\CommentList;
use Google\Service\Blogger\Post;
use Google\Service\Blogger\PostAuthor;
use Google\Service\Blogger\PostImages;
use Google\Service\Blogger\PostList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BlogEditorialTest extends TestCase
{
    use RefreshDatabase;

    private function makeFakePost(
        string $id,
        string $title,
        array $labels,
        string $published,
        string $content,
        ?string $imageUrl = null,
        string $authorName = 'Andrew Dev'
    ): Post {
        $author = new PostAuthor();
        $author->setDisplayName($authorName);

        $post = new Post();
        $post->setId($id);
        $post->setTitle($title);
        $post->setLabels($labels);
        $post->setPublished($published);
        $post->setUpdated($published);
        $post->setContent($content);
        $post->setAuthor($author);

        if ($imageUrl) {
            $img = new PostImages();
            $img->setUrl($imageUrl);
            $post->setImages([$img]);
        }

        return $post;
    }

    public function test_blog_index_renders_gracefully_when_blogger_not_configured(): void
    {
        $response = $this->get('/blog');
        $response->assertStatus(200);
        $response->assertSee('Ideas, Insights');
        $response->assertSee('Andrew.DevLog Journal');
        $response->assertSee('application/ld+json', false);
    }

    public function test_blog_index_renders_featured_article_categories_and_editorial_cards(): void
    {
        $posts = [
            $this->makeFakePost(
                '101',
                'Arsitektur Laravel 12 Skalabel untuk SaaS Modern',
                ['Laravel', 'Web Development'],
                '2026-12-10T09:00:00+07:00',
                '<p>Panduan lengkap membangun arsitektur Laravel modular dengan performa tinggi dan caching berlapis.</p><h2>Struktur Modul</h2><p>Pisahkan domain bisnis agar mudah diuji.</p>',
                'https://example.com/laravel-cover.jpg'
            ),
            $this->makeFakePost(
                '102',
                'Optimasi Performa Flutter 60fps di Android Mid-Range',
                ['Flutter', 'Programming'],
                '2026-12-05T10:00:00+07:00',
                '<p>Teknik menghindari rebuild berlebihan pada widget tree Flutter serta manajemen memori gambar.</p>'
            ),
            $this->makeFakePost(
                '103',
                'Core Web Vitals & Technical SEO untuk Web Agency',
                ['SEO', 'Web Development'],
                '2026-12-01T14:00:00+07:00',
                '<p>Strategi nyata meningkatkan skor LCP, CLS, dan structured data JSON-LD pada situs bisnis.</p>'
            ),
        ];

        $postList = new PostList();
        $postList->setItems($posts);

        $mock = Mockery::mock(BloggerService::class);
        $mock->shouldReceive('getPosts')->with(36, null)->once()->andReturn($postList);
        $this->app->instance(BloggerService::class, $mock);

        $response = $this->get('/blog?category=Laravel&sort=newest');
        $response->assertStatus(200);
        $response->assertSee('Arsitektur Laravel 12 Skalabel untuk SaaS Modern');
        $response->assertSee('Featured Article');
        $response->assertSee('All Articles');
        $response->assertSee('Laravel');
        $response->assertSee('Flutter');
        $response->assertSee('SEO');
        $response->assertSee('Blog');
    }

    public function test_blog_detail_renders_toc_code_blocks_related_and_prev_next(): void
    {
        $richBody = <<<'HTML'
<p>Artikel ini membahas strategi praktis membangun API Laravel yang cepat, aman, dan mudah dirawat untuk skala produksi.</p>
<h2>Persiapan Arsitektur</h2>
<p>Gunakan service layer agar controller tetap ringkas dan mudah diuji secara otomatis.</p>
<pre><code class="language-php">public function handle(Request $request): JsonResponse
{
    return response()->json(['status' => 'ok']);
}</code></pre>
<h3>Validasi &amp; Rate Limiting</h3>
<p>Terapkan form request dan throttle middleware pada endpoint publik.</p>
<blockquote><p>Kode yang mudah dibaca selalu lebih murah dirawat dibandingkan abstraksi berlebihan.</p></blockquote>
<table><thead><tr><th>Layer</th><th>Tanggung Jawab</th></tr></thead><tbody><tr><td>Controller</td><td>HTTP I/O</td></tr></tbody></table>
HTML;

        $p1 = $this->makeFakePost('201', 'Artikel Terbaru Pertama', ['Laravel'], '2026-12-12T08:00:00+07:00', '<p>Isi pertama.</p>');
        $p2 = $this->makeFakePost('202', 'Panduan Praktis API Laravel Produksi', ['Laravel', 'Web Development'], '2026-12-10T08:00:00+07:00', $richBody, 'https://example.com/api.jpg');
        $p3 = $this->makeFakePost('203', 'Dasar Keamanan REST API', ['Laravel', 'Security'], '2026-12-08T08:00:00+07:00', '<p>Isi ketiga.</p>');

        $recentList = new PostList();
        $recentList->setItems([$p1, $p2, $p3]);

        $commentsList = new CommentList();
        $commentsList->setItems([]);

        $mock = Mockery::mock(BloggerService::class);
        $mock->shouldReceive('getPost')->with('202')->once()->andReturn($p2);
        $mock->shouldReceive('getPosts')->with(25)->once()->andReturn($recentList);
        $mock->shouldReceive('getComments')->with('202')->once()->andReturn($commentsList);
        $mock->shouldReceive('getBlogId')->once()->andReturn('123456789');
        $this->app->instance(BloggerService::class, $mock);

        $response = $this->get('/blog/202');
        $response->assertStatus(200);
        $response->assertSee('Panduan Praktis API Laravel Produksi');
        $response->assertSee('On This Page');
        $response->assertSee('id="persiapan-arsitektur"', false);
        $response->assertSee('id="validasi-rate-limiting"', false);
        $response->assertSee('Artikel Sebelumnya');
        $response->assertSee('Dasar Keamanan REST API');
        $response->assertSee('Artikel Berikutnya');
        $response->assertSee('Artikel Terbaru Pertama');
        $response->assertSee('Artikel Terkait');
        $response->assertSee('BlogPosting', false);
        $response->assertSee('BreadcrumbList', false);
    }

    public function test_blog_detail_returns_404_when_post_not_found(): void
    {
        $mock = Mockery::mock(BloggerService::class);
        $mock->shouldReceive('getPost')->with('999999')->once()->andReturn(null);
        $this->app->instance(BloggerService::class, $mock);

        $this->get('/blog/999999')->assertStatus(404);
    }
}
