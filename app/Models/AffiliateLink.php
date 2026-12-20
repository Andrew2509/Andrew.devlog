<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AffiliateLink extends Model
{
    use SoftDeletes;

    public const PRODUCT_TYPES = [
        'hosting' => 'Hosting',
        'vps' => 'VPS Hosting',
        'domain' => 'Domain',
        'promo' => 'Promo / Banner',
        'general' => 'Umum',
    ];

    protected $fillable = [
        'campaign_id',
        'name',
        'slug',
        'product_type',
        'product_ref',
        'target_url',
        'landing_page',
        'cta_text',
        'banner_image',
        'promo_badge',
        'is_active',
        'clicks_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'clicks_count' => 'integer',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AffiliateCampaign::class, 'campaign_id');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class, 'affiliate_link_id');
    }

    public function getRedirectUrlAttribute(): string
    {
        return route('affiliate.go', ['slug' => $this->slug]);
    }
}
