@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if($backUrl)
            <a href="{{ $backUrl }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-primary transition-colors mb-2">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>{{ $backLabel }}</span>
            </a>
        @endif
        <h1 class="font-display text-2xl font-bold tracking-tight text-slate-900 truncate">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    @if(isset($actions) && !$actions->isEmpty())
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @elseif(!$slot->isEmpty())
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>
