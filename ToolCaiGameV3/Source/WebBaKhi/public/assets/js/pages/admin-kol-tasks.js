(function () {
    'use strict';

    const form = document.getElementById('kol-task-form');
    if (!form) return;

    const createUrl = form.getAttribute('data-create-url') || form.action;
    const searchUrl = form.getAttribute('data-search-url') || '/admin/kol-tasks/items/search';
    const titleEl = document.getElementById('kt-form-title');
    const submitEl = document.getElementById('kt-form-submit');
    const cancelBtn = document.getElementById('btn-kt-cancel-edit');
    const errEl = document.getElementById('kt-form-error');

    const sortEl = document.getElementById('kt-sort');
    const infoEl = document.getElementById('kt-info');
    const maxEl = document.getElementById('kt-max');
    const objEl = document.getElementById('kt-objective');
    const paramsEl = document.getElementById('kt-params');
    const activeEl = document.getElementById('kt-active');
    const normalEl = document.getElementById('kt-normal-rewards');
    const vipEl = document.getElementById('kt-vip-rewards');
    const searchEl = document.getElementById('kt-item-search');
    const resultsEl = document.getElementById('kt-item-results');

    const defaultSort = sortEl ? sortEl.value : '1';
    const escHtml = window.escapeHtml || function (s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    };

    function showError(msg) {
        if (!errEl) return;
        errEl.textContent = msg;
        errEl.hidden = msg === '';
    }

    function resetToCreate() {
        form.action = createUrl;
        if (titleEl) titleEl.textContent = '+ Thêm mốc Nhiệm vụ KOL mới';
        if (submitEl) submitEl.textContent = '+ Lưu mốc nhiệm vụ KOL';
        if (cancelBtn) cancelBtn.hidden = true;
        if (sortEl) sortEl.value = defaultSort;
        if (infoEl) infoEl.value = '';
        if (maxEl) maxEl.value = '1';
        if (objEl) objEl.value = 'COMPLETE_TASK';
        if (paramsEl) paramsEl.value = '{}';
        if (activeEl) activeEl.value = '1';
        if (normalEl) normalEl.value = '';
        if (vipEl) vipEl.value = '';
        showError('');
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', resetToCreate);
    }

    document.querySelectorAll('.js-edit-kol-task').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const raw = btn.getAttribute('data-task') || '';
            if (!raw) return;
            try {
                const t = JSON.parse(raw);
                form.action = t.update_url || createUrl;
                if (titleEl) titleEl.textContent = 'Sửa mốc Nhiệm vụ KOL #' + t.id;
                if (submitEl) submitEl.textContent = 'Cập nhật mốc #' + t.id;
                if (cancelBtn) cancelBtn.hidden = false;
                if (sortEl) sortEl.value = String(t.sort_order ?? 0);
                if (infoEl) infoEl.value = String(t.info ?? '');
                if (maxEl) maxEl.value = String(t.max_count ?? 1);
                if (objEl) objEl.value = String(t.objective_type ?? 'COMPLETE_TASK');
                if (paramsEl) paramsEl.value = String(t.params_json || '{}');
                if (activeEl) activeEl.value = String(t.is_active ?? 1);
                if (normalEl) normalEl.value = String(t.normal_rewards_json ?? '[]');
                if (vipEl) vipEl.value = String(t.vip_rewards_json ?? '[]');
                showError('');
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (err) {
                console.error('[admin-kol-tasks] Không đọc được data-task:', err);
            }
        });
    });

    // Tra nhanh Item ID để copy dán vào JSON quà thưởng
    let timer = null;
    let abortCtrl = null;
    if (searchEl && resultsEl) {
        searchEl.addEventListener('input', function () {
            const q = searchEl.value.trim();
            clearTimeout(timer);
            if (abortCtrl) {
                abortCtrl.abort();
                abortCtrl = null;
            }
            if (q === '') {
                resultsEl.hidden = true;
                resultsEl.innerHTML = '';
                return;
            }
            timer = setTimeout(async function () {
                abortCtrl = new AbortController();
                try {
                    const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' },
                        signal: abortCtrl.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const list = Array.isArray(data.items) ? data.items : [];
                    if (list.length === 0) {
                        resultsEl.innerHTML = '<div style="padding:8px 10px;" class="u-muted u-text-sm">Không tìm thấy vật phẩm.</div>';
                    } else {
                        resultsEl.innerHTML = list.map(function (it) {
                            const id = Number(it.id);
                            const name = String(it.name ?? '');
                            return '<div style="padding:6px 10px;border-bottom:1px solid var(--border);font-size:0.86rem;">'
                                + '<code>#' + escHtml(id) + '</code> — ' + escHtml(name)
                                + '</div>';
                        }).join('');
                    }
                    resultsEl.hidden = false;
                } catch (err) {
                    if (err && err.name !== 'AbortError') {
                        resultsEl.hidden = true;
                    }
                }
            }, 220);
        });

        document.addEventListener('click', function (e) {
            if (!resultsEl.hidden && e.target instanceof Node && !resultsEl.contains(e.target) && e.target !== searchEl) {
                resultsEl.hidden = true;
            }
        });
    }

    form.addEventListener('submit', function (e) {
        try {
            const pRaw = paramsEl ? paramsEl.value.trim() : '{}';
            if (pRaw !== '') {
                const pVal = JSON.parse(pRaw);
                if (!pVal || typeof pVal !== 'object' || Array.isArray(pVal)) {
                    throw new Error('params_json phải là JSON object (VD: {})');
                }
            }
            const nVal = JSON.parse(normalEl ? normalEl.value.trim() : '');
            if (!Array.isArray(nVal) || nVal.length === 0) {
                throw new Error('normal_rewards_json phải là mảng JSON khác rỗng');
            }
            const vVal = JSON.parse(vipEl ? vipEl.value.trim() : '');
            if (!Array.isArray(vVal) || vVal.length === 0) {
                throw new Error('vip_rewards_json phải là mảng JSON khác rỗng');
            }
            showError('');
        } catch (err) {
            e.preventDefault();
            showError(err instanceof Error ? err.message : 'Dữ liệu JSON không hợp lệ.');
        }
    });
})();
