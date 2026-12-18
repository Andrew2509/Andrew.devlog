@php
    $aiEnabled = setting('ai_chat_enabled', '1') === '1';
    $aiWelcome = trim((string) setting('ai_welcome_message', '')) ?: \App\Services\AiKnowledgeContextService::DEFAULT_WELCOME_MESSAGE;
    $aiWhatsappUrl = whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi langsung dengan admin.');
    $aiMascotWebp180 = asset('assets/image/optimized/ai-mascot-180.webp');
    $aiMascotWebp360 = asset('assets/image/optimized/ai-mascot-360.webp');
    $aiMascotFallback = asset('assets/image/optimized/ai-mascot-180.png');
    $quickQuestions = [
        'Apa saja layanan yang tersedia?',
        'Berapa harga pembuatan website?',
        'Bisa membuat aplikasi Android?',
        'Bagaimana cara memesan layanan?',
        'Bisa melihat portofolio?',
    ];
@endphp

@if($aiEnabled)
<div
    id="andrew-ai-widget"
    x-data="andrewAiChat({
        historyUrl: @js(route('api.ai_chat.history')),
        messageUrl: @js(route('api.ai_chat.message')),
        clearUrl: @js(route('api.ai_chat.clear')),
        welcomeMessage: @js($aiWelcome),
        whatsappUrl: @js($aiWhatsappUrl),
        quickQuestions: @js($quickQuestions)
    })"
    @keydown.escape.window="if (open) closePanel()"
    class="fixed bottom-5 right-5 z-50 flex flex-col items-end"
