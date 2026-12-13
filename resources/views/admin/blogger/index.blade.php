@extends('layouts.admin')

@section('title', 'Blog & Artikel Blogger - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Blog & Artikel')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Blog & Artikel</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Blog (Blogger API)"
    subtitle="Pantau sinkronisasi artikel publikasi yang diambil secara langsung dari Google Blogger API."
>
    <x-slot:actions>
        <a href="{{ route('admin.settings.index') }}" class="admin-btn-secondary">
            <i data-lucide="settings" class="w-4 h-4"></i>
            <span>Pengaturan API</span>
        </a>
        <a href="https://www.blogger.com/blog/posts/{{ $blogId }}" target="_blank" rel="noopener noreferrer" class="admin-btn-primary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Tulis di Blogger</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Connection Status Summary Strip --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="admin-card p-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-slate-500">Status Integrasi</p>
            <p class="mt-1 font-display text-base font-bold text-slate-900">
                {{ $isConfigured ? 'Terkonfigurasi' : 'Belum Dikonfigurasi' }}
            </p>
        </div>
        <x-admin.status-badge :variant="$isConfigured && !$error ? 'success' : 'warning'" dot>
            {{ $isConfigured && !$error ? 'Online' : 'Perlu Cek' }}
        </x-admin.status-badge>
    </div>

    <div class="admin-card p-5">
        <p class="text-xs font-medium text-slate-500">Blogger Blog ID</p>
        <p class="mt-1 font-mono text-sm font-semibold text-slate-900 truncate">{{ $blogId ?: 'Belum diatur' }}</p>
    </div>

    <div class="admin-card p-5">
        <p class="text-xs font-medium text-slate-500">Artikel Ditampilkan</p>
        <p class="mt-1 font-display text-xl font-bold text-slate-900 tabular-nums">{{ count($posts) }} <span class="text-xs font-normal text-slate-500">pada halaman ini</span></p>
    </div>
</div>

@if($error)
    <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
            <div>
                <p class="text-sm font-semibold text-amber-900">Koneksi Blogger API Membutuhkan Perhatian</p>
                <p class="text-xs text-amber-800 mt-0.5">{{ $error }}</p>
            </div>
        </div>
        <a href="{{ route('admin.settings.index') }}" class="admin-btn-secondary text-xs shrink-0">Buka Pengaturan</a>
    </div>
@endif

{{-- Search Bar --}}
<div class="admin-card mb-6 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <p class="text-xs text-slate-500">
        Artikel dikelola langsung dari dashboard Blogger dan otomatis tampil pada halaman <a href="{{ route('blog') }}" target="_blank" class="text-blue-600 font-semibold hover:underline">/blog</a>.
    </p>
    <form action="{{ route('admin.blogger.index') }}" method="GET" class="flex items-center gap-2 w-full sm:w-auto">
        <div class="relative flex-1 sm:w-64">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ $search }}" placeholder="Filter judul atau label..." class="admin-input pl-9 py-2 text-xs">
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Filter</button>
        @if($search !== '')
            <a href="{{ route('admin.blogger.index') }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

{{-- Articles Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Judul Artikel</th>
                    <th>Label / Kategori</th>
                    <th>Penulis</th>
                    <th>Tanggal Terbit</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                    @php
                        $postId = $post->getId();
                        $postTitle = $post->getTitle();
                        $postSlug = \Illuminate\Support\Str::slug($postTitle) . '-' . $postId;
                        $postLabels = $post->getLabels() ?? [];
                        $postAuthor = $post->getAuthor() ? $post->getAuthor()->getDisplayName() : 'Admin';
                        $publishedAt = $post->getPublished() ? \Carbon\Carbon::parse($post->getPublished()) : null;
                    @endphp
                    <tr>
                        <td>
                            <div class="max-w-md">
                                <p class="font-semibold text-slate-900 line-clamp-1">{{ $postTitle }}</p>
                                <p class="text-[11px] font-mono text-slate-400 mt-0.5">ID: {{ $postId }}</p>
                            </div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1.5 max-w-xs">
                                @forelse(array_slice($postLabels, 0, 3) as $label)
                                    <x-admin.status-badge variant="info">{{ $label }}</x-admin.status-badge>
                                @empty
                                    <span class="text-xs text-slate-400 italic">Tanpa label</span>
                                @endforelse
                                @if(count($postLabels) > 3)
                                    <span class="text-[11px] font-semibold text-slate-400">+{{ count($postLabels) - 3 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-xs font-medium text-slate-700 whitespace-nowrap">
                            {{ $postAuthor }}
                        </td>
                        <td class="whitespace-nowrap">
                            @if($publishedAt)
                                <p class="text-xs font-medium text-slate-700">{{ $publishedAt->format('d M Y') }}</p>
                                <p class="text-[11px] text-slate-400 font-mono">{{ $publishedAt->format('H:i') }}</p>
                            @else
                                <span class="text-xs text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('blog.show', $postSlug) }}" target="_blank" rel="noopener noreferrer" class="admin-icon-btn" title="Lihat di Website">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="https://www.blogger.com/blog/post/edit/{{ $blogId }}/{{ $postId }}" target="_blank" rel="noopener noreferrer" class="admin-icon-btn" title="Edit di Blogger">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-admin.empty-state
                                icon="book-open"
                                title="Belum ada artikel ditampilkan"
                                :description="$isConfigured ? 'Belum ada artikel yang cocok atau publikasi Blogger masih kosong.' : 'Hubungkan Blog ID & Blogger API Key di menu Pengaturan untuk menampilkan artikel Anda.'"
                                :actionUrl="$isConfigured ? null : route('admin.settings.index')"
                                :actionLabel="$isConfigured ? null : 'Konfigurasi Blogger API'"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($nextPageToken || $prevPageToken)
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-3">
            <div>
                @if($prevPageToken)
                    <a href="{{ route('admin.blogger.index', ['page' => $prevPageToken]) }}" class="admin-btn-secondary text-xs">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        <span>Halaman Sebelumnya</span>
                    </a>
                @endif
            </div>
            <div>
                @if($nextPageToken)
                    <a href="{{ route('admin.blogger.index', ['page' => $nextPageToken]) }}" class="admin-btn-secondary text-xs">
                        <span>Halaman Berikutnya</span>
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
