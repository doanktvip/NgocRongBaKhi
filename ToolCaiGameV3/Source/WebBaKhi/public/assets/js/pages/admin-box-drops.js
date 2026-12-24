(function () {
    'use strict';

    const form = document.getElementById('box-drop-form');
    if (!form) return;

    const rewardTypeEl = document.getElementById('bd-reward-type');
    const itemFieldsEl = document.getElementById('bd-item-fields');
    const optionsSectionEl = document.getElementById('bd-options-section');
    const itemSearchEl = document.getElementById('bd-item-search');
    const itemResultsEl = document.getElementById('bd-item-results');
    const itemIdEl = document.getElementById('bd-item-id');
    const groupEl = document.getElementById('bd-group');
    const genderEl = document.getElementById('bd-gender');
    const qMinEl = document.getElementById('bd-qmin');
    const qMaxEl = document.getElementById('bd-qmax');
    const rateEl = document.getElementById('bd-rate');
    const sortEl = document.getElementById('bd-sort');
    const broadcastEl = document.getElementById('bd-broadcast');
    const activeEl = document.getElementById('bd-active');
    const noteEl = document.getElementById('bd-note');
    const optionsJsonEl = document.getElementById('bd-options-json');
    const optionsErrorEl = document.getElementById('bd-options-error');
    const optRowsEl = document.getElementById('bd-opt-rows');
    const addOptBtn = document.getElementById('btn-bd-add-opt');
    const loadBaseOptsBtn = document.getElementById('btn-bd-load-base-opts');
    const baseOptsStatusEl = document.getElementById('bd-base-opts-status');
    const formTitleEl = document.getElementById('bd-form-title');
    const formSubmitEl = document.getElementById('bd-form-submit');
    const cancelEditBtn = document.getElementById('btn-bd-cancel-edit');
    const cfgEl = document.getElementById('box-drop-config');

    const createUrl = form.getAttribute('data-create-url') || form.action;
    const searchUrl = form.getAttribute('data-search-url') || '/admin/box-drops/items/search';
    const baseOptionsUrl = form.getAttribute('data-base-options-url') || '/admin/box-drops/items/base-options';
    const escHtml = window.escapeHtml || function (s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    };

    let optionTemplates = [];
    if (cfgEl) {
        try {
            const parsed = JSON.parse(cfgEl.textContent || '{}');
            optionTemplates = Array.isArray(parsed.optionTemplates) ? parsed.optionTemplates : [];
        } catch (err) {
            console.error('[admin-box-drops] Lỗi parse JSON box-drop-config:', err);
        }
    }

    function syncRewardTypeVisibility() {
        const isItem = !rewardTypeEl || rewardTypeEl.value === '0';
        if (itemFieldsEl) itemFieldsEl.hidden = !isItem;
        if (optionsSectionEl) optionsSectionEl.hidden = !isItem;
        if (itemIdEl) itemIdEl.required = isItem;
        if (!isItem && itemResultsEl) itemResultsEl.hidden = true;
    }

    if (rewardTypeEl) {
        rewardTypeEl.addEventListener('change', syncRewardTypeVisibility);
    }
    syncRewardTypeVisibility();

    function buildOptionSelectHtml(selectedId) {
        return optionTemplates.map(function (ot) {
            const sel = Number(ot.id) === Number(selectedId) ? ' selected' : '';
            return '<option value="' + escHtml(ot.id) + '"' + sel + '>#' + escHtml(ot.id) + ' — ' + escHtml(ot.name) + '</option>';
        }).join('');
    }

    function serializeOptRowsToTextarea() {
        if (!optRowsEl || !optionsJsonEl) return;
        const rows = optRowsEl.querySelectorAll('.bd-opt-row');
        if (rows.length === 0) {
            optionsJsonEl.value = '';
            return;
        }
        const out = [];
        rows.forEach(function (row) {
            const idInput = row.querySelector('[data-opt="id"]');
            const minInput = row.querySelector('[data-opt="min"]');
            const maxInput = row.querySelector('[data-opt="max"]');
            const rateInput = row.querySelector('[data-opt="rate"]');
            if (!idInput || !minInput || !maxInput) return;
            const idVal = Number(idInput.value);
            const minVal = Number(minInput.value || 0);
            const maxVal = Number(maxInput.value || 0);
            if (Number.isNaN(idVal) || idVal < 0) return;
            const rateStr = rateInput ? rateInput.value.trim() : '';
            if (rateStr !== '' && !Number.isNaN(Number(rateStr))) {
                const rVal = Number(rateStr);
                if (rVal !== 100) {
                    out.push([idVal, minVal, maxVal, rVal]);
                    return;
                }
            }
            out.push([idVal, minVal, maxVal]);
        });
        optionsJsonEl.value = out.length > 0 ? JSON.stringify(out) : '';
    }

    function appendOptRow(optId, minVal, maxVal, rateVal) {
        if (!optRowsEl) return;
        const row = document.createElement('div');
        row.className = 'bd-opt-row';
        row.style.cssText = 'display:grid;grid-template-columns:2fr 0.7fr 0.7fr 0.8fr auto;gap:8px;align-items:center;';
        const idField = optionTemplates.length > 0
            ? '<select class="form-input" data-opt="id">' + buildOptionSelectHtml(optId) + '</select>'
            : '<input class="form-input tabular" type="number" min="0" data-opt="id" value="' + escHtml(optId) + '" placeholder="Option ID">';
        row.innerHTML = idField
            + '<input class="form-input tabular" type="number" data-opt="min" value="' + escHtml(minVal) + '" placeholder="Min">'
            + '<input class="form-input tabular" type="number" data-opt="max" value="' + escHtml(maxVal) + '" placeholder="Max">'
            + '<input class="form-input tabular" type="number" step="0.001" min="0" max="100" data-opt="rate" value="' + escHtml(rateVal) + '" placeholder="Rate % (100)">'
            + '<button type="button" class="btn btn--danger btn--xs js-bd-remove-opt" aria-label="Xóa option">&times;</button>';
        optRowsEl.appendChild(row);
    }

    function rebuildOptRowsFromTextarea() {
        if (!optRowsEl || !optionsJsonEl) return;
        optRowsEl.innerHTML = '';
        const raw = optionsJsonEl.value.trim();
        if (raw === '') return;
        try {
            const arr = JSON.parse(raw);
            if (!Array.isArray(arr)) return;
            arr.forEach(function (entry) {
                if (Array.isArray(entry) && (entry.length === 3 || entry.length === 4)) {
                    appendOptRow(entry[0], entry[1], entry[2], entry.length === 4 ? entry[3] : '');
                }
            });
        } catch (err) {
            // Người dùng đang gõ JSON tay, sẽ validate khi submit
        }
    }

    if (addOptBtn) {
        addOptBtn.addEventListener('click', function () {
            const firstId = optionTemplates.length > 0 ? optionTemplates[0].id : 0;
            appendOptRow(firstId, 1, 1, '');
            serializeOptRowsToTextarea();
        });
    }

    if (loadBaseOptsBtn) {
        loadBaseOptsBtn.addEventListener('click', async function () {
            const rawId = itemIdEl ? itemIdEl.value.trim() : '';
            if (!/^\d+$/.test(rawId) || Number(rawId) <= 0) {
                if (baseOptsStatusEl) baseOptsStatusEl.textContent = 'Vui lòng chọn Item ID hợp lệ trước.';
                return;
            }
            loadBaseOptsBtn.disabled = true;
            if (baseOptsStatusEl) baseOptsStatusEl.textContent = 'Đang tải option gốc...';
            try {
                const res = await fetch(baseOptionsUrl + '/' + encodeURIComponent(rawId), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                const data = await res.json();
                const opts = Array.isArray(data.options) ? data.options : [];
                if (optRowsEl) optRowsEl.innerHTML = '';
                if (opts.length === 0) {
                    if (optionsJsonEl) optionsJsonEl.value = '';
                    if (baseOptsStatusEl) baseOptsStatusEl.textContent = 'Vật phẩm #' + rawId + ' không có option gốc.';
                } else {
                    opts.forEach(function (entry) {
                        if (Array.isArray(entry) && entry.length >= 3) {
                            appendOptRow(entry[0], entry[1], entry[2], entry.length >= 4 ? entry[3] : '');
                        }
                    });
                    serializeOptRowsToTextarea();
                    if (baseOptsStatusEl) baseOptsStatusEl.textContent = 'Đã nạp ' + opts.length + ' option gốc của #' + rawId + '.';
                }
            } catch (err) {
                if (baseOptsStatusEl) baseOptsStatusEl.textContent = 'Không tải được option gốc.';
            } finally {
                loadBaseOptsBtn.disabled = false;
            }
        });
    }

    if (optRowsEl) {
        optRowsEl.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.js-bd-remove-opt') : null;
            if (!btn) return;
            btn.closest('.bd-opt-row')?.remove();
            serializeOptRowsToTextarea();
        });
        optRowsEl.addEventListener('input', serializeOptRowsToTextarea);
        optRowsEl.addEventListener('change', serializeOptRowsToTextarea);
    }

    // Autocomplete tìm vật phẩm qua /admin/box-drops/items/search
    let searchTimer = null;
    let searchAbort = null;
    if (itemSearchEl && itemResultsEl && itemIdEl) {
        itemSearchEl.addEventListener('input', function () {
            const q = itemSearchEl.value.trim();
            clearTimeout(searchTimer);
            if (searchAbort) {
                searchAbort.abort();
                searchAbort = null;
            }
            if (q === '') {
                itemResultsEl.hidden = true;
                itemResultsEl.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(async function () {
                searchAbort = new AbortController();
                try {
                    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' },
                        signal: searchAbort.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const list = Array.isArray(data.items) ? data.items : [];
                    if (list.length === 0) {
                        itemResultsEl.innerHTML = '<div style="padding:8px 10px;" class="u-muted u-text-sm">Không tìm thấy vật phẩm.</div>';
                    } else {
                        itemResultsEl.innerHTML = list.map(function (it) {
                            const id = Number(it.id);
                            const name = String(it.name ?? '');
                            return '<button type="button" class="js-bd-pick-item" data-id="' + escHtml(id) + '" data-name="' + escHtml(name) + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                                + '<strong>#' + escHtml(id) + '</strong> — ' + escHtml(name)
                                + '</button>';
                        }).join('');
                    }
                    itemResultsEl.hidden = false;
                } catch (err) {
                    if (err && err.name !== 'AbortError') {
                        itemResultsEl.hidden = true;
                    }
                }
            }, 220);
        });

        itemResultsEl.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.js-bd-pick-item') : null;
            if (!btn) return;
            const id = btn.getAttribute('data-id') || '';
            const name = btn.getAttribute('data-name') || '';
            itemIdEl.value = id;
            itemSearchEl.value = '#' + id + ' — ' + name;
            itemResultsEl.hidden = true;
        });

        document.addEventListener('click', function (e) {
            if (!itemResultsEl.hidden && e.target instanceof Node && !itemResultsEl.contains(e.target) && e.target !== itemSearchEl) {
                itemResultsEl.hidden = true;
            }
        });
    }

    function resetToCreateMode() {
        form.action = createUrl;
        if (formTitleEl) formTitleEl.textContent = '+ Thêm dòng phần thưởng mới';
        if (formSubmitEl) formSubmitEl.textContent = '+ Lưu dòng phần thưởng';
        if (cancelEditBtn) cancelEditBtn.hidden = true;
        if (groupEl) groupEl.value = 'MAIN';
        if (rewardTypeEl) rewardTypeEl.value = '0';
        if (genderEl) genderEl.value = '-1';
        if (itemIdEl) itemIdEl.value = '';
        if (itemSearchEl) itemSearchEl.value = '';
        if (qMinEl) qMinEl.value = '1';
        if (qMaxEl) qMaxEl.value = '1';
        if (rateEl) rateEl.value = '100.000';
        if (sortEl) sortEl.value = '0';
        if (broadcastEl) broadcastEl.value = '0';
        if (activeEl) activeEl.value = '1';
        if (noteEl) noteEl.value = '';
        if (optionsJsonEl) optionsJsonEl.value = '';
        if (optRowsEl) optRowsEl.innerHTML = '';
        if (baseOptsStatusEl) baseOptsStatusEl.textContent = '';
        if (optionsErrorEl) {
            optionsErrorEl.hidden = true;
            optionsErrorEl.textContent = '';
        }
        syncRewardTypeVisibility();
    }

    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', resetToCreateMode);
    }

    document.querySelectorAll('.js-edit-box-drop').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = btn.getAttribute('data-drop') || '';
            if (!raw) return;
            try {
                const d = JSON.parse(raw);
                form.action = d.update_url || createUrl;
                if (formTitleEl) formTitleEl.textContent = 'Sửa dòng phần thưởng #' + d.id;
                if (formSubmitEl) formSubmitEl.textContent = 'Cập nhật dòng #' + d.id;
                if (cancelEditBtn) cancelEditBtn.hidden = false;
                if (groupEl) groupEl.value = d.group_code || 'MAIN';
                if (rewardTypeEl) rewardTypeEl.value = String(d.reward_type ?? 0);
                if (genderEl) genderEl.value = String(d.gender ?? -1);
                if (itemIdEl) itemIdEl.value = d.item_id !== '' && d.item_id !== null ? String(d.item_id) : '';
                if (itemSearchEl) {
                    itemSearchEl.value = (d.item_id !== '' && d.item_id !== null)
                        ? ('#' + d.item_id + (d.item_name ? ' — ' + d.item_name : ''))
                        : '';
                }
                if (qMinEl) qMinEl.value = String(d.quantity_min ?? 1);
                if (qMaxEl) qMaxEl.value = String(d.quantity_max ?? 1);
                if (rateEl) rateEl.value = String(d.rate_pct ?? '100.000');
                if (sortEl) sortEl.value = String(d.sort_order ?? 0);
                if (broadcastEl) broadcastEl.value = String(d.is_broadcast ?? 0);
                if (activeEl) activeEl.value = String(d.is_active ?? 1);
                if (noteEl) noteEl.value = String(d.note ?? '');
                if (optionsJsonEl) optionsJsonEl.value = String(d.options_json ?? '');
                rebuildOptRowsFromTextarea();
                syncRewardTypeVisibility();
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (err) {
                console.error('[admin-box-drops] Không đọc được data-drop:', err);
            }
        });
    });

    form.addEventListener('submit', function (e) {
        if (!rewardTypeEl || rewardTypeEl.value !== '0') {
            if (optionsJsonEl) optionsJsonEl.value = '';
            if (optionsErrorEl) optionsErrorEl.hidden = true;
            return;
        }
        if (optionsJsonEl && optionsErrorEl) {
            const raw = optionsJsonEl.value.trim();
            if (raw === '') {
                optionsErrorEl.hidden = true;
                optionsErrorEl.textContent = '';
                return;
            }
            try {
                const decoded = JSON.parse(raw);
                if (!Array.isArray(decoded)) {
                    throw new Error('phải là mảng JSON');
                }
                optionsErrorEl.hidden = true;
                optionsErrorEl.textContent = '';
            } catch (err) {
                e.preventDefault();
                optionsErrorEl.textContent = 'options_json không hợp lệ: ' + (err instanceof Error ? err.message : 'cú pháp JSON sai');
                optionsErrorEl.hidden = false;
            }
        }
    });
})();
