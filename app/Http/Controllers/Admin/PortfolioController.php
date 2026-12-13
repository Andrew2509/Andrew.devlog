<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $query = Portfolio::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($category = trim((string) $request->query('category', ''))) {
            $query->where('category', $category);
        }

        if ($request->query('featured') === '1') {
            $query->where('is_featured', true);
        } elseif ($request->query('featured') === '0') {
            $query->where('is_featured', false);
        }

        $portfolios = $query->latest()->paginate(10)->withQueryString();
        $categories = Portfolio::select('category')->distinct()->orderBy('category')->pluck('category');

        return view('admin.portfolio.index', compact('portfolios', 'categories'));
    }

    public function create()
    {
        return view('admin.portfolio.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'image_type' => 'required|in:file,url',
            'image' => 'required_if:image_type,file|nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'image_url' => 'required_if:image_type,url|nullable|url',
            'description' => 'required|string',
            'link' => 'nullable|url',
        ]);

        if ($request->image_type === 'file' && $request->hasFile('image')) {
            $imagePath = $this->storePortfolioImage($request->file('image'));
        } else {
            $imagePath = $request->image_url;
        }

        Portfolio::create([
            'title' => $request->title,
            'slug' => $this->uniqueSlug($request->title),
            'category' => $request->category,
            'image' => $imagePath,
            'description' => $request->description,
            'link' => $request->link,
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil ditambahkan.');
    }

    public function edit(Portfolio $portfolio)
    {
        return view('admin.portfolio.edit', compact('portfolio'));
    }

    public function update(Request $request, Portfolio $portfolio)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'image_type' => 'required|in:file,url',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'image_url' => 'required_if:image_type,url|nullable|url',
            'description' => 'required|string',
            'link' => 'nullable|url',
        ]);

        $data = [
            'title' => $request->title,
            'slug' => $this->uniqueSlug($request->title, $portfolio->id),
            'category' => $request->category,
            'description' => $request->description,
            'link' => $request->link,
            'is_featured' => $request->boolean('is_featured'),
        ];

        if ($request->image_type === 'file' && $request->hasFile('image')) {
            $this->deleteLocalImage($portfolio->image);
            $data['image'] = $this->storePortfolioImage($request->file('image'));
        } elseif ($request->image_type === 'url' && $request->image_url) {
            $this->deleteLocalImage($portfolio->image);
            $data['image'] = $request->image_url;
        }

        $portfolio->update($data);

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil diperbarui.');
    }

    public function destroy(Portfolio $portfolio)
    {
        $this->deleteLocalImage($portfolio->image);
        $portfolio->delete();

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil dihapus.');
    }

    private function storePortfolioImage($image): string
    {
        $dir = public_path('assets/image/portfolios');
        File::ensureDirectoryExists($dir);

        $baseName = Str::slug(pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'portfolio';
        $ext = strtolower($image->getClientOriginalExtension() ?: 'png');
        $imageName = time() . '_' . Str::random(6) . '_' . $baseName . '.' . $ext;
        $image->move($dir, $imageName);

        return $imageName;
    }

    private function deleteLocalImage(?string $image): void
    {
        if (!$image || str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return;
        }

        $oldPath = public_path('assets/image/portfolios/' . ltrim($image, '/'));
        if (File::exists($oldPath)) {
            File::delete($oldPath);
        }
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'project';
        $slug = $base;
        $counter = 2;

        while (
            Portfolio::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
