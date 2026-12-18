<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'description',
        'short_summary',
        'seo_title',
        'seo_description',
        'addons',
        'faqs',
        'terms',
        'image',
        'order',
        'is_active',
    ];

    protected $casts = [
        'addons' => 'array',
        'faqs' => 'array',
        'terms' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        $flush = static function () {
            try {
                \Illuminate\Support\Facades\Cache::forget('app.footer_categories.v1');
            } catch (\Throwable $e) {
                // ignore cache backend errors
            }
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public function parent()
    {
        return $this->belongsTo(ServiceCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(ServiceCategory::class, 'parent_id');
    }

    public function prices()
    {
        return $this->hasMany(Price::class, 'service_category_id');
    }

    public function isParent(): bool
    {
        return is_null($this->parent_id);
    }

    /**
     * Standardized display name (fixes legacy spelling like "Webiste" without breaking DB slugs).
     */
    public function getDisplayNameAttribute(): string
    {
        $name = trim((string) $this->name);
        $name = (string) preg_replace('/\bwebiste\b/i', 'Website', $name);

        return $name !== '' ? $name : 'Kategori Layanan';
    }
}
