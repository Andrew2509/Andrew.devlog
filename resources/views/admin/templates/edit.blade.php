@extends('layouts.admin')

@section('title', 'Edit Template - ' . $template->name . ' - Admin')
@section('header_title', 'Edit Template')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.templates.index') }}" class="text-slate-500 hover:text-slate-900">Template</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $template->name }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Edit Template"
    :subtitle="'Perbarui informasi dan konten template: ' . $template->name"
    :backUrl="route('admin.templates.index')"
    backLabel="Kembali ke Template"
>
    <x-slot:actions>
        <a href="{{ $template->content_type === 'link' ? $template->content : route('template.preview', $template->id) }}"
           target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Buka Demo</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

<div
    x-data="{
        contentType: @js(old('content_type', $template->content_type ?? 'link')),
        tags: @js(is_array($template->tags) ? $template->tags : []),
        tagInput: '',
        contentValue: @js(old('content', $template->content ?? '')),
        thumbUrl: @js(old('thumbnail_url', $template->thumbnail_url ?? '')),
        imgLoaded: false,

        init() {
            const oldTags = @js(old('tags'));
            if (oldTags) {
                try {
                    const parsed = JSON.parse(oldTags);
                    if (Array.isArray(parsed)) this.tags = parsed;
                } catch (e) {}
            }
        },
        addTag() {
            const val = this.tagInput.trim().replace(/,/g, '');
            if (val !== '' && !this.tags.includes(val)) {
                this.tags.push(val);
            }
            this.tagInput = '';
        },
        removeTag(index) {
            this.tags.splice(index, 1);
        },
        ensureProtocol() {
            if (this.contentType === 'link' && this.contentValue && !this.contentValue.startsWith('http://') && !this.contentValue.startsWith('https://') && this.contentValue.includes('.')) {
                this.contentValue = 'https://' + this.contentValue;
            }
        },
        getPreviewThumb() {
            if (this.thumbUrl) return this.thumbUrl;
            if (this.contentType === 'link' && (this.contentValue.startsWith('http://') || this.contentValue.startsWith('https://'))) {
                return `https://s.wordpress.com/mshots/v1/${encodeURIComponent(this.contentValue)}?w=800`;
            }
            return '';
        }
    }"
