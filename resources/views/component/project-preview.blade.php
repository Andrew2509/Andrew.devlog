@props([
    'title' => 'Digital Product',
    'category' => 'Web Application',
    'slug' => 'app',
])
@php
    $cat = strtolower((string) $category);
    $isDashboard = str_contains($cat, 'saas') || str_contains($cat, 'dashboard') || str_contains($cat, 'web app') || str_contains($cat, 'sistem');
    $isMobile = str_contains($cat, 'mobile') || str_contains($cat, 'android') || str_contains($cat, 'ios');
    $isEcommerce = str_contains($cat, 'commerce') || str_contains($cat, 'toko');
@endphp

<div class="w-full h-full bg-zinc-100 p-4 sm:p-5 flex flex-col justify-between select-none relative overflow-hidden">
    <!-- Subtle Architectural Grid -->
    <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>

    <!-- Miniature App Window -->
    <div class="relative z-10 w-full h-full bg-white rounded-xl border border-zinc-200/90 shadow-xs overflow-hidden flex flex-col">
        <!-- Browser Top Bar -->
        <div class="h-7 px-3 border-b border-zinc-100 bg-zinc-50/80 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-zinc-300"></span>
                <span class="w-2 h-2 rounded-full bg-zinc-300"></span>
                <span class="w-2 h-2 rounded-full bg-zinc-300"></span>
            </div>
            <div class="px-2 py-0.5 rounded bg-white border border-zinc-200/70 font-mono text-[9px] text-zinc-600 truncate max-w-[160px]">
                andrewdevlog.app/{{ \Illuminate\Support\Str::slug($slug) }}
            </div>
            <span class="font-mono text-[8px] font-semibold uppercase tracking-wider text-primary">{{ $isMobile ? 'APP' : 'WEB' }}</span>
        </div>

        <!-- Body Wireframe tailored to Category -->
        @if($isDashboard)
            <div class="flex-1 grid grid-cols-12 gap-2.5 p-3">
                <div class="col-span-3 rounded-lg bg-zinc-50 border border-zinc-100 p-2 space-y-1.5">
                    <div class="h-2 w-8 rounded bg-zinc-900/80"></div>
                    <div class="h-1.5 w-full rounded bg-zinc-200 mt-2"></div>
                    <div class="h-1.5 w-4/5 rounded bg-zinc-200"></div>
                    <div class="h-1.5 w-3/4 rounded bg-primary/30"></div>
                    <div class="h-1.5 w-4/5 rounded bg-zinc-200"></div>
                </div>
                <div class="col-span-9 flex flex-col gap-2">
                    <div class="grid grid-cols-3 gap-2">
                        <div class="p-2 rounded-lg bg-zinc-50 border border-zinc-100">
                            <div class="h-1.5 w-8 bg-zinc-300 rounded mb-1.5"></div>
                            <div class="h-3 w-10 bg-zinc-900 rounded"></div>
                        </div>
                        <div class="p-2 rounded-lg bg-zinc-50 border border-zinc-100">
                            <div class="h-1.5 w-8 bg-zinc-300 rounded mb-1.5"></div>
                            <div class="h-3 w-12 bg-primary rounded"></div>
                        </div>
                        <div class="p-2 rounded-lg bg-zinc-50 border border-zinc-100">
                            <div class="h-1.5 w-8 bg-zinc-300 rounded mb-1.5"></div>
                            <div class="h-3 w-9 bg-emerald-500/80 rounded"></div>
                        </div>
                    </div>
                    <div class="flex-1 rounded-lg bg-zinc-50 border border-zinc-100 p-2.5 flex items-end gap-1.5">
                        <div class="flex-1 bg-zinc-200 rounded-t h-1/3"></div>
                        <div class="flex-1 bg-zinc-200 rounded-t h-1/2"></div>
                        <div class="flex-1 bg-primary/35 rounded-t h-3/4"></div>
                        <div class="flex-1 bg-zinc-200 rounded-t h-2/3"></div>
                        <div class="flex-1 bg-primary rounded-t h-full"></div>
                        <div class="flex-1 bg-zinc-200 rounded-t h-3/5"></div>
                    </div>
                </div>
            </div>
        @elseif($isMobile)
            <div class="flex-1 flex items-center justify-center p-3 gap-3 bg-zinc-50/50">
                <div class="w-24 h-full max-h-36 rounded-xl bg-white border-2 border-zinc-900 p-2 flex flex-col justify-between shadow-xs">
                    <div class="w-8 h-1 rounded-full bg-zinc-200 mx-auto"></div>
                    <div class="space-y-1.5">
                        <div class="h-8 rounded-md bg-primary/10 border border-primary/20"></div>
                        <div class="h-2 w-3/4 rounded bg-zinc-800"></div>
                        <div class="h-1.5 w-full rounded bg-zinc-200"></div>
                    </div>
                    <div class="h-4 rounded bg-zinc-900"></div>
                </div>
                <div class="flex-1 space-y-2 max-w-[140px]">
                    <span class="inline-block px-2 py-0.5 rounded bg-primary-50 text-primary font-mono text-[9px] font-semibold">Mobile UI</span>
                    <p class="text-[11px] font-bold text-zinc-900 leading-snug line-clamp-2">{{ $title }}</p>
                    <div class="h-1.5 w-4/5 rounded bg-zinc-200"></div>
                    <div class="h-1.5 w-3/5 rounded bg-zinc-200"></div>
                </div>
            </div>
        @elseif($isEcommerce)
            <div class="flex-1 p-3 flex flex-col gap-2.5">
                <div class="flex items-center justify-between">
                    <div class="h-2.5 w-20 rounded bg-zinc-900"></div>
                    <div class="flex gap-1.5">
                        <div class="h-2 w-8 rounded bg-zinc-200"></div>
                        <div class="h-2 w-8 rounded bg-primary/60"></div>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2 flex-1">
                    @for($k = 0; $k < 3; $k++)
                        <div class="rounded-lg border border-zinc-100 bg-zinc-50 p-1.5 flex flex-col justify-between">
                            <div class="h-10 rounded bg-zinc-200/70"></div>
                            <div class="space-y-1 pt-1">
                                <div class="h-1.5 w-4/5 bg-zinc-800 rounded"></div>
                                <div class="h-1.5 w-1/2 bg-primary rounded"></div>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        @else
            <div class="flex-1 p-3.5 flex flex-col justify-between">
                <div class="space-y-2">
                    <span class="inline-block px-2 py-0.5 rounded bg-zinc-100 text-zinc-600 font-mono text-[9px] font-medium">{{ $category }}</span>
                    <p class="text-xs font-bold text-zinc-900 leading-snug line-clamp-2">{{ $title }}</p>
                    <div class="h-1.5 w-5/6 rounded bg-zinc-200"></div>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2">
                    <div class="h-10 rounded-lg bg-zinc-50 border border-zinc-200/70 p-2">
                        <div class="h-1.5 w-8 bg-primary rounded mb-1"></div>
                        <div class="h-1.5 w-12 bg-zinc-200 rounded"></div>
                    </div>
                    <div class="h-10 rounded-lg bg-zinc-950 p-2">
                        <div class="h-1.5 w-8 bg-white/80 rounded mb-1"></div>
                        <div class="h-1.5 w-10 bg-white/30 rounded"></div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
