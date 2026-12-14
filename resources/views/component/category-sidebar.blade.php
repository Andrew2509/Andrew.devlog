@php
    $categories = \App\Models\ServiceCategory::whereNull('parent_id')
        ->with(['children' => function ($q) {
            $q->orderBy('order')->orderBy('name');
        }])
        ->orderBy('order')
        ->orderBy('name')
        ->get();
    $currentCategory = $currentCategory ?? null;
@endphp

<aside class="studio-card p-4 space-y-4">
    <div class="px-2 pt-1">
        <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-400">Kategori Layanan</p>
    </div>

    <nav aria-label="Daftar Kategori Layanan" class="space-y-1">
        @forelse($categories as $category)
            @php
                $isActive = $currentCategory && ($currentCategory->id == $category->id || $currentCategory->parent_id == $category->id);
                $hasChildren = $category->children->count() > 0;
            @endphp

            <div>
                <a href="{{ route('harga.layanan', $category->slug) }}"
                   class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $isActive ? 'bg-primary-50 text-primary' : 'text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $isActive ? 'bg-primary text-white' : 'bg-zinc-100 text-zinc-500' }}">
                            <i class="{{ $category->icon ?: 'fas fa-layer-group' }} text-xs"></i>
                        </span>
                        <span class="truncate">{{ $category->display_name }}</span>
                    </span>
                    @if($hasChildren)
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 shrink-0 transition-transform {{ $isActive ? 'rotate-180 text-primary' : 'text-zinc-400' }}"></i>
                    @endif
                </a>

                @if($hasChildren && $isActive)
                    <div class="mt-1 ml-6 pl-3 border-l border-zinc-200 space-y-1">
                        @foreach($category->children as $child)
                            <a href="{{ route('harga.layanan', $child->slug) }}"
                               class="block px-2.5 py-1.5 rounded-lg text-xs font-medium transition-colors {{ $currentCategory && $currentCategory->id == $child->id ? 'bg-zinc-100 text-zinc-950 font-semibold' : 'text-zinc-500 hover:text-zinc-900' }}">
                                {{ $child->display_name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p class="text-xs text-zinc-400 px-2">Belum ada kategori.</p>
        @endforelse
    </nav>
</aside>
