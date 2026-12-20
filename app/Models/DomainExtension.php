<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DomainExtension extends Model
{
    public const CATEGORIES = [
        'popular' => 'Populer Global',
        'indonesia' => 'Indonesia (.id)',
        'business' => 'Bisnis & Toko',
        'tech' => 'Teknologi & App',
    ];

    protected $fillable = [
        'tld',
        'label',
        'category',
        'is_active',
        'is_popular',
        'is_supported_by_hostinger',
        'sort_order',
        'currency',
        'period',
        'period_unit',
        'catalog_item_id',
        'catalog_price_id',
        'api_registration_price',
        'api_renewal_price',
        'api_transfer_price',
        'api_has_promo',
        'api_synced_at',
        'manual_registration_price',
        'manual_renewal_price',
        'manual_transfer_price',
        'manual_promo_label',
        'manual_note',
        'manual_updated_at',
        'use_manual_pricing',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_popular' => 'boolean',
        'is_supported_by_hostinger' => 'boolean',
        'sort_order' => 'integer',
        'period' => 'integer',
        'api_registration_price' => 'integer',
        'api_renewal_price' => 'integer',
        'api_transfer_price' => 'integer',
        'api_has_promo' => 'boolean',
        'api_synced_at' => 'datetime',
        'manual_registration_price' => 'integer',
        'manual_renewal_price' => 'integer',
        'manual_transfer_price' => 'integer',
        'manual_updated_at' => 'datetime',
        'use_manual_pricing' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_supported_by_hostinger', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('tld');
    }

    public function getNormalizedTldAttribute(): string
    {
        return ltrim(strtolower(trim((string) $this->tld)), '.');
    }

    /**
     * Resolve transparent pricing structure distinguishing official Hostinger API data
     * from manual admin overrides or unavailable pricing.
     *
     * @return array<string, mixed>
     */
    public function toPricingArray(): array
    {
        $currency = strtoupper($this->currency ?: 'IDR');
        $period = max(1, (int) ($this->period ?: 1));
        $periodUnit = $this->period_unit ?: 'year';
        $periodLabel = $periodUnit === 'year'
            ? ($period === 1 ? 'tahun' : "{$period} tahun")
            : ($period === 1 ? 'bulan' : "{$period} bulan");

        $hasApiPrice = $this->api_registration_price !== null || $this->api_renewal_price !== null;
        $hasManualPrice = $this->manual_registration_price !== null || $this->manual_renewal_price !== null;

        if (!$this->use_manual_pricing && $hasApiPrice) {
            $registration = $this->api_registration_price;
            $renewal = $this->api_renewal_price;
            $transfer = $this->api_transfer_price;
            $normal = $renewal;
            $hasPromo = $registration !== null && $renewal !== null && $registration > 0 && $registration < $renewal;
            $discountPercent = $hasPromo ? (int) round((($renewal - $registration) / $renewal) * 100) : null;
            $source = 'hostinger_api';
            $sourceLabel = 'Katalog Resmi Hostinger API';
            $updatedAt = $this->api_synced_at?->toIso8601String();
            $updatedHuman = $this->api_synced_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';
            $promoLabel = $hasPromo && $discountPercent >= 5 ? "Hemat {$discountPercent}% Tahun Pertama" : null;
        } elseif ($hasManualPrice) {
            $registration = $this->manual_registration_price;
            $renewal = $this->manual_renewal_price;
            $transfer = $this->manual_transfer_price;
            $normal = $renewal;
            $hasPromo = $registration !== null && $renewal !== null && $registration > 0 && $registration < $renewal;
            $discountPercent = $hasPromo ? (int) round((($renewal - $registration) / $renewal) * 100) : null;
            $source = 'manual';
            $sourceLabel = 'Harga Manual Admin (Perlu Verifikasi di Hostinger)';
            $updatedAt = $this->manual_updated_at?->toIso8601String();
            $updatedHuman = $this->manual_updated_at
                ? ($this->manual_updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB')
                : null;
            $promoLabel = $this->manual_promo_label ?: ($hasPromo && $discountPercent >= 5 ? "Estimasi Hemat {$discountPercent}%" : null);
        } else {
            $registration = null;
            $renewal = null;
            $transfer = null;
            $normal = null;
            $hasPromo = false;
            $discountPercent = null;
            $source = 'unavailable';
            $sourceLabel = 'Harga belum tersedia';
            $updatedAt = $this->api_synced_at?->toIso8601String();
            $updatedHuman = null;
            $promoLabel = null;
        }

        return [
            'tld' => $this->normalized_tld,
            'label' => $this->label ?: ('.' . $this->normalized_tld),
            'category' => $this->category ?: 'popular',
            'category_label' => self::CATEGORIES[$this->category] ?? 'Lainnya',
            'is_popular' => (bool) $this->is_popular,
            'is_active' => (bool) $this->is_active,
            'currency' => $currency,
            'period' => $period,
            'period_unit' => $periodUnit,
            'period_label' => $periodLabel,
            'registration_price' => $registration,
            'registration_formatted' => self::formatCurrency($registration, $currency),
            'renewal_price' => $renewal,
            'renewal_formatted' => self::formatCurrency($renewal, $currency),
            'normal_price' => $normal,
            'normal_formatted' => self::formatCurrency($normal, $currency),
            'transfer_price' => $transfer,
            'transfer_formatted' => self::formatCurrency($transfer, $currency),
            'has_promo' => $hasPromo,
            'discount_percent' => $discountPercent,
            'promo_label' => $promoLabel,
            'catalog_item_id' => $this->catalog_item_id,
            'catalog_price_id' => $this->catalog_price_id,
            'source' => $source,
            'source_label' => $sourceLabel,
            'is_official_api' => $source === 'hostinger_api',
            'is_manual' => $source === 'manual',
            'has_price' => $registration !== null || $renewal !== null,
            'updated_at' => $updatedAt,
            'updated_human' => $updatedHuman,
        ];
    }

    public static function formatCurrency(?int $amount, string $currency = 'IDR'): ?string
    {
        if ($amount === null) {
            return null;
        }

        return match (strtoupper($currency)) {
            'IDR' => 'Rp' . number_format($amount, 0, ',', '.'),
            'USD' => '$' . number_format($amount / 100, 2, '.', ','),
            default => strtoupper($currency) . ' ' . number_format($amount, 0, ',', '.'),
        };
    }
}
