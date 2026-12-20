<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DigitalService extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'website' => 'Pembuatan Website',
        'wordpress' => 'Instalasi WordPress',
        'domain-setup' => 'Konfigurasi Domain & DNS',
        'hosting-setup' => 'Konfigurasi Hosting & Deploy',
        'migration' => 'Migrasi Website',
        'speed-optimization' => 'Optimasi Kecepatan',
        'maintenance' => 'Maintenance Website',
        'consultation' => 'Konsultasi Teknis',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'short_description',
        'description',
        'price',
        'price_label',
        'estimated_days',
        'deliverables',
        'requirements',
        'icon',
        'is_featured',
        'is_active',
        'sort_order',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'price' => 'integer',
        'deliverables' => 'array',
        'requirements' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class, 'digital_service_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('is_featured')->orderBy('id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp' . number_format((int) $this->price, 0, ',', '.');
    }
}
