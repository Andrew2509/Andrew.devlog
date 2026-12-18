@php
    $aiChatActive = setting('ai_chat_enabled', '1') === '1';
@endphp
<!-- Native Lightweight WhatsApp Floating Widget -->
<div x-data="{ open: false }"
     @keydown.escape.window="open = false"
     @ai-chat-toggled.window="if ($event.detail && $event.detail.open) open = false"
     class="fixed {{ $aiChatActive ? 'bottom-[110px] sm:bottom-[118px]' : 'bottom-5' }} right-5 z-40 flex flex-col items-end gap-3">

    <!-- Quick Popover Card -->
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-2 scale-95"
         class="w-80 bg-white border border-zinc-200 rounded-2xl shadow-2xl overflow-hidden">

        <div class="bg-zinc-950 px-5 py-4 flex items-center justify-between text-white">
            <div class="flex items-center gap-3">
                <div class="relative w-9 h-9 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center p-1.5">
                    <img src="{{ site_logo_url() }}" alt="{{ setting('site_name') ?: 'Andrew.DevLog' }}" width="24" height="24" loading="lazy" decoding="async" class="w-full h-full object-contain {{ setting('site_logo') ? '' : 'invert' }}">
                    <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-zinc-950"></span>
                </div>
                <div>
                    <p class="text-sm font-bold leading-tight">{{ setting('site_name', 'Andrew.DevLog') }}</p>
                    <p class="text-[11px] text-zinc-400">Konsultasi Teknis &amp; Penawaran</p>
                </div>
            </div>
            <button type="button" @click="open = false" aria-label="Tutup panel WhatsApp" class="text-zinc-400 hover:text-white p-1 cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="p-4 bg-zinc-50 space-y-3">
            <div class="bg-white border border-zinc-200/80 rounded-xl p-3.5 text-xs text-zinc-700 leading-relaxed shadow-2xs">
                Halo! Ada rencana pembuatan website, sistem web, atau tugas coding yang ingin didiskusikan?
            </div>

            <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konsultasi mengenai layanan Anda.') }}"
               target="_blank"
               rel="noopener noreferrer"
               class="flex items-center justify-center gap-2 w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors shadow-xs">
                <x-brand-icon name="whatsapp" class="w-4 h-4" />
                <span>Mulai Chat WhatsApp</span>
            </a>

            <a href="{{ route('pesan') }}"
               class="flex items-center justify-center gap-1.5 w-full py-2.5 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-100 text-zinc-700 text-xs font-semibold transition-colors">
                <span>Atau isi form brief proyek</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>

    <!-- Floating Trigger -->
    <button type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-label="Buka konsultasi WhatsApp"
            class="group relative w-13 h-13 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-950/20 flex items-center justify-center transition-all hover:scale-105 active:scale-95 cursor-pointer border border-emerald-500">
        <span x-show="!open" class="inline-flex items-center justify-center"><x-brand-icon name="whatsapp" class="w-6 h-6" /></span>
        <i data-lucide="x" class="w-5 h-5" x-show="open" x-cloak></i>
    </button>
</div>