>
    {{-- Chat Panel (lazy-mounted on first click to keep initial hydration ultra-fast) --}}
    <template x-if="panelMounted">
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-3 scale-95"
        role="dialog"
        aria-modal="false"
        aria-label="Andrew AI Assistant Chat"
        class="fixed inset-x-3 bottom-3 top-16 sm:inset-auto sm:relative sm:mb-3 sm:w-[392px] sm:h-[580px] sm:max-h-[calc(100vh-6.5rem)] bg-white border border-slate-200/90 rounded-2xl shadow-[0_24px_60px_-14px_rgba(15,23,42,0.28)] flex flex-col overflow-hidden"
    >
        {{-- Header --}}
        <div class="bg-[#2563EB] text-white px-4 py-3.5 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center p-0.5 shadow-sm shrink-0 overflow-hidden">
                    <picture>
                        <source type="image/webp" srcset="{{ $aiMascotWebp180 }}">
                        <img src="{{ $aiMascotFallback }}" alt="Andrew AI Mascot" width="40" height="40" loading="lazy" decoding="async" class="w-full h-full object-contain">
                    </picture>
                </div>
                <div class="min-w-0">
                    <p class="font-display font-bold text-[15px] leading-tight truncate">Andrew AI Assistant</p>
                    <p class="text-[11px] text-blue-100 leading-tight mt-0.5 truncate">Andrew.DevLog Studio</p>
                    <div class="flex items-center gap-1.5 mt-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 ring-2 ring-emerald-400/30 shrink-0"></span>
                        <span class="text-[11px] font-medium text-blue-50">Online &middot; Siap membantu</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button
                    type="button"
                    @click="confirmClear = !confirmClear"
                    :disabled="sending || messages.length === 0"
                    class="w-8 h-8 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 disabled:opacity-40 flex items-center justify-center transition-colors cursor-pointer"
                    title="Bersihkan percakapan"
                    aria-label="Bersihkan percakapan"
                >
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </button>
                <button
                    type="button"
                    @click="closePanel()"
                    class="w-8 h-8 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 flex items-center justify-center transition-colors cursor-pointer"
                    title="Minimalkan chat"
                    aria-label="Minimalkan chat"
                >
                    <i data-lucide="minus" class="w-4 h-4"></i>
                </button>
                <button
                    type="button"
                    @click="closePanel()"
                    class="w-8 h-8 rounded-lg text-blue-100 hover:text-white hover:bg-white/15 flex items-center justify-center transition-colors cursor-pointer"
                    title="Tutup chat"
                    aria-label="Tutup chat"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- Inline Clear Confirmation Strip --}}
        <div
            x-show="confirmClear"
            x-cloak
            class="px-4 py-2.5 bg-blue-50 border-b border-blue-100 flex items-center justify-between gap-2 text-xs shrink-0"
        >
            <span class="text-slate-700 font-medium">Mulai ulang percakapan ini?</span>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="confirmClear = false" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 text-slate-600 font-semibold hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="clearHistory()" class="px-2.5 py-1 rounded-md bg-[#2563EB] text-white font-semibold hover:bg-blue-700 cursor-pointer">
                    Ya, Reset
                </button>
            </div>
        </div>

        {{-- Scrollable Messages Feed --}}
        <div
            x-ref="messagesBody"
            class="flex-1 overflow-y-auto custom-scrollbar bg-[#F8FAFC] px-4 py-4 space-y-4"
        >
            {{-- Welcome Message Bubble --}}
            <div class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-full bg-white border border-blue-100 text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 8V4H8" />
                        <rect width="16" height="12" x="4" y="8" rx="3" />
                        <path d="M9 13v2" />
                        <path d="M15 13v2" />
                    </svg>
                </div>
                <div class="max-w-[85%] space-y-1">
                    <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-sm px-3.5 py-3 text-[13px] text-slate-800 leading-relaxed shadow-2xs">
                        <div x-html="formatMessage(welcomeMessage)"></div>
                    </div>
                    <p class="text-[10px] text-slate-400 pl-1" x-text="welcomeTime"></p>
                </div>
            </div>

            {{-- Suggested Quick Questions (Visible immediately when no messages yet) --}}
            <div x-show="messages.length === 0" class="pl-9 space-y-1.5">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Pertanyaan populer</p>
                <template x-for="q in quickQuestions" :key="q">
                    <button
                        type="button"
                        @click="sendQuickQuestion(q)"
                        :disabled="sending"
                        class="w-full text-left px-3.5 py-2.5 rounded-xl bg-white hover:bg-blue-50/80 border border-slate-200 hover:border-blue-300 text-xs font-medium text-slate-700 hover:text-[#2563EB] transition-all flex items-center justify-between gap-2 shadow-2xs cursor-pointer disabled:opacity-50"
                    >
                        <span x-text="q"></span>
                        <span class="text-slate-300 text-xs shrink-0">&rsaquo;</span>
                    </button>
                </template>
            </div>

            {{-- Dynamic Conversation Messages --}}
            <template x-for="msg in messages" :key="msg.id">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex items-start gap-2.5'">
                    {{-- Bot Avatar --}}
                    <template x-if="msg.role !== 'user'">
                        <div class="w-7 h-7 rounded-full bg-white border border-blue-100 text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                            <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 8V4H8" />
                                <rect width="16" height="12" x="4" y="8" rx="3" />
                                <path d="M9 13v2" />
                                <path d="M15 13v2" />
                            </svg>
                        </div>
                    </template>

                    <div :class="msg.role === 'user' ? 'max-w-[82%] flex flex-col items-end space-y-1' : 'max-w-[85%] space-y-1'">
                        <div
                            :class="msg.role === 'user'
                                ? 'bg-[#2563EB] text-white rounded-2xl rounded-tr-sm px-3.5 py-2.5 text-[13px] leading-relaxed shadow-sm'
                                : 'bg-white border border-slate-200/80 text-slate-800 rounded-2xl rounded-tl-sm px-3.5 py-3 text-[13px] leading-relaxed shadow-2xs'"
                        >
                            <div x-html="formatMessage(msg.content, msg.role === 'user')"></div>
                        </div>
                        <p class="text-[10px] text-slate-400 px-1" x-text="msg.time"></p>
                    </div>
                </div>
            </template>

            {{-- Typing Indicator --}}
            <div x-show="sending" x-cloak class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-full bg-white border border-blue-100 text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                    <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 8V4H8" />
                        <rect width="16" height="12" x="4" y="8" rx="3" />
                        <path d="M9 13v2" />
                        <path d="M15 13v2" />
                    </svg>
                </div>
                <div class="bg-white border border-slate-200/80 rounded-2xl rounded-tl-sm px-4 py-3 inline-flex items-center gap-1.5 shadow-2xs" aria-label="Andrew AI sedang mengetik">
                    <span class="ai-typing-dot"></span>
                    <span class="ai-typing-dot"></span>
                    <span class="ai-typing-dot"></span>
                </div>
            </div>
        </div>

        {{-- Error Banner --}}
        <div
            x-show="errorMessage"
            x-cloak
            class="px-4 py-2 bg-amber-50 border-t border-amber-200 text-[11px] text-amber-800 flex items-center justify-between gap-2 shrink-0"
        >
            <span x-text="errorMessage"></span>
            <button type="button" @click="errorMessage = ''" class="text-amber-700 hover:text-amber-900 font-bold cursor-pointer">&times;</button>
        </div>

        {{-- Quick Shortcut Chips Strip --}}
        <div class="px-3 pt-2 pb-1.5 bg-white border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0">
            <button type="button" @click="sendQuickQuestion('Apa saja layanan yang tersedia?')" :disabled="sending" class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-200 text-[11px] font-medium text-slate-600 hover:text-[#2563EB] whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50">
                Layanan
            </button>
            <button type="button" @click="sendQuickQuestion('Berapa harga pembuatan website?')" :disabled="sending" class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-200 text-[11px] font-medium text-slate-600 hover:text-[#2563EB] whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50">
                Harga
            </button>
            <button type="button" @click="sendQuickQuestion('Bisa melihat portofolio?')" :disabled="sending" class="px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-200 text-[11px] font-medium text-slate-600 hover:text-[#2563EB] whitespace-nowrap transition-colors cursor-pointer disabled:opacity-50">
                Portofolio
            </button>
            <a href="{{ $aiWhatsappUrl }}" :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="ml-auto px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-semibold text-emerald-700 whitespace-nowrap inline-flex items-center gap-1 transition-colors">
                <x-brand-icon name="whatsapp" class="w-3.5 h-3.5" />
                <span>Hubungi Admin</span>
            </a>
        </div>

        {{-- Message Composer --}}
        <form @submit.prevent="submitMessage()" class="px-3 pb-3 pt-1 bg-white shrink-0">
            <div class="flex items-end gap-2 rounded-xl border border-slate-200 bg-slate-50/70 focus-within:bg-white focus-within:border-[#2563EB] focus-within:ring-2 focus-within:ring-blue-600/15 px-3 py-2 transition-all">
                <textarea
                    x-ref="composerInput"
                    x-model="draft"
                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); submitMessage(); }"
                    @input="autoResize($el)"
                    rows="1"
                    maxlength="800"
                    :disabled="sending"
                    placeholder="Tulis pesan..."
                    aria-label="Tulis pesan untuk Andrew AI Assistant"
                    class="flex-1 bg-transparent resize-none text-[13px] text-slate-900 placeholder:text-slate-400 focus:outline-none max-h-24 leading-5 py-0.5 disabled:opacity-60"
                ></textarea>

                <button
                    type="submit"
                    :disabled="sending || !draft.trim()"
                    aria-label="Kirim pesan"
                    class="w-9 h-9 rounded-xl bg-[#2563EB] hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white flex items-center justify-center shrink-0 transition-colors cursor-pointer disabled:cursor-not-allowed shadow-xs"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="mt-1.5 flex items-center justify-between px-1 text-[10px] text-slate-400">
                <span>Enter kirim &middot; Shift+Enter baris baru</span>
                <span x-show="draft.length > 500" x-text="`${draft.length}/800`" class="font-mono"></span>
            </div>
        </form>
    </div>
    </template>

    {{-- Floating Mascot Robot Launcher (hidden on mobile when panel is open so Send button stays unobstructed) --}}
    <div class="relative inline-flex items-center justify-center group">
        {{-- Hover / Focus Tooltip Pill ("Tanya AI") --}}
        <span
            x-show="!open"
            aria-hidden="true"
            class="pointer-events-none absolute right-full mr-2.5 top-1/2 -translate-y-1/2 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#2563EB] text-white text-xs font-bold tracking-tight whitespace-nowrap shadow-[0_12px_28px_-6px_rgba(37,99,235,0.6)] border border-blue-400/50 opacity-0 translate-x-2 scale-95 group-hover:opacity-100 group-hover:translate-x-0 group-hover:scale-100 group-focus-within:opacity-100 group-focus-within:translate-x-0 group-focus-within:scale-100 transition-all duration-200 ease-out"
        >
            <svg viewBox="0 0 24 24" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 8V4H8" />
                <rect width="16" height="12" x="4" y="8" rx="3" />
                <path d="M9 13v2" />
                <path d="M15 13v2" />
            </svg>
            <span>Tanya AI</span>
            <span class="absolute -right-1 top-1/2 -translate-y-1/2 w-2.5 h-2.5 bg-[#2563EB] rotate-45 rounded-[2px]"></span>
        </span>

        {{-- Unread Indicator Badge --}}
        <span
            x-show="hasUnread && !open"
            x-cloak
            aria-hidden="true"
            class="pointer-events-none absolute top-0.5 right-0.5 z-10 w-5 h-5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white shadow-sm"
        >1</span>

        <button
            type="button"
            @click="togglePanel()"
            :aria-expanded="open.toString()"
            :class="open
                ? 'hidden sm:inline-flex h-11 px-4 rounded-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white shadow-[0_14px_32px_-8px_rgba(37,99,235,0.55)] border border-blue-500 items-center gap-2'
                : 'inline-flex items-center justify-center relative bg-transparent p-0 border-0'"
            aria-label="Buka Andrew AI Assistant"
            class="relative transition-all duration-200 cursor-pointer focus:outline-none"
        >
            {{-- Mascot Robot Image (Closed State) --}}
            <span x-show="!open" class="block w-[78px] h-[78px] sm:w-[88px] sm:h-[88px] animate-float-slow">
                <picture>
                    <source type="image/webp" srcset="{{ $aiMascotWebp180 }} 180w, {{ $aiMascotWebp360 }} 360w" sizes="88px">
                    <img
                        src="{{ $aiMascotFallback }}"
                        alt=""
                        width="88"
                        height="88"
                        loading="lazy"
                        decoding="async"
                        class="w-full h-full object-contain drop-shadow-[0_12px_20px_rgba(37,99,235,0.34)] transition-transform duration-200 group-hover:scale-110 group-hover:-translate-y-1 group-active:scale-95"
                    >
                </picture>
            </span>

            {{-- Compact Close Pill (Open State on Desktop) --}}
            <span x-show="open" x-cloak class="inline-flex items-center gap-1.5">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span class="text-xs font-semibold">Tutup</span>
            </span>
        </button>
    </div>
</div>
@endif
