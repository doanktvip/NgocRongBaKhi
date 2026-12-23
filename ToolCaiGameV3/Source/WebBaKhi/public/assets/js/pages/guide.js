(function () {
    'use strict';

    const form = document.querySelector('.guide-search');
    const input = document.getElementById('guide-search-input');
    const box = document.getElementById('guide-live-results');
    const esc = window.escapeHtml || function (v) { return String(v ?? ''); };

    if (form && input && box) {
        const searchUrl = form.getAttribute('data-search-url') || '/guide/search';
        let timer = null;
        let activeController = null;

        input.addEventListener('input', function () {
            const q = input.value.trim();
            clearTimeout(timer);
            if (activeController) {
                activeController.abort();
                activeController = null;
            }
            if (q.length < 2) {
                box.hidden = true;
                box.innerHTML = '';
                return;
            }
            timer = setTimeout(async function () {
                const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                activeController = controller;
                try {
                    const catInput = form.querySelector('input[name="cat"]');
                    const qs = new URLSearchParams({ q: q });
                    if (catInput && catInput.value) qs.set('cat', catInput.value);
                    const fetchOpts = {
                        headers: { 'Accept': 'application/json' },
                    };
                    if (controller) {
                        fetchOpts.signal = controller.signal;
                    }
                    const res = await fetch(searchUrl + '?' + qs.toString(), fetchOpts);
                    if (controller && controller.signal.aborted) {
                        return;
                    }
                    const data = await res.json();
                    if (controller && controller.signal.aborted) {
                        return;
                    }
                    if (!data || !data.ok || !Array.isArray(data.items) || data.items.length === 0) {
                        box.innerHTML = '<div class="guide-live-item"><small>Không tìm thấy bài phù hợp.</small></div>';
                        box.hidden = false;
                        return;
                    }
                    box.innerHTML = data.items.map(function (it) {
                        return '<a class="guide-live-item" href="' + esc(it.url) + '">'
                            + '<strong>' + esc(it.title) + '</strong>'
                            + '<small>' + esc(it.category) + ' · ' + esc(it.summary) + '</small>'
                            + '</a>';
                    }).join('');
                    box.hidden = false;
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    console.error('Lỗi tìm kiếm cẩm nang:', err);
                    box.hidden = true;
                } finally {
                    if (activeController === controller) {
                        activeController = null;
                    }
                }
            }, 250);
        });

        document.addEventListener('click', function (e) {
            if (!(e.target instanceof Node) || !form.contains(e.target)) {
                box.hidden = true;
            }
        });
    }

    const copyBtn = document.getElementById('btn-copy-guide-link');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            const url = window.location.href;
            const done = function () {
                const old = copyBtn.textContent;
                copyBtn.textContent = 'Đã copy link ✓';
                setTimeout(function () { copyBtn.textContent = old; }, 2000);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done);
                return;
            }
            const ta = document.createElement('textarea');
            ta.value = url;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        });
    }
})();
