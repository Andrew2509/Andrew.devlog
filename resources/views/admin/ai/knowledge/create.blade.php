@extends('layouts.admin')

@section('title', 'Tambah Knowledge AI - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Knowledge')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.ai.knowledge.index') }}" class="text-slate-500 hover:text-slate-900">AI Knowledge Base</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Knowledge</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Pengetahuan AI"
    subtitle="Informasi aktif yang ditulis di sini akan menjadi referensi terverifikasi bagi Andrew AI Assistant."
    :backUrl="route('admin.ai.knowledge.index')"
    backLabel="Kembali ke Knowledge Base"
/>

<div class="max-w-3xl">
    <form action="{{ route('admin.ai.knowledge.store') }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6">
        @csrf

        <x-admin.ai-autofill
            form-type="ai_knowledge"
            title="✨ Isi Knowledge Base Otomatis dengan AI"
            description="Jelaskan topik SOP, kebijakan, atau FAQ studio yang ingin ditambahkan agar Andrew AI Assistant dapat menjawab pengunjung secara akurat."
            placeholder="Tuliskan SOP alur pemesanan website dari konsultasi awal, DP 50%, preview desain, revisi, hingga pelunasan dan serah terima source code."
        />

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="md:col-span-2">
                <label for="title" class="admin-label">Judul Pengetahuan <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="title" required value="{{ old('title') }}"
                       class="admin-input @error('title') is-invalid @enderror"
                       placeholder="Contoh: Jam Operasional & Prosedur Konsultasi">
                @error('title')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="category" class="admin-label">Kategori <span class="text-red-500">*</span></label>
                <select name="category" id="category" required class="admin-select @error('category') is-invalid @enderror">
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ old('category', 'FAQ') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="content" class="admin-label">Isi Informasi Terverifikasi <span class="text-red-500">*</span></label>
            <textarea name="content" id="content" required rows="7" maxlength="4000"
                      class="admin-textarea @error('content') is-invalid @enderror"
                      placeholder="Tuliskan fakta bisnis, alur kerja, kebijakan revisi, atau jawaban FAQ yang akurat...">{{ old('content') }}</textarea>
            <p class="admin-help">Hindari menduplikasi daftar harga yang sudah ada di modul Paket Harga. Fokus pada FAQ, SOP pemesanan, dan info operasional.</p>
            @error('content')<p class="admin-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-center">
            <div>
                <label for="sort_order" class="admin-label">Urutan Prioritas</label>
                <input type="number" name="sort_order" id="sort_order" min="0" value="{{ old('sort_order', 0) }}" class="admin-input font-mono">
            </div>

            <div class="flex items-center justify-between gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <p class="text-xs font-semibold text-slate-900">Status Aktif</p>
                    <p class="text-[11px] text-slate-500">Sertakan pada konteks AI</p>
                </div>
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('admin.ai.knowledge.index') }}" class="admin-btn-secondary">Batal</a>
            <button type="submit" class="admin-btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan Knowledge</span>
            </button>
        </div>
    </form>
</div>
@endsection
