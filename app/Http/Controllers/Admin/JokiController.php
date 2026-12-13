<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiPackage;
use App\Models\JokiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JokiController extends Controller
{
    public function index(Request $request)
    {
        $query = JokiService::withCount('packages');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('desc', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $services = $query->orderBy('order')->orderBy('title')->get();

        return view('admin.joki.index', compact('services'));
    }

    public function createService()
    {
        return view('admin.joki.create_service');
    }

    public function storeService(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'desc' => 'required|string',
            'icon' => 'required|string|max:255',
            'price' => 'nullable|string|max:255',
            'order' => 'required|integer|min:0',
        ]);

        $data = $request->only(['title', 'desc', 'icon', 'price', 'order']);
        $data['slug'] = $this->uniqueSlug($request->title);

        JokiService::create($data);

        return redirect()->route('admin.joki.index')->with('success', 'Layanan Joki berhasil ditambahkan.');
    }

    public function editService(JokiService $service)
    {
        return view('admin.joki.edit_service', compact('service'));
    }

    public function updateService(Request $request, JokiService $service)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'desc' => 'required|string',
            'icon' => 'required|string|max:255',
            'price' => 'nullable|string|max:255',
            'order' => 'required|integer|min:0',
        ]);

        $data = $request->only(['title', 'desc', 'icon', 'price', 'order']);
        $data['slug'] = $this->uniqueSlug($request->title, $service->id);

        $service->update($data);

        return redirect()->route('admin.joki.index')->with('success', 'Layanan Joki berhasil diperbarui.');
    }

    public function destroyService(JokiService $service)
    {
        $service->delete();
        return redirect()->route('admin.joki.index')->with('success', 'Layanan Joki berhasil dihapus.');
    }

    // Package Methods
    public function indexPackages(JokiService $service)
    {
        $packages = $service->packages;
        return view('admin.joki.packages.index', compact('service', 'packages'));
    }

    public function createPackage(JokiService $service)
    {
        return view('admin.joki.packages.create', compact('service'));
    }

    public function storePackage(Request $request, JokiService $service)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|string|max:255',
            'desc' => 'nullable|string|max:500',
            'features' => 'required|string',
            'order' => 'required|integer|min:0',
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $request->features))));

        $service->packages()->create([
            'title' => $request->title,
            'desc' => $request->desc,
            'price' => $request->price,
            'features' => $features,
            'order' => $request->order,
        ]);

        return redirect()->route('admin.joki.packages.index', $service)->with('success', 'Paket Joki berhasil ditambahkan.');
    }

    public function editPackage(JokiService $service, JokiPackage $package)
    {
        abort_if((int) $package->joki_service_id !== (int) $service->id, 404);
        return view('admin.joki.packages.edit', compact('service', 'package'));
    }

    public function updatePackage(Request $request, JokiService $service, JokiPackage $package)
    {
        abort_if((int) $package->joki_service_id !== (int) $service->id, 404);

        $request->validate([
            'title' => 'required|string|max:255',
            'price' => 'required|string|max:255',
            'desc' => 'nullable|string|max:500',
            'features' => 'required|string',
            'order' => 'required|integer|min:0',
        ]);

        $features = array_values(array_filter(array_map('trim', explode("\n", $request->features))));

        $package->update([
            'title' => $request->title,
            'desc' => $request->desc,
            'price' => $request->price,
            'features' => $features,
            'order' => $request->order,
        ]);

        return redirect()->route('admin.joki.packages.index', $service)->with('success', 'Paket Joki berhasil diperbarui.');
    }

    public function destroyPackage(JokiService $service, JokiPackage $package)
    {
        abort_if((int) $package->joki_service_id !== (int) $service->id, 404);

        $package->delete();
        return redirect()->route('admin.joki.packages.index', $service)->with('success', 'Paket Joki berhasil dihapus.');
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'joki-service';
        $slug = $base;
        $counter = 2;

        while (
            JokiService::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
