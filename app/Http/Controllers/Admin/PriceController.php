<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Price;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function index(Request $request)
    {
        $query = Price::with('category');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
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

        $prices = $query->orderBy('price')->get();
        $categories = ServiceCategory::orderBy('name')->get();

        return view('admin.pricing.index', compact('prices', 'categories'));
    }

    public function create()
    {
        $categories = ServiceCategory::orderBy('name')->get();
        return view('admin.pricing.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'features' => 'required|string',
            'button_text' => 'required|string|max:255',
            'button_link' => 'required|string|max:255',
            'joki_service_slug' => 'nullable|string|max:255',
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $request->features))));

        Price::create([
            'service_category_id' => $request->service_category_id,
            'service_name' => $request->service_name,
            'price' => $request->price,
            'features' => $features,
            'button_text' => $request->button_text,
            'button_link' => $request->button_link,
            'is_popular' => $request->boolean('is_popular'),
            'is_joki' => $request->boolean('is_joki'),
            'joki_service_slug' => $request->joki_service_slug,
            'is_visible_home' => $request->boolean('is_visible_home'),
            'is_visible_pricing' => $request->boolean('is_visible_pricing'),
        ]);

        return redirect()->route('admin.pricing.index')->with('success', 'Paket harga berhasil ditambahkan.');
    }

    public function edit(Price $pricing)
    {
        $categories = ServiceCategory::orderBy('name')->get();
        return view('admin.pricing.edit', compact('pricing', 'categories'));
    }

    public function update(Request $request, Price $pricing)
    {
        $request->validate([
            'service_category_id' => 'required|exists:service_categories,id',
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'features' => 'required|string',
            'button_text' => 'required|string|max:255',
            'button_link' => 'required|string|max:255',
            'joki_service_slug' => 'nullable|string|max:255',
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $request->features))));

        $pricing->update([
            'service_category_id' => $request->service_category_id,
            'service_name' => $request->service_name,
            'price' => $request->price,
            'features' => $features,
            'button_text' => $request->button_text,
            'button_link' => $request->button_link,
            'is_popular' => $request->boolean('is_popular'),
            'is_joki' => $request->boolean('is_joki'),
            'joki_service_slug' => $request->joki_service_slug,
            'is_visible_home' => $request->boolean('is_visible_home'),
            'is_visible_pricing' => $request->boolean('is_visible_pricing'),
        ]);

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

        return back()->with('success', 'Status paket berhasil diperbarui.');
    }

    public function destroy(Price $pricing)
    {
        $pricing->delete();
        return redirect()->route('admin.pricing.index')->with('success', 'Paket harga berhasil dihapus.');
    }
}
