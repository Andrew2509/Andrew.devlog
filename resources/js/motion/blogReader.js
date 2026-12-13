/**
 * Editorial Blog Reader Enhancement Engine for Andrew.DevLog Journal.
 * - Upgrades every <pre> code block inside #editorial-article-body into a dark code editor
 *   with syntax highlighting, language badge, line numbers, horizontal scroll & working Copy Code button.
 * - Wraps bare <table> elements in responsive horizontal scroll containers.
 * - Drives sticky Table of Contents ScrollSpy + reading percentage progress.
 */

function escapeHtml(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function detectLanguage(preEl, codeEl, rawText) {
    const classSource = `${preEl?.className || ''} ${codeEl?.className || ''}`;
    const langMatch = classSource.match(/(?:language-|lang-)([a-z0-9#+-]+)/i);
    if (langMatch) {
        return langMatch[1].toUpperCase();
    }

    const sample = rawText.trim();
    if (/^\s*<\?php|\$[a-z_][a-z0-9_]*\s*=|->/i.test(sample)) return 'PHP';
    if (/@(extends|section|foreach|if|include)\b/.test(sample)) return 'BLADE';
    if (/^\s*(SELECT|INSERT|UPDATE|DELETE|CREATE TABLE|ALTER TABLE)\b/i.test(sample)) return 'SQL';
    if (/^\s*[\{\[]\s*"[^"]+"\s*:/.test(sample)) return 'JSON';
    if (/^\s*(<!DOCTYPE|<html|<div|<section|<article|<template)\b/i.test(sample)) return 'HTML';
    if (/\b(Widget|StatelessWidget|StatefulWidget|BuildContext|Future<)\b/.test(sample)) return 'DART';
    if (/\b(def\s+\w+\(|import\s+\w+|from\s+\w+\s+import)\b/.test(sample)) return 'PYTHON';
    if (/\b(const|let|function|async|await|export\s+default|import\s+.*from)\b/.test(sample)) return 'JAVASCRIPT';
    if (/^\s*(npm|npx|composer|php artisan|git|curl|docker)\b/m.test(sample)) return 'BASH';
    if (/[.#][a-z0-9_-]+\s*\{[\s\S]*:[ \t]*[^;]+;/i.test(sample)) return 'CSS';
    return 'CODE';
}

/**
 * Safe lightweight regex tokenizer for clean dark-editor syntax highlighting.
 * Escapes all HTML first and replaces token placeholders so nested replacements never collide.
 */
function highlightSyntax(rawCode, lang) {
    const tokens = [];
    const stash = (cls, text) => {
        const idx = tokens.length;
        tokens.push(`<span class="tok-${cls}">${text}</span>`);
        return `\u0000TOK${idx}\u0000`;
    };

    let out = escapeHtml(rawCode);

    // 1. Comments (block /* */, HTML <!-- -->, line // and # shell/php/py)
    out = out.replace(/(\/\*[\s\S]*?\*\/|&lt;!--[\s\S]*?--&gt;)/g, (m) => stash('comment', m));
    out = out.replace(/(^|[^:])(\/\/[^\n]*)/g, (_, pre, c) => pre + stash('comment', c));
    if (['BASH', 'PYTHON', 'PHP', 'YAML', 'CODE'].includes(lang)) {
        out = out.replace(/(^|\s)(#[^\n]*)/g, (_, pre, c) => pre + stash('comment', c));
    }

    // 2. Strings ('...', "...", `...`)
    out = out.replace(/(&quot;(?:\\.|[^&\n]|&(?!quot;))*?&quot;|'(?:\\.|[^'\\\n])*'|"(?:\\.|[^"\\\n])*"|`(?:\\.|[^`\\])*`)/g, (m) =>
        stash('string', m)
    );

    // 3. HTML / Blade tags
    if (['HTML', 'BLADE', 'PHP', 'XML'].includes(lang)) {
        out = out.replace(/(&lt;\/?[a-zA-Z][a-zA-Z0-9:-]*)/g, (m) => stash('tag', m));
    }

    // 4. PHP / Shell variables ($var)
    out = out.replace(/(\$[a-zA-Z_][a-zA-Z0-9_]*)/g, (m) => stash('var', m));

    // 5. Keywords
    out = out.replace(
        /\b(abstract|as|async|await|break|case|catch|class|const|continue|default|defer|echo|else|elseif|enum|export|extends|false|final|finally|fn|for|foreach|from|function|if|implements|import|in|instanceof|interface|let|match|namespace|new|null|override|private|protected|public|readonly|return|static|struct|super|switch|this|throw|true|try|type|typeof|use|var|void|while|yield|SELECT|FROM|WHERE|JOIN|ORDER BY|GROUP BY|LIMIT|INSERT INTO|UPDATE|DELETE|CREATE TABLE|AND|OR|AS|ON)\b/g,
        (m) => stash('keyword', m)
    );

    // 6. Numbers
    out = out.replace(/\b(\d+(?:\.\d+)?)\b/g, (m) => stash('number', m));

    // 7. Function calls
    out = out.replace(/\b([a-zA-Z_][a-zA-Z0-9_]*)(?=\s*\()/g, (m) => stash('fn', m));

    // Restore placeholders
    return out.replace(/\u0000TOK(\d+)\u0000/g, (_, idx) => tokens[Number(idx)] || '');
}

async function copyTextSafe(text) {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
        return true;
    }
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    const ok = document.execCommand('copy');
    document.body.removeChild(ta);
    return ok;
}

function enhanceCodeBlocks(container) {
    const preBlocks = container.querySelectorAll('pre');
    preBlocks.forEach((pre) => {
        if (pre.dataset.codeEnhanced === 'true') return;
        pre.dataset.codeEnhanced = 'true';

        const codeEl = pre.querySelector('code');
        const rawText = (codeEl ? codeEl.textContent : pre.textContent) || '';
        const trimmed = rawText.replace(/^\n+|\n+$/g, '');
        if (!trimmed) return;

        const lang = detectLanguage(pre, codeEl, trimmed);
        const lines = trimmed.split('\n');
        const showLineNumbers = lines.length >= 2;
        const highlightedHtml = highlightSyntax(trimmed, lang);

        const wrapper = document.createElement('div');
        wrapper.className = 'editorial-code-editor';

        const header = document.createElement('div');
        header.className = 'editorial-code-header';
        header.innerHTML = `
            <div class="editorial-code-meta">
                <span class="editorial-code-dots" aria-hidden="true">
                    <span></span><span></span><span></span>
                </span>
                <span class="editorial-code-lang">${escapeHtml(lang)}</span>
            </div>
            <button type="button" class="editorial-code-copy" aria-label="Salin kode">
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span>Salin Kode</span>
            </button>
        `;

        const body = document.createElement('div');
        body.className = 'editorial-code-body';

        if (showLineNumbers) {
            const gutter = document.createElement('div');
            gutter.className = 'editorial-code-gutter';
            gutter.setAttribute('aria-hidden', 'true');
            gutter.innerHTML = lines.map((_, idx) => `<span>${idx + 1}</span>`).join('');
            body.appendChild(gutter);
        }

        const newPre = document.createElement('pre');
        newPre.className = 'editorial-code-pre';
        const newCode = document.createElement('code');
        newCode.className = `language-${lang.toLowerCase()}`;
        newCode.innerHTML = highlightedHtml;
        newPre.appendChild(newCode);
        body.appendChild(newPre);

        wrapper.appendChild(header);
        wrapper.appendChild(body);

        const copyBtn = header.querySelector('.editorial-code-copy');
        const copyLabel = copyBtn.querySelector('span');
        let resetTimer = null;

        copyBtn.addEventListener('click', async () => {
            try {
                await copyTextSafe(trimmed);
                copyBtn.classList.add('is-copied');
                copyLabel.textContent = 'Tersalin!';
                if (resetTimer) clearTimeout(resetTimer);
                resetTimer = setTimeout(() => {
                    copyBtn.classList.remove('is-copied');
                    copyLabel.textContent = 'Salin Kode';
                }, 2000);
            } catch {
                copyLabel.textContent = 'Gagal menyalin';
            }
        });

        pre.parentNode.replaceChild(wrapper, pre);
    });
}

function wrapResponsiveTables(container) {
    container.querySelectorAll('table').forEach((table) => {
        if (table.closest('.editorial-table-wrap')) return;
        const wrap = document.createElement('div');
        wrap.className = 'editorial-table-wrap';
        table.parentNode.insertBefore(wrap, table);
        wrap.appendChild(table);
    });
}

export function initBlogReader() {
    const bodyEl = document.getElementById('editorial-article-body');
    if (!bodyEl) return () => {};

    enhanceCodeBlocks(bodyEl);
    wrapResponsiveTables(bodyEl);

    const cleanups = [];

    // Table of Contents ScrollSpy
    const tocNav = document.getElementById('article-toc');
    const tocLinks = tocNav ? Array.from(tocNav.querySelectorAll('[data-toc-link]')) : [];
    const headings = tocLinks
        .map((link) => document.getElementById(link.dataset.tocLink))
        .filter(Boolean);

    if (tocLinks.length && headings.length) {
        const setActive = (id) => {
            tocLinks.forEach((link) => {
                const active = link.dataset.tocLink === id;
                link.classList.toggle('is-active', active);
                if (active) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        setActive(headings[0].id);

        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((entry) => entry.isIntersecting)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                if (visible.length > 0) {
                    setActive(visible[0].target.id);
                }
            },
            {
                rootMargin: '-96px 0px -68% 0px',
                threshold: 0,
            }
        );

        headings.forEach((h) => observer.observe(h));
        cleanups.push(() => observer.disconnect());
    }

    // Reading Progress Percentage in Sidebar
    const percentEl = document.getElementById('article-read-percent');
    if (percentEl) {
        const updateProgress = () => {
            const rect = bodyEl.getBoundingClientRect();
            const total = Math.max(bodyEl.offsetHeight - window.innerHeight * 0.55, 1);
            const passed = Math.max(0, -rect.top + 120);
            const pct = Math.min(100, Math.max(0, Math.round((passed / total) * 100)));
            percentEl.textContent = `${pct}%`;
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
        cleanups.push(() => window.removeEventListener('scroll', updateProgress));
    }

    bodyEl.dataset.blogReaderReady = 'true';

    return () => cleanups.forEach((fn) => fn());
}
