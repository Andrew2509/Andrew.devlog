<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DomainExtension;
use App\Models\DomainSearchLog;
use App\Models\Setting;
use App\Services\HostingerDomainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DomainManagementController extends Controller
{
    public function index(Request $request, HostingerDomainService $service)
    {
        $logQuery = DomainSearchLog::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $logQuery->where(function ($q) use ($search) {
                $q->where('query', 'like', "%{$search}%")
                    ->orWhere('domain_label', 'like', "%{$search}%")
                    ->orWhere('error_code', 'like', "%{$search}%");
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            $logQuery->where('status', $status);
        }

        $logs = $logQuery->latest()->paginate(15)->withQueryString();
        $extensions = DomainExtension::ordered()->get();

        $stats = [
            'total_searches' => DomainSearchLog::count(),
            'searches_today' => DomainSearchLog::whereDate('created_at', today())->count(),
            'total_available' => (int) DomainSearchLog::sum('available_count'),
            'total_taken' => (int) DomainSearchLog::sum('taken_count'),
            'total_errors' => DomainSearchLog::where(function ($q) {
                $q->where('status', 'error')->orWhere('error_count', '>', 0);
            })->count(),
            'active_extensions' => $extensions->where('is_active', true)->count(),
            'total_extensions' => $extensions->count(),
            'synced_extensions' => $extensions->whereNotNull('api_synced_at')->count(),
        ];

        $topQueries = DomainSearchLog::select('domain_label', DB::raw('COUNT(*) as search_count'))
            ->groupBy('domain_label')
            ->orderByDesc('search_count')
            ->limit(6)
            ->get();

        $latestSync = $extensions->whereNotNull('api_synced_at')->max('api_synced_at');
        $lastSyncedHuman = $latestSync
            ? \Illuminate\Support\Carbon::parse($latestSync)->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : null;

        $apiConfigured = $service->hasApiToken();
        $tokenSource = $service->getTokenSource();
        $hasSettingsToken = trim((string) setting('hostinger_api_token', '')) !== '';
        $hasEnvToken = trim((string) config('services.hostinger.api_token', '')) !== '';
        $apiBaseUrl = $service->getBaseUrl();
        $apiTimeout = $service->getTimeout();
        $purchaseBaseUrl = setting('hostinger_purchase_base_url')
            ?: config('services.hostinger.purchase_base_url', 'https://www.hostinger.com/domain-name-search');
        $categories = DomainExtension::CATEGORIES;

        return view('admin.domains.index', compact(
            'logs',
            'extensions',
            'stats',
            'topQueries',
            'lastSyncedHuman',
            'apiConfigured',
            'tokenSource',
            'hasSettingsToken',
            'hasEnvToken',
            'apiBaseUrl',
            'apiTimeout',
            'purchaseBaseUrl',
            'categories'
        ));
    }

    public function syncPricing(HostingerDomainService $service)
    {
        $res = $service->syncCatalogPricing(true);

        if (!$res['ok']) {
            return redirect()->route('admin.domains.index')->with('error', $res['message']);
        }

        return redirect()->route('admin.domains.index')->with('success', $res['message']);
    }

    public function testConnection(Request $request, HostingerDomainService $service)
    {
        $res = $service->testConnection();

        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }

        return redirect()->route('admin.domains.index')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'hostinger_api_token' => 'nullable|string|max:500',
            'hostinger_api_base_url' => 'nullable|url|max:500',
            'hostinger_api_timeout' => 'nullable|integer|min:5|max:30',
            'hostinger_purchase_base_url' => 'nullable|url|max:1000',
        ]);

        if ($request->boolean('clear_hostinger_api_token')) {
            Setting::setValue('hostinger_api_token', '', 'hostinger');
        } elseif ($request->filled('hostinger_api_token')) {
            $cleanToken = trim((string) $request->input('hostinger_api_token'));
            $cleanToken = preg_replace('/^Authorization:\s*/i', '', $cleanToken);
            $cleanToken = preg_replace('/^Bearer\s+/i', '', (string) $cleanToken);
            Setting::setValue('hostinger_api_token', trim((string) $cleanToken), 'hostinger');
        }

        if ($request->has('hostinger_api_base_url')) {
            Setting::setValue(
                'hostinger_api_base_url',
                rtrim(trim((string) $request->input('hostinger_api_base_url')), '/'),
                'hostinger'
            );
        }

        if ($request->has('hostinger_api_timeout')) {
            $timeoutVal = $request->filled('hostinger_api_timeout')
                ? (string) max(5, min(30, (int) $request->input('hostinger_api_timeout')))
                : '';
            Setting::setValue('hostinger_api_timeout', $timeoutVal, 'hostinger');
        }

        if ($request->has('hostinger_purchase_base_url')) {
            Setting::setValue(
                'hostinger_purchase_base_url',
                trim((string) $request->input('hostinger_purchase_base_url')),
                'hostinger'
            );
        }

        Setting::clearCache();
        HostingerDomainService::forgetPricingCache();

        return redirect()->route('admin.domains.index')->with('success', 'Konfigurasi provider Hostinger API berhasil disimpan.');
    }

    public function storeExtension(Request $request)
    {
        $validated = $request->validate([
            'tld' => ['required', 'string', 'max:30', 'regex:/^\.?[a-zA-Z]{2,}(?:\.[a-zA-Z]{2,})?$/'],
            'category' => 'required|in:' . implode(',', array_keys(DomainExtension::CATEGORIES)),
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $cleanTld = ltrim(strtolower(trim($validated['tld'])), '.');
        if (DomainExtension::where('tld', $cleanTld)->exists()) {
            return redirect()->route('admin.domains.index')->with('error', "Ekstensi .{$cleanTld} sudah ada di daftar.");
        }

        DomainExtension::create([
            'tld' => $cleanTld,
            'label' => '.' . $cleanTld,
            'category' => $validated['category'],
            'is_active' => true,
            'is_popular' => $request->boolean('is_popular'),
            'is_supported_by_hostinger' => true,
            'sort_order' => (int) ($validated['sort_order'] ?? (DomainExtension::max('sort_order') + 1)),
            'currency' => 'IDR',
            'period' => 1,
            'period_unit' => 'year',
        ]);

        HostingerDomainService::forgetPricingCache();

        return redirect()->route('admin.domains.index')->with('success', "Ekstensi .{$cleanTld} berhasil ditambahkan. Klik Sinkronkan Harga untuk mengambil harga resminya dari Hostinger.");
    }

    public function updateExtension(Request $request, DomainExtension $extension)
    {
        $validated = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(DomainExtension::CATEGORIES)),
            'sort_order' => 'nullable|integer|min:0|max:999',
            'manual_registration_price' => 'nullable|integer|min:0|max:999999999',
            'manual_renewal_price' => 'nullable|integer|min:0|max:999999999',
            'manual_transfer_price' => 'nullable|integer|min:0|max:999999999',
            'manual_promo_label' => 'nullable|string|max:100',
            'manual_note' => 'nullable|string|max:255',
        ]);

        $manualReg = $validated['manual_registration_price'] ?? null;
        $manualRen = $validated['manual_renewal_price'] ?? null;
        $manualTrf = $validated['manual_transfer_price'] ?? null;

        $extension->update([
            'category' => $validated['category'],
            'sort_order' => (int) ($validated['sort_order'] ?? $extension->sort_order),
            'is_active' => $request->boolean('is_active'),
            'is_popular' => $request->boolean('is_popular'),
            'use_manual_pricing' => $request->boolean('use_manual_pricing'),
            'manual_registration_price' => $manualReg !== null && $manualReg > 0 ? $manualReg : null,
            'manual_renewal_price' => $manualRen !== null && $manualRen > 0 ? $manualRen : null,
            'manual_transfer_price' => $manualTrf !== null && $manualTrf > 0 ? $manualTrf : null,
            'manual_promo_label' => trim((string) ($validated['manual_promo_label'] ?? '')) ?: null,
            'manual_note' => trim((string) ($validated['manual_note'] ?? '')) ?: null,
            'manual_updated_at' => ($manualReg || $manualRen || $manualTrf) ? now() : $extension->manual_updated_at,
        ]);

        HostingerDomainService::forgetPricingCache();

        return redirect()->route('admin.domains.index')->with('success', "Pengaturan ekstensi {$extension->label} berhasil diperbarui.");
    }

    public function toggleExtension(Request $request, DomainExtension $extension)
    {
        $field = $request->input('field', 'is_active');
        if (!in_array($field, ['is_active', 'is_popular'], true)) {
            abort(404);
        }

        $extension->update([$field => !$extension->{$field}]);
        HostingerDomainService::forgetPricingCache();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, $field => (bool) $extension->fresh()->{$field}]);
        }

        return back()->with('success', "Status ekstensi {$extension->label} diperbarui.");
    }

    public function destroyLog(DomainSearchLog $log)
    {
        $log->delete();

        return redirect()->route('admin.domains.index')->with('success', 'Riwayat pencarian dihapus.');
    }
}
