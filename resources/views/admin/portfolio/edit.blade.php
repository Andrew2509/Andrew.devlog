@extends('layouts.admin')

@section('title', 'Edit Portfolio - ' . $portfolio->title . ' - Admin')
@section('header_title', 'Edit Project')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.portfolio.index') }}" class="text-slate-500 hover:text-slate-900">Portfolio</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $portfolio->title }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Edit Project Portfolio"
    :subtitle="'Slug publik: /portofolio/' . $portfolio->slug"
    :backUrl="route('admin.portfolio.index')"
    backLabel="Kembali ke Portfolio"
>
    <x-slot:actions>
        <a href="{{ route('portfolio.show', $portfolio->slug) }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="eye" class="w-4 h-4"></i>
            <span>Pratinjau Halaman Detail</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

@include('admin.portfolio._form', [
    'action' => route('admin.portfolio.update', $portfolio),
    'portfolio' => $portfolio,
])
@endsection
