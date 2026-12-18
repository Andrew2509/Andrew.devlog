@extends('layouts.admin')

@section('title', 'Paket Harga - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Paket Harga')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Paket Harga</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Manajemen Paket Harga"
    subtitle="Atur penawaran harga layanan, visibilitas halaman beranda/harga, dan integrasi alur Joki."
>
    <x-slot:actions>
        <a href="{{ route('harga') }}" target="_blank" rel="noopener noreferrer" class="admin-btn-secondary">
            <i data-lucide="external-link" class="w-4 h-4"></i>
            <span>Lihat Halaman Harga</span>
        </a>
        <a href="{{ route('admin.pricing.create') }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Paket</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Data Hygiene Alert with 1-Click AI Auto-Fix --}}
@if(!empty($auditIssues))
    <div
        x-data="{
            endpoint: @js(route('admin.pricing.audit.autofix')),
            issues: @js($auditIssues),
            showAll: false,
            fixingAll: false,
            fixingId: null,
            error: '',
            successMessage: '',
            fixedResults: [],
            get visibleIssues() {
                return this.showAll ? this.issues : this.issues.slice(0, 5);
            },
            async runAutoFix(priceId = null) {
                if (this.fixingAll || this.fixingId !== null) return;
                this.error = '';
                if (priceId === null) {
                    this.fixingAll = true;
                } else {
                    this.fixingId = priceId;
                }
                try {
                    const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const res = await fetch(this.endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify(priceId !== null ? { price_id: priceId } : {}),
                    });
                    const data = await res.json().catch(() => null);
                    if (!res.ok || !data || !data.ok) {
                        this.error = data?.message || 'Gagal menjalankan perbaikan otomatis. Silakan coba lagi.';
                        return;
                    }
                    const fixedIds = new Set((data.results || []).map((r) => Number(r.price_id)));
                    if (fixedIds.size > 0) {
                        this.issues = this.issues.filter((item) => !fixedIds.has(Number(item.price_id)));
                        this.fixedResults = [...(data.results || []), ...this.fixedResults];
                    } else if (priceId === null && Number(data.remaining_count) === 0) {
                        this.issues = [];
                    }
                    this.successMessage = data.message || 'Perbaikan otomatis selesai.';
                } catch {
                    this.error = 'Koneksi terputus saat menjalankan perbaikan otomatis AI.';
                } finally {
                    this.fixingAll = false;
                    this.fixingId = null;
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                }
            }
        }"
        data-pricing-audit-panel
        class="mb-6 rounded-2xl border p-4 sm:p-5 space-y-3 transition-colors"
        :class="issues.length > 0 ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200'"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2" :class="issues.length > 0 ? 'text-amber-900' : 'text-emerald-900'">
                <span x-show="issues.length > 0" class="inline-flex"><i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0"></i></span>
                <span x-show="issues.length === 0" x-cloak class="inline-flex"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i></span>
                <p class="text-xs sm:text-sm font-bold">
                    <span x-show="issues.length > 0">Audit Kualitas Data Paket (<span x-text="issues.length"></span> temuan perlu ditinjau admin)</span>
                    <span x-show="issues.length === 0" x-cloak>Audit Kualitas Data Paket — Semua Temuan Telah Diperbaiki Otomatis</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    x-show="issues.length > 0"
                    type="button"
                    @click="runAutoFix(null)"
                    :disabled="fixingAll || fixingId !== null"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white text-xs font-semibold shadow-xs transition-all cursor-pointer disabled:cursor-wait"
                >
                    <svg x-show="fixingAll" x-cloak class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V1C5.373 1 0 6.373 0 12h4z"></path>
                    </svg>
                    <span x-show="!fixingAll" class="inline-flex"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i></span>
                    <span x-text="fixingAll ? 'AI sedang memperbaiki semua...' : 'Perbaiki Semua dengan AI'">Perbaiki Semua dengan AI</span>
                </button>

                <button
                    x-show="fixedResults.length > 0"
                    x-cloak
                    type="button"
                    @click="window.location.reload()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer"
                >
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Muat Ulang Tabel</span>
                </button>
            </div>
        </div>

        {{-- Error Message --}}
        <div x-show="error" x-cloak class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-800 flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
            <span x-text="error"></span>
        </div>

        {{-- Success Summary & Applied Actions Log --}}
        <div x-show="successMessage" x-cloak class="rounded-xl bg-white/95 border border-emerald-200 px-3.5 py-3 space-y-2 text-xs text-emerald-950">
            <p class="font-semibold text-emerald-800" x-text="successMessage"></p>
            <ul x-show="fixedResults.length > 0" class="space-y-1 text-[11px] text-slate-700">
                <template x-for="(res, idx) in fixedResults" :key="'fixed-' + res.price_id + '-' + idx">
                    <li class="flex items-start gap-1.5">
                        <span class="text-emerald-600 font-bold shrink-0">&check;</span>
                        <span>
                            <strong class="text-slate-900" x-text="res.name + ':'"></strong>
                            <span x-text="(res.actions || []).join('; ')"></span>
                        </span>
                    </li>
                </template>
            </ul>
        </div>

        {{-- Remaining Issues List --}}
        <ul x-show="issues.length > 0" class="space-y-2 text-xs text-amber-900/90">
            <template x-for="(issue, idx) in visibleIssues" :key="'issue-' + issue.price_id + '-' + idx">
                <li class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-xl bg-white/60 border border-amber-200/70 px-3 py-2">
                    <span class="leading-relaxed">
                        <strong class="text-amber-950" x-text="issue.name + ':'"></strong>
                        <span x-text="issue.issue"></span>
                    </span>
                    <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                        <button
                            type="button"
                            @click="runAutoFix(issue.price_id)"
                            :disabled="fixingAll || fixingId !== null"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white text-[11px] font-semibold transition-colors cursor-pointer disabled:cursor-wait"
                        >
                            <span x-text="fixingId === issue.price_id ? 'Memperbaiki...' : '✨ Perbaiki AI'"></span>
                        </button>
                        <a
                            :href="`{{ url('/admin/pricing') }}/${issue.price_id}/edit`"
                            class="text-blue-700 font-semibold hover:underline text-[11px] whitespace-nowrap"
                        >
                            Edit Manual &rarr;
                        </a>
                    </div>
                </li>
            </template>
        </ul>

        <div x-show="issues.length > 5" x-cloak class="pt-1">
            <button
                type="button"
                @click="showAll = !showAll"
                class="text-xs font-semibold text-amber-900 hover:underline cursor-pointer"
                x-text="showAll ? 'Tampilkan lebih sedikit' : `Lihat semua ${issues.length} temuan`"
            ></button>
        </div>
    </div>
