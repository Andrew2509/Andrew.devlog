@php
    $aiEnabled = setting('ai_chat_enabled', '1') === '1';
    $aiWelcome = trim((string) setting('ai_welcome_message', '')) ?: \App\Services\AiKnowledgeContextService::DEFAULT_WELCOME_MESSAGE;
    $aiWhatsappUrl = whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi langsung dengan admin.');
    $aiMascotUrl = asset('assets/image/' . rawurlencode('Maskot Robot AI dengan Laptop.png'));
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
    {{-- Chat Panel --}}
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
                    <img src="{{ $aiMascotUrl }}" alt="Andrew AI Mascot" class="w-full h-full object-contain">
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
            <a :href="whatsappUrl" target="_blank" rel="noopener noreferrer" class="ml-auto px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-semibold text-emerald-700 whitespace-nowrap inline-flex items-center gap-1 transition-colors">
                <i class="fa-brands fa-whatsapp text-xs"></i>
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

    {{-- Floating Mascot Robot Launcher (hidden on mobile when panel is open so Send button stays unobstructed) --}}
    <button
        type="button"
        @click="togglePanel()"
        :aria-expanded="open.toString()"
        :class="open
            ? 'hidden sm:inline-flex h-11 px-4 rounded-full bg-[#2563EB] hover:bg-[#1D4ED8] text-white shadow-[0_14px_32px_-8px_rgba(37,99,235,0.55)] border border-blue-500 items-center gap-2'
            : 'inline-flex items-center justify-center relative bg-transparent p-0 border-0'"
        aria-label="Buka Andrew AI Assistant"
        class="group relative transition-all duration-200 cursor-pointer focus:outline-none"
    >
        {{-- Hover / Focus Tooltip Pill ("Tanya AI") --}}
        <span
            x-show="!open"
            class="pointer-events-none absolute right-full mr-2.5 top-1/2 -translate-y-1/2 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#2563EB] text-white text-xs font-bold tracking-tight whitespace-nowrap shadow-[0_12px_28px_-6px_rgba(37,99,235,0.6)] border border-blue-400/50 opacity-0 translate-x-2 scale-95 group-hover:opacity-100 group-hover:translate-x-0 group-hover:scale-100 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:scale-100 transition-all duration-200 ease-out"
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
            class="absolute top-0.5 right-0.5 z-10 w-5 h-5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white shadow-sm"
        >1</span>

        {{-- Mascot Robot Image (Closed State) --}}
        <span x-show="!open" class="block w-[78px] h-[78px] sm:w-[88px] sm:h-[88px] animate-float-slow">
            <img
                src="{{ $aiMascotUrl }}"
                alt="Tanya Andrew AI Assistant"
                class="w-full h-full object-contain drop-shadow-[0_12px_20px_rgba(37,99,235,0.34)] transition-transform duration-200 group-hover:scale-110 group-hover:-translate-y-1 group-active:scale-95"
            >
        </span>

        {{-- Compact Close Pill (Open State on Desktop) --}}
        <span x-show="open" x-cloak class="inline-flex items-center gap-1.5">
            <i data-lucide="x" class="w-4 h-4"></i>
            <span class="text-xs font-semibold">Tutup</span>
        </span>
    </button>
</div>

