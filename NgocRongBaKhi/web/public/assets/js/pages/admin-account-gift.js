(function () {
    const searchInput = document.getElementById('gift-item-search');
    const itemIdInput = document.getElementById('gift-item-id');
    const resultsBox = document.getElementById('gift-item-results');
    const optList = document.getElementById('gift-options-list');
    const addOptBtn = document.getElementById('btn-add-gift-opt');
    const optTpl = document.getElementById('gift-opt-row-tpl');

    if (searchInput && itemIdInput && resultsBox) {
        const searchUrl = searchInput.getAttribute('data-search-url') || '';
        let timer = null;

        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim();
            if (timer) clearTimeout(timer);
            if (q.length < 1 || !searchUrl) {
                resultsBox.innerHTML = '';
                resultsBox.hidden = true;
                return;
            }
            timer = setTimeout(async function () {
                try {
                    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const items = Array.isArray(data.items) ? data.items : [];
                    resultsBox.innerHTML = '';
                    if (items.length === 0) {
                        resultsBox.hidden = true;
                        return;
                    }
                    items.slice(0, 12).forEach(function (it) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn--ghost btn--xs';
                        btn.style.width = '100%';
                        btn.style.justifyContent = 'flex-start';
                        btn.textContent = '#' + it.id + ' — ' + (it.name || '');
                        btn.addEventListener('click', function () {
                            itemIdInput.value = String(it.id);
                            searchInput.value = '#' + it.id + ' — ' + (it.name || '');
                            resultsBox.innerHTML = '';
                            resultsBox.hidden = true;
                        });
                        resultsBox.appendChild(btn);
                    });
                    resultsBox.hidden = false;
                } catch (err) {
                    console.error('Lỗi tìm vật phẩm gửi quà:', err);
                }
            }, 220);
        });
    }

    if (optList && addOptBtn && optTpl) {
        addOptBtn.addEventListener('click', function () {
            optList.appendChild(optTpl.content.cloneNode(true));
        });

        optList.addEventListener('click', function (e) {
            const target = e.target;
            if (!(target instanceof HTMLElement)) return;
            const btn = target.closest('.js-remove-gift-opt');
            if (!btn) return;
            const row = btn.closest('.js-gift-opt-row');
            if (row) row.remove();
        });
    }
})();
