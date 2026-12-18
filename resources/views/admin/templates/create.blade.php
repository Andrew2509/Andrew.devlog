@extends('layouts.admin')

@section('title', 'Tambah Template - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Template')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.templates.index') }}" class="text-slate-500 hover:text-slate-900">Template</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Template</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Template Baru"
    subtitle="Tambahkan link demo, kode HTML, atau teks template lengkap dengan pratinjau langsung."
    :backUrl="route('admin.templates.index')"
    backLabel="Kembali ke Template"
/>

<div
    x-data="{
        contentType: @js(old('content_type', 'link')),
        tags: [],
        tagInput: '',
        contentValue: @js(old('content', '')),
        thumbUrl: @js(old('thumbnail_url', '')),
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
        },
        applyAiFields(fields) {
            if (!fields || typeof fields !== 'object') return;
            if (fields.content_type) {
                this.contentType = String(fields.content_type);
                this.imgLoaded = false;
            }
            if (Array.isArray(fields.tags)) {
                this.tags = fields.tags.map((t) => String(t).trim()).filter(Boolean);
            } else if (typeof fields.tags === 'string') {
                try {
                    const parsed = JSON.parse(fields.tags);
                    if (Array.isArray(parsed)) this.tags = parsed;
                } catch {}
            }
            if (fields.content !== undefined) {
                this.contentValue = String(fields.content ?? '');
                this.imgLoaded = false;
            }
            if (fields.thumbnail_url !== undefined) {
                this.thumbUrl = String(fields.thumbnail_url ?? '');
                this.imgLoaded = false;
            }
        }
    }"
>
    <form action="{{ route('admin.templates.store') }}" method="POST" @ai-autofill:applied="applyAiFields($event.detail.fields)" @ai-autofill:cleared="applyAiFields($event.detail.snapshot)" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf

        {{-- Left Main Form --}}
        <div class="lg:col-span-8 space-y-6">
            <x-admin.ai-autofill
                form-type="template"
                title="✨ Isi Form Template Otomatis dengan AI"
                description="Deskripsikan template website yang ingin ditambahkan. AI akan mengisi nama, kategori, tag, tipe konten, hingga kode HTML pratinjau secara otomatis."
                placeholder="Buatkan template Landing Page modern untuk agensi kreatif dengan warna biru bersih, responsif, dan langsung sertakan kode HTML pratinjau yang rapi."
                :examples="[
                    'HTML Landing Page Agensi' => 'Buatkan template Landing Page modern untuk agensi kreatif dengan warna biru bersih, section hero, layanan, dan CTA WhatsApp dalam bentuk HTML pratinjau.',
                    'Template Company Profile' => 'Template Company Profile minimalis untuk firma konsultasi bisnis dengan tag Modern, Corporate, Responsive dalam format HTML.',
                ]"
            />

            <div class="admin-card p-6 sm:p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="admin-label">Nama Template <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" required value="{{ old('name') }}"
                               class="admin-input @error('name') is-invalid @enderror"
                               placeholder="Contoh: SaaS Landing Pro">
                        @error('name')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="type" class="admin-label">Kategori Template <span class="text-red-500">*</span></label>
                        <select name="type" id="type" required class="admin-select @error('type') is-invalid @enderror">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($types as $key => $value)
                                <option value="{{ $key }}" {{ old('type') === $key ? 'selected' : '' }}>{{ $value }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Interactive Tag Chips --}}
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
                            placeholder="Modern, Responsive, SaaS..."
                            class="flex-1 min-w-[160px] bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none py-0.5"
                        >
                    </div>
                    <input type="hidden" name="tags" :value="JSON.stringify(tags)">
                    @error('tags')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                {{-- Content Type Tabs --}}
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
                        <div class="space-y-4">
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
                                <p class="admin-help">Tempel URL demo website. Snapshot pratinjau akan dibuat otomatis jika thumbnail custom kosong.</p>
                            </div>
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
                                :placeholder="contentType === 'html' ? '<!DOCTYPE html>\n<html>...</html>' : 'Tulis konten teks template...'"
                            ></textarea>
                            <p class="admin-help">Konten dapat dipratinjau melalui endpoint <code class="font-mono">/template/preview/{id}</code>.</p>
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

        {{-- Right Sidebar: Publish Settings + Live Preview --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="admin-card p-6 space-y-4">
                <h2 class="font-display text-sm font-bold text-slate-900">Pengaturan Publikasi</h2>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Status Aktif</p>
                        <p class="text-[11px] text-slate-500">Tampilkan di katalog publik</p>
                    </div>
                    <input type="checkbox" name="status" value="1" {{ old('status', true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Buka di Tab Baru</p>
                        <p class="text-[11px] text-slate-500">Target blank saat demo diklik</p>
                    </div>
                    <input type="checkbox" name="is_new_tab" value="1" {{ old('is_new_tab', true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <div class="pt-2 flex flex-col gap-2">
                    <button type="submit" class="admin-btn-primary w-full py-2.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Template</span>
                    </button>
                    <a href="{{ route('admin.templates.index') }}" class="admin-btn-secondary w-full">Batal</a>
                </div>
            </div>

            {{-- Live Browser Preview --}}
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
                            <p class="text-[11px] text-slate-400">Masukkan URL demo atau thumbnail untuk melihat pratinjau.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
