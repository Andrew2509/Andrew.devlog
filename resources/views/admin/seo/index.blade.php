@extends('layouts.admin')

@section('title', 'SEO Management - Admin')
@section('header_title', 'SEO Management')

@section('admin_content')
<div class="space-y-6">
    <div>
        <h1 class="font-display text-2xl font-bold text-slate-900">SEO Management</h1>
        <p class="text-sm text-slate-500 mt-0.5">Kelola meta title, meta description, Open Graph, dan canonical untuk halaman marketplace `/domain-hosting`, `/hosting/*`, `/domain/*`, dan `/jasa-website`.</p>
    </div>

    <div class="space-y-4">
        @foreach($pages as $page)
            <form action="{{ route('admin.seo.update', $page) }}" method="POST" class="admin-card p-5 space-y-4">
                @csrf
                @method('PUT')
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <span class="font-mono text-xs font-bold text-blue-600">{{ $page->path }}</span>
                        <span class="text-[11px] text-slate-400 ml-2">({{ $page->label }} · {{ $page->route_key }})</span>
                    </div>
                    <a href="{{ url($page->path) }}" target="_blank" class="text-xs font-semibold text-slate-500 hover:text-blue-600">Buka Halaman &rarr;</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="admin-label">Meta Title *</label>
                        <input type="text" name="meta_title" value="{{ $page->meta_title }}" required class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Robots</label>
                        <input type="text" name="robots" value="{{ $page->robots ?: 'index, follow' }}" class="admin-input font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="admin-label">Meta Description</label>
                        <textarea name="meta_description" rows="2" class="admin-textarea">{{ $page->meta_description }}</textarea>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-xs font-semibold cursor-pointer">Simpan SEO</button>
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
