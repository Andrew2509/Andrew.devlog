@props(['title' => 'Andrew.DevLog Journal', 'category' => 'Artikel', 'compact' => false])

<div class="relative w-full h-full overflow-hidden bg-gradient-to-br from-[#F8FAFC] via-[#EFF6FF] to-[#E0F2FE] flex flex-col justify-between {{ $compact ? 'p-3' : 'p-5 sm:p-6' }}">
    {{-- Subtle abstract editorial grid --}}
    <svg aria-hidden="true" class="absolute inset-0 w-full h-full opacity-45 pointer-events-none" viewBox="0 0 400 260" fill="none" preserveAspectRatio="xMidYMid slice">
        <defs>
            <pattern id="editorialFallbackGrid-{{ md5($title . $category) }}" width="28" height="28" patternUnits="userSpaceOnUse">
                <path d="M 28 0 L 0 0 0 28" stroke="#93C5FD" stroke-width="0.6" stroke-opacity="0.45" />
            </pattern>
        </defs>
        <rect width="400" height="260" fill="url(#editorialFallbackGrid-{{ md5($title . $category) }})" />
        <circle cx="330" cy="48" r="72" fill="#2563EB" fill-opacity="0.08" />
        <circle cx="64" cy="224" r="64" fill="#0EA5E9" fill-opacity="0.09" />
    </svg>

    <div class="relative z-10 flex items-center justify-end gap-2">
        @if(!$compact)
            <span class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#64748B]">Journal</span>
        @endif
    </div>

    @if(!$compact)
        <div class="relative z-10 mt-auto pt-4">
            <p class="font-display text-sm sm:text-base font-bold text-[#111827] leading-snug line-clamp-2">
                {{ $title }}
            </p>
        </div>
    @endif
</div>
