const HISTORY_STORAGE_KEY = 'andrewdevlog_domain_history_v1';
const MAX_HISTORY_ITEMS = 8;

export function domainCheckerApp(config = {}) {
    const initialExtensions = Array.isArray(config.extensions) ? config.extensions : [];
    const defaultPopular = initialExtensions
        .filter((ext) => ext.is_popular)
        .map((ext) => ext.tld);
    const defaultSelected = defaultPopular.length
        ? defaultPopular.slice(0, 8)
        : initialExtensions.slice(0, 8).map((ext) => ext.tld);

    return {
        checkEndpoint: config.checkEndpoint || '/api/domain/check',
        suggestionsEndpoint: config.suggestionsEndpoint || '/api/domain/suggestions',
        hostingerDomainsUrl: config.hostingerDomainsUrl || 'https://www.hostinger.com/domains',
        extensions: initialExtensions,
        selectedTlds: [...defaultSelected],
        pricingCategory: 'all',

        query: config.initialQuery || '',
        validationError: '',
        apiError: '',
        apiErrorCode: '',
        loading: false,
        loadingSuggestions: false,
        hasSearched: false,

        primaryResult: null,
        results: [],
        alternatives: [],
        summary: { total: 0, available: 0, taken: 0, error: 0 },
        meta: {},
        resultFilter: 'all',

        copiedDomain: '',
        recheckingDomain: '',
        history: [],
        openFaq: 0,

        init() {
            this.loadHistory();
            if (this.query.trim().length >= 2) {
                this.$nextTick(() => this.searchDomain());
            }
        },

        loadHistory() {
            try {
                const raw = localStorage.getItem(HISTORY_STORAGE_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                this.history = Array.isArray(parsed)
                    ? parsed.filter((item) => item && typeof item.query === 'string').slice(0, MAX_HISTORY_ITEMS)
                    : [];
            } catch {
                this.history = [];
            }
        },

        saveToHistory(queryStr, primaryStatus, primaryDomain) {
            const clean = String(queryStr || '').trim().toLowerCase();
            if (!clean) return;

            const entry = {
                query: clean,
                domain: primaryDomain || clean,
                status: primaryStatus || 'CHECKED',
                checkedAt: new Date().toISOString(),
            };

            const next = [
                entry,
                ...this.history.filter((item) => item.query !== clean),
            ].slice(0, MAX_HISTORY_ITEMS);

            this.history = next;
            try {
                localStorage.setItem(HISTORY_STORAGE_KEY, JSON.stringify(next));
            } catch {
                // Ignore storage quota errors
            }
        },

        clearHistory() {
            this.history = [];
            try {
                localStorage.removeItem(HISTORY_STORAGE_KEY);
            } catch {
                // Ignore
            }
        },

        toggleTld(tld) {
            const idx = this.selectedTlds.indexOf(tld);
            if (idx >= 0) {
                if (this.selectedTlds.length <= 1) return;
                this.selectedTlds.splice(idx, 1);
            } else {
                if (this.selectedTlds.length >= 16) return;
                this.selectedTlds.push(tld);
            }
        },

        applyTldPreset(mode) {
            if (mode === 'all') {
                this.selectedTlds = this.extensions.slice(0, 16).map((e) => e.tld);
            } else if (mode === 'indonesia') {
                const idTlds = this.extensions.filter((e) => e.category === 'indonesia').map((e) => e.tld);
                this.selectedTlds = idTlds.length ? idTlds : ['id', 'co.id', 'my.id', 'web.id'];
            } else {
                const pop = this.extensions.filter((e) => e.is_popular).map((e) => e.tld);
                this.selectedTlds = pop.length ? pop.slice(0, 8) : this.extensions.slice(0, 8).map((e) => e.tld);
            }
        },

        validateClientInput(raw) {
            const trimmed = String(raw || '').trim();
            if (!trimmed) {
                return 'Nama domain tidak boleh kosong. Masukkan nama bisnis atau merek Anda.';
            }
            if (/\s/.test(trimmed)) {
                return 'Nama domain tidak boleh mengandung spasi. Gunakan huruf, angka, atau tanda hubung (-).';
            }

            let clean = trimmed.toLowerCase()
                .replace(/^https?:\/\//i, '')
                .replace(/^www\./i, '')
                .split('/')[0]
                .split('?')[0]
                .split('#')[0]
                .replace(/^\.+|\.+$/g, '');

            if (!clean) {
                return 'Masukkan nama domain yang valid.';
            }
            if (clean.includes('..') || !/^[a-z0-9.-]+$/.test(clean)) {
                return 'Nama domain hanya boleh menggunakan huruf (a-z), angka (0-9), dan tanda hubung (-).';
            }

            const firstPart = clean.split('.')[0];
            if (firstPart.length < 2 || firstPart.length > 63) {
                return 'Panjang nama domain harus antara 2 hingga 63 karakter.';
            }
            if (firstPart.startsWith('-') || firstPart.endsWith('-')) {
                return 'Nama domain tidak boleh diawali atau diakhiri dengan tanda hubung (-).';
            }

            return '';
        },

        clearInput() {
            this.query = '';
            this.validationError = '';
            this.apiError = '';
            this.apiErrorCode = '';
            if (this.$refs.domainInput) {
                this.$refs.domainInput.focus();
            }
        },

        async searchDomain(overrideQuery = null, overrideTlds = null) {
            if (overrideQuery !== null) {
                this.query = String(overrideQuery);
            }

            const clientErr = this.validateClientInput(this.query);
            if (clientErr) {
                this.validationError = clientErr;
                this.apiError = '';
                return;
            }

            this.validationError = '';
            this.apiError = '';
            this.apiErrorCode = '';
            this.loading = true;
            this.hasSearched = true;
            this.resultFilter = 'all';

            const tldsToCheck = Array.isArray(overrideTlds) && overrideTlds.length
                ? overrideTlds
                : this.selectedTlds;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.checkEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        domain: this.query.trim(),
                        tlds: tldsToCheck,
                        include_suggestions: true,
                    }),
                });

                const data = await res.json().catch(() => null);

                if (!res.ok || !data || !data.ok) {
                    this.apiError = data?.message || 'Terjadi gangguan saat mengecek domain. Silakan coba lagi.';
                    this.apiErrorCode = data?.error_code || `HTTP_${res.status}`;
                    this.primaryResult = null;
                    this.results = Array.isArray(data?.results) ? data.results : [];
                    this.alternatives = [];
                    this.summary = {
                        total: this.results.length,
                        available: 0,
                        taken: 0,
                        error: this.results.length,
                    };
                    return;
                }

                this.primaryResult = data.primary || (data.results && data.results[0]) || null;
                this.results = Array.isArray(data.results) ? data.results : [];
                this.alternatives = Array.isArray(data.alternatives) ? data.alternatives : [];
                this.summary = data.summary || { total: this.results.length, available: 0, taken: 0, error: 0 };
                this.meta = data.meta || {};

                this.saveToHistory(
                    data.query || this.query.trim(),
                    this.primaryResult?.status || 'CHECKED',
                    this.primaryResult?.domain || this.query.trim()
                );

                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                    const section = document.getElementById('domain-results');
                    if (section && window.scrollY < 140) {
                        section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            } catch {
                this.apiError = 'Koneksi jaringan terputus saat menghubungi server pengecekan domain. Periksa internet Anda dan coba lagi.';
                this.apiErrorCode = 'NETWORK_ERROR';
                this.primaryResult = null;
                this.results = [];
                this.alternatives = [];
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            }
        },

        async recheckSingle(domainName) {
            const clean = String(domainName || '').trim();
            if (!clean) return;
            this.recheckingDomain = clean;
            await this.searchDomain(clean);
            this.recheckingDomain = '';
        },

        async loadMoreSuggestions() {
            const base = this.primaryResult?.domain || this.query.trim();
            if (!base || this.loadingSuggestions) return;

            this.loadingSuggestions = true;
            try {
                const exclude = [
                    ...this.results.map((r) => r.domain),
                    ...this.alternatives.map((a) => a.domain),
                ].join(',');
                const url = `${this.suggestionsEndpoint}?domain=${encodeURIComponent(base)}&limit=6&exclude=${encodeURIComponent(exclude)}`;
                const res = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => null);
                if (res.ok && data?.ok && Array.isArray(data.suggestions)) {
                    const existing = new Set(this.alternatives.map((a) => a.domain));
                    for (const item of data.suggestions) {
                        if (!existing.has(item.domain)) {
                            this.alternatives.push(item);
                            existing.add(item.domain);
                        }
                    }
                }
            } catch {
                // Silent graceful degradation
            } finally {
                this.loadingSuggestions = false;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            }
        },

        async copyDomain(domainName) {
            const text = String(domainName || '').trim();
            if (!text) return;
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                this.copiedDomain = text;
                window.setTimeout(() => {
                    if (this.copiedDomain === text) this.copiedDomain = '';
                }, 1800);
            } catch {
                // Ignore clipboard failure
            }
        },

        quickCheckExtension(tld) {
            if (!this.selectedTlds.includes(tld)) {
                this.selectedTlds.push(tld);
            }
            const cleanBase = this.query.trim()
                ? this.query.trim().split('.')[0]
                : 'namabisnis';
            this.query = `${cleanBase}.${tld}`;
            window.scrollTo({ top: 0, behavior: 'smooth' });
            this.searchDomain(this.query);
        },

        get filteredResults() {
            if (this.resultFilter === 'available') {
                return this.results.filter((r) => r.status === 'AVAILABLE');
            }
            if (this.resultFilter === 'taken') {
                return this.results.filter((r) => r.status === 'TAKEN');
            }
            return this.results;
        },

        get filteredPricingExtensions() {
            if (this.pricingCategory === 'all') {
                return this.extensions;
            }
            return this.extensions.filter((e) => e.category === this.pricingCategory);
        },

        statusBadgeClasses(status) {
            if (status === 'AVAILABLE') {
                return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            }
            if (status === 'TAKEN') {
                return 'bg-rose-50 text-rose-700 border-rose-200';
            }
            return 'bg-amber-50 text-amber-800 border-amber-200';
        },

        statusDotClasses(status) {
            if (status === 'AVAILABLE') return 'bg-emerald-500';
            if (status === 'TAKEN') return 'bg-rose-500';
            return 'bg-amber-500';
        },

        statusText(status) {
            if (status === 'AVAILABLE') return 'Tersedia';
            if (status === 'TAKEN') return 'Sudah Terdaftar';
            return 'Gangguan Pengecekan';
        },
    };
}
