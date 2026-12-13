@props(['name'])
@php
    $key = strtolower(trim($name));
@endphp

<span class="inline-flex items-center justify-center w-6 h-6 shrink-0 text-zinc-700">
@switch(true)
    @case(str_contains($key, 'flutter'))
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" aria-hidden="true">
            <path d="M14.3 2.5L4.8 12l2.9 2.9 12.4-12.4h-5.8z" fill="#47C5FB"/>
            <path d="M14.3 11.4l-5 5 2.9 2.9 7.9-7.9h-5.8z" fill="#47C5FB"/>
            <path d="M9.3 16.4l2.9 2.9 5 2.2h-5.8l-2.1-2.1v-3z" fill="#00569E"/>
            <path d="M9.3 16.4l4.3-1.4-1.4 4.3-2.9-2.9z" fill="#00B5F8"/>
        </svg>
        @break
    @case(str_contains($key, 'laravel'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#FF2D20]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 7l4.5-2.5L12 7v5l-4.5 2.5L3 12V7z"/>
            <path d="M12 12l4.5-2.5L21 12v5l-4.5 2.5L12 17v-5z"/>
            <path d="M7.5 14.5l4.5 2.5"/>
        </svg>
        @break
    @case(str_contains($key, 'react'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#087EA4]" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/>
            <ellipse cx="12" cy="12" rx="9" ry="3.8"/>
            <ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(60 12 12)"/>
            <ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(120 12 12)"/>
        </svg>
        @break
    @case(str_contains($key, 'next'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#111111]" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="10" fill="#111111"/>
            <path d="M8.4 15.8V8.4l7.8 9.6M15.4 8.4v4.4" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break
    @case(str_contains($key, 'node'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#339933]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true">
            <polygon points="12 2.5 20 7 20 17 12 21.5 4 17 4 7"/>
            <path d="M9.5 14.5v-5l5 5v-5" stroke-linecap="round"/>
        </svg>
        @break
    @case(str_contains($key, 'javascript') || $key === 'js')
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" aria-hidden="true">
            <rect x="2.5" y="2.5" width="19" height="19" rx="3.5" fill="#F7DF1E"/>
            <path d="M11 10.5v5a2 2 0 0 1-2.2 2c-.9 0-1.5-.4-1.8-1M14.2 15.7c.3.7 1 1.3 2.1 1.3 1.1 0 2-.6 2-1.7 0-1.1-.7-1.5-1.9-1.9-1-.3-1.6-.6-1.6-1.4 0-.7.6-1.3 1.5-1.3.8 0 1.3.3 1.6.9" stroke="#111111" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break
    @case(str_contains($key, 'php') && !str_contains($key, 'phpmyadmin'))
        <svg viewBox="0 0 24 24" class="w-6 h-5" fill="none" aria-hidden="true">
            <ellipse cx="12" cy="12" rx="11" ry="6.5" fill="#777BB3"/>
            <text x="12" y="14.7" text-anchor="middle" fill="#FFFFFF" font-family="ui-sans-serif, system-ui, sans-serif" font-size="7.5" font-weight="800" font-style="italic">php</text>
        </svg>
        @break
    @case(str_contains($key, 'mysql') || str_contains($key, 'phpmyadmin') || str_contains($key, 'postgres') || str_contains($key, 'sql'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#00758F]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <ellipse cx="12" cy="6" rx="7" ry="2.8"/>
            <path d="M5 6v6c0 1.55 3.13 2.8 7 2.8s7-1.25 7-2.8V6"/>
            <path d="M5 12v6c0 1.55 3.13 2.8 7 2.8s7-1.25 7-2.8v-6"/>
        </svg>
        @break
    @case(str_contains($key, 'tailwind') || $key === 'css')
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" aria-hidden="true">
            <path d="M6.8 10.2c1-3.2 3-4.7 5.8-4.7 4 0 4.6 3 6.6 3.5 1.3.3 2.4-.2 3.3-1.5-1 3.2-3 4.7-5.8 4.7-4 0-4.6-3-6.6-3.5-1.3-.3-2.4.2-3.3 1.5zM1.5 16.5c1-3.2 3-4.7 5.8-4.7 4 0 4.6 3 6.6 3.5 1.3.3 2.4-.2 3.3-1.5-1 3.2-3 4.7-5.8 4.7-4 0-4.6-3-6.6-3.5-1.3-.3-2.4.2-3.3 1.5z" fill="#06B6D4"/>
        </svg>
        @break
    @case(str_contains($key, 'figma'))
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" aria-hidden="true">
            <path d="M9 3h3v6H9a3 3 0 0 1 0-6z" fill="#F24E1E"/>
            <path d="M12 3h3a3 3 0 0 1 0 6h-3V3z" fill="#FF7262"/>
            <path d="M12 12a3 3 0 1 1 6 0 3 3 0 0 1-6 0z" fill="#1ABCFE"/>
            <path d="M9 9h3v6H9a3 3 0 0 1 0-6z" fill="#A259FF"/>
            <path d="M9 15h3v3a3 3 0 1 1-3-3z" fill="#0ACF83"/>
        </svg>
        @break
    @case(str_contains($key, 'seo'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#2563EB]" fill="none" aria-hidden="true">
            <rect x="3.5" y="13" width="3.2" height="7.5" rx="1.2" fill="currentColor" opacity="0.45"/>
            <rect x="8.8" y="9.5" width="3.2" height="11" rx="1.2" fill="currentColor" opacity="0.72"/>
            <rect x="14.1" y="5.5" width="3.2" height="15" rx="1.2" fill="currentColor"/>
            <path d="M19 5l1.5 1.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        @break
    @case(str_contains($key, 'api'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#2563EB]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 12h6"/>
            <path d="M7 8a4 4 0 0 0 0 8h2"/>
            <path d="M17 8a4 4 0 0 1 0 8h-2"/>
        </svg>
        @break
    @case(str_contains($key, 'github'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-zinc-900" fill="currentColor" aria-hidden="true">
            <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0 1 12 6.844a9.59 9.59 0 0 1 2.504.337c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0 0 22 12.017C22 6.484 17.522 2 12 2z"/>
        </svg>
        @break
    @case(str_contains($key, 'vercel'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-zinc-950" fill="currentColor" aria-hidden="true">
            <polygon points="12 4 21 19 3 19"/>
        </svg>
        @break
    @case(str_contains($key, 'firebase'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-[#F59E0B]" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 17L8 4l4 6 4-4 3 11-7 4-7-4z"/>
        </svg>
        @break
    @case(str_contains($key, 'midtrans') || str_contains($key, 'duitku') || str_contains($key, 'ipaymu'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="5" width="18" height="14" rx="2.5"/>
            <path d="M3 10h18M7 15h4"/>
        </svg>
        @break
    @case(str_contains($key, 'hostinger') || str_contains($key, 'rajaongkir'))
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-zinc-700" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="6" rx="1.5"/>
            <rect x="3" y="14" width="18" height="6" rx="1.5"/>
            <circle cx="7" cy="7" r="0.75" fill="currentColor"/>
            <circle cx="7" cy="17" r="0.75" fill="currentColor"/>
        </svg>
        @break
    @default
        <svg viewBox="0 0 24 24" class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="16 18 22 12 16 6"/>
            <polyline points="8 6 2 12 8 18"/>
        </svg>
@endswitch
</span>