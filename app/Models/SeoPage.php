<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoPage extends Model
{
    public const CACHE_KEY = 'app.seo_pages_map.v1';

    protected $fillable = [
        'route_key',
        'path',
        'label',
        'meta_title',
        'meta_description',
        'og_title',
        'og_description',
        'canonical_url',
        'robots',
    ];

    public static function forKey(string $routeKey, array $defaults = []): array
    {
        try {
            if (!Schema::hasTable('seo_pages')) {
                return $defaults;
            }
            $map = Cache::remember(self::CACHE_KEY, 600, function (): array {
                return self::all()->keyBy('route_key')->map(fn (self $p) => $p->toArray())->all();
            });
            $row = $map[$routeKey] ?? null;
            if (!$row) {
                return $defaults;
            }

            return [
                'meta_title' => trim((string) ($row['meta_title'] ?? '')) ?: ($defaults['meta_title'] ?? ''),
                'meta_description' => trim((string) ($row['meta_description'] ?? '')) ?: ($defaults['meta_description'] ?? ''),
                'og_title' => trim((string) ($row['og_title'] ?? '')) ?: (trim((string) ($row['meta_title'] ?? '')) ?: ($defaults['meta_title'] ?? '')),
                'og_description' => trim((string) ($row['og_description'] ?? '')) ?: (trim((string) ($row['meta_description'] ?? '')) ?: ($defaults['meta_description'] ?? '')),
                'canonical_url' => trim((string) ($row['canonical_url'] ?? '')) ?: ($defaults['canonical_url'] ?? null),
                'robots' => trim((string) ($row['robots'] ?? '')) ?: 'index, follow',
            ];
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
