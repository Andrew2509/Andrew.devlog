@extends('layouts.admin')

@section('title', 'Sosmed Bio — Layanan Saya - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Sosmed Bio — Layanan')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">Sosmed Bio</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Layanan Saya</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Sosmed Bio — Daftar Layanan"
    subtitle="Kelola daftar layanan ringkas yang tampil di halaman profil link (/me)."
>
    <x-slot:actions>
        <a href="{{ url('/me') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Halaman /me</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

<div class="mb-6 inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/80 max-w-full overflow-x-auto">
    <a href="{{ route('admin.sosmed.about') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">About Me</a>
    <a href="{{ route('admin.sosmed.services') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Layanan Saya</a>
    <a href="{{ route('admin.sosmed.links') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Daftar Link</a>
</div>

<form action="{{ route('admin.sosmed.services.update') }}" method="POST" class="space-y-6">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($services as $index => $service)
            <div class="admin-card p-5 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <span class="text-xs font-semibold text-slate-900">Layanan #{{ $index + 1 }}</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 font-mono text-[11px]">{{ $service['id'] }}</span>
                </div>
                <input type="hidden" name="services[{{ $index }}][id]" value="{{ $service['id'] }}">

                <div>
                    <label for="service-name-{{ $index }}" class="admin-label">Nama Layanan <span class="text-red-500">*</span></label>
                    <input type="text" id="service-name-{{ $index }}" name="services[{{ $index }}][name]" required
                           value="{{ old("services.{$index}.name", $service['name']) }}"
                           class="admin-input">
                </div>

                <div>
                    <label for="service-desc-{{ $index }}" class="admin-label">Deskripsi <span class="text-red-500">*</span></label>
                    <textarea id="service-desc-{{ $index }}" name="services[{{ $index }}][desc]" required rows="3"
                              class="admin-textarea">{{ old("services.{$index}.desc", $service['desc']) }}</textarea>
                </div>
            </div>
        @endforeach
    </div>

    <div class="flex items-center justify-end pt-2">
        <button type="submit" class="admin-btn-primary px-6 py-2.5">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Semua Layanan</span>
        </button>
    </div>
</form>
@endsection
