@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-14 px-6']) }}>
    <div class="w-12 h-12 rounded-2xl bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-400 mb-4">
        <i data-lucide="{{ $icon }}" class="w-6 h-6"></i>
    </div>
    <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
    @if($description)
        <p class="mt-1 text-sm text-slate-500 max-w-sm">{{ $description }}</p>
    @endif
    @if($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="mt-5 admin-btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>{{ $actionLabel }}</span>
        </a>
    @endif
    @if(!$slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
