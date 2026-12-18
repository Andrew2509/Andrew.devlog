<?php

namespace App\Services;

use App\Models\Price;
use App\Models\ServiceCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class PricingAuditAutoFixService
{
    public function __construct(
        private readonly PricingCatalogService $catalog,
        private readonly OpenRouterService $aiProvider,
        private readonly AdminAiAutofillService $autofillService,
    ) {}

    /**
     * Automatically fix data quality audit issues on one Price or all affected Prices.
     * Uses AI for contextual conflict resolution & copy cleanup, backed by deterministic safety rules
     * so every audit issue is reliably resolved without altering numeric prices.
     *
     * @return array{
     *   ok: bool,
     *   mode: string,
     *   model: string|null,
     *   fixed_count: int,
     *   remaining_count: int,
     *   results: array<int, array{price_id: int, name: string, actions: array<int, string>}>,
     *   message: string
     * }
     */
    public function autoFix(?int $priceId = null): array
    {
        $query = Price::with('category')->orderBy('order')->orderBy('price');
        if ($priceId !== null) {
            $query->where('id', $priceId);
        }

        $allPrices = $query->get();
        $issues = $this->catalog->auditPriceIssues($allPrices);

        if (empty($issues)) {
            return [
                'ok' => true,
                'mode' => 'none',
                'model' => null,
                'fixed_count' => 0,
                'remaining_count' => 0,
                'results' => [],
                'message' => 'Semua data paket harga sudah bersih dan tidak ada temuan yang perlu diperbaiki.',
            ];
        }

        $issuesByPriceId = collect($issues)->groupBy('price_id');
        $affectedPrices = $allPrices->filter(fn (Price $p) => $issuesByPriceId->has($p->id))->values();
        $categories = ServiceCategory::orderBy('order')->orderBy('name')->get(['id', 'name', 'slug', 'parent_id']);

        // Attempt single batched AI call when provider API key is configured
        $aiProposals = [];
        $usedAi = false;
        $usedModel = null;

        if ($this->aiProvider->hasApiKey()) {
            $aiBatch = $this->requestAiFixes($affectedPrices, $issuesByPriceId, $categories);
            if ($aiBatch['ok']) {
                $aiProposals = $aiBatch['proposals'];
                $usedAi = true;
                $usedModel = $aiBatch['model'];
            }
        }

        $results = [];
        foreach ($affectedPrices as $price) {
            $priceIssues = $issuesByPriceId->get($price->id, collect())->pluck('issue')->all();
            $proposal = $aiProposals[(string) $price->id] ?? $aiProposals[$price->id] ?? null;

            $outcome = $this->applySafeFixToPrice($price, $priceIssues, is_array($proposal) ? $proposal : null, $categories);
            if (!empty($outcome['changed'])) {
                $results[] = [
                    'price_id' => $price->id,
                    'name' => $price->display_name,
                    'actions' => $outcome['actions'],
                ];
            }
        }

        if (!empty($results)) {
            AiKnowledgeContextService::forgetCache();
        }

        // Re-audit entire pricing table to confirm remaining count accurately
        $remainingIssues = $this->catalog->auditPriceIssues(Price::with('category')->get());
        $fixedCount = count($results);
        $remainingCount = count($remainingIssues);

        $modeLabel = $usedAi ? "AI ({$usedModel})" : 'Aturan Otomatis Studio';

        return [
            'ok' => true,
            'mode' => $usedAi ? 'ai' : 'rule_fallback',
            'model' => $usedModel,
            'fixed_count' => $fixedCount,
            'remaining_count' => $remainingCount,
            'results' => $results,
            'message' => $fixedCount > 0
                ? "{$fixedCount} paket berhasil diperbaiki otomatis menggunakan {$modeLabel}." . ($remainingCount === 0 ? ' Seluruh audit kualitas data kini bersih!' : " Tersisa {$remainingCount} temuan.")
                : 'Tidak ada perubahan yang diperlukan.',
        ];
    }

    /**
     * Request batched JSON fixes from AI provider for all affected packages in a single fast call.
     *
     * @param  Collection<int, Price>  $prices
     * @param  Collection<int, Collection<int, array<string, mixed>>>  $issuesByPriceId
     * @param  Collection<int, ServiceCategory>  $categories
     * @return array{ok: bool, model: string|null, proposals: array<string, array<string, mixed>>}
     */
    private function requestAiFixes(Collection $prices, Collection $issuesByPriceId, Collection $categories): array
    {
        $categoryList = $categories->map(fn (ServiceCategory $c) => [
            'id' => $c->id,
            'name' => $c->display_name,
            'slug' => $c->slug,
        ])->values()->all();

        $packagesPayload = $prices->take(15)->map(function (Price $p) use ($issuesByPriceId) {
            return [
                'id' => $p->id,
                'name' => $p->display_name,
                'category_id' => $p->service_category_id,
                'category_name' => $p->category?->display_name,
                'price' => (int) $p->price,
                'short_description' => (string) ($p->short_description ?? ''),
                'features' => is_array($p->features) ? array_values($p->features) : [],
                'exclusions' => is_array($p->exclusions) ? array_values($p->exclusions) : [],
                'issues' => $issuesByPriceId->get($p->id, collect())->pluck('issue')->values()->all(),
            ];
        })->values()->all();

        $categoriesJson = json_encode($categoryList, JSON_UNESCAPED_UNICODE);
        $packagesJson = json_encode($packagesPayload, JSON_UNESCAPED_UNICODE);

        $systemPrompt = <<<PROMPT
Kamu adalah asisten Audit & Perbaikan Kualitas Data Paket Harga resmi Andrew.DevLog Studio.
Tugasmu memperbaiki seluruh temuan kualitas data pada daftar paket harga berikut dan mengembalikan HANYA 1 objek JSON valid murni (diawali `{` dan diakhiri `}`).

ATURAN WAJIB:
1. JANGAN mengubah makna layanan inti dan JANGAN menambahkan harga baru.
2. Hapus seluruh baris fitur kosong atau tanda strip ("-", "–", "—") dan rapikan typo yang jelas (misal "webiste" -> "Website", "Cek Cekarang" -> "Cek Sekarang").
3. Pisahkan kalimat batasan yang diawali "Belum termasuk...", "Tanpa...", "Tidak dapat..." ke array `exclusions` (bukan di `features`).
4. Jika ada KONFLIK DOMAIN ("Belum termasuk harga Domain" sekaligus "Gratis Domain"):
   - Standar studio Andrew.DevLog: paket reguler/ekonomis belum termasuk domain agar klien memegang akun domain sendiri. Hapus klaim kontradiktif "Gratis Domain" dari `features` dan simpan "Belum termasuk biaya domain" di `exclusions` (kecuali nama paket secara eksplisit menyebut "All-In / Gratis Domain").
5. Jika `category_id` kosong/null, pilih 1 `service_category_id` yang paling tepat dari daftar kategori database. JANGAN mengarang ID baru.
6. Pastikan array `features` setiap paket tetap memiliki minimal 1 fitur valid yang relevan.

DAFTAR KATEGORI DATABASE:
{$categoriesJson}

FORMAT OUTPUT JSON WAJIB:
{
  "fixes": [
    {
      "id": 1,
      "service_category_id": 2,
      "short_description": "Deskripsi singkat opsional jika sebelumnya kosong",
      "features": ["Fitur bersih 1", "Fitur bersih 2"],
      "exclusions": ["Belum termasuk domain & hosting"],
      "summary": "Ringkasan 1 kalimat perbaikan yang dilakukan"
    }
  ]
}
PROMPT;

        $userPrompt = "Perbaiki seluruh paket harga bermasalah berikut:\n{$packagesJson}";

        try {
            $response = $this->aiProvider->generateJson([
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ], 1600, 0.15);

            if (!$response['ok']) {
                Log::info('Pricing audit AI auto-fix falling back to deterministic rules', [
                    'error_code' => $response['error_code'] ?? null,
                ]);

                return ['ok' => false, 'model' => null, 'proposals' => []];
            }

            $decoded = $this->autofillService->extractJsonObject((string) $response['reply']);
            $fixesList = is_array($decoded['fixes'] ?? null) ? $decoded['fixes'] : null;

            if (!is_array($fixesList)) {
                return ['ok' => false, 'model' => null, 'proposals' => []];
            }

            $mapped = [];
            foreach ($fixesList as $item) {
                if (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                    $mapped[(string) (int) $item['id']] = $item;
                }
            }

            return [
                'ok' => !empty($mapped),
                'model' => (string) ($response['model'] ?? ''),
                'proposals' => $mapped,
            ];
        } catch (\Throwable $e) {
            Log::warning('Pricing audit AI auto-fix exception; using deterministic fallback', [
                'message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'model' => null, 'proposals' => []];
        }
    }

    /**
     * Apply AI proposal + deterministic hygiene guarantees onto a single Price record safely.
     *
     * @param  array<int, string>  $priceIssues
     * @param  array<string, mixed>|null  $proposal
     * @param  Collection<int, ServiceCategory>  $categories
     * @return array{changed: bool, actions: array<int, string>}
     */
    private function applySafeFixToPrice(
        Price $price,
        array $priceIssues,
        ?array $proposal,
        Collection $categories
    ): array {
        $actions = [];
        $updates = [];

        $origFeatures = is_array($price->features) ? $price->features : [];
        $origExclusions = is_array($price->exclusions) ? $price->exclusions : [];

        // Start from AI proposed features/exclusions if valid, otherwise start from current DB values
        $candidateFeatures = (is_array($proposal['features'] ?? null) && !empty($proposal['features']))
            ? $proposal['features']
            : $origFeatures;
        $candidateExclusions = is_array($proposal['exclusions'] ?? null)
            ? $proposal['exclusions']
            : $origExclusions;

        // 1. Clean dash-only / empty lines, fix common typos, and separate exclusion lines cleanly
        $cleanFeatures = [];
        $cleanExclusions = [];
        $seenFeat = [];
        $seenExc = [];
        $removedDashCount = 0;
        $movedExclusionsCount = 0;

        foreach ($candidateExclusions as $line) {
            $clean = $this->cleanLine((string) $line);
            if ($clean === '') {
                continue;
            }
            $key = mb_strtolower($clean);
            if (!isset($seenExc[$key])) {
                $seenExc[$key] = true;
                $cleanExclusions[] = $clean;
            }
        }

        foreach ($candidateFeatures as $line) {
            $rawTrim = trim((string) $line);
            if ($rawTrim === '' || preg_match('/^[-–—•*\s]+$/u', $rawTrim)) {
                $removedDashCount++;
                continue;
            }

            $clean = $this->cleanLine($rawTrim);
            if ($clean === '') {
                $removedDashCount++;
                continue;
            }

            if ($this->isExclusionLine($clean)) {
                $key = mb_strtolower($clean);
                if (!isset($seenExc[$key])) {
                    $seenExc[$key] = true;
                    $cleanExclusions[] = $clean;
                    $movedExclusionsCount++;
                }
                continue;
            }

            $key = mb_strtolower($clean);
            if (!isset($seenFeat[$key])) {
                $seenFeat[$key] = true;
                $cleanFeatures[] = $clean;
            }
        }

        // Also count original dash lines if AI already stripped them
        $origDashCount = collect($origFeatures)->filter(fn ($f) => preg_match('/^[-–—\s]+$/u', trim((string) $f)))->count();
        if ($origDashCount > 0) {
            $actions[] = "Menghapus {$origDashCount} baris fitur kosong/tanda strip (\"-\")";
        } elseif ($removedDashCount > 0) {
            $actions[] = "Merapikan {$removedDashCount} baris fitur tidak valid";
        }

        if ($movedExclusionsCount > 0) {
            $actions[] = "Memisahkan {$movedExclusionsCount} poin batasan paket ke kolom Belum Termasuk";
        }

        // 2. Enforce zero domain contradiction ("Belum termasuk harga Domain" vs "Gratis Domain")
        $combinedBefore = mb_strtolower(implode(' | ', $origFeatures) . ' | ' . implode(' | ', $origExclusions));
        $hadDomainConflict = str_contains($combinedBefore, 'belum termasuk harga domain') && str_contains($combinedBefore, 'gratis domain');

        $featLower = mb_strtolower(implode(' | ', $cleanFeatures));
        $excLower = mb_strtolower(implode(' | ', $cleanExclusions));
        $stillHasDomainConflict = (str_contains($featLower, 'gratis domain') && (str_contains($featLower, 'belum termasuk harga domain') || str_contains($excLower, 'belum termasuk harga domain') || str_contains($excLower, 'belum termasuk biaya domain')));

        if ($stillHasDomainConflict || $hadDomainConflict) {
            $nameMentionsFreeDomain = str_contains(mb_strtolower($price->display_name), 'gratis domain')
                || str_contains(mb_strtolower($price->display_name), 'all-in');

            if ($nameMentionsFreeDomain) {
                $cleanExclusions = array_values(array_filter(
                    $cleanExclusions,
                    static fn (string $l) => !str_contains(mb_strtolower($l), 'belum termasuk harga domain') && !str_contains(mb_strtolower($l), 'belum termasuk biaya domain')
                ));
                $cleanFeatures = array_values(array_filter(
                    $cleanFeatures,
                    static fn (string $l) => !str_contains(mb_strtolower($l), 'belum termasuk harga domain')
                ));
            } else {
                // Studio standard: remove contradictory "Gratis Domain", ensure clear exclusion exists
                $cleanFeatures = array_values(array_filter(
                    $cleanFeatures,
                    static fn (string $l) => !str_contains(mb_strtolower($l), 'gratis domain') && !str_contains(mb_strtolower($l), 'belum termasuk harga domain')
                ));
                $hasDomainExclusion = collect($cleanExclusions)->contains(
                    fn (string $l) => str_contains(mb_strtolower($l), 'domain')
                );
                if (!$hasDomainExclusion) {
                    $cleanExclusions[] = 'Belum termasuk biaya domain & hosting';
                }
            }

            $actions[] = 'Menyelesaikan konflik klaim domain agar konsisten antara Fitur dan Batasan Paket';
        }

        // Guarantee at least 1 valid feature so published package validation stays valid
        if (empty($cleanFeatures)) {
            $cleanFeatures = [
                'Layanan ' . $price->display_name . ' sesuai ruang lingkup kesepakatan',
                'Konsultasi kebutuhan & revisi sesuai brief',
            ];
            $actions[] = 'Menambahkan deskripsi fitur dasar agar paket tetap valid di halaman harga';
        }

        if ($cleanFeatures !== array_values($origFeatures)) {
            $updates['features'] = $cleanFeatures;
        }
        $normalizedExclusions = !empty($cleanExclusions) ? $cleanExclusions : null;
        if ($normalizedExclusions !== ($price->exclusions ?: null)) {
            $updates['exclusions'] = $normalizedExclusions;
        }

        // 3. Fix missing service_category_id strictly from existing DB categories
        if (is_null($price->service_category_id) && $categories->isNotEmpty()) {
            $validIds = $categories->pluck('id')->map(fn ($id) => (int) $id)->all();
            $proposedCatId = isset($proposal['service_category_id']) && is_numeric($proposal['service_category_id'])
                ? (int) $proposal['service_category_id']
                : null;

            $resolvedCatId = ($proposedCatId !== null && in_array($proposedCatId, $validIds, true))
                ? $proposedCatId
                : $this->matchCategoryByName($price->display_name . ' ' . implode(' ', $cleanFeatures), $categories);

            if ($resolvedCatId !== null) {
                $updates['service_category_id'] = $resolvedCatId;
                $catObj = $categories->firstWhere('id', $resolvedCatId);
                $actions[] = 'Menghubungkan ke kategori "' . ($catObj?->display_name ?? '#' . $resolvedCatId) . '"';
            }
        }

        // 4. Fill empty short_description only if AI proposed a clean one
        if (trim((string) ($price->short_description ?? '')) === '' && is_string($proposal['short_description'] ?? null)) {
            $desc = trim((string) preg_replace('/\s+/u', ' ', $proposal['short_description']));
            if ($desc !== '') {
                $updates['short_description'] = mb_substr($desc, 0, 500);
            }
        }

        // 5. Fix legacy typo in service_name if present (e.g. "Webiste" -> "Website")
        if (is_string($price->service_name) && preg_match('/\bwebiste\b/i', $price->service_name)) {
            $updates['service_name'] = preg_replace('/\bwebiste\b/i', 'Website', $price->service_name);
            $actions[] = 'Memperbaiki ejaan nama paket ("Webiste" → "Website")';
        }

        if (empty($updates)) {
            return ['changed' => false, 'actions' => []];
        }

        $price->update($updates);

        if (empty($actions) && is_string($proposal['summary'] ?? null) && trim($proposal['summary']) !== '') {
            $actions[] = trim($proposal['summary']);
        }
        if (empty($actions)) {
            $actions[] = 'Data fitur & kualitas paket dirapikan otomatis';
        }

        return ['changed' => true, 'actions' => $actions];
    }

    private function cleanLine(string $line): string
    {
        $trimmed = trim($line);
        if ($trimmed === '' || preg_match('/^[-–—•*\s]+$/u', $trimmed)) {
            return '';
        }

        $replacements = [
            '/\bwebiste\b/i' => 'Website',
            '/\bCek Cekarang\b/i' => 'Cek Sekarang',
            '/\blandingpage\b/i' => 'Landing Page',
            '/\bDesign UIUX\b/i' => 'Desain UI/UX',
            '/\bTidak Bisa di Akses\b/i' => 'Tidak Bisa Diakses',
            '/\bClick to Whatsapp\b/i' => 'Click to WhatsApp',
            '/\bkalo\b/i' => 'jika',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $trimmed = (string) preg_replace($pattern, $replacement, $trimmed);
        }

        return trim($trimmed);
    }

    private function isExclusionLine(string $line): bool
    {
        return (bool) preg_match(
            '/^(?:belum termasuk|tanpa\s+|tidak dapat\s+|tidak bisa\s+|harga belum termasuk)/i',
            trim($line)
        );
    }

    /**
     * @param  Collection<int, ServiceCategory>  $categories
     */
    private function matchCategoryByName(string $text, Collection $categories): ?int
    {
        $haystack = mb_strtolower($text);
        $bestId = null;
        $bestScore = 0;

        foreach ($categories as $cat) {
            $catText = mb_strtolower($cat->display_name . ' ' . $cat->slug);
            $tokens = array_filter(preg_split('/[\s\-\/]+/', $catText) ?: [], static fn (string $t) => mb_strlen($t) >= 3);
            $score = 0;
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $score += 3;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = (int) $cat->id;
            }
        }

        return $bestId ?? ($categories->first()?->id ? (int) $categories->first()->id : null);
    }
}
