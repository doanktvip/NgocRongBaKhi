(function () {
    'use strict';

    const form = document.getElementById('recipe-form');
    if (!form) return;

    const createUrl = form.getAttribute('data-create-url') || '/admin/recipes';
    const searchUrl = form.getAttribute('data-search-url') || '/admin/items/search';
    const titleEl = document.getElementById('recipe-form-title');
    const resetBtn = document.getElementById('btn-recipe-reset');
    const matsWrap = document.getElementById('r-materials-wrap');
    const matsJson = document.getElementById('r-materials-json');
    const searchInput = document.getElementById('r-item-search');
    const resultsBox = document.getElementById('r-item-results');
    const esc = window.escapeHtml || function (v) { return String(v ?? ''); };

    let materials = [];

    function syncJson() {
        if (matsJson) {
            matsJson.value = JSON.stringify(materials);
        }
    }

    function renderMaterials() {
        if (!matsWrap) return;
        matsWrap.innerHTML = materials.map(function (m, idx) {
            return '<div class="u-flex u-gap-sm u-items-center u-flex-wrap" data-mat-idx="' + idx + '">'
                + '<input class="form-input" type="number" data-field="item_id" value="' + esc(m.item_id) + '" style="width:90px;" title="Item ID">'
                + '<input class="form-input" type="number" data-field="qty" min="0" value="' + esc(m.qty) + '" style="width:100px;" placeholder="SL cần" title="SL cần">'
                + '<input class="form-input" type="number" data-field="fail_qty" min="0" value="' + esc(m.fail_qty || 0) + '" style="width:100px;" placeholder="Mất khi xịt" title="Mất khi thất bại">'
                + '<input class="form-input" type="text" data-field="note" value="' + esc(m.note || '') + '" style="flex:1;min-width:140px;" placeholder="Ghi chú">'
                + '<button type="button" class="btn btn--danger btn--xs js-del-mat">&times;</button>'
                + '</div>';
        }).join('');
        syncJson();
    }

    matsWrap?.addEventListener('input', function (e) {
        const row = e.target instanceof Element ? e.target.closest('[data-mat-idx]') : null;
        if (!row) return;
        const idx = Number(row.getAttribute('data-mat-idx'));
        const field = e.target.getAttribute('data-field');
        if (!field || !materials[idx]) return;
        materials[idx][field] = field === 'note' ? e.target.value : Number(e.target.value || 0);
        syncJson();
    });

    matsWrap?.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('.js-del-mat') : null;
        if (!btn) return;
        const row = btn.closest('[data-mat-idx]');
        if (!row) return;
        materials.splice(Number(row.getAttribute('data-mat-idx')), 1);
        renderMaterials();
    });

    let searchTimer = null;
    searchInput?.addEventListener('input', function () {
        const q = searchInput.value.trim();
        clearTimeout(searchTimer);
        if (q.length < 1 || !resultsBox) {
            if (resultsBox) resultsBox.hidden = true;
            return;
        }
        searchTimer = setTimeout(async function () {
            try {
                const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                const list = Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []);
                if (list.length === 0) {
                    resultsBox.innerHTML = '<div style="padding:8px 10px;" class="u-muted">Không tìm thấy vật phẩm.</div>';
                    resultsBox.hidden = false;
                    return;
                }
                resultsBox.innerHTML = list.slice(0, 15).map(function (it) {
                    return '<button type="button" class="js-pick-item" data-id="' + esc(it.id) + '" data-name="' + esc(it.name || it.NAME || '') + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                        + '<strong>#' + esc(it.id) + '</strong> ' + esc(it.name || it.NAME || '')
                        + '</button>';
                }).join('');
                resultsBox.hidden = false;
            } catch (_) {
                resultsBox.hidden = true;
            }
        }, 220);
    });

    resultsBox?.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('.js-pick-item') : null;
        if (!btn) return;
        materials.push({
            item_id: Number(btn.getAttribute('data-id')),
            qty: 1,
            fail_qty: 0,
            note: btn.getAttribute('data-name') || '',
        });
        renderMaterials();
        resultsBox.hidden = true;
        if (searchInput) searchInput.value = '';
    });

    function resetForm() {
        form.action = createUrl;
        form.reset();
        materials = [];
        renderMaterials();
        if (titleEl) titleEl.textContent = 'Thêm công thức mới';
        if (resetBtn) resetBtn.hidden = true;
    }

    resetBtn?.addEventListener('click', resetForm);

    document.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('.js-edit-recipe') : null;
        if (!btn) return;
        try {
            const data = JSON.parse(btn.getAttribute('data-recipe') || '{}');
            form.action = data.update_url || createUrl;
            document.getElementById('r-code').value = data.code || '';
            document.getElementById('r-name').value = data.name || '';
            document.getElementById('r-gold').value = String(data.gold_cost ?? 0);
            document.getElementById('r-gem').value = String(data.gem_cost ?? 0);
            document.getElementById('r-ruby').value = String(data.ruby_cost ?? 0);
            document.getElementById('r-rate').value = String(data.success_rate ?? 100);
            document.getElementById('r-result').value = data.result_item_id ?? '';
            document.getElementById('r-npc').value = data.npc_id ?? '';
            document.getElementById('r-map').value = data.map_id ?? '';
            document.getElementById('r-extra').value = data.extra_json || '';
            document.getElementById('r-active').value = String(data.is_active ?? 1);
            try {
                const parsed = JSON.parse(data.materials_json || '[]');
                materials = Array.isArray(parsed) ? parsed : [];
            } catch (_) {
                materials = [];
            }
            renderMaterials();
            if (titleEl) titleEl.textContent = 'Sửa công thức: ' + (data.code || '');
            if (resetBtn) resetBtn.hidden = false;
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (_) {
            // bỏ qua payload lỗi
        }
    });

    form.addEventListener('submit', syncJson);
})();
