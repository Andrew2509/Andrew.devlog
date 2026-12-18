@extends('layouts.admin')

@section('title', 'Edit Paket Harga - ' . $pricing->display_name . ' - Admin')
@section('header_title', 'Edit Paket Harga')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.pricing.index') }}" class="text-slate-500 hover:text-slate-900">Paket Harga</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $pricing->display_name }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Edit Paket Harga"
    :subtitle="'Perbarui detail dan fitur paket: ' . $pricing->display_name"
    :backUrl="route('admin.pricing.index')"
    backLabel="Kembali ke Paket Harga"
/>

<div class="max-w-4xl" x-data="{ isJoki: {{ old('is_joki', $pricing->is_joki) ? 'true' : 'false' }} }">
    <form action="{{ route('admin.pricing.update', $pricing->id) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <x-admin.ai-autofill
            form-type="pricing"
            title="✨ Perbarui & Isi Form Otomatis dengan AI"
            description="Tuliskan pembaruan atau positioning baru paket ini. AI akan menyelaraskan rekomendasi harga dan seluruh kolom secara otomatis."
            placeholder="Perbarui paket ini agar lebih menarik untuk UMKM, tambahkan fitur optimasi kecepatan dan garansi 30 hari."
            :context="['mode' => 'edit', 'record_id' => $pricing->id]"
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-5">
                <div>
                    <label for="service_category_id" class="admin-label">Kategori Layanan <span class="text-red-500">*</span></label>
                    <select name="service_category_id" id="service_category_id" required class="admin-select @error('service_category_id') is-invalid @enderror">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('service_category_id', $pricing->service_category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('service_category_id')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="service_name" class="admin-label">Nama Paket / Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="service_name" id="service_name" required value="{{ old('service_name', $pricing->service_name ?: $pricing->title) }}"
                           class="admin-input @error('service_name') is-invalid @enderror">
                    @error('service_name')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="short_description" class="admin-label">Deskripsi Singkat Paket</label>
                    <input type="text" name="short_description" id="short_description" value="{{ old('short_description', $pricing->short_description) }}"
                           class="admin-input @error('short_description') is-invalid @enderror"
                           placeholder="Ringkasan manfaat utama paket ini...">
                    @error('short_description')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="price" class="admin-label">Harga (IDR) <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-500">Rp</span>
                            <input type="number" name="price" id="price" required min="0" value="{{ old('price', $pricing->price) }}"
                                   class="admin-input pl-10 font-mono @error('price') is-invalid @enderror">
                        </div>
                        @error('price')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="price_type" class="admin-label">Tipe Harga</label>
                        <select name="price_type" id="price_type" class="admin-select">
                            @foreach(\App\Models\Price::PRICE_TYPES as $val => $label)
                                <option value="{{ $val }}" {{ old('price_type', $pricing->price_type ?: 'starting') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="billing_cycle" class="admin-label">Skema Bayar</label>
                        <select name="billing_cycle" id="billing_cycle" class="admin-select">
                            <option value="">Default</option>
                            @foreach(\App\Models\Price::BILLING_CYCLES as $val => $label)
                                <option value="{{ $val }}" {{ old('billing_cycle', $pricing->billing_cycle) === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="badge" class="admin-label">Label Badge</label>
                        <input type="text" name="badge" id="badge" value="{{ old('badge', $pricing->badge) }}" class="admin-input" placeholder="Rekomendasi">
                    </div>
                    <div>
                        <label for="order" class="admin-label">Urutan</label>
                        <input type="number" name="order" id="order" min="0" value="{{ old('order', $pricing->order ?? 0) }}" class="admin-input font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="estimated_timeline" class="admin-label">Estimasi Pengerjaan</label>
                        <input type="text" name="estimated_timeline" id="estimated_timeline" value="{{ old('estimated_timeline', $pricing->estimated_timeline) }}" class="admin-input" placeholder="Contoh: 7–14 Hari Kerja">
                    </div>
                    <div>
                        <label for="warranty_info" class="admin-label">Informasi Garansi</label>
                        <input type="text" name="warranty_info" id="warranty_info" value="{{ old('warranty_info', $pricing->warranty_info) }}" class="admin-input" placeholder="Contoh: Garansi 1 Bulan">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="button_text" class="admin-label">Teks Tombol CTA <span class="text-red-500">*</span></label>
                        <input type="text" name="button_text" id="button_text" required value="{{ old('button_text', $pricing->button_text ?: 'Pesan Sekarang') }}"
                               class="admin-input @error('button_text') is-invalid @enderror">
                        @error('button_text')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="button_link" class="admin-label">Link Tombol <span class="text-red-500">*</span></label>
                        <input type="text" name="button_link" id="button_link" required value="{{ old('button_link', $pricing->button_link ?: '/pesan') }}"
                               class="admin-input font-mono text-xs @error('button_link') is-invalid @enderror">
                        @error('button_link')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="space-y-5 flex flex-col">
                <div class="flex flex-col flex-1">
                    <label for="features" class="admin-label">Daftar Fitur Termasuk <span class="text-red-500">*</span></label>
                    <textarea name="features" id="features" required rows="10"
                              class="admin-textarea flex-1 @error('features') is-invalid @enderror">{{ old('features', is_array($pricing->features) ? implode("\n", $pricing->features) : (string) $pricing->features) }}</textarea>
                    <p class="admin-help">Tulis satu fitur per baris (tanda strip "-" kosong otomatis dihapus saat simpan).</p>
                    @error('features')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="exclusions" class="admin-label">Belum Termasuk / Batasan Paket <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <textarea name="exclusions" id="exclusions" rows="4"
                              class="admin-textarea @error('exclusions') is-invalid @enderror">{{ old('exclusions', is_array($pricing->exclusions) ? implode("\n", $pricing->exclusions) : '') }}</textarea>
                    <p class="admin-help">Satu poin per baris. Ditampilkan terpisah di bawah fitur utama.</p>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Pengaturan Visibilitas & Alur</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Paket Populer</p>
                        <p class="text-[11px] text-slate-500">Highlight utama</p>
                    </div>
                    <input type="checkbox" name="is_popular" value="1" {{ old('is_popular', $pricing->is_popular) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Tampil Beranda</p>
                        <p class="text-[11px] text-slate-500">Muncul di homepage</p>
                    </div>
                    <input type="checkbox" name="is_visible_home" value="1" {{ old('is_visible_home', $pricing->is_visible_home) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                </label>

                <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                    <div>
                        <p class="text-xs font-semibold text-slate-900">Tampil Hal. Harga</p>
                        <p class="text-[11px] text-slate-500">Muncul di /harga</p>
                    </div>
                    <input type="checkbox" name="is_visible_pricing" value="1" {{ old('is_visible_pricing', $pricing->is_visible_pricing) ? 'checked' : '' }} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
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
                <input type="text" name="joki_service_slug" id="joki_service_slug" value="{{ old('joki_service_slug', $pricing->joki_service_slug) }}" class="admin-input font-mono text-xs" placeholder="Contoh: web-development">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.pricing.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection
