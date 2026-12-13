@extends('layouts.app')

@section('title', $currentCategory->name . ' — Harga Layanan ' . setting('site_name', 'Andrew.DevLog'))
@section('meta_description', $currentCategory->description ?: 'Pilihan paket harga ' . $currentCategory->name . ' profesional dan transparan dari Andrew.DevLog.')

@section('content')
@php
    $activeParent = $currentCategory->parent_id
        ? \App\Models\ServiceCategory::find($currentCategory->parent_id)
        : $currentCategory;
    $siblings = $activeParent ? $activeParent->children()->orderBy('order')->orderBy('name')->get() : collect();
@endphp

<div x-data="{ search: '' }">
    <!-- Header -->
    <section class="bg-[#FAFAFA] border-b border-zinc-200/80 relative overflow-hidden">
        <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 relative z-10">
            <!-- Breadcrumb -->
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-zinc-500 mb-6">
                <a href="{{ route('harga') }}" class="inline-flex items-center gap-1.5 text-primary hover:underline font-semibold">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Semua Layanan</span>
                </a>
                @if($currentCategory->parent_id && $activeParent)
                    <span>/</span>
                    <a href="{{ route('harga.layanan', $activeParent->slug) }}" class="hover:text-zinc-900">{{ $activeParent->name }}</a>
                @endif
                <span>/</span>
                <span class="text-zinc-900 font-semibold">{{ $currentCategory->name }}</span>
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-start gap-4 sm:gap-5 max-w-2xl">
                    <div class="w-14 h-14 rounded-2xl bg-white border border-zinc-200 shadow-xs flex items-center justify-center text-primary shrink-0">
                        <i class="{{ $currentCategory->icon ?: 'fas fa-rocket' }} text-xl"></i>
                    </div>
                    <div class="space-y-2">
                        <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-950">
                            {{ $currentCategory->name }}
                        </h1>
                        <p class="text-sm sm:text-base text-zinc-600 leading-relaxed">
                            {{ $currentCategory->description ?: 'Solusi pengerjaan ' . strtolower($currentCategory->name) . ' profesional dengan paket fitur transparan.' }}
                        </p>
                    </div>
                </div>

                <!-- Search within category -->
                <div class="relative w-full md:w-72 shrink-0">
                    <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <label for="pricing-search" class="sr-only">Cari paket layanan</label>
                    <input id="pricing-search"
                           type="text"
                           x-model="search"
                           placeholder="Cari paket atau fitur..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white border border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none transition-all">
                </div>
            </div>

            <!-- Mobile / Tablet Sub-category Tabs (No colliding floating drawer button) -->
            @if($siblings->isNotEmpty())
                <div class="mt-6 flex flex-wrap items-center gap-2 lg:hidden">
                    <a href="{{ route('harga.layanan', $activeParent->slug) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $currentCategory->id == $activeParent->id ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200' }}">
                        Semua {{ $activeParent->name }}
                    </a>
                    @foreach($siblings as $sibling)
                        <a href="{{ route('harga.layanan', $sibling->slug) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $currentCategory->id == $sibling->id ? 'bg-zinc-950 text-white border-zinc-950' : 'bg-white text-zinc-600 border-zinc-200' }}">
                            {{ $sibling->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Main Content with Sidebar -->
    <section class="py-14 sm:py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- Desktop Sidebar -->
                <div class="hidden lg:block lg:col-span-3 sticky top-24">
                    @include('component.category-sidebar', ['currentCategory' => $currentCategory])
                </div>

                <!-- Packages Grid -->
                <div class="lg:col-span-9">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @forelse($prices as $price)
                            @php
                                $haystack = strtolower($price->display_name . ' ' . ($price->subtitle ?? '') . ' ' . (is_array($price->features) ? implode(' ', $price->features) : ''));
                                $isPopular = (bool) $price->is_popular;
                            @endphp
                            <div id="package-{{ $price->id }}"
                                 data-tilt
                                 data-tilt-max="4"
                                 data-cursor="Pilih"
                                 x-show="@js($haystack).includes(search.toLowerCase().trim())"
                                 x-transition
                                 class="rounded-2xl p-7 flex flex-col justify-between transition-all {{ $isPopular ? 'tilt-dark studio-animated-border bg-zinc-950 text-white border border-zinc-800 shadow-xl' : 'bg-white text-zinc-900 border border-zinc-200 hover:border-zinc-300' }}">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-4">
                                        <span class="font-mono text-xs font-semibold uppercase tracking-widest {{ $isPopular ? 'text-primary-light' : 'text-zinc-500' }}">
                                            {{ $price->display_name }}
                                        </span>
                                        @if($isPopular)
                                            <span class="px-2.5 py-1 rounded-full bg-primary text-white font-mono text-[10px] font-semibold uppercase tracking-wider">
                                                {{ $price->badge ?: 'Terlaris' }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($price->subtitle)
                                        <p class="text-sm {{ $isPopular ? 'text-zinc-400' : 'text-zinc-600' }} mb-4">{{ $price->subtitle }}</p>
                                    @endif

                                    <div class="mb-6 pb-6 border-b {{ $isPopular ? 'border-zinc-800' : 'border-zinc-100' }}">
                                        <span class="font-mono text-[11px] uppercase tracking-wider {{ $isPopular ? 'text-zinc-400' : 'text-zinc-500' }} block mb-1">Mulai dari</span>
                                        <span class="font-display text-3xl font-bold tracking-tight tabular-nums">
                                            Rp {{ number_format((float) $price->price, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    <ul class="space-y-2.5 mb-8">
                                        @if(is_array($price->features))
                                            @foreach($price->features as $feature)
                                                @if(trim((string) $feature) !== '')
                                                    <li class="flex items-start gap-2.5 text-sm {{ $isPopular ? 'text-zinc-300' : 'text-zinc-600' }}">
                                                        <i data-lucide="check" class="w-4 h-4 {{ $isPopular ? 'text-primary-light' : 'text-primary' }} shrink-0 mt-0.5"></i>
                                                        <span>{{ trim($feature) }}</span>
                                                    </li>
                                                @endif
                                            @endforeach
                                        @endif
                                    </ul>
                                </div>

                                <a href="{{ $price->resolved_link }}"
                                   class="inline-flex items-center justify-center gap-2 w-full py-3.5 px-5 rounded-xl text-sm font-semibold transition-colors {{ $isPopular ? 'bg-primary hover:bg-primary-dark text-white' : 'bg-zinc-950 hover:bg-primary text-white' }}">
                                    <span>{{ $price->button_text ?: 'Pesan Sekarang' }}</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </a>
                            </div>
                        @empty
                            <div class="col-span-full studio-card p-10 text-center">
                                <p class="text-sm font-semibold text-zinc-900 mb-1">Paket untuk kategori ini sedang disiapkan</p>
                                <p class="text-sm text-zinc-500">Anda tetap dapat mengajukan brief khusus untuk {{ $currentCategory->name }} melalui form penawaran atau WhatsApp.</p>
                            </div>
                        @endforelse

                        <!-- Custom Request Card -->
                        <div class="rounded-2xl bg-zinc-950 text-white border border-zinc-800 p-7 flex flex-col justify-between">
                            <div class="space-y-3">
                                <div class="w-10 h-10 rounded-xl bg-zinc-900 border border-zinc-800 text-primary-light flex items-center justify-center">
                                    <i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                                </div>
                                <h2 class="font-display text-xl font-bold tracking-tight">Butuh Paket Kustom?</h2>
                                <p class="text-sm text-zinc-400 leading-relaxed">
                                    Punya spesifikasi khusus untuk {{ $currentCategory->name }} yang belum tercantum? Konsultasikan gratis agar kami hitung estimasi terbaiknya.
                                </p>
                            </div>
                            <div class="pt-6 mt-6 border-t border-zinc-800 flex flex-col sm:flex-row gap-2.5">
                                <a href="{{ route('pesan', ['category_id' => $currentCategory->id]) }}" class="flex-1 inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-primary hover:bg-primary-dark text-white text-xs font-semibold transition-colors">
                                    <span>Minta Penawaran</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konsultasi paket kustom untuk ' . $currentCategory->name) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-zinc-900 border border-zinc-800 hover:bg-zinc-800 text-white text-xs font-semibold transition-colors">
                                    <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                                    <span>WhatsApp</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
