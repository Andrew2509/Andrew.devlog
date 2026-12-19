<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Support\Collection;

class PortfolioCatalogService
{
    /**
     * Known studio technologies with consistent naming, visual styling, and Lucide icon mapping.
     */
    private const TECH_META = [
        'laravel' => ['label' => 'Laravel', 'icon' => 'flame', 'tone' => 'bg-rose-50 text-rose-700 border-rose-200'],
        'php' => ['label' => 'PHP', 'icon' => 'code-2', 'tone' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
        'flutter' => ['label' => 'Flutter', 'icon' => 'smartphone', 'tone' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'dart' => ['label' => 'Dart', 'icon' => 'cpu', 'tone' => 'bg-cyan-50 text-cyan-700 border-cyan-200'],
        'mysql' => ['label' => 'MySQL', 'icon' => 'database', 'tone' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'postgresql' => ['label' => 'PostgreSQL', 'icon' => 'database', 'tone' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'sqlite' => ['label' => 'SQLite', 'icon' => 'database', 'tone' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'javascript' => ['label' => 'JavaScript', 'icon' => 'braces', 'tone' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'typescript' => ['label' => 'TypeScript', 'icon' => 'braces', 'tone' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'html' => ['label' => 'HTML', 'icon' => 'file-code', 'tone' => 'bg-orange-50 text-orange-700 border-orange-200'],
        'css' => ['label' => 'CSS', 'icon' => 'palette', 'tone' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'tailwind css' => ['label' => 'Tailwind CSS', 'icon' => 'wind', 'tone' => 'bg-cyan-50 text-cyan-700 border-cyan-200'],
        'tailwind' => ['label' => 'Tailwind CSS', 'icon' => 'wind', 'tone' => 'bg-cyan-50 text-cyan-700 border-cyan-200'],
        'alpine.js' => ['label' => 'Alpine.js', 'icon' => 'sparkles', 'tone' => 'bg-teal-50 text-teal-700 border-teal-200'],
        'react' => ['label' => 'React', 'icon' => 'atom', 'tone' => 'bg-sky-50 text-sky-700 border-sky-200'],
        'vue.js' => ['label' => 'Vue.js', 'icon' => 'layers', 'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'next.js' => ['label' => 'Next.js', 'icon' => 'globe', 'tone' => 'bg-slate-100 text-slate-800 border-slate-200'],
        'node.js' => ['label' => 'Node.js', 'icon' => 'server', 'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'rest api' => ['label' => 'REST API', 'icon' => 'webhook', 'tone' => 'bg-violet-50 text-violet-700 border-violet-200'],
        'api' => ['label' => 'REST API', 'icon' => 'webhook', 'tone' => 'bg-violet-50 text-violet-700 border-violet-200'],
        'figma' => ['label' => 'Figma', 'icon' => 'figma', 'tone' => 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200'],
        'firebase' => ['label' => 'Firebase', 'icon' => 'zap', 'tone' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'android' => ['label' => 'Android', 'icon' => 'smartphone', 'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'ios' => ['label' => 'iOS', 'icon' => 'smartphone', 'tone' => 'bg-slate-100 text-slate-800 border-slate-200'],
        'vite' => ['label' => 'Vite', 'icon' => 'zap', 'tone' => 'bg-purple-50 text-purple-700 border-purple-200'],
        'bootstrap' => ['label' => 'Bootstrap', 'icon' => 'layout-grid', 'tone' => 'bg-violet-50 text-violet-700 border-violet-200'],
    ];

    public function getPublishedProjects(): Collection
    {
        return Portfolio::published()->ordered()->get();
    }

    /**
     * Compute real portfolio metrics strictly from published database records.
     */
    public function computeStats(Collection $published): array
    {
        $total = $published->count();
        $countsByCategory = $published
            ->groupBy(fn (Portfolio $p) => $p->normalized_category)
            ->map(fn (Collection $group) => $group->count())
            ->all();

        $web = $countsByCategory['Web Development'] ?? 0;
        $mobile = $countsByCategory['Mobile Application'] ?? 0;
        $uiux = $countsByCategory['UI/UX Design'] ?? 0;
        $api = $countsByCategory['API & Integration'] ?? 0;
        $systems = $countsByCategory['Dashboard & Business Systems'] ?? 0;
        $liveOrPrototype = $published->filter(fn (Portfolio $p) => $p->resolved_link || $p->resolved_figma_url)->count();

        $cards = [
            [
                'label' => 'Total Proyek Terpublikasi',
                'value' => $total,
                'icon' => 'folder-kanban',
                'hint' => 'Karya terverifikasi',
            ],
            [
                'label' => 'Web Development',
                'value' => $web,
                'icon' => 'globe',
                'hint' => 'Portal & web app',
            ],
            [
                'label' => 'Aplikasi Mobile',
                'value' => $mobile,
                'icon' => 'smartphone',
                'hint' => 'Android & iOS',
            ],
        ];

        if ($api > 0) {
            $cards[] = [
                'label' => 'API & Integrasi',
                'value' => $api,
                'icon' => 'webhook',
                'hint' => 'Layanan & konektor',
            ];
        } elseif ($uiux > 0) {
            $cards[] = [
                'label' => 'UI/UX Design',
                'value' => $uiux,
                'icon' => 'figma',
                'hint' => 'Desain & prototipe',
            ];
        } elseif ($systems > 0) {
            $cards[] = [
                'label' => 'Sistem Bisnis',
                'value' => $systems,
                'icon' => 'layout-dashboard',
                'hint' => 'Dashboard & ERP',
            ];
        } else {
            $cards[] = [
                'label' => 'Live & Prototipe',
                'value' => $liveOrPrototype,
                'icon' => 'external-link',
                'hint' => 'Tautan dapat diakses',
            ];
        }

        return [
            'total' => $total,
            'web' => $web,
            'mobile' => $mobile,
            'uiux' => $uiux,
            'api' => $api,
            'systems' => $systems,
            'live_or_prototype' => $liveOrPrototype,
            'cards' => $cards,
        ];
    }

    /**
     * Return filter tabs supported by actual published projects without duplicate variants.
     */
    public function getAvailableFilterCategories(Collection $published): array
    {
        $counts = $published
            ->groupBy(fn (Portfolio $p) => $p->normalized_category)
            ->map(fn (Collection $group) => $group->count());

        $filters = [
            [
                'label' => 'Semua Proyek',
                'value' => 'all',
                'count' => $published->count(),
            ],
        ];

        $handled = [];
        foreach (Portfolio::STANDARD_CATEGORIES as $standard) {
            $count = (int) ($counts->get($standard) ?? 0);
            if ($count > 0) {
                $filters[] = [
                    'label' => $standard,
                    'value' => $standard,
                    'count' => $count,
                ];
                $handled[] = $standard;
            }
        }

        foreach ($counts as $category => $count) {
            if (!in_array($category, $handled, true) && $count > 0) {
                $filters[] = [
                    'label' => $category,
                    'value' => $category,
                    'count' => (int) $count,
                ];
            }
        }

        return $filters;
    }

    /**
     * Select the strongest verified project for the Featured Project section.
     */
    public function resolveFeaturedProject(Collection $published): ?Portfolio
    {
        if ($published->isEmpty()) {
            return null;
        }

        $featured = $published->filter(fn (Portfolio $p) => (bool) $p->is_featured);
        $pool = $featured->isNotEmpty() ? $featured : $published;

        return $pool->sortByDesc(function (Portfolio $p) {
            $score = 0;
            if ($p->is_featured) {
                $score += 30;
            }
            if ($p->image_url) {
                $score += 25;
            }
            if ($p->resolved_link) {
                $score += 20;
            }
            if ($p->project_status === 'live') {
                $score += 15;
            }
            if (is_array($p->main_features) && count($p->main_features) > 0) {
                $score += 10;
            }
            if (is_array($p->technologies) && count($p->technologies) > 0) {
                $score += 5;
            }

            return $score;
        })->first();
    }

    public function getRelatedProjects(Portfolio $project, int $limit = 3): Collection
    {
        $others = Portfolio::published()
            ->where('id', '!=', $project->id)
            ->ordered()
            ->get();

        $sameCategory = $others->filter(fn (Portfolio $p) => $p->normalized_category === $project->normalized_category);
        $different = $others->reject(fn (Portfolio $p) => $p->normalized_category === $project->normalized_category);

        return $sameCategory->concat($different)->take($limit)->values();
    }

    public function presentProject(Portfolio $project): array
    {
        $technologies = $this->formatTechnologies($project->technologies ?? []);
        $techNames = array_map(static fn (array $t) => $t['label'], $technologies);

        $coverUrl = $project->image_url;
        $extraGallery = $project->gallery_items;

        $fullGallery = [];
        if ($coverUrl) {
            $fullGallery[] = [
                'url' => $coverUrl,
                'caption' => $project->title . ' — Tampilan Utama',
                'device' => $project->normalized_category === 'Mobile Application' ? 'mobile' : 'desktop',
                'device_label' => $project->normalized_category === 'Mobile Application' ? 'Mobile' : 'Desktop',
                'alt' => 'Tampilan utama proyek ' . $project->title,
                'is_cover' => true,
            ];
        }

        foreach ($extraGallery as $item) {
            if ($coverUrl && $item['url'] === $coverUrl) {
                continue;
            }
            $item['is_cover'] = false;
            $fullGallery[] = $item;
        }

        $mainFeatures = array_values(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            is_array($project->main_features) ? $project->main_features : []
        )));

        $processSteps = [];
        foreach (is_array($project->development_process) ? $project->development_process : [] as $idx => $step) {
            if (is_string($step) && trim($step) !== '') {
                $processSteps[] = [
                    'step' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'title' => trim($step),
                    'desc' => '',
                ];
            } elseif (is_array($step)) {
                $title = trim((string) ($step['title'] ?? ''));
                $desc = trim((string) ($step['desc'] ?? $step['description'] ?? ''));
                if ($title !== '' || $desc !== '') {
                    $processSteps[] = [
                        'step' => trim((string) ($step['step'] ?? str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT))),
                        'title' => $title ?: ('Tahap ' . ($idx + 1)),
                        'desc' => $desc,
                    ];
                }
            }
        }

        $waMessage = "Halo Andrew.DevLog Studio, saya tertarik membuat proyek serupa \"{$project->title}\" ({$project->normalized_category}). Bisa diskusi kebutuhan dan estimasinya?";

        return [
            'id' => $project->id,
            'title' => $project->title,
            'slug' => $project->slug,
            'detail_url' => route('portfolio.show', $project->slug),
            'category' => $project->normalized_category,
            'raw_category' => $project->category,
            'summary' => $project->summary,
            'description' => trim((string) $project->description),
            'image_url' => $coverUrl,
            'has_image' => $coverUrl !== null,
            'live_url' => $project->resolved_link,
            'figma_url' => $project->resolved_figma_url,
            'completion_date' => trim((string) ($project->completion_date ?? '')) ?: null,
            'status' => $project->status_meta,
            'is_featured' => (bool) $project->is_featured,
            'is_published' => $project->is_published === null ? true : (bool) $project->is_published,
            'technologies' => $technologies,
            'technology_names' => $techNames,
            'search_index' => mb_strtolower(implode(' ', array_filter([
                $project->title,
                $project->normalized_category,
                $project->category,
                implode(' ', $techNames),
                $project->summary,
            ]))),
            'problem_description' => trim((string) ($project->problem_description ?? '')) ?: null,
            'objectives' => trim((string) ($project->objectives ?? '')) ?: null,
            'solution_description' => trim((string) ($project->solution_description ?? '')) ?: null,
            'main_features' => $mainFeatures,
            'development_process' => $processSteps,
            'contribution' => trim((string) ($project->contribution ?? '')) ?: null,
            'gallery' => $fullGallery,
            'extra_gallery' => $extraGallery,
            'seo_title' => trim((string) ($project->seo_title ?? '')) ?: ($project->title . ' — Portofolio ' . (setting('site_name') ?: 'Andrew.DevLog Studio')),
            'seo_description' => trim((string) ($project->seo_description ?? '')) ?: $project->summary,
            'needs_review_note' => trim((string) ($project->needs_review_note ?? '')) ?: null,
            'whatsapp_url' => whatsapp_url($waMessage),
            'order_url' => route('pesan', ['package' => 'Proyek Serupa: ' . $project->title]),
        ];
    }

    public function formatTechnologies(array $rawTechnologies): array
    {
        $seen = [];
        $result = [];

        foreach ($rawTechnologies as $tech) {
            $name = trim((string) $tech);
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name);
            $meta = self::TECH_META[$key] ?? [
                'label' => $name,
                'icon' => 'code-2',
                'tone' => 'bg-slate-100 text-slate-700 border-slate-200',
            ];

            $dedupeKey = mb_strtolower($meta['label']);
            if (isset($seen[$dedupeKey])) {
                continue;
            }
            $seen[$dedupeKey] = true;
            $result[] = $meta;
        }

        return $result;
    }

    /**
     * Audit portfolio entries for admin dashboard hygiene alerts (honest flagging, zero fabrication).
     */
    public function auditPortfolioIssues(Collection $all): array
    {
        $issues = [];

        foreach ($all as $project) {
            $reasons = [];

            if (trim((string) $project->needs_review_note) !== '') {
                $reasons[] = trim((string) $project->needs_review_note);
            }

            if (!$project->image_url) {
                $reasons[] = 'Gambar sampul belum tersedia atau file lokal tidak ditemukan.';
            }

            if (!in_array(trim((string) $project->category), Portfolio::STANDARD_CATEGORIES, true)) {
                $reasons[] = "Label kategori \"{$project->category}\" belum mengikuti standar ({$project->normalized_category}).";
            }

            if (empty($project->technologies)) {
                $reasons[] = 'Daftar teknologi yang digunakan belum diisi.';
            }

            if (trim((string) $project->short_description) === '') {
                $reasons[] = 'Deskripsi singkat (short description) belum diisi.';
            }

            $rawLink = trim((string) ($project->link ?? ''));
            if ($rawLink !== '' && str_contains(mb_strtolower($rawLink), 'figma.com')) {
                $reasons[] = 'URL Figma masih tersimpan di field Live URL — sebaiknya dipindahkan ke field Figma URL.';
            }

            if (!empty($reasons)) {
                $issues[] = [
                    'portfolio' => $project,
                    'reasons' => $reasons,
                    'has_urgent_note' => trim((string) $project->needs_review_note) !== '',
                ];
            }
        }

        return $issues;
    }

    public static function suggestedTechnologies(): array
    {
        return [
            'Laravel', 'PHP', 'MySQL', 'Flutter', 'Dart', 'REST API',
            'HTML', 'CSS', 'JavaScript', 'Tailwind CSS', 'Alpine.js',
            'React', 'Next.js', 'Vue.js', 'Node.js', 'TypeScript',
            'Figma', 'Firebase', 'PostgreSQL', 'Vite',
        ];
    }
}
