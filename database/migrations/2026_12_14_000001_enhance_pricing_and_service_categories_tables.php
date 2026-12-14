<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prices', function (Blueprint $table) {
            if (!Schema::hasColumn('prices', 'price_type')) {
                $table->string('price_type', 32)->default('starting')->after('price');
            }
            if (!Schema::hasColumn('prices', 'billing_cycle')) {
                $table->string('billing_cycle', 40)->nullable()->after('price_type');
            }
            if (!Schema::hasColumn('prices', 'short_description')) {
                $table->text('short_description')->nullable()->after('subtitle');
            }
            if (!Schema::hasColumn('prices', 'exclusions')) {
                $table->json('exclusions')->nullable()->after('features');
            }
            if (!Schema::hasColumn('prices', 'estimated_timeline')) {
                $table->string('estimated_timeline', 120)->nullable()->after('exclusions');
            }
            if (!Schema::hasColumn('prices', 'warranty_info')) {
                $table->string('warranty_info', 120)->nullable()->after('estimated_timeline');
            }
            if (!Schema::hasColumn('prices', 'service_group')) {
                $table->string('service_group', 100)->nullable()->after('service_category_id');
            }
        });

        Schema::table('service_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('service_categories', 'short_summary')) {
                $table->text('short_summary')->nullable()->after('description');
            }
            if (!Schema::hasColumn('service_categories', 'seo_title')) {
                $table->string('seo_title')->nullable()->after('short_summary');
            }
            if (!Schema::hasColumn('service_categories', 'seo_description')) {
                $table->text('seo_description')->nullable()->after('seo_title');
            }
            if (!Schema::hasColumn('service_categories', 'addons')) {
                $table->json('addons')->nullable()->after('seo_description');
            }
            if (!Schema::hasColumn('service_categories', 'faqs')) {
                $table->json('faqs')->nullable()->after('addons');
            }
            if (!Schema::hasColumn('service_categories', 'terms')) {
                $table->json('terms')->nullable()->after('faqs');
            }
            if (!Schema::hasColumn('service_categories', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prices', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'price_type',
                'billing_cycle',
                'short_description',
                'exclusions',
                'estimated_timeline',
                'warranty_info',
                'service_group',
            ], fn ($col) => Schema::hasColumn('prices', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::table('service_categories', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'short_summary',
                'seo_title',
                'seo_description',
                'addons',
                'faqs',
                'terms',
                'is_active',
            ], fn ($col) => Schema::hasColumn('service_categories', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
