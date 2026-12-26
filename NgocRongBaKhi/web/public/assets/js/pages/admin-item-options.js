(function () {
    'use strict';

    window.createAdminItemOptions = function (deps) {
        const optListEl = deps.optListEl;
        const optStatusEl = deps.optStatusEl;
        const addOptForm = deps.addOptForm;
        const csrfToken = deps.csrfToken;
        const detailBase = deps.detailBase;
        const detailCache = deps.detailCache;
        const getCurrentItemId = deps.getCurrentItemId;
        const esc = window.escapeHtml || function (str) {
            return String(str ?? '').replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        };

    function buildOptionSelectHtml(selectedId) {
        const src = document.getElementById('detail-opt-select');
        if (!src) return '';
        let html = '';
        for (let i = 0; i < src.options.length; i++) {
            const o = src.options[i];
            const sel = Number(o.value) === Number(selectedId) ? ' selected' : '';
            html += '<option value="' + esc(o.value) + '"' + sel + '>' + esc(o.text) + '</option>';
        }
        return html;
    }

    function renderOptions(options) {
        if (!optListEl) return;
        if (!options.length) {
            optListEl.innerHTML = '<div class="text-muted" style="font-size: 0.82rem;">Chưa có chỉ số mặc định nào.</div>';
            return;
        }
        optListEl.innerHTML = options.map(function (opt) {
            const rawName = opt.name || ('Option #' + opt.option_id);
            const label = rawName.replace('#', String(opt.param));
            return '<div data-opt-row="' + opt.id + '" style="display: flex; flex-direction: column; gap: 5px; padding: 6px 8px; border-radius: 8px; background: var(--bg); border: 1px solid var(--border); font-size: 0.82rem;">'
                + '<div style="display: flex; align-items: center; gap: 6px;">'
                + '<span class="tabular text-muted">#' + opt.option_id + '</span>'
                + '<span style="flex: 1; min-width: 0;">' + esc(label) + '</span>'
                + '</div>'
                + '<div style="display: flex; align-items: center; gap: 6px;">'
                + '<select class="form-input js-opt-id" style="flex: 1; min-width: 0; padding: 3px 6px; font-size: 0.78rem;">' + buildOptionSelectHtml(opt.option_id) + '</select>'
                + '<input type="number" class="form-input js-opt-param" value="' + opt.param + '" style="width: 68px; padding: 3px 6px; font-size: 0.78rem;">'
                + '<button type="button" class="btn btn--primary js-opt-save" data-opt-id="' + opt.id + '" style="padding: 3px 8px; font-size: 0.75rem;">Lưu</button>'
                + '<button type="button" class="btn btn--danger js-opt-del" data-opt-id="' + opt.id + '" style="padding: 3px 8px; font-size: 0.75rem;">Xóa</button>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    async function postOptionAction(urlPath, bodyObj) {
        if (optStatusEl) optStatusEl.textContent = 'Đang lưu...';
        const fd = new URLSearchParams();
        fd.set('_csrf', csrfToken);
        fd.set('_token', csrfToken);
        Object.keys(bodyObj || {}).forEach(function (k) { fd.set(k, String(bodyObj[k])); });

        const res = await fetch(urlPath, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-TOKEN': csrfToken
            },
            body: fd.toString()
        });
        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.ok) {
            if (optStatusEl) optStatusEl.textContent = (data && data.message) ? data.message : 'Lỗi thao tác.';
            return;
        }
        if (optStatusEl) optStatusEl.textContent = data.message || 'Đã lưu.';
        if (getCurrentItemId() !== null) {
            const cached = detailCache.get(String(getCurrentItemId()));
            if (cached) {
                cached.options = data.options || [];
            }
        }
        renderOptions(data.options || []);
    }

    if (addOptForm) {
        addOptForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (getCurrentItemId() === null || Number.isNaN(getCurrentItemId())) return;
            const optId = document.getElementById('detail-opt-select').value;
            const param = document.getElementById('detail-opt-param').value;
            postOptionAction(detailBase + getCurrentItemId() + '/options', { option_id: optId, param: param });
        });
    }

    if (optListEl) {
        optListEl.addEventListener('click', function (e) {
            const t = e.target instanceof Element ? e.target : null;
            if (!t || getCurrentItemId() === null || Number.isNaN(getCurrentItemId())) return;
            const saveBtn = t.closest('.js-opt-save');
            if (saveBtn) {
                const rowId = saveBtn.getAttribute('data-opt-id');
                const rowEl = saveBtn.closest('[data-opt-row]');
                const optIdVal = rowEl ? rowEl.querySelector('.js-opt-id').value : '0';
                const paramVal = rowEl ? rowEl.querySelector('.js-opt-param').value : '0';
                postOptionAction(detailBase + getCurrentItemId() + '/options/' + rowId + '/update', { option_id: optIdVal, param: paramVal });
                return;
            }
            const delBtn = t.closest('.js-opt-del');
            if (delBtn) {
                const rowId = delBtn.getAttribute('data-opt-id');
                postOptionAction(detailBase + getCurrentItemId() + '/options/' + rowId + '/delete', {});
            }
        });
    }


        return { renderOptions: renderOptions };
    };
})();