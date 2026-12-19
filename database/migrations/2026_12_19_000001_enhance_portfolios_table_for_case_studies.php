<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            if (!Schema::hasColumn('portfolios', 'short_description')) {
                $table->text('short_description')->nullable()->after('description');
            }
            if (!Schema::hasColumn('portfolios', 'gallery')) {
                $table->json('gallery')->nullable()->after('image');
            }
            if (!Schema::hasColumn('portfolios', 'technologies')) {
                $table->json('technologies')->nullable()->after('category');
            }
            if (!Schema::hasColumn('portfolios', 'completion_date')) {
                $table->string('completion_date', 40)->nullable()->after('link');
            }
            if (!Schema::hasColumn('portfolios', 'project_status')) {
                $table->string('project_status', 40)->default('completed')->after('completion_date');
            }
            if (!Schema::hasColumn('portfolios', 'figma_url')) {
                $table->string('figma_url', 1000)->nullable()->after('link');
            }
            if (!Schema::hasColumn('portfolios', 'problem_description')) {
                $table->text('problem_description')->nullable()->after('short_description');
            }
            if (!Schema::hasColumn('portfolios', 'objectives')) {
                $table->text('objectives')->nullable()->after('problem_description');
            }
            if (!Schema::hasColumn('portfolios', 'solution_description')) {
                $table->text('solution_description')->nullable()->after('objectives');
            }
            if (!Schema::hasColumn('portfolios', 'main_features')) {
                $table->json('main_features')->nullable()->after('solution_description');
            }
            if (!Schema::hasColumn('portfolios', 'development_process')) {
                $table->json('development_process')->nullable()->after('main_features');
            }
            if (!Schema::hasColumn('portfolios', 'contribution')) {
                $table->text('contribution')->nullable()->after('development_process');
            }
            if (!Schema::hasColumn('portfolios', 'seo_title')) {
                $table->string('seo_title', 255)->nullable()->after('contribution');
            }
            if (!Schema::hasColumn('portfolios', 'seo_description')) {
                $table->string('seo_description', 500)->nullable()->after('seo_title');
            }
            if (!Schema::hasColumn('portfolios', 'is_published')) {
                $table->boolean('is_published')->default(true)->after('is_featured');
            }
            if (!Schema::hasColumn('portfolios', 'display_order')) {
                $table->unsignedInteger('display_order')->default(0)->after('is_published');
            }
            if (!Schema::hasColumn('portfolios', 'needs_review_note')) {
                $table->text('needs_review_note')->nullable()->after('display_order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $cols = [
                'short_description',
                'gallery',
                'technologies',
                'completion_date',
                'project_status',
                'figma_url',
                'problem_description',
                'objectives',
                'solution_description',
                'main_features',
                'development_process',
                'contribution',
                'seo_title',
                'seo_description',
                'is_published',
                'display_order',
                'needs_review_note',
            ];
            $existing = array_values(array_filter($cols, static fn (string $c) => Schema::hasColumn('portfolios', $c)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
