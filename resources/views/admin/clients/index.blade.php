@extends('layouts.admin')

@section('title', 'Mitra & Teknologi - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Mitra & Teknologi')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Mitra & Teknologi</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Mitra & Tech Stack"
    subtitle="Kelola logo mitra global dan teknologi yang tampil pada dua baris marquee halaman beranda."
>
    <x-slot:actions>
        <a href="{{ route('admin.clients.create', ['type' => $type]) }}" class="admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah {{ $type === 'tech' ? 'Teknologi' : 'Mitra' }}</span>
        </a>
    </x-slot:actions>
</x-admin.page-header>

{{-- Type Tabs + Search Toolbar --}}
<div class="admin-card mb-6 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70 w-fit max-w-full overflow-x-auto">
        <a href="{{ route('admin.clients.index', array_filter(['type' => 'partner', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-2 {{ $type === 'partner' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <i data-lucide="handshake" class="w-3.5 h-3.5"></i>
            <span>Mitra Global</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $type === 'partner' ? 'bg-blue-50 text-blue-600' : 'bg-slate-200/70 text-slate-500' }}">{{ $partnerCount }}</span>
        </a>
        <a href="{{ route('admin.clients.index', array_filter(['type' => 'tech', 'q' => request('q')])) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap flex items-center gap-2 {{ $type === 'tech' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            <i data-lucide="code-2" class="w-3.5 h-3.5"></i>
            <span>Teknologi & Bahasa</span>
            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $type === 'tech' ? 'bg-blue-50 text-blue-600' : 'bg-slate-200/70 text-slate-500' }}">{{ $techCount }}</span>
        </a>
    </div>

    <form action="{{ route('admin.clients.index') }}" method="GET" class="flex items-center gap-2 w-full md:w-auto">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="relative flex-1 md:w-64">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau URL..." class="admin-input pl-9 py-2 text-xs">
        </div>
        <button type="submit" class="admin-btn-secondary py-2 px-3 text-xs">Cari</button>
        @if(request('q'))
            <a href="{{ route('admin.clients.index', ['type' => $type]) }}" class="admin-btn-secondary py-2 px-3 text-xs text-slate-500">Reset</a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="admin-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Logo</th>
                    <th>{{ $type === 'tech' ? 'Teknologi' : 'Perusahaan / Mitra' }}</th>
                    <th class="text-center">Urutan</th>
                    <th class="text-center">Status Aktif</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                    <tr>
                        <td>
                            <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 p-2 flex items-center justify-center shrink-0">
                                @if($client->logo_url)
                                    <img src="{{ $client->logo_url }}" alt="{{ $client->name }}" class="max-h-full max-w-full object-contain" loading="lazy">
                                @else
                                    <i data-lucide="image" class="w-4 h-4 text-slate-400"></i>
                                @endif
                            </div>
                        </td>
                        <td>
                            <p class="font-semibold text-slate-900">{{ $client->name }}</p>
                            @if($client->url)
                                <a href="{{ $client->url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1 mt-0.5">
                                    <span class="truncate max-w-[260px]">{{ $client->url }}</span>
                                    <i data-lucide="external-link" class="w-3 h-3 shrink-0"></i>
                                </a>
                            @else
                                <p class="text-xs text-slate-400 mt-0.5">Tanpa tautan website</p>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 font-mono text-xs font-semibold">{{ $client->order }}</span>
                        </td>
                        <td class="text-center">
                            <button
                                type="button"
                                onclick="toggleClientActive({{ $client->id }}, this)"
                                data-active="{{ $client->is_active ? '1' : '0' }}"
                                aria-pressed="{{ $client->is_active ? 'true' : 'false' }}"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors cursor-pointer {{ $client->is_active ? 'bg-blue-600' : 'bg-slate-300' }}"
                                title="Klik untuk mengubah status aktif"
                            >
                                <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform {{ $client->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                            </button>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('admin.clients.edit', $client->id) }}" class="admin-icon-btn" title="Edit data">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </a>
                                <form id="delete-client-{{ $client->id }}" action="{{ route('admin.clients.destroy', $client->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="$dispatch('admin-confirm', {
                                            title: 'Hapus Item Ini?',
                                            message: '{{ addslashes($client->name) }} akan dihapus permanen dari daftar {{ $type === 'tech' ? 'teknologi' : 'mitra' }}.',
                                            confirmLabel: 'Hapus',
                                            variant: 'danger',
                                            formId: 'delete-client-{{ $client->id }}'
                                        })"
                                        class="admin-icon-btn admin-icon-btn-danger"
                                        title="Hapus data"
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
                                :icon="$type === 'tech' ? 'code-2' : 'handshake'"
                                :title="$type === 'tech' ? 'Belum ada teknologi terdaftar' : 'Belum ada mitra terdaftar'"
                                description="Tambahkan logo untuk ditampilkan di bagian marquee beranda."
                                :actionUrl="route('admin.clients.create', ['type' => $type])"
                                :actionLabel="'Tambah ' . ($type === 'tech' ? 'Teknologi' : 'Mitra')"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleClientActive(id, button) {
        if (button.dataset.loading === '1') return;
        button.dataset.loading = '1';
        button.style.opacity = '0.6';

        fetch(`{{ url('admin/clients') }}/${id}/toggle/is_active`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
        })
        .then((res) => res.json())
        .then((data) => {
            if (data && data.success) {
                const active = Boolean(data.is_active);
                const dot = button.querySelector('span');
                button.dataset.active = active ? '1' : '0';
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
                button.classList.toggle('bg-blue-600', active);
                button.classList.toggle('bg-slate-300', !active);
                if (dot) {
                    dot.classList.toggle('translate-x-6', active);
                    dot.classList.toggle('translate-x-1', !active);
                }
            }
        })
        .finally(() => {
            button.dataset.loading = '0';
            button.style.opacity = '';
        });
    }
</script>
@endsection