>
    <form action="{{ route('admin.templates.update', $template->id) }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf
        @method('PUT')

        <div class="lg:col-span-8 space-y-6">
            <div class="admin-card p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="admin-label">Nama Template <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" required value="{{ old('name', $template->name) }}"
                               class="admin-input @error('name') is-invalid @enderror">
                        @error('name')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="type" class="admin-label">Kategori Template <span class="text-red-500">*</span></label>
                        <select name="type" id="type" required class="admin-select @error('type') is-invalid @enderror">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($types as $key => $value)
                                <option value="{{ $key }}" {{ old('type', $template->type) === $key ? 'selected' : '' }}>{{ $value }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label class="admin-label">Tag Template <span class="text-slate-400 font-normal">(Tekan Enter atau Koma)</span></label>
                    <div class="min-h-[46px] px-3 py-2 rounded-xl border border-slate-300 bg-white focus-within:border-blue-600 focus-within:ring-3 focus-within:ring-blue-600/12 flex flex-wrap items-center gap-2 transition-all">
                        <template x-for="(tag, idx) in tags" :key="idx">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold">
                                <span x-text="tag"></span>
                                <button type="button" @click="removeTag(idx)" class="text-blue-400 hover:text-red-600 transition-colors" aria-label="Hapus tag">&times;</button>
                            </span>
                        </template>
                        <input
                            type="text"
                            x-model="tagInput"
                            @keydown.enter.prevent="addTag()"
                            @keydown.comma.prevent="addTag()"
                            @blur="addTag()"
                            placeholder="Tambah tag..."
                            class="flex-1 min-w-[160px] bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none py-0.5"
                        >
                    </div>
                    <input type="hidden" name="tags" :value="JSON.stringify(tags)">
                    @error('tags')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <label class="admin-label mb-0">Tipe & Konten Template <span class="text-red-500">*</span></label>
                        <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200 w-fit">
                            @foreach($contentTypes as $ctKey => $ctLabel)
                                <button
                                    type="button"
                                    @click="contentType = '{{ $ctKey }}'; imgLoaded = false;"
                                    :class="contentType === '{{ $ctKey }}' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                    class="px-3 py-1 rounded-md text-xs font-semibold transition-all"
                                >
                                    {{ $ctLabel }}
                                </button>
                            @endforeach
                        </div>
                        <input type="hidden" name="content_type" :value="contentType">
                    </div>

                    <template x-if="contentType === 'link'">
                        <div>
                            <input
                                type="url"
                                name="content"
                                x-model="contentValue"
                                required
                                @input="imgLoaded = false"
                                @blur="ensureProtocol()"
                                placeholder="https://example.com/demo"
                                class="admin-input font-mono text-xs @error('content') is-invalid @enderror"
                            >
                        </div>
                    </template>

                    <template x-if="contentType !== 'link'">
                        <div>
                            <textarea
                                name="content"
                                x-model="contentValue"
                                required
                                rows="9"
                                class="admin-textarea font-mono text-xs @error('content') is-invalid @enderror"
                            ></textarea>
                        </div>
                    </template>

                    @error('content')<p class="admin-error">{{ $message }}</p>@enderror

                    <div class="pt-2">
                        <label for="thumbnail_url" class="admin-label">Custom Thumbnail URL <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input
                            type="url"
                            name="thumbnail_url"
                            id="thumbnail_url"
                            x-model="thumbUrl"
                            @input="imgLoaded = false"
                            placeholder="https://example.com/thumbnail.jpg"
                            class="admin-input text-xs @error('thumbnail_url') is-invalid @enderror"
                        >
                        @error('thumbnail_url')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-6">
            <div class="admin-card p-6 space-y-4">
                <h2 class="font-display text-sm font-bold text-slate-900">Pengaturan Publikasi</h2>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Status Aktif</p>
                        <p class="text-[11px] text-slate-500">Tampilkan di katalog publik</p>
                    </div>
                    <input type="checkbox" name="status" value="1" {{ old('status', $template->status) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Buka di Tab Baru</p>
                        <p class="text-[11px] text-slate-500">Target blank saat demo diklik</p>
                    </div>
                    <input type="checkbox" name="is_new_tab" value="1" {{ old('is_new_tab', $template->is_new_tab) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <div class="pt-2 flex flex-col gap-2">
                    <button type="submit" class="admin-btn-primary w-full py-2.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                    <a href="{{ route('admin.templates.index') }}" class="admin-btn-secondary w-full">Kembali</a>
                </div>
            </div>

            <div class="admin-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-sm font-bold text-slate-900">Pratinjau Kartu</h2>
                    <span class="text-[11px] font-mono text-slate-400" x-text="contentType.toUpperCase()"></span>
                </div>

                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                    <div class="px-3 py-2 bg-slate-100 border-b border-slate-200 flex items-center gap-2">
                        <span class="flex gap-1">
                            <span class="w-2 h-2 rounded-full bg-red-400"></span>
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        </span>
                        <span class="flex-1 bg-white px-2 py-0.5 rounded text-[10px] font-mono text-slate-400 truncate border border-slate-200" x-text="contentType === 'link' ? (contentValue || 'https://...') : 'preview.local'"></span>
                    </div>
                    <div class="aspect-[16/10] relative flex items-center justify-center bg-slate-100 overflow-hidden">
                        <template x-if="getPreviewThumb()">
                            <img :src="getPreviewThumb()" alt="Preview" class="w-full h-full object-cover" @load="imgLoaded = true" x-on:error="imgLoaded = true; $el.style.display='none'">
                        </template>
                        <div x-show="!getPreviewThumb()" class="text-center p-4">
                            <i data-lucide="monitor" class="w-6 h-6 text-slate-300 mx-auto mb-1.5"></i>
                            <p class="text-[11px] text-slate-400">Belum ada pratinjau gambar.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
