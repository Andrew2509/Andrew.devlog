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

<script>
    (function () {
        const searchModal = document.getElementById('search-modal');
        const searchContainer = document.getElementById('search-container');
        const searchInput = document.getElementById('search-input');
        const resultsArea = document.getElementById('search-results-area');
        const placeholderArea = document.getElementById('search-results-placeholder');
        let searchTimeout = null;
        let selectedIndex = -1;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function getSelectableItems() {
            const scope = !resultsArea.classList.contains('hidden') ? resultsArea : placeholderArea;
            return Array.from(scope.querySelectorAll('a.search-result-item'));
        }

        function updateActiveSelection() {
            const items = getSelectableItems();
            items.forEach((item, idx) => {
                if (idx === selectedIndex) {
                    item.classList.add('bg-primary-50', 'border-primary/40', 'ring-1', 'ring-primary/20');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('bg-primary-50', 'border-primary/40', 'ring-1', 'ring-primary/20');
                }
            });
        }

        window.openSearch = function () {
            searchModal.classList.remove('hidden');
            document.body.classList.add('modal-open');
            selectedIndex = -1;
            requestAnimationFrame(() => {
                searchContainer.classList.remove('scale-95', 'opacity-0');
                searchContainer.classList.add('scale-100', 'opacity-100');
                searchInput.focus();
            });
        };

        window.closeSearch = function () {
            searchContainer.classList.remove('scale-100', 'opacity-100');
            searchContainer.classList.add('scale-95', 'opacity-0');
            document.body.classList.remove('modal-open');
            setTimeout(() => {
                searchModal.classList.add('hidden');
            }, 180);
        };

        window.fillSearch = function (term) {
            searchInput.value = term;
            performSearch(term);
        };

        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            clearTimeout(searchTimeout);
            selectedIndex = -1;

            if (query.length < 2) {
                resultsArea.classList.add('hidden');
                placeholderArea.classList.remove('hidden');
                updateActiveSelection();
                return;
            }

            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 280);
        });

        async function performSearch(query) {
            resultsArea.innerHTML = `
                <div class="p-10 text-center">
                    <div class="w-6 h-6 border-2 border-zinc-200 border-t-primary rounded-full animate-spin mx-auto mb-3"></div>
                    <p class="text-xs text-zinc-500 font-medium">Mencari "${escapeHtml(query)}"...</p>
                </div>
            `;
            resultsArea.classList.remove('hidden');
            placeholderArea.classList.add('hidden');

            try {
                const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`);
                if (!response.ok) throw new Error('Search failed');
                const data = await response.json();
                renderResults(data);
            } catch (error) {
                resultsArea.innerHTML = `
                    <div class="p-8 text-center text-red-600">
                        <p class="text-sm font-semibold">Terjadi kesalahan saat melakukan pencarian.</p>
                    </div>
                `;
            }
        }

        function renderResults(data) {
            let html = '';
            let totalResults = 0;

            const categories = [
                { key: 'services', label: 'Layanan & Paket' },
                { key: 'portfolio', label: 'Portofolio' },
                { key: 'templates', label: 'Template' },
                { key: 'articles', label: 'Artikel Blog' }
            ];

            categories.forEach((cat) => {
                if (data[cat.key] && data[cat.key].length > 0) {
                    totalResults += data[cat.key].length;
                    html += `
                        <div class="mb-4 last:mb-0">
                            <p class="font-mono text-[10px] font-semibold text-zinc-400 uppercase tracking-widest px-3 py-1.5">${escapeHtml(cat.label)}</p>
                            <div class="space-y-1">
                    `;

                    data[cat.key].forEach((item) => {
                        const safeTitle = escapeHtml(item.title);
                        const safeType = escapeHtml(item.type);
                        const safeUrl = escapeHtml(item.url);
                        const safeIcon = escapeHtml(item.icon || 'arrow-right');
                        const thumb = item.image
                            ? `<img src="${escapeHtml(item.image)}" alt="${safeTitle}" class="w-full h-full object-cover">`
                            : `<i data-lucide="${safeIcon}" class="w-4 h-4"></i>`;

                        html += `
                            <a href="${safeUrl}" class="search-result-item flex items-center gap-3.5 p-3 rounded-xl border border-transparent hover:bg-zinc-50 hover:border-zinc-200 transition-colors group">
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-500 group-hover:text-primary shrink-0">
                                    ${thumb}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-zinc-900 truncate">${safeTitle}</p>
                                    <p class="text-xs text-zinc-500 truncate">${safeType}</p>
                                </div>
                                <i data-lucide="arrow-right" class="w-4 h-4 text-zinc-300 group-hover:text-primary shrink-0"></i>
                            </a>
                        `;
                    });

                    html += `</div></div>`;
                }
            });

            if (totalResults === 0) {
                html = `
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-zinc-900 mb-1">Tidak ada hasil ditemukan</p>
                        <p class="text-xs text-zinc-500">Coba kata kunci lain seperti "Website", "Landing Page", atau "Joki".</p>
                    </div>
                `;
            }

            resultsArea.innerHTML = html;
            if (window.lucide) window.lucide.createIcons();
            selectedIndex = totalResults > 0 ? 0 : -1;
            updateActiveSelection();
        }

        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (searchModal.classList.contains('hidden')) {
                    openSearch();
                } else {
                    closeSearch();
                }
                return;
            }

            if (searchModal.classList.contains('hidden')) return;

            if (e.key === 'Escape') {
                closeSearch();
                return;
            }

            const items = getSelectableItems();
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = (selectedIndex + 1) % items.length;
                updateActiveSelection();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                updateActiveSelection();
            } else if (e.key === 'Enter' && selectedIndex >= 0 && items[selectedIndex]) {
                e.preventDefault();
                items[selectedIndex].click();
            }
        });

        searchModal.addEventListener('click', (e) => {
            if (e.target === searchModal) {
                closeSearch();
            }
        });
    })();
</script>
