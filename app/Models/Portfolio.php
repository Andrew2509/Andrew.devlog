<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Portfolio extends Model
{
    public const STANDARD_CATEGORIES = [
        'Web Development',
        'Mobile Application',
        'UI/UX Design',
        'API & Integration',
        'Dashboard & Business Systems',
    ];

    public const PROJECT_STATUSES = [
        'live' => 'Live',
        'completed' => 'Selesai',
        'prototype' => 'Prototipe',
        'in_progress' => 'Pengembangan',
        'archived' => 'Arsip',
    ];

    public const GALLERY_DEVICES = [
        'desktop' => 'Desktop',
        'mobile' => 'Mobile',
        'tablet' => 'Tablet',
        'uiux' => 'UI/UX Preview',
        'dashboard' => 'Dashboard',
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'technologies',
        'image',
        'gallery',
        'description',
        'short_description',
        'problem_description',
        'objectives',
        'solution_description',
        'main_features',
        'development_process',
        'contribution',
        'link',
        'figma_url',
        'completion_date',
        'project_status',
        'seo_title',
        'seo_description',
        'is_featured',
        'is_published',
        'display_order',
        'needs_review_note',
    ];

    protected $attributes = [
        'image' => '',
        'project_status' => 'completed',
        'is_featured' => false,
        'is_published' => true,
        'display_order' => 0,
    ];

    protected $casts = [
        'gallery' => 'array',
        'technologies' => 'array',
        'main_features' => 'array',
        'development_process' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'display_order' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_published', true)->orWhereNull('is_published');
        });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderByRaw('CASE WHEN display_order > 0 THEN 0 ELSE 1 END')
            ->orderBy('display_order')
            ->latest('id');
    }

    public static function normalizeCategory(?string $raw): string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return 'Web Development';
        }

        foreach (self::STANDARD_CATEGORIES as $standard) {
            if (mb_strtolower($clean) === mb_strtolower($standard)) {
                return $standard;
            }
        }

        $lower = mb_strtolower($clean);

        return match (true) {
            str_contains($lower, 'api') || str_contains($lower, 'integrasi') || str_contains($lower, 'integration') => 'API & Integration',
            str_contains($lower, 'dashboard') || str_contains($lower, 'business') || str_contains($lower, 'sistem') || str_contains($lower, 'erp') || str_contains($lower, 'saas') => 'Dashboard & Business Systems',
            str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'ios') || str_contains($lower, 'flutter') => 'Mobile Application',
            (str_contains($lower, 'ui/ux') || str_contains($lower, 'ux design') || str_contains($lower, 'ui design')) && !str_contains($lower, 'web') && !str_contains($lower, 'mobile') => 'UI/UX Design',
            str_contains($lower, 'web') || str_contains($lower, 'website') || str_contains($lower, 'commerce') || str_contains($lower, 'landing') => 'Web Development',
            default => $clean,
        };
    }

    public static function resolveMediaUrl(?string $path): ?string
    {
        $raw = trim((string) $path);
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        $cleanPath = ltrim($raw, '/');
        $imageName = ltrim(str_replace('portfolios/', '', $cleanPath), '/');

        if (file_exists(public_path('assets/image/portfolios/' . $imageName))) {
            return asset('assets/image/portfolios/' . $imageName);
        }

        if (file_exists(public_path('storage/' . $cleanPath))) {
            return asset('storage/' . $cleanPath);
        }

        if (file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        return null;
    }

    public function getImageUrlAttribute(): ?string
    {
        return self::resolveMediaUrl($this->image);
    }

    public function getNormalizedCategoryAttribute(): string
    {
        return self::normalizeCategory($this->category);
    }

    public function getResolvedLinkAttribute(): ?string
    {
        $raw = trim((string) ($this->link ?? ''));
        if ($raw === '' || $raw === '#') {
            return null;
        }

        if (!filter_var($raw, FILTER_VALIDATE_URL)) {
            return null;
        }

        if (str_contains(mb_strtolower($raw), 'figma.com')) {
            return null;
        }

        return $raw;
    }

    public function getResolvedFigmaUrlAttribute(): ?string
    {
        $explicit = trim((string) ($this->figma_url ?? ''));
        if ($explicit !== '' && filter_var($explicit, FILTER_VALIDATE_URL)) {
            return $explicit;
        }

        $legacyLink = trim((string) ($this->link ?? ''));
        if ($legacyLink !== '' && filter_var($legacyLink, FILTER_VALIDATE_URL) && str_contains(mb_strtolower($legacyLink), 'figma.com')) {
            return $legacyLink;
        }

        return null;
    }

    public function getSummaryAttribute(): string
    {
        $short = trim((string) ($this->short_description ?? ''));
        if ($short !== '') {
            return $short;
        }

        $plain = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($this->description ?? ''))));
        if ($plain === '') {
            return '';
        }

        return Str::limit($plain, 210);
    }

    public function getGalleryItemsAttribute(): array
    {
        $items = is_array($this->gallery) ? $this->gallery : [];
        $resolved = [];

        foreach ($items as $index => $item) {
            if (is_string($item)) {
                $url = self::resolveMediaUrl($item);
                if ($url) {
                    $resolved[] = [
                        'raw' => $item,
                        'url' => $url,
                        'caption' => $this->title . ' — Tampilan #' . ($index + 1),
                        'device' => 'desktop',
                        'device_label' => self::GALLERY_DEVICES['desktop'],
                        'alt' => $this->title . ' screenshot ' . ($index + 1),
                    ];
                }
                continue;
            }

            if (!is_array($item)) {
                continue;
            }

            $raw = trim((string) ($item['path'] ?? $item['url'] ?? ''));
            $url = self::resolveMediaUrl($raw);
            if (!$url) {
                continue;
            }

            $deviceKey = array_key_exists($item['device'] ?? '', self::GALLERY_DEVICES)
                ? $item['device']
                : 'desktop';
            $caption = trim((string) ($item['caption'] ?? '')) ?: ($this->title . ' — ' . self::GALLERY_DEVICES[$deviceKey]);

            $resolved[] = [
                'raw' => $raw,
                'url' => $url,
                'caption' => $caption,
                'device' => $deviceKey,
                'device_label' => self::GALLERY_DEVICES[$deviceKey],
                'alt' => trim((string) ($item['alt'] ?? '')) ?: $caption,
            ];
        }

        return $resolved;
    }

    public function getStatusMetaAttribute(): array
    {
        $key = array_key_exists((string) $this->project_status, self::PROJECT_STATUSES)
            ? (string) $this->project_status
            : 'completed';

        return match ($key) {
            'live' => [
                'key' => 'live',
                'label' => 'Live',
                'dot_class' => 'bg-emerald-500',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'prototype' => [
                'key' => 'prototype',
                'label' => 'Prototipe',
                'dot_class' => 'bg-sky-500',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            'in_progress' => [
                'key' => 'in_progress',
                'label' => 'Pengembangan',
                'dot_class' => 'bg-amber-500',
                'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
            'archived' => [
                'key' => 'archived',
                'label' => 'Arsip',
                'dot_class' => 'bg-slate-400',
                'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
            ],
            default => [
                'key' => 'completed',
                'label' => 'Selesai',
                'dot_class' => 'bg-blue-600',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
            ],
        };
    }
}