@endif

{{-- Filter Bar --}}
<div class="admin-card mb-6 p-4">
    <form action="{{ route('admin.pricing.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="relative lg:col-span-5">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama paket atau kategori..." class="admin-input pl-9 py-2 text-xs">
        </div>

        <div class="lg:col-span-3">
            <select name="category_id" class="admin-select py-2 text-xs">
                <option value="">Semua Kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) request('category_id') === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <select name="filter" class="admin-select py-2 text-xs">
                <option value="">Semua Flag</option>
                <option value="popular" {{ request('filter') === 'popular' ? 'selected' : '' }}>Populer</option>
                <option value="home" {{ request('filter') === 'home' ? 'selected' : '' }}>Tampil Beranda</option>
                <option value="joki" {{ request('filter') === 'joki' ? 'selected' : '' }}>Alur Joki</option>
            </select>
        </div>

        <div class="lg:col-span-2 flex items-center gap-2 justify-end">
            <button type="submit" class="admin-btn-primary py-2 px-3.5 text-xs flex-1 lg:flex-none">Terapkan</button>
            @if(request('q') || request('category_id') || request('filter'))
                <a href="{{ route('admin.pricing.index') }}" class="admin-btn-secondary py-2 px-3 text-xs">Reset</a>
            @endif
        </div>
    </form>
</div>

