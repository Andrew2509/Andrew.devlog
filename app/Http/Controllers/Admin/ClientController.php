<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $type = in_array($request->query('type'), ['partner', 'tech'], true)
            ? $request->query('type')
            : 'partner';

        $query = Client::where('type', $type);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%");
            });
        }

        $clients = $query->orderBy('order')->orderBy('name')->get();
        $partnerCount = Client::where('type', 'partner')->count();
        $techCount = Client::where('type', 'tech')->count();

        return view('admin.clients.index', compact('clients', 'type', 'partnerCount', 'techCount'));
    }

    public function create()
    {
        return view('admin.clients.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:partner,tech',
            'logo_type' => 'required|in:file,url',
            'logo' => 'required_if:logo_type,file|nullable|image|mimes:jpeg,png,jpg,svg,webp|max:2048',
            'logo_url' => 'required_if:logo_type,url|nullable|url',
            'url' => 'nullable|url',
            'is_active' => 'nullable',
            'order' => 'nullable|integer|min:0',
        ]);

        $data = [
            'name' => $request->name,
            'type' => $request->type,
            'url' => $request->url,
            'order' => (int) $request->input('order', 0),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->logo_type === 'file' && $request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('clients', 'public');
        } else {
            $data['logo'] = $request->logo_url;
        }

        Client::create($data);

        return redirect()
            ->route('admin.clients.index', ['type' => $request->type])
            ->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit(Client $client)
    {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:partner,tech',
            'logo_type' => 'required|in:file,url',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,svg,webp|max:2048',
            'logo_url' => 'required_if:logo_type,url|nullable|url',
            'url' => 'nullable|url',
            'is_active' => 'nullable',
            'order' => 'nullable|integer|min:0',
        ]);

        $data = [
            'name' => $request->name,
            'type' => $request->type,
            'url' => $request->url,
            'order' => (int) $request->input('order', 0),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->logo_type === 'file' && $request->hasFile('logo')) {
            if ($client->logo && !str_starts_with((string) $client->logo, 'http')) {
                Storage::disk('public')->delete($client->logo);
            }
            $data['logo'] = $request->file('logo')->store('clients', 'public');
        } elseif ($request->logo_type === 'url' && $request->logo_url) {
            if ($client->logo && !str_starts_with((string) $client->logo, 'http')) {
                Storage::disk('public')->delete($client->logo);
            }
            $data['logo'] = $request->logo_url;
        }

        $client->update($data);

        return redirect()
            ->route('admin.clients.index', ['type' => $client->type])
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Client $client)
    {
        $type = $client->type ?: 'partner';

        if ($client->logo && !str_starts_with((string) $client->logo, 'http')) {
            Storage::disk('public')->delete($client->logo);
        }
        $client->delete();

        return redirect()
            ->route('admin.clients.index', ['type' => $type])
            ->with('success', 'Data berhasil dihapus.');
    }

    public function toggle(Client $client, $field)
    {
        if ($field !== 'is_active') {
            return response()->json(['success' => false, 'message' => 'Field tidak valid.'], 422);
        }

        $client->update(['is_active' => !$client->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => (bool) $client->is_active,
        ]);
    }
}
