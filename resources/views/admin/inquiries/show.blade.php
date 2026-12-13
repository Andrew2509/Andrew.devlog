@extends('layouts.admin')

@section('title', 'Detail Pesan - ' . $inquiry->name . ' - Admin')
@section('header_title', 'Detail Pesan')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <a href="{{ route('admin.inquiries.index') }}" class="text-slate-500 hover:text-slate-900 transition-colors">Pesan Masuk</a>
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $inquiry->name }}</span>
@endsection

@section('admin_content')
@php
    $rawPhone = preg_replace('/[^0-9]/', '', (string) $inquiry->phone);
    if (str_starts_with($rawPhone, '0')) {
        $rawPhone = '62' . substr($rawPhone, 1);
    }
    $waReplyText = rawurlencode("Halo {$inquiry->name}, terima kasih telah menghubungi " . setting('site_name', 'Andrew.DevLog') . " terkait " . ($inquiry->service_name ?: 'konsultasi proyek') . ".");
@endphp

<x-admin.page-header
    :title="$inquiry->name"
    :subtitle="'Diterima pada ' . $inquiry->created_at->format('d F Y, H:i') . ' WIB'"
    :backUrl="route('admin.inquiries.index')"
    backLabel="Kembali ke Inbox"
>
    <x-slot:actions>
        @if($rawPhone)
            <a href="https://wa.me/{{ $rawPhone }}?text={{ $waReplyText }}" target="_blank" rel="noopener noreferrer" class="admin-btn-primary bg-emerald-600 hover:bg-emerald-700">
                <i data-lucide="message-circle" class="w-4 h-4"></i>
                <span>Balas WhatsApp</span>
            </a>
        @endif
        @if($inquiry->email)
            <a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: ' . ($inquiry->service_name ?: 'Konsultasi Andrew.DevLog')) }}" class="admin-btn-secondary">
                <i data-lucide="mail" class="w-4 h-4"></i>
                <span>Balas Email</span>
            </a>
        @endif
        <form id="delete-single-inquiry" action="{{ route('admin.inquiries.destroy', $inquiry) }}" method="POST" class="inline">
            @csrf
            @method('DELETE')
            <button
                type="button"
                @click="$dispatch('admin-confirm', {
                    title: 'Hapus Pesan Ini?',
                    message: 'Pesan dari {{ addslashes($inquiry->name) }} akan dihapus secara permanen.',
                    confirmLabel: 'Hapus Pesan',
                    variant: 'danger',
                    formId: 'delete-single-inquiry'
                })"
                class="admin-btn-secondary text-red-600 border-red-200 hover:bg-red-50 hover:text-red-700"
            >
                <i data-lucide="trash-2" class="w-4 h-4"></i>
                <span>Hapus</span>
            </button>
        </form>
    </x-slot:actions>
</x-admin.page-header>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Message Body --}}
    <div class="lg:col-span-8 admin-card p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 mb-6 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Layanan Diminati:</span>
                <x-admin.status-badge variant="primary">
                    {{ $inquiry->service_name ?: ($inquiry->serviceCategory->name ?? 'Konsultasi Umum') }}
                </x-admin.status-badge>
            </div>
            <x-admin.status-badge variant="success" dot>Sudah Dibaca</x-admin.status-badge>
        </div>

        <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Isi Pesan / Kebutuhan Klien</h2>
        <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/70 text-sm text-slate-800 leading-relaxed whitespace-pre-line">
            {{ $inquiry->message }}
        </div>
    </div>

    {{-- Sender Metadata Sidebar --}}
    <div class="lg:col-span-4 space-y-6">
        <div class="admin-card p-6">
            <h2 class="font-display text-sm font-bold text-slate-900 mb-4">Informasi Pengirim</h2>
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-400">Nama Lengkap</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $inquiry->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Alamat Email</dt>
                    <dd class="mt-0.5">
                        @if($inquiry->email)
                            <a href="mailto:{{ $inquiry->email }}" class="text-blue-600 hover:underline font-medium break-all">{{ $inquiry->email }}</a>
                        @else
                            <span class="text-slate-400">-</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Nomor Telepon / WhatsApp</dt>
                    <dd class="mt-0.5 font-mono text-slate-800">{{ $inquiry->phone ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Kategori Layanan</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $inquiry->serviceCategory->name ?? 'Tidak ditentukan' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Waktu Pengiriman</dt>
                    <dd class="mt-0.5 text-slate-600 text-xs">{{ $inquiry->created_at->format('d M Y, H:i') }} ({{ $inquiry->created_at->diffForHumans() }})</dd>
                </div>
            </dl>
        </div>
    </div>
</div>
@endsection
