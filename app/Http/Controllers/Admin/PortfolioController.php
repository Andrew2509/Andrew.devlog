<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Services\AiKnowledgeContextService;
use App\Services\PortfolioCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function index(Request $request, PortfolioCatalogService $catalog)
    {
        $query = Portfolio::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('technologies', 'like', "%{$search}%");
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

        if ($request->query('published') === '1') {
            $query->where(function ($q) {
                $q->where('is_published', true)->orWhereNull('is_published');
            });
        } elseif ($request->query('published') === '0') {
            $query->where('is_published', false);
        }

        if ($request->query('review') === '1') {
            $query->whereNotNull('needs_review_note')->where('needs_review_note', '!=', '');
        }

        $portfolios = $query->ordered()->paginate(12)->withQueryString();
        $categories = Portfolio::select('category')
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $allForAudit = Portfolio::ordered()->get();
        $auditIssues = $catalog->auditPortfolioIssues($allForAudit);

        return view('admin.portfolio.index', compact('portfolios', 'categories', 'auditIssues'));
    }

    public function create()
    {
        return view('admin.portfolio.create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $validated = $this->validatePortfolio($request, false);

        if (($validated['image_type'] ?? 'file') === 'file' && $request->hasFile('image')) {
            $imagePath = $this->storePortfolioImage($request->file('image'));
        } else {
            $imagePath = $validated['image_url'] ?? null;
        }

        $slugSource = trim((string) ($validated['slug'] ?? '')) !== ''
            ? $validated['slug']
            : $validated['title'];

        $gallery = $this->processGallery($request, []);

        Portfolio::create([
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug($slugSource),
            'category' => trim($validated['category']),
            'technologies' => $this->parseTechnologies($request->input('technologies')),
            'image' => $imagePath ?? '',
            'gallery' => $gallery,
            'short_description' => $this->nullableTrim($validated['short_description'] ?? null),
            'description' => $validated['description'],
            'problem_description' => $this->nullableTrim($validated['problem_description'] ?? null),
            'objectives' => $this->nullableTrim($validated['objectives'] ?? null),
            'solution_description' => $this->nullableTrim($validated['solution_description'] ?? null),
            'main_features' => $this->parseLineList($request->input('main_features')),
            'development_process' => $this->parseDevelopmentProcess($request->input('development_process')),
            'contribution' => $this->nullableTrim($validated['contribution'] ?? null),
            'link' => $this->nullableTrim($validated['link'] ?? null),
            'figma_url' => $this->nullableTrim($validated['figma_url'] ?? null),
            'completion_date' => $this->nullableTrim($validated['completion_date'] ?? null),
            'project_status' => $validated['project_status'] ?? 'completed',
            'seo_title' => $this->nullableTrim($validated['seo_title'] ?? null),
            'seo_description' => $this->nullableTrim($validated['seo_description'] ?? null),
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
            'display_order' => (int) ($validated['display_order'] ?? 0),
            'needs_review_note' => $this->nullableTrim($validated['needs_review_note'] ?? null),
        ]);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil ditambahkan.');
    }

    public function edit(Portfolio $portfolio)
    {
        return view('admin.portfolio.edit', array_merge(
            ['portfolio' => $portfolio],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Portfolio $portfolio)
    {
        $validated = $this->validatePortfolio($request, true);

        $slugSource = trim((string) ($validated['slug'] ?? '')) !== ''
            ? $validated['slug']
            : $validated['title'];

        $data = [
            'title' => $validated['title'],
            'slug' => $this->uniqueSlug($slugSource, $portfolio->id),
            'category' => trim($validated['category']),
            'description' => $validated['description'],
            'link' => $this->nullableTrim($validated['link'] ?? null),
            'is_featured' => $request->boolean('is_featured'),
        ];

        // Optional rich case-study fields: update whenever sent by form (preserves existing values for minimal payloads)
        if ($request->has('short_description')) {
            $data['short_description'] = $this->nullableTrim($validated['short_description'] ?? null);
        }
        if ($request->has('technologies')) {
            $data['technologies'] = $this->parseTechnologies($request->input('technologies'));
        }
        if ($request->has('problem_description')) {
            $data['problem_description'] = $this->nullableTrim($validated['problem_description'] ?? null);
        }
        if ($request->has('objectives')) {
            $data['objectives'] = $this->nullableTrim($validated['objectives'] ?? null);
        }
        if ($request->has('solution_description')) {
            $data['solution_description'] = $this->nullableTrim($validated['solution_description'] ?? null);
        }
        if ($request->has('main_features')) {
            $data['main_features'] = $this->parseLineList($request->input('main_features'));
        }
        if ($request->has('development_process')) {
            $data['development_process'] = $this->parseDevelopmentProcess($request->input('development_process'));
        }
        if ($request->has('contribution')) {
            $data['contribution'] = $this->nullableTrim($validated['contribution'] ?? null);
        }
        if ($request->has('figma_url')) {
            $data['figma_url'] = $this->nullableTrim($validated['figma_url'] ?? null);
        }
        if ($request->has('completion_date')) {
            $data['completion_date'] = $this->nullableTrim($validated['completion_date'] ?? null);
        }
        if ($request->has('project_status')) {
            $data['project_status'] = $validated['project_status'] ?: 'completed';
        }
        if ($request->has('seo_title')) {
            $data['seo_title'] = $this->nullableTrim($validated['seo_title'] ?? null);
        }
        if ($request->has('seo_description')) {
            $data['seo_description'] = $this->nullableTrim($validated['seo_description'] ?? null);
        }
        if ($request->has('is_published')) {
            $data['is_published'] = $request->boolean('is_published');
        }
        if ($request->has('display_order')) {
            $data['display_order'] = (int) ($validated['display_order'] ?? 0);
        }
        if ($request->has('needs_review_note')) {
            $data['needs_review_note'] = $this->nullableTrim($validated['needs_review_note'] ?? null);
        }

        if ($request->image_type === 'file' && $request->hasFile('image')) {
            $this->deleteLocalImage($portfolio->image);
            $data['image'] = $this->storePortfolioImage($request->file('image'));
        } elseif ($request->image_type === 'url' && $request->filled('image_url')) {
            $this->deleteLocalImage($portfolio->image);
            $data['image'] = $request->image_url;
        }

        if (
            $request->has('gallery_submitted')
            || $request->hasFile('gallery_files')
            || $request->has('gallery_existing')
            || $request->has('gallery_urls')
        ) {
            $data['gallery'] = $this->processGallery($request, is_array($portfolio->gallery) ? $portfolio->gallery : []);
        }

        $portfolio->update($data);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Portfolio $portfolio, string $field)
    {
        if (!in_array($field, ['is_featured', 'is_published'], true)) {
            abort(404);
        }

        $current = $field === 'is_published'
            ? ($portfolio->is_published === null ? true : (bool) $portfolio->is_published)
            : (bool) $portfolio->{$field};

        $portfolio->update([$field => !$current]);
        AiKnowledgeContextService::forgetCache();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                $field => (bool) $portfolio->fresh()->{$field},
            ]);
        }

        return back()->with('success', 'Status project berhasil diperbarui.');
    }

    public function destroy(Portfolio $portfolio)
    {
        $this->deleteLocalImage($portfolio->image);

        foreach (is_array($portfolio->gallery) ? $portfolio->gallery : [] as $item) {
            $path = is_array($item) ? ($item['path'] ?? null) : (is_string($item) ? $item : null);
            $this->deleteLocalImage($path);
        }

        $portfolio->delete();
        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.portfolio.index')->with('success', 'Project berhasil dihapus.');
    }

    private function formOptions(): array
    {
        return [
            'standardCategories' => Portfolio::STANDARD_CATEGORIES,
            'statuses' => Portfolio::PROJECT_STATUSES,
            'galleryDevices' => Portfolio::GALLERY_DEVICES,
            'suggestedTechnologies' => PortfolioCatalogService::suggestedTechnologies(),
        ];
    }

    private function validatePortfolio(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'category' => 'required|string|max:255',
            'image_type' => 'required|in:file,url',
            'image' => ($isUpdate ? 'nullable' : 'required_if:image_type,file|nullable') . '|image|mimes:jpeg,png,jpg,webp|max:4096',
            'image_url' => 'required_if:image_type,url|nullable|url|max:1000',
            'short_description' => 'nullable|string|max:1000',
            'description' => 'required|string',
            'problem_description' => 'nullable|string|max:3000',
            'objectives' => 'nullable|string|max:3000',
            'solution_description' => 'nullable|string|max:3000',
            'contribution' => 'nullable|string|max:2000',
            'link' => 'nullable|url|max:1000',
            'figma_url' => 'nullable|url|max:1000',
            'completion_date' => 'nullable|string|max:40',
            'project_status' => 'nullable|in:' . implode(',', array_keys(Portfolio::PROJECT_STATUSES)),
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
            'display_order' => 'nullable|integer|min:0|max:9999',
            'needs_review_note' => 'nullable|string|max:1500',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'gallery_urls.*' => 'nullable|url|max:1000',
        ]);
    }

    private function processGallery(Request $request, array $previousGallery): array
    {
        $validDevices = array_keys(Portfolio::GALLERY_DEVICES);
        $keptPaths = [];
        $result = [];

        // 1. Existing gallery items (allow editing caption/device or removing)
        $existingInput = $request->input('gallery_existing', []);
        if (is_array($existingInput)) {
            foreach ($existingInput as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $path = trim((string) ($item['path'] ?? ''));
                if ($path === '') {
                    continue;
                }
                if (!empty($item['remove'])) {
                    $this->deleteLocalImage($path);
                    continue;
                }
                $device = in_array($item['device'] ?? '', $validDevices, true) ? $item['device'] : 'desktop';
                $keptPaths[] = $path;
                $result[] = [
                    'path' => $path,
                    'caption' => trim((string) ($item['caption'] ?? '')),
                    'device' => $device,
                ];
            }
        }

        // Clean up any previous local gallery file that was dropped
        if ($request->has('gallery_submitted')) {
            foreach ($previousGallery as $prev) {
                $prevPath = is_array($prev) ? ($prev['path'] ?? null) : (is_string($prev) ? $prev : null);
                if ($prevPath && !in_array($prevPath, $keptPaths, true)) {
                    $this->deleteLocalImage($prevPath);
                }
            }
        }

        // 2. Newly uploaded gallery files
        $uploadedFiles = $request->file('gallery_files', []);
        $fileCaptions = $request->input('gallery_file_captions', []);
        $fileDevices = $request->input('gallery_file_devices', []);

        if (is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $idx => $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $stored = $this->storePortfolioImage($file);
                $device = in_array($fileDevices[$idx] ?? '', $validDevices, true) ? $fileDevices[$idx] : 'desktop';
                $result[] = [
                    'path' => $stored,
                    'caption' => trim((string) ($fileCaptions[$idx] ?? '')),
                    'device' => $device,
                ];
            }
        }

        // 3. External gallery URLs
        $urlInputs = $request->input('gallery_urls', []);
        $urlCaptions = $request->input('gallery_url_captions', []);
        $urlDevices = $request->input('gallery_url_devices', []);

        if (is_array($urlInputs)) {
            foreach ($urlInputs as $idx => $url) {
                $cleanUrl = trim((string) $url);
                if ($cleanUrl === '' || !filter_var($cleanUrl, FILTER_VALIDATE_URL)) {
                    continue;
                }
                $device = in_array($urlDevices[$idx] ?? '', $validDevices, true) ? $urlDevices[$idx] : 'desktop';
                $result[] = [
                    'path' => $cleanUrl,
                    'caption' => trim((string) ($urlCaptions[$idx] ?? '')),
                    'device' => $device,
                ];
            }
        }

        return array_values($result);
    }

    private function parseTechnologies(mixed $raw): array
    {
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $str = trim((string) $raw);
            if ($str === '') {
                return [];
            }
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                $items = $decoded;
            } else {
                $items = preg_split('/[\r\n,]+/', $str) ?: [];
            }
        }

        $clean = [];
        $seen = [];
        foreach ($items as $item) {
            $val = trim((string) $item);
            if ($val === '') {
                continue;
            }
            $key = mb_strtolower($val);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = Str::limit($val, 50, '');
        }

        return array_slice($clean, 0, 20);
    }

    private function parseLineList(mixed $raw): array
    {
        if (is_array($raw)) {
            $lines = $raw;
        } else {
            $lines = preg_split('/\R+/', (string) $raw) ?: [];
        }

        return array_values(array_filter(array_map(
            static fn ($line) => trim(ltrim(trim((string) $line), "-*• ")),
            $lines
        )));
    }

    private function parseDevelopmentProcess(mixed $raw): array
    {
        if (is_array($raw)) {
            $steps = [];
            foreach ($raw as $idx => $item) {
                if (is_array($item)) {
                    $title = trim((string) ($item['title'] ?? ''));
                    $desc = trim((string) ($item['desc'] ?? $item['description'] ?? ''));
                    if ($title !== '' || $desc !== '') {
                        $steps[] = [
                            'step' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                            'title' => $title ?: ('Tahap ' . ($idx + 1)),
                            'desc' => $desc,
                        ];
                    }
                }
            }
            return $steps;
        }

        $lines = preg_split('/\R+/', (string) $raw) ?: [];
        $steps = [];
        $num = 1;
        foreach ($lines as $line) {
            $trimmed = trim((string) $line);
            if ($trimmed === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $trimmed, 2));
            $title = trim(preg_replace('/^\d+[\.\)\-:\s]+/', '', $parts[0] ?? ''));
            $desc = $parts[1] ?? '';
            if ($title === '' && $desc === '') {
                continue;
            }
            $steps[] = [
                'step' => str_pad((string) $num++, 2, '0', STR_PAD_LEFT),
                'title' => $title ?: ('Tahap ' . ($num - 1)),
                'desc' => $desc,
            ];
        }

        return $steps;
    }

    private function nullableTrim(?string $value): ?string
    {
        $trimmed = trim((string) $value);
        return $trimmed === '' ? null : $trimmed;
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

        $cleanName = ltrim(str_replace('portfolios/', '', ltrim($image, '/')), '/');
        $oldPath = public_path('assets/image/portfolios/' . $cleanName);
        if (File::exists($oldPath)) {
            File::delete($oldPath);
        }
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'project';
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
