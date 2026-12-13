<div
    x-data="{
        open: false,
        title: 'Konfirmasi Aksi',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        confirmLabel: 'Ya, Lanjutkan',
        variant: 'danger',
        formId: null,
        url: null,
        trigger(detail) {
            this.title = detail.title || 'Konfirmasi Aksi';
            this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            this.confirmLabel = detail.confirmLabel || 'Ya, Lanjutkan';
            this.variant = detail.variant || 'danger';
            this.formId = detail.formId || null;
            this.url = detail.url || null;
            this.open = true;
            document.body.classList.add('modal-open');
        },
        close() {
            this.open = false;
            document.body.classList.remove('modal-open');
        },
        confirm() {
            this.open = false;
            document.body.classList.remove('modal-open');
            if (this.formId) {
                const form = document.getElementById(this.formId);
                if (form) form.submit();
            } else if (this.url) {
                window.location.href = this.url;
            }
        }
    }"
    x-on:admin-confirm.window="trigger($event.detail)"
    x-on:keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[90] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="admin-confirm-title"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        class="relative z-10 w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-2xl p-6"
    >
        <div class="flex items-start gap-4">
            <div
                class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border"
                :class="variant === 'danger' ? 'bg-red-50 text-red-600 border-red-200' : 'bg-blue-50 text-blue-600 border-blue-200'"
            >
                <i data-lucide="alert-triangle" class="w-5 h-5" x-show="variant === 'danger'"></i>
                <i data-lucide="refresh-cw" class="w-5 h-5" x-show="variant !== 'danger'"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 id="admin-confirm-title" class="font-display text-base font-bold text-slate-900" x-text="title"></h3>
                <p class="mt-1.5 text-sm text-slate-500 leading-relaxed" x-text="message"></p>
            </div>
            <button type="button" @click="close()" class="text-slate-400 hover:text-slate-600 transition-colors p-1 rounded-lg" aria-label="Tutup">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <div class="mt-6 flex items-center justify-end gap-2.5">
            <button type="button" @click="close()" class="admin-btn-secondary">
                Batal
            </button>
            <button
                type="button"
                @click="confirm()"
                :class="variant === 'danger' ? 'admin-btn-danger' : 'admin-btn-primary'"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
