export function andrewAiChat(config) {
    return {
        open: false,
        panelMounted: false,
        hasUnread: (() => {
            try {
                return sessionStorage.getItem('andrew_ai_seen') !== '1';
            } catch {
                return true;
            }
        })(),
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
            this.panelMounted = true;
            this.open = true;
            this.hasUnread = false;
            try {
                sessionStorage.setItem('andrew_ai_seen', '1');
            } catch {
                // ignore storage errors
            }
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
                    headers: { Accept: 'application/json' },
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
                        Accept: 'application/json',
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
                        Accept: 'application/json',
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

            if (isUser) {
                return escapeHtml(raw)
                    .replace(/(https?:\/\/[^\s<)]+)/g, (url) => `<a href="${url}" target="_blank" rel="noopener noreferrer" class="underline text-blue-100 hover:text-white break-all">${url}</a>`)
                    .replace(/\r?\n/g, '<br>');
            }

            const formatInline = (text) => {
                const tokens = [];
                const hold = (html) => {
                    const idx = tokens.length;
                    tokens.push(html);
                    return `\u0000TOK${idx}\u0000`;
                };

                let s = escapeHtml(text);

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

                s = s.replace(/`([^`\n]+)`/g, (m, inner) => {
                    const trimmed = inner.trim();
                    if (/^\/(?:harga|portofolio|joki|templates|pesan|blog)(?:\/[a-z0-9-_]+)?$/i.test(trimmed)) {
                        return trimmed;
                    }
                    return hold(`<span class="font-mono text-[11.5px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">${trimmed}</span>`);
                });

                s = s.replace(/(https?:\/\/[^\s<)]+?)(?=[.,;:!?)]*(?:\s|$))/g, (url) => {
                    const cleanUrl = url.replace(/&amp;/g, '&');
                    if (cleanUrl.startsWith('https://wa.me/')) {
                        return hold(`<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-semibold text-[12px] transition-colors">Chat WhatsApp Admin &nearr;</a>`);
                    }
                    const display = cleanUrl.replace(/^https?:\/\//i, '').replace(/\/$/, '');
                    return hold(`<a href="${cleanUrl}" target="_blank" rel="noopener noreferrer" class="underline decoration-blue-300 hover:decoration-blue-600 text-[#2563EB] hover:text-blue-700 font-medium break-all">${display}</a>`);
                });

                s = s.replace(/(^|[\s(,:])(\/(?:harga|portofolio|joki|templates|pesan|blog)(?:\/[a-z0-9-_]+)?)/gi, (m, prefix, path) => {
                    return prefix + hold(`<a href="${path}" class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-blue-50 hover:bg-blue-100 text-[#2563EB] font-medium text-[11.5px] transition-colors">${path}</a>`);
                });

                s = s.replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-slate-900">$1</strong>');
                s = s.replace(/__(.+?)__/g, '<strong class="font-semibold text-slate-900">$1</strong>');
                s = s.replace(/(^|[^*])\*([^*\n]+?)\*(?!\*)/g, '$1<em class="italic">$2</em>');
                s = s.replace(/\*\*/g, '').replace(/`/g, '');

                return s.replace(/\u0000TOK(\d+)\u0000/g, (m, i) => tokens[Number(i)] || '');
            };

            const lines = String(raw).replace(/\r\n/g, '\n').trim().split('\n');
            const blocks = [];
            let listType = null;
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

                if (/^(?:[-*_]\s*){3,}$/.test(line)) {
                    flushList();
                    blocks.push('<hr class="my-2.5 border-slate-200/80">');
                    continue;
                }

                const headingMatch = line.match(/^#{1,6}\s+(.+)$/);
                if (headingMatch) {
                    flushList();
                    const titleHtml = formatInline(headingMatch[1].replace(/\s+#+$/, ''));
                    blocks.push(`<div class="font-semibold text-slate-900 text-[13px] leading-snug mt-3 first:mt-0 mb-1">${titleHtml}</div>`);
                    continue;
                }

                const quoteMatch = line.match(/^>\s+(.+)$/);
                if (quoteMatch) {
                    flushList();
                    blocks.push(`<div class="border-l-2 border-blue-400 bg-blue-50/50 pl-2.5 py-1 my-1.5 rounded-r-md text-[12.5px] text-slate-700">${formatInline(quoteMatch[1])}</div>`);
                    continue;
                }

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

                flushList();
                blocks.push(`<p class="leading-relaxed my-1.5 first:mt-0 last:mb-0">${formatInline(line)}</p>`);
            }

            flushList();
            return `<div class="ai-rich-msg text-[13px] text-slate-700 break-words">${blocks.join('')}</div>`;
        },
    };
}
