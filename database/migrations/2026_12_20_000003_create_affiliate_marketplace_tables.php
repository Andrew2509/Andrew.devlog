<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('affiliate_settings')) {
            Schema::create('affiliate_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 50)->unique()->default('hostinger');
                $table->string('affiliate_id', 120)->nullable();
                $table->string('referral_url', 1000)->nullable();
                $table->string('default_campaign', 80)->nullable();
                $table->text('disclosure_text')->nullable();
                $table->string('utm_source', 80)->default('andrewdevlog');
                $table->string('utm_medium', 80)->default('affiliate');
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('affiliate_campaigns')) {
            Schema::create('affiliate_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->string('code', 80)->unique();
                $table->text('description')->nullable();
                $table->string('landing_page', 255)->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('banner_image', 500)->nullable();
                $table->string('promo_text', 200)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('affiliate_links')) {
            Schema::create('affiliate_links', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->nullable()->constrained('affiliate_campaigns')->nullOnDelete();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->string('product_type', 40)->default('hosting')->index();
                $table->string('product_ref', 120)->nullable()->index();
                $table->string('target_url', 1200);
                $table->string('landing_page', 255)->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('banner_image', 500)->nullable();
                $table->string('promo_badge', 120)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('clicks_count')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('hosting_packages')) {
            Schema::create('hosting_packages', function (Blueprint $table) {
                $table->id();
                $table->string('catalog_item_id', 120)->nullable()->index();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->string('category', 40)->default('shared')->index();
                $table->string('tagline', 200)->nullable();
                $table->text('description')->nullable();
                $table->string('currency', 10)->default('IDR');
                $table->unsignedBigInteger('monthly_price')->nullable();
                $table->unsignedBigInteger('normal_monthly_price')->nullable();
                $table->unsignedBigInteger('renewal_monthly_price')->nullable();
                $table->unsignedTinyInteger('discount_percent')->nullable();
                $table->unsignedSmallInteger('billing_period_months')->default(48);
                $table->json('pricing_tiers')->nullable();

                // Technical specs (populated from official API metadata for VPS, or verified admin data)
                $table->string('storage', 120)->nullable();
                $table->string('bandwidth', 120)->nullable();
                $table->string('websites_limit', 120)->nullable();
                $table->string('email_accounts', 120)->nullable();
                $table->string('ssl_info', 120)->nullable();
                $table->string('backup_info', 120)->nullable();
                $table->string('database_info', 120)->nullable();
                $table->string('cpu_info', 120)->nullable();
                $table->string('ram_info', 120)->nullable();
                $table->json('features')->nullable();
                $table->json('recommended_for')->nullable();
                $table->string('use_case_summary', 255)->nullable();

                $table->foreignId('affiliate_link_id')->nullable()->constrained('affiliate_links')->nullOnDelete();
                $table->string('custom_referral_url', 1200)->nullable();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_recommended')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);

                $table->string('pricing_source', 30)->default('unavailable');
                $table->timestamp('api_synced_at')->nullable();
                $table->timestamp('manual_updated_at')->nullable();
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_description', 500)->nullable();
                $table->json('faqs')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('affiliate_clicks')) {
            Schema::create('affiliate_clicks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('affiliate_link_id')->nullable()->constrained('affiliate_links')->nullOnDelete();
                $table->foreignId('campaign_id')->nullable()->constrained('affiliate_campaigns')->nullOnDelete();
                $table->foreignId('hosting_package_id')->nullable()->constrained('hosting_packages')->nullOnDelete();
                $table->string('product_type', 40)->index();
                $table->string('product_name', 180)->index();
                $table->string('target_url', 1200);
                $table->string('source_page', 255)->nullable()->index();
                $table->string('campaign_code', 80)->nullable()->index();
                $table->string('device_type', 20)->default('desktop')->index();
                $table->string('traffic_source', 120)->default('direct')->index();
                $table->string('ip_hash', 64)->nullable()->index();
                $table->string('user_agent_hash', 64)->nullable();
                $table->timestamp('clicked_at')->useCurrent()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('digital_services')) {
            Schema::create('digital_services', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('slug', 170)->unique();
                $table->string('category', 50)->default('website')->index();
                $table->string('short_description', 300)->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('price')->default(0);
                $table->string('price_label', 80)->nullable();
                $table->string('estimated_days', 80)->nullable();
                $table->json('deliverables')->nullable();
                $table->json('requirements')->nullable();
                $table->string('icon', 60)->default('code-2');
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_description', 500)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('service_orders')) {
            Schema::create('service_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code', 40)->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('digital_service_id')->constrained('digital_services')->restrictOnDelete();
                $table->string('customer_name', 150);
                $table->string('customer_email', 160)->index();
                $table->string('customer_phone', 40);
                $table->string('domain_name', 180)->nullable();
                $table->string('hosting_provider', 80)->nullable();
                $table->text('project_notes')->nullable();
                $table->unsignedBigInteger('subtotal')->default(0);
                $table->unsignedBigInteger('discount')->default(0);
                $table->unsignedBigInteger('total_amount')->default(0);
                $table->string('currency', 10)->default('IDR');
                $table->string('status', 30)->default('pending_payment')->index();
                $table->string('payment_method', 40)->default('manual_transfer');
                $table->string('tracking_token', 64)->unique();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('service_payments')) {
            Schema::create('service_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_order_id')->constrained('service_orders')->cascadeOnDelete();
                $table->string('payment_reference', 80)->unique();
                $table->string('gateway', 40)->default('manual_transfer')->index();
                $table->string('mode', 20)->default('sandbox');
                $table->unsignedBigInteger('amount')->default(0);
                $table->string('currency', 10)->default('IDR');
                $table->string('status', 30)->default('pending')->index();
                $table->string('payment_url', 1000)->nullable();
                $table->string('proof_note', 500)->nullable();
                $table->json('gateway_payload')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('affiliate_reports')) {
            Schema::create('affiliate_reports', function (Blueprint $table) {
                $table->id();
                $table->string('report_period', 30)->index();
                $table->string('campaign_code', 80)->nullable();
                $table->string('source', 40)->default('hostinger_manual');
                $table->unsignedInteger('clicks_reported')->default(0);
                $table->unsignedInteger('conversions_count')->default(0);
                $table->decimal('estimated_commission', 14, 2)->default(0);
                $table->decimal('approved_commission', 14, 2)->default(0);
                $table->string('currency', 10)->default('USD');
                $table->string('status', 30)->default('pending')->index();
                $table->text('notes')->nullable();
                $table->timestamp('imported_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('api_logs')) {
            Schema::create('api_logs', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 40)->index();
                $table->string('endpoint', 255);
                $table->string('method', 12)->default('GET');
                $table->unsignedSmallInteger('status_code')->nullable();
                $table->boolean('success')->default(false)->index();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->string('error_code', 60)->nullable();
                $table->string('message', 500)->nullable();
                $table->json('context')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (!Schema::hasTable('seo_pages')) {
            Schema::create('seo_pages', function (Blueprint $table) {
                $table->id();
                $table->string('route_key', 100)->unique();
                $table->string('path', 180);
                $table->string('label', 120);
                $table->string('meta_title', 255)->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->string('og_title', 255)->nullable();
                $table->string('og_description', 500)->nullable();
                $table->string('canonical_url', 500)->nullable();
                $table->string('robots', 60)->default('index, follow');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pages');
        Schema::dropIfExists('api_logs');
        Schema::dropIfExists('affiliate_reports');
        Schema::dropIfExists('service_payments');
        Schema::dropIfExists('service_orders');
        Schema::dropIfExists('digital_services');
        Schema::dropIfExists('affiliate_clicks');
        Schema::dropIfExists('hosting_packages');
        Schema::dropIfExists('affiliate_links');
        Schema::dropIfExists('affiliate_campaigns');
        Schema::dropIfExists('affiliate_settings');
    }
};
