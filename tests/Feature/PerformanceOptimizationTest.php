<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_base64_brand_settings_are_served_as_cacheable_http_media_instead_of_inline_html(): void
    {
        // Minimal valid 1x1 PNG encoded as base64 data URI
        $pngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        Setting::setValue('site_logo', $pngBase64, 'general');
        Setting::setValue('site_favicon', $pngBase64, 'general');

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertDontSee('data:image/png;base64,', false);
        $home->assertSee('/media/brand/logo?v=', false);
        $home->assertSee('/media/brand/favicon?v=', false);
        $home->assertSee('hero-laptop-3d-480.webp', false);
        $home->assertSee('hero-background-640.webp', false);

        $logoResp = $this->get('/media/brand/logo');
        $logoResp->assertStatus(200);
        $this->assertStringContainsString('immutable', (string) $logoResp->headers->get('Cache-Control'));
        $etag = (string) $logoResp->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $notModified = $this->withHeaders(['If-None-Match' => $etag])->get('/media/brand/logo');
        $notModified->assertStatus(304);

        $faviconResp = $this->get('/media/brand/favicon');
        $faviconResp->assertStatus(200);
        $this->assertSame('image/png', $faviconResp->headers->get('Content-Type'));
    }

    public function test_setting_cache_invalidates_cleanly_on_update(): void
    {
        Setting::setValue('site_name', 'Alpha Studio', 'general');
        $this->assertSame('Alpha Studio', setting('site_name'));

        Setting::setValue('site_name', 'Andrew.DevLog', 'general');
        $this->assertSame('Andrew.DevLog', setting('site_name'));
    }
}
