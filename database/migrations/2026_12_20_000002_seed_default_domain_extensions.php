<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seed the 16 Hostinger-verified domain extensions without fake/dummy prices.
     * Official registration, renewal, and transfer prices are populated dynamically
     * from Hostinger's official /api/billing/v1/catalog endpoint.
     */
    public function up(): void
    {
        if (!Schema::hasTable('domain_extensions')) {
            return;
        }

        $defaults = [
            ['tld' => 'com', 'label' => '.com', 'category' => 'popular', 'is_popular' => true, 'sort_order' => 1],
            ['tld' => 'id', 'label' => '.id', 'category' => 'indonesia', 'is_popular' => true, 'sort_order' => 2],
            ['tld' => 'co.id', 'label' => '.co.id', 'category' => 'indonesia', 'is_popular' => true, 'sort_order' => 3],
            ['tld' => 'my.id', 'label' => '.my.id', 'category' => 'indonesia', 'is_popular' => true, 'sort_order' => 4],
            ['tld' => 'net', 'label' => '.net', 'category' => 'popular', 'is_popular' => true, 'sort_order' => 5],
            ['tld' => 'org', 'label' => '.org', 'category' => 'popular', 'is_popular' => false, 'sort_order' => 6],
            ['tld' => 'online', 'label' => '.online', 'category' => 'business', 'is_popular' => true, 'sort_order' => 7],
            ['tld' => 'site', 'label' => '.site', 'category' => 'business', 'is_popular' => false, 'sort_order' => 8],
            ['tld' => 'store', 'label' => '.store', 'category' => 'business', 'is_popular' => false, 'sort_order' => 9],
            ['tld' => 'shop', 'label' => '.shop', 'category' => 'business', 'is_popular' => false, 'sort_order' => 10],
            ['tld' => 'tech', 'label' => '.tech', 'category' => 'tech', 'is_popular' => true, 'sort_order' => 11],
            ['tld' => 'dev', 'label' => '.dev', 'category' => 'tech', 'is_popular' => true, 'sort_order' => 12],
            ['tld' => 'app', 'label' => '.app', 'category' => 'tech', 'is_popular' => false, 'sort_order' => 13],
            ['tld' => 'web.id', 'label' => '.web.id', 'category' => 'indonesia', 'is_popular' => false, 'sort_order' => 14],
            ['tld' => 'info', 'label' => '.info', 'category' => 'popular', 'is_popular' => false, 'sort_order' => 15],
            ['tld' => 'biz', 'label' => '.biz', 'category' => 'business', 'is_popular' => false, 'sort_order' => 16],
        ];

        $now = now();
        foreach ($defaults as $row) {
            $exists = DB::table('domain_extensions')->where('tld', $row['tld'])->exists();
            if (!$exists) {
                DB::table('domain_extensions')->insert(array_merge($row, [
                    'is_active' => true,
                    'is_supported_by_hostinger' => true,
                    'currency' => 'IDR',
                    'period' => 1,
                    'period_unit' => 'year',
                    'api_has_promo' => false,
                    'use_manual_pricing' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        // Keep seeded extensions non-destructive on down; table drop handled in 000001.
    }
};
