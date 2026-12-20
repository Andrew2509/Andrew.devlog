@extends('layouts.admin')

@section('title', 'Edit Layanan Digital - Admin')
@section('header_title', 'Edit Layanan Digital')

@section('admin_content')
<x-admin.page-header
    title="Edit Layanan: {{ $service->name }}"
    subtitle="Perbarui detail harga, deliverables, dan SEO layanan Andrew.DevLog."
    :backUrl="route('admin.digital_services.index')"
    backLabel="Kembali ke Digital Services"
/>

<form action="{{ route('admin.digital_services.update', $service) }}" method="POST" class="admin-card p-6 sm:p-8 space-y-6 max-w-5xl">
    @csrf
    @method('PUT')
    @include('admin.digital-services._form')
    <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
        <a href="{{ route('admin.digital_services.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">Batal</a>
        <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
    </div>
</form>
@endsection
