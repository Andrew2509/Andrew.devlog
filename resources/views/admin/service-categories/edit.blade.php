@extends('layouts.admin')

@section('title', 'Edit Kategori - ' . $serviceCategory->name . ' - Admin')
@section('header_title', 'Edit Kategori')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.service_categories.index') }}" class="text-slate-500 hover:text-slate-900">Kategori Layanan</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $serviceCategory->name }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Edit Kategori Layanan"
    :subtitle="'Perbarui pengaturan kategori: ' . $serviceCategory->name"
    :backUrl="route('admin.service_categories.index')"
    backLabel="Kembali ke Kategori"
/>

<div class="max-w-3xl" x-data="{ iconClass: @js(old('icon', $serviceCategory->icon ?: 'fas fa-layer-group')), imageUrl: @js(old('image', $serviceCategory->image ?? '')) }">
    <form action="{{ route('admin.service_categories.update', $serviceCategory) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="admin-label">Nama Kategori <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" required value="{{ old('name', $serviceCategory->name) }}"
                       class="admin-input @error('name') is-invalid @enderror">
                @error('name')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="parent_id" class="admin-label">Induk Kategori <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <select name="parent_id" id="parent_id" class="admin-select @error('parent_id') is-invalid @enderror">
                    <option value="">-- Kategori Utama (Tanpa Induk) --</option>
                    @foreach($parentCategories as $parent)
                        <option value="{{ $parent->id }}" {{ old('parent_id', $serviceCategory->parent_id) == $parent->id ? 'selected' : '' }}>
                            {{ $parent->name }}
                        </option>
                    @endforeach
                </select>
                @error('parent_id')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="icon" class="admin-label">Ikon (Font Awesome Class)</label>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center shrink-0">
                        <i :class="iconClass || 'fas fa-layer-group'"></i>
                    </div>
                    <input type="text" name="icon" id="icon" x-model="iconClass"
                           class="admin-input font-mono text-xs @error('icon') is-invalid @enderror">
                </div>
                @error('icon')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="order" class="admin-label">Urutan Tampil</label>
                <input type="number" name="order" id="order" min="0" value="{{ old('order', $serviceCategory->order) }}"
                       class="admin-input font-mono @error('order') is-invalid @enderror">
                @error('order')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div class="md:col-span-2">
                <label for="image" class="admin-label">URL Gambar Kategori <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <div class="flex flex-col sm:flex-row gap-4 items-start">
                    <div class="flex-1 w-full">
                        <input type="url" name="image" id="image" x-model="imageUrl"
                               class="admin-input @error('image') is-invalid @enderror"
                               placeholder="https://example.com/category-cover.jpg">
                        @error('image')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="w-28 h-20 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden flex items-center justify-center shrink-0">
                        <template x-if="imageUrl">
                            <img :src="imageUrl" alt="Preview" class="w-full h-full object-cover" x-on:error="$el.style.display='none'">
                        </template>
                        <i data-lucide="image" class="w-5 h-5 text-slate-400" x-show="!imageUrl"></i>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2">
                <label for="description" class="admin-label">Deskripsi Singkat</label>
                <textarea name="description" id="description" rows="4"
                          class="admin-textarea @error('description') is-invalid @enderror">{{ old('description', $serviceCategory->description) }}</textarea>
                @error('description')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.service_categories.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection
