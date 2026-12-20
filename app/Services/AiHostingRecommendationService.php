<?php

namespace App\Services;

use App\Models\HostingPackage;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiHostingRecommendationService
{
    public function __construct(
        private readonly HostingerHostingSyncService $hostingService,
        private readonly OpenRouterService $aiService
    ) {}

    /**
     * Recommend suitable Hostinger hosting packages strictly grounded in verified catalog rows.
     * Never fabricates prices or specs; falls back cleanly to catalog rule-engine when AI key is unavailable.
     *
     * @return array<string, mixed>
     */
    public function recommend(string $userNeed): array
    {
        $cleanNeed = trim($userNeed);
        if (mb_strlen($cleanNeed) < 6) {
            return [
                'ok' => false,
                'error_code' => 'PROMPT_TOO_SHORT',
                'message' => 'Jelaskan kebutuhan website Anda minimal 6 karakter (contoh: "Website toko online 500 produk").',
            ];
        }

        $catalog = $this->hostingService->getActiveCatalog(true);
        if (empty($catalog)) {
            return [
                'ok' => true,
                'source' => 'consultation_fallback',
                'website_type' => 'Kebutuhan Khusus',
                'needs_consultation' => true,
                'summary' => 'Katalog paket hosting sedang diperbarui. Silakan konsultasikan kebutuhan website Anda langsung dengan tim Andrew.DevLog agar kami bantu memilih spesifikasi yang tepat.',
                'recommendations' => [],
                'consultation_url' => route('pesan', ['package' => 'Konsultasi Hosting: ' . mb_substr($cleanNeed, 0, 80)]),
                'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog, saya butuh rekomendasi paket hosting untuk: ' . $cleanNeed),
            ];
        }

        // Try AI-grounded recommendation if AI provider is configured
        if ($this->aiService->hasApiKey()) {
            $aiResult = $this->askGroundedAi($cleanNeed, $catalog);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        // Deterministic catalog matcher grounded 100% in real DB packages (zero invented prices/specs)
        return $this->deterministicRecommend($cleanNeed, $catalog);
    }

    /**
     * @param  array<int, array<string, mixed>>  $catalog
     * @return array<string, mixed>|null
     */
    private function askGroundedAi(string $need, array $catalog): ?array
    {
        $compactCatalog = array_map(static fn (array $p) => [
            'slug' => $p['slug'],
            'name' => $p['name'],
            'category' => $p['category_label'],
            'monthly_formatted' => $p['monthly_formatted'] ?? 'Harga belum tersedia',
            'renewal_formatted' => $p['renewal_formatted'] ?? 'Harga belum tersedia',
            'billing_months' => $p['billing_period_months'],
            'specs' => array_filter([
                'cpu' => $p['cpu_info'],
                'ram' => $p['ram_info'],
                'storage' => $p['storage'],
                'bandwidth' => $p['bandwidth'],
                'ssl' => $p['ssl_info'],
                'backup' => $p['backup_info'],
            ]),
            'use_case' => $p['use_case_summary'],
            'recommended_for' => $p['recommended_for'],
        ], $catalog);

        $catalogJson = json_encode($compactCatalog, JSON_UNESCAPED_UNICODE);

        $systemPrompt = <<<PROMPT
Kamu adalah konsultan arsitektur hosting Andrew.DevLog Studio.
Tugasmu adalah merekomendasikan paket hosting HANYA dari KATALOG TERVERIFIKASI berikut.
ATURAN KERAS:
1. Keluarkan HANYA JSON valid:
{
  "website_type": "Tipe website teridentifikasi (misal: Toko Online Menengah)",
  "hosting_requirement": "Ringkasan 1-2 kalimat kebutuhan resource website ini",
  "recommended_slugs": ["slug_utama", "slug_alternatif"],
  "comparison_notes": [
    {
      "slug": "slug_utama",
      "reason": "Alasan tepat mengapa cocok (2 kalimat)",
      "pros": ["Kelebihan 1 berdasarkan katalog", "Kelebihan 2"],
      "cons": ["Pertimbangan / keterbatasan jujur"]
    }
  ],
  "estimated_note": "Catatan singkat estimasi biaya mengacu harga katalog (JANGAN mengarang angka baru)"
}
2. DILARANG mengarang harga, angka storage/RAM/CPU, atau paket di luar slug katalog di bawah!
3. Pilih maksimal 3 slug yang benar-benar ada di katalog.

KATALOG TERVERIFIKASI:
{$catalogJson}
PROMPT;

        try {
            $provider = $this->aiService->getProvider();
            $endpoint = rtrim($this->aiService->getBaseUrl(), '/') . '/chat/completions';
            $headers = [
                'Authorization' => 'Bearer ' . $this->aiService->getApiKey(),
                'Accept' => 'application/json',
            ];
            if ($provider === OpenRouterService::PROVIDER_OPENROUTER) {
                $headers['HTTP-Referer'] = config('services.openrouter.site_url', url('/'));
                $headers['X-Title'] = config('services.openrouter.app_name', 'Andrew.DevLog Studio');
            }

            $res = Http::withHeaders($headers)
                ->connectTimeout(6)
                ->timeout(18)
                ->post($endpoint, [
                    'model' => $this->aiService->getModel(),
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => "Kebutuhan pengguna: {$need}"],
                    ],
                    'temperature' => 0.2,
                    'max_tokens' => 800,
                ]);

            if (!$res->successful()) {
                return null;
            }

            $content = (string) ($res->json('choices.0.message.content') ?? '');
            $content = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $content);
            if (!preg_match('/\{[\s\S]*\}/', (string) $content, $m)) {
                return null;
            }
            $parsed = json_decode($m[0], true);
            if (!is_array($parsed) || empty($parsed['recommended_slugs'])) {
                return null;
            }

            $bySlug = collect($catalog)->keyBy('slug');
            $notesBySlug = collect($parsed['comparison_notes'] ?? [])->keyBy('slug');
            $recommendations = [];

            foreach (array_slice((array) $parsed['recommended_slugs'], 0, 3) as $idx => $slug) {
                $pkg = $bySlug->get((string) $slug);
                if (!$pkg) {
                    continue;
                }
                $note = $notesBySlug->get((string) $slug, []);
                $recommendations[] = [
                    'rank' => $idx + 1,
                    'is_primary' => $idx === 0,
                    'package' => $pkg,
                    'reason' => trim((string) ($note['reason'] ?? $pkg['use_case_summary'] ?? '')),
                    'pros' => array_slice(array_values(array_filter((array) ($note['pros'] ?? []))), 0, 3),
                    'cons' => array_slice(array_values(array_filter((array) ($note['cons'] ?? []))), 0, 2),
                ];
            }

            if (empty($recommendations)) {
                return null;
            }

            return [
                'ok' => true,
                'source' => 'ai_grounded',
                'website_type' => trim((string) ($parsed['website_type'] ?? 'Website Bisnis')),
                'hosting_requirement' => trim((string) ($parsed['hosting_requirement'] ?? '')),
                'estimated_note' => trim((string) ($parsed['estimated_note'] ?? 'Estimasi harga mengikuti katalog resmi Hostinger terbaru dan dapat berubah sesuai periode berlangganan.')),
                'needs_consultation' => false,
                'recommendations' => $recommendations,
                'consultation_url' => route('pesan', ['package' => 'Konsultasi Hosting: ' . mb_substr($need, 0, 80)]),
                'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog, saya butuh bantuan memilih hosting untuk: ' . $need),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $catalog
     * @return array<string, mixed>
     */
    private function deterministicRecommend(string $need, array $catalog): array
    {
        $lower = mb_strtolower($need);

        $profile = match (true) {
            str_contains($lower, 'vps') || str_contains($lower, 'laravel') || str_contains($lower, 'node') || str_contains($lower, 'api') || str_contains($lower, 'aplikasi') || str_contains($lower, 'erp') || str_contains($lower, 'saas') || str_contains($lower, 'docker') => [
                'type' => 'Aplikasi Web / Backend Custom',
                'tag' => 'web-app',
                'req' => 'Membutuhkan kontrol server lebih tinggi (VPS KVM atau Cloud Hosting dedicated) agar performa aplikasi, queue, dan database stabil.',
                'preferred' => ['vps-kvm-2', 'cloud-startup', 'vps-kvm-1'],
            ],
            str_contains($lower, 'toko') || str_contains($lower, 'ecommerce') || str_contains($lower, 'e-commerce') || str_contains($lower, 'produk') || str_contains($lower, 'woocommerce') || str_contains($lower, 'jualan') => [
                'type' => 'Toko Online / E-Commerce',
                'tag' => 'toko-online',
                'req' => 'Toko online dengan ratusan produk membutuhkan penyimpanan cepat (NVMe), backup harian, serta resource memadai agar checkout lancar.',
                'preferred' => (preg_match('/([5-9]\d{2}|\d{4,})/', $lower) ? ['cloud-startup', 'business-web-hosting', 'cloud-professional'] : ['business-web-hosting', 'cloud-startup', 'managed-wordpress-hosting']),
            ],
            str_contains($lower, 'berita') || str_contains($lower, 'portal') || str_contains($lower, 'media') || str_contains($lower, 'trafik tinggi') => [
                'type' => 'Portal Berita / Media Online',
                'tag' => 'berita',
                'req' => 'Website berita bertrafik tinggi membutuhkan stabilitas CPU/RAM dedicated, caching cepat, dan backup harian.',
                'preferred' => ['cloud-startup', 'cloud-professional', 'business-web-hosting'],
            ],
            str_contains($lower, 'sekolah') || str_contains($lower, 'gereja') || str_contains($lower, 'yayasan') || str_contains($lower, 'kampus') || str_contains($lower, 'organisasi') => [
                'type' => 'Website Lembaga / Sekolah / Gereja',
                'tag' => 'sekolah',
                'req' => 'Portal lembaga membutuhkan email profesional, SSL gratis, kemudahan pengelolaan konten, dan uptime stabil saat momen pendaftaran/acara.',
                'preferred' => ['premium-web-hosting', 'business-web-hosting', 'managed-wordpress-hosting'],
            ],
            str_contains($lower, 'company') || str_contains($lower, 'perusahaan') || str_contains($lower, 'profil') || str_contains($lower, 'umkm') || str_contains($lower, 'bisnis') => [
                'type' => 'Website Company Profile / UMKM',
                'tag' => 'company-profile',
                'req' => 'Website company profile membutuhkan akses cepat, SSL gratis, email bisnis, dan efisiensi biaya tahunan.',
                'preferred' => ['premium-web-hosting', 'business-web-hosting', 'managed-wordpress-hosting'],
            ],
            str_contains($lower, 'blog') || str_contains($lower, 'portfolio') || str_contains($lower, 'portofolio') || str_contains($lower, 'pribadi') || str_contains($lower, 'personal') => [
                'type' => 'Website Portfolio / Blog Pribadi',
                'tag' => 'portfolio',
                'req' => 'Kebutuhan ringan dan hemat biaya untuk menampilkan karya, artikel, atau personal branding dengan SSL gratis.',
                'preferred' => ['single-web-hosting', 'premium-web-hosting', 'managed-wordpress-hosting'],
            ],
            default => [
                'type' => 'Website Profesional Umum',
                'tag' => 'company-profile',
                'req' => 'Kami merekomendasikan paket seimbang dengan performa cepat dan kemudahan pengelolaan di hPanel Hostinger.',
                'preferred' => ['premium-web-hosting', 'business-web-hosting', 'cloud-startup'],
            ],
        };

        $bySlug = collect($catalog)->keyBy('slug');
        $picked = [];
        foreach ($profile['preferred'] as $slug) {
            if ($bySlug->has($slug)) {
                $picked[] = $bySlug->get($slug);
            }
        }
        if (empty($picked)) {
            $picked = array_slice($catalog, 0, 3);
        }

        $recommendations = [];
        foreach (array_slice($picked, 0, 3) as $idx => $pkg) {
            $pros = array_slice((array) ($pkg['features'] ?? []), 0, 3);
            $cons = match ($pkg['category']) {
                'shared' => ['Resource berbagi dengan pengguna lain; kurang ideal untuk trafik lonjakan ekstrem.'],
                'vps' => ['Memerlukan pemahaman administrasi server Linux / SSH (Andrew.DevLog menyediakan jasa setup VPS terpisah).'],
                'cloud' => ['Biaya bulanan lebih tinggi dibanding Shared Hosting pemula, sebanding dengan resource dedicated.'],
                default => ['Harga promo berlaku untuk periode awal; perpanjangan mengikuti tarif normal Hostinger.'],
            };

            $recommendations[] = [
                'rank' => $idx + 1,
                'is_primary' => $idx === 0,
                'package' => $pkg,
                'reason' => $pkg['use_case_summary'] ?: ($pkg['tagline'] ?? 'Sesuai dengan kebutuhan website Anda.'),
                'pros' => $pros,
                'cons' => $cons,
            ];
        }

        return [
            'ok' => true,
            'source' => 'catalog_matcher',
            'website_type' => $profile['type'],
            'hosting_requirement' => $profile['req'],
            'estimated_note' => 'Estimasi biaya mengacu langsung pada katalog paket terbaru di Andrew.DevLog. Verifikasi promo dan periode tagihan akhir dilakukan di halaman resmi Hostinger.',
            'needs_consultation' => false,
            'recommendations' => $recommendations,
            'consultation_url' => route('pesan', ['package' => 'Konsultasi Hosting: ' . $profile['type']]),
            'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog, saya butuh bantuan memilih hosting untuk: ' . $need),
        ];
    }
}
