<?php

namespace App\Services;

use App\Models\Price;
use App\Models\ServiceCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PricingCatalogService
{
    /**
     * Legacy/typo slug aliases mapped transparently so existing links never break.
     */
    private const SLUG_ALIASES = [
        'perbaikan-website' => ['perbaikan-website', 'perbaikan-webiste'],
        'perbaikan-webiste' => ['perbaikan-webiste', 'perbaikan-website'],
        'jasa-skripsi-makalah' => ['jasa-skripsi-makalah', 'jasa-skripsimakalah'],
        'jasa-skripsimakalah' => ['jasa-skripsimakalah', 'jasa-skripsi-makalah'],
    ];

    /**
     * Resolve category by slug with seamless support for legacy typo aliases (e.g. perbaikan-webiste <-> perbaikan-website).
     */
    public function resolveCategory(string $slug): ?ServiceCategory
    {
        $exact = ServiceCategory::where('slug', $slug)->first();
        if ($exact) {
            return $exact;
        }

        $candidates = self::SLUG_ALIASES[strtolower($slug)] ?? [];
        if (!empty($candidates)) {
            return ServiceCategory::whereIn('slug', $candidates)->first();
        }

        return null;
    }

    /**
     * Canonical category key for content profile resolution.
     */
    public function profileKey(ServiceCategory $category): string
    {
        $slug = strtolower((string) $category->slug);
        $name = strtolower((string) $category->display_name);

        if (in_array($slug, ['perbaikan-webiste', 'perbaikan-website'], true) || str_contains($name, 'perbaikan')) {
            return 'perbaikan-website';
        }
        if ($slug === 'redesign-website' || str_contains($name, 'redesign')) {
            return 'redesign-website';
        }
        if ($slug === 'maintenance-website' || str_contains($name, 'maintenance')) {
            return 'maintenance-website';
        }
        if (in_array($slug, ['jasa-skripsimakalah', 'jasa-skripsi-makalah'], true) || str_contains($name, 'skripsi') || str_contains($name, 'makalah')) {
            return 'jasa-skripsimakalah';
        }
        if ($slug === 'web-landing-page' || str_contains($name, 'landing')) {
            return 'web-landing-page';
        }
        if ($slug === 'web-company-profile' || str_contains($name, 'company profile') || str_contains($name, 'perusahaan')) {
            return 'web-company-profile';
        }
        if ($slug === 'web-umkm' || str_contains($name, 'umkm')) {
            return 'web-umkm';
        }
        if ($slug === 'web-custom' || str_contains($name, 'web custom')) {
            return 'web-custom';
        }
        if ($slug === 'pembuatan-website' || str_contains($name, 'pembuatan website') || str_contains($name, 'website')) {
            return 'pembuatan-website';
        }

        return 'general';
    }

    /**
     * Build enriched parent category directory for /harga with verified starting price and accurate package counts.
     */
    public function getMainCategoriesWithStats(): Collection
    {
        $parents = ServiceCategory::whereNull('parent_id')
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->with(['children' => function ($q) {
                $q->where(function ($sub) {
                    $sub->where('is_active', true)->orWhereNull('is_active');
                })->orderBy('order')->orderBy('name');
            }])
            ->orderBy('order')
            ->orderBy('name')
            ->get();

        $allCategoryIds = $parents->pluck('id')
            ->merge($parents->flatMap(fn ($c) => $c->children->pluck('id')))
            ->unique()
            ->values();

        $visiblePrices = Price::where('is_visible_pricing', true)
            ->whereIn('service_category_id', $allCategoryIds)
            ->orderBy('order')
            ->orderBy('price')
            ->get()
            ->groupBy('service_category_id');

        return $parents->map(function (ServiceCategory $category) use ($visiblePrices) {
            $ids = collect([$category->id])->merge($category->children->pluck('id'));
            $catPrices = $ids->flatMap(fn ($id) => $visiblePrices->get($id, collect()));

            $pricedItems = $catPrices->filter(fn (Price $p) => ($p->price_type ?? 'starting') !== 'custom' && (float) $p->price > 0);
            $minPrice = $pricedItems->isNotEmpty() ? (float) $pricedItems->min('price') : null;
            $profile = $this->getCategoryProfile($category);

            return [
                'category' => $category,
                'display_name' => $category->display_name,
                'profile_key' => $this->profileKey($category),
                'summary' => $category->short_summary
                    ?: ($category->description ?: $profile['card_summary']),
                'icon' => $profile['lucide_icon'],
                'fa_icon' => $category->icon ?: $profile['fa_icon'],
                'package_count' => $catPrices->count(),
                'min_price' => $minPrice,
                'children' => $category->children,
                'url' => route('harga.layanan', $category->slug),
                'search_haystack' => strtolower(implode(' ', [
                    $category->display_name,
                    $category->name,
                    $category->slug,
                    $category->short_summary ?? '',
                    $category->description ?? '',
                    $profile['card_summary'],
                    $category->children->pluck('display_name')->implode(' '),
                    $catPrices->pluck('display_name')->implode(' '),
                ])),
            ];
        });
    }

    /**
     * Standardize & structure a single Price record for clean UI cards & modals WITHOUT altering its numeric price.
     */
    public function presentPackage(Price $price, ?ServiceCategory $fallbackCategory = null): array
    {
        $category = $price->category ?? $fallbackCategory;
        $rawFeatures = is_array($price->features) ? $price->features : [];
        $explicitExclusions = is_array($price->exclusions) ? $price->exclusions : [];

        $inclusions = [];
        $exclusions = [];
        $seenNormalized = [];

        $timeline = trim((string) ($price->estimated_timeline ?? ''));
        $warranty = trim((string) ($price->warranty_info ?? ''));
        $billingNote = $price->billing_label;
        $additionalPageFee = null;
        $audienceNote = null;

        foreach ($explicitExclusions as $item) {
            $clean = $this->cleanFeatureLine((string) $item);
            if ($clean !== '' && !isset($seenNormalized['ex:' . strtolower($clean)])) {
                $seenNormalized['ex:' . strtolower($clean)] = true;
                $exclusions[] = $clean;
            }
        }

        foreach ($rawFeatures as $line) {
            $clean = $this->cleanFeatureLine((string) $line);
            if ($clean === '') {
                continue;
            }

            $lower = strtolower($clean);

            // Detect audience summary embedded as a feature line (e.g. "Cocok untuk...")
            if (str_starts_with($lower, 'cocok untuk')) {
                $audienceNote = $clean;
                continue;
            }

            // Extract verified timeline / warranty / billing / extra-page metadata
            if ($timeline === '' && preg_match('/^(?:pengerjaan|estimasi(?:\s+pengerjaan)?)\s*:?\s*(.+)$/i', $clean, $m)) {
                $timeline = trim($m[1]);
            }
            if ($warranty === '' && preg_match('/^garansi\b/i', $clean)) {
                $warranty = $clean;
            }
            if ($billingNote === null && str_contains($lower, 'bisa bayar bulanan')) {
                $billingNote = 'Bisa bayar bulanan';
            }
            if ($additionalPageFee === null && preg_match('/(?:penambahan|halaman tambahan)\s+(.+)/i', $clean, $m)) {
                $additionalPageFee = trim($m[1]);
            }

            // Separate explicit exclusions from positive inclusions so cards never put a green check next to "Belum Termasuk"
            if ($this->isExclusionLine($clean)) {
                if (!isset($seenNormalized['ex:' . $lower])) {
                    $seenNormalized['ex:' . $lower] = true;
                    $exclusions[] = $clean;
                }
                continue;
            }

            // Deduplicate identical/near-identical positive features
            $dedupeKey = preg_replace('/[^a-z0-9]/', '', $lower);
            if (isset($seenNormalized['in:' . $dedupeKey])) {
                continue;
            }
            $seenNormalized['in:' . $dedupeKey] = true;
            $inclusions[] = $clean;
        }

        // Determine short benefit description (prefer explicit short_description, ignore stale English seeder subtitle if Indonesian package)
        $description = trim((string) ($price->short_description ?? ''));
        if ($description === '' && $audienceNote) {
            $description = $audienceNote;
        }
        if ($description === '' && $price->subtitle && !$this->isStaleSeederSubtitle((string) $price->subtitle, $price->display_name)) {
            $description = $this->cleanCopy((string) $price->subtitle);
        }

        // If the package had only a single descriptive sentence stored inside features (like summary cards), promote it cleanly
        if ($description === '' && count($inclusions) === 1 && str_word_count($inclusions[0]) >= 8) {
            $description = $inclusions[0];
        }

        // Clean CTA text (fix legacy typo like "Cek Cekarang")
        $rawButtonText = trim((string) ($price->button_text ?? ''));
        $buttonText = $rawButtonText !== ''
            ? $this->cleanCopy($rawButtonText)
            : 'Pesan Sekarang';

        $isCustomPrice = ($price->price_type ?? 'starting') === 'custom' || (float) $price->price <= 0;

        // Detect directory/cross-link cards (e.g. button_link points to another /harga/{sub} category)
        $rawLink = trim((string) ($price->button_link ?? ''));
        $isCategoryRedirect = !$price->is_joki && str_starts_with($rawLink, '/harga/');

        $groupLabel = trim((string) ($price->service_group ?? ''));
        if ($groupLabel === '' && $category) {
            $groupLabel = $category->display_name;
        }

        return [
            'id' => $price->id,
            'model' => $price,
            'name' => $this->cleanCopy($price->display_name),
            'category_id' => $category?->id,
            'category_name' => $category ? $category->display_name : 'Layanan Digital',
            'category_slug' => $category?->slug,
            'group_label' => $groupLabel,
            'description' => $description,
            'price_numeric' => (float) $price->price,
            'price_formatted' => $price->formatted_price,
            'price_prefix' => $isCustomPrice ? 'Estimasi Biaya' : $price->price_prefix,
            'is_custom_price' => $isCustomPrice,
            'billing_label' => $billingNote,
            'badge' => $price->badge ? $this->cleanCopy((string) $price->badge) : ($price->is_popular ? 'Rekomendasi' : null),
            'is_popular' => (bool) $price->is_popular,
            'is_joki' => (bool) $price->is_joki,
            'is_category_redirect' => $isCategoryRedirect,
            'resolved_link' => $price->resolved_link,
            'button_text' => $buttonText,
            'timeline' => $timeline !== '' ? $timeline : null,
            'warranty' => $warranty !== '' ? $warranty : null,
            'additional_page_fee' => $additionalPageFee,
            'inclusions' => $inclusions,
            'primary_inclusions' => array_slice($inclusions, 0, 5),
            'hidden_inclusions_count' => max(0, count($inclusions) - 5),
            'exclusions' => $exclusions,
            'has_domain_conflict' => $this->hasContradictoryDomainClause($inclusions, $exclusions),
            'search_haystack' => strtolower(implode(' ', array_filter([
                $price->display_name,
                $groupLabel,
                $description,
                $timeline,
                $warranty,
                implode(' ', $inclusions),
                implode(' ', $exclusions),
            ]))),
        ];
    }

    /**
     * Build category-aware comparison table strictly from actual packages in the current category.
     *
     * @param  array<int, array<string, mixed>>  $presentedPackages
     * @return array{columns: array<int, array<string, mixed>>, rows: array<int, array{label: string, values: array<int, array{type: string, text: string}>}>}|null
     */
    public function buildComparisonTable(ServiceCategory $category, array $presentedPackages): ?array
    {
        // Exclude pure category-redirect summary cards so we only compare real purchasable packages
        $comparable = array_values(array_filter(
            $presentedPackages,
            static fn (array $pkg) => !$pkg['is_category_redirect'] && count($pkg['inclusions']) >= 2
        ));

        if (count($comparable) < 2) {
            return null;
        }

        // Cap visible comparison columns at 6 for readability (all packages remain in card grid above)
        $columns = array_slice($comparable, 0, 6);
        $key = $this->profileKey($category);

        $criteria = match ($key) {
            'perbaikan-website' => [
                'tech' => 'Teknologi Didukung',
                'access' => 'Website Tidak Bisa Diakses & Blank Page',
                'http' => 'Perbaikan Error HTTP (401/404/500/503)',
                'security' => 'Pemulihan Website Terkena Hack',
                'debug' => 'Debugging Error Kode & Rendering',
                'assets' => 'Perbaikan Gambar & Aset Rusak',
                'warranty' => 'Garansi Perbaikan',
            ],
            'maintenance-website' => [
                'monitoring' => 'Monitoring Website / Server / VPS',
                'backup' => 'Backup Data Berkala',
                'security' => 'Perbaikan Bug & Upgrade Keamanan',
                'content' => 'Kuota Update Konten',
                'products' => 'Update Produk & Gambar',
                'pages' => 'Penambahan / Edit Halaman',
                'design_assets' => 'Desain Banner & Aset Produk',
                'seo_articles' => 'Artikel SEO',
                'contract' => 'Skema Pembayaran & Kontrak',
            ],
            'redesign-website' => [
                'design' => 'Pendekatan Desain UI/UX',
                'wireframe' => 'Wireframing & Prototype',
                'pages' => 'Jumlah Halaman Termasuk',
                'cms' => 'CMS & Panel Kelola Konten',
                'roles' => 'Manajemen Role Pengguna',
                'tech' => 'Teknologi / Stack',
                'hosting' => 'Hosting / VPS',
                'extra_page' => 'Biaya Halaman Tambahan',
                'warranty' => 'Garansi',
            ],
            default => [
                'design' => 'Pendekatan Desain',
                'pages' => 'Jumlah Halaman',
                'cms' => 'CMS / Admin Panel',
                'custom_features' => 'Fitur Khusus / Custom',
                'backend' => 'Integrasi Backend & Frontend',
                'seo_responsive' => 'Responsif & SEO Friendly',
                'hosting_domain' => 'Hosting & Domain',
                'extra_page' => 'Halaman Tambahan',
                'timeline' => 'Estimasi Pengerjaan',
                'warranty' => 'Garansi',
            ],
        };

        $rows = [];
        foreach ($criteria as $criterionKey => $label) {
            $values = [];
            foreach ($columns as $pkg) {
                $values[] = $this->evaluateCriterion($criterionKey, $pkg);
            }
            $rows[] = [
                'label' => $label,
                'values' => $values,
            ];
        }

        return [
            'columns' => $columns,
            'rows' => $rows,
        ];
    }

    /**
     * Evaluate a single comparison criterion cell strictly from the package's real features & fields.
     *
     * @return array{type: string, text: string}
     */
    private function evaluateCriterion(string $criterion, array $pkg): array
    {
        $incText = strtolower(implode(' | ', $pkg['inclusions']));
        $excText = strtolower(implode(' | ', $pkg['exclusions']));
        $allText = $incText . ' | ' . $excText;

        return match ($criterion) {
            'design' => match (true) {
                str_contains($incText, 'figma') => ['type' => 'text', 'text' => 'Full Custom (Figma)'],
                str_contains($incText, 'bootstrap') || str_contains($incText, 'tailwind') => ['type' => 'text', 'text' => 'Custom UI (Tailwind / Bootstrap)'],
                str_contains($incText, 'template premium') => ['type' => 'text', 'text' => 'Template Premium'],
                str_contains($incText, 'semi custom') || str_contains($incText, 'template') => ['type' => 'text', 'text' => 'Semi Custom (Template)'],
                str_contains($incText, 'full custom') => ['type' => 'text', 'text' => 'Full Custom'],
                default => ['type' => 'muted', 'text' => 'Sesuai kebutuhan'],
            },
            'wireframe' => match (true) {
                str_contains($excText, 'tanpa wireframing') => ['type' => 'no', 'text' => 'Tidak termasuk'],
                str_contains($incText, 'wireframing') || str_contains($incText, 'prototype') => ['type' => 'yes', 'text' => 'Termasuk'],
                default => ['type' => 'muted', 'text' => 'Sesuai paket'],
            },
            'pages' => match (true) {
                preg_match('/(\d+)\s*halaman/i', $allText, $m) => ['type' => 'text', 'text' => $m[1] . ' Halaman'],
                str_contains($incText, 'unlimited') && str_contains($incText, 'page') => ['type' => 'text', 'text' => 'Fleksibel (sesuai scope)'],
                str_contains($incText, 'penambahan/edit maks 8 halaman') => ['type' => 'text', 'text' => 'Edit maks 8 halaman'],
                str_contains($incText, 'unlimited penambahan/edit halaman') => ['type' => 'text', 'text' => 'Prioritas antrean (fair-use)'],
                default => ['type' => 'muted', 'text' => 'Sesuai ruang lingkup'],
            },
            'cms' => match (true) {
                str_contains($excText, 'tanpa content management') || str_contains($excText, 'tanpa akses admin') => ['type' => 'no', 'text' => 'Tanpa CMS / Admin Panel'],
                str_contains($incText, 'full akses admin panel') || str_contains($incText, 'admin & user area') || str_contains($incText, 'admin panel') => ['type' => 'yes', 'text' => 'Full Admin Panel'],
                str_contains($incText, 'content management system') || str_contains($incText, 'cms') => ['type' => 'yes', 'text' => 'Termasuk CMS'],
                str_contains($incText, 'member area') || str_contains($incText, 'course management') || str_contains($incText, 'pengelolaan data') => ['type' => 'yes', 'text' => 'Dashboard Sistem'],
                default => ['type' => 'muted', 'text' => 'Opsional / diskusi'],
            },
            'roles' => match (true) {
                str_contains($incText, 'user role manager') || str_contains($incText, 'admin & user area') => ['type' => 'yes', 'text' => 'Multi-role'],
                default => ['type' => 'no', 'text' => 'Tidak termasuk'],
            },
            'custom_features' => match (true) {
                str_contains($incText, 'full custom feature') || str_contains($incText, 'bebas request') => ['type' => 'yes', 'text' => 'Full Custom sesuai brief'],
                str_contains($incText, 'fitur custom') => ['type' => 'yes', 'text' => 'Tersedia (sesuai scope)'],
                default => ['type' => 'muted', 'text' => 'Add-on / estimasi terpisah'],
            },
            'backend' => match (true) {
                str_contains($incText, 'integrasi backend') || str_contains($incText, 'laravel') || str_contains($incText, 'php') || str_contains($incText, 'codeigniter') => ['type' => 'yes', 'text' => 'Termasuk Backend + Frontend'],
                str_contains($incText, 'hanya tampilan website') || str_contains($incText, 'html + javascript') => ['type' => 'no', 'text' => 'Frontend Statis'],
                default => ['type' => 'muted', 'text' => 'Sesuai kebutuhan'],
            },
            'seo_responsive' => match (true) {
                str_contains($incText, 'seo') && (str_contains($incText, 'mobile') || str_contains($incText, 'responsive')) => ['type' => 'yes', 'text' => 'Responsif & SEO Dasar'],
                str_contains($incText, 'mobile') || str_contains($incText, 'responsive') => ['type' => 'yes', 'text' => 'Mobile Friendly'],
                default => ['type' => 'yes', 'text' => 'Responsif'],
            },
            'hosting_domain', 'hosting' => match (true) {
                $pkg['has_domain_conflict'] => ['type' => 'muted', 'text' => 'Konfirmasi saat konsultasi'],
                str_contains($incText, 'hosting & domain included') => ['type' => 'yes', 'text' => 'Termasuk Hosting & Domain'],
                str_contains($excText, 'belum termasuk hosting') => ['type' => 'no', 'text' => 'Belum termasuk Hosting/VPS'],
                str_contains($excText, 'belum termasuk harga domain') => ['type' => 'no', 'text' => 'Belum termasuk Domain'],
                default => ['type' => 'muted', 'text' => 'Belum termasuk (opsional add-on)'],
            },
            'extra_page' => $pkg['additional_page_fee']
                ? ['type' => 'text', 'text' => $pkg['additional_page_fee']]
                : ['type' => 'muted', 'text' => 'Sesuai kompleksitas'],
            'timeline' => $pkg['timeline']
                ? ['type' => 'text', 'text' => $pkg['timeline']]
                : ['type' => 'muted', 'text' => 'Estimasi pasca analisis'],
            'warranty' => $pkg['warranty']
                ? ['type' => 'text', 'text' => $pkg['warranty']]
                : ['type' => 'muted', 'text' => 'Sesuai kesepakatan'],
            'tech' => match (true) {
                str_contains($incText, 'php/ci/laravel/react/js') => ['type' => 'text', 'text' => 'PHP, CI, Laravel, React, JS'],
                str_contains($incText, 'khusus html') => ['type' => 'text', 'text' => 'HTML / CSS / JS Statis'],
                str_contains($incText, 'laravel') || str_contains($incText, 'codeigniter') => ['type' => 'text', 'text' => 'PHP / CI / Laravel / JS'],
                str_contains($incText, 'html + javascript') => ['type' => 'text', 'text' => 'HTML + JavaScript'],
                default => ['type' => 'muted', 'text' => 'Sesuai proyek'],
            },
            'access' => str_contains($incText, 'tidak bisa diakses') || str_contains($incText, 'blank white page')
                ? ['type' => 'yes', 'text' => 'Termasuk diagnosis & perbaikan']
                : ['type' => 'muted', 'text' => 'Sesuai diagnosis'],
            'http' => str_contains($incText, 'error 404') || str_contains($incText, 'error 500') || str_contains($incText, 'internal server error')
                ? ['type' => 'yes', 'text' => 'Termasuk']
                : ['type' => 'muted', 'text' => 'Sesuai diagnosis'],
            'security' => str_contains($incText, 'hack') || str_contains($incText, 'upgrade security')
                ? ['type' => 'yes', 'text' => 'Termasuk (pasca audit)']
                : ['type' => 'muted', 'text' => 'Sesuai kebutuhan'],
            'debug' => str_contains($incText, 'error handling') || str_contains($incText, 'undefined') || str_contains($incText, 'critical error')
                ? ['type' => 'yes', 'text' => 'Debugging kode backend/frontend']
                : ['type' => 'muted', 'text' => 'Perbaikan markup & aset'],
            'assets' => str_contains($incText, 'gambar tidak tampil')
                ? ['type' => 'yes', 'text' => 'Termasuk']
                : ['type' => 'muted', 'text' => 'Sesuai diagnosis'],
            'monitoring' => match (true) {
                str_contains($incText, 'vps') => ['type' => 'yes', 'text' => 'Website, Hosting & VPS'],
                str_contains($incText, 'monitoring website') => ['type' => 'yes', 'text' => 'Monitoring Website & Hosting'],
                default => ['type' => 'muted', 'text' => 'Sesuai paket'],
            },
            'backup' => preg_match('/backup data[^\n|]*/i', $incText, $m)
                ? ['type' => 'yes', 'text' => ucfirst(trim($m[0]))]
                : ['type' => 'muted', 'text' => 'Sesuai paket'],
            'content' => match (true) {
                str_contains($incText, 'unlimited update konten') => ['type' => 'yes', 'text' => 'Tanpa kuota tetap (fair-use jam kerja)'],
                preg_match('/update konten\s*(\d+x)/i', $incText, $m) => ['type' => 'text', 'text' => 'Maks ' . $m[1] . ' / periode'],
                default => ['type' => 'muted', 'text' => 'Sesuai paket'],
            },
            'products' => match (true) {
                str_contains($incText, 'unlimited update produk') => ['type' => 'yes', 'text' => 'Fair-use antrean (jam kerja)'],
                preg_match('/update produk maks\s*(\d+)/i', $incText, $m) => ['type' => 'text', 'text' => 'Maks ' . $m[1] . ' produk'],
                default => ['type' => 'muted', 'text' => 'Sesuai paket'],
            },
            'design_assets' => match (true) {
                str_contains($incText, 'unlimited free desain') => ['type' => 'yes', 'text' => 'Banner, aset & logo (fair-use)'],
                preg_match('/free desain banner[^\n|]*maks\s*(\d+)/i', $incText, $m) => ['type' => 'text', 'text' => 'Maks ' . $m[1] . ' banner/aset'],
                default => ['type' => 'no', 'text' => 'Tidak termasuk'],
            },
            'seo_articles' => match (true) {
                str_contains($excText, 'tidak dapat artikel seo') || str_contains($excText, 'belum termasuk artikel seo') => ['type' => 'no', 'text' => 'Tidak termasuk'],
                preg_match('/free\s*(\d+)\s*artikel seo/i', $incText, $m) => ['type' => 'yes', 'text' => $m[1] . ' Artikel SEO (Opsional)'],
                default => ['type' => 'muted', 'text' => 'Opsional'],
            },
            'contract' => match (true) {
                str_contains($incText, 'minimum kontrak 1 tahun') && str_contains($incText, 'bisa bayar bulanan') => ['type' => 'text', 'text' => 'Kontrak min. 1 tahun (bayar bulanan)'],
                str_contains($incText, 'bisa bayar bulanan') => ['type' => 'text', 'text' => 'Pembayaran bulanan'],
                default => ['type' => 'text', 'text' => 'Sekali bayar / per periode'],
            },
            default => ['type' => 'muted', 'text' => 'Sesuai diskusi'],
        };
    }

    /**
     * Return unique, tailored category content (hero explanation, scope highlights, add-ons, terms, FAQs, SEO).
     *
     * @param  array<int, array<string, mixed>>  $presentedPackages
     */
    public function getCategoryProfile(ServiceCategory $category, array $presentedPackages = []): array
    {
        $key = $this->profileKey($category);

        // Extract verified extra-page price if present among category packages
        $verifiedExtraPageFee = null;
        foreach ($presentedPackages as $pkg) {
            if (!empty($pkg['additional_page_fee'])) {
                $verifiedExtraPageFee = $pkg['additional_page_fee'];
                break;
            }
        }

        $profiles = [
            'pembuatan-website' => [
                'badge' => 'Web Engineering & Development',
                'lucide_icon' => 'globe',
                'fa_icon' => 'fas fa-globe',
                'card_summary' => 'Bangun landing page, company profile, website UMKM, hingga sistem web kustom dengan arsitektur modern dan responsif.',
                'hero_subtitle' => 'Solusi pengembangan website dari nol dengan desain profesional, struktur ramah SEO, performa cepat, dan panel pengelolaan sesuai skala bisnis Anda.',
                'explanation_title' => 'Arsitektur Website yang Disesuaikan dengan Tujuan Bisnis',
                'explanation_body' => 'Setiap bisnis membutuhkan struktur website yang berbeda. Kami mengelompokkan paket pembuatan website berdasarkan kebutuhan nyata—mulai dari landing page fokus konversi, company profile statis maupun dinamis dengan CMS, hingga sistem web kustom terintegrasi.',
                'highlights' => [
                    ['icon' => 'layout-template', 'title' => 'Landing Page & UMKM', 'desc' => 'Halaman promosi ringkas yang cepat diakses, mobile-friendly, dan langsung terhubung ke tombol WhatsApp.'],
                    ['icon' => 'building-2', 'title' => 'Company Profile & CMS', 'desc' => 'Pilihan desain statis berbasis Figma hingga website dinamis dengan panel admin untuk kelola konten mandiri.'],
                    ['icon' => 'cpu', 'title' => 'Sistem Web & Custom App', 'desc' => 'Pengembangan aplikasi bisnis khusus seperti inventory, LMS kursus online, CRM klien, hingga sistem HR & penggajian.'],
                    ['icon' => 'shield-check', 'title' => 'Kode Rapi & Siap Berkembang', 'desc' => 'Struktur kode modular menggunakan Laravel, PHP, JavaScript, dan Tailwind CSS agar mudah dirawat jangka panjang.'],
                ],
                'addons' => [
                    ['name' => 'Penambahan Halaman Website', 'desc' => 'Tambah halaman baru di luar kuota paket dasar dengan desain konsisten.', 'price' => $verifiedExtraPageFee ?: 'Hubungi untuk estimasi'],
                    ['name' => 'Setup Domain, Hosting & SSL', 'desc' => 'Bantuan registrasi/konfigurasi domain, server/hosting, SSL HTTPS, dan email bisnis.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Integrasi API & Payment Gateway', 'desc' => 'Hubungkan website dengan Midtrans/Xendit, WhatsApp gateway, ongkir, atau API pihak ketiga.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Fitur Khusus & Role Admin Tambahan', 'desc' => 'Modul bisnis tambahan, laporan export PDF/Excel, dan pengaturan hak akses multi-role.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Optimasi SEO Lanjutan', 'desc' => 'Audit struktur heading, schema markup, optimasi Core Web Vitals, dan indexing Google.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Paket Maintenance Berkala', 'desc' => 'Perawatan rutin, backup, update konten, dan monitoring keamanan pasca-rilis.', 'price' => 'Lihat paket Maintenance'],
                ],
                'terms' => [
                    'Harga yang tertera merupakan estimasi awal (mulai dari) sesuai ruang lingkup fitur standar tiap paket. Fitur tambahan di luar spesifikasi akan dihitung terpisah secara transparan.',
                    'Kepemilikan dan penyerahan source code, akses admin panel, serta cakupan domain/hosting dikonfirmasi tertulis pada dokumen penawaran sebelum proyek dimulai.',
                    'Estimasi waktu pengerjaan dihitung setelah seluruh materi konten (logo, teks, foto/referensi) dan kesepakatan brief diterima lengkap.',
                    'Garansi mencakup perbaikan bug/error teknis sesuai ruang lingkup yang disepakati, bukan perubahan total konsep desain atau penambahan fitur baru.',
                ],
                'faqs' => [
                    ['q' => 'Apa perbedaan Website Statis, Website Dinamis, dan Website Custom?', 'a' => 'Website statis cocok untuk profil ringkas yang jarang berubah kontennya (tanpa CMS). Website dinamis dilengkapi panel admin/CMS untuk mengedit halaman atau artikel sendiri. Website custom dibangun khusus untuk alur sistem bisnis seperti inventory, kursus online, CRM, atau penggajian.'],
                    ['q' => 'Apakah harga sudah termasuk domain dan hosting?', 'a' => 'Sebagian besar paket belum termasuk biaya domain dan hosting/VPS agar Anda memegang penuh kepemilikan akun server. Detail inklusi domain/hosting tiap paket selalu kami konfirmasi secara tertulis sebelum pengerjaan dimulai.'],
                    ['q' => 'Apakah saya bisa request fitur di luar daftar paket?', 'a' => 'Bisa. Anda dapat memilih paket yang paling mendekati lalu menuliskan fitur tambahan pada formulir brief, atau langsung memilih opsi Request Penawaran Kustom.'],
                    ['q' => 'Apakah website sudah mobile-friendly dan ramah SEO?', 'a' => 'Ya. Seluruh website dibangun dengan pendekatan responsive design (nyaman di smartphone, tablet, dan desktop) serta struktur HTML semantik dan metadata SEO dasar.'],
                ],
                'seo_title' => 'Harga Jasa Pembuatan Website Profesional — Andrew.DevLog Studio',
                'seo_description' => 'Daftar harga transparan jasa pembuatan website: Landing Page, Company Profile, Website UMKM, hingga Web Custom & Sistem Bisnis dari Andrew.DevLog Studio.',
            ],

            'web-landing-page' => [
                'badge' => 'Conversion-Focused Landing Page',
                'lucide_icon' => 'rocket',
                'fa_icon' => 'fas fa-rocket',
                'card_summary' => 'Halaman promosi satu tujuan yang cepat, mobile-friendly, dan diarahkan untuk meningkatkan kontak WhatsApp maupun leads.',
                'hero_subtitle' => 'Dirancang khusus untuk kampanye iklan, peluncuran produk, atau profil jasa singkat agar pengunjung langsung memahami penawaran dan menghubungi Anda.',
                'explanation_title' => 'Pilih Landing Page Tanpa Panel atau Dengan Admin Panel',
                'explanation_body' => 'Kami menyediakan pilihan landing page sederhana yang langsung terima beres maupun versi panel admin Laravel jika Anda ingin mengelola konten dan menambah halaman secara mandiri.',
                'highlights' => [
                    ['icon' => 'zap', 'title' => 'Fokus Konversi & Cepat Dibuka', 'desc' => 'Struktur hero, keunggulan, portofolio/produk, dan tombol WhatsApp ditata agar pengunjung mudah mengambil aksi.'],
                    ['icon' => 'smartphone', 'title' => 'Optimal di Mobile', 'desc' => 'Tampilan diprioritaskan untuk pengunjung smartphone dari iklan media sosial maupun pencarian Google.'],
                    ['icon' => 'panel-top', 'title' => 'Opsi Admin Panel Mandiri', 'desc' => 'Tersedia pilihan dengan Admin Panel (Laravel) bila Anda ingin mengedit teks atau menambah halaman sendiri.'],
                    ['icon' => 'message-circle', 'title' => 'Integrasi Click-to-WhatsApp', 'desc' => 'Tombol CTA terhubung langsung ke nomor WhatsApp bisnis Anda dengan pesan pembuka otomatis.'],
                ],
                'addons' => [
                    ['name' => 'Penambahan Halaman Landing Page', 'desc' => 'Tambahan halaman promosi/layanan di luar kuota 1 halaman awal.', 'price' => $verifiedExtraPageFee ?: 'Hubungi untuk estimasi'],
                    ['name' => 'Integrasi Pixel & Google Analytics', 'desc' => 'Pemasangan Meta Pixel, Google Tag Manager, atau Google Analytics untuk pelacakan iklan.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Konfigurasi Domain & Email Bisnis', 'desc' => 'Setup DNS domain, SSL HTTPS, dan akun email profesional berdomain sendiri.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Status inklusi domain, hosting, dan garansi untuk setiap paket Landing Page akan dikonfirmasi ulang secara tertulis pada lembar penawaran resmi sebelum pembayaran.',
                    'Pengerjaan dimulai setelah materi teks, logo, dan referensi visual dari klien tersedia lengkap.',
                    'Penambahan halaman di luar kuota paket awal mengikuti tarif halaman tambahan yang tercantum pada spesifikasi paket.',
                ],
                'faqs' => [
                    ['q' => 'Apa bedanya Landing Page biasa dengan Landing Page Panel?', 'a' => 'Landing Page biasa cocok untuk halaman promosi tetap tanpa akses panel admin. Landing Page Panel menyertakan akses Admin Panel penuh (Laravel) dan dukungan pengelolaan halaman mandiri.'],
                    ['q' => 'Berapa lama pengerjaan Landing Page?', 'a' => 'Estimasi pengerjaan umumnya 7–14 hari kerja setelah seluruh materi konten diterima, menyesuaikan antrean dan kompleksitas revisi.'],
                ],
                'seo_title' => 'Harga Jasa Pembuatan Landing Page — Andrew.DevLog Studio',
                'seo_description' => 'Pilihan paket pembuatan Landing Page profesional dan Landing Page dengan Admin Panel untuk kampanye bisnis, produk, dan UMKM.',
            ],

            'web-company-profile' => [
                'badge' => 'Corporate & Brand Presence',
                'lucide_icon' => 'building-2',
                'fa_icon' => 'fas fa-building',
                'card_summary' => 'Website profil perusahaan profesional dengan pilihan statis Figma hingga dinamis ber-CMS dan role manager.',
                'hero_subtitle' => 'Bangun kredibilitas bisnis di mata klien dan mitra dengan website company profile yang bersih, terstruktur, dan mudah dikelola.',
                'explanation_title' => 'Pilihan Statis, Dinamis Template, atau Full Custom Figma',
                'explanation_body' => 'Sesuaikan investasi website perusahaan Anda dengan kebutuhan pembaruan konten dan tingkat eksklusivitas desain—dari website statis ringan hingga sistem CMS dinamis berdesain khusus di Figma.',
                'highlights' => [
                    ['icon' => 'pen-tool', 'title' => 'Desain UI/UX Kredibel', 'desc' => 'Tersedia opsi desain eksklusif dengan wireframing & prototype di Figma maupun semi-custom cepat berbasis template.'],
                    ['icon' => 'database', 'title' => 'CMS & User Role Manager', 'desc' => 'Paket dinamis dilengkapi panel CMS untuk memperbarui berita, layanan, dan portofolio tanpa menyentuh kode.'],
                    ['icon' => 'search', 'title' => 'Struktur Ramah SEO', 'desc' => 'Hierarki heading, metadata, sitemap, dan tampilan responsif disiapkan agar mudah ditemukan calon klien.'],
                    ['icon' => 'layers', 'title' => 'Skalabilitas Halaman', 'desc' => 'Mendukung penambahan halaman tambahan secara transparan seiring pertumbuhan divisi atau produk bisnis Anda.'],
                ],
                'addons' => [
                    ['name' => 'Penambahan Halaman Perusahaan', 'desc' => 'Halaman tambahan di luar kuota paket (mengikuti tipe paket statis/dinamis).', 'price' => $verifiedExtraPageFee ?: 'Hubungi untuk estimasi'],
                    ['name' => 'Multi-Bahasa (ID / EN)', 'desc' => 'Dukungan switching bahasa Indonesia dan Inggris untuk target klien internasional.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Setup Server, Hosting & SSL', 'desc' => 'Instalasi di shared hosting maupun VPS pilihan perusahaan Anda.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Paket Company Profile belum termasuk biaya domain dan hosting/VPS kecuali disepakati secara terpisah pada penawaran.',
                    'Garansi perbaikan bug teknis berlaku 1 bulan setelah serah terima (sesuai cakupan paket).',
                    'Fitur khusus di luar spesifikasi standar paket dihitung berdasarkan analisis kompleksitas.',
                ],
                'faqs' => [
                    ['q' => 'Kapan sebaiknya memilih Custom Dinamis (with Figma) dibanding with Template?', 'a' => 'Pilih with Template jika ingin peluncuran lebih cepat dengan struktur desain yang sudah teruji. Pilih with Figma jika perusahaan Anda membutuhkan identitas visual unik dengan tahap wireframing dan prototype sebelum tahap coding.'],
                    ['q' => 'Apakah paket Company Profile sudah termasuk integrasi Backend & Frontend?', 'a' => 'Ya, untuk paket Custom Dinamis (Template maupun Figma) sudah mencakup integrasi backend, frontend, CMS, dan manajemen role pengguna.'],
                ],
                'seo_title' => 'Harga Jasa Website Company Profile — Andrew.DevLog Studio',
                'seo_description' => 'Paket jasa pembuatan website Company Profile statis maupun dinamis dengan desain Figma, CMS, dan optimasi SEO dari Andrew.DevLog Studio.',
            ],

            'web-umkm' => [
                'badge' => 'Solusi Digital UMKM',
                'lucide_icon' => 'store',
                'fa_icon' => 'fas fa-store',
                'card_summary' => 'Website katalog produk dan profil usaha praktis bagi UMKM agar mudah ditemukan pelanggan dan menerima pesanan via WhatsApp.',
                'hero_subtitle' => 'Bantu usaha lokal tampil lebih terpercaya di pencarian online dengan katalog rapi, informasi kontak jelas, dan tombol pemesanan cepat.',
                'explanation_title' => 'Dirancang Praktis untuk Operasional UMKM',
                'explanation_body' => 'Paket Website UMKM dirancang agar pelaku usaha dapat segera memiliki etalase online profesional tanpa kerumitan teknis. Jika paket khusus belum tercantum, tim kami siap menyusun rekomendasi sesuai budget usaha Anda.',
                'highlights' => [
                    ['icon' => 'shopping-bag', 'title' => 'Katalog Produk & Layanan', 'desc' => 'Menampilkan daftar produk, foto, deskripsi, dan harga secara rapi dan mudah dibuka lewat HP.'],
                    ['icon' => 'message-square', 'title' => 'Order Cepat via WhatsApp', 'desc' => 'Pelanggan langsung terhubung ke WhatsApp toko dengan format nama produk otomatis.'],
                    ['icon' => 'map-pin', 'title' => 'Integrasi Google Maps & Sosmed', 'desc' => 'Memudahkan pelanggan menemukan lokasi toko fisik, jam buka, dan akun media sosial resmi.'],
                    ['icon' => 'wallet', 'title' => 'Fleksibel Sesuai Skala Usaha', 'desc' => 'Dapat dimulai dari 1 halaman katalog lalu dikembangkan bertahap sesuai pertumbuhan pesanan.'],
                ],
                'addons' => [
                    ['name' => 'Integrasi Payment Gateway / Ongkir', 'desc' => 'Otomatisasi pembayaran QRIS/VA dan perhitungan ongkos kirim.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Setup Domain & Hosting Usaha', 'desc' => 'Konfigurasi domain .com / .id dan hosting siap pakai.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Apabila paket Website UMKM belum memiliki daftar harga tetap di katalog, biaya akan dihitung secara transparan sesuai jumlah halaman dan fitur katalog yang dibutuhkan.',
                    'Klien menyiapkan foto produk, daftar harga, dan profil usaha agar proses pengerjaan lebih cepat.',
                ],
                'faqs' => [
                    ['q' => 'Berapa biaya pembuatan Website UMKM?', 'a' => 'Hubungi kami untuk konsultasi dan estimasi biaya, atau lihat opsi paket Landing Page dan Company Profile sebagai gambaran awal.'],
                ],
                'seo_title' => 'Harga Website UMKM — Andrew.DevLog Studio',
                'seo_description' => 'Layanan pembuatan website UMKM profesional dengan katalog produk, integrasi WhatsApp, dan tampilan mobile-friendly dari Andrew.DevLog Studio.',
            ],

            'web-custom' => [
                'badge' => 'Custom Web Applications',
                'lucide_icon' => 'cpu',
                'fa_icon' => 'fas fa-cogs',
                'card_summary' => 'Sistem informasi dan aplikasi web kustom: Inventory, Kursus Online (LMS), CRM Klien, Cuti & Lembur, hingga Penggajian.',
                'hero_subtitle' => 'Otomatisasikan proses operasional bisnis Anda dengan aplikasi web kustom yang dirancang mengikuti alur kerja tim secara presisi.',
                'explanation_title' => 'Sistem Web Bisnis Terstruktur dengan Garansi 3 Bulan',
                'explanation_body' => 'Setiap aplikasi web custom dikembangkan menggunakan stack modern (PHP/Laravel, JavaScript, Tailwind/Bootstrap) dengan pemisahan area admin & pengguna, pelaporan terstruktur, dan dukungan garansi teknis 3 bulan.',
                'highlights' => [
                    ['icon' => 'boxes', 'title' => 'Inventory & Operasional', 'desc' => 'Pencatatan barang masuk/keluar, kontrol stok real-time, status barang, dan riwayat laporan.'],
                    ['icon' => 'graduation-cap', 'title' => 'LMS / Kursus Online', 'desc' => 'Area member, daftar kelas, enroll peserta, manajemen instruktur, dan tracking progres belajar.'],
                    ['icon' => 'users', 'title' => 'CRM & Manajemen Klien', 'desc' => 'Kelola database klien, katalog produk/layanan, pipeline leads, hingga analitik status proyek.'],
                    ['icon' => 'calendar-clock', 'title' => 'HR, Cuti, Lembur & Payroll', 'desc' => 'Pengelolaan data karyawan, absensi, pengajuan cuti/lembur, hingga perhitungan gaji otomatis.'],
                ],
                'addons' => [
                    ['name' => 'Integrasi API Eksternal & Webhook', 'desc' => 'Koneksi ke ERP, WhatsApp API, payment gateway, atau layanan cloud pihak ketiga.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Export Laporan PDF / Excel & Dashboard Analitik', 'desc' => 'Laporan siap cetak dan visualisasi metrik bisnis khusus manajemen.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Setup VPS, Deployment & Dokumentasi Teknis', 'desc' => 'Konfigurasi server produksi, SSL, backup otomatis, dan panduan penggunaan admin.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Harga yang tercantum adalah estimasi awal (mulai dari) untuk modul standar masing-masing sistem. Penambahan modul khusus atau integrasi eksternal disepakati melalui analisis kebutuhan (SRS/brief).',
                    'Belum termasuk biaya server/hosting/VPS maupun layanan API berbayar pihak ketiga.',
                    'Garansi perbaikan bug teknis berlaku 3 bulan pasca serah terima sesuai ruang lingkup awal.',
                ],
                'faqs' => [
                    ['q' => 'Apakah modul sistem custom bisa disesuaikan dengan SOP perusahaan saya?', 'a' => 'Bisa. Seluruh paket Web Custom mendukung penyesuaian alur kerja, struktur tabel, hak akses role, dan format laporan sesuai SOP bisnis Anda.'],
                    ['q' => 'Apakah saya mendapatkan source code aplikasi custom?', 'a' => 'Ketentuan penyerahan source code dan repositori proyek disepakati secara tertulis pada tahap penawaran sebelum pengembangan dimulai.'],
                ],
                'seo_title' => 'Harga Website Custom & Sistem Bisnis — Andrew.DevLog Studio',
                'seo_description' => 'Jasa pembuatan aplikasi web custom: Inventory, Kursus Online, Client Management, Cuti & Lembur, Penggajian Karyawan, dan sistem bisnis sesuai request.',
            ],

            'redesign-website' => [
                'badge' => 'UI/UX & Website Modernization',
                'lucide_icon' => 'sparkles',
                'fa_icon' => 'fas fa-paint-brush',
                'card_summary' => 'Perbarui tampilan, pengalaman pengguna (UI/UX), responsivitas mobile, dan struktur navigasi website lama Anda agar kembali modern.',
                'hero_subtitle' => 'Tingkatkan kepercayaan pengunjung tanpa harus kehilangan identitas brand. Kami merancang ulang visual, navigasi, dan kenyamanan website Anda di semua perangkat.',
                'explanation_title' => 'Perbedaan Redesign Website vs Membangun dari Nol',
                'explanation_body' => 'Layanan Redesign berfokus pada pembaruan tampilan antarmuka (UI/UX), tata letak, keterbacaan, dan pengalaman mobile pada website yang sudah berjalan—sambil mempertahankan fungsi bisnis inti yang masih relevan. Jika sistem lama memerlukan arsitektur backend/database yang sama sekali baru, tim kami akan merekomendasikan pendekatan rebuild secara transparan saat audit awal.',
                'highlights' => [
                    ['icon' => 'palette', 'title' => 'Pembaruan Visual & UI/UX', 'desc' => 'Merapikan hierarki tipografi, konsistensi warna, dan komponen antarmuka agar tampil setara brand modern.'],
                    ['icon' => 'smartphone', 'title' => 'Optimalisasi Responsif & Navigasi', 'desc' => 'Memperbaiki layout berantakan di smartphone/tablet serta menyederhanakan alur menu dan CTA.'],
                    ['icon' => 'gauge', 'title' => 'Struktur SEO & Performa Frontend', 'desc' => 'Merapikan struktur HTML semantik, aset visual, dan kecepatan muat halaman sesuai cakupan paket.'],
                    ['icon' => 'shield', 'title' => 'Menjaga Fungsionalitas Eksisting', 'desc' => 'Integrasi backend dan konten penting yang sudah ada dipertahankan agar operasional tetap aman (khusus paket dinamis).'],
                ],
                'comparison_note' => [
                    'title' => 'Apa yang Termasuk vs Tidak Termasuk dalam Redesign?',
                    'included' => [
                        'Audit tampilan lama, perancangan ulang tata letak, tipografi, dan komponen UI/UX.',
                        'Optimasi tampilan responsif untuk desktop, tablet, dan smartphone.',
                        'Wireframing & prototype di Figma (pada paket Custom Statis & Custom Dinamis Figma).',
                        'Integrasi frontend ke CMS/backend yang berjalan (pada paket Custom Dinamis).',
                    ],
                    'excluded' => [
                        'Biaya sewa hosting, VPS, maupun perpanjangan domain.',
                        'Pembuatan modul backend/aplikasi baru di luar fungsionalitas website lama (dihitung sebagai add-on/custom feature).',
                        'Penulisan ulang seluruh konten copywriting atau pemotretan foto produk baru (kecuali disepakati terpisah).',
                    ],
                ],
                'addons' => [
                    ['name' => 'Redesign Halaman Tambahan', 'desc' => 'Perancangan ulang halaman di luar kuota paket awal.', 'price' => $verifiedExtraPageFee ?: 'Hubungi untuk estimasi'],
                    ['name' => 'Audit & Optimasi Performa Core Web Vitals', 'desc' => 'Kompresi aset, lazy loading, dan perapian skrip agar loading lebih ringan.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Migrasi & Penataan Struktur SEO URL', 'desc' => 'Pemetaan redirect 301 dan metadata agar peringkat pencarian lama tetap aman.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Sebelum pengerjaan redesign dimulai, kami memerlukan akses review ke website lama (URL, dan akses source code/CMS jika termasuk integrasi backend).',
                    'Harga belum termasuk hosting/VPS serta belum mencakup penambahan fitur backend baru di luar fungsi website sebelumnya.',
                    'Garansi perbaikan bug tampilan/teknis berlaku 1 bulan setelah serah terima hasil redesign.',
                ],
                'faqs' => [
                    ['q' => 'Apakah redesign akan menghapus data atau URL lama website saya?', 'a' => 'Tidak. Pada paket redesign dinamis, kami menjaga data utama serta membantu memetakan struktur halaman agar tautan penting website Anda tetap aman.'],
                    ['q' => 'Apa bedanya Redesign Statis dengan Redesign Dinamis?', 'a' => 'Redesign Statis (HTML + JS) berfokus pada perancangan ulang tampilan halaman tanpa CMS. Redesign Dinamis (Template atau Figma) mencakup perancangan ulang tampilan sekaligus integrasi dengan CMS, manajemen role, dan backend PHP/CI/Laravel/JS.'],
                    ['q' => 'Berapa lama proses redesign website?', 'a' => 'Estimasi pengerjaan bergantung pada jumlah halaman dan kondisi kode website lama, dan akan dikonfirmasi jelas setelah audit awal gratis.'],
                ],
                'seo_title' => 'Harga Jasa Redesign Website Profesional — Andrew.DevLog Studio',
                'seo_description' => 'Layanan redesign website untuk memperbarui tampilan UI/UX, responsivitas mobile, navigasi, dan performa website bisnis Anda secara terstruktur.',
            ],

            'perbaikan-website' => [
                'badge' => 'Troubleshooting & Bug Fixing',
                'lucide_icon' => 'wrench',
                'fa_icon' => 'fas fa-tools',
                'card_summary' => 'Diagnosis dan perbaikan error website HTML, PHP, CodeIgniter, Laravel, React, hingga JavaScript—termasuk blank page, HTTP 500, dan pemulihan insiden keamanan.',
                'hero_subtitle' => 'Website tidak bisa diakses, muncul layar putih, error 500, atau aset rusak? Kami lakukan diagnosis akar masalah secara sistematis sebelum eksekusi perbaikan.',
                'explanation_title' => '9 Kategori Kendala Website yang Kami Tangani',
                'explanation_body' => 'Kami tidak sekadar menyembunyikan pesan error. Setiap perbaikan diawali pemeriksaan log server, kode sumber, database, dan konfigurasi hosting untuk memastikan akar masalah terselesaikan dengan aman.',
                'repair_categories' => [
                    ['icon' => 'wifi-off', 'title' => 'Website Tidak Dapat Diakses', 'desc' => 'Kendala DNS, SSL/sambungan tidak aman, konfigurasi server, atau downtime mendadak.'],
                    ['icon' => 'square', 'title' => 'White Screen / Blank Page', 'desc' => 'Layar putih kosong akibat fatal error PHP, memori habis, atau kegagalan kompilasi view.'],
                    ['icon' => 'alert-octagon', 'title' => 'Error HTTP 401 / 404 / 500 / 503', 'desc' => 'Perbaikan routing rusak, izin akses salah, .htaccess bermasalah, dan Internal Server Error.'],
                    ['icon' => 'code-2', 'title' => 'Error PHP & Laravel / CI', 'desc' => 'Critical error, undefined variable/index, unexpected value, dependency, dan error handling.'],
                    ['icon' => 'braces', 'title' => 'Error JavaScript & React', 'desc' => 'Console error, komponen gagal render, interaksi tombol macet, dan konflik skrip frontend.'],
                    ['icon' => 'database', 'title' => 'Koneksi & Query Database', 'desc' => 'Kegagalan koneksi MySQL/SQL, query rusak, atau inkonsistensi konfigurasi environment.'],
                    ['icon' => 'image-off', 'title' => 'Gambar & Aset Tidak Tampil', 'desc' => 'Broken image, symlink storage rusak, path asset keliru, atau CSS/JS gagal dimuat.'],
                    ['icon' => 'layout', 'title' => 'Error Layout & Rendering', 'desc' => 'Tampilan berantakan, elemen terpotong, atau halaman gagal dirender di mobile/desktop.'],
                    ['icon' => 'shield-alert', 'title' => 'Pemulihan Insiden Keamanan', 'desc' => 'Audit dan pembersihan indikasi deface/malware serta penguatan celah pasca-insiden.'],
                ],
                'highlights' => [
                    ['icon' => 'search-check', 'title' => 'Diagnosis Awal Sebelum Eksekusi', 'desc' => 'Kami memeriksa gejala error dan log terlebih dahulu agar estimasi biaya serta ruang lingkup perbaikan akurat.'],
                    ['icon' => 'layers', 'title' => 'Dukungan Multi-Teknologi', 'desc' => 'Mendukung website statis HTML/CSS/JS serta aplikasi dinamis PHP, CodeIgniter, Laravel, React, dan JavaScript.'],
                    ['icon' => 'shield-check', 'title' => 'Garansi Perbaikan 1 Bulan', 'desc' => 'Garansi berlaku 1 bulan untuk kendala yang sama pada ruang lingkup perbaikan yang telah disepakati.'],
                    ['icon' => 'file-warning', 'title' => 'Transparan untuk Kasus Kompleks', 'desc' => 'Insiden berat (korupsi database parah atau hack menyeluruh tanpa backup) akan diberikan penawaran kustom setelah diagnosis.'],
                ],
                'addons' => [
                    ['name' => 'Audit Keamanan & Hardening Server', 'desc' => 'Pemeriksaan celah konfigurasi, permission file, dan pembaruan dependensi rentan.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Migrasi Hosting / Backup Penuh', 'desc' => 'Pemindahan file dan database ke server baru dengan verifikasi pasca-migrasi.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Upgrade Versi PHP / Framework', 'desc' => 'Penyesuaian kode agar kompatibel dengan versi PHP atau Laravel terbaru.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Kami tidak menjanjikan pemulihan 100% sebelum melakukan diagnosis awal terhadap kondisi kode, database, dan ketersediaan backup website Anda.',
                    'Klien wajib menyediakan akses yang dibutuhkan untuk diagnosis (misalnya panel hosting/cPanel, FTP/SSH, atau repositori kode) secara aman.',
                    'Harga paket perbaikan berlaku untuk cakupan kendala standar. Kasus dengan kerusakan kode masif, banyak modul terdampak, atau pemulihan malware kompleks akan diberikan estimasi kustom terlebih dahulu.',
                    'Garansi 1 bulan mencakup terulangnya bug yang sama pada bagian yang diperbaiki, bukan kerusakan baru akibat perubahan pihak ketiga.',
                ],
                'faqs' => [
                    ['q' => 'Apakah saya bisa konsultasi dulu sebelum membayar biaya perbaikan?', 'a' => 'Ya. Kirimkan URL website, tangkapan layar error, dan teknologi yang digunakan agar kami bisa melakukan pemeriksaan awal dan memastikan paket yang tepat.'],
                    ['q' => 'Apakah pemulihan website terkena hack selalu dijamin berhasil?', 'a' => 'Keberhasilan pemulihan sangat bergantung pada tingkat kerusakan file, database, dan ketersediaan backup bersih. Kami selalu melakukan diagnosis terlebih dahulu dan menjelaskan kondisi sebenarnya secara jujur sebelum pekerjaan disetujui.'],
                    ['q' => 'Berapa lama proses perbaikan website?', 'a' => 'Untuk kendala ringan–menengah umumnya dapat ditangani cepat setelah akses diterima, namun estimasi pasti baru dapat dikonfirmasi setelah tahap diagnosis awal selesai.'],
                ],
                'seo_title' => 'Harga Jasa Perbaikan Website Error & Bug — Andrew.DevLog Studio',
                'seo_description' => 'Jasa perbaikan website HTML, PHP, CodeIgniter, Laravel, React & JS: blank page, error 404/500/503, gambar rusak, hingga pemulihan insiden keamanan.',
            ],

            'maintenance-website' => [
                'badge' => 'Website Care & Reliability',
                'lucide_icon' => 'shield-check',
                'fa_icon' => 'fas fa-shield-alt',
                'card_summary' => 'Perawatan berkala website, monitoring hosting/VPS, backup rutin, perbaikan bug, update konten/produk, dan pembaruan keamanan.',
                'hero_subtitle' => 'Jaga website bisnis tetap online, aman, dan selalu terbarui tanpa harus merekrut tim IT penuh waktu.',
                'explanation_title' => 'Perawatan Berkala vs Perawatan Sekali Jalan',
                'explanation_body' => 'Paket Custom Newbie cocok bagi Anda yang membutuhkan perawatan berkala ringan atau sekali periode, sedangkan paket Basic dan Advanced dirancang sebagai kontrak perawatan berkelanjutan (kontrak minimum 1 tahun dengan opsi pembayaran bulanan) untuk bisnis aktif dengan update konten & produk rutin.',
                'highlights' => [
                    ['icon' => 'activity', 'title' => 'Monitoring & Pengecekan Server', 'desc' => 'Pemantauan ketersediaan website, kondisi hosting/VPS, dan deteksi dini kendala teknis.'],
                    ['icon' => 'hard-drive-download', 'title' => 'Backup Rutin & Keamanan', 'desc' => 'Backup data berkala (per bulan), pembaruan keamanan, perbaikan bug, dan penanganan insiden.'],
                    ['icon' => 'file-edit', 'title' => 'Update Konten, Produk & Aset', 'desc' => 'Pembaruan teks, gambar, katalog produk, hingga desain banner sesuai kuota paket yang dipilih.'],
                    ['icon' => 'clock', 'title' => 'Jam Layanan Operasional Jelas', 'desc' => 'Pemrosesan permintaan update rutin dilakukan pada jam operasional (Senin–Jumat, 10.00–16.00 WIB).'],
                ],
                'comparison_note' => [
                    'title' => 'Kejelasan Operasional Kontrak & Arti "Unlimited"',
                    'included' => [
                        'Perawatan Satu Periode (Custom Newbie): Cocok untuk perawatan dasar, backup bulanan, update konten terbatas (2x), dan maks 10 produk.',
                        'Kontrak Maintenance Berkala (Basic & Advanced): Minimum kontrak 1 tahun dengan opsi pembayaran bulanan untuk perawatan berkelanjutan.',
                        'Definisi Operasional "Unlimited" pada paket Advanced: Permintaan update konten/produk/halaman/aset diproses tanpa batas jumlah tiket bulanan mengikuti sistem antrean wajar (fair-use) satu per satu pada jam kerja Senin–Jumat 10.00–16.00 WIB.',
                    ],
                    'excluded' => [
                        'Bukan pengembangan fitur sistem/aplikasi baru berskala besar atau rebuild total dari nol (akan diestimasi terpisah).',
                        'Biaya perpanjangan sewa domain, hosting, VPS, atau lisensi plugin berbayar pihak ketiga tetap menjadi tanggungan pemilik website.',
                        'Respons darurat di luar jam kerja pada paket Advanced khusus untuk insiden kritis (website down/error fatal) dan bukan untuk permintaan revisi desain rutin; detail SLA darurat disepakati dalam kontrak.',
                    ],
                ],
                'addons' => [
                    ['name' => 'Penambahan Kuota Backup Mingguan / Harian', 'desc' => 'Frekuensi backup lebih rapat untuk website transaksi tinggi.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Artikel SEO Tambahan', 'desc' => 'Penulisan dan publikasi artikel informatif ramah SEO di luar kuota paket.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Pengembangan Fitur / Modul Baru', 'desc' => 'Penambahan fitur fungsional di luar cakupan maintenance rutin.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Permintaan update konten, produk, gambar, maupun desain aset diproses sesuai urutan antrean pada jam kerja operasional (Senin–Jumat, 10.00–16.00 WIB).',
                    'Istilah "Unlimited" pada paket Advanced berarti tidak ada batasan jumlah kuota permintaan rutin selama dikerjakan secara berurutan (fair-use) dalam jam operasional, bukan pengerjaan massal serentak tanpa batas waktu.',
                    'Paket Basic dan Advanced memiliki ketentuan minimum kontrak 1 tahun dengan kemudahan pembayaran bulanan.',
                    'Penanganan prioritas urgent berlaku khusus untuk kendala kritis (seperti website tidak dapat diakses) sesuai ketentuan SLA yang disepakati saat aktivasi kontrak.',
                ],
                'faqs' => [
                    ['q' => 'Apa perbedaan perawatan sekali jalan dengan kontrak maintenance bulanan?', 'a' => 'Perawatan dasar (Custom Newbie) cocok untuk kebutuhan ringan per periode tanpa komitmen tahunan. Kontrak maintenance (Basic & Advanced) ditujukan bagi bisnis yang membutuhkan monitoring berkelanjutan, kuota update rutin, serta opsi pembayaran bulanan (minimum kontrak 1 tahun).'],
                    ['q' => 'Apa maksud "Unlimited Update" pada paket Advanced?', 'a' => 'Artinya Anda bebas mengajukan pembaruan konten, produk, gambar, maupun halaman tanpa hitungan kuota ketat; setiap permintaan akan dikerjakan secara berurutan (fair-use) pada jam kerja Senin–Jumat pukul 10.00–16.00 WIB.'],
                    ['q' => 'Apakah layanan maintenance tersedia 24/7?', 'a' => 'Update konten dan perawatan rutin dikerjakan pada jam operasional Senin–Jumat 10.00–16.00 WIB. Untuk paket Advanced, jalur eskalasi darurat disediakan khusus untuk kendala kritis sesuai kesepakatan SLA kontrak—bukan dukungan chat non-stop untuk revisi rutin.'],
                ],
                'seo_title' => 'Harga Jasa Maintenance Website Berkala — Andrew.DevLog Studio',
                'seo_description' => 'Paket maintenance website profesional: monitoring hosting/VPS, backup bulanan, perbaikan bug, update keamanan, serta update konten & produk rutin.',
            ],

            'jasa-skripsimakalah' => [
                'badge' => 'Pendampingan & Bimbingan Teknis Akademik',
                'lucide_icon' => 'graduation-cap',
                'fa_icon' => 'fas fa-graduation-cap',
                'card_summary' => 'Pendampingan etis pemrograman, konsultasi kode, debugging, penjelasan teknis proyek, serta review tata letak dan proofreading dokumen akademik.',
                'hero_subtitle' => 'Layanan konsultasi, bimbingan coding, debugging, dan peninjauan dokumen teknis secara transparan agar Anda benar-benar memahami proyek dan siap menghadapi sidang.',
                'explanation_title' => 'Ruang Lingkup Pendampingan Akademik yang Etis & Transparan',
                'explanation_body' => 'Andrew.DevLog Studio berkomitmen mendukung proses belajar mahasiswa secara etis. Fokus layanan kami adalah bimbingan teknis, pemahaman arsitektur program, penyelesaian bug, dan kerapian format dokumen—sehingga Anda menguasai penuh karya Anda sendiri.',
                'highlights' => [
                    ['icon' => 'book-open-check', 'title' => 'Bimbingan & Tutoring Pemrograman', 'desc' => 'Sesi belajar terarah memahami Laravel, PHP, Flutter, JavaScript, basis data, dan alur kerja proyek Anda.'],
                    ['icon' => 'bug', 'title' => 'Konsultasi Kode & Debugging', 'desc' => 'Membantu melacak akar error, memperbaiki bug aplikasi, dan merapikan struktur kode proyek.'],
                    ['icon' => 'presentation', 'title' => 'Penjelasan Teknis & Persiapan Demo', 'desc' => 'Penjelasan alur kode, diagram database, dan simulasi tanya-jawab teknis agar percaya diri saat presentasi.'],
                    ['icon' => 'file-check-2', 'title' => 'Review Formatting & Proofreading', 'desc' => 'Pemeriksaan konsistensi tata letak, penomoran, ejaan bahasa Indonesia, dan kerapian penyajian dokumen.'],
                ],
                'comparison_note' => [
                    'title' => 'Komitmen Integritas Akademik',
                    'included' => [
                        'Bimbingan pemrograman, konsultasi arsitektur aplikasi, dan bantuan debugging kode.',
                        'Penjelasan cara kerja kode baris demi baris dan pendampingan persiapan demo sistem.',
                        'Review struktur penyajian, perapian formatting dokumen, dan proofreading ejaan/tata bahasa.',
                    ],
                    'excluded' => [
                        'Kami tidak melayani pemalsuan data penelitian, fabrikasi hasil uji, atau pembuatan referensi fiktif.',
                        'Kami tidak menawarkan praktik ghostwriting atau pelanggaran integritas akademik institusi Anda.',
                    ],
                ],
                'addons' => [
                    ['name' => 'Sesi Penjelasan Kode & Simulasi Presentasi', 'desc' => 'Sesi tanya-jawab intensif untuk memahami alur sistem sebelum seminar atau sidang.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Bantuan Deployment Demo Online', 'desc' => 'Setup hosting/demo sementara agar aplikasi proyek mudah diakses penguji.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Review & Proofreading Dokumen Teknis', 'desc' => 'Pengecekan konsistensi format bab, tabel, gambar, dan tata bahasa.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Biaya pendampingan dan konsultasi bersifat fleksibel menyesuaikan tingkat kompleksitas materi, teknologi, dan durasi bimbingan. Hubungi kami untuk konsultasi dan estimasi biaya.',
                    'Seluruh layanan bersifat edukatif, pendampingan teknis, debugging, dan peninjauan dokumen—tanggung jawab keaslian karya akademik tetap berada pada mahasiswa.',
                    'Jadwal sesi konsultasi atau review disepakati bersama sebelum pengerjaan dimulai.',
                ],
                'faqs' => [
                    ['q' => 'Berapa biaya layanan pendampingan proyek atau bimbingan coding?', 'a' => 'Karena setiap topik dan tingkat kendala berbeda, belum ada tarif baku di halaman ini. Hubungi kami untuk konsultasi dan estimasi biaya yang transparan sesuai kebutuhan Anda.'],
                    ['q' => 'Apakah saya akan dijelaskan cara kerja kodenya?', 'a' => 'Ya, justru itu tujuan utama layanan pendampingan kami—membantu Anda memahami struktur kode, database, dan perbaikan bug agar siap mempresentasikannya secara mandiri.'],
                    ['q' => 'Apakah melayani pembuatan data penelitian palsu atau joki penulisan penuh?', 'a' => 'Tidak. Kami hanya menyediakan bimbingan pemrograman, konsultasi teknis, bantuan debugging, pendampingan proyek, serta review formatting dan proofreading dokumen secara etis.'],
                ],
                'seo_title' => 'Pendampingan Proyek, Bimbingan Coding & Review Dokumen — Andrew.DevLog Studio',
                'seo_description' => 'Layanan bimbingan pemrograman, konsultasi debugging kode, penjelasan teknis proyek, dan review formatting dokumen akademik secara etis di Andrew.DevLog Studio.',
            ],

            'general' => [
                'badge' => 'Layanan Digital Profesional',
                'lucide_icon' => 'layers',
                'fa_icon' => 'fas fa-layer-group',
                'card_summary' => 'Pilihan paket layanan digital terstruktur dengan rincian fitur, ruang lingkup, dan estimasi transparan.',
                'hero_subtitle' => 'Solusi pengembangan digital terstruktur dengan rincian fitur dan harga transparan sesuai kebutuhan proyek Anda.',
                'explanation_title' => 'Pendekatan Terstruktur untuk Hasil Optimal',
                'explanation_body' => 'Setiap layanan dijalankan melalui tahap konsultasi kebutuhan, pemetaan spesifikasi, eksekusi terukur, dan serah terima yang terdokumentasi.',
                'highlights' => [
                    ['icon' => 'check-circle-2', 'title' => 'Ruang Lingkup Jelas', 'desc' => 'Setiap fitur yang termasuk dan tidak termasuk disampaikan secara terbuka di awal.'],
                    ['icon' => 'smartphone', 'title' => 'Responsif & Modern', 'desc' => 'Standar desain bersih yang optimal di perangkat desktop maupun mobile.'],
                    ['icon' => 'message-square', 'title' => 'Komunikasi Transparan', 'desc' => 'Update progres berkala melalui WhatsApp atau kanal komunikasi yang disepakati.'],
                    ['icon' => 'shield-check', 'title' => 'Dukungan Pasca Serah Terima', 'desc' => 'Pendampingan awal dan garansi perbaikan bug sesuai ketentuan paket.'],
                ],
                'addons' => [
                    ['name' => 'Penambahan Fitur Khusus', 'desc' => 'Penyesuaian modul tambahan di luar cakupan standar paket.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Integrasi API / WhatsApp / Payment', 'desc' => 'Koneksi dengan layanan pihak ketiga sesuai kebutuhan bisnis.', 'price' => 'Hubungi untuk estimasi'],
                    ['name' => 'Setup Hosting, Domain & Deployment', 'desc' => 'Bantuan instalasi server produksi dan konfigurasi SSL.', 'price' => 'Hubungi untuk estimasi'],
                ],
                'terms' => [
                    'Harga yang tertera merupakan estimasi awal sesuai ruang lingkup paket; kebutuhan khusus akan dihitung terpisah setelah konsultasi.',
                    'Estimasi waktu pengerjaan dan ketentuan garansi dikonfirmasi secara tertulis sebelum proyek dimulai.',
                ],
                'faqs' => [
                    ['q' => 'Bagaimana cara memesan layanan ini?', 'a' => 'Klik tombol "Pesan Sekarang" pada paket yang diinginkan untuk mengisi ringkasan kebutuhan proyek, lalu lanjutkan konsultasi melalui WhatsApp resmi atau form penawaran.'],
                    ['q' => 'Apakah bisa menyesuaikan fitur di luar daftar paket?', 'a' => 'Tentu, Anda dapat mencantumkan kebutuhan tambahan pada formulir brief agar kami menyusun penawaran yang sesuai.'],
                ],
                'seo_title' => $category->display_name . ' — Harga Layanan Andrew.DevLog Studio',
                'seo_description' => $category->description ?: 'Daftar paket harga dan rincian layanan ' . $category->display_name . ' dari Andrew.DevLog Studio.',
            ],
        ];

        $profile = $profiles[$key] ?? $profiles['general'];

        // Allow admin-managed DB overrides for add-ons, FAQs, terms, and SEO when configured
        if (is_array($category->addons) && count($category->addons) > 0) {
            $profile['addons'] = $category->addons;
        }
        if (is_array($category->faqs) && count($category->faqs) > 0) {
            $profile['faqs'] = $category->faqs;
        }
        if (is_array($category->terms) && count($category->terms) > 0) {
            $profile['terms'] = $category->terms;
        }
        if (!empty($category->seo_title)) {
            $profile['seo_title'] = $category->seo_title;
        }
        if (!empty($category->seo_description)) {
            $profile['seo_description'] = $category->seo_description;
        }

        return $profile;
    }

    /**
     * Verified FAQs for the main /harga page (strictly honest, zero fabricated policies).
     *
     * @return array<int, array{q: string, a: string}>
     */
    public function getMainPricingFaqs(): array
    {
        return [
            [
                'q' => 'Apakah harga sudah termasuk domain dan hosting?',
                'a' => 'Pada sebagian besar paket website custom, company profile, dan redesign, harga belum termasuk domain maupun hosting/VPS agar kepemilikan server sepenuhnya berada di tangan Anda. Rincian inklusi domain/hosting tiap paket selalu tercantum di detail paket dan dikonfirmasi tertulis sebelum pengerjaan dimulai.',
            ],
            [
                'q' => 'Apakah bisa request fitur khusus di luar paket yang tersedia?',
                'a' => 'Bisa. Anda dapat memilih paket yang paling mendekati lalu menambahkan catatan fitur khusus pada formulir brief, atau menggunakan tombol "Minta Penawaran" agar tim kami menyusun estimasi sesuai ruang lingkup proyek Anda.',
            ],
            [
                'q' => 'Bagaimana sistem pembayaran yang berlaku?',
                'a' => 'Skema pembayaran (seperti uang muka / termin bertahap untuk proyek website custom, atau pembayaran bulanan pada kontrak maintenance tertentu) disepakati secara transparan bersama admin pada tahap penawaran sebelum pengerjaan dimulai.',
            ],
            [
                'q' => 'Berapa lama estimasi pengerjaan proyek?',
                'a' => 'Estimasi pengerjaan bergantung pada jenis layanan dan kelengkapan materi dari klien (misalnya Landing Page umumnya 7–14 hari kerja, sedangkan sistem custom menyesuaikan jumlah modul). Jadwal pasti akan kami sampaikan setelah analisis kebutuhan.',
            ],
            [
                'q' => 'Apakah tersedia revisi selama proses pengerjaan?',
                'a' => 'Ya. Setiap proyek mencakup tahap review dan revisi sesuai kesepakatan ruang lingkup paket agar hasil akhir sesuai ekspektasi. Jumlah dan batas revisi akan dijelaskan jelas sebelum proyek dimulai.',
            ],
            [
                'q' => 'Apakah source code diberikan setelah proyek selesai?',
                'a' => 'Ketentuan penyerahan source code, akses repositori, serta dokumentasi akses admin disesuaikan dengan jenis paket yang dipilih dan dikonfirmasi tertulis dalam kesepakatan penawaran.',
            ],
            [
                'q' => 'Apakah ada garansi setelah serah terima?',
                'a' => 'Ya, paket pembuatan website, redesign, dan perbaikan menyediakan garansi teknis perbaikan bug (umumnya 1 hingga 3 bulan sesuai paket yang tertera pada spesifikasi masing-masing). Garansi tidak mencakup penambahan fitur baru atau kerusakan akibat modifikasi pihak lain.',
            ],
            [
                'q' => 'Bagaimana cara memulai proyek di Andrew.DevLog Studio?',
                'a' => 'Pilih kategori dan paket yang sesuai lalu klik "Pesan Sekarang" untuk mengisi ringkasan kebutuhan, atau klik "Konsultasi Gratis" untuk berdiskusi langsung via WhatsApp maupun formulir penawaran. Tim kami akan merespons dengan analisis dan rekomendasi paket terbaik.',
            ],
        ];
    }

    /**
     * Audit existing Price records for data quality issues (used in Admin Panel hygiene alert).
     *
     * @return array<int, array{price_id: int, name: string, issue: string}>
     */
    public function auditPriceIssues(Collection $prices): array
    {
        $issues = [];
        foreach ($prices as $price) {
            $rawFeatures = is_array($price->features) ? $price->features : [];
            $hasDashOnly = collect($rawFeatures)->contains(fn ($f) => preg_match('/^[-–—\s]+$/', trim((string) $f)));
            if ($hasDashOnly) {
                $issues[] = [
                    'price_id' => $price->id,
                    'name' => $price->display_name,
                    'issue' => 'Memiliki baris fitur kosong/tanda strip ("-"). Tampilan publik otomatis menyembunyikannya, namun sebaiknya dirapikan.',
                ];
            }

            $allLower = strtolower(implode(' | ', $rawFeatures));
            if (str_contains($allLower, 'belum termasuk harga domain') && str_contains($allLower, 'gratis domain')) {
                $issues[] = [
                    'price_id' => $price->id,
                    'name' => $price->display_name,
                    'issue' => 'Konflik fitur domain: mencantumkan "Belum termasuk harga Domain" sekaligus "Gratis Domain". Mohon konfirmasi & perbarui.',
                ];
            }

            if (is_null($price->service_category_id)) {
                $issues[] = [
                    'price_id' => $price->id,
                    'name' => $price->display_name,
                    'issue' => 'Belum terhubung ke kategori layanan (service_category_id kosong).',
                ];
            }
        }

        return $issues;
    }

    private function cleanFeatureLine(string $line): string
    {
        $trimmed = trim($line);
        if ($trimmed === '' || preg_match('/^[-–—•*\s]+$/u', $trimmed)) {
            return '';
        }

        return $this->cleanCopy($trimmed);
    }

    private function cleanCopy(string $text): string
    {
        $replacements = [
            '/\bwebiste\b/i' => 'Website',
            '/\bCek Cekarang\b/i' => 'Cek Sekarang',
            '/\blandingpage\b/i' => 'Landing Page',
            '/\bDesign UIUX\b/i' => 'Desain UI/UX',
            '/\bTidak Bisa di Akses\b/i' => 'Tidak Bisa Diakses',
            '/\bClick to Whatsapp\b/i' => 'Click to WhatsApp',
            '/\b1,5jt\b/i' => 'Rp 1.500.000',
            '/\bkalo\b/i' => 'jika',
        ];

        $out = trim($text);
        foreach ($replacements as $pattern => $replacement) {
            $out = (string) preg_replace($pattern, $replacement, $out);
        }

        return $out;
    }

    private function isExclusionLine(string $line): bool
    {
        return (bool) preg_match(
            '/^(?:belum termasuk|tanpa\s+|tidak dapat\s+|tidak bisa\s+|harga belum termasuk)/i',
            trim($line)
        );
    }

    private function isStaleSeederSubtitle(string $subtitle, string $displayName): bool
    {
        $sub = strtolower(trim($subtitle));
        $name = strtolower(trim($displayName));

        return $sub === 'full scale digital solutions' && str_contains($name, 'landing');
    }

    private function hasContradictoryDomainClause(array $inclusions, array $exclusions): bool
    {
        $inc = strtolower(implode(' | ', $inclusions));
        $exc = strtolower(implode(' | ', $exclusions));

        return str_contains($inc, 'gratis domain') && str_contains($exc, 'belum termasuk harga domain');
    }
}
