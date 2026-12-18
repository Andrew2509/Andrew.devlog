@extends('layouts.admin')

@section('title', 'Tambah Mitra / Teknologi - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Mitra / Teknologi')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.clients.index', ['type' => request('type', 'partner')]) }}" class="text-slate-500 hover:text-slate-900">Mitra & Teknologi</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Baru</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Mitra / Teknologi"
    subtitle="Tambahkan logo perusahaan mitra atau teknologi ke marquee beranda."
    :backUrl="route('admin.clients.index', ['type' => request('type', 'partner')])"
    backLabel="Kembali ke Daftar"
/>

<div
    class="max-w-3xl"
    x-data="{
        logoType: @js(old('logo_type', 'file')),
        filePreview: '',
        urlPreview: @js(old('logo_url', '')),
        onFileChange(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => { this.filePreview = ev.target.result; };
            reader.readAsDataURL(file);
        }
    }"
>
    <form action="{{ route('admin.clients.store') }}" method="POST" enctype="multipart/form-data" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="client"
            title="✨ Isi Form Mitra / Teknologi Otomatis dengan AI"
            description="Sebutkan nama teknologi atau perusahaan mitra yang ingin ditambahkan. AI akan memilih tipe, urutan, website resmi, dan status aktif secara otomatis."
            placeholder="Tambahkan teknologi Tailwind CSS sebagai tech stack di marquee beranda beserta website resminya."
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="admin-label">Nama <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" required value="{{ old('name') }}"
                       class="admin-input @error('name') is-invalid @enderror"
                       placeholder="Contoh: Laravel, Flutter, PT Contoh Digital">
                @error('name')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="type" class="admin-label">Tipe <span class="text-red-500">*</span></label>
                <select name="type" id="type" required class="admin-select @error('type') is-invalid @enderror">
                    <option value="partner" {{ old('type', request('type', 'partner')) === 'partner' ? 'selected' : '' }}>Mitra Global (Baris 1)</option>
                    <option value="tech" {{ old('type', request('type')) === 'tech' ? 'selected' : '' }}>Teknologi / Tech Stack (Baris 2)</option>
                </select>
                @error('type')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="order" class="admin-label">Urutan Tampil</label>
                <input type="number" name="order" id="order" min="0" value="{{ old('order', 0) }}"
                       class="admin-input font-mono @error('order') is-invalid @enderror">
                @error('order')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="url" class="admin-label">Website URL <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="url" name="url" id="url" value="{{ old('url') }}"
                       class="admin-input @error('url') is-invalid @enderror"
                       placeholder="https://example.com">
                @error('url')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Logo Source --}}
        <div class="pt-4 border-t border-slate-100 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <label class="admin-label mb-0">Logo <span class="text-red-500">*</span></label>
                <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200">
                    <button type="button" @click="logoType = 'file'"
                            :class="logoType === 'file' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Upload File</button>
                    <button type="button" @click="logoType = 'url'"
                            :class="logoType === 'url' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                            class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Link URL</button>
                </div>
                <input type="hidden" name="logo_type" :value="logoType">
            </div>

            <div x-show="logoType === 'file'">
                <label for="logo" class="relative flex flex-col items-center justify-center w-full h-44 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100/70 hover:border-blue-400 transition-colors cursor-pointer overflow-hidden p-4">
                    <template x-if="filePreview">
                        <img :src="filePreview" alt="Preview Logo" class="max-h-32 max-w-full object-contain">
                    </template>
                    <div x-show="!filePreview" class="text-center">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="upload" class="w-5 h-5"></i>
                        </div>
                        <p class="text-xs font-semibold text-slate-700">Klik untuk pilih file logo</p>
                        <p class="text-[11px] text-slate-400 mt-1">PNG, SVG, JPG, WebP (Maks. 2MB)</p>
                    </div>
                    <input id="logo" name="logo" type="file" class="hidden" accept="image/*" @change="onFileChange($event)">
                </label>
                @error('logo')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div x-show="logoType === 'url'" x-cloak class="space-y-3">
                <input type="url" name="logo_url" id="logo_url" x-model="urlPreview"
                       class="admin-input @error('logo_url') is-invalid @enderror"
                       placeholder="https://cdn.simpleicons.org/laravel/FF2D20">
                <div x-show="urlPreview" class="h-32 rounded-xl border border-slate-200 bg-white p-4 flex items-center justify-center">
                    <img :src="urlPreview" alt="Logo URL Preview" class="max-h-full max-w-full object-contain" x-on:error="$el.style.display='none'" x-on:load="$el.style.display='block'">
                </div>
                @error('logo_url')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Active Toggle --}}
        <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
            <div>
                <p class="text-sm font-semibold text-slate-900">Status Aktif</p>
                <p class="text-xs text-slate-500 mt-0.5">Tampilkan logo ini di halaman beranda segera setelah disimpan.</p>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', true) ? 'checked' : '' }}>
                <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-blue-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.clients.index', ['type' => request('type', 'partner')]) }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Data</span>
            </button>
        </div>
    </form>
</div>
@endsection
