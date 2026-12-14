<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Services\AiKnowledgeContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ServiceCategory::with('parent', 'children')->withCount('prices');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('order')->orderBy('name')->get();
        return view('admin.service-categories.index', compact('categories'));
    }

    public function create()
    {
        $parentCategories = ServiceCategory::whereNull('parent_id')->orderBy('order')->orderBy('name')->get();
        return view('admin.service-categories.create', compact('parentCategories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCategory($request);
        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $validated['slug'] = $this->uniqueSlug($request->input('slug') ?: $request->name);
        $validated['addons'] = $this->parseAddons((string) $request->input('addons_text', ''));
        $validated['faqs'] = $this->parseFaqs((string) $request->input('faqs_text', ''));
        $validated['terms'] = $this->parseTerms((string) $request->input('terms_text', ''));

        ServiceCategory::create($validated);
        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil ditambahkan.');
    }

    public function edit(ServiceCategory $serviceCategory)
    {
        $parentCategories = ServiceCategory::whereNull('parent_id')
            ->where('id', '!=', $serviceCategory->id)
            ->orderBy('order')
            ->orderBy('name')
            ->get();
        return view('admin.service-categories.edit', compact('serviceCategory', 'parentCategories'));
    }

    public function update(Request $request, ServiceCategory $serviceCategory)
    {
        $validated = $this->validateCategory($request);

        if (isset($validated['parent_id']) && (int) $validated['parent_id'] === $serviceCategory->id) {
            $validated['parent_id'] = null;
        }

        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : (bool) ($serviceCategory->is_active ?? true);

        $requestedSlug = trim((string) $request->input('slug', ''));
        $validated['slug'] = $requestedSlug !== ''
            ? $this->uniqueSlug($requestedSlug, $serviceCategory->id)
            : $this->uniqueSlug($request->name, $serviceCategory->id);

        if ($request->has('addons_text')) {
            $validated['addons'] = $this->parseAddons((string) $request->input('addons_text', ''));
        }
        if ($request->has('faqs_text')) {
            $validated['faqs'] = $this->parseFaqs((string) $request->input('faqs_text', ''));
        }
        if ($request->has('terms_text')) {
            $validated['terms'] = $this->parseTerms((string) $request->input('terms_text', ''));
        }

        $serviceCategory->update($validated);
        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil diperbarui.');
    }

    public function destroy(ServiceCategory $serviceCategory)
    {
        $serviceCategory->delete();
        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil dihapus.');
    }

    private function validateCategory(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:service_categories,id',
            'icon' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'short_summary' => 'nullable|string|max:500',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'image' => 'nullable|url|max:1000',
            'order' => 'nullable|integer|min:0',
        ]);
    }

    private function parseAddons(string $raw): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
        if (empty($lines)) {
            return null;
        }

        $items = [];
        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', $line));
            if ($parts[0] === '') {
                continue;
            }
            $items[] = [
                'name' => $parts[0],
                'desc' => $parts[1] ?? '',
                'price' => $parts[2] ?? 'Hubungi untuk estimasi',
            ];
        }

        return !empty($items) ? $items : null;
    }

    private function parseFaqs(string $raw): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
        if (empty($lines)) {
            return null;
        }

        $items = [];
        foreach ($lines as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
                continue;
            }
            $items[] = ['q' => $parts[0], 'a' => $parts[1]];
        }

        return !empty($items) ? $items : null;
    }

    private function parseTerms(string $raw): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));

        return !empty($lines) ? $lines : null;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $counter = 2;

        while (
            ServiceCategory::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
