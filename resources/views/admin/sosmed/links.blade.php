@extends('layouts.admin')

@section('title', 'Sosmed Bio — Daftar Link - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Sosmed Bio — Daftar Link')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="text-slate-500">Sosmed Bio</span>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Daftar Link</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Sosmed Bio — Daftar Tautan"
    subtitle="Atur label tombol dan URL tujuan yang tampil pada halaman tautan publik (/me)."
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
    <a href="{{ route('admin.sosmed.services') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 whitespace-nowrap">Layanan Saya</a>
    <a href="{{ route('admin.sosmed.links') }}" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-white text-blue-600 shadow-xs whitespace-nowrap">Daftar Link</a>
</div>

<div class="max-w-4xl">
    <form action="{{ route('admin.sosmed.links.update') }}" method="POST" class="space-y-4">
        @csrf

        @foreach($links as $index => $link)
            <div class="admin-card p-5 grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <input type="hidden" name="links[{{ $index }}][id]" value="{{ $link['id'] }}">

                <div class="md:col-span-5">
                    <label for="link-title-{{ $index }}" class="admin-label">Judul Tautan #{{ $index + 1 }} <span class="text-red-500">*</span></label>
                    <input type="text" id="link-title-{{ $index }}" name="links[{{ $index }}][title]" required
                           value="{{ old("links.{$index}.title", $link['title']) }}"
                           class="admin-input">
                </div>

                <div class="md:col-span-7">
                    <label for="link-url-{{ $index }}" class="admin-label">URL Tujuan <span class="text-red-500">*</span></label>
                    <input type="text" id="link-url-{{ $index }}" name="links[{{ $index }}][url]" required
                           value="{{ old("links.{$index}.url", $link['url']) }}"
                           class="admin-input font-mono text-xs"
                           placeholder="https://... atau /harga">
                </div>
            </div>
        @endforeach

        <div class="flex items-center justify-end pt-2">
            <button type="submit" class="admin-btn-primary px-6 py-2.5">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Daftar Link</span>
            </button>
        </div>
    </form>
</div>
@endsection
