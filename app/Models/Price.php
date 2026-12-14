<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Price extends Model
{
    public const PRICE_TYPES = [
        'starting' => 'Mulai dari',
        'fixed' => 'Harga Tetap',
        'custom' => 'Konsultasi / Estimasi',
    ];

    public const BILLING_CYCLES = [
        'one_time' => 'Sekali Bayar',
        'monthly' => '/ bulan',
        'yearly' => '/ tahun',
        'per_project' => '/ proyek',
    ];

    protected $fillable = [
        'service_category_id',
        'service_group',
        'service_name',
        'title',
        'subtitle',
        'short_description',
        'price',
        'price_type',
        'billing_cycle',
        'badge',
        'features',
        'exclusions',
        'estimated_timeline',
        'warranty_info',
        'is_popular',
        'is_joki',
        'joki_service_slug',
        'is_visible_home',
        'is_visible_pricing',
        'button_text',
        'button_link',
        'order',
    ];

    protected $casts = [
        'features' => 'array',
        'exclusions' => 'array',
        'is_popular' => 'boolean',
        'is_joki' => 'boolean',
        'is_visible_home' => 'boolean',
        'is_visible_pricing' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function getDisplayNameAttribute(): string
    {
        $raw = trim((string) ($this->service_name ?: ($this->title ?: 'Paket Layanan')));

        return preg_replace('/\bwebiste\b/i', 'Website', $raw) ?: $raw;
    }

    public function getFormattedPriceAttribute(): string
    {
        if (($this->price_type ?? 'starting') === 'custom' || (float) $this->price <= 0) {
            return 'Hubungi untuk estimasi';
        }

        return 'Rp ' . number_format((float) $this->price, 0, ',', '.');
    }

    public function getPricePrefixAttribute(): string
    {
        $type = $this->price_type ?: 'starting';

        return match ($type) {
            'fixed' => 'Harga Tetap',
            'custom' => 'Estimasi Biaya',
            default => 'Mulai dari',
        };
    }

    public function getBillingLabelAttribute(): ?string
    {
        if (!$this->billing_cycle) {
            return null;
        }

        return self::BILLING_CYCLES[$this->billing_cycle] ?? $this->billing_cycle;
    }

    public function getResolvedLinkAttribute(): string
    {
        if ($this->is_joki) {
            return route('joki', [
                'service' => $this->joki_service_slug ?: Str::slug($this->display_name),
            ]);
        }

        $link = trim((string) $this->button_link);

        if ($link === '' || $link === '#' || $link === 'pesan' || $link === '/pesan' || $link === '/page/pesan') {
            return route('pesan', array_filter([
                'package' => $this->display_name,
                'category_id' => $this->service_category_id,
            ]));
        }

        if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://') || str_starts_with($link, '/')) {
            return $link;
        }

        return url($link);
    }
}
