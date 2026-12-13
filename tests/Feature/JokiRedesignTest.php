<?php

namespace Tests\Feature;

use App\Models\JokiPackage;
use App\Models\JokiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JokiRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_joki_page_renders_full_studio_sections_even_when_db_empty(): void
    {
        $response = $this->get('/joki');
        $response->assertStatus(200);
        $response->assertSee('SOFTWARE DEVELOPMENT SERVICE', false);
        $response->assertSee('Bring Your');
        $response->assertSee('Digital Ideas');
        $response->assertSee('Website Development');
        $response->assertSee('Mobile Application');
        $response->assertSee('Software Development');
        $response->assertSee('UI/UX Design');
        $response->assertSee('API Integration');
        $response->assertSee('Coding Assistance');
        $response->assertSee('Clean Code Architecture');
        $response->assertSee('Development Workflow');
        $response->assertSee('Ready to Build Something');
        $response->assertSee('Kirim Brief via WhatsApp');
        $response->assertSee('FAQPage', false);
    }

    public function test_joki_page_preserves_dynamic_database_services_and_packages(): void
    {
        $service = JokiService::create([
            'title' => 'Pengembangan API Backend',
            'slug' => 'pengembangan-api-backend',
            'desc' => 'Pembuatan REST API aman dan dokumentasi Swagger.',
            'icon' => 'fa-plug',
            'price' => 'Rp 450k',
            'order' => 1,
            'is_active' => true,
        ]);

        JokiPackage::create([
            'joki_service_id' => $service->id,
            'title' => 'Paket API Starter',
            'desc' => 'Hingga 10 endpoint CRUD & JWT Auth',
            'features' => ['Dokumentasi Postman', 'Validasi Request'],
            'price' => 'Rp 500.000',
            'order' => 1,
        ]);

        $response = $this->get('/joki?service=pengembangan-api-backend');
        $response->assertStatus(200);
        $response->assertSee('Pengembangan API Backend');
        $response->assertSee('Paket API Starter');
        $response->assertSee('Rp 500.000');
    }
}
