@extends('layouts.admin')

@section('title', 'Edit Paket Hosting - Admin')
@section('header_title', 'Edit Paket Hosting')

@section('admin_content')
<x-admin.page-header
    title="Edit Paket: {{ $package->name }}"
    subtitle="Perbarui spesifikasi, harga manual, atau tautan affiliate resmi Hostinger."
    :backUrl="route('admin.hosting.index')"
    backLabel="Kembali ke Hosting Packages"
/>

<form action="{{ route('admin.hosting.update', $package) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6 max-w-5xl">
    @csrf
    @method('PUT')
    @include('admin.hosting._form')
    <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
        <a href="{{ route('admin.hosting.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
    </div>
</form>
@endsection
