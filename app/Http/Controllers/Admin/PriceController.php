<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Price;
use App\Models\ServiceCategory;
use App\Services\AiKnowledgeContextService;
use App\Services\PricingAuditAutoFixService;
use App\Services\PricingCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function index(Request $request, PricingCatalogService $catalog)
    {
        $query = Price::with('category');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cat) => $cat->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('service_category_id', $categoryId);
        }

        if ($request->query('filter') === 'popular') {
            $query->where('is_popular', true);
        } elseif ($request->query('filter') === 'joki') {
            $query->where('is_joki', true);
        } elseif ($request->query('filter') === 'home') {
            $query->where('is_visible_home', true);
        }

        $prices = $query->orderBy('order')->orderBy('price')->get();
        $categories = ServiceCategory::orderBy('order')->orderBy('name')->get();
        $auditIssues = $catalog->auditPriceIssues($prices);

        return view('admin.pricing.index', compact('prices', 'categories', 'auditIssues'));
    }

    public function create()
    {
        $categories = ServiceCategory::orderBy('order')->orderBy('name')->get();
        return view('admin.pricing.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatePriceRequest($request);
        $features = $this->parseLines((string) $request->input('features', ''));
        $exclusions = $this->parseLines((string) $request->input('exclusions', ''));

        if (empty($features) && ($request->boolean('is_visible_pricing') || $request->boolean('is_visible_home'))) {
            return back()->withInput()->withErrors([
                'features' => 'Paket yang dipublikasikan wajib memiliki minimal 1 fitur valid (bukan hanya tanda strip "-").',
            ]);
        }

        Price::create([
            'service_category_id' => $validated['service_category_id'],
            'service_group' => $validated['service_group'] ?? null,
            'service_name' => $validated['service_name'],
            'short_description' => $validated['short_description'] ?? null,
            'price' => $validated['price'],
            'price_type' => $validated['price_type'] ?? 'starting',
            'billing_cycle' => ($validated['billing_cycle'] ?? null) ?: null,
            'badge' => $validated['badge'] ?? null,
            'features' => $features,
            'exclusions' => !empty($exclusions) ? $exclusions : null,
            'estimated_timeline' => $validated['estimated_timeline'] ?? null,
            'warranty_info' => $validated['warranty_info'] ?? null,
            'button_text' => $validated['button_text'],
            'button_link' => $validated['button_link'],
            'order' => (int) ($validated['order'] ?? 0),
            'is_popular' => $request->boolean('is_popular'),
            'is_joki' => $request->boolean('is_joki'),
            'joki_service_slug' => $validated['joki_service_slug'] ?? null,
            'is_visible_home' => $request->boolean('is_visible_home'),
            'is_visible_pricing' => $request->boolean('is_visible_pricing'),
        ]);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.pricing.index')->with('success', 'Paket harga berhasil ditambahkan.');
    }

    public function edit(Price $pricing)
    {
        $categories = ServiceCategory::orderBy('order')->orderBy('name')->get();
        return view('admin.pricing.edit', compact('pricing', 'categories'));
    }

    public function update(Request $request, Price $pricing)
    {
        $validated = $this->validatePriceRequest($request);
        $features = $this->parseLines((string) $request->input('features', ''));
        $exclusions = $this->parseLines((string) $request->input('exclusions', ''));

        if (empty($features) && ($request->boolean('is_visible_pricing') || $request->boolean('is_visible_home'))) {
            return back()->withInput()->withErrors([
                'features' => 'Paket yang dipublikasikan wajib memiliki minimal 1 fitur valid (bukan hanya tanda strip "-").',
            ]);
        }

        $pricing->update([
            'service_category_id' => $validated['service_category_id'],
            'service_group' => $validated['service_group'] ?? null,
            'service_name' => $validated['service_name'],
            'short_description' => $validated['short_description'] ?? null,
            'price' => $validated['price'],
            'price_type' => $validated['price_type'] ?? ($pricing->price_type ?: 'starting'),
            'billing_cycle' => array_key_exists('billing_cycle', $validated) ? ($validated['billing_cycle'] ?: null) : $pricing->billing_cycle,
            'badge' => $validated['badge'] ?? null,
            'features' => $features,
            'exclusions' => !empty($exclusions) ? $exclusions : null,
            'estimated_timeline' => $validated['estimated_timeline'] ?? null,
            'warranty_info' => $validated['warranty_info'] ?? null,
            'button_text' => $validated['button_text'],
            'button_link' => $validated['button_link'],
            'order' => isset($validated['order']) ? (int) $validated['order'] : (int) ($pricing->order ?? 0),
            'is_popular' => $request->boolean('is_popular'),
            'is_joki' => $request->boolean('is_joki'),
            'joki_service_slug' => $validated['joki_service_slug'] ?? null,
            'is_visible_home' => $request->boolean('is_visible_home'),
            'is_visible_pricing' => $request->boolean('is_visible_pricing'),
        ]);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.pricing.index')->with('success', 'Paket harga berhasil diperbarui.');
    }

    public function toggleStatus(Price $pricing, $field)
    {
        if (!in_array($field, ['is_visible_home', 'is_visible_pricing', 'is_popular', 'is_joki'], true)) {
            return back()->with('error', 'Field tidak valid.');
        }

        $pricing->update([
            $field => !$pricing->$field,
        ]);

        AiKnowledgeContextService::forgetCache();

        return back()->with('success', 'Status paket berhasil diperbarui.');
    }

    public function destroy(Price $pricing)
    {
        $pricing->delete();
        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.pricing.index')->with('success', 'Paket harga berhasil dihapus.');
    }

    public function autoFixAudit(Request $request, PricingAuditAutoFixService $autoFix): JsonResponse
    {
        $validated = $request->validate([
            'price_id' => 'nullable|integer|exists:prices,id',
        ]);

        $result = $autoFix->autoFix(isset($validated['price_id']) ? (int) $validated['price_id'] : null);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    private function validatePriceRequest(Request $request): array
    {
        return $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'service_group' => 'nullable|string|max:100',
            'service_name' => 'required|string|max:255',
            'short_description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'price_type' => 'nullable|in:starting,fixed,custom',
            'billing_cycle' => 'nullable|in:one_time,monthly,yearly,per_project',
            'badge' => 'nullable|string|max:60',
            'features' => 'required|string',
            'exclusions' => 'nullable|string',
            'estimated_timeline' => 'nullable|string|max:120',
            'warranty_info' => 'nullable|string|max:120',
            'button_text' => 'required|string|max:255',
            'button_link' => 'required|string|max:255',
            'joki_service_slug' => 'nullable|string|max:255',
            'order' => 'nullable|integer|min:0|max:9999',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function parseLines(string $raw): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []),
            static fn (string $line) => $line !== '' && !preg_match('/^[-–—\s]+$/u', $line)
        ));
    }
}
