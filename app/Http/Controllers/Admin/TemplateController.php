<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Template;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = Template::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }

        if ($type = trim((string) $request->query('type', ''))) {
            $query->where('type', $type);
        }

        if ($request->query('status') === '1') {
            $query->where('status', true);
        } elseif ($request->query('status') === '0') {
            $query->where('status', false);
        }

        $templates = $query->latest()->paginate(10)->withQueryString();
        $types = Template::getTypes();

        return view('admin.templates.index', compact('templates', 'types'));
    }

    public function create()
    {
        $types = Template::getTypes();
        $contentTypes = Template::getContentTypes();
        return view('admin.templates.create', compact('types', 'contentTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'content_type' => 'required|string|in:' . implode(',', array_keys(Template::getContentTypes())),
            'thumbnail_url' => 'nullable|url',
            'tags' => 'nullable|string',
            'status' => 'nullable',
            'is_new_tab' => 'nullable',
        ]);

        $tagsInput = $request->tags;
        $tags = is_string($tagsInput) ? (json_decode($tagsInput, true) ?? []) : (is_array($tagsInput) ? $tagsInput : []);

        if ($request->input('content_type') === 'link') {
            $request->validate(['content' => 'required|url']);
        } else {
            $request->validate(['content' => 'required|string']);
        }

        $content = $this->transformContent($request->input('content'), $request->input('content_type'));

        $template = Template::create([
            'name' => $request->name,
            'type' => $request->type,
            'tags' => array_values(array_filter(array_map('trim', $tags))),
            'content_type' => $request->input('content_type'),
            'content' => $content,
            'thumbnail_url' => $request->thumbnail_url,
            'status' => $request->boolean('status'),
            'is_new_tab' => $request->boolean('is_new_tab'),
        ]);

        return redirect()
            ->route('admin.templates.edit', $template->id)
            ->with('success', 'Template berhasil ditambahkan.');
    }

    public function edit(Template $template)
    {
        $types = Template::getTypes();
        $contentTypes = Template::getContentTypes();
        return view('admin.templates.edit', compact('template', 'types', 'contentTypes'));
    }

    public function update(Request $request, Template $template)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'content_type' => 'required|string|in:' . implode(',', array_keys(Template::getContentTypes())),
            'thumbnail_url' => 'nullable|url',
            'tags' => 'nullable|string',
            'status' => 'nullable',
            'is_new_tab' => 'nullable',
        ]);

        $tagsInput = $request->tags;
        $tags = is_string($tagsInput) ? (json_decode($tagsInput, true) ?? []) : (is_array($tagsInput) ? $tagsInput : []);

        if ($request->input('content_type') === 'link') {
            $request->validate(['content' => 'required|url']);
        } else {
            $request->validate(['content' => 'required|string']);
        }

        $content = $this->transformContent($request->input('content'), $request->input('content_type'));

        $template->update([
            'name' => $request->name,
            'type' => $request->type,
            'tags' => array_values(array_filter(array_map('trim', $tags))),
            'content_type' => $request->input('content_type'),
            'content' => $content,
            'thumbnail_url' => $request->thumbnail_url,
            'status' => $request->boolean('status'),
            'is_new_tab' => $request->boolean('is_new_tab'),
        ]);

        return redirect()->back()->with('success', 'Perubahan template berhasil disimpan.');
    }

    private function transformContent($content, $contentType)
    {
        if ($contentType !== 'link') {
            return $content;
        }

        $finalUrl = $content;

        if (str_contains($content, 'htmlcodex.com/') && !str_contains($content, 'htmlcodex.com/demo')) {
            try {
                $context = stream_context_create([
                    'http' => [
                        'method' => 'GET',
                        'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36\r\n" .
                            "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8\r\n",
                        'timeout' => 10,
                    ],
                ]);
                $html = @file_get_contents($content, false, $context);

                if ($html && preg_match('/href=["\'](https:\/\/htmlcodex\.com\/demo\/\?item=[0-9]+)["\']/i', $html, $matches)) {
                    $finalUrl = $matches[1];
                } elseif (preg_match('/htmlcodex\.com\/([^\/?]+)\/?$/i', $content, $matches)) {
                    $slug = str_replace('-website-template', '', $matches[1]);
                    $finalUrl = 'https://htmlcodex.com/demo/?template=' . $slug;
                }
            } catch (\Exception $e) {
                // Keep original URL on network block
            }
        }

        return $finalUrl;
    }

    public function destroy(Template $template)
    {
        $template->delete();
        return redirect()->route('admin.templates.index')->with('success', 'Template berhasil dihapus.');
    }
}
