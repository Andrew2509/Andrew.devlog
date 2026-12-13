@extends('layouts.admin')

@section('title', 'Tambah Paket Harga - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Paket Harga')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.pricing.index') }}" class="text-slate-500 hover:text-slate-900">Paket Harga</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Paket</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Paket Harga Baru"
    subtitle="Definisikan kategori layanan, harga paket, daftar fitur, serta visibilitas tampilan."
    :backUrl="route('admin.pricing.index')"
    backLabel="Kembali ke Paket Harga"
/>

<div class="max-w-4xl" x-data="{ isJoki: {{ old('is_joki') ? 'true' : 'false' }} }">
    <form action="{{ route('admin.pricing.store') }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-5">
                <div>
                    <label for="service_category_id" class="admin-label">Kategori Layanan <span class="text-red-500">*</span></label>
                    <select name="service_category_id" id="service_category_id" required class="admin-select @error('service_category_id') is-invalid @enderror">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('service_category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('service_category_id')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="service_name" class="admin-label">Nama Paket / Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="service_name" id="service_name" required value="{{ old('service_name') }}"
                           class="admin-input @error('service_name') is-invalid @enderror"
                           placeholder="Contoh: Landing Page Profesional">
                    @error('service_name')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="price" class="admin-label">Harga (IDR) <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-500">Rp</span>
                        <input type="number" name="price" id="price" required min="0" value="{{ old('price', 0) }}"
                               class="admin-input pl-10 font-mono @error('price') is-invalid @enderror"
                               placeholder="500000">
                    </div>
                    @error('price')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="button_text" class="admin-label">Teks Tombol CTA <span class="text-red-500">*</span></label>
                        <input type="text" name="button_text" id="button_text" required value="{{ old('button_text', 'Pesan Sekarang') }}"
                               class="admin-input @error('button_text') is-invalid @enderror">
                        @error('button_text')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="button_link" class="admin-label">Link Tombol <span class="text-red-500">*</span></label>
                        <input type="text" name="button_link" id="button_link" required value="{{ old('button_link', '/pesan') }}"
                               class="admin-input font-mono text-xs @error('button_link') is-invalid @enderror">
                        @error('button_link')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-col">
                <label for="features" class="admin-label">Daftar Fitur Paket <span class="text-red-500">*</span></label>
                <textarea name="features" id="features" required rows="11"
                          class="admin-textarea flex-1 @error('features') is-invalid @enderror"
                          placeholder="Custom Domain & SSL&#10;Desain Responsif Mobile-First&#10;Revisi Desain 2x&#10;Integrasi WhatsApp...">{{ old('features') }}</textarea>
                <p class="admin-help">Tulis satu fitur per baris. Setiap baris tampil sebagai poin ceklis.</p>
                @error('features')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Visibility & Behavior Flags --}}
        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Pengaturan Visibilitas & Alur</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Paket Populer</p>
                        <p class="text-[11px] text-slate-500">Highlight utama</p>
                    </div>
                    <input type="checkbox" name="is_popular" value="1" {{ old('is_popular') ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Tampil Beranda</p>
                        <p class="text-[11px] text-slate-500">Muncul di homepage</p>
                    </div>
                    <input type="checkbox" name="is_visible_home" value="1" {{ old('is_visible_home', true) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Tampil Hal. Harga</p>
                        <p class="text-[11px] text-slate-500">Muncul di /harga</p>
                    </div>
                    <input type="checkbox" name="is_visible_pricing" value="1" {{ old('is_visible_pricing', true) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Alur Joki</p>
                        <p class="text-[11px] text-slate-500">Arahkan ke /joki</p>
                    </div>
                    <input type="checkbox" name="is_joki" value="1" x-model="isJoki" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>
            </div>

            <div x-show="isJoki" x-cloak class="mt-4 max-w-md">
                <label for="joki_service_slug" class="admin-label">Slug Layanan Joki Tujuan</label>
                <input type="text" name="joki_service_slug" id="joki_service_slug" value="{{ old('joki_service_slug') }}" class="admin-input font-mono text-xs" placeholder="Contoh: web-development">
                <p class="admin-help">Opsional — kosongkan untuk otomatis menggunakan slug dari nama paket.</p>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.pricing.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Paket Harga</span>
            </button>
        </div>
    </form>
</div>
@endsection
