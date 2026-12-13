@props([
    'variant' => 'neutral',
    'dot' => false,
])

@php
    $styles = [
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'danger'  => 'bg-red-50 text-red-700 border-red-200',
        'primary' => 'bg-blue-50 text-blue-700 border-blue-200',
        'info'    => 'bg-sky-50 text-sky-700 border-sky-200',
        'neutral' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
    $dots = [
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger'  => 'bg-red-500',
        'primary' => 'bg-blue-600',
        'info'    => 'bg-sky-500',
        'neutral' => 'bg-slate-400',
    ];
    $style = $styles[$variant] ?? $styles['neutral'];
    $dotColor = $dots[$variant] ?? $dots['neutral'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border {$style}"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>
