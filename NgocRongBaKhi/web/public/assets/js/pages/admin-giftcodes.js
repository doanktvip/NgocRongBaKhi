(function () {
    const cfgEl       = document.getElementById('giftcodes-page-config');
    const cfg         = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};
    const searchUrl   = cfg.searchUrl || '/admin/items/search';
    const iconBase    = cfg.iconBase || '/admin/items/icon/x2/';
    const detailBase  = cfg.detailBase || '/admin/items/';
    const itemMetaMap = cfg.itemMetaMap || {};
    const optHtml     = (document.getElementById('gc-opt-template') || {}).innerHTML || '';

    const MODE_STORAGE_KEY = 'admin_giftcode_create_mode';

    function notify(msg, title) {
        if (typeof window.showAlertModal === 'function') {
            window.showAlertModal(msg, title || 'Thông báo');
        } else {
            alert(msg);
        }
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function iconUrl(iconId) {
        return iconBase + encodeURIComponent(String(iconId || 0));
    }

    function formatLocalDatetime(d) {
        const pad = function (n) { return String(n).padStart(2, '0'); };
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
            + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    document.querySelectorAll('.js-gc-item').forEach(function (card) {
        const toggleBtn = card.querySelector('.js-toggle-edit');
        const cancelBtn = card.querySelector('.js-cancel-edit');
        const panel     = card.querySelector('.js-edit-panel');
        if (!toggleBtn || !panel) return;
        const setOpen = function (open) {
            panel.hidden = !open;
            toggleBtn.textContent = open ? 'Đóng' : 'Sửa';
        };
        toggleBtn.addEventListener('click', function () {
            setOpen(panel.hidden);
        });
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                setOpen(false);
            });
        }
    });

    function initGiftcodeForm(form) {
        const jsonEl     = form.querySelector('.js-detail-json');
        const toggleBtn  = form.querySelector('.js-toggle-json');
        const searchEl   = form.querySelector('.js-item-search');
        const resultsEl  = form.querySelector('.js-search-results');
        const listEl     = form.querySelector('.js-reward-list');
        const emptyHint  = form.querySelector('.js-empty-hint');
        const expInput   = form.querySelector('.js-exp-input');

        form.querySelectorAll('.js-exp-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!expInput) return;
                if (btn.getAttribute('data-forever') === '1') {
                    expInput.value = '9999-09-09T23:59';
                    return;
                }
                const days = Number(btn.getAttribute('data-days') || 30);
                const d = new Date();
                d.setDate(d.getDate() + days);
                expInput.value = formatLocalDatetime(d);
            });
        });

        let items = [];
        let lastSearchRows = [];

        function parseFromJson() {
            try {
                const parsed = JSON.parse(jsonEl.value || '[]');
                if (Array.isArray(parsed)) {
                    items = parsed.map(function (it) {
                        const id = Number(it.id || 0);
                        const meta = itemMetaMap[id] || null;
                        return {
                            id: id,
                            name: meta ? meta.name : ('Item #' + id),
                            icon_id: meta ? Number(meta.icon_id || 0) : 0,
                            quantity: Math.max(1, Number(it.quantity || 1)),
                            options: Array.isArray(it.options) ? it.options.map(function (o) {
                                return [Number(o[0] || 0), Number(o[1] || 0)];
                            }) : []
                        };
                    });
                }
            } catch (e) {
                items = [];
            }
        }
        parseFromJson();

        function syncJson() {
            const payload = items.map(function (it) {
                return {
                    id: Number(it.id),
                    quantity: Math.max(1, Number(it.quantity || 1)),
                    options: (it.options || []).map(function (o) {
                        return [Number(o[0] || 0), Number(o[1] || 0)];
                    })
                };
            });
            jsonEl.value = JSON.stringify(payload);
        }

        function addOrIncrementItem(itemObj) {
            const id = Number(itemObj.id);
            const existing = items.find(function (it) { return Number(it.id) === id; });
            if (existing) {
                existing.quantity = Math.max(1, Number(existing.quantity || 1)) + 1;
            } else {
                items.push({
                    id: id,
                    name: String(itemObj.name || ('Item #' + id)),
                    icon_id: Number(itemObj.icon_id || 0),
                    quantity: 1,
                    options: []
                });
            }
        }

        function buildOptSelect(selectedId) {
            const sel = document.createElement('select');
            sel.className = 'form-input js-opt-id';
            sel.style.cssText = 'flex: 1; min-width: 180px; padding: 4px 8px; font-size: 0.8rem;';
            sel.innerHTML = optHtml;
            sel.value = String(selectedId);
            return sel.outerHTML;
        }

        function updateDropdownStates() {
            const qtyMap = {};
            items.forEach(function (it) {
                qtyMap[Number(it.id)] = Number(it.quantity || 1);
            });
            resultsEl.querySelectorAll('.gc-search-item').forEach(function (btn) {
                const rid = Number(btn.getAttribute('data-id'));
                const q = qtyMap[rid] || 0;
                btn.classList.toggle('is-picked', q > 0);
                const badge = btn.querySelector('.js-pick-badge');
                if (badge) {
                    badge.className = 'js-pick-badge ' + (q > 0 ? 'gc-search-picked' : 'gc-search-add');
                    badge.innerHTML = q > 0 ? ('✓ &times;' + q) : '+';
                }
            });
        }

        function renderSearchDropdown() {
            if (!lastSearchRows.length) return;
            const qtyMap = {};
            items.forEach(function (it) {
                qtyMap[Number(it.id)] = Number(it.quantity || 1);
            });

            resultsEl.innerHTML = lastSearchRows.map(function (r) {
                const rid = Number(r.id);
                const selectedQty = qtyMap[rid] || 0;
                const badge = selectedQty > 0
                    ? '<span class="js-pick-badge gc-search-picked">✓ &times;' + selectedQty + '</span>'
                    : '<span class="js-pick-badge gc-search-add">+</span>';

                return '<button type="button" class="gc-search-item' + (selectedQty > 0 ? ' is-picked' : '') + '"'
                    + ' data-id="' + esc(r.id) + '" data-name="' + esc(r.name) + '" data-icon="' + esc(r.icon_id) + '">'
                    + '<div class="gc-icon-box"><img src="' + esc(iconUrl(r.icon_id)) + '" alt="#' + esc(r.id) + '"></div>'
                    + '<div class="gc-search-item__info">'
                    +   '<div class="gc-search-item__name"><strong>' + esc(r.name) + '</strong> <span class="text-muted tabular">(#' + esc(r.id) + ')</span></div>'
                    +   '<div class="text-muted" style="font-size: 0.74rem;">Icon #' + esc(r.icon_id) + '</div>'
                    + '</div>'
                    + badge
                    + '</button>';
            }).join('');
        }

        function render() {
            emptyHint.hidden = items.length > 0;
            listEl.innerHTML = items.map(function (it, idx) {
                const imgHtml = it.icon_id > 0
                    ? '<img src="' + esc(iconUrl(it.icon_id)) + '" alt="#' + esc(it.id) + '">'
                    : '<span class="text-muted" style="font-size:0.7rem;">#' + esc(it.id) + '</span>';

                const optsRows = (it.options || []).map(function (opt, oIdx) {
                    return '<div class="gc-opt-row" data-opt-idx="' + oIdx + '">'
                        + buildOptSelect(opt[0])
                        + '<input type="number" class="form-input js-opt-param" value="' + esc(opt[1]) + '" placeholder="Chỉ số" style="width: 90px; padding: 4px 8px; font-size: 0.8rem;">'
                        + '<button type="button" class="btn btn--danger js-del-opt" style="padding: 4px 8px; font-size: 0.76rem;">Xóa</button>'
                        + '</div>';
                }).join('');

                return '<div class="gc-reward-card" data-idx="' + idx + '">'
                    + '<div class="gc-reward-head">'
                    +   '<div class="gc-reward-info">'
                    +     '<div class="gc-icon-box">' + imgHtml + '</div>'
                    +     '<div>'
                    +       '<div><strong>' + esc(it.name) + '</strong> <span class="text-muted tabular">(#' + esc(it.id) + ')</span></div>'
                    +       '<div class="text-muted" style="font-size: 0.76rem;">Icon #' + esc(it.icon_id) + '</div>'
                    +     '</div>'
                    +   '</div>'
                    +   '<div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">'
                    +     '<label class="text-muted" style="font-size: 0.78rem;">SL:</label>'
                    +     '<input type="number" min="1" class="form-input js-qty" value="' + esc(it.quantity) + '" style="width: 78px; padding: 4px 8px; font-size: 0.82rem;">'
                    +     '<button type="button" class="btn btn--ghost js-load-def-opt" style="padding: 4px 8px; font-size: 0.76rem;" title="Nạp option mặc định từ item_template_option">Option mặc định</button>'
                    +     '<button type="button" class="btn btn--ghost js-add-opt" style="padding: 4px 8px; font-size: 0.76rem;">+ Option</button>'
                    +     '<button type="button" class="btn btn--danger js-del-item" style="padding: 4px 8px; font-size: 0.76rem;">Xóa</button>'
                    +   '</div>'
                    + '</div>'
                    + (optsRows ? '<div class="gc-reward-opts">' + optsRows + '</div>' : '')
                    + '</div>';
            }).join('');

            listEl.querySelectorAll('.gc-reward-card').forEach(function (card) {
                const idx = Number(card.getAttribute('data-idx'));
                card.querySelectorAll('.gc-opt-row').forEach(function (row) {
                    const oIdx = Number(row.getAttribute('data-opt-idx'));
                    const sel  = row.querySelector('.js-opt-id');
                    if (sel && items[idx] && items[idx].options[oIdx]) {
                        sel.value = String(items[idx].options[oIdx][0]);
                    }
                });
            });

            if (!resultsEl.hidden) {
                updateDropdownStates();
            }
            syncJson();
        }

        listEl.addEventListener('input', function (e) {
            const card = e.target.closest('.gc-reward-card');
            if (!card) return;
            const idx = Number(card.getAttribute('data-idx'));
            if (e.target.classList.contains('js-qty')) {
                items[idx].quantity = Math.max(1, Number(e.target.value || 1));
                syncJson();
                if (!resultsEl.hidden) {
                    updateDropdownStates();
                }
            } else if (e.target.classList.contains('js-opt-param')) {
                const row = e.target.closest('.gc-opt-row');
                const oIdx = Number(row.getAttribute('data-opt-idx'));
                items[idx].options[oIdx][1] = Number(e.target.value || 0);
                syncJson();
            }
        });

        listEl.addEventListener('change', function (e) {
            if (!e.target.classList.contains('js-opt-id')) return;
            const card = e.target.closest('.gc-reward-card');
            const row  = e.target.closest('.gc-opt-row');
            if (!card || !row) return;
            const idx  = Number(card.getAttribute('data-idx'));
            const oIdx = Number(row.getAttribute('data-opt-idx'));
            items[idx].options[oIdx][0] = Number(e.target.value || 0);
            syncJson();
        });

        listEl.addEventListener('click', async function (e) {
            const card = e.target.closest('.gc-reward-card');
            if (!card) return;
            const idx = Number(card.getAttribute('data-idx'));

            if (e.target.classList.contains('js-del-item')) {
                items.splice(idx, 1);
                render();
            } else if (e.target.classList.contains('js-add-opt')) {
                const firstOpt = Number((optHtml.match(/value="(\d+)"/) || [0, 30])[1]);
                items[idx].options.push([firstOpt, 0]);
                render();
            } else if (e.target.classList.contains('js-del-opt')) {
                const row  = e.target.closest('.gc-opt-row');
                const oIdx = Number(row.getAttribute('data-opt-idx'));
                items[idx].options.splice(oIdx, 1);
                render();
            } else if (e.target.classList.contains('js-load-def-opt')) {
                try {
                    const res  = await fetch(detailBase + items[idx].id + '/json', { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (Array.isArray(data.options) && data.options.length > 0) {
                        items[idx].options = data.options.map(function (o) {
                            return [Number(o.option_id || 0), Number(o.param || 0)];
                        });
                        render();
                    } else {
                        notify('Vật phẩm #' + items[idx].id + ' chưa có option mặc định.');
                    }
                } catch (err) {
                    notify('Không tải được option mặc định.');
                }
            }
        });

        let timer = null;
        searchEl.addEventListener('input', function () {
            clearTimeout(timer);
            const q = searchEl.value.trim();
            if (!q) {
                lastSearchRows = [];
                resultsEl.hidden = true;
                resultsEl.innerHTML = '';
                return;
            }
            timer = setTimeout(async function () {
                try {
                    const res  = await fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    const rows = Array.isArray(data.items) ? data.items : [];
                    lastSearchRows = rows;
                    if (!rows.length) {
                        resultsEl.innerHTML = '<div class="text-muted gc-search-empty">Không tìm thấy vật phẩm phù hợp.</div>';
                        resultsEl.hidden = false;
                        return;
                    }
                    rows.forEach(function (r) { itemMetaMap[Number(r.id)] = r; });
                    renderSearchDropdown();
                    resultsEl.hidden = false;
                } catch (err) {
                    resultsEl.hidden = true;
                }
            }, 220);
        });

        searchEl.addEventListener('focus', function () {
            if (searchEl.value.trim() && lastSearchRows.length) {
                updateDropdownStates();
                resultsEl.hidden = false;
            }
        });

        searchEl.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                resultsEl.hidden = true;
                searchEl.blur();
            }
        });

        resultsEl.addEventListener('click', function (e) {
            e.stopPropagation();
            const btn = e.target.closest('.gc-search-item');
            if (!btn) return;
            addOrIncrementItem({
                id: Number(btn.getAttribute('data-id')),
                name: btn.getAttribute('data-name') || '',
                icon_id: Number(btn.getAttribute('data-icon') || 0)
            });
            render();
        });

        document.addEventListener('click', function (e) {
            if (e.target instanceof Element && !e.target.closest('.gc-search-wrap')) {
                resultsEl.hidden = true;
            }
        });

        toggleBtn.addEventListener('click', function () {
            if (!jsonEl.hidden) {
                parseFromJson();
                render();
            }
            jsonEl.hidden = !jsonEl.hidden;
            toggleBtn.textContent = jsonEl.hidden ? 'Xem / Sửa JSON' : 'Ẩn JSON';
        });

        form.addEventListener('submit', function (e) {
            if (jsonEl.hidden) {
                syncJson();
            }
            if (!items.length && jsonEl.hidden) {
                e.preventDefault();
                notify('Vui lòng thêm ít nhất 1 vật phẩm phần thưởng.');
            }
        });

        render();
    }

    document.querySelectorAll('.js-gc-form').forEach(initGiftcodeForm);

    // === Chỉ cho phép chữ thường a-z và số 0-9 ở ô Mã Giftcode & Tiền tố ===
    ['gc-code', 'gc-prefix'].forEach((id) => {
        const inp = document.getElementById(id);
        if (!inp) return;
        inp.addEventListener('input', () => {
            const cleaned = inp.value
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .replace(/Đ/g, 'd')
                .toLowerCase()
                .replace(/[^a-z0-9]/g, '');
            if (inp.value !== cleaned) {
                inp.value = cleaned;
            }
        });
    });

    // === Mode switcher (1 code vs Batch 1-use codes) + Nhớ tab khi reload ===
    const createForm = document.querySelector('.js-gc-create-form');
    const modeBtns = document.querySelectorAll('.js-gc-mode-btn');

    if (createForm && modeBtns.length) {
        const singleEls = createForm.querySelectorAll('.js-single-only');
        const batchEls = createForm.querySelectorAll('.js-batch-only');
        const submitBtn = createForm.querySelector('.js-gc-submit-btn');

        const setMode = (mode, persist = true) => {
            const isBatch = mode === 'batch';
            createForm.action = isBatch
                ? (createForm.dataset.batchAction || '/admin/giftcodes/batch')
                : (createForm.dataset.singleAction || '/admin/giftcodes');

            modeBtns.forEach((b) => b.classList.toggle('is-active', b.dataset.mode === mode));
            singleEls.forEach((el) => {
                el.hidden = isBatch;
                el.querySelectorAll('input, select').forEach((inp) => { inp.disabled = isBatch; });
            });
            batchEls.forEach((el) => {
                el.hidden = !isBatch;
                el.querySelectorAll('input, select').forEach((inp) => { inp.disabled = !isBatch; });
            });
            if (submitBtn) {
                submitBtn.textContent = isBatch ? 'Tạo lô Giftcode 1 lần' : 'Tạo Giftcode';
            }
            if (persist) {
                try {
                    localStorage.setItem(MODE_STORAGE_KEY, isBatch ? 'batch' : 'single');
                } catch (err) {
                    console.warn('[admin-giftcodes] Không lưu được mode vào localStorage:', err);
                }
            }
        };

        modeBtns.forEach((btn) => {
            btn.addEventListener('click', () => setMode(btn.dataset.mode || 'single', true));
        });

        let savedMode = 'single';
        try {
            savedMode = localStorage.getItem(MODE_STORAGE_KEY) || 'single';
        } catch (err) {
            console.warn('[admin-giftcodes] Không đọc được mode từ localStorage:', err);
        }
        if (document.getElementById('gc-batch-output')) {
            savedMode = 'batch';
        }
        setMode(savedMode === 'batch' ? 'batch' : 'single', false);
    }

    // Copy nhanh 1 mã ở danh sách Admin
    document.addEventListener('click', (e) => {
        const btn = e.target instanceof Element ? e.target.closest('.js-copy-single') : null;
        if (!btn) return;
        const code = btn.getAttribute('data-code') || '';
        if (!code) return;
        const done = () => {
            const orig = btn.textContent;
            btn.textContent = 'Đã copy ✓';
            setTimeout(() => { btn.textContent = orig; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done);
        } else {
            const ta = document.createElement('textarea');
            ta.value = code;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
            done();
        }
    });

    const batchOut = document.getElementById('gc-batch-output');
    const copyBatchBtn = document.querySelector('.js-copy-batch');
    const dlBatchBtn = document.querySelector('.js-download-batch');
    if (batchOut && copyBatchBtn) {
        copyBatchBtn.addEventListener('click', () => {
            const text = batchOut.value || '';
            if (!text) return;
            const done = () => {
                const orig = copyBatchBtn.textContent;
                copyBatchBtn.textContent = 'Đã sao chép ✓';
                setTimeout(() => { copyBatchBtn.textContent = orig; }, 2000);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                batchOut.select();
                document.execCommand('copy');
                done();
            }
        });
    }
    if (batchOut && dlBatchBtn) {
        dlBatchBtn.addEventListener('click', () => {
            const text = batchOut.value || '';
            if (!text) return;
            const blob = new Blob([text + '\n'], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'giftcodes-' + new Date().toISOString().slice(0, 10) + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });
    }
})();