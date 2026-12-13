<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Portfolio extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'image',
        'description',
        'link',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        $cleanPath = ltrim($this->image, '/');
        $imageName = ltrim(str_replace('portfolios/', '', $cleanPath), '/');

        if (file_exists(public_path('assets/image/portfolios/' . $imageName))) {
            return asset('assets/image/portfolios/' . $imageName);
        }

        if (file_exists(public_path('storage/' . $cleanPath))) {
            return asset('storage/' . $cleanPath);
        }

        return null;
    }

    public function getResolvedLinkAttribute(): ?string
    {
        if (!$this->link || trim($this->link) === '#') {
            return null;
        }

        if (filter_var($this->link, FILTER_VALIDATE_URL)) {
            return $this->link;
        }

        return null;
    }
}