{{-- Pricing Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th>Harga</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Beranda</th>
                    <th class="text-center">Hal. Harga</th>
                    <th class="text-center">Joki</th>
                    <th>Fitur</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prices as $price)
                    @php
                        $featuresList = is_array($price->features) ? $price->features : [];
                    @endphp
                    <tr>
                        <td>
                            <div class="flex items-center gap-3 min-w-[200px]">
                                @if($price->category && $price->category->image)
                                    <img src="{{ $price->category->image }}" alt="{{ $price->display_name }}" class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0" loading="lazy">
                                @elseif($price->category && $price->category->icon)
                                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center shrink-0 text-sm">
                                        <i class="{{ $price->category->icon }}"></i>
                                    </div>
                                @else
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                                        <i data-lucide="tag" class="w-4 h-4"></i>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 truncate max-w-[200px]">{{ $price->display_name }}</p>
                                    <p class="text-xs text-slate-500 truncate">{{ $price->category->name ?? 'Tanpa Kategori' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap font-mono text-sm font-semibold text-slate-900 tabular-nums">
                            Rp {{ number_format($price->price, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.pricing.toggle', [$price, 'is_popular']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="cursor-pointer transition-opacity hover:opacity-80" title="Klik untuk ubah status populer">
                                    @if($price->is_popular)
                                        <x-admin.status-badge variant="primary" dot>Populer</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="neutral">Reguler</x-admin.status-badge>
                                    @endif
                                </button>
                            </form>
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.pricing.toggle', [$price, 'is_visible_home']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="w-8 h-8 rounded-lg border inline-flex items-center justify-center transition-colors {{ $price->is_visible_home ? 'bg-emerald-50 border-emerald-200 text-emerald-600 hover:bg-emerald-100' : 'bg-slate-50 border-slate-200 text-slate-400 hover:bg-slate-100' }}"
                                        title="Toggle tampil di Beranda">
                                    <i data-lucide="{{ $price->is_visible_home ? 'eye' : 'eye-off' }}" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.pricing.toggle', [$price, 'is_visible_pricing']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="w-8 h-8 rounded-lg border inline-flex items-center justify-center transition-colors {{ $price->is_visible_pricing ? 'bg-emerald-50 border-emerald-200 text-emerald-600 hover:bg-emerald-100' : 'bg-slate-50 border-slate-200 text-slate-400 hover:bg-slate-100' }}"
                                        title="Toggle tampil di Halaman Harga">
                                    <i data-lucide="{{ $price->is_visible_pricing ? 'eye' : 'eye-off' }}" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.pricing.toggle', [$price, 'is_joki']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="w-8 h-8 rounded-lg border inline-flex items-center justify-center transition-colors {{ $price->is_joki ? 'bg-blue-50 border-blue-200 text-blue-600 hover:bg-blue-100' : 'bg-slate-50 border-slate-200 text-slate-400 hover:bg-slate-100' }}"
                                        title="Toggle alur Joki">
                                    <i data-lucide="rocket" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-1 max-w-[220px]">
                                @foreach(array_slice($featuresList, 0, 2) as $feature)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] truncate max-w-[140px]">{{ $feature }}</span>
                                @endforeach
                                @if(count($featuresList) > 2)
                                    <span class="text-[11px] font-semibold text-slate-400 px-1">+{{ count($featuresList) - 2 }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.pricing.edit', $price) }}" class="admin-icon-btn" title="Edit paket">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-price-{{ $price->id }}" action="{{ route('admin.pricing.destroy', $price) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Paket Harga?',
                                            message: 'Paket {{ addslashes($price->display_name) }} akan dihapus permanen dari daftar harga.',
                                            confirmLabel: 'Hapus Paket',
                                            variant: 'danger',
                                            formId: 'delete-price-{{ $price->id }}'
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
                        <td colspan="8">
                            <x-admin.empty-state
                                icon="credit-card"
                                title="Belum ada paket harga"
                                :description="request('q') || request('category_id') || request('filter') ? 'Tidak ada paket yang cocok dengan filter saat ini.' : 'Buat paket layanan pertama untuk ditampilkan kepada calon klien.'"
                                :actionUrl="route('admin.pricing.create')"
                                actionLabel="Tambah Paket Harga"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
