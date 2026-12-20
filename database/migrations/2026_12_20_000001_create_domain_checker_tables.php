<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('domain_extensions')) {
            Schema::create('domain_extensions', function (Blueprint $table) {
                $table->id();
                $table->string('tld', 30)->unique();
                $table->string('label', 40);
                $table->string('category', 40)->default('popular');
                $table->boolean('is_active')->default(true);
                $table->boolean('is_popular')->default(false);
                $table->boolean('is_supported_by_hostinger')->default(true);
                $table->unsignedInteger('sort_order')->default(0);

                // Currency & billing period
                $table->string('currency', 10)->default('IDR');
                $table->unsignedTinyInteger('period')->default(1);
                $table->string('period_unit', 20)->default('year');

                // Official Hostinger Catalog API fields
                $table->string('catalog_item_id', 120)->nullable();
                $table->string('catalog_price_id', 120)->nullable();
                $table->unsignedBigInteger('api_registration_price')->nullable();
                $table->unsignedBigInteger('api_renewal_price')->nullable();
                $table->unsignedBigInteger('api_transfer_price')->nullable();
                $table->boolean('api_has_promo')->default(false);
                $table->timestamp('api_synced_at')->nullable();

                // Admin manual fallback fields (explicitly labeled as manual, never disguised as live API)
                $table->unsignedBigInteger('manual_registration_price')->nullable();
                $table->unsignedBigInteger('manual_renewal_price')->nullable();
                $table->unsignedBigInteger('manual_transfer_price')->nullable();
                $table->string('manual_promo_label', 100)->nullable();
                $table->string('manual_note', 255)->nullable();
                $table->timestamp('manual_updated_at')->nullable();
                $table->boolean('use_manual_pricing')->default(false);

                $table->timestamps();
            });
        }

        if (!Schema::hasTable('domain_search_logs')) {
            Schema::create('domain_search_logs', function (Blueprint $table) {
                $table->id();
                $table->string('query', 255);
                $table->string('domain_label', 100)->index();
                $table->string('primary_tld', 30)->nullable();
                $table->json('tlds_checked')->nullable();
                $table->unsignedSmallInteger('total_checked')->default(0);
                $table->unsignedSmallInteger('available_count')->default(0);
                $table->unsignedSmallInteger('taken_count')->default(0);
                $table->unsignedSmallInteger('error_count')->default(0);
                $table->string('status', 30)->default('success')->index();
                $table->string('error_code', 60)->nullable();
                $table->string('error_message', 500)->nullable();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->boolean('from_cache')->default(false);
                $table->json('results_snapshot')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_search_logs');
        Schema::dropIfExists('domain_extensions');
    }
};
