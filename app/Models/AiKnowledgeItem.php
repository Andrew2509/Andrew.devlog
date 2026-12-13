<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKnowledgeItem extends Model
{
    protected $fillable = [
        'title',
        'category',
        'content',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function categories(): array
    {
        return [
            'Layanan' => 'Layanan',
            'Harga' => 'Harga',
            'Panduan' => 'Panduan',
            'FAQ' => 'FAQ',
            'Kontak' => 'Kontak',
            'Umum' => 'Umum',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
