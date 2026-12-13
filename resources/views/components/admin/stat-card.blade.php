@props([
    'label',
    'value',
    'icon' => 'activity',
    'tone' => 'blue',
    'subtext' => null,
    'badge' => null,
    'href' => null,
])

@php
    $tones = [
        'blue'    => ['bg' => 'bg-blue-50',    'text' => 'text-blue-600',    'ring' => 'ring-blue-100'],
        'sky'     => ['bg' => 'bg-sky-50',     'text' => 'text-sky-600',     'ring' => 'ring-sky-100'],
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'ring' => 'ring-emerald-100'],
        'amber'   => ['bg' => 'bg-amber-50',   'text' => 'text-amber-600',   'ring' => 'ring-amber-100'],
        'red'     => ['bg' => 'bg-red-50',     'text' => 'text-red-600',     'ring' => 'ring-red-100'],
        'slate'   => ['bg' => 'bg-slate-100',  'text' => 'text-slate-700',   'ring' => 'ring-slate-200'],
    ];
    $t = $tones[$tone] ?? $tones['blue'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => ($href ? 'admin-card-interactive block group' : 'admin-card') . ' p-5']) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="w-10 h-10 rounded-xl {{ $t['bg'] }} {{ $t['text'] }} ring-1 {{ $t['ring'] }} flex items-center justify-center shrink-0">
            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
        </div>

        @if($badge)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                {{ $badge }}
            </span>
        @elseif($href)
            <i data-lucide="arrow-up-right" class="w-4 h-4 text-slate-300 group-hover:text-primary transition-colors"></i>
        @endif
    </div>

    <div class="mt-4">
        <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
        <p class="mt-1 font-display text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
        @if($subtext)
            <p class="mt-1 text-xs text-slate-500 truncate">{{ $subtext }}</p>
        @endif
    </div>
</{{ $tag }}>
