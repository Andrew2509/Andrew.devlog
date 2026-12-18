<!-- Command Palette Search Modal -->
<div id="search-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="search-modal-label"
     class="fixed inset-0 z-[110] hidden bg-zinc-950/45 backdrop-blur-xs transition-opacity duration-200">
    <div class="flex items-start justify-center pt-16 sm:pt-24 px-4 min-h-screen">
        <div id="search-container"
             class="w-full max-w-2xl bg-white border border-zinc-200 rounded-2xl shadow-2xl overflow-hidden transform transition-all scale-95 opacity-0 duration-200">

            <!-- Input Header -->
            <div class="px-5 py-4 border-b border-zinc-200 flex items-center gap-3">
                <i data-lucide="search" class="w-4.5 h-4.5 text-zinc-400 shrink-0"></i>
                <label id="search-modal-label" for="search-input" class="sr-only">Cari layanan, template, portofolio, atau artikel</label>
                <input
                    type="text"
                    id="search-input"
                    placeholder="Cari layanan, paket harga, portofolio, template, atau artikel..."
                    class="flex-1 bg-transparent border-none outline-none text-sm sm:text-base text-zinc-900 placeholder:text-zinc-400 focus:ring-0"
                    autocomplete="off"
                >
                <div class="flex items-center gap-2 shrink-0">
                    <kbd class="hidden sm:inline-flex h-6 items-center rounded border border-zinc-200 bg-zinc-50 px-2 font-mono text-[10px] font-medium text-zinc-500">ESC</kbd>
                    <button type="button"
                            onclick="closeSearch()"
                            aria-label="Tutup pencarian"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-800 hover:bg-zinc-100 transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Results Body -->
            <div class="max-h-[60vh] overflow-y-auto p-3 custom-scrollbar">
                <!-- Default Quick Actions -->
                <div id="search-results-placeholder" class="p-2">
                    <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-400 px-2 mb-3">Akses Cepat</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <a href="{{ route('harga') }}" class="search-result-item flex items-center gap-3 p-3 rounded-xl border border-zinc-200/70 bg-zinc-50/70 hover:bg-primary-50/70 hover:border-primary/30 transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shrink-0">
                                <i data-lucide="layers" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 truncate">Daftar Harga &amp; Layanan</p>
                                <p class="text-xs text-zinc-500 truncate">Website, sistem, &amp; custom build</p>
                            </div>
                        </a>
                        <a href="{{ route('portfolio') }}" class="search-result-item flex items-center gap-3 p-3 rounded-xl border border-zinc-200/70 bg-zinc-50/70 hover:bg-primary-50/70 hover:border-primary/30 transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shrink-0">
                                <i data-lucide="briefcase" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 truncate">Portofolio Proyek</p>
                                <p class="text-xs text-zinc-500 truncate">Hasil karya &amp; studi kasus</p>
                            </div>
                        </a>
                        <a href="{{ route('templates') }}" class="search-result-item flex items-center gap-3 p-3 rounded-xl border border-zinc-200/70 bg-zinc-50/70 hover:bg-primary-50/70 hover:border-primary/30 transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shrink-0">
                                <i data-lucide="layout-grid" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 truncate">Katalog Template</p>
                                <p class="text-xs text-zinc-500 truncate">Desain siap deploy untuk bisnis</p>
                            </div>
                        </a>
                        <a href="{{ route('joki') }}" class="search-result-item flex items-center gap-3 p-3 rounded-xl border border-zinc-200/70 bg-zinc-50/70 hover:bg-primary-50/70 hover:border-primary/30 transition-colors">
                            <div class="w-9 h-9 rounded-lg bg-white border border-zinc-200 flex items-center justify-center text-primary shrink-0">
                                <i data-lucide="terminal" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-900 truncate">Joki Development</p>
                                <p class="text-xs text-zinc-500 truncate">Tugas koding, API, &amp; aplikasi</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Dynamic Search Results -->
                <div id="search-results-area" class="hidden"></div>
            </div>

            <!-- Footer Keyboard Hints -->
            <div class="bg-zinc-50 px-5 py-2.5 border-t border-zinc-200 flex items-center justify-between text-[11px] text-zinc-500">
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1.5"><kbd class="bg-white border border-zinc-200 rounded px-1.5 py-0.5 font-mono text-[10px]">↑↓</kbd> Navigasi</span>
                    <span class="flex items-center gap-1.5"><kbd class="bg-white border border-zinc-200 rounded px-1.5 py-0.5 font-mono text-[10px]">↵</kbd> Buka</span>
                </div>
                <span class="font-mono text-[10px] text-zinc-400">Andrew.DevLog Search</span>
            </div>
        </div>
    </div>
</div>
