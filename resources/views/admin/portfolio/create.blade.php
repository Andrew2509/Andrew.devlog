@extends('layouts.admin')

@section('title', 'Tambah Portfolio - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Project')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.portfolio.index') }}" class="text-slate-500 hover:text-slate-900">Portfolio</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Project</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Project Portfolio"
    subtitle="Publikasikan proyek digital terbaru lengkap dengan screenshot dan tautan live."
    :backUrl="route('admin.portfolio.index')"
    backLabel="Kembali ke Portfolio"
/>

<div
    class="max-w-4xl"
    x-data="{
        imageType: @js(old('image_type', 'file')),
        filePreview: '',
        urlPreview: @js(old('image_url', '')),
        onFileChange(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => { this.filePreview = ev.target.result; };
            reader.readAsDataURL(file);
        }
    }"
>
    <form action="{{ route('admin.portfolio.store') }}" method="POST" enctype="multipart/form-data" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="portfolio"
            title="✨ Isi Form Portfolio Otomatis dengan AI"
            description="Ceritakan singkat proyek yang telah dikerjakan. AI akan menyusun judul, kategori, deskripsi studi kasus, dan pengaturan featured secara otomatis."
            placeholder="Proyek pembuatan website company profile dan katalog produk untuk klinik kecantikan di Surabaya menggunakan Laravel dan Tailwind CSS, jadikan proyek unggulan di beranda."
            :examples="[
                'Web Company Profile + Katalog' => 'Proyek pembuatan website company profile dan katalog produk untuk brand kopi lokal menggunakan Laravel, Tailwind CSS, dan optimasi SEO, tandai sebagai featured.',
                'Sistem Manajemen Inventory' => 'Aplikasi web manajemen stok dan kasir untuk distributor bahan bangunan dengan laporan PDF/Excel dan multi-role admin.',
            ]"
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Left: Details --}}
            <div class="space-y-5">
                <div>
                    <label for="title" class="admin-label">Judul Proyek <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="title" required value="{{ old('title') }}"
                           class="admin-input @error('title') is-invalid @enderror"
                           placeholder="Contoh: SaaS Analytics Dashboard">
                    @error('title')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="category" class="admin-label">Kategori <span class="text-red-500">*</span></label>
                    <input type="text" name="category" id="category" required value="{{ old('category') }}"
                           class="admin-input @error('category') is-invalid @enderror"
                           placeholder="Contoh: Web Development, Mobile App, UI/UX">
                    @error('category')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="link" class="admin-label">Live Demo URL <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="url" name="link" id="link" value="{{ old('link') }}"
                           class="admin-input @error('link') is-invalid @enderror"
                           placeholder="https://example.com">
                    @error('link')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Right: Image Upload / URL --}}
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <label class="admin-label mb-0">Gambar Preview <span class="text-red-500">*</span></label>
                    <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200">
                        <button type="button" @click="imageType = 'file'"
                                :class="imageType === 'file' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Upload File</button>
                        <button type="button" @click="imageType = 'url'"
                                :class="imageType === 'url' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Link URL</button>
                    </div>
                    <input type="hidden" name="image_type" :value="imageType">
                </div>

                {{-- File Input --}}
                <div x-show="imageType === 'file'">
                    <label for="image" class="relative flex flex-col items-center justify-center w-full aspect-[4/3] rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100/70 hover:border-blue-400 transition-colors cursor-pointer overflow-hidden">
                        <template x-if="filePreview">
                            <img :src="filePreview" alt="Preview" class="absolute inset-0 w-full h-full object-cover">
                        </template>
                        <div x-show="!filePreview" class="text-center p-4">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-2.5">
                                <i data-lucide="upload" class="w-5 h-5"></i>
                            </div>
                            <p class="text-xs font-semibold text-slate-700">Klik untuk pilih gambar</p>
                            <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WebP (Maks. 4MB, rasio 4:3)</p>
                        </div>
                        <input type="file" name="image" id="image" class="hidden" accept="image/*" @change="onFileChange($event)">
                    </label>
                    @error('image')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                {{-- URL Input --}}
                <div x-show="imageType === 'url'" x-cloak class="space-y-3">
                    <input type="url" name="image_url" id="image_url" x-model="urlPreview"
                           class="admin-input @error('image_url') is-invalid @enderror"
                           placeholder="https://example.com/screenshot.jpg">
                    <div x-show="urlPreview" class="w-full aspect-[4/3] rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                        <img :src="urlPreview" alt="URL Preview" class="w-full h-full object-cover" x-on:error="$el.style.display='none'" x-on:load="$el.style.display='block'">
                    </div>
                    @error('image_url')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Description --}}
        <div>
            <label for="description" class="admin-label">Deskripsi Proyek <span class="text-red-500">*</span></label>
            <textarea name="description" id="description" required rows="4"
                      class="admin-textarea @error('description') is-invalid @enderror"
                      placeholder="Ceritakan ruang lingkup proyek, tantangan teknis, serta solusi yang dibangun...">{{ old('description') }}</textarea>
            @error('description')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        {{-- Featured Toggle --}}
        <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
            <div>
                <p class="text-sm font-semibold text-slate-900">Tandai sebagai Project Utama (Featured)</p>
                <p class="text-xs text-slate-500 mt-0.5">Proyek featured akan diprioritaskan pada showcase halaman beranda.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" name="is_featured" id="is_featured" value="1" class="sr-only peer" {{ old('is_featured') ? 'checked' : '' }}>
                <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-blue-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        {{-- Footer Actions --}}
        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.portfolio.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Terbitkan Project</span>
            </button>
        </div>
    </form>
</div>
@endsection
