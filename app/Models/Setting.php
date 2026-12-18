<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'app.settings.all.v1';
    private const MEMORY_BINDING = 'app.settings.memory';

    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => self::clearCache());
        static::deleted(static fn () => self::clearCache());
    }

    /**
     * Load all settings as a plain associative array (Laravel 13 serializable_classes=false safe).
     * Bound per Laravel Application container instance so PHPUnit / Octane never share stale state.
     *
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        $app = app();
        if ($app->bound(self::MEMORY_BINDING)) {
            $bound = $app->make(self::MEMORY_BINDING);
            if (is_array($bound)) {
                return $bound;
            }
        }

        try {
            $cached = Cache::rememberForever(self::CACHE_KEY, static function () {
                return self::query()->pluck('value', 'key')->all();
            });

            if (is_array($cached)) {
                $app->instance(self::MEMORY_BINDING, $cached);
                return $cached;
            }
        } catch (\Throwable $e) {
            // Fallback safely during fresh installs / migrations before cache or settings table exist
        }

        try {
            $all = self::query()->pluck('value', 'key')->all();
            $app->instance(self::MEMORY_BINDING, $all);
            return $all;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get a setting value by key without executing N+1 queries.
     */
    public static function getValue($key, $default = null)
    {
        $all = self::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Set a setting value by key and invalidate caches immediately.
     */
    public static function setValue($key, $value, $group = 'general')
    {
        $record = self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );

        self::clearCache();

        return $record;
    }

    /**
     * Flush both request-scoped and persistent setting caches.
     */
    public static function clearCache(): void
    {
        try {
            app()->forgetInstance(self::MEMORY_BINDING);
        } catch (\Throwable $e) {
            // ignore
        }

        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget('app.footer_categories.v1');
        } catch (\Throwable $e) {
            // Ignore cache backend errors during bootstrap
        }
    }
}
