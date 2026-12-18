/**
 * Reusable Admin AI Auto-Fill Controller (Alpine.js)
 * Directly populates live Laravel form inputs (text, number, url, textarea, select, checkbox,
 * and Alpine-synced fields) from validated backend AI JSON responses without auto-submitting.
 */
export function adminAiAutofill(config) {
    return {
        endpoint: config.endpoint || '/admin/ai/autofill',
        formType: config.formType || 'pricing',
        context: config.context || {},
        prompt: '',
        loading: false,
        error: '',
        errorCode: '',
        settingsUrl: config.settingsUrl || '/admin/ai/settings',
        applied: false,
        showPreview: false,
        lastResult: null,
        initialSnapshot: null,
        filledFieldNames: [],
        editedFieldNames: [],

        resolveForm() {
            if (config.formSelector) {
                const targeted = document.querySelector(config.formSelector);
                if (targeted) return targeted;
            }
            return this.$el?.closest('form') || document.querySelector('main form');
        },

        getFieldElement(form, fieldName) {
            if (!form) return null;
            const candidates = Array.from(form.querySelectorAll(`[name="${CSS.escape(fieldName)}"]`));
            if (!candidates.length) return null;
            // Prioritize visible interactive controls over hidden fallback inputs (e.g. hidden is_active=0)
            const nonHidden = candidates.find((el) => el.tagName !== 'INPUT' || el.type !== 'hidden');
            return nonHidden || candidates[0];
        },

        readFieldValue(form, fieldName) {
            const el = this.getFieldElement(form, fieldName);
            if (!el) return '';
            if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                return Boolean(el.checked);
            }
            return el.value ?? '';
        },

        collectCurrentValues(form) {
            if (!form) return {};
            const values = {};
            const elements = form.querySelectorAll('input[name], select[name], textarea[name]');
            elements.forEach((el) => {
                const name = el.getAttribute('name');
                if (!name || name === '_token' || name === '_method' || el.type === 'file') return;
                if (el.tagName === 'INPUT' && el.type === 'hidden' && form.querySelector(`[name="${CSS.escape(name)}"]:not([type="hidden"])`)) {
                    return;
                }
                if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                    values[name] = Boolean(el.checked);
                } else {
                    values[name] = el.value ?? '';
                }
            });
            return values;
        },

        captureSnapshot(form, fieldNames) {
            if (this.initialSnapshot !== null) return;
            const snap = {};
            fieldNames.forEach((name) => {
                snap[name] = this.readFieldValue(form, name);
            });
            this.initialSnapshot = snap;
        },

        clearPrompt() {
            this.prompt = '';
            this.error = '';
            this.errorCode = '';
            if (this.$refs.promptInput) {
                this.$refs.promptInput.focus();
            }
        },

        useExample(text) {
            this.prompt = text;
            this.error = '';
            if (this.$refs.promptInput) {
                this.$refs.promptInput.focus();
            }
        },

        async generate() {
            const trimmed = this.prompt.trim();
            if (trimmed.length < 5) {
                this.error = 'Mohon tuliskan deskripsi kebutuhan minimal 5 karakter sebelum klik Generate.';
                this.errorCode = 'VALIDATION';
                if (this.$refs.promptInput) this.$refs.promptInput.focus();
                return;
            }

            const form = this.resolveForm();
            this.loading = true;
            this.error = '';
            this.errorCode = '';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        form_type: this.formType,
                        prompt: trimmed,
                        current_values: this.collectCurrentValues(form),
                        context: this.context,
                    }),
                });

                const data = await res.json().catch(() => null);

                if (!res.ok || !data || !data.ok) {
                    const validationMsg = data?.errors
                        ? Object.values(data.errors).flat()[0]
                        : null;
                    const gatewayFallback = (res.status === 502 || res.status === 504)
                        ? `Server merespons HTTP ${res.status} (kemungkinan model AI terlalu lambat atau format tidak sesuai). Silakan klik Generate lagi atau pilih model yang lebih cepat di Konfigurasi AI.`
                        : 'Gagal menghubungi layanan AI. Silakan coba lagi beberapa saat.';
                    this.error = validationMsg || data?.message || gatewayFallback;
                    this.errorCode = data?.error_code || `HTTP_${res.status}`;
                    if (data?.settings_url) {
                        this.settingsUrl = data.settings_url;
                    }
                    return;
                }

                this.lastResult = data;
                this.applyFields(data.fields || {});
            } catch {
                this.error = 'Koneksi terputus saat menghubungi server AI Auto-Fill. Periksa koneksi internet dan coba lagi.';
                this.errorCode = 'NETWORK_ERROR';
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            }
        },

        applyAll() {
            if (!this.lastResult || !this.lastResult.fields) return;
            this.applyFields(this.lastResult.fields);
        },

        applyFields(fields) {
            const form = this.resolveForm();
            if (!form || !fields || typeof fields !== 'object') return;

            const names = Object.keys(fields);
            this.captureSnapshot(form, names);

            // Clear old field markers before applying fresh ones
            this.removeVisualMarkers(form);
            this.filledFieldNames = [];
            this.editedFieldNames = [];

            // Notify any custom Alpine parent containers (e.g. Templates tabs & tag chips)
            form.dispatchEvent(
                new CustomEvent('ai-autofill:applied', {
                    detail: { fields, formType: this.formType },
                    bubbles: true,
                })
            );

            // Apply values across standard DOM inputs/selects/textareas/checkboxes
            const applyDomFields = () => {
                names.forEach((name) => {
                    const value = fields[name];
                    const el = this.getFieldElement(form, name);
                    if (!el) return;

                    if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                        const checked = Boolean(value);
                        el.checked = checked;
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        this.markFieldFilled(el, name);
                        this.filledFieldNames.push(name);
                        return;
                    }

                    if (el.tagName === 'SELECT') {
                        const strVal = value === null || value === undefined ? '' : String(value);
                        const hasOption = Array.from(el.options).some((opt) => String(opt.value) === strVal);
                        if (hasOption) {
                            el.value = strVal;
                            el.dispatchEvent(new Event('change', { bubbles: true }));
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                            this.markFieldFilled(el, name);
                            this.filledFieldNames.push(name);
                        }
                        return;
                    }

                    if (el.tagName === 'INPUT' && el.type === 'hidden') {
                        // Hidden inputs (e.g. tags JSON) are updated by parent Alpine listeners; mark container if present
                        if (Array.isArray(value) && value.length > 0) {
                            this.filledFieldNames.push(name);
                        }
                        return;
                    }

                    const formatted = Array.isArray(value)
                        ? value.join('\n')
                        : value === null || value === undefined
                            ? ''
                            : String(value);

                    el.value = formatted;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));

                    if (formatted !== '') {
                        this.markFieldFilled(el, name);
                        this.filledFieldNames.push(name);
                    }
                });

                this.applied = true;
            };

            // Run immediately, then once on nextTick for fields revealed dynamically (e.g. joki_service_slug or content textarea)
            applyDomFields();
            this.$nextTick(() => {
                names.forEach((name) => {
                    if (this.filledFieldNames.includes(name)) return;
                    const value = fields[name];
                    const el = this.getFieldElement(form, name);
                    if (!el || (el.tagName === 'INPUT' && el.type === 'hidden')) return;
                    const formatted = Array.isArray(value)
                        ? value.join('\n')
                        : value === null || value === undefined
                            ? ''
                            : String(value);
                    if (formatted === '') return;
                    el.value = formatted;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    this.markFieldFilled(el, name);
                    this.filledFieldNames.push(name);
                });
            });
        },

        markFieldFilled(el, fieldName) {
            const isCheckbox = el.tagName === 'INPUT' && el.type === 'checkbox';
            const cardLabel = isCheckbox ? el.closest('label') : null;

            if (cardLabel) {
                cardLabel.classList.add('ai-filled-card');
                const titleNode = cardLabel.querySelector('p, span');
                if (titleNode && !cardLabel.querySelector('[data-ai-field-badge]')) {
                    const badge = document.createElement('span');
                    badge.setAttribute('data-ai-field-badge', fieldName);
                    badge.className = 'ai-field-badge ml-1.5';
                    badge.textContent = 'AI';
                    titleNode.appendChild(badge);
                }
            } else {
                el.classList.add('ai-filled-field');
                const label = this.findAssociatedLabel(el);
                if (label && !label.querySelector('[data-ai-field-badge]')) {
                    const compactRow = Boolean(el.closest('.sm\\:grid-cols-3, .sm\\:grid-cols-2'));
                    const badge = document.createElement('span');
                    badge.setAttribute('data-ai-field-badge', fieldName);
                    badge.className = 'ai-field-badge ml-1.5 whitespace-nowrap';
                    badge.textContent = compactRow ? '✨ AI' : '✨ Diisi AI';
                    label.appendChild(badge);
                }
            }

            // Watch for manual admin edits so the indicator reflects edited state cleanly
            if (!el.dataset.aiEditBound) {
                el.dataset.aiEditBound = '1';
                const onManualEdit = (ev) => {
                    if (!ev.isTrusted) return;
                    el.classList.remove('ai-filled-field');
                    if (cardLabel) cardLabel.classList.remove('ai-filled-card');
                    const host = cardLabel || this.findAssociatedLabel(el);
                    const badge = host?.querySelector(`[data-ai-field-badge="${CSS.escape(fieldName)}"]`);
                    if (badge) {
                        badge.textContent = 'Diedit manual';
                        badge.classList.add('is-edited');
                    }
                    if (!this.editedFieldNames.includes(fieldName)) {
                        this.editedFieldNames.push(fieldName);
                    }
                };
                el.addEventListener('input', onManualEdit);
                el.addEventListener('change', onManualEdit);
            }
        },

        findAssociatedLabel(el) {
            const form = el.closest('form');
            if (el.id && form) {
                const explicit = form.querySelector(`label[for="${CSS.escape(el.id)}"]`);
                if (explicit) return explicit;
            }
            const wrapper = el.closest('div');
            if (wrapper) {
                const directLabel = wrapper.querySelector(':scope > label.admin-label');
                if (directLabel) return directLabel;
                const parentLabel = wrapper.parentElement?.querySelector(':scope > label.admin-label');
                if (parentLabel) return parentLabel;
            }
            return null;
        },

        removeVisualMarkers(form) {
            if (!form) return;
            form.querySelectorAll('.ai-filled-field').forEach((el) => el.classList.remove('ai-filled-field'));
            form.querySelectorAll('.ai-filled-card').forEach((el) => el.classList.remove('ai-filled-card'));
            form.querySelectorAll('[data-ai-field-badge]').forEach((badge) => badge.remove());
        },

        clearAiChanges() {
            const form = this.resolveForm();
            if (!form) return;

            if (this.initialSnapshot) {
                Object.entries(this.initialSnapshot).forEach(([name, prevVal]) => {
                    const el = this.getFieldElement(form, name);
                    if (!el) return;
                    if (el.tagName === 'INPUT' && el.type === 'checkbox') {
                        el.checked = Boolean(prevVal);
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    } else if (el.tagName !== 'INPUT' || el.type !== 'hidden') {
                        el.value = prevVal === null || prevVal === undefined ? '' : String(prevVal);
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                form.dispatchEvent(
                    new CustomEvent('ai-autofill:cleared', {
                        detail: { snapshot: this.initialSnapshot, formType: this.formType },
                        bubbles: true,
                    })
                );
            }

            this.removeVisualMarkers(form);
            this.applied = false;
            this.showPreview = false;
            this.filledFieldNames = [];
            this.editedFieldNames = [];
            this.initialSnapshot = null;
        },

        formatPreviewValue(val) {
            if (typeof val === 'boolean') return val ? 'Aktif (Ya)' : 'Nonaktif (Tidak)';
            if (Array.isArray(val)) return val.length ? val.join(' • ') : '—';
            if (val === null || val === undefined || val === '') return '—';
            return String(val);
        },

        get pricingAnalysis() {
            return this.lastResult?.meta?.pricing_analysis || null;
        },

        get warnings() {
            return Array.isArray(this.lastResult?.meta?.warnings) ? this.lastResult.meta.warnings : [];
        },

        get previewEntries() {
            if (!this.lastResult?.fields) return [];
            const labels = this.lastResult.field_labels || {};
            return Object.entries(this.lastResult.fields).map(([key, val]) => ({
                key,
                label: labels[key] || key,
                value: this.formatPreviewValue(val),
            }));
        },
    };
}
