@extends('layouts.admin')

@section('title', 'Daftar Portfolio - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Portfolio')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Portfolio</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Portfolio & Studi Kasus"
    subtitle="Kelola showcase proyek, galeri screenshot multi-perangkat, teknologi, dan metadata SEO website publik."
>
    <x-slot:actions>
        <a href="{{ route('portfolio') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Publik</span>
        </a>
        <a href="{{ route('admin.portfolio.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Project</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Portfolio Data Quality & Review Alert Banner --}}
@if(!empty($auditIssues))
    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50/90 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div class="flex items-center gap-2.5 text-amber-900">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0"></i>
                <h2 class="text-sm font-bold">
                    Audit Kelengkapan Data Portfolio ({{ count($auditIssues) }} proyek perlu ditinjau admin)
                </h2>
            </div>
            <a href="{{ route('admin.portfolio.index', ['review' => '1']) }}"
               class="text-xs font-semibold text-amber-900 underline hover:text-blue-700">
                Filter proyek dengan catatan review
            </a>
        </div>
        <ul class="space-y-2 text-xs text-amber-950/90">
            @foreach(array_slice($auditIssues, 0, 6) as $issue)
                <li class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 py-1.5 border-t border-amber-200/70 first:border-t-0 first:pt-0">
                    <div class="leading-relaxed">
                        <span class="font-bold text-slate-900">{{ $issue['portfolio']->title }}:</span>
                        <span>{{ implode(' · ', $issue['reasons']) }}</span>
                    </div>
                    <a href="{{ route('admin.portfolio.edit', $issue['portfolio']) }}"
                       class="shrink-0 font-semibold text-blue-700 hover:underline">
                        Perbarui &rarr;
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Filter & Search Bar --}}
<div class="admin-card mb-6 p-4">
    <form action="{{ route('admin.portfolio.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="relative lg:col-span-4">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, slug, kategori, atau teknologi..." class="admin-input pl-9 py-2 text-xs">
        </div>

        <div class="lg:col-span-2">
            <select name="category" class="admin-select py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="published" class="admin-select py-2 text-xs">
                <option value="">Publikasi: Semua</option>
                <option value="1" {{ request('published') === '1' ? 'selected' : '' }}>Published</option>
                <option value="0" {{ request('published') === '0' ? 'selected' : '' }}>Draft</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="featured" class="admin-select py-2 text-xs">
                <option value="">Featured: Semua</option>
                <option value="1" {{ request('featured') === '1' ? 'selected' : '' }}>Featured</option>
                <option value="0" {{ request('featured') === '0' ? 'selected' : '' }}>Standard</option>
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2 justify-end">
            <button type="submit" class="admin-btn-primary py-2 px-3.5 text-xs flex-1 lg:flex-none">Terapkan</button>
            @if(request()->hasAny(['q', 'category', 'featured', 'published', 'review']) && (request('q') || request('category') || request('review') || (request('featured') !== null && request('featured') !== '') || (request('published') !== null && request('published') !== '')))
                <a href="{{ route('admin.portfolio.index') }}" class="admin-btn-secondary py-2 px-3 text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Data Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Project &amp; Tautan</th>
                    <th>Kategori &amp; Teknologi</th>
                    <th>Publikasi</th>
                    <th>Featured</th>
                    <th>Urutan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($portfolios as $portfolio)
                    @php
                        $isPublished = $portfolio->is_published === null ? true : (bool) $portfolio->is_published;
                        $techs = is_array($portfolio->technologies) ? $portfolio->technologies : [];
                        $galleryCount = count($portfolio->gallery_items);
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-start gap-3.5 min-w-[260px]">
                                <div class="w-16 h-12 rounded-lg border border-slate-200 bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                                    @if($portfolio->image_url)
                                        <img src="{{ $portfolio->image_url }}" alt="{{ $portfolio->title }}" class="w-full h-full object-cover" loading="lazy">
                                    @else
                                        <i data-lucide="image" class="w-4 h-4 text-slate-400"></i>
                                    @endif
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="font-semibold text-slate-900 truncate max-w-[240px]">{{ $portfolio->title }}</p>
                                        @if(trim((string) $portfolio->needs_review_note) !== '')
                                            <span title="{{ $portfolio->needs_review_note }}" class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold shrink-0">
                                                Review
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                        <a href="{{ route('portfolio.show', $portfolio->slug) }}" target="_blank" rel="noopener noreferrer" class="font-mono text-slate-500 hover:text-blue-600 inline-flex items-center gap-1">
                                            <span>/portofolio/{{ $portfolio->slug }}</span>
                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                        </a>
                                        @if($portfolio->resolved_link)
                                            <a href="{{ $portfolio->resolved_link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 font-medium hover:underline">Live</a>
                                        @endif
                                        @if($portfolio->resolved_figma_url)
                                            <a href="{{ $portfolio->resolved_figma_url }}" target="_blank" rel="noopener noreferrer" class="text-fuchsia-600 font-medium hover:underline">Figma</a>
                                        @endif
                                        @if($galleryCount > 0)
                                            <span class="text-slate-400">· {{ $galleryCount }} galeri</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="space-y-1.5">
                                <x-admin.status-badge variant="neutral">{{ $portfolio->category }}</x-admin.status-badge>
                                @if(!empty($techs))
                                    <div class="flex flex-wrap gap-1 max-w-[200px]">
                                        @foreach(array_slice($techs, 0, 3) as $tech)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium">{{ $tech }}</span>
                                        @endforeach
                                        @if(count($techs) > 3)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[10px]">+{{ count($techs) - 3 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td>
                            <form action="{{ route('admin.portfolio.toggle', [$portfolio, 'is_published']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="cursor-pointer" title="Klik untuk ubah status publikasi">
                                    @if($isPublished)
                                        <x-admin.status-badge variant="success" dot>Published</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="warning" dot>Draft</x-admin.status-badge>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td>
                            <form action="{{ route('admin.portfolio.toggle', [$portfolio, 'is_featured']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="cursor-pointer" title="Klik untuk ubah status Featured">
                                    @if($portfolio->is_featured)
                                        <x-admin.status-badge variant="primary" dot>Featured</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="neutral">Standard</x-admin.status-badge>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td class="whitespace-nowrap text-xs text-slate-500 font-mono">
                            <div>#{{ $portfolio->display_order ?? 0 }}</div>
                            @if($portfolio->completion_date)
                                <div class="text-[11px] text-slate-400">{{ $portfolio->completion_date }}</div>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('portfolio.show', $portfolio->slug) }}" target="_blank" rel="noopener noreferrer" class="admin-icon-btn" title="Lihat halaman detail">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="{{ route('admin.portfolio.edit', $portfolio) }}" class="admin-icon-btn" title="Edit project">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-portfolio-{{ $portfolio->id }}" action="{{ route('admin.portfolio.destroy', $portfolio) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Project Portfolio?',
                                            message: 'Project {{ addslashes($portfolio->title) }} beserta gambar lokal terkait akan dihapus permanen.',
                                            confirmLabel: 'Hapus Project',
                                            variant: 'danger',
                                            formId: 'delete-portfolio-{{ $portfolio->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus project"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-admin.empty-state
                                icon="briefcase"
                                title="Belum ada project portfolio"
                                :description="request('q') || request('category') ? 'Tidak ada proyek yang cocok dengan filter pencarian.' : 'Mulai publikasikan karya digital studio Anda sekarang.'"
                                :actionUrl="route('admin.portfolio.create')"
                                actionLabel="Tambah Project Baru"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($portfolios->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
            {{ $portfolios->links() }}
        </div>
    @endif
</div>
@endsection
