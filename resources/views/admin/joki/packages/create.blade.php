@extends('layouts.admin')

@section('title', 'Tambah Paket - ' . $service->title . ' - Admin')
@section('header_title', 'Tambah Paket Joki')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.index') }}" class="text-slate-500 hover:text-slate-900">Layanan Joki</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.packages.index', $service) }}" class="text-slate-500 hover:text-slate-900 truncate max-w-[140px]">{{ $service->title }}</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Paket</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Paket Joki Baru"
    :subtitle="'Layanan induk: ' . $service->title"
    :backUrl="route('admin.joki.packages.index', $service)"
    backLabel="Kembali ke Daftar Paket"
/>

<div class="max-w-3xl">
    <form action="{{ route('admin.joki.packages.store', $service) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="joki_package"
            title="✨ Isi Form Paket Joki Otomatis dengan AI"
            description="Jelaskan paket pengerjaan untuk layanan {{ $service->title }}. AI akan menyusun nama paket, estimasi harga, deskripsi, dan daftar fitur otomatis."
            placeholder="Buatkan paket menengah untuk sistem CRUD lengkap dengan login multi-role, dashboard statistik, dokumentasi instalasi, dan 2x revisi minor."
            :context="['joki_service_id' => $service->id]"
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="title" class="admin-label">Nama Paket <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                       class="admin-input @error('title') is-invalid @enderror"
                       placeholder="Contoh: Paket CRUD Standard">
                @error('title')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="price" class="admin-label">Harga (Teks) <span class="text-red-500">*</span></label>
                <input type="text" name="price" id="price" required value="{{ old('price') }}"
                       class="admin-input font-mono @error('price') is-invalid @enderror"
                       placeholder="Contoh: Rp 1.000.000">
                @error('price')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="order" class="admin-label">Urutan Tampil <span class="text-red-500">*</span></label>
                <input type="number" name="order" id="order" required min="0" value="{{ old('order', 0) }}"
                       class="admin-input font-mono @error('order') is-invalid @enderror">
                @error('order')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="desc" class="admin-label">Deskripsi Singkat <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="text" name="desc" id="desc" value="{{ old('desc') }}"
                       class="admin-input @error('desc') is-invalid @enderror"
                       placeholder="Contoh: Sistem administrasi data dasar...">
                @error('desc')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="features" class="admin-label">Daftar Fitur Paket <span class="text-red-500">*</span></label>
            <textarea name="features" id="features" required rows="6"
                      class="admin-textarea @error('features') is-invalid @enderror"
                      placeholder="Operasi CRUD Lengkap&#10;Validasi Form & Auth&#10;Dokumentasi Instalasi">{{ old('features') }}</textarea>
            <p class="admin-help">Pisahkan setiap fitur dengan baris baru (Enter).</p>
            @error('features')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.joki.packages.index', $service) }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Paket</span>
            </button>
        </div>
    </form>
</div>
@endsection
