@extends('layouts.admin')

@section('title', 'Paket Joki - ' . $service->title . ' - Admin')
@section('header_title', 'Paket Layanan Joki')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.joki.index') }}" class="text-slate-500 hover:text-slate-900">Layanan Joki</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[200px]">{{ $service->title }}</span>
@endsection

@section('admin_content')
<x-admin.page-header
    :title="'Paket: ' . $service->title"
    subtitle="Kelola tier paket, estimasi harga, dan poin fitur yang ditawarkan pada layanan ini."
    :backUrl="route('admin.joki.index')"
    backLabel="Kembali ke Layanan Joki"
>
    <x-slot:actions>
        <a href="{{ route('admin.joki.packages.create', $service) }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Paket</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nama Paket</th>
                    <th>Harga</th>
                    <th>Fitur</th>
                    <th class="text-center">Urutan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($packages as $package)
                    @php
                        $featuresList = is_array($package->features) ? $package->features : [];
                    @endphp
                    <tr>
                        <td>
                            <div class="min-w-[180px]">
                                <p class="font-semibold text-slate-900">{{ $package->title }}</p>
                                @if($package->desc)
                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-1 max-w-xs">{{ $package->desc }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900">
                            {{ $package->price }}
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1.5 max-w-md">
                                @foreach(array_slice($featuresList, 0, 3) as $feature)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px]">{{ $feature }}</span>
                                @endforeach
                                @if(count($featuresList) > 3)
                                    <span class="text-[11px] font-semibold text-slate-400 px-1">+{{ count($featuresList) - 3 }} lainnya</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 font-mono text-xs font-semibold">{{ $package->order }}</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.joki.packages.edit', [$service, $package]) }}" class="admin-icon-btn" title="Edit paket">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-pkg-{{ $package->id }}" action="{{ route('admin.joki.packages.destroy', [$service, $package]) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Paket Joki?',
                                            message: 'Paket {{ addslashes($package->title) }} akan dihapus permanen dari layanan ini.',
                                            confirmLabel: 'Hapus Paket',
                                            variant: 'danger',
                                            formId: 'delete-pkg-{{ $package->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus paket"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state
                                icon="package"
                                title="Belum ada paket untuk layanan ini"
                                description="Tambahkan paket pengerjaan pertama untuk {{ $service->title }}."
                                :actionUrl="route('admin.joki.packages.create', $service)"
                                actionLabel="Tambah Paket Baru"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
