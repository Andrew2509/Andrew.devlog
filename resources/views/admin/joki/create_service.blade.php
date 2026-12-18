@extends('layouts.admin')

@section('title', 'Tambah Layanan Joki - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Layanan Joki')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.index') }}" class="text-slate-500 hover:text-slate-900">Layanan Joki</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Layanan</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Layanan Joki"
    subtitle="Buat kategori layanan baru untuk halaman Joki Development."
    :backUrl="route('admin.joki.index')"
    backLabel="Kembali ke Layanan Joki"
/>

<div class="max-w-3xl" x-data="{ iconInput: @js(old('icon', 'fas fa-code')) }">
    <form action="{{ route('admin.joki.store') }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="joki_service"
            title="✨ Isi Form Layanan Joki Otomatis dengan AI"
            description="Jelaskan layanan joki coding atau tugas teknis yang ingin dibuat. AI akan mengisi judul, ikon, estimasi harga dasar, urutan, dan deskripsi secara otomatis."
            placeholder="Layanan joki pembuatan tugas dan proyek aplikasi web Laravel untuk mahasiswa informatika, mencakup CRUD, autentikasi, export PDF, dan penjelasan alur kode."
            :examples="[
                'Joki Proyek Web Laravel' => 'Layanan joki tugas dan proyek website Laravel lengkap dengan CRUD, autentikasi, relasi database, dan panduan penjelasan kode.',
                'Joki Debugging & Fix Error' => 'Layanan bantuan debugging error PHP, JavaScript, React, dan database dengan respon cepat dan garansi jalan.',
            ]"
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="title" class="admin-label">Judul Layanan <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                       class="admin-input @error('title') is-invalid @enderror"
                       placeholder="Contoh: Bantuan Tugas & Debugging">
                @error('title')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="icon" class="admin-label">Ikon (Font Awesome) <span class="text-red-500">*</span></label>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center shrink-0">
                        <i :class="iconInput.includes(' ') ? iconInput : 'fas ' + iconInput"></i>
                    </div>
                    <input type="text" name="icon" id="icon" required x-model="iconInput"
                           class="admin-input font-mono text-xs @error('icon') is-invalid @enderror"
                           placeholder="fas fa-code">
                </div>
                @error('icon')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="price" class="admin-label">Harga Dasar <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="text" name="price" id="price" value="{{ old('price') }}"
                       class="admin-input @error('price') is-invalid @enderror"
                       placeholder="Contoh: Mulai Rp 150.000">
                @error('price')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="order" class="admin-label">Urutan Tampil <span class="text-red-500">*</span></label>
                <input type="number" name="order" id="order" required min="0" value="{{ old('order', 0) }}"
                       class="admin-input font-mono @error('order') is-invalid @enderror">
                @error('order')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="desc" class="admin-label">Deskripsi Singkat <span class="text-red-500">*</span></label>
            <textarea name="desc" id="desc" required rows="4"
                      class="admin-textarea @error('desc') is-invalid @enderror"
                      placeholder="Jelaskan cakupan layanan dan jenis masalah yang ditangani...">{{ old('desc') }}</textarea>
            @error('desc')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.joki.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Layanan</span>
            </button>
        </div>
    </form>
</div>
@endsection
