<?php

namespace App\Services;

use App\Models\AiKnowledgeItem;
use App\Models\JokiService;
use App\Models\Portfolio;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Models\Template;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AdminAiFormRegistry
{
    public const SUPPORTED_FORMS = [
        'pricing',
        'portfolio',
        'service_category',
        'template',
        'blog_article',
        'joki_service',
        'joki_package',
        'ai_knowledge',
        'client',
        'sosmed_about',
    ];

    /**
     * @return array<int, string>
     */
    public static function supportedForms(): array
    {
        return self::SUPPORTED_FORMS;
    }

    public static function isSupported(string $formType): bool
    {
        return in_array($formType, self::SUPPORTED_FORMS, true);
    }

    /**
     * Build the dynamic system prompt, user prompt, token budget, and live DB context for a given form.
     *
     * @param  array<string, mixed>  $currentValues
     * @param  array<string, mixed>  $context
     * @return array{
     *   messages: array<int, array{role: string, content: string}>,
     *   max_tokens: int,
     *   temperature: float,
     *   live_context: array<string, mixed>
     * }
     */
    public function buildPromptPayload(
        string $formType,
        string $prompt,
        array $currentValues = [],
        array $context = []
    ): array {
        $siteName = setting('site_name', 'Andrew.DevLog Studio');
        $liveContext = $this->loadLiveContext($formType, $context);
        $schemaBlock = $this->buildFormPromptBlock($formType, $liveContext);

        $currentSnapshot = $this->formatCurrentValues($currentValues);
        $currentNote = $currentSnapshot !== ''
            ? "\n\nNILAI FORM SAAT INI (hanya referensi jika admin meminta revisi/melengkapi; utamakan instruksi prompt terbaru):\n{$currentSnapshot}"
            : '';

        $systemPrompt = <<<PROMPT
Kamu adalah mesin AI Auto-Fill internal resmi untuk dashboard admin {$siteName}.
Tugasmu BUKAN mengobrol — tugasmu HANYA menghasilkan satu objek JSON valid yang siap langsung mengisi seluruh kolom form dashboard admin berdasarkan instruksi admin.

ATURAN OUTPUT WAJIB:
1. Keluarkan HANYA 1 objek JSON murni yang valid (UTF-8), diawali `{` dan diakhiri `}`. DILARANG menulis penjelasan, sapaan, komentar, atau markdown code fence di luar JSON.
2. Struktur root WAJIB:
   {
     "fields": { ... },
     "meta": { ... }
   }
3. Gunakan bahasa Indonesia yang profesional, natural, persuasif, dan akurat sesuai gaya studio digital modern {$siteName} (atau ikuti bahasa prompt jika admin secara khusus meminta bahasa Inggris).
4. JANGAN PERNAH mengarang ID kategori/relasi di luar daftar database yang diberikan. JANGAN membuat kategori baru.
5. JANGAN mengarang URL live/gambar palsu. Jika admin tidak memberikan URL, biarkan field URL opsional kosong `""` (kecuali default internal seperti `"/pesan"`).
6. Semua nilai enum, tipe data (integer, boolean, array, string), dan batas panjang karakter HARUS mematuhi skema di bawah.

{$schemaBlock}
PROMPT;

        $userPrompt = "INSTRUKSI ADMIN:\n" . trim($prompt) . $currentNote;

        $maxTokens = match ($formType) {
            'blog_article', 'template' => 2400,
            'pricing', 'service_category' => 1800,
            default => 1200,
        };

        return [
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'max_tokens' => $maxTokens,
            'temperature' => $formType === 'blog_article' ? 0.35 : 0.22,
            'live_context' => $liveContext,
        ];
    }

    /**
     * Validate, normalize, and apply domain intelligence to the parsed AI JSON payload.
     *
     * @param  array<string, mixed>  $rawFields
     * @param  array<string, mixed>  $rawMeta
     * @param  array<string, mixed>  $liveContext
     * @return array{
     *   fields: array<string, mixed>,
     *   field_labels: array<string, string>,
     *   pricing_analysis: array<string, mixed>|null,
     *   warnings: array<int, string>
     * }
     */
    public function sanitizeOutput(
        string $formType,
        array $rawFields,
        array $rawMeta,
        string $prompt,
        array $liveContext
    ): array {
        return match ($formType) {
            'pricing' => $this->sanitizePricing($rawFields, $rawMeta, $prompt, $liveContext),
            'portfolio' => $this->sanitizePortfolio($rawFields, $prompt, $liveContext),
            'service_category' => $this->sanitizeServiceCategory($rawFields, $prompt, $liveContext),
            'template' => $this->sanitizeTemplate($rawFields, $prompt),
            'blog_article' => $this->sanitizeBlogArticle($rawFields, $prompt),
            'joki_service' => $this->sanitizeJokiService($rawFields, $rawMeta, $prompt, $liveContext),
            'joki_package' => $this->sanitizeJokiPackage($rawFields, $rawMeta, $prompt, $liveContext),
            'ai_knowledge' => $this->sanitizeAiKnowledge($rawFields),
            'client' => $this->sanitizeClient($rawFields, $prompt),
            'sosmed_about' => $this->sanitizeSosmedAbout($rawFields),
            default => ['fields' => [], 'field_labels' => [], 'pricing_analysis' => null, 'warnings' => []],
        };
    }

    /**
     * Load live database records relevant to the target form so AI stays grounded in real data.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function loadLiveContext(string $formType, array $context): array
    {
        return match ($formType) {
            'pricing' => $this->loadPricingContext(),
            'portfolio' => [
                'existing_categories' => Portfolio::select('category')
                    ->whereNotNull('category')
                    ->distinct()
                    ->orderBy('category')
                    ->pluck('category')
                    ->filter()
                    ->values()
                    ->all(),
            ],
            'service_category' => [
                'parent_categories' => ServiceCategory::whereNull('parent_id')
                    ->orderBy('order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'slug'])
                    ->map(fn (ServiceCategory $c) => [
                        'id' => $c->id,
                        'name' => $c->display_name,
                        'slug' => $c->slug,
                    ])
                    ->all(),
                'existing_slugs' => ServiceCategory::pluck('slug')->all(),
            ],
            'template' => [
                'types' => Template::getTypes(),
                'content_types' => Template::getContentTypes(),
            ],
            'joki_service' => [
                'existing_services' => JokiService::orderBy('order')
                    ->get(['id', 'title', 'slug', 'price', 'order'])
                    ->toArray(),
            ],
            'joki_package' => $this->loadJokiPackageContext($context),
            'ai_knowledge' => [
                'categories' => AiKnowledgeItem::categories(),
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function loadPricingContext(): array
    {
        $categories = ServiceCategory::with('parent:id,name')
            ->orderBy('order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug', 'description']);

        $prices = Price::with('category:id,name')
            ->orderBy('order')
            ->orderBy('price')
            ->get(['id', 'service_category_id', 'service_name', 'title', 'price', 'price_type', 'billing_cycle', 'estimated_timeline', 'warranty_info', 'order']);

        $jokiServices = JokiService::orderBy('order')
            ->get(['id', 'title', 'slug'])
            ->map(fn (JokiService $s) => ['id' => $s->id, 'title' => $s->title, 'slug' => $s->slug])
            ->all();

        $pricingKnowledge = AiKnowledgeItem::active()
            ->whereIn('category', ['Harga', 'Layanan'])
            ->orderBy('sort_order')
            ->limit(6)
            ->get(['title', 'content'])
            ->map(fn (AiKnowledgeItem $item) => [
                'title' => $item->title,
                'content' => Str::limit(trim((string) $item->content), 320),
            ])
            ->all();

        $pricesByCategory = $prices->groupBy('service_category_id');

        $categoryList = $categories->map(function (ServiceCategory $cat) use ($pricesByCategory) {
            /** @var Collection<int, Price> $catPrices */
            $catPrices = $pricesByCategory->get($cat->id, collect())
                ->filter(fn (Price $p) => (float) $p->price > 0 && ($p->price_type ?: 'starting') !== 'custom');

            return [
                'id' => (int) $cat->id,
                'name' => $cat->display_name,
                'raw_name' => $cat->name,
                'slug' => $cat->slug,
                'parent_name' => $cat->parent?->name,
                'min_price' => $catPrices->isNotEmpty() ? (int) $catPrices->min('price') : null,
                'max_price' => $catPrices->isNotEmpty() ? (int) $catPrices->max('price') : null,
                'package_count' => $pricesByCategory->get($cat->id, collect())->count(),
            ];
        })->values()->all();

        $catalogBenchmarks = $prices
            ->filter(fn (Price $p) => (float) $p->price > 0)
            ->take(20)
            ->map(fn (Price $p) => [
                'category_id' => $p->service_category_id ? (int) $p->service_category_id : null,
                'category' => $p->category?->display_name ?? 'Umum',
                'name' => $p->display_name,
                'price' => (int) $p->price,
                'price_type' => $p->price_type ?: 'starting',
                'timeline' => $p->estimated_timeline,
                'warranty' => $p->warranty_info,
            ])
            ->values()
            ->all();

        $internalCostSetting = trim((string) setting('pricing_internal_cost_config', ''));

        return [
            'categories' => $categoryList,
            'catalog_benchmarks' => $catalogBenchmarks,
            'joki_services' => $jokiServices,
            'pricing_knowledge' => $pricingKnowledge,
            'internal_cost_config' => $internalCostSetting,
            'has_internal_cost_config' => $internalCostSetting !== '' || !empty($pricingKnowledge),
            'next_order' => $prices->isNotEmpty() ? ((int) $prices->max('order') + 1) : 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function loadJokiPackageContext(array $context): array
    {
        $serviceId = isset($context['joki_service_id']) ? (int) $context['joki_service_id'] : 0;
        $service = $serviceId > 0
            ? JokiService::with('packages')->find($serviceId)
            : null;

        if (!$service) {
            return ['service' => null, 'existing_packages' => [], 'next_order' => 0];
        }

        return [
            'service' => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
                'desc' => $service->desc,
                'base_price' => $service->price,
            ],
            'existing_packages' => $service->packages
                ->map(fn ($p) => ['title' => $p->title, 'price' => $p->price, 'order' => $p->order])
                ->all(),
            'next_order' => $service->packages->isNotEmpty() ? ((int) $service->packages->max('order') + 1) : 0,
        ];
    }

    /**
     * Build the form-specific schema instructions and grounded context block.
     *
     * @param  array<string, mixed>  $liveContext
     */
    private function buildFormPromptBlock(string $formType, array $liveContext): string
    {
        return match ($formType) {
            'pricing' => $this->pricingPromptBlock($liveContext),
            'portfolio' => $this->portfolioPromptBlock($liveContext),
            'service_category' => $this->serviceCategoryPromptBlock($liveContext),
            'template' => $this->templatePromptBlock($liveContext),
            'blog_article' => $this->blogArticlePromptBlock(),
            'joki_service' => $this->jokiServicePromptBlock($liveContext),
            'joki_package' => $this->jokiPackagePromptBlock($liveContext),
            'ai_knowledge' => $this->aiKnowledgePromptBlock($liveContext),
            'client' => $this->clientPromptBlock(),
            'sosmed_about' => $this->sosmedAboutPromptBlock(),
            default => '',
        };
    }

    private function pricingPromptBlock(array $ctx): string
    {
        $categoriesJson = json_encode($ctx['categories'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $benchmarksJson = json_encode($ctx['catalog_benchmarks'], JSON_UNESCAPED_UNICODE);
        $jokiJson = json_encode($ctx['joki_services'], JSON_UNESCAPED_UNICODE);
        $knowledgeJson = json_encode($ctx['pricing_knowledge'], JSON_UNESCAPED_UNICODE);
        $costConfig = $ctx['internal_cost_config'] !== ''
            ? $ctx['internal_cost_config']
            : 'BELUM TERSEDIA (gunakan katalog paket studio jika relevan, atau estimasi pasar Indonesia yang kompetitif dan tandai needs_admin_review=true).';

        return <<<BLOCK
TARGET FORM: Tambah / Edit Paket Harga (Andrew.DevLog Studio)

DAFTAR KATEGORI LAYANAN DI DATABASE (WAJIB pilih salah satu `id` yang paling sesuai; jika daftar kosong gunakan `""`):
{$categoriesJson}

KATALOG PAKET HARGA INTERNAL STUDIO SAAT INI (Referensi benchmark harga & positioning):
{$benchmarksJson}

ATURAN / KNOWLEDGE HARGA INTERNAL:
{$knowledgeJson}

KONFIGURASI BIAYA INTERNAL STUDIO:
{$costConfig}

LAYANAN JOKI TERSEDIA (hanya jika `is_joki` = true):
{$jokiJson}

ATURAN PRICING INTELLIGENCE (WAJIB):
- Jika admin MENYEBUTKAN harga spesifik di prompt (misal "Rp 1.250.000", "750rb", "2 juta"), WAJIB gunakan angka harga tersebut TANPA menggantinya, dan set `meta.pricing_analysis.price_source = "admin_specified"` serta `needs_admin_review = false`.
- Jika admin TIDAK menyebutkan harga:
  1. Identifikasi jenis website/layanan, tingkat kompleksitas (`Dasar`, `Menengah`, atau `Kompleks`), dan jumlah fitur/halaman.
  2. Hitung estimasi waktu pengerjaan, beban kerja development, serta margin studio yang sehat dan kompetitif untuk pasar Indonesia.
  3. Selaraskan dengan katalog paket harga internal studio di atas (bila ada kategori/paket pembanding). Bulatkan ke kelipatan Rp 50.000 yang rapi (misal 750000, 1250000, 2500000).
  4. Set `price_source = "catalog_benchmark"` jika mengacu ke katalog/aturan internal, atau `"market_estimate"` jika konfigurasi biaya internal belum tersedia, dan set `needs_admin_review = true`.

ATURAN CHECKBOX & DEFAULT:
- `is_popular`: default `false`. Set `true` HANYA jika prompt menyebut populer/unggulan/best seller/rekomendasi utama.
- `is_visible_home`: default `true`. Set `false` HANYA jika prompt meminta sembunyikan dari beranda/homepage.
- `is_visible_pricing`: default `true`. Set `false` HANYA jika prompt meminta sembunyikan dari halaman harga.
- `is_joki`: default `false`. Set `true` HANYA jika prompt jelas merupakan layanan/alur joki tugas/coding.

SKEMA JSON WAJIB:
{
  "fields": {
    "service_category_id": 1,
    "service_name": "string wajib (maks 255)",
    "short_description": "string ringkas 1-2 kalimat manfaat paket (maks 500)",
    "price": 1250000,
    "price_type": "starting | fixed | custom",
    "billing_cycle": "" | "one_time" | "monthly" | "yearly" | "per_project",
    "badge": "string singkat opsional maks 30 char misal Rekomendasi / Hemat UMKM / Terlaris atau \"\"",
    "order": 0,
    "estimated_timeline": "string misal 7–10 Hari Kerja (maks 120)",
    "warranty_info": "string misal Garansi Bug 30 Hari (maks 120)",
    "button_text": "string CTA wajib misal Pesan Sekarang / Konsultasi Gratis",
    "button_link": "/pesan",
    "features": ["minimal 4-8 fitur konkret tanpa tanda strip di awal"],
    "exclusions": ["2-4 poin batasan paket yang jujur & transparan misal Belum termasuk biaya domain & hosting"],
    "is_popular": false,
    "is_visible_home": true,
    "is_visible_pricing": true,
    "is_joki": false,
    "joki_service_slug": ""
  },
  "meta": {
    "pricing_analysis": {
      "price_source": "admin_specified | catalog_benchmark | market_estimate",
      "needs_admin_review": true,
      "complexity": "Dasar | Menengah | Kompleks",
      "estimated_effort": "Ringkasan estimasi jam/hari kerja & kompleksitas fitur",
      "benchmark_reference": "Acuan paket studio atau kisaran pasar yang dipakai",
      "rationale": "Alasan ringkas 1-2 kalimat bagaimana harga direkomendasikan"
    }
  }
}
BLOCK;
    }

    private function portfolioPromptBlock(array $ctx): string
    {
        $cats = json_encode($ctx['existing_categories'], JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Project Portfolio (Andrew.DevLog Studio)

KATEGORI PORTFOLIO YANG SUDAH ADA DI DATABASE (utamakan konsistensi jika cocok):
{$cats}

SKEMA JSON WAJIB:
{
  "fields": {
    "title": "Judul proyek yang kuat & profesional (maks 255)",
    "category": "Kategori singkat misal Web Development / Company Profile / E-Commerce / Mobile App / UI/UX",
    "link": "URL https:// valid HANYA jika disebut di prompt, selain itu \"\"",
    "description": "Deskripsi studi kasus 2-4 kalimat mencakup ruang lingkup, tantangan teknis, teknologi, dan dampak bisnis",
    "is_featured": false
  },
  "meta": {
    "notes": "Ringkasan singkat fokus proyek"
  }
}
ATURAN:
- `is_featured` default `false` kecuali admin menyebut proyek utama/featured/unggulan/tampil beranda.
- Jangan mengarang URL live demo jika tidak diberikan admin.
BLOCK;
    }

    private function serviceCategoryPromptBlock(array $ctx): string
    {
        $parents = json_encode($ctx['parent_categories'], JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Kategori Layanan (Andrew.DevLog Studio)

KATEGORI INDUK YANG TERSEDIA DI DATABASE (isi `parent_id` dengan ID jika prompt merupakan subkategori, atau `""` untuk kategori utama):
{$parents}

SKEMA JSON WAJIB:
{
  "fields": {
    "name": "Nama kategori profesional (maks 255)",
    "parent_id": "",
    "icon": "Kelas Font Awesome 6 valid misal fas fa-code / fas fa-store / fas fa-rocket / fas fa-building / fas fa-mobile-alt",
    "order": 0,
    "description": "Deskripsi cakupan layanan 2-3 kalimat yang jelas",
    "seo_title": "Judul SEO maksimal 60-65 karakter dengan akhiran Andrew.DevLog Studio",
    "slug": "slug-kebab-case-valid",
    "seo_description": "Meta description SEO 120-155 karakter yang menarik klik",
    "addons_text": [
      "Nama Add-on | Deskripsi singkat manfaat | Hubungi untuk estimasi"
    ],
    "faqs_text": [
      "Pertanyaan umum calon klien? | Jawaban ringkas, jujur, dan jelas."
    ],
    "is_active": true
  },
  "meta": {
    "notes": "Ringkasan positioning kategori"
  }
}
ATURAN:
- `addons_text` array 2-4 string berformat tepat `Nama | Deskripsi | Harga`.
- `faqs_text` array 2-4 string berformat tepat `Pertanyaan? | Jawaban`.
- `is_active` default `true` kecuali admin meminta nonaktif/draft.
BLOCK;
    }

    private function templatePromptBlock(array $ctx): string
    {
        $types = json_encode($ctx['types'], JSON_UNESCAPED_UNICODE);
        $contentTypes = json_encode($ctx['content_types'], JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Template Website (Andrew.DevLog Studio)

ENUM `type` VALID:
{$types}

ENUM `content_type` VALID:
{$contentTypes}

SKEMA JSON WAJIB:
{
  "fields": {
    "name": "Nama template yang modern & menjual (maks 255)",
    "type": "company_profile | ecommerce | landing_page | personal_portfolio | other",
    "tags": ["3-6 tag singkat misal Modern, Responsive, Tailwind, UMKM, SEO Ready"],
    "content_type": "link | html | text",
    "content": "Jika prompt berisi URL demo gunakan content_type=link & URL tersebut. Jika admin meminta dibuatkan kode/preview HTML template, gunakan content_type=html & tulis HTML landing/preview lengkap yang rapi dengan inline CSS. Jika hanya deskripsi/kerangka teks, gunakan content_type=text.",
    "thumbnail_url": "URL thumbnail HANYA jika diberikan admin, selain itu \"\"",
    "status": true,
    "is_new_tab": true
  },
  "meta": {
    "notes": "Ringkasan konsep template"
  }
}
ATURAN:
- Jika prompt TIDAK menyertakan URL demo, JANGAN mengarang URL palsu; pilih `content_type: "html"` (buatkan preview HTML responsif yang bersih) atau `"text"`!
- `status` default `true`, `is_new_tab` default `true`.
BLOCK;
    }

    private function blogArticlePromptBlock(): string
    {
        return <<<BLOCK
TARGET FORM: Draft Artikel Blog & Artikel SEO (Blogger — Andrew.DevLog Studio)

SKEMA JSON WAJIB:
{
  "fields": {
    "title": "Judul artikel SEO-friendly yang menarik (maks 120 karakter)",
    "labels": "3-5 label kategori dipisahkan koma, misal Web Development, UMKM, Tips Digital, SEO",
    "meta_description": "Meta description 130-155 karakter yang mendorong klik di Google",
    "excerpt": "Ringkasan pembuka artikel 2-3 kalimat",
    "content_html": "Konten artikel lengkap dalam HTML bersih (gunakan <h2>, <h3>, <p>, <ul>, <li>, <strong>; TANPA tag <html>/<head>/<body>) minimal 4 bagian informatif + penutup CTA halus ke Andrew.DevLog Studio"
  },
  "meta": {
    "notes": "Target pembaca & sudut pandang SEO artikel"
  }
}
BLOCK;
    }

    private function jokiServicePromptBlock(array $ctx): string
    {
        $existing = json_encode($ctx['existing_services'], JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Layanan Joki Development (Andrew.DevLog Studio)

LAYANAN JOKI YANG SUDAH ADA DI DATABASE:
{$existing}

SKEMA JSON WAJIB:
{
  "fields": {
    "title": "Judul layanan joki yang jelas & profesional (maks 255)",
    "icon": "Kelas Font Awesome 6 valid misal fas fa-code / fas fa-bug / fas fa-database / fas fa-laptop-code",
    "price": "Teks harga dasar misal Mulai Rp 150.000 (gunakan harga dari prompt jika disebut; jika tidak, estimasikan wajar sesuai kompleksitas)",
    "order": 0,
    "desc": "Deskripsi cakupan layanan, bahasa/framework yang dibantu, serta garansi penjelasan kode (2-4 kalimat)"
  },
  "meta": {
    "pricing_analysis": {
      "price_source": "admin_specified | catalog_benchmark | market_estimate",
      "needs_admin_review": true,
      "complexity": "Dasar | Menengah | Kompleks",
      "estimated_effort": "Estimasi durasi pengerjaan",
      "benchmark_reference": "Acuan layanan joki/pasar",
      "rationale": "Alasan singkat rekomendasi harga dasar"
    }
  }
}
BLOCK;
    }

    private function jokiPackagePromptBlock(array $ctx): string
    {
        $serviceJson = json_encode($ctx['service'], JSON_UNESCAPED_UNICODE);
        $packagesJson = json_encode($ctx['existing_packages'], JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Paket Joki Development (Andrew.DevLog Studio)

LAYANAN JOKI INDUK:
{$serviceJson}

PAKET JOKI YANG SUDAH ADA PADA LAYANAN INI:
{$packagesJson}

SKEMA JSON WAJIB:
{
  "fields": {
    "title": "Nama paket joki misal Paket Debugging Cepat / Paket Sistem CRUD Lengkap (maks 255)",
    "price": "Teks harga rapi misal Rp 350.000 atau Mulai Rp 750.000",
    "order": 0,
    "desc": "Deskripsi singkat 1 kalimat target & hasil paket (maks 500)",
    "features": ["4-7 fitur/deliverable konkret termasuk revisi & penjelasan alur kode"]
  },
  "meta": {
    "pricing_analysis": {
      "price_source": "admin_specified | catalog_benchmark | market_estimate",
      "needs_admin_review": true,
      "complexity": "Dasar | Menengah | Kompleks",
      "estimated_effort": "Estimasi waktu pengerjaan",
      "benchmark_reference": "Acuan paket layanan joki",
      "rationale": "Alasan singkat penentuan harga paket"
    }
  }
}
BLOCK;
    }

    private function aiKnowledgePromptBlock(array $ctx): string
    {
        $cats = json_encode(array_keys($ctx['categories']), JSON_UNESCAPED_UNICODE);

        return <<<BLOCK
TARGET FORM: Tambah / Edit Knowledge Base AI Assistant (Andrew.DevLog Studio)

ENUM `category` VALID:
{$cats}

SKEMA JSON WAJIB:
{
  "fields": {
    "title": "Judul topik pengetahuan yang jelas (maks 255)",
    "category": "Layanan | Harga | Panduan | FAQ | Kontak | Umum",
    "content": "Isi informasi faktual, terstruktur, jelas, dan siap dijadikan referensi AI CS (maks 3500 char, tanpa mengarang diskon/harga palsu)",
    "sort_order": 0,
    "is_active": true
  },
  "meta": {
    "notes": "Ringkasan kegunaan entri knowledge ini"
  }
}
BLOCK;
    }

    private function clientPromptBlock(): string
    {
        return <<<BLOCK
TARGET FORM: Tambah / Edit Mitra atau Teknologi (Marquee Beranda Andrew.DevLog Studio)

SKEMA JSON WAJIB:
{
  "fields": {
    "name": "Nama perusahaan mitra atau teknologi (maks 255)",
    "type": "partner | tech",
    "order": 0,
    "url": "Website resmi https:// jika disebut atau dikenal pasti (untuk tech stack populer seperti Laravel/React/Flutter), selain itu \"\"",
    "is_active": true
  },
  "meta": {
    "notes": "Catatan singkat entri"
  }
}
BLOCK;
    }

    private function sosmedAboutPromptBlock(): string
    {
        return <<<BLOCK
TARGET FORM: Sosmed Bio — Profil & About Me (/me — Andrew.DevLog Studio)

SKEMA JSON WAJIB:
{
  "fields": {
    "name": "Nama lengkap atau brand profil",
    "tagline": "Tagline profesi singkat & kredibel",
    "location": "Kota, Negara misal Surabaya, Indonesia",
    "about": "Teks biografi personal/studio 2-3 paragraf singkat yang hangat, profesional, dan membangun kepercayaan"
  },
  "meta": {
    "notes": "Ringkasan tone profil bio"
  }
}
BLOCK;
    }

    /**
     * Sanitize & validate pricing payload + run Pricing Intelligence checks.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<string, mixed>  $rawMeta
     * @param  array<string, mixed>  $ctx
     */
    private function sanitizePricing(array $raw, array $rawMeta, string $prompt, array $ctx): array
    {
        $warnings = [];
        $categories = $ctx['categories'] ?? [];
        $jokiServices = $ctx['joki_services'] ?? [];

        // Normalize common AI key synonyms gracefully
        $rawCategory = $raw['service_category_id'] ?? $raw['category_id'] ?? $raw['category'] ?? '';
        $serviceName = $this->cleanText($raw['service_name'] ?? $raw['name'] ?? $raw['title'] ?? '', 255);
        $shortDescription = $this->cleanText($raw['short_description'] ?? $raw['description'] ?? '', 500);
        $rawPrice = $raw['price'] ?? null;
        $rawPriceType = $raw['price_type'] ?? 'starting';
        $rawBilling = $raw['billing_cycle'] ?? $raw['payment_scheme'] ?? '';
        $badge = $this->cleanText($raw['badge'] ?? '', 60);
        $order = $this->cleanInt($raw['order'] ?? $raw['sort_order'] ?? ($ctx['next_order'] ?? 0), 0, 9999, (int) ($ctx['next_order'] ?? 0));
        $estimatedTimeline = $this->cleanText($raw['estimated_timeline'] ?? $raw['estimated_duration'] ?? '', 120);
        $warrantyInfo = $this->cleanText($raw['warranty_info'] ?? $raw['warranty'] ?? '', 120);
        $buttonText = $this->cleanText($raw['button_text'] ?? $raw['cta_text'] ?? '', 255) ?: 'Pesan Sekarang';
        $buttonLink = $this->cleanLink($raw['button_link'] ?? $raw['cta_link'] ?? '', '/pesan');
        $features = $this->cleanList($raw['features'] ?? []);
        $exclusions = $this->cleanList($raw['exclusions'] ?? $raw['limitations'] ?? []);

        // 1. Resolve live DB category ID strictly from existing categories (never invent)
        $resolvedCategoryId = $this->resolveExistingCategoryId($rawCategory, $serviceName . ' ' . $prompt, $categories);
        if (empty($categories)) {
            $warnings[] = 'Belum ada kategori layanan di database. Silakan tambahkan Kategori Layanan terlebih dahulu sebelum menyimpan paket.';
        } elseif ($resolvedCategoryId === '') {
            $warnings[] = 'Kategori layanan tidak dapat dicocokkan otomatis. Silakan pilih Kategori Layanan secara manual.';
        }

        // 2. Price type enum mapping (support synonyms like starting_from -> starting)
        $priceTypeMap = [
            'starting' => 'starting',
            'starting_from' => 'starting',
            'mulai_dari' => 'starting',
            'fixed' => 'fixed',
            'tetap' => 'fixed',
            'custom' => 'custom',
            'consultation' => 'custom',
            'konsultasi' => 'custom',
        ];
        $priceType = $priceTypeMap[strtolower(trim((string) $rawPriceType))] ?? 'starting';

        // 3. Billing cycle enum mapping (support "default" -> "")
        $billingMap = [
            '' => '',
            'default' => '',
            'none' => '',
            'null' => '',
            'one_time' => 'one_time',
            'onetime' => 'one_time',
            'sekali_bayar' => 'one_time',
            'monthly' => 'monthly',
            'bulanan' => 'monthly',
            'yearly' => 'yearly',
            'tahunan' => 'yearly',
            'per_project' => 'per_project',
            'per_proyek' => 'per_project',
        ];
        $billingCycle = $billingMap[strtolower(trim((string) $rawBilling))] ?? '';

        // 4. Pricing Intelligence: respect admin explicit price, or validate AI benchmark/estimate
        $explicitPromptPrice = $this->extractExplicitPromptPrice($prompt);
        $aiPrice = is_numeric($rawPrice) ? max(0, (int) round((float) $rawPrice)) : $this->parseNumericPrice($rawPrice);

        $rawAnalysis = is_array($rawMeta['pricing_analysis'] ?? null) ? $rawMeta['pricing_analysis'] : [];
        $matchedCategory = collect($categories)->firstWhere('id', (int) $resolvedCategoryId);
        $hasCatalogRef = ($matchedCategory && !empty($matchedCategory['min_price'])) || !empty($ctx['catalog_benchmarks']);
        $hasInternalCost = (bool) ($ctx['has_internal_cost_config'] ?? false);

        if ($explicitPromptPrice !== null) {
            // Admin explicitly specified price -> NEVER silently override it
            $finalPrice = $explicitPromptPrice;
            $priceSource = 'admin_specified';
            $needsReview = false;
            $benchmarkRef = 'Menggunakan harga yang ditetapkan langsung oleh admin pada prompt.';
            $rationale = $this->cleanText(
                $rawAnalysis['rationale'] ?? 'Harga dipertahankan sesuai nominal yang ditentukan admin pada prompt.',
                260
            );
        } else {
            if ($priceType === 'custom') {
                $finalPrice = $aiPrice > 0 ? $aiPrice : 0;
            } elseif ($aiPrice >= 50000) {
                $finalPrice = $aiPrice;
            } else {
                // Safe deterministic fallback if model returned 0/invalid
                $finalPrice = $this->computeFallbackPrice($prompt, $matchedCategory, $ctx['catalog_benchmarks'] ?? []);
            }

            if ($hasInternalCost && $hasCatalogRef) {
                $priceSource = 'catalog_benchmark';
            } elseif ($hasCatalogRef) {
                $priceSource = 'catalog_benchmark';
            } else {
                $priceSource = 'market_estimate';
            }

            // Always ask admin to review AI-estimated prices (especially when internal cost data is absent)
            $needsReview = true;

            $defaultBenchmark = ($matchedCategory && !empty($matchedCategory['min_price']))
                ? sprintf(
                    'Katalog internal %s (Rp %s – Rp %s)',
                    $matchedCategory['name'],
                    number_format((int) $matchedCategory['min_price'], 0, ',', '.'),
                    number_format((int) ($matchedCategory['max_price'] ?? $matchedCategory['min_price']), 0, ',', '.')
                )
                : 'Estimasi kompetitif pasar studio web Indonesia (data biaya internal studio belum dikonfigurasi)';

            $benchmarkRef = $this->cleanText($rawAnalysis['benchmark_reference'] ?? '', 220) ?: $defaultBenchmark;
            $rationale = $this->cleanText($rawAnalysis['rationale'] ?? '', 280)
                ?: 'Harga direkomendasikan berdasarkan kompleksitas fitur, estimasi durasi pengerjaan, dan margin studio yang kompetitif.';

            if (!$hasInternalCost) {
                $warnings[] = 'Data biaya internal studio belum tersedia — harga merupakan rekomendasi AI yang perlu diperiksa admin sebelum disimpan.';
            }
        }

        // 5. Ensure non-empty required service name & features
        if ($serviceName === '') {
            $serviceName = 'Paket Website Profesional';
        }
        if (empty($features)) {
            $features = [
                'Desain Modern & Responsif Mobile-First',
                'Integrasi Tombol WhatsApp & Formulir Kontak',
                'Optimasi Kecepatan & SEO Dasar',
                'Revisi Desain sesuai Kesepakatan',
            ];
            $warnings[] = 'AI tidak mengembalikan daftar fitur; fitur standar ditambahkan sebagai titik awal untuk diperiksa admin.';
        }

        // 6. Checkboxes — preserve app defaults unless explicitly guided by prompt
        $promptLower = mb_strtolower($prompt);
        $isPopular = $this->resolveCheckboxWithPromptGuard(
            $raw['is_popular'] ?? null,
            false,
            $promptLower,
            ['populer', 'popular', 'unggulan', 'best seller', 'bestseller', 'terlaris', 'favorit', 'highlight'],
            ['tidak populer', 'bukan populer', 'non populer']
        );
        $isVisibleHome = $this->resolveCheckboxWithPromptGuard(
            $raw['is_visible_home'] ?? $raw['show_home'] ?? null,
            true,
            $promptLower,
            ['tampil di beranda', 'tampil beranda', 'muncul di homepage', 'tampilkan di homepage'],
            ['jangan tampil di beranda', 'tidak tampil di beranda', 'sembunyikan dari beranda', 'sembunyikan di beranda', 'tanpa beranda', 'khusus halaman harga']
        );
        $isVisiblePricing = $this->resolveCheckboxWithPromptGuard(
            $raw['is_visible_pricing'] ?? $raw['show_pricing'] ?? null,
            true,
            $promptLower,
            ['tampil di harga', 'tampil hal. harga', 'tampilkan di halaman harga'],
            ['jangan tampil di halaman harga', 'sembunyikan dari halaman harga', 'tidak tampil di harga', 'draft saja']
        );
        $isJoki = $this->resolveCheckboxWithPromptGuard(
            $raw['is_joki'] ?? null,
            false,
            $promptLower,
            ['joki', 'alur joki', 'tugas kuliah', 'bantuan tugas', 'skripsi', 'makalah'],
            ['bukan joki', 'non joki', 'tanpa joki']
        );

        $jokiSlug = '';
        if ($isJoki) {
            $rawSlug = trim((string) ($raw['joki_service_slug'] ?? ''));
            $validSlugs = array_column($jokiServices, 'slug');
            if ($rawSlug !== '' && (empty($validSlugs) || in_array($rawSlug, $validSlugs, true))) {
                $jokiSlug = Str::slug($rawSlug);
            } elseif (!empty($validSlugs)) {
                $jokiSlug = $validSlugs[0];
            } else {
                $jokiSlug = Str::slug($serviceName);
            }
        }

        $complexity = $this->cleanText($rawAnalysis['complexity'] ?? '', 40);
        if (!in_array($complexity, ['Dasar', 'Menengah', 'Kompleks'], true)) {
            $complexity = $finalPrice >= 3500000 ? 'Kompleks' : ($finalPrice >= 1500000 ? 'Menengah' : 'Dasar');
        }

        $pricingAnalysis = [
            'price_source' => $priceSource,
            'needs_admin_review' => $needsReview,
            'has_internal_cost_config' => $hasInternalCost,
            'complexity' => $complexity,
            'estimated_effort' => $this->cleanText($rawAnalysis['estimated_effort'] ?? $estimatedTimeline, 160) ?: 'Sesuai ruang lingkup fitur',
            'benchmark_reference' => $benchmarkRef,
            'rationale' => $rationale,
            'recommended_price_formatted' => $priceType === 'custom' && $finalPrice <= 0
                ? 'Hubungi untuk estimasi'
                : 'Rp ' . number_format($finalPrice, 0, ',', '.'),
        ];

        return [
            'fields' => [
                'service_category_id' => $resolvedCategoryId,
                'service_name' => $serviceName,
                'short_description' => $shortDescription,
                'price' => $finalPrice,
                'price_type' => $priceType,
                'billing_cycle' => $billingCycle,
                'badge' => $badge,
                'order' => $order,
                'estimated_timeline' => $estimatedTimeline,
                'warranty_info' => $warrantyInfo,
                'button_text' => $buttonText,
                'button_link' => $buttonLink,
                'features' => $features,
                'exclusions' => $exclusions,
                'is_popular' => $isPopular,
                'is_visible_home' => $isVisibleHome,
                'is_visible_pricing' => $isVisiblePricing,
                'is_joki' => $isJoki,
                'joki_service_slug' => $jokiSlug,
            ],
            'field_labels' => [
                'service_category_id' => 'Kategori Layanan',
                'service_name' => 'Nama Paket / Layanan',
                'short_description' => 'Deskripsi Singkat Paket',
                'price' => 'Harga (IDR)',
                'price_type' => 'Tipe Harga',
                'billing_cycle' => 'Skema Bayar',
                'badge' => 'Label Badge',
                'order' => 'Urutan',
                'estimated_timeline' => 'Estimasi Pengerjaan',
                'warranty_info' => 'Informasi Garansi',
                'button_text' => 'Teks Tombol CTA',
                'button_link' => 'Link Tombol',
                'features' => 'Daftar Fitur Termasuk',
                'exclusions' => 'Belum Termasuk / Batasan Paket',
                'is_popular' => 'Paket Populer',
                'is_visible_home' => 'Tampil Beranda',
                'is_visible_pricing' => 'Tampil Hal. Harga',
                'is_joki' => 'Alur Joki',
                'joki_service_slug' => 'Slug Layanan Joki',
            ],
            'pricing_analysis' => $pricingAnalysis,
            'warnings' => $warnings,
        ];
    }

    private function sanitizePortfolio(array $raw, string $prompt, array $ctx): array
    {
        $promptLower = mb_strtolower($prompt);
        $link = $this->cleanOptionalUrl($raw['link'] ?? '', $prompt);

        return [
            'fields' => [
                'title' => $this->cleanText($raw['title'] ?? '', 255) ?: 'Proyek Digital Baru',
                'category' => $this->cleanText($raw['category'] ?? '', 255) ?: ($ctx['existing_categories'][0] ?? 'Web Development'),
                'link' => $link,
                'description' => $this->cleanMultilineText($raw['description'] ?? '', 2500),
                'is_featured' => $this->resolveCheckboxWithPromptGuard(
                    $raw['is_featured'] ?? null,
                    false,
                    $promptLower,
                    ['featured', 'utama', 'unggulan', 'beranda', 'highlight'],
                    ['tidak featured', 'bukan featured', 'non featured']
                ),
            ],
            'field_labels' => [
                'title' => 'Judul Proyek',
                'category' => 'Kategori',
                'link' => 'Live Demo URL',
                'description' => 'Deskripsi Proyek',
                'is_featured' => 'Project Utama (Featured)',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    private function sanitizeServiceCategory(array $raw, string $prompt, array $ctx): array
    {
        $warnings = [];
        $parents = $ctx['parent_categories'] ?? [];
        $validParentIds = array_map(static fn (array $p) => (int) $p['id'], $parents);
        $rawParentId = $raw['parent_id'] ?? '';
        $parentId = '';
        if (is_numeric($rawParentId) && in_array((int) $rawParentId, $validParentIds, true)) {
            $parentId = (string) (int) $rawParentId;
        }

        $name = $this->cleanText($raw['name'] ?? '', 255) ?: 'Kategori Layanan Baru';
        $icon = $this->cleanFontAwesomeIcon($raw['icon'] ?? 'fas fa-layer-group');
        $slug = Str::slug($this->cleanText($raw['slug'] ?? $name, 255)) ?: Str::slug($name);

        $addons = $this->cleanList($raw['addons_text'] ?? $raw['addons'] ?? []);
        $faqs = $this->cleanList($raw['faqs_text'] ?? $raw['faqs'] ?? []);

        return [
            'fields' => [
                'name' => $name,
                'parent_id' => $parentId,
                'icon' => $icon,
                'order' => $this->cleanInt($raw['order'] ?? 0, 0, 9999, 0),
                'description' => $this->cleanMultilineText($raw['description'] ?? '', 1200),
                'seo_title' => $this->cleanText($raw['seo_title'] ?? '', 255),
                'slug' => $slug,
                'seo_description' => $this->cleanText($raw['seo_description'] ?? '', 500),
                'addons_text' => $addons,
                'faqs_text' => $faqs,
                'is_active' => $this->resolveCheckboxWithPromptGuard(
                    $raw['is_active'] ?? null,
                    true,
                    mb_strtolower($prompt),
                    ['aktif', 'publikasikan'],
                    ['nonaktif', 'tidak aktif', 'draft', 'sembunyikan']
                ),
            ],
            'field_labels' => [
                'name' => 'Nama Kategori',
                'parent_id' => 'Induk Kategori',
                'icon' => 'Ikon',
                'order' => 'Urutan Tampil',
                'description' => 'Deskripsi Kategori',
                'seo_title' => 'SEO Title',
                'slug' => 'Slug URL',
                'seo_description' => 'SEO Meta Description',
                'addons_text' => 'Add-ons Khusus',
                'faqs_text' => 'FAQ Khusus',
                'is_active' => 'Status Publikasi',
            ],
            'pricing_analysis' => null,
            'warnings' => $warnings,
        ];
    }

    private function sanitizeTemplate(array $raw, string $prompt): array
    {
        $validTypes = array_keys(Template::getTypes());
        $validContentTypes = array_keys(Template::getContentTypes());

        $type = strtolower(trim((string) ($raw['type'] ?? 'landing_page')));
        if (!in_array($type, $validTypes, true)) {
            $type = 'other';
        }

        $contentType = strtolower(trim((string) ($raw['content_type'] ?? 'html')));
        if (!in_array($contentType, $validContentTypes, true)) {
            $contentType = 'html';
        }

        $content = trim((string) ($raw['content'] ?? ''));
        if ($contentType === 'link' && !filter_var($content, FILTER_VALIDATE_URL)) {
            // Never allow invalid fabricated link URL to break validation; fall back to text/html safely
            $contentType = 'text';
            $content = $content !== '' ? $content : 'Template siap pakai oleh Andrew.DevLog Studio.';
        }

        $tags = array_slice($this->cleanList($raw['tags'] ?? []), 0, 8);
        $promptLower = mb_strtolower($prompt);

        return [
            'fields' => [
                'name' => $this->cleanText($raw['name'] ?? '', 255) ?: 'Template Website Modern',
                'type' => $type,
                'tags' => $tags,
                'content_type' => $contentType,
                'content' => $content,
                'thumbnail_url' => $this->cleanOptionalUrl($raw['thumbnail_url'] ?? '', $prompt),
                'status' => $this->resolveCheckboxWithPromptGuard(
                    $raw['status'] ?? null,
                    true,
                    $promptLower,
                    ['aktif', 'publikasikan'],
                    ['nonaktif', 'tidak aktif', 'draft', 'sembunyikan']
                ),
                'is_new_tab' => $this->resolveCheckboxWithPromptGuard(
                    $raw['is_new_tab'] ?? null,
                    true,
                    $promptLower,
                    ['tab baru', 'new tab'],
                    ['tab sama', 'tanpa tab baru']
                ),
            ],
            'field_labels' => [
                'name' => 'Nama Template',
                'type' => 'Kategori Template',
                'tags' => 'Tag Template',
                'content_type' => 'Tipe Konten',
                'content' => 'Konten / URL Template',
                'thumbnail_url' => 'Custom Thumbnail URL',
                'status' => 'Status Aktif',
                'is_new_tab' => 'Buka di Tab Baru',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    private function sanitizeBlogArticle(array $raw, string $prompt): array
    {
        $labelsRaw = $raw['labels'] ?? '';
        if (is_array($labelsRaw)) {
            $labels = implode(', ', $this->cleanList($labelsRaw));
        } else {
            $labels = $this->cleanText((string) $labelsRaw, 255);
        }

        $contentHtml = trim((string) ($raw['content_html'] ?? $raw['content'] ?? ''));
        // Strip disallowed full-document or script tags safely
        $contentHtml = (string) preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $contentHtml);
        $contentHtml = (string) preg_replace('/<\/?(html|head|body|meta|title)\b[^>]*>/i', '', $contentHtml);

        return [
            'fields' => [
                'title' => $this->cleanText($raw['title'] ?? '', 200) ?: 'Draft Artikel Blog',
                'labels' => $labels,
                'meta_description' => $this->cleanText($raw['meta_description'] ?? '', 300),
                'excerpt' => $this->cleanMultilineText($raw['excerpt'] ?? '', 600),
                'content_html' => trim($contentHtml),
            ],
            'field_labels' => [
                'title' => 'Judul Artikel',
                'labels' => 'Label / Tags',
                'meta_description' => 'Meta Description SEO',
                'excerpt' => 'Ringkasan Pembuka',
                'content_html' => 'Konten HTML Siap Paste Blogger',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    private function sanitizeJokiService(array $raw, array $rawMeta, string $prompt, array $ctx): array
    {
        $explicitPrice = $this->extractExplicitPromptPrice($prompt);
        $priceText = $this->cleanText($raw['price'] ?? '', 255);
        if ($explicitPrice !== null && $priceText === '') {
            $priceText = 'Mulai Rp ' . number_format($explicitPrice, 0, ',', '.');
        }

        $rawAnalysis = is_array($rawMeta['pricing_analysis'] ?? null) ? $rawMeta['pricing_analysis'] : [];
        $analysis = [
            'price_source' => $explicitPrice !== null ? 'admin_specified' : (!empty($ctx['existing_services']) ? 'catalog_benchmark' : 'market_estimate'),
            'needs_admin_review' => $explicitPrice === null,
            'complexity' => $this->cleanText($rawAnalysis['complexity'] ?? 'Menengah', 40) ?: 'Menengah',
            'estimated_effort' => $this->cleanText($rawAnalysis['estimated_effort'] ?? 'Menyesuaikan tingkat tugas', 140),
            'benchmark_reference' => $this->cleanText($rawAnalysis['benchmark_reference'] ?? 'Standar layanan joki Andrew.DevLog Studio', 200),
            'rationale' => $this->cleanText($rawAnalysis['rationale'] ?? 'Harga dasar disesuaikan dengan tingkat kesulitan teknis dan durasi pengerjaan.', 240),
            'recommended_price_formatted' => $priceText ?: 'Konsultasi',
        ];

        return [
            'fields' => [
                'title' => $this->cleanText($raw['title'] ?? '', 255) ?: 'Layanan Joki Development',
                'icon' => $this->cleanFontAwesomeIcon($raw['icon'] ?? 'fas fa-code'),
                'price' => $priceText,
                'order' => $this->cleanInt($raw['order'] ?? 0, 0, 9999, 0),
                'desc' => $this->cleanMultilineText($raw['desc'] ?? $raw['description'] ?? '', 1500),
            ],
            'field_labels' => [
                'title' => 'Judul Layanan',
                'icon' => 'Ikon',
                'price' => 'Harga Dasar',
                'order' => 'Urutan Tampil',
                'desc' => 'Deskripsi Singkat',
            ],
            'pricing_analysis' => $analysis,
            'warnings' => [],
        ];
    }

    private function sanitizeJokiPackage(array $raw, array $rawMeta, string $prompt, array $ctx): array
    {
        $explicitPrice = $this->extractExplicitPromptPrice($prompt);
        $priceText = $this->cleanText($raw['price'] ?? '', 255);
        if ($explicitPrice !== null && $priceText === '') {
            $priceText = 'Rp ' . number_format($explicitPrice, 0, ',', '.');
        }
        if ($priceText === '') {
            $priceText = 'Rp 250.000';
        }

        $features = $this->cleanList($raw['features'] ?? []);
        if (empty($features)) {
            $features = [
                'Source Code Rapi & Terstruktur',
                'Dokumentasi Cara Menjalankan Proyek',
                'Penjelasan Singkat Alur Kode',
            ];
        }

        $rawAnalysis = is_array($rawMeta['pricing_analysis'] ?? null) ? $rawMeta['pricing_analysis'] : [];
        $analysis = [
            'price_source' => $explicitPrice !== null ? 'admin_specified' : (!empty($ctx['existing_packages']) ? 'catalog_benchmark' : 'market_estimate'),
            'needs_admin_review' => $explicitPrice === null,
            'complexity' => $this->cleanText($rawAnalysis['complexity'] ?? 'Menengah', 40) ?: 'Menengah',
            'estimated_effort' => $this->cleanText($rawAnalysis['estimated_effort'] ?? '1–5 Hari Kerja', 140),
            'benchmark_reference' => $this->cleanText($rawAnalysis['benchmark_reference'] ?? 'Standar paket joki Andrew.DevLog Studio', 200),
            'rationale' => $this->cleanText($rawAnalysis['rationale'] ?? 'Harga paket disusun mengikuti kompleksitas deliverable dan layanan induk.', 240),
            'recommended_price_formatted' => $priceText,
        ];

        return [
            'fields' => [
                'title' => $this->cleanText($raw['title'] ?? '', 255) ?: 'Paket Joki Standard',
                'price' => $priceText,
                'order' => $this->cleanInt($raw['order'] ?? ($ctx['next_order'] ?? 0), 0, 9999, (int) ($ctx['next_order'] ?? 0)),
                'desc' => $this->cleanText($raw['desc'] ?? $raw['description'] ?? '', 500),
                'features' => $features,
            ],
            'field_labels' => [
                'title' => 'Nama Paket',
                'price' => 'Harga (Teks)',
                'order' => 'Urutan Tampil',
                'desc' => 'Deskripsi Singkat',
                'features' => 'Daftar Fitur Paket',
            ],
            'pricing_analysis' => $analysis,
            'warnings' => [],
        ];
    }

    private function sanitizeAiKnowledge(array $raw): array
    {
        $validCategories = array_keys(AiKnowledgeItem::categories());
        $category = trim((string) ($raw['category'] ?? 'FAQ'));
        if (!in_array($category, $validCategories, true)) {
            $category = 'FAQ';
        }

        return [
            'fields' => [
                'title' => $this->cleanText($raw['title'] ?? '', 255) ?: 'Informasi Layanan Studio',
                'category' => $category,
                'content' => $this->cleanMultilineText($raw['content'] ?? '', 4000),
                'sort_order' => $this->cleanInt($raw['sort_order'] ?? 0, 0, 9999, 0),
                'is_active' => isset($raw['is_active']) ? (bool) $raw['is_active'] : true,
            ],
            'field_labels' => [
                'title' => 'Judul Pengetahuan',
                'category' => 'Kategori',
                'content' => 'Isi Informasi Terverifikasi',
                'sort_order' => 'Urutan Prioritas',
                'is_active' => 'Status Aktif',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    private function sanitizeClient(array $raw, string $prompt): array
    {
        $type = strtolower(trim((string) ($raw['type'] ?? 'partner')));
        if (!in_array($type, ['partner', 'tech'], true)) {
            $type = str_contains(mb_strtolower($prompt), 'teknologi') || str_contains(mb_strtolower($prompt), 'tech')
                ? 'tech'
                : 'partner';
        }

        return [
            'fields' => [
                'name' => $this->cleanText($raw['name'] ?? '', 255),
                'type' => $type,
                'order' => $this->cleanInt($raw['order'] ?? 0, 0, 9999, 0),
                'url' => $this->cleanOptionalUrl($raw['url'] ?? '', $prompt, allowWellKnown: true),
                'is_active' => isset($raw['is_active']) ? (bool) $raw['is_active'] : true,
            ],
            'field_labels' => [
                'name' => 'Nama',
                'type' => 'Tipe',
                'order' => 'Urutan Tampil',
                'url' => 'Website URL',
                'is_active' => 'Status Aktif',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    private function sanitizeSosmedAbout(array $raw): array
    {
        return [
            'fields' => [
                'name' => $this->cleanText($raw['name'] ?? '', 255),
                'tagline' => $this->cleanText($raw['tagline'] ?? '', 255),
                'location' => $this->cleanText($raw['location'] ?? '', 255),
                'about' => $this->cleanMultilineText($raw['about'] ?? '', 3000),
            ],
            'field_labels' => [
                'name' => 'Nama Lengkap',
                'tagline' => 'Tagline / Profesi',
                'location' => 'Lokasi',
                'about' => 'Teks Biografi (About Me)',
            ],
            'pricing_analysis' => null,
            'warnings' => [],
        ];
    }

    /**
     * Resolve category ID strictly against live DB categories (supports ID, slug, name, or keyword similarity).
     *
     * @param  array<int, array<string, mixed>>  $categories
     */
    private function resolveExistingCategoryId(mixed $rawCategory, string $hintText, array $categories): string
    {
        if (empty($categories)) {
            return '';
        }

        // 1. Exact numeric ID match
        if (is_numeric($rawCategory)) {
            $id = (int) $rawCategory;
            foreach ($categories as $cat) {
                if ((int) $cat['id'] === $id) {
                    return (string) $id;
                }
            }
        }

        // 2. Exact name / slug match
        $rawText = mb_strtolower(trim((string) $rawCategory));
        if ($rawText !== '') {
            foreach ($categories as $cat) {
                if (
                    mb_strtolower((string) $cat['name']) === $rawText
                    || mb_strtolower((string) ($cat['raw_name'] ?? '')) === $rawText
                    || mb_strtolower((string) $cat['slug']) === $rawText
                ) {
                    return (string) $cat['id'];
                }
            }
        }

        // 3. Keyword-scored match against live DB categories using both AI value + prompt hint
        $haystack = mb_strtolower($rawText . ' ' . $hintText);
        $aliasGroups = [
            ['company profile', 'profil perusahaan', 'perusahaan', 'korporat', 'corporate'],
            ['landing page', 'landing', 'promosi', 'kampanye', 'iklan'],
            ['e-commerce', 'ecommerce', 'toko online', 'online shop', 'olshop', 'katalog produk'],
            ['umkm', 'usaha kecil', 'bisnis lokal', 'warung', 'kuliner'],
            ['portfolio', 'portofolio', 'personal', 'cv online', 'pribadi'],
            ['sekolah', 'school', 'pendidikan', 'kampus', 'pesantren', 'akademik'],
            ['custom', 'sistem informasi', 'aplikasi web', 'web app', 'saas', 'erp', 'crm', 'inventory', 'lms'],
            ['redesign', 'desain ulang', 'perombakan'],
            ['perbaikan', 'bug', 'error', 'fix', 'hack', 'maintenance'],
            ['maintenance', 'perawatan', 'kelola website', 'bulanan'],
            ['skripsi', 'makalah', 'tugas', 'joki'],
        ];

        $bestId = '';
        $bestScore = 0;

        foreach ($categories as $cat) {
            $catText = mb_strtolower($cat['name'] . ' ' . ($cat['raw_name'] ?? '') . ' ' . $cat['slug']);
            $score = 0;

            if ($rawText !== '' && (str_contains($catText, $rawText) || str_contains($rawText, $catText))) {
                $score += 10;
            }

            foreach ($aliasGroups as $group) {
                $inHaystack = false;
                $inCat = false;
                foreach ($group as $kw) {
                    if (str_contains($haystack, $kw)) {
                        $inHaystack = true;
                    }
                    if (str_contains($catText, $kw)) {
                        $inCat = true;
                    }
                }
                if ($inHaystack && $inCat) {
                    $score += 6;
                }
            }

            // Token overlap bonus
            $tokens = array_filter(preg_split('/[\s\-\/]+/', $catText) ?: [], static fn (string $t) => mb_strlen($t) >= 3);
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $score += 3;
                }
            }

            // Slightly prefer specific sub-categories over generic parent when tied
            if (!empty($cat['parent_name']) && $score > 0) {
                $score += 1;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = (string) $cat['id'];
            }
        }

        return $bestId !== '' ? $bestId : (string) $categories[0]['id'];
    }

    /**
     * Extract an explicit IDR price mentioned by the admin in their prompt (returns null if none stated).
     */
    public function extractExplicitPromptPrice(string $prompt): ?int
    {
        $text = mb_strtolower($prompt);

        // Pattern 1: "1,5 juta", "1.5 jt", "2 juta"
        if (preg_match('/(?:rp\.?\s*)?(\d+(?:[.,]\d{1,2})?)\s*(?:juta|jt)\b/i', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $val = (int) round($num * 1_000_000);
            if ($val >= 100_000 && $val <= 500_000_000) {
                return $val;
            }
        }

        // Pattern 2: "750rb", "750 ribu", "500k", "1250rb"
        if (preg_match('/(?:rp\.?\s*)?(\d+(?:[.,]\d{1,2})?)\s*(?:ribu|rb|k)\b/i', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            $val = (int) round($num * 1_000);
            if ($val >= 10_000 && $val <= 500_000_000) {
                return $val;
            }
        }

        // Pattern 3: Explicit Rp / IDR / harga + thousand-grouped or >=5-digit integer (e.g. "Rp 1.250.000", "harga 1500000")
        if (preg_match('/(?:rp\.?|idr|harga|biaya|tarif|budget)\s*:?\s*(\d{1,3}(?:[.,]\d{3})+|\d{5,9})\b/i', $text, $m)) {
            $digits = (int) preg_replace('/[^\d]/', '', $m[1]);
            if ($digits >= 10_000 && $digits <= 500_000_000) {
                return $digits;
            }
        }

        return null;
    }

    /**
     * Compute a sensible fallback estimate (rounded to Rp 50.000) if LLM failed to supply a valid number.
     *
     * @param  array<string, mixed>|null  $matchedCategory
     * @param  array<int, array<string, mixed>>  $benchmarks
     */
    private function computeFallbackPrice(string $prompt, ?array $matchedCategory, array $benchmarks): int
    {
        if ($matchedCategory && !empty($matchedCategory['min_price'])) {
            $min = (int) $matchedCategory['min_price'];
            $max = (int) ($matchedCategory['max_price'] ?? $min);
            $mid = (int) round((($min + $max) / 2) / 50000) * 50000;
            return max(100000, $mid);
        }

        $lower = mb_strtolower($prompt);
        $base = match (true) {
            str_contains($lower, 'erp') || str_contains($lower, 'saas') || str_contains($lower, 'custom app') || str_contains($lower, 'sistem') => 4500000,
            str_contains($lower, 'e-commerce') || str_contains($lower, 'ecommerce') || str_contains($lower, 'toko online') => 2250000,
            str_contains($lower, 'company profile') || str_contains($lower, 'perusahaan') || str_contains($lower, 'sekolah') => 1500000,
            str_contains($lower, 'landing page') || str_contains($lower, 'umkm') || str_contains($lower, 'ekonomis') => 950000,
            str_contains($lower, 'maintenance') => 500000,
            str_contains($lower, 'perbaikan') || str_contains($lower, 'bug') => 350000,
            default => 1250000,
        };

        if (str_contains($lower, 'ekonomis') || str_contains($lower, 'hemat') || str_contains($lower, 'sederhana') || str_contains($lower, 'murah')) {
            $base = (int) round(($base * 0.8) / 50000) * 50000;
        } elseif (str_contains($lower, 'premium') || str_contains($lower, 'enterprise') || str_contains($lower, 'lengkap') || str_contains($lower, 'pro')) {
            $base = (int) round(($base * 1.35) / 50000) * 50000;
        }

        return max(150000, $base);
    }

    /**
     * Resolve boolean checkboxes while preserving application defaults when prompt did not mention them.
     *
     * @param  array<int, string>  $enableHints
     * @param  array<int, string>  $disableHints
     */
    private function resolveCheckboxWithPromptGuard(
        mixed $aiValue,
        bool $default,
        string $promptLower,
        array $enableHints,
        array $disableHints
    ): bool {
        foreach ($disableHints as $hint) {
            if (str_contains($promptLower, $hint)) {
                return false;
            }
        }
        foreach ($enableHints as $hint) {
            if (str_contains($promptLower, $hint)) {
                return true;
            }
        }

        // Prompt didn't explicitly mention this flag -> preserve the application's configured default
        return $default;
    }

    private function parseNumericPrice(mixed $val): int
    {
        if (is_int($val) || is_float($val)) {
            return max(0, (int) round((float) $val));
        }
        $clean = preg_replace('/[^\d]/', '', (string) $val);
        return $clean !== '' ? max(0, (int) $clean) : 0;
    }

    private function cleanText(mixed $value, int $maxLength): string
    {
        $str = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        return mb_substr($str, 0, $maxLength);
    }

    private function cleanMultilineText(mixed $value, int $maxLength): string
    {
        $str = trim((string) $value);
        $str = (string) preg_replace("/\r\n|\r/", "\n", $str);
        $str = (string) preg_replace("/\n{3,}/", "\n\n", $str);
        return mb_substr($str, 0, $maxLength);
    }

    private function cleanInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_numeric($value)) {
            return $fallback;
        }
        return max($min, min($max, (int) $value));
    }

    private function cleanLink(mixed $value, string $default): string
    {
        $link = trim((string) $value);
        if ($link === '') {
            return $default;
        }
        if (str_starts_with($link, '/') || filter_var($link, FILTER_VALIDATE_URL)) {
            return mb_substr($link, 0, 255);
        }
        return $default;
    }

    private function cleanOptionalUrl(mixed $value, string $prompt, bool $allowWellKnown = false): string
    {
        $url = trim((string) $value);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }
        if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            return '';
        }
        if (!$allowWellKnown) {
            $host = parse_url($url, PHP_URL_HOST) ?: '';
            if ($host !== '' && !str_contains(mb_strtolower($prompt), mb_strtolower($host))) {
                // Prevent fabricated example.com / demo URLs not present in admin prompt
                return '';
            }
        }
        return mb_substr($url, 0, 500);
    }

    private function cleanFontAwesomeIcon(mixed $value): string
    {
        $icon = trim((string) $value);
        if (preg_match('/^(fa[srb]?|fa-(?:solid|regular|brands))\s+fa-[a-z0-9\-]+$/i', $icon)) {
            return $icon;
        }
        if (preg_match('/^fa-[a-z0-9\-]+$/i', $icon)) {
            return 'fas ' . $icon;
        }
        return 'fas fa-code';
    }

    /**
     * @return array<int, string>
     */
    private function cleanList(mixed $value): array
    {
        $items = is_array($value)
            ? $value
            : (preg_split('/\r\n|\r|\n/', (string) $value) ?: []);

        $result = [];
        $seen = [];
        foreach ($items as $item) {
            $clean = trim((string) $item);
            $clean = (string) preg_replace('/^[\-\*\•\d\.\)\s]+/u', '', $clean);
            $clean = trim($clean);
            if ($clean === '' || preg_match('/^[-–—\s]+$/u', $clean)) {
                continue;
            }
            $key = mb_strtolower($clean);
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = mb_substr($clean, 0, 260);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function formatCurrentValues(array $values): string
    {
        $filtered = [];
        foreach ($values as $k => $v) {
            if (!is_string($k) || $k === '' || str_starts_with($k, '_')) {
                continue;
            }
            if (is_string($v) && trim($v) === '') {
                continue;
            }
            if (is_array($v) && empty($v)) {
                continue;
            }
            $filtered[$k] = is_string($v) ? Str::limit($v, 220) : $v;
        }

        if (empty($filtered)) {
            return '';
        }

        return (string) json_encode($filtered, JSON_UNESCAPED_UNICODE);
    }
}
