(function () {
    'use strict';

    const escHtml = window.escapeHtml || function (s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    };

    // ==================== 1. TAB SWITCHER ====================
    const tabBtns = document.querySelectorAll('.js-dt-tab');
    const panes = document.querySelectorAll('[data-dt-pane]');

    function switchTab(tab) {
        tabBtns.forEach(function (b) {
            const active = b.getAttribute('data-dt-tab') === tab;
            b.classList.toggle('btn--primary', active);
            b.classList.toggle('btn--ghost', !active);
        });
        panes.forEach(function (p) {
            const isActive = p.getAttribute('data-dt-pane') === tab;
            p.hidden = !isActive;
            p.style.display = isActive ? '' : 'none';
        });
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('tab', tab);
            window.history.replaceState(null, '', u.toString());
        } catch (_) {
            // Bỏ qua nếu trình duyệt không hỗ trợ URL API
        }
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tab = btn.getAttribute('data-dt-tab') || 'side';
            switchTab(tab);
        });
    });

    // ==================== 2. TEMPLATE FORMS (SIDE & CLAN) ====================
    const rangeRegex = /^(\d+)-(\d+)$/;

    document.querySelectorAll('.js-dt-tpl-form').forEach(function (form) {
        const kind = form.getAttribute('data-kind') || 'side';
        const createUrl = form.getAttribute('data-create-url') || form.action;
        const titleEl = form.querySelector('.js-tpl-form-title');
        const submitEl = form.querySelector('.js-tpl-submit');
        const cancelBtn = form.querySelector('.js-tpl-cancel');
        const errEl = form.querySelector('.js-tpl-error');

        function setErr(msg) {
            if (!errEl) return;
            errEl.textContent = msg;
            errEl.hidden = msg === '';
        }

        function resetForm() {
            form.action = createUrl;
            if (titleEl) titleEl.textContent = '+ Thêm mẫu nhiệm vụ ' + (kind === 'side' ? 'Bò Mộng' : 'Bang hội');
            if (submitEl) submitEl.textContent = '+ Lưu nhiệm vụ';
            if (cancelBtn) cancelBtn.hidden = true;
            form.reset();
            setErr('');
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', resetForm);
        }

        form.addEventListener('submit', function (e) {
            const nameInput = form.querySelector('[name="name"]');
            const nameVal = nameInput ? nameInput.value.trim() : '';
            if (nameVal === '' || nameVal.indexOf('%1') === -1) {
                e.preventDefault();
                setErr('Mô tả nhiệm vụ bắt buộc phải chứa biến %1.');
                return;
            }
            for (let lv = 1; lv <= 5; lv++) {
                const lvInput = form.querySelector('[name="max_count_lv' + lv + '"]');
                const raw = lvInput ? lvInput.value.trim() : '';
                const m = rangeRegex.exec(raw);
                if (!m) {
                    e.preventDefault();
                    setErr('Khoảng mục tiêu Lv' + lv + ' phải đúng định dạng min-max (VD: 50-150).');
                    return;
                }
                const minV = Number(m[1]);
                const maxV = Number(m[2]);
                if (minV < 1 || maxV < minV) {
                    e.preventDefault();
                    setErr('Khoảng mục tiêu Lv' + lv + ' phải có min >= 1 và max >= min.');
                    return;
                }
            }
            setErr('');
        });
    });

    document.querySelectorAll('.js-dt-edit-tpl').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = btn.getAttribute('data-tpl') || '';
            if (!raw) return;
            try {
                const d = JSON.parse(raw);
                const form = document.querySelector('.js-dt-tpl-form[data-kind="' + d.kind + '"]');
                if (!form) return;
                form.action = d.update_url || form.getAttribute('data-create-url') || form.action;
                const titleEl = form.querySelector('.js-tpl-form-title');
                const submitEl = form.querySelector('.js-tpl-submit');
                const cancelBtn = form.querySelector('.js-tpl-cancel');
                const errEl = form.querySelector('.js-tpl-error');
                if (titleEl) titleEl.textContent = 'Sửa nhiệm vụ #' + d.id;
                if (submitEl) submitEl.textContent = 'Cập nhật #' + d.id;
                if (cancelBtn) cancelBtn.hidden = false;
                if (errEl) { errEl.hidden = true; errEl.textContent = ''; }

                const setVal = function (n, v) {
                    const el = form.querySelector('[name="' + n + '"]');
                    if (el) el.value = String(v ?? '');
                };
                setVal('objective_type', d.objective_type);
                setVal('name', d.name);
                setVal('is_active', d.is_active);
                for (let lv = 1; lv <= 5; lv++) {
                    setVal('max_count_lv' + lv, d['max_count_lv' + lv]);
                }
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (err) {
                console.error('[admin-daily-tasks] Lỗi parse data-tpl:', err);
            }
        });
    });

    // ==================== 3. REWARD FORM & ITEM AUTOCOMPLETE ====================
    const rwForm = document.getElementById('dt-reward-form');
    if (!rwForm) return;

    const rwCreateUrl = rwForm.getAttribute('data-create-url') || rwForm.action;
    const rwSearchUrl = rwForm.getAttribute('data-search-url') || '/admin/daily-tasks/items/search';
    const rwTitleEl = document.getElementById('dt-rw-title');
    const rwSubmitEl = document.getElementById('dt-rw-submit');
    const rwCancelBtn = document.getElementById('btn-dt-rw-cancel');
    const rwErrEl = document.getElementById('dt-rw-error');
    const rwKindEl = document.getElementById('dt-rw-kind');
    const rwDiffEl = document.getElementById('dt-rw-diff');
    const rwTypeEl = document.getElementById('dt-rw-type');
    const rwItemWrap = document.getElementById('dt-rw-item-wrap');
    const rwItemSearch = document.getElementById('dt-rw-item-search');
    const rwItemResults = document.getElementById('dt-rw-item-results');
    const rwItemId = document.getElementById('dt-rw-item-id');
    const rwMinEl = document.getElementById('dt-rw-min');
    const rwMaxEl = document.getElementById('dt-rw-max');
    const rwRateEl = document.getElementById('dt-rw-rate');

    function setRwErr(msg) {
        if (!rwErrEl) return;
        rwErrEl.textContent = msg;
        rwErrEl.hidden = msg === '';
    }

    function syncRewardType() {
        const isItem = Boolean(rwTypeEl && rwTypeEl.value === 'ITEM');
        if (rwItemWrap) {
            rwItemWrap.hidden = !isItem;
            rwItemWrap.style.display = isItem ? '' : 'none';
        }
        if (rwItemId) {
            rwItemId.required = isItem;
            if (!isItem) rwItemId.value = '';
        }
        if (!isItem) {
            if (rwItemSearch) rwItemSearch.value = '';
            if (rwItemResults) rwItemResults.hidden = true;
        }
    }

    if (rwTypeEl) {
        rwTypeEl.addEventListener('change', syncRewardType);
    }
    syncRewardType();

    function resetRewardForm() {
        rwForm.action = rwCreateUrl;
        if (rwTitleEl) rwTitleEl.textContent = '+ Thêm phần thưởng mới';
        if (rwSubmitEl) rwSubmitEl.textContent = '+ Lưu phần thưởng';
        if (rwCancelBtn) rwCancelBtn.hidden = true;
        if (rwKindEl) rwKindEl.value = 'SIDE';
        if (rwDiffEl) rwDiffEl.value = '1';
        if (rwTypeEl) rwTypeEl.value = 'GOLD';
        if (rwItemId) rwItemId.value = '';
        if (rwItemSearch) rwItemSearch.value = '';
        if (rwMinEl) rwMinEl.value = '1';
        if (rwMaxEl) rwMaxEl.value = '1';
        if (rwRateEl) rwRateEl.value = '100.00';
        setRwErr('');
        syncRewardType();
    }

    if (rwCancelBtn) {
        rwCancelBtn.addEventListener('click', resetRewardForm);
    }

    document.querySelectorAll('.js-dt-edit-reward').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = btn.getAttribute('data-reward') || '';
            if (!raw) return;
            try {
                const d = JSON.parse(raw);
                rwForm.action = d.update_url || rwCreateUrl;
                if (rwTitleEl) rwTitleEl.textContent = 'Sửa phần thưởng #' + d.id;
                if (rwSubmitEl) rwSubmitEl.textContent = 'Cập nhật #' + d.id;
                if (rwCancelBtn) rwCancelBtn.hidden = false;
                if (rwKindEl) rwKindEl.value = String(d.task_kind || 'SIDE');
                if (rwDiffEl) rwDiffEl.value = String(d.difficulty_level || 1);
                if (rwTypeEl) rwTypeEl.value = String(d.reward_type || 'GOLD');
                syncRewardType();
                if (d.reward_type === 'ITEM') {
                    if (rwItemId) rwItemId.value = String(d.item_id ?? '');
                    if (rwItemSearch) rwItemSearch.value = d.item_id ? ('#' + d.item_id + (d.item_name ? ' — ' + d.item_name : '')) : '';
                }
                if (rwMinEl) rwMinEl.value = String(d.min_amount ?? 1);
                if (rwMaxEl) rwMaxEl.value = String(d.max_amount ?? 1);
                if (rwRateEl) rwRateEl.value = String(d.rate ?? '100.00');
                setRwErr('');
                rwForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (err) {
                console.error('[admin-daily-tasks] Lỗi parse data-reward:', err);
            }
        });
    });

    // Item autocomplete
    let searchTimer = null;
    let abortCtrl = null;
    if (rwItemSearch && rwItemResults && rwItemId) {
        rwItemSearch.addEventListener('input', function () {
            const q = rwItemSearch.value.trim();
            clearTimeout(searchTimer);
            if (abortCtrl) {
                abortCtrl.abort();
                abortCtrl = null;
            }
            if (q === '') {
                rwItemResults.hidden = true;
                rwItemResults.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(async function () {
                abortCtrl = new AbortController();
                try {
                    const res = await fetch(rwSearchUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' },
                        signal: abortCtrl.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const list = Array.isArray(data.items) ? data.items : [];
                    if (list.length === 0) {
                        rwItemResults.innerHTML = '<div style="padding:8px 10px;" class="u-muted u-text-sm">Không tìm thấy vật phẩm.</div>';
                    } else {
                        rwItemResults.innerHTML = list.map(function (it) {
                            const id = Number(it.id);
                            const name = String(it.name ?? '');
                            return '<button type="button" class="js-dt-pick-item" data-id="' + escHtml(id) + '" data-name="' + escHtml(name) + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                                + '<strong>#' + escHtml(id) + '</strong> — ' + escHtml(name)
                                + '</button>';
                        }).join('');
                    }
                    rwItemResults.hidden = false;
                } catch (err) {
                    if (err && err.name !== 'AbortError') {
                        rwItemResults.hidden = true;
                    }
                }
            }, 220);
        });

        rwItemResults.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.js-dt-pick-item') : null;
            if (!btn) return;
            const id = btn.getAttribute('data-id') || '';
            const name = btn.getAttribute('data-name') || '';
            rwItemId.value = id;
            rwItemSearch.value = '#' + id + ' — ' + name;
            rwItemResults.hidden = true;
        });

        document.addEventListener('click', function (e) {
            if (!rwItemResults.hidden && e.target instanceof Node && !rwItemResults.contains(e.target) && e.target !== rwItemSearch) {
                rwItemResults.hidden = true;
            }
        });
    }

    rwForm.addEventListener('submit', function (e) {
        const minV = Number(rwMinEl ? rwMinEl.value : 0);
        const maxV = Number(rwMaxEl ? rwMaxEl.value : 0);
        const rateV = Number(rwRateEl ? rwRateEl.value : 0);
        if (Number.isNaN(minV) || Number.isNaN(maxV) || minV < 1 || maxV < minV) {
            e.preventDefault();
            setRwErr('Số lượng thưởng phải có Min >= 1 và Max >= Min.');
            return;
        }
        if (Number.isNaN(rateV) || rateV <= 0 || rateV > 100) {
            e.preventDefault();
            setRwErr('Tỉ lệ nhận (%) phải lớn hơn 0 và <= 100.');
            return;
        }
        if (rwTypeEl && rwTypeEl.value === 'ITEM') {
            const iid = Number(rwItemId ? rwItemId.value : 0);
            if (!Number.isInteger(iid) || iid <= 0) {
                e.preventDefault();
                setRwErr('Vui lòng chọn Item ID hợp lệ cho phần thưởng Vật phẩm.');
                return;
            }
        }
        setRwErr('');
    });
})();
