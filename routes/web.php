<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
Route::get('/media/brand/{type}', [App\Http\Controllers\MediaController::class, 'brand'])
    ->whereIn('type', ['logo', 'footer-logo', 'favicon'])
    ->name('media.brand');
Route::get('/portofolio', [App\Http\Controllers\HomeController::class, 'portfolio'])->name('portfolio');
Route::get('/portofolio/{slug}', [App\Http\Controllers\HomeController::class, 'portfolioShow'])->name('portfolio.show');
Route::get('/domain-checker', [App\Http\Controllers\DomainCheckerController::class, 'index'])->name('domain.checker');
Route::get('/templates', [App\Http\Controllers\HomeController::class, 'templates'])->name('templates');

// Template Live Preview Routes
Route::get('/template/preview/{id}', [HomeController::class, 'templatePreview'])->name('template.preview');
Route::get('/template/external-preview', [HomeController::class, 'externalPreview'])->name('template.external_preview');

Route::get('/harga', [App\Http\Controllers\HomeController::class, 'harga'])->name('harga');
Route::get('/harga/{category}', [App\Http\Controllers\HomeController::class, 'layanan'])->name('harga.layanan');
Route::get('/pesan', [App\Http\Controllers\HomeController::class, 'pesan'])->name('pesan');
Route::get('/blog', [App\Http\Controllers\BlogController::class, 'index'])->name('blog');
Route::get('/blog/{id}', [App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
Route::get('/sitemap.xml', [App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

Route::get('/me', function () { return view('page.sosmed'); })->name('sosmed');
Route::get('/joki', [App\Http\Controllers\HomeController::class, 'joki'])->name('joki');
Route::get('/privacy', function () { return view('page.privacy'); })->name('privacy');
Route::get('/terms', function () { return view('page.terms'); })->name('terms');
Route::post('/inquiry', [App\Http\Controllers\InquiryController::class, 'store'])->name('inquiry.store');
Route::get('/api/search', [App\Http\Controllers\SearchController::class, 'index'])->name('api.search');

// Domain Checker & Hostinger Pricing Public API (Rate Limited)
Route::prefix('api/domain')->name('api.domain.')->group(function () {
    Route::match(['get', 'post'], '/check', [App\Http\Controllers\DomainCheckerController::class, 'check'])
        ->middleware('throttle:domain-checker')
        ->name('check');
    Route::get('/pricing', [App\Http\Controllers\DomainCheckerController::class, 'pricing'])
        ->name('pricing');
    Route::get('/suggestions', [App\Http\Controllers\DomainCheckerController::class, 'suggestions'])
        ->middleware('throttle:domain-checker')
        ->name('suggestions');
});

// AI Customer Service Public API (Session-bound + CSRF + Rate Limited)
Route::get('/api/ai-chat/history', [App\Http\Controllers\AiChatController::class, 'history'])->name('api.ai_chat.history');
Route::post('/api/ai-chat/message', [App\Http\Controllers\AiChatController::class, 'message'])
    ->middleware('throttle:ai-chat')
    ->name('api.ai_chat.message');
Route::delete('/api/ai-chat/history', [App\Http\Controllers\AiChatController::class, 'clear'])->name('api.ai_chat.clear');

// Auth Routes
Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login']);
Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('logout');

// Admin Routes
Route::middleware(['admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');

    // Portfolio CRUD
    Route::resource('portfolio', App\Http\Controllers\Admin\PortfolioController::class)->names('admin.portfolio');
    Route::post('portfolio/{portfolio}/toggle/{field}', [App\Http\Controllers\Admin\PortfolioController::class, 'toggleStatus'])->name('admin.portfolio.toggle');
    
    // Pricing CRUD
    Route::post('pricing/audit/auto-fix', [App\Http\Controllers\Admin\PriceController::class, 'autoFixAudit'])
        ->middleware('throttle:admin-ai-autofill')
        ->name('admin.pricing.audit.autofix');
    Route::resource('pricing', App\Http\Controllers\Admin\PriceController::class)->names('admin.pricing');
    Route::post('pricing/{pricing}/toggle/{field}', [App\Http\Controllers\Admin\PriceController::class, 'toggleStatus'])->name('admin.pricing.toggle');

    // Service Categories
    Route::resource('service-categories', App\Http\Controllers\Admin\ServiceCategoryController::class)->names('admin.service_categories');

    // Domain Management (Hostinger API)
    Route::prefix('domains')->name('admin.domains.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\DomainManagementController::class, 'index'])->name('index');
        Route::post('/sync-pricing', [App\Http\Controllers\Admin\DomainManagementController::class, 'syncPricing'])->name('sync_pricing');
        Route::post('/test-connection', [App\Http\Controllers\Admin\DomainManagementController::class, 'testConnection'])->name('test_connection');
        Route::post('/settings', [App\Http\Controllers\Admin\DomainManagementController::class, 'updateSettings'])->name('settings.update');
        Route::post('/extensions', [App\Http\Controllers\Admin\DomainManagementController::class, 'storeExtension'])->name('extensions.store');
        Route::put('/extensions/{extension}', [App\Http\Controllers\Admin\DomainManagementController::class, 'updateExtension'])->name('extensions.update');
        Route::post('/extensions/{extension}/toggle', [App\Http\Controllers\Admin\DomainManagementController::class, 'toggleExtension'])->name('extensions.toggle');
        Route::delete('/logs/{log}', [App\Http\Controllers\Admin\DomainManagementController::class, 'destroyLog'])->name('logs.destroy');
    });

    // Website Settings
    Route::get('/settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('admin.settings.index');
    Route::post('/settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('admin.settings.update');

    // Clients (Trusted By)
    Route::resource('clients', App\Http\Controllers\Admin\ClientController::class)->names('admin.clients');
    Route::post('clients/{client}/toggle/{field}', [App\Http\Controllers\Admin\ClientController::class, 'toggle'])->name('admin.clients.toggle');

    // Inquiries
    Route::get('/inquiries', [App\Http\Controllers\Admin\InquiryController::class, 'index'])->name('admin.inquiries.index');
    Route::get('/inquiries/{inquiry}', [App\Http\Controllers\Admin\InquiryController::class, 'show'])->name('admin.inquiries.show');
    Route::delete('/inquiries/{inquiry}', [App\Http\Controllers\Admin\InquiryController::class, 'destroy'])->name('admin.inquiries.destroy');

    // Blogger Management
    Route::get('/blogger', [App\Http\Controllers\Admin\BloggerController::class, 'index'])->name('admin.blogger.index');

    // Sosmed Management
    Route::get('/sosmed/about', [App\Http\Controllers\Admin\SosmedController::class, 'about'])->name('admin.sosmed.about');
    Route::post('/sosmed/about', [App\Http\Controllers\Admin\SosmedController::class, 'updateAbout'])->name('admin.sosmed.about.update');
    Route::get('/sosmed/services', [App\Http\Controllers\Admin\SosmedController::class, 'services'])->name('admin.sosmed.services');
    Route::post('/sosmed/services', [App\Http\Controllers\Admin\SosmedController::class, 'updateServices'])->name('admin.sosmed.services.update');
    Route::get('/sosmed/links', [App\Http\Controllers\Admin\SosmedController::class, 'links'])->name('admin.sosmed.links');
    Route::post('/sosmed/links', [App\Http\Controllers\Admin\SosmedController::class, 'updateLinks'])->name('admin.sosmed.links.update');

    // System Utilities
    Route::get('/system/clear-cache', [App\Http\Controllers\Admin\SystemController::class, 'clearCache'])->name('admin.system.clear_cache');

    // Template Management
    Route::resource('templates', App\Http\Controllers\Admin\TemplateController::class)->names('admin.templates');

    // Joki Management
    Route::get('/joki', [App\Http\Controllers\Admin\JokiController::class, 'index'])->name('admin.joki.index');
    Route::get('/joki/create', [App\Http\Controllers\Admin\JokiController::class, 'createService'])->name('admin.joki.create');
    Route::post('/joki', [App\Http\Controllers\Admin\JokiController::class, 'storeService'])->name('admin.joki.store');
    Route::get('/joki/{service}/edit', [App\Http\Controllers\Admin\JokiController::class, 'editService'])->name('admin.joki.edit');
    Route::put('/joki/{service}', [App\Http\Controllers\Admin\JokiController::class, 'updateService'])->name('admin.joki.update');
    Route::delete('/joki/{service}', [App\Http\Controllers\Admin\JokiController::class, 'destroyService'])->name('admin.joki.destroy');

    // Joki Packages
    Route::get('/joki/{service}/packages', [App\Http\Controllers\Admin\JokiController::class, 'indexPackages'])->name('admin.joki.packages.index');
    Route::get('/joki/{service}/packages/create', [App\Http\Controllers\Admin\JokiController::class, 'createPackage'])->name('admin.joki.packages.create');
    Route::post('/joki/{service}/packages', [App\Http\Controllers\Admin\JokiController::class, 'storePackage'])->name('admin.joki.packages.store');
    Route::get('/joki/{service}/packages/{package}/edit', [App\Http\Controllers\Admin\JokiController::class, 'editPackage'])->name('admin.joki.packages.edit');
    Route::put('/joki/{service}/packages/{package}', [App\Http\Controllers\Admin\JokiController::class, 'updatePackage'])->name('admin.joki.packages.update');
    Route::delete('/joki/{service}/packages/{package}', [App\Http\Controllers\Admin\JokiController::class, 'destroyPackage'])->name('admin.joki.packages.destroy');

    // AI Customer Service Management
    Route::prefix('ai')->name('admin.ai.')->group(function () {
        Route::post('/autofill', [App\Http\Controllers\Admin\AiAutofillController::class, 'generate'])
            ->middleware('throttle:admin-ai-autofill')
            ->name('autofill');

        Route::get('/settings', [App\Http\Controllers\Admin\AiAssistantController::class, 'settings'])->name('settings');
        Route::post('/settings', [App\Http\Controllers\Admin\AiAssistantController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/test', [App\Http\Controllers\Admin\AiAssistantController::class, 'testConnection'])->name('settings.test');
        Route::get('/settings/openrouter-models', [App\Http\Controllers\Admin\AiAssistantController::class, 'openRouterModels'])->name('settings.openrouter_models');

        Route::get('/knowledge', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeIndex'])->name('knowledge.index');
        Route::get('/knowledge/create', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeCreate'])->name('knowledge.create');
        Route::post('/knowledge', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeStore'])->name('knowledge.store');
        Route::get('/knowledge/{knowledge}/edit', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeEdit'])->name('knowledge.edit');
        Route::put('/knowledge/{knowledge}', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeUpdate'])->name('knowledge.update');
        Route::post('/knowledge/{knowledge}/toggle', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeToggle'])->name('knowledge.toggle');
        Route::delete('/knowledge/{knowledge}', [App\Http\Controllers\Admin\AiAssistantController::class, 'knowledgeDestroy'])->name('knowledge.destroy');

        Route::get('/conversations', [App\Http\Controllers\Admin\AiAssistantController::class, 'conversationsIndex'])->name('conversations.index');
        Route::get('/conversations/{conversation}', [App\Http\Controllers\Admin\AiAssistantController::class, 'conversationShow'])->name('conversations.show');
        Route::delete('/conversations/{conversation}', [App\Http\Controllers\Admin\AiAssistantController::class, 'conversationDestroy'])->name('conversations.destroy');

        Route::get('/usage', [App\Http\Controllers\Admin\AiAssistantController::class, 'usage'])->name('usage');
    });
});
