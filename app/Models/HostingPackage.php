<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostingPackage extends Model
{
    use SoftDeletes;

    public const CATEGORIES = [
        'shared' => 'Shared Hosting',
        'cloud' => 'Cloud Hosting',
        'vps' => 'VPS Hosting',
        'wordpress' => 'WordPress Hosting',
        'business' => 'Business Hosting',
    ];

    public const USE_CASES = [
        'portfolio' => 'Website Portfolio',
        'company-profile' => 'Company Profile',
        'blog' => 'Blog Pribadi',
        'sekolah' => 'Website Sekolah',
        'gereja' => 'Website Gereja',
        'toko-online' => 'Toko Online',
        'berita' => 'Website Berita',
        'web-app' => 'Aplikasi Web / API',
        'landing-page' => 'Landing Page',
    ];

    protected $fillable = [
        'catalog_item_id',
        'name',
        'slug',
        'category',
        'tagline',
        'description',
        'currency',
        'monthly_price',
        'normal_monthly_price',
        'renewal_monthly_price',
        'discount_percent',
        'billing_period_months',
        'pricing_tiers',
        'storage',
        'bandwidth',
        'websites_limit',
        'email_accounts',
        'ssl_info',
        'backup_info',
        'database_info',
        'cpu_info',
        'ram_info',
        'features',
        'recommended_for',
        'use_case_summary',
        'affiliate_link_id',
        'custom_referral_url',
        'is_featured',
        'is_recommended',
        'is_active',
        'sort_order',
        'pricing_source',
        'api_synced_at',
        'manual_updated_at',
        'seo_title',
        'seo_description',
        'faqs',
    ];

    protected $casts = [
        'monthly_price' => 'integer',
        'normal_monthly_price' => 'integer',
        'renewal_monthly_price' => 'integer',
        'discount_percent' => 'integer',
        'billing_period_months' => 'integer',
        'pricing_tiers' => 'array',
        'features' => 'array',
        'recommended_for' => 'array',
        'faqs' => 'array',
        'is_featured' => 'boolean',
        'is_recommended' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'api_synced_at' => 'datetime',
        'manual_updated_at' => 'datetime',
    ];

    public function affiliateLink(): BelongsTo
    {
        return $this->belongsTo(AffiliateLink::class, 'affiliate_link_id');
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

    public function getTrackedAffiliateUrlAttribute(): string
    {
        return route('affiliate.go.product', [
            'type' => $this->category === 'vps' ? 'vps' : 'hosting',
            'ref' => $this->slug,
        ]);
    }

    public function getPriceSourceLabelAttribute(): string
    {
        return match ($this->pricing_source) {
            'hostinger_api' => 'Katalog Resmi Hostinger API',
            'manual' => 'Harga Manual Admin (Verifikasi di Hostinger)',
            default => 'Harga belum disinkronkan — cek di Hostinger',
        };
    }

    public function getUpdatedHumanAttribute(): ?string
    {
        $ts = $this->pricing_source === 'manual' ? $this->manual_updated_at : $this->api_synced_at;

        return $ts ? ($ts->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB') : null;
    }

    public function toCardArray(): array
    {
        return [
            'id' => $this->id,
            'catalog_item_id' => $this->catalog_item_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'category_label' => $this->category_label,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'currency' => $this->currency ?: 'IDR',
            'monthly_price' => $this->monthly_price,
            'monthly_formatted' => DomainExtension::formatCurrency($this->monthly_price, $this->currency ?: 'IDR'),
            'normal_monthly_price' => $this->normal_monthly_price,
            'normal_formatted' => DomainExtension::formatCurrency($this->normal_monthly_price, $this->currency ?: 'IDR'),
            'renewal_monthly_price' => $this->renewal_monthly_price,
            'renewal_formatted' => DomainExtension::formatCurrency($this->renewal_monthly_price, $this->currency ?: 'IDR'),
            'discount_percent' => $this->discount_percent,
            'billing_period_months' => $this->billing_period_months ?: 12,
            'pricing_tiers' => is_array($this->pricing_tiers) ? $this->pricing_tiers : [],
            'storage' => $this->storage,
            'bandwidth' => $this->bandwidth,
            'websites_limit' => $this->websites_limit,
            'email_accounts' => $this->email_accounts,
            'ssl_info' => $this->ssl_info,
            'backup_info' => $this->backup_info,
            'database_info' => $this->database_info,
            'cpu_info' => $this->cpu_info,
            'ram_info' => $this->ram_info,
            'features' => is_array($this->features) ? $this->features : [],
            'recommended_for' => is_array($this->recommended_for) ? $this->recommended_for : [],
            'use_case_summary' => $this->use_case_summary,
            'is_featured' => (bool) $this->is_featured,
            'is_recommended' => (bool) $this->is_recommended,
            'pricing_source' => $this->pricing_source,
            'pricing_source_label' => $this->price_source_label,
            'updated_human' => $this->updated_human,
            'detail_url' => route('hosting.package.show', $this->slug),
            'affiliate_url' => $this->tracked_affiliate_url,
        ];
    }
}
