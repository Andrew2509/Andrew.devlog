<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Price extends Model
{
    protected $fillable = [
        'service_category_id',
        'service_name',
        'title',
        'subtitle',
        'price',
        'badge',
        'features',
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
        return $this->service_name ?: ($this->title ?: 'Paket Layanan');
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
