@extends('layouts.admin')

@section('title', 'Edit Paket - ' . $package->title . ' - Admin')
@section('header_title', 'Edit Paket Joki')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.index') }}" class="text-slate-500 hover:text-slate-900">Layanan Joki</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.packages.index', $service) }}" class="text-slate-500 hover:text-slate-900 truncate max-w-[140px]">{{ $service->title }}</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[160px]">{{ $package->title }}</span>
@endsection

@section('admin_content')
@php
    $featuresText = is_array($package->features) ? implode("\n", $package->features) : (string) $package->features;
@endphp

<x-admin.page-header
    title="Edit Paket Joki"
    :subtitle="'Layanan induk: ' . $service->title"
    :backUrl="route('admin.joki.packages.index', $service)"
    backLabel="Kembali ke Daftar Paket"
/>

<div class="max-w-3xl">
    <form action="{{ route('admin.joki.packages.update', [$service, $package]) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="title" class="admin-label">Nama Paket <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="title" required value="{{ old('title', $package->title) }}"
                       class="admin-input @error('title') is-invalid @enderror">
                @error('title')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="price" class="admin-label">Harga (Teks) <span class="text-red-500">*</span></label>
                <input type="text" name="price" id="price" required value="{{ old('price', $package->price) }}"
                       class="admin-input font-mono @error('price') is-invalid @enderror">
                @error('price')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="order" class="admin-label">Urutan Tampil <span class="text-red-500">*</span></label>
                <input type="number" name="order" id="order" required min="0" value="{{ old('order', $package->order) }}"
                       class="admin-input font-mono @error('order') is-invalid @enderror">
                @error('order')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="desc" class="admin-label">Deskripsi Singkat <span class="text-slate-400 font-normal">(Opsional)</span></label>
                <input type="text" name="desc" id="desc" value="{{ old('desc', $package->desc) }}"
                       class="admin-input @error('desc') is-invalid @enderror">
                @error('desc')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="features" class="admin-label">Daftar Fitur Paket <span class="text-red-500">*</span></label>
            <textarea name="features" id="features" required rows="6"
                      class="admin-textarea @error('features') is-invalid @enderror">{{ old('features', $featuresText) }}</textarea>
            <p class="admin-help">Pisahkan setiap fitur dengan baris baru (Enter).</p>
            @error('features')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.joki.packages.index', $service) }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection
