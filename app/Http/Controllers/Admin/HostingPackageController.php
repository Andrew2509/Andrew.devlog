<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateLink;
use App\Models\HostingPackage;
use App\Services\HostingerHostingSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HostingPackageController extends Controller
{
    public function index(HostingerHostingSyncService $syncService)
    {
        $packages = HostingPackage::with('affiliateLink')
            ->orderBy('sort_order')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->get();

        $categories = HostingPackage::CATEGORIES;
        $lastSync = $packages->max('api_synced_at');

        return view('admin.hosting.index', compact('packages', 'categories', 'lastSync'));
    }

    public function create()
    {
        $categories = HostingPackage::CATEGORIES;
        $useCases = HostingPackage::USE_CASES;
        $affiliateLinks = AffiliateLink::orderBy('name')->get();
        $package = new HostingPackage([
            'category' => 'shared',
            'currency' => 'IDR',
            'billing_period_months' => 48,
            'is_active' => true,
            'sort_order' => 10,
        ]);

        return view('admin.hosting.create', compact('package', 'categories', 'useCases', 'affiliateLinks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePackage($request);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['name']);
        $data['pricing_source'] = $data['monthly_price'] !== null ? 'manual' : 'unconfigured';
        $data['manual_updated_at'] = $data['monthly_price'] !== null ? now() : null;

        HostingPackage::create($data);
        HostingerHostingSyncService::clearCatalogCache();

        return redirect()->route('admin.hosting.index')->with('success', 'Paket hosting berhasil ditambahkan.');
    }

    public function edit(HostingPackage $hosting)
    {
        $categories = HostingPackage::CATEGORIES;
        $useCases = HostingPackage::USE_CASES;
        $affiliateLinks = AffiliateLink::orderBy('name')->get();

        return view('admin.hosting.edit', [
            'package' => $hosting,
            'categories' => $categories,
            'useCases' => $useCases,
            'affiliateLinks' => $affiliateLinks,
        ]);
    }

    public function update(Request $request, HostingPackage $hosting): RedirectResponse
    {
        $data = $this->validatePackage($request, $hosting->id);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['name'], $hosting->id);

        if ($data['monthly_price'] !== $hosting->monthly_price || $data['renewal_monthly_price'] !== $hosting->renewal_monthly_price) {
            if ($data['monthly_price'] !== null) {
                $data['pricing_source'] = 'manual';
                $data['manual_updated_at'] = now();
            }
        }

        $hosting->update($data);
        HostingerHostingSyncService::clearCatalogCache();

        return redirect()->route('admin.hosting.index')->with('success', "Paket {$hosting->name} berhasil diperbarui.");
    }

    public function destroy(HostingPackage $hosting): RedirectResponse
    {
        $name = $hosting->name;
        $hosting->delete();
        HostingerHostingSyncService::clearCatalogCache();

        return redirect()->route('admin.hosting.index')->with('success', "Paket {$name} berhasil dihapus.");
    }

    public function toggle(HostingPackage $hosting, string $field): RedirectResponse
    {
        if (!in_array($field, ['is_active', 'is_featured', 'is_recommended'], true)) {
            abort(404);
        }

        $hosting->update([$field => !$hosting->{$field}]);
        HostingerHostingSyncService::clearCatalogCache();

        return back()->with('success', 'Status paket hosting diperbarui.');
    }

    public function syncCatalog(HostingerHostingSyncService $syncService): RedirectResponse
    {
        $result = $syncService->syncCatalog(true);

        if ($result['ok']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePackage(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'catalog_item_id' => 'nullable|string|max:120',
            'name' => 'required|string|max:140',
            'slug' => 'nullable|string|max:140',
            'category' => 'required|in:' . implode(',', array_keys(HostingPackage::CATEGORIES)),
            'tagline' => 'nullable|string|max:240',
            'description' => 'nullable|string|max:3000',
            'monthly_price' => 'nullable|integer|min:0',
            'normal_monthly_price' => 'nullable|integer|min:0',
            'renewal_monthly_price' => 'nullable|integer|min:0',
            'discount_percent' => 'nullable|integer|min:0|max:99',
            'billing_period_months' => 'nullable|integer|min:1|max:60',
            'storage' => 'nullable|string|max:120',
            'bandwidth' => 'nullable|string|max:120',
            'websites_limit' => 'nullable|string|max:120',
            'email_accounts' => 'nullable|string|max:120',
            'ssl_info' => 'nullable|string|max:120',
            'backup_info' => 'nullable|string|max:120',
            'database_info' => 'nullable|string|max:120',
            'cpu_info' => 'nullable|string|max:120',
            'ram_info' => 'nullable|string|max:120',
            'features_text' => 'nullable|string|max:4000',
            'recommended_for' => 'nullable|array',
            'use_case_summary' => 'nullable|string|max:500',
            'affiliate_link_id' => 'nullable|integer|exists:affiliate_links,id',
            'custom_referral_url' => 'nullable|url|max:500',
            'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:320',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $features = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['features_text'] ?? '')))
            ->map(static fn ($line) => trim(ltrim((string) $line, "-•* \t")))
            ->filter()
            ->values()
            ->all();

        return [
            'catalog_item_id' => $validated['catalog_item_id'] ?: null,
            'name' => trim($validated['name']),
            'slug' => Str::slug((string) ($validated['slug'] ?: $validated['name'])),
            'category' => $validated['category'],
            'tagline' => $validated['tagline'] ?: null,
            'description' => $validated['description'] ?: null,
            'currency' => 'IDR',
            'monthly_price' => $validated['monthly_price'] !== null && $validated['monthly_price'] !== '' ? (int) $validated['monthly_price'] : null,
            'normal_monthly_price' => $validated['normal_monthly_price'] !== null && $validated['normal_monthly_price'] !== '' ? (int) $validated['normal_monthly_price'] : null,
            'renewal_monthly_price' => $validated['renewal_monthly_price'] !== null && $validated['renewal_monthly_price'] !== '' ? (int) $validated['renewal_monthly_price'] : null,
            'discount_percent' => $validated['discount_percent'] !== null && $validated['discount_percent'] !== '' ? (int) $validated['discount_percent'] : null,
            'billing_period_months' => (int) ($validated['billing_period_months'] ?: 48),
            'storage' => $validated['storage'] ?: null,
            'bandwidth' => $validated['bandwidth'] ?: null,
            'websites_limit' => $validated['websites_limit'] ?: null,
            'email_accounts' => $validated['email_accounts'] ?: null,
            'ssl_info' => $validated['ssl_info'] ?: null,
            'backup_info' => $validated['backup_info'] ?: null,
            'database_info' => $validated['database_info'] ?: null,
            'cpu_info' => $validated['cpu_info'] ?: null,
            'ram_info' => $validated['ram_info'] ?: null,
            'features' => $features,
            'recommended_for' => array_values(array_intersect(
                (array) ($validated['recommended_for'] ?? []),
                array_keys(HostingPackage::USE_CASES)
            )),
            'use_case_summary' => $validated['use_case_summary'] ?: null,
            'affiliate_link_id' => $validated['affiliate_link_id'] ?: null,
            'custom_referral_url' => $validated['custom_referral_url'] ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'is_recommended' => $request->boolean('is_recommended'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'seo_title' => $validated['seo_title'] ?: null,
            'seo_description' => $validated['seo_description'] ?: null,
        ];
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'hosting-package';
        $candidate = $slug;
        $i = 2;

        while (
            HostingPackage::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $slug . '-' . $i++;
        }

        return $candidate;
    }
}
