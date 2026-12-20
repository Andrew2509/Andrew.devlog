<?php

namespace App\Http\Controllers;

use App\Models\DigitalService;
use App\Models\DomainExtension;
use App\Models\HostingPackage;
use App\Models\SeoPage;
use App\Services\AffiliateService;
use App\Services\AiHostingRecommendationService;
use App\Services\HostingerDomainService;
use App\Services\HostingerHostingSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function index(
        HostingerDomainService $domainService,
        HostingerHostingSyncService $hostingService,
        AffiliateService $affiliateService
    ) {
        $domainCatalog = $domainService->getPricingCatalog(true);
        $hostingPackages = $hostingService->getActiveCatalog(true);
        $featuredPackages = collect($hostingPackages)->where('is_featured', true)->take(4)->values()->all();
        if (empty($featuredPackages)) {
            $featuredPackages = array_slice($hostingPackages, 0, 4);
        }

        $digitalServices = DigitalService::active()->ordered()->take(4)->get();
        $disclosure = $affiliateService->getDisclosure();
        $affiliateConfigured = $affiliateService->isAffiliateConfigured();
        $seo = SeoPage::forKey('marketplace', [
            'meta_title' => 'Domain, Hosting & Jasa Website Terbaik | Andrew.DevLog',
            'meta_description' => 'Temukan domain dan rekomendasi hosting Hostinger terbaik lengkap dengan perbandingan paket, AI rekomendasi hosting, dan jasa setup profesional oleh Andrew.DevLog.',
        ]);

        $hostingCategories = HostingPackage::CATEGORIES;
        $useCases = HostingPackage::USE_CASES;

        $faqs = [
            [
                'q' => 'Apakah Andrew.DevLog adalah penyedia atau reseller resmi Hostinger?',
                'a' => 'Bukan. Andrew.DevLog adalah platform teknologi dan jasa digital independen yang merekomendasikan layanan domain dan hosting Hostinger melalui program Hostinger Affiliate. Seluruh transaksi pembelian domain dan hosting diselesaikan langsung di website resmi Hostinger.',
            ],
            [
                'q' => 'Apakah ada biaya tambahan jika saya membeli Hostinger lewat tautan Andrew.DevLog?',
                'a' => 'Tidak ada biaya tambahan sama sekali. Harga yang Anda bayar tetap mengikuti harga resmi Hostinger, dan Andrew.DevLog dapat menerima komisi afiliasi dari Hostinger sebagai dukungan operasional platform ini.',
            ],
            [
                'q' => 'Bagaimana perbedaan pembayaran produk Hostinger dan jasa Andrew.DevLog?',
                'a' => 'Pembelian domain & hosting dibayar langsung di checkout resmi Hostinger melalui tautan referral kami. Sedangkan jasa teknis seperti pembuatan website, instalasi WordPress, konfigurasi DNS, migrasi, atau optimasi kecepatan dipesan dan dibayar terpisah melalui checkout jasa Andrew.DevLog.',
            ],
            [
                'q' => 'Apakah ketersediaan domain dan harga di halaman ini dijamin saat checkout?',
                'a' => 'Ketersediaan domain dicek secara real-time melalui Hostinger API, namun ketersediaan nama domain dapat berubah sewaktu-waktu sebelum pembayaran selesai di Hostinger. Harga akhir & pajak mengikuti halaman checkout resmi Hostinger.',
            ],
            [
                'q' => 'Bagaimana jika saya bingung memilih antara Shared Hosting, Cloud Hosting, atau VPS?',
                'a' => 'Anda dapat menggunakan fitur AI Rekomendasi Hosting di halaman ini dengan menuliskan rencana website Anda (misalnya toko online 500 produk atau web sekolah), atau berkonsultasi langsung dengan tim Andrew.DevLog.',
            ],
        ];

        return view('page.marketplace', compact(
            'domainCatalog',
            'hostingPackages',
            'featuredPackages',
            'digitalServices',
            'disclosure',
            'affiliateConfigured',
            'seo',
            'hostingCategories',
            'useCases',
            'faqs'
        ));
    }

    public function hosting(
        HostingerHostingSyncService $hostingService,
        AffiliateService $affiliateService,
        ?string $category = null
    ) {
        $validCategories = array_keys(HostingPackage::CATEGORIES);
        $activeCategory = null;

        if ($category !== null && $category !== '') {
            $clean = strtolower(trim($category));
            if (!in_array($clean, $validCategories, true)) {
                abort(404);
            }
            $activeCategory = $clean;
        }

        $allPackages = $hostingService->getActiveCatalog(true);
        $packages = $activeCategory
            ? array_values(array_filter($allPackages, static fn (array $p) => $p['category'] === $activeCategory))
            : $allPackages;

        $categoryLabel = $activeCategory ? HostingPackage::CATEGORIES[$activeCategory] : 'Semua Paket Hosting';
        $seoKey = $activeCategory ? ('hosting.' . $activeCategory) : 'hosting.index';
        $seo = SeoPage::forKey($seoKey, [
            'meta_title' => "{$categoryLabel} Hostinger — Perbandingan Spesifikasi & Harga | Andrew.DevLog",
            'meta_description' => "Bandingkan paket {$categoryLabel} dari Hostinger lengkap dengan harga promo, renewal, fitur, dan rekomendasi penggunaan di Andrew.DevLog.",
        ]);

        $disclosure = $affiliateService->getDisclosure();
        $categories = HostingPackage::CATEGORIES;
        $useCases = HostingPackage::USE_CASES;

        $guides = [
            [
                'title' => 'Perbedaan Shared Hosting, Cloud Hosting, dan VPS',
                'body' => 'Shared Hosting berbagi resource server sehingga paling ekonomis untuk company profile dan blog pemula. Cloud Hosting memberikan CPU/RAM dedicated yang tetap dikelola mudah via hPanel—ideal untuk toko online dan portal berita. VPS KVM memberikan akses root Linux penuh untuk aplikasi custom seperti Laravel, Node.js, dan Docker.',
            ],
            [
                'title' => 'Cara Memilih Paket Hosting yang Tepat',
                'body' => 'Pertimbangkan jumlah website yang akan dikelola, estimasi trafik bulanan, kebutuhan backup harian (krusial untuk toko online), serta apakah Anda memerlukan akses SSH/Docker. Bandingkan harga promo periode awal dan harga perpanjangan agar anggaran tahunan tetap terukur.',
            ],
            [
                'title' => 'Panduan Singkat WordPress & Keamanan Website',
                'body' => 'Aktifkan SSL HTTPS sejak hari pertama, gunakan LiteSpeed Cache untuk mempercepat Core Web Vitals, jadwalkan backup rutin, dan selalu perbarui tema/plugin. Butuh bantuan instalasi bersih? Anda bisa memesan jasa setup WordPress terpisah di Andrew.DevLog.',
            ],
        ];

        return view('page.hosting-marketplace', compact(
            'allPackages',
            'packages',
            'activeCategory',
            'categoryLabel',
            'categories',
            'useCases',
            'disclosure',
            'seo',
            'guides'
        ));
    }

    public function hostingPackageShow(
        string $slug,
        AffiliateService $affiliateService
    ) {
        $packageModel = HostingPackage::active()->where('slug', $slug)->firstOrFail();
        $package = $packageModel->toCardArray();
        $related = HostingPackage::active()
            ->where('id', '!=', $packageModel->id)
            ->ordered()
            ->take(3)
            ->get()
            ->map(fn (HostingPackage $p) => $p->toCardArray())
            ->all();

        $setupServices = DigitalService::active()
            ->whereIn('category', ['hosting-setup', 'wordpress', 'migration', 'speed-optimization'])
            ->ordered()
            ->take(3)
            ->get();

        $disclosure = $affiliateService->getDisclosure();

        return view('page.hosting-detail', compact('packageModel', 'package', 'related', 'setupServices', 'disclosure'));
    }

    public function domainHub(
        HostingerDomainService $domainService,
        AffiliateService $affiliateService
    ) {
        $catalog = $domainService->getPricingCatalog(true);
        $extensions = $catalog['extensions'];
        $categories = DomainExtension::CATEGORIES;
        $disclosure = $affiliateService->getDisclosure();
        $seo = SeoPage::forKey('domain.index', [
            'meta_title' => 'Cek & Harga Domain Resmi Hostinger (.com, .id, .co.id) | Andrew.DevLog',
            'meta_description' => 'Bandingkan harga domain .com, .id, .co.id, .net, .org, dan lainnya dengan pengecekan ketersediaan real-time Hostinger API.',
        ]);

        return view('page.domain-landing', [
            'catalog' => $catalog,
            'extensions' => $extensions,
            'categories' => $categories,
            'activeExtension' => null,
            'disclosure' => $disclosure,
            'seo' => $seo,
            'hostingerDomainsUrl' => $domainService->getDomainsLandingUrl(),
        ]);
    }

    public function domainExtension(
        string $tld,
        HostingerDomainService $domainService,
        AffiliateService $affiliateService
    ) {
        $cleanTld = ltrim(strtolower(trim($tld)), '.');
        $catalog = $domainService->getPricingCatalog(true);
        $activeExtension = $catalog['by_tld'][$cleanTld] ?? null;

        if (!$activeExtension) {
            abort(404);
        }

        $seo = SeoPage::forKey('domain.' . $cleanTld, [
            'meta_title' => "Cek & Harga Domain .{$cleanTld} Resmi Hostinger | Andrew.DevLog",
            'meta_description' => "Cek ketersediaan nama domain .{$cleanTld} secara real-time, lihat perbandingan harga registrasi dan perpanjangan resmi Hostinger, lalu daftarkan langsung di Hostinger.",
        ]);

        return view('page.domain-landing', [
            'catalog' => $catalog,
            'extensions' => $catalog['extensions'],
            'categories' => DomainExtension::CATEGORIES,
            'activeExtension' => $activeExtension,
            'disclosure' => $affiliateService->getDisclosure(),
            'seo' => $seo,
            'hostingerDomainsUrl' => $domainService->getDomainsLandingUrl(),
        ]);
    }

    public function recommendHosting(Request $request, AiHostingRecommendationService $recommender): JsonResponse
    {
        $prompt = (string) $request->input('need', $request->input('prompt', ''));
        $result = $recommender->recommend($prompt);

        return response()->json($result, ($result['ok'] ?? false) ? 200 : 422);
    }
}
