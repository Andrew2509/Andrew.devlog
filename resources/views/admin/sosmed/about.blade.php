@extends('layouts.admin')

@section('title', 'Sosmed Bio — About Me - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Sosmed Bio — About Me')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">Sosmed Bio</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">About Me</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Sosmed Bio — Profil & About Me"
    subtitle="Atur identitas profil, tagline, lokasi, dan biografi pada halaman tautan bio publik (/me)."
>
    <x-slot:actions>
        <a href="{{ url('/me') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Halaman /me</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Submodule Switcher --}}
<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.sosmed.about') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">About Me</a>
    <a href="{{ route('admin.sosmed.services') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Layanan Saya</a>
    <a href="{{ route('admin.sosmed.links') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Daftar Link</a>
</div>

<div class="max-w-3xl">
    <form action="{{ route('admin.sosmed.about.update') }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="sosmed_about"
            title="✨ Susun Profil & Biografi Otomatis dengan AI"
            description="Ceritakan singkat identitas, spesialisasi, dan gaya komunikasi yang diinginkan. AI akan menyusun nama, tagline, lokasi, dan teks About Me halaman /me."
            placeholder="Buat profil profesional untuk Andrew.DevLog Studio berbasis di Surabaya yang fokus pada pembuatan website modern, aplikasi mobile, dan solusi digital UMKM dengan gaya hangat dan terpercaya."
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="admin-label">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="name" required value="{{ old('name', $name) }}"
                       class="admin-input @error('name') is-invalid @enderror">
                @error('name')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tagline" class="admin-label">Tagline / Profesi <span class="text-red-500">*</span></label>
                <input type="text" name="tagline" id="tagline" required value="{{ old('tagline', $tagline) }}"
                       class="admin-input @error('tagline') is-invalid @enderror">
                @error('tagline')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div class="md:col-span-2">
                <label for="location" class="admin-label">Lokasi <span class="text-red-500">*</span></label>
                <input type="text" name="location" id="location" required value="{{ old('location', $location) }}"
                       class="admin-input @error('location') is-invalid @enderror"
                       placeholder="Surabaya, Indonesia">
                @error('location')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="about" class="admin-label">Teks Biografi (About Me) <span class="text-red-500">*</span></label>
            <textarea name="about" id="about" required rows="7"
                      class="admin-textarea @error('about') is-invalid @enderror">{{ old('about', $about) }}</textarea>
            <p class="admin-help">Tampil pada bagian profil utama halaman bio link.</p>
            @error('about')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Profil Bio</span>
            </button>
        </div>
    </form>
</div>
@endsection
