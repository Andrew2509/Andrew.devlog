<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateSetting extends Model
{
    public const DEFAULT_DISCLOSURE = 'Beberapa tautan pada halaman ini merupakan tautan afiliasi. Jika Anda melakukan pembelian produk domain atau hosting melalui tautan tersebut, Andrew.DevLog dapat menerima komisi tanpa biaya tambahan bagi Anda. Seluruh pembayaran produk Hostinger diselesaikan langsung di platform resmi Hostinger.';

    protected $fillable = [
        'provider',
        'affiliate_id',
        'referral_url',
        'default_campaign',
        'disclosure_text',
        'utm_source',
        'utm_medium',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function hostinger(): self
    {
        return self::firstOrCreate(
            ['provider' => 'hostinger'],
            [
                'default_campaign' => 'marketplace-main',
                'disclosure_text' => self::DEFAULT_DISCLOSURE,
                'utm_source' => 'andrewdevlog',
                'utm_medium' => 'affiliate',
                'is_active' => true,
            ]
        );
    }

    public function getResolvedReferralUrlAttribute(): ?string
    {
        $dbUrl = trim((string) ($this->referral_url ?? ''));
        if ($dbUrl !== '' && filter_var($dbUrl, FILTER_VALIDATE_URL)) {
            return $dbUrl;
        }

        $envUrl = trim((string) config('services.hostinger.affiliate_url', ''));
        if ($envUrl !== '' && filter_var($envUrl, FILTER_VALIDATE_URL)) {
            return $envUrl;
        }

        return null;
    }

    public function getResolvedAffiliateIdAttribute(): ?string
    {
        $dbId = trim((string) ($this->affiliate_id ?? ''));
        if ($dbId !== '') {
            return $dbId;
        }

        $envId = trim((string) config('services.hostinger.affiliate_id', ''));

        return $envId !== '' ? $envId : null;
    }

    public function getDisclosureAttribute(): string
    {
        $text = trim((string) ($this->disclosure_text ?? ''));

        return $text !== '' ? $text : self::DEFAULT_DISCLOSURE;
    }
}
