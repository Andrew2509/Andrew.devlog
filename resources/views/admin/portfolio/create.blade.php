@extends('layouts.admin')

@section('title', 'Tambah Portfolio - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Tambah Project')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.portfolio.index') }}" class="text-slate-500 hover:text-slate-900">Portfolio</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Tambah Project</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Tambah Project Portfolio"
    subtitle="Publikasikan studi kasus proyek digital lengkap dengan screenshot, teknologi, dan metadata SEO."
    :backUrl="route('admin.portfolio.index')"
    backLabel="Kembali ke Portfolio"
/>

@include('admin.portfolio._form', ['action' => route('admin.portfolio.store')])
@endsection
