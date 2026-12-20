<?php

namespace App\Http\Controllers;

use App\Models\DomainExtension;
use App\Services\HostingerDomainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DomainCheckerController extends Controller
{
    public function index(Request $request, HostingerDomainService $service)
    {
        $catalog = $service->getPricingCatalog(true);
        $extensions = $catalog['extensions'];
        $categories = DomainExtension::CATEGORIES;
        $initialQuery = trim((string) $request->query('domain', ''));
        $hostingerDomainsUrl = $service->getDomainsLandingUrl();

        $faqs = [
            [
                'q' => 'Dari mana data ketersediaan dan harga domain pada halaman ini berasal?',
                'a' => 'Status ketersediaan domain dicek secara langsung (real-time) melalui API resmi Hostinger (POST /api/domains/v1/availability), sedangkan daftar harga registrasi, perpanjangan (renewal), dan transfer disinkronkan dari Hostinger Billing Catalog API resmi dengan sistem caching agar tetap cepat dan akurat.',
            ],
            [
                'q' => 'Mengapa harga registrasi tahun pertama berbeda dengan harga perpanjangan (renewal)?',
                'a' => 'Banyak registri dan penyedia domain seperti Hostinger memberikan harga promo khusus untuk registrasi tahun pertama. Mulai tahun kedua dan seterusnya, domain diperpanjang mengikuti harga normal (renewal). Kami selalu menampilkan kedua harga secara terpisah agar Anda dapat merencanakan biaya jangka panjang dengan transparan.',
            ],
            [
                'q' => 'Bagaimana proses pembelian domain setelah menemukan nama yang tersedia?',
                'a' => 'Klik tombol "Beli Domain di Hostinger" pada domain berstatus Tersedia. Anda akan diarahkan langsung ke halaman resmi Hostinger untuk menyelesaikan pendaftaran dan pembayaran secara aman. Andrew.DevLog tidak memproses pembayaran domain ataupun menyimpan data kartu Anda.',
            ],
            [
                'q' => 'Apakah saya bisa memasukkan nama domain tanpa mengetik .com atau .id?',
                'a' => 'Ya. Anda cukup mengetik nama brand atau bisnis (misalnya "namabisnis"), lalu pilih ekstensi yang ingin dibandingkan. Jika Anda mengetik domain lengkap seperti "namabisnis.co.id", sistem akan mengecek domain utama tersebut sekaligus membandingkannya dengan ekstensi populer lainnya.',
            ],
            [
                'q' => 'Apakah ekstensi .co.id, .web.id, atau .dev memerlukan syarat khusus?',
                'a' => 'Ya. Domain .co.id memerlukan dokumen legalitas badan usaha Indonesia (seperti NIB/SIUP/Akta), .web.id memerlukan verifikasi identitas KTP/SIM, sedangkan .dev dan .app mewajibkan penggunaan sertifikat SSL (HTTPS) agar dapat dibuka di browser modern.',
            ],
            [
                'q' => 'Bisakah Andrew.DevLog membantu menghubungkan domain dengan website baru saya?',
                'a' => 'Tentu saja. Setelah Anda membeli domain di Hostinger, tim Andrew.DevLog Studio siap membantu pembuatan website, pengaturan DNS, SSL, email bisnis, hingga deployment produksi.',
            ],
        ];

        return view('page.domain-checker', compact(
            'catalog',
            'extensions',
            'categories',
            'initialQuery',
            'hostingerDomainsUrl',
            'faqs'
        ));
    }

    public function check(Request $request, HostingerDomainService $service): JsonResponse
    {
        $rawDomain = (string) $request->input('domain', $request->query('domain', ''));
        $rawTlds = $request->input('tlds', $request->query('tlds', []));

        if (is_string($rawTlds)) {
            $tlds = array_values(array_filter(array_map('trim', explode(',', $rawTlds))));
        } elseif (is_array($rawTlds)) {
            $tlds = array_values(array_filter(array_map(static fn ($t) => trim((string) $t), $rawTlds)));
        } else {
            $tlds = [];
        }

        $result = $service->checkAvailability(
            rawInput: $rawDomain,
            requestedTlds: $tlds,
            ipAddress: $request->ip(),
            includeSuggestionsIfTaken: $request->boolean('include_suggestions', true)
        );

        $statusCode = (int) ($result['status_code'] ?? ($result['ok'] ? 200 : 422));
        unset($result['status_code']);

        return response()->json($result, $statusCode);
    }

    public function pricing(HostingerDomainService $service): JsonResponse
    {
        $catalog = $service->getPricingCatalog(true);

        return response()->json([
            'ok' => true,
            'extensions' => $catalog['extensions'],
            'meta' => [
                'total_extensions' => count($catalog['extensions']),
                'has_official_pricing' => $catalog['has_official_pricing'],
                'api_configured' => $catalog['api_configured'],
                'last_synced_at' => $catalog['last_synced_at'],
                'last_synced_human' => $catalog['last_synced_human'],
                'hostinger_domains_url' => $service->getDomainsLandingUrl(),
            ],
        ]);
    }

    public function suggestions(Request $request, HostingerDomainService $service): JsonResponse
    {
        $rawDomain = (string) $request->input('domain', $request->query('domain', ''));
        $limit = max(1, min(10, (int) $request->input('limit', 6)));
        $rawExclude = $request->input('exclude', []);
        $exclude = is_array($rawExclude)
            ? array_values(array_filter(array_map(static fn ($d) => trim((string) $d), $rawExclude)))
            : array_values(array_filter(array_map('trim', explode(',', (string) $rawExclude))));

        $result = $service->suggestAlternatives($rawDomain, $exclude, $limit);
        $statusCode = $result['ok'] ? 200 : (($result['error_code'] ?? '') === 'MISSING_API_TOKEN' ? 503 : 422);

        return response()->json($result, $statusCode);
    }
}
