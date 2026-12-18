export function initSearchModal() {
    const searchModal = document.getElementById('search-modal');
    const searchContainer = document.getElementById('search-container');
    const searchInput = document.getElementById('search-input');
    const resultsArea = document.getElementById('search-results-area');
    const placeholderArea = document.getElementById('search-results-placeholder');
    if (!searchModal || !searchContainer || !searchInput || !resultsArea || !placeholderArea) {
        return () => {};
    }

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

    const onInput = (e) => {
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
    };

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
        } catch {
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
            { key: 'articles', label: 'Artikel Blog' },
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
                        ? `<img src="${escapeHtml(item.image)}" alt="${safeTitle}" width="40" height="40" loading="lazy" decoding="async" class="w-full h-full object-cover">`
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

    const onKeyDown = (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (searchModal.classList.contains('hidden')) {
                window.openSearch();
            } else {
                window.closeSearch();
            }
            return;
        }

        if (searchModal.classList.contains('hidden')) return;

        if (e.key === 'Escape') {
            window.closeSearch();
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
    };

    const onBackdropClick = (e) => {
        if (e.target === searchModal) {
            window.closeSearch();
        }
    };

    searchInput.addEventListener('input', onInput);
    document.addEventListener('keydown', onKeyDown);
    searchModal.addEventListener('click', onBackdropClick);

    return () => {
        clearTimeout(searchTimeout);
        searchInput.removeEventListener('input', onInput);
        document.removeEventListener('keydown', onKeyDown);
        searchModal.removeEventListener('click', onBackdropClick);
    };
}
