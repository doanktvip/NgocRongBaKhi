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
    const resultIdInput = document.getElementById('r-result');
    const resultSearchInput = document.getElementById('r-result-search');
    const resultClearBtn = document.getElementById('r-result-clear');
    const resultResultsBox = document.getElementById('r-result-results');
    const extraInput = document.getElementById('r-extra');
    const extraErrorEl = document.getElementById('r-extra-error');
    const esc = window.escapeHtml || function (v) { return String(v ?? ''); };

    let materials = [];

    function syncJson() {
        if (matsJson) {
            matsJson.value = JSON.stringify(materials);
        }
    }

    function setResultItem(id, name) {
        if (!resultIdInput || !resultSearchInput) return;
        if (id === null || id === undefined || String(id).trim() === '') {
            resultIdInput.value = '';
            resultSearchInput.value = '';
            if (resultClearBtn) resultClearBtn.hidden = true;
            return;
        }
        resultIdInput.value = String(id);
        resultSearchInput.value = name ? ('#' + id + ' — ' + name) : ('#' + id);
        if (resultClearBtn) resultClearBtn.hidden = false;
    }

    function validateExtraJson() {
        if (!extraInput || !extraErrorEl) return true;
        const raw = extraInput.value.trim();
        if (raw === '') {
            extraErrorEl.textContent = '';
            extraErrorEl.hidden = true;
            extraInput.setCustomValidity('');
            return true;
        }
        try {
            const parsed = JSON.parse(raw);
            if (parsed === null || typeof parsed !== 'object') {
                throw new Error('extra_json phải là đối tượng hoặc mảng JSON.');
            }
            extraErrorEl.textContent = '';
            extraErrorEl.hidden = true;
            extraInput.setCustomValidity('');
            return true;
        } catch (err) {
            const msg = 'JSON không hợp lệ: ' + (err instanceof Error ? err.message : 'cú pháp sai');
            extraErrorEl.textContent = msg;
            extraErrorEl.hidden = false;
            extraInput.setCustomValidity(msg);
            return false;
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

    function bindItemAutocomplete(inputEl, boxEl, pickClass, onPick) {
        let timer = null;
        inputEl?.addEventListener('input', function () {
            const q = inputEl.value.trim();
            clearTimeout(timer);
            if (q.length < 1 || !boxEl) {
                if (boxEl) boxEl.hidden = true;
                return;
            }
            timer = setTimeout(async function () {
                try {
                    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    const list = Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []);
                    if (list.length === 0) {
                        boxEl.innerHTML = '<div style="padding:8px 10px;" class="u-muted">Không tìm thấy vật phẩm.</div>';
                        boxEl.hidden = false;
                        return;
                    }
                    boxEl.innerHTML = list.slice(0, 15).map(function (it) {
                        const name = it.name || it.NAME || '';
                        return '<button type="button" class="' + pickClass + '" data-id="' + esc(it.id) + '" data-name="' + esc(name) + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                            + '<strong>#' + esc(it.id) + '</strong> ' + esc(name)
                            + '</button>';
                    }).join('');
                    boxEl.hidden = false;
                } catch (_) {
                    boxEl.hidden = true;
                }
            }, 220);
        });

        boxEl?.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.' + pickClass) : null;
            if (!btn) return;
            onPick(Number(btn.getAttribute('data-id')), btn.getAttribute('data-name') || '');
            boxEl.hidden = true;
        });
    }

    bindItemAutocomplete(searchInput, resultsBox, 'js-pick-item', function (id, name) {
        materials.push({
            item_id: id,
            qty: 1,
            fail_qty: 0,
            note: name,
        });
        renderMaterials();
        if (searchInput) searchInput.value = '';
    });

    bindItemAutocomplete(resultSearchInput, resultResultsBox, 'js-pick-result-item', function (id, name) {
        setResultItem(id, name);
    });

    resultSearchInput?.addEventListener('input', function () {
        const val = resultSearchInput.value.trim();
        if (val === '') {
            if (resultIdInput) resultIdInput.value = '';
            if (resultClearBtn) resultClearBtn.hidden = true;
        } else if (/^\d+$/.test(val)) {
            if (resultIdInput) resultIdInput.value = val;
            if (resultClearBtn) resultClearBtn.hidden = false;
        }
    });

    resultClearBtn?.addEventListener('click', function () {
        setResultItem(null, '');
        if (resultResultsBox) resultResultsBox.hidden = true;
        resultSearchInput?.focus();
    });

    document.addEventListener('click', function (e) {
        const target = e.target;
        if (resultsBox && !resultsBox.hidden && target instanceof Node && !resultsBox.contains(target) && target !== searchInput) {
            resultsBox.hidden = true;
        }
        if (resultResultsBox && !resultResultsBox.hidden && target instanceof Node && !resultResultsBox.contains(target) && target !== resultSearchInput) {
            resultResultsBox.hidden = true;
        }
    });

    extraInput?.addEventListener('input', validateExtraJson);
    extraInput?.addEventListener('blur', validateExtraJson);

    function resetForm() {
        form.action = createUrl;
        form.reset();
        materials = [];
        renderMaterials();
        setResultItem(null, '');
        validateExtraJson();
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
            setResultItem(data.result_item_id, data.result_item_name || '');
            document.getElementById('r-npc').value = data.npc_id === null || data.npc_id === undefined ? '' : String(data.npc_id);
            document.getElementById('r-map').value = data.map_id === null || data.map_id === undefined ? '' : String(data.map_id);
            document.getElementById('r-extra').value = data.extra_json || '';
            validateExtraJson();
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

    form.addEventListener('submit', function (e) {
        syncJson();
        if (!validateExtraJson()) {
            e.preventDefault();
            extraInput?.focus();
        }
    });
})();
