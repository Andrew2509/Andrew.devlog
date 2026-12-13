<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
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
        $parentCategories = ServiceCategory::whereNull('parent_id')->orderBy('name')->get();
        return view('admin.service-categories.create', compact('parentCategories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:service_categories,id',
            'icon' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|url|max:1000',
            'order' => 'nullable|integer|min:0',
        ]);

        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['slug'] = $this->uniqueSlug($request->name);

        ServiceCategory::create($validated);

        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil ditambahkan.');
    }

    public function edit(ServiceCategory $serviceCategory)
    {
        $parentCategories = ServiceCategory::whereNull('parent_id')
            ->where('id', '!=', $serviceCategory->id)
            ->orderBy('name')
            ->get();
        return view('admin.service-categories.edit', compact('serviceCategory', 'parentCategories'));
    }

    public function update(Request $request, ServiceCategory $serviceCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:service_categories,id',
            'icon' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|url|max:1000',
            'order' => 'nullable|integer|min:0',
        ]);

        if (isset($validated['parent_id']) && (int) $validated['parent_id'] === $serviceCategory->id) {
            $validated['parent_id'] = null;
        }

        $validated['order'] = (int) ($validated['order'] ?? 0);
        $validated['slug'] = $this->uniqueSlug($request->name, $serviceCategory->id);

        $serviceCategory->update($validated);

        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil diperbarui.');
    }

    public function destroy(ServiceCategory $serviceCategory)
    {
        $serviceCategory->delete();
        return redirect()->route('admin.service_categories.index')
            ->with('success', 'Kategori layanan berhasil dihapus.');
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