<script>
    function andrewAiChat(config) {
        return {
            open: false,
            hasUnread: sessionStorage.getItem('andrew_ai_seen') !== '1',
            historyLoaded: false,
            loadingHistory: false,
            sending: false,
            confirmClear: false,
            draft: '',
            errorMessage: '',
            welcomeMessage: config.welcomeMessage || '',
            welcomeTime: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }),
            whatsappUrl: config.whatsappUrl || '#',
            quickQuestions: config.quickQuestions || [],
            messages: [],

            togglePanel() {
                if (this.open) {
                    this.closePanel();
                } else {
                    this.openPanel();
                }
            },

            openPanel() {
                this.open = true;
                this.hasUnread = false;
                sessionStorage.setItem('andrew_ai_seen', '1');
                window.dispatchEvent(new CustomEvent('ai-chat-toggled', { detail: { open: true } }));

                if (!this.historyLoaded) {
                    this.fetchHistory();
                }
                this.$nextTick(() => {
                    this.scrollToBottom();
                    if (this.$refs.composerInput && window.innerWidth >= 640) {
                        this.$refs.composerInput.focus();
                    }
                    if (window.lucide) window.lucide.createIcons();
                });
            },

            closePanel() {
                this.open = false;
                this.confirmClear = false;
                window.dispatchEvent(new CustomEvent('ai-chat-toggled', { detail: { open: false } }));
            },

            async fetchHistory() {
                this.loadingHistory = true;
                try {
                    const res = await fetch(config.historyUrl, {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.welcome_message) this.welcomeMessage = data.welcome_message;
                    if (data.whatsapp_url) this.whatsappUrl = data.whatsapp_url;
                    if (Array.isArray(data.messages)) {
                        this.messages = data.messages;
                    }
                    this.historyLoaded = true;
                    this.$nextTick(() => this.scrollToBottom());
                } catch {
                    // Keep clean welcome state on transient network failure
                } finally {
                    this.loadingHistory = false;
                }
            },

            sendQuickQuestion(question) {
                if (this.sending) return;
                this.draft = question;
                this.submitMessage();
            },

            async submitMessage() {
                const text = this.draft.trim();
                if (!text || this.sending) return;

                this.sending = true;
                this.errorMessage = '';
                this.confirmClear = false;

                const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false });
                const tempId = 'temp-' + Date.now();
                this.messages.push({
                    id: tempId,
                    role: 'user',
                    content: text,
                    time: nowTime,
                });

                this.draft = '';
                if (this.$refs.composerInput) {
                    this.$refs.composerInput.style.height = 'auto';
                }
                this.$nextTick(() => this.scrollToBottom());

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch(config.messageUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ message: text }),
                    });

                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        const fallbackMsg = data.message || 'Maaf, AI Assistant sedang mengalami gangguan. Silakan coba beberapa saat lagi atau hubungi admin melalui WhatsApp.';
                        this.messages.push({
                            id: 'err-' + Date.now(),
                            role: 'assistant',
                            content: fallbackMsg,
                            time: nowTime,
                        });
                        if (res.status === 429) {
                            this.errorMessage = 'Batas pesan sementara tercapai. Tunggu sebentar atau gunakan WhatsApp.';
                        }
                        return;
                    }

                    // Replace optimistic user message with server record
                    const idx = this.messages.findIndex((m) => m.id === tempId);
                    if (idx !== -1 && data.user_message) {
                        this.messages[idx] = data.user_message;
                    }

                    if (data.assistant_message) {
                        this.messages.push(data.assistant_message);
                    }
                } catch {
                    this.messages.push({
                        id: 'net-' + Date.now(),
                        role: 'assistant',
                        content: 'Maaf, koneksi terputus sementara. Silakan periksa internet kamu atau hubungi admin kami melalui WhatsApp: ' + this.whatsappUrl,
                        time: nowTime,
                    });
                } finally {
                    this.sending = false;
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (this.$refs.composerInput && window.innerWidth >= 640) {
                            this.$refs.composerInput.focus();
                        }
                    });
                }
            },

            async clearHistory() {
                if (this.sending) return;
                this.confirmClear = false;
                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    await fetch(config.clearUrl, {
                        method: 'DELETE',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    this.messages = [];
                    this.errorMessage = '';
                } catch {
                    this.errorMessage = 'Gagal membersihkan percakapan. Coba lagi.';
                }
            },

            autoResize(el) {
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 96) + 'px';
            },

            scrollToBottom() {
                const container = this.$refs.messagesBody;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            },

            formatMessage(raw, isUser = false) {
                if (!raw) return '';

                const escapeHtml = (str) => String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');

                const isSafeHref = (url) => /^(?:https?:\/\/|\/(?!\/))/i.test(url);

                // User messages: plain escaped text + clickable URLs
                if (isUser) {
                    return escapeHtml(raw)
                        .replace(/(https?:\/\/[^\s<)]+)/g, (url) => `<a href="${url}" target="_blank" rel="noopener noreferrer" class="underline text-blue-100 hover:text-white break-all">${url}</a>`)
                        .replace(/\r?\n/g, '<br>');
                }

                // Assistant messages: full XSS-safe Markdown-to-UI renderer (zero raw **, ###, *, ---, or backticks)
                const formatInline = (text) => {
                    const tokens = [];
                    const hold = (html) => {
                        const idx = tokens.length;
                        tokens.push(html);
                        return `\u0000TOK${idx}\u0000`;
                    };

                    let s = escapeHtml(text);

                    // 1. Markdown links [Label](url)
                    s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (m, label, url) => {
                        const cleanUrl = url.replace(/&amp;/g, '&');
                        if (!isSafeHref(cleanUrl)) return label;
                        const cleanLabel = label.replace(/\*\*/g, '').replace(/`/g, '').trim();
                        if (cleanUrl.startsWith('https://wa.me/')) {
                            return hold(`<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-semibold text-[12px] transition-colors">${cleanLabel || 'Chat WhatsApp Admin'} &nearr;</a>`);
                        }
                        const isExternal = /^https?:\/\//i.test(cleanUrl);
                        const attrs = isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
                        return hold(`<a href="${cleanUrl}"${attrs} class="underline decoration-blue-300 hover:decoration-blue-600 text-[#2563EB] hover:text-blue-700 font-medium">${cleanLabel}</a>`);
                    });

                    // 2. Inline code `...` — unwrap site routes cleanly, style other code subtly without raw backticks
                    s = s.replace(/`([^`\n]+)`/g, (m, inner) => {
                        const trimmed = inner.trim();
                        if (/^\/(?:harga|portofolio|joki|templates|pesan|blog)(?:\/[a-z0-9-_]+)?$/i.test(trimmed)) {
                            return trimmed;
                        }
                        return hold(`<span class="font-mono text-[11.5px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">${trimmed}</span>`);
                    });

                    // 3. Raw https:// URLs (convert wa.me into clean WhatsApp action chip)
                    s = s.replace(/(https?:\/\/[^\s<)]+?)(?=[.,;:!?)]*(?:\s|$))/g, (url) => {
                        const cleanUrl = url.replace(/&amp;/g, '&');
                        if (cleanUrl.startsWith('https://wa.me/')) {
                            return hold(`<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-semibold text-[12px] transition-colors">Chat WhatsApp Admin &nearr;</a>`);
                        }
                        const display = cleanUrl.replace(/^https?:\/\//i, '').replace(/\/$/, '');
                        return hold(`<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="underline decoration-blue-300 hover:decoration-blue-600 text-[#2563EB] hover:text-blue-700 font-medium break-all">${display}</a>`);
                    });

                    // 4. Clean internal route pills (/harga, /harga/..., /portofolio, /joki, /templates, /pesan, /blog)
                    s = s.replace(/(^|[\s(,:])(\/(?:harga|portofolio|joki|templates|pesan|blog)(?:\/[a-z0-9-_]+)?)/gi, (m, prefix, path) => {
                        return prefix + hold(`<a href="${path}" class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-blue-50 hover:bg-blue-100 text-[#2563EB] font-medium text-[11.5px] transition-colors">${path}</a>`);
                    });

                    // 5. Bold (**text** and __text__) and Italic (*text*)
                    s = s.replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-slate-900">$1</strong>');
                    s = s.replace(/__(.+?)__/g, '<strong class="font-semibold text-slate-900">$1</strong>');
                    s = s.replace(/(^|[^*])\*([^*\n]+?)\*(?!\*)/g, '$1<em class="italic">$2</em>');

                    // 6. Sweep any stray unmatched Markdown syntax tokens so raw ** / ` never leak
                    s = s.replace(/\*\*/g, '').replace(/`/g, '');

                    // 7. Restore protected HTML tokens
                    return s.replace(/\u0000TOK(\d+)\u0000/g, (m, i) => tokens[Number(i)] || '');
                };

                const lines = String(raw).replace(/\r\n/g, '\n').trim().split('\n');
                const blocks = [];
                let listType = null; // 'ul' | 'ol' | null
                let listItems = [];

                const flushList = () => {
                    if (!listType || listItems.length === 0) return;
                    if (listType === 'ul') {
                        blocks.push(`<ul class="space-y-1.5 my-1.5">${listItems.join('')}</ul>`);
                    } else {
                        blocks.push(`<ol class="space-y-1.5 my-1.5">${listItems.join('')}</ol>`);
                    }
                    listType = null;
                    listItems = [];
                };

                for (const rawLine of lines) {
                    const line = rawLine.trim();

                    if (line === '') {
                        flushList();
                        continue;
                    }

                    // Horizontal divider (---, ***, ___)
                    if (/^(?:[-*_]\s*){3,}$/.test(line)) {
                        flushList();
                        blocks.push('<hr class="my-2.5 border-slate-200/80">');
                        continue;
                    }

                    // Markdown heading (#, ##, ###, ...)
                    const headingMatch = line.match(/^#{1,6}\s+(.+)$/);
                    if (headingMatch) {
                        flushList();
                        const titleHtml = formatInline(headingMatch[1].replace(/\s+#+$/, ''));
                        blocks.push(`<div class="font-semibold text-slate-900 text-[13px] leading-snug mt-3 first:mt-0 mb-1">${titleHtml}</div>`);
                        continue;
                    }

                    // Blockquote (> note)
                    const quoteMatch = line.match(/^>\s+(.+)$/);
                    if (quoteMatch) {
                        flushList();
                        blocks.push(`<div class="border-l-2 border-blue-400 bg-blue-50/50 pl-2.5 py-1 my-1.5 rounded-r-md text-[12.5px] text-slate-700">${formatInline(quoteMatch[1])}</div>`);
                        continue;
                    }

                    // Unordered bullet (* item, - item, • item)
                    const ulMatch = line.match(/^(?:[-*•])\s+(.+)$/);
                    if (ulMatch) {
                        if (listType !== 'ul') flushList();
                        listType = 'ul';
                        listItems.push(
                            `<li class="flex items-start gap-2 leading-relaxed">` +
                                `<span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]/75 mt-[7px] shrink-0"></span>` +
                                `<span class="flex-1 min-w-0">${formatInline(ulMatch[1])}</span>` +
                            `</li>`
                        );
                        continue;
                    }

                    // Ordered list (1. item or 1) item)
                    const olMatch = line.match(/^(\d+)[.)]\s+(.+)$/);
                    if (olMatch) {
                        if (listType !== 'ol') flushList();
                        listType = 'ol';
                        listItems.push(
                            `<li class="flex items-start gap-2 leading-relaxed">` +
                                `<span class="text-[11.5px] font-bold text-[#2563EB] tabular-nums mt-[1px] shrink-0">${olMatch[1]}.</span>` +
                                `<span class="flex-1 min-w-0">${formatInline(olMatch[2])}</span>` +
                            `</li>`
                        );
                        continue;
                    }

                    // Regular paragraph line
                    flushList();
                    blocks.push(`<p class="leading-relaxed my-1.5 first:mt-0 last:mb-0">${formatInline(line)}</p>`);
                }

                flushList();
                return `<div class="ai-rich-msg text-[13px] text-slate-700 break-words">${blocks.join('')}</div>`;
            },
        };
    }
</script>
@endif
