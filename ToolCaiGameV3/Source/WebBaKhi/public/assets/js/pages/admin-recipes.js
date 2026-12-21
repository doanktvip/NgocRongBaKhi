(function () {
    'use strict';

    const form = document.getElementById('recipe-editor-form');
    const wrap = document.getElementById('recipe-tiers-wrap');
    const outJson = document.getElementById('recipe-tiers-json');
    const cfgEl = document.getElementById('recipe-builder-config');
    const addTierBtn = document.getElementById('btn-add-tier');
    const reqInput = document.getElementById('r-req');
    const reqError = document.getElementById('r-req-error');
    const tiersError = document.getElementById('recipe-tiers-error');

    if (!form || !wrap || !outJson) return;

    const searchUrl = form.getAttribute('data-search-url') || '/admin/items/search';
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};
    const optionTemplates = Array.isArray(cfg.optionTemplates) ? cfg.optionTemplates : [];
    const itemNames = (cfg.itemNames && typeof cfg.itemNames === 'object') ? cfg.itemNames : {};
    const esc = window.escapeHtml || function (v) { return String(v ?? ''); };

    let tiers = Array.isArray(cfg.tiers) && cfg.tiers.length > 0 ? cfg.tiers : [newTier(1)];

    function newTier(num) {
        return {
            tier: num,
            label: num === 1 ? 'Mặc định' : ('Bậc ' + num),
            gold_cost: 0,
            gem_cost: 0,
            ruby_cost: 0,
            success_rate: 100,
            materials: [],
            results: [],
            option_pool: { roll_count: 1, options: [] },
            fail_penalty: { keep_base_item: true, downgrade_to: '', note: '' },
            extra_raw: '',
        };
    }

    function syncOutput() {
        outJson.value = JSON.stringify(tiers);
    }

    function renderOptionSelect(selectedId) {
        return optionTemplates.map(function (op) {
            const sel = Number(op.id) === Number(selectedId) ? ' selected' : '';
            return '<option value="' + esc(op.id) + '"' + sel + '>#' + esc(op.id) + ' — ' + esc(op.name) + '</option>';
        }).join('');
    }

    function render() {
        wrap.innerHTML = tiers.map(function (t, ti) {
            const mats = Array.isArray(t.materials) ? t.materials : [];
            const results = Array.isArray(t.results) ? t.results : [];
            const opPool = t.option_pool && typeof t.option_pool === 'object' ? t.option_pool : { roll_count: 1, options: [] };
            const opList = Array.isArray(opPool.options) ? opPool.options : [];
            const fp = t.fail_penalty && typeof t.fail_penalty === 'object' ? t.fail_penalty : { keep_base_item: true, downgrade_to: '', note: '' };

            const matsHtml = mats.map(function (m, mi) {
                if (m.group) {
                    return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-mi="' + mi + '">'
                        + '<span class="badge">Nhóm</span>'
                        + '<input class="form-input" type="text" data-mf="group" value="' + esc(m.group) + '" style="width:120px;" placeholder="huy_diet">'
                        + '<input class="form-input" type="text" data-mf="label" value="' + esc(m.label || '') + '" style="min-width:150px;flex:1;" placeholder="Nhãn hiển thị">'
                        + '<input class="form-input tabular" type="number" min="0" data-mf="qty" value="' + esc(m.qty ?? 1) + '" style="width:82px;" title="SL cần">'
                        + '<input class="form-input tabular" type="number" min="0" data-mf="fail_qty" value="' + esc(m.fail_qty ?? 0) + '" style="width:82px;" title="Mất khi xịt">'
                        + '<button type="button" class="btn btn--danger btn--xs js-del-mat">&times;</button>'
                        + '</div>';
                }
                const iname = itemNames[String(m.item_id)] || m.note || '';
                return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-mi="' + mi + '">'
                    + '<input class="form-input tabular" type="number" min="0" data-mf="item_id" value="' + esc(m.item_id ?? 0) + '" style="width:86px;" title="Item ID">'
                    + '<input class="form-input" type="text" data-mf="note" value="' + esc(iname) + '" style="min-width:140px;flex:1;" placeholder="Ghi chú / Tên">'
                    + '<input class="form-input tabular" type="number" min="0" data-mf="qty" value="' + esc(m.qty ?? 1) + '" style="width:86px;" title="SL cần">'
                    + '<input class="form-input tabular" type="number" min="0" data-mf="fail_qty" value="' + esc(m.fail_qty ?? 0) + '" style="width:86px;" title="Mất khi xịt">'
                    + '<button type="button" class="btn btn--danger btn--xs js-del-mat">&times;</button>'
                    + '</div>';
            }).join('');

            const resHtml = results.map(function (r, ri) {
                const rname = itemNames[String(r.item_id)] || '';
                return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-ri="' + ri + '">'
                    + '<input class="form-input tabular" type="number" min="0" data-rf="item_id" value="' + esc(r.item_id ?? 0) + '" style="width:90px;" title="Item ID">'
                    + '<span class="u-muted u-text-sm" style="flex:1;min-width:120px;">' + esc(rname) + '</span>'
                    + '<input class="form-input tabular" type="number" min="1" data-rf="qty" value="' + esc(r.qty ?? 1) + '" style="width:72px;" title="SL">'
                    + '<input class="form-input tabular" type="number" min="0" max="100" step="0.01" data-rf="rate" value="' + esc(r.rate ?? 100) + '" style="width:86px;" title="Tỷ lệ %">'
                    + '<button type="button" class="btn btn--danger btn--xs js-del-res">&times;</button>'
                    + '</div>';
            }).join('');

            const optHtml = opList.map(function (op, oi) {
                return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-oi="' + oi + '">'
                    + '<select class="form-input" data-of="id" style="flex:1;min-width:180px;">' + renderOptionSelect(op.id) + '</select>'
                    + '<input class="form-input tabular" type="number" data-of="min" value="' + esc(op.min ?? 0) + '" style="width:80px;" placeholder="Min">'
                    + '<input class="form-input tabular" type="number" data-of="max" value="' + esc(op.max ?? 0) + '" style="width:80px;" placeholder="Max">'
                    + '<button type="button" class="btn btn--danger btn--xs js-del-opt">&times;</button>'
                    + '</div>';
            }).join('');

            return '<div class="recipe-tier-card" data-ti="' + ti + '" style="padding:14px;border:1px solid var(--border-strong);border-radius:12px;background:var(--bg);">'
                + '<div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-sm">'
                + '<strong>Bậc #' + esc(t.tier) + ' — ' + esc(t.label || '') + '</strong>'
                + (tiers.length > 1 ? '<button type="button" class="btn btn--danger btn--xs js-del-tier">Xóa bậc</button>' : '')
                + '</div>'
                + '<div class="grid grid--3" style="gap:8px;">'
                + '<div><label class="form-label">Số bậc</label><input class="form-input tabular" type="number" min="1" data-tf="tier" value="' + esc(t.tier) + '"></div>'
                + '<div><label class="form-label">Nhãn bậc</label><input class="form-input" type="text" data-tf="label" value="' + esc(t.label || '') + '"></div>'
                + '<div><label class="form-label">Tỷ lệ (%)</label><input class="form-input tabular" type="number" min="0" max="100" step="0.01" data-tf="success_rate" value="' + esc(t.success_rate ?? 100) + '"></div>'
                + '<div><label class="form-label">Vàng</label><input class="form-input tabular" type="number" min="0" data-tf="gold_cost" value="' + esc(t.gold_cost ?? 0) + '"></div>'
                + '<div><label class="form-label">Ngọc xanh</label><input class="form-input tabular" type="number" min="0" data-tf="gem_cost" value="' + esc(t.gem_cost ?? 0) + '"></div>'
                + '<div><label class="form-label">Hồng ngọc</label><input class="form-input tabular" type="number" min="0" data-tf="ruby_cost" value="' + esc(t.ruby_cost ?? 0) + '"></div>'
                + '</div>'
                + '<div class="u-mt-sm">'
                + '<div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-xs u-flex-wrap">'
                + '<label class="form-label" style="margin:0;">Nguyên liệu (Item ID hoặc Nhóm)</label>'
                + '<div class="u-flex u-gap-xs u-items-center" style="position:relative;">'
                + '<input class="form-input js-tier-item-search" data-target="mat" type="text" placeholder="Tìm item..." style="width:170px;height:32px;">'
                + '<div class="js-tier-item-results" hidden style="position:absolute;z-index:30;left:0;top:100%;width:240px;max-height:200px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;"></div>'
                + '<button type="button" class="btn btn--ghost btn--xs js-add-group-mat">+ Nhóm</button>'
                + '</div></div>'
                + '<div class="u-flex" style="flex-direction:column;gap:6px;">' + matsHtml + '</div>'
                + '</div>'
                + '<div class="u-mt-sm">'
                + '<div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-xs u-flex-wrap">'
                + '<label class="form-label" style="margin:0;">Thành phẩm (Results)</label>'
                + '<div class="u-flex u-gap-xs u-items-center" style="position:relative;">'
                + '<input class="form-input js-tier-item-search" data-target="res" type="text" placeholder="Tìm thành phẩm..." style="width:190px;height:32px;">'
                + '<div class="js-tier-item-results" hidden style="position:absolute;z-index:30;left:0;top:100%;width:240px;max-height:200px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;"></div>'
                + '</div></div>'
                + '<div class="u-flex" style="flex-direction:column;gap:6px;">' + resHtml + '</div>'
                + '</div>'
                + '<div class="u-mt-sm">'
                + '<div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-xs u-flex-wrap">'
                + '<label class="form-label" style="margin:0;">Chỉ số ngẫu nhiên (option_pool) — Roll count:</label>'
                + '<div class="u-flex u-gap-xs u-items-center">'
                + '<input class="form-input tabular" type="number" min="1" data-opf="roll_count" value="' + esc(opPool.roll_count ?? 1) + '" style="width:70px;height:30px;">'
                + '<button type="button" class="btn btn--ghost btn--xs js-add-opt">+ Option</button>'
                + '</div></div>'
                + '<div class="u-flex" style="flex-direction:column;gap:6px;">' + optHtml + '</div>'
                + '</div>'
                + '<div class="grid grid--2 u-mt-sm" style="gap:8px;">'
                + '<div><label class="form-label">Ghi chú thất bại (fail_penalty)</label><input class="form-input" type="text" data-fpf="note" value="' + esc(fp.note || '') + '" placeholder="VD: Trừ 99 Mảnh vỡ khi thất bại">'
                + '<div class="u-flex u-gap-sm u-items-center u-mt-xs">'
                + '<label class="u-text-xs"><input type="checkbox" data-fpf="keep_base_item"' + (fp.keep_base_item !== false ? ' checked' : '') + '> Giữ vật phẩm gốc</label>'
                + '<input class="form-input tabular" type="number" data-fpf="downgrade_to" value="' + esc(fp.downgrade_to ?? '') + '" placeholder="Tụt về cấp..." style="width:120px;height:30px;">'
                + '</div></div>'
                + '<div><label class="form-label">extra_json (dự phòng)</label><textarea class="form-input" rows="2" data-tf="extra_raw" placeholder=\'{"param_min":5}\'>' + esc(t.extra_raw || '') + '</textarea></div>'
                + '</div>'
                + '</div>';
        }).join('');
        syncOutput();
    }

    function validateAllJson() {
        let ok = true;
        if (reqInput && reqError) {
            const raw = reqInput.value.trim();
            if (raw === '') {
                reqError.hidden = true;
                reqError.textContent = '';
            } else {
                try {
                    const p = JSON.parse(raw);
                    if (p === null || typeof p !== 'object') throw new Error('phải là object/array');
                    reqError.hidden = true;
                    reqError.textContent = '';
                } catch (err) {
                    reqError.textContent = 'requirements_json không hợp lệ: ' + (err instanceof Error ? err.message : 'cú pháp sai');
                    reqError.hidden = false;
                    ok = false;
                }
            }
        }
        if (tiersError) {
            let msg = '';
            tiers.forEach(function (t) {
                const raw = String(t.extra_raw || '').trim();
                if (raw !== '') {
                    try {
                        const p = JSON.parse(raw);
                        if (p === null || typeof p !== 'object') throw new Error('phải là object/array');
                    } catch (err) {
                        msg = 'Bậc #' + t.tier + ' có extra_json sai cú pháp: ' + (err instanceof Error ? err.message : 'JSON lỗi');
                    }
                }
            });
            tiersError.textContent = msg;
            tiersError.hidden = msg === '';
            if (msg !== '') ok = false;
        }
        return ok;
    }

    addTierBtn?.addEventListener('click', function () {
        const nextNum = tiers.reduce(function (m, t) { return Math.max(m, Number(t.tier || 0)); }, 0) + 1;
        tiers.push(newTier(nextNum));
        render();
    });

    wrap.addEventListener('click', function (e) {
        const el = e.target instanceof Element ? e.target : null;
        if (!el) return;
        const card = el.closest('[data-ti]');
        if (!card) return;
        const ti = Number(card.getAttribute('data-ti'));
        const t = tiers[ti];
        if (!t) return;

        if (el.closest('.js-del-tier')) {
            tiers.splice(ti, 1);
            render();
        } else if (el.closest('.js-add-group-mat')) {
            t.materials = Array.isArray(t.materials) ? t.materials : [];
            t.materials.push({ group: 'huy_diet', label: 'Trang bị Hủy Diệt', qty: 1, fail_qty: 0, note: '' });
            render();
        } else if (el.closest('.js-del-mat')) {
            const row = el.closest('[data-mi]');
            if (row) { t.materials.splice(Number(row.getAttribute('data-mi')), 1); render(); }
        } else if (el.closest('.js-del-res')) {
            const row = el.closest('[data-ri]');
            if (row) { t.results.splice(Number(row.getAttribute('data-ri')), 1); render(); }
        } else if (el.closest('.js-add-opt')) {
            t.option_pool = t.option_pool || { roll_count: 1, options: [] };
            t.option_pool.options = Array.isArray(t.option_pool.options) ? t.option_pool.options : [];
            const firstId = optionTemplates[0] ? Number(optionTemplates[0].id) : 77;
            t.option_pool.options.push({ id: firstId, min: 5, max: 15 });
            render();
        } else if (el.closest('.js-del-opt')) {
            const row = el.closest('[data-oi]');
            if (row) { t.option_pool.options.splice(Number(row.getAttribute('data-oi')), 1); render(); }
        } else if (el.closest('.js-pick-tier-item')) {
            const btn = el.closest('.js-pick-tier-item');
            const id = Number(btn.getAttribute('data-id'));
            const name = btn.getAttribute('data-name') || '';
            const kind = btn.getAttribute('data-target');
            itemNames[String(id)] = name;
            if (kind === 'res') {
                t.results = Array.isArray(t.results) ? t.results : [];
                t.results.push({ item_id: id, qty: 1, rate: 100 });
            } else {
                t.materials = Array.isArray(t.materials) ? t.materials : [];
                t.materials.push({ item_id: id, qty: 1, fail_qty: 0, note: name });
            }
            render();
        }
    });

    function handleFieldEvent(e) {
        const el = e.target;
        if (!(el instanceof Element)) return;
        const card = el.closest('[data-ti]');
        if (!card) return;
        const ti = Number(card.getAttribute('data-ti'));
        const t = tiers[ti];
        if (!t) return;

        if (el.hasAttribute('data-tf')) {
            const k = el.getAttribute('data-tf');
            t[k] = (k === 'label' || k === 'extra_raw') ? el.value : Number(el.value || 0);
        } else if (el.hasAttribute('data-mf')) {
            const row = el.closest('[data-mi]');
            if (!row) return;
            const m = t.materials[Number(row.getAttribute('data-mi'))];
            const k = el.getAttribute('data-mf');
            if (m) m[k] = (k === 'group' || k === 'label' || k === 'note') ? el.value : Number(el.value || 0);
        } else if (el.hasAttribute('data-rf')) {
            const row = el.closest('[data-ri]');
            if (!row) return;
            const r = t.results[Number(row.getAttribute('data-ri'))];
            const k = el.getAttribute('data-rf');
            if (r) r[k] = Number(el.value || 0);
        } else if (el.hasAttribute('data-opf')) {
            t.option_pool = t.option_pool || { roll_count: 1, options: [] };
            t.option_pool.roll_count = Math.max(1, Number(el.value || 1));
        } else if (el.hasAttribute('data-of')) {
            const row = el.closest('[data-oi]');
            if (!row) return;
            const op = t.option_pool.options[Number(row.getAttribute('data-oi'))];
            if (op) op[el.getAttribute('data-of')] = Number(el.value || 0);
        } else if (el.hasAttribute('data-fpf')) {
            t.fail_penalty = t.fail_penalty || { keep_base_item: true, downgrade_to: '', note: '' };
            const k = el.getAttribute('data-fpf');
            if (k === 'keep_base_item') {
                t.fail_penalty.keep_base_item = el.checked;
            } else if (k === 'downgrade_to') {
                t.fail_penalty.downgrade_to = el.value === '' ? null : Number(el.value);
            } else {
                t.fail_penalty[k] = el.value;
            }
        }
        syncOutput();
    }

    wrap.addEventListener('input', handleFieldEvent);
    wrap.addEventListener('change', handleFieldEvent);

    let searchTimer = null;
    wrap.addEventListener('input', function (e) {
        const el = e.target;
        if (!(el instanceof HTMLInputElement) || !el.classList.contains('js-tier-item-search')) return;
        const box = el.parentElement ? el.parentElement.querySelector('.js-tier-item-results') : null;
        if (!box) return;
        const q = el.value.trim();
        const kind = el.getAttribute('data-target') || 'mat';
        clearTimeout(searchTimer);
        if (q.length < 1) {
            box.hidden = true;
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
                    box.innerHTML = '<div style="padding:8px 10px;" class="u-muted">Không tìm thấy vật phẩm.</div>';
                    box.hidden = false;
                    return;
                }
                box.innerHTML = list.slice(0, 12).map(function (it) {
                    const name = it.name || it.NAME || '';
                    return '<button type="button" class="js-pick-tier-item" data-target="' + esc(kind) + '" data-id="' + esc(it.id) + '" data-name="' + esc(name) + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                        + '<strong>#' + esc(it.id) + '</strong> ' + esc(name)
                        + '</button>';
                }).join('');
                box.hidden = false;
            } catch (_) {
                box.hidden = true;
            }
        }, 220);
    });

    form.addEventListener('submit', function (e) {
        syncOutput();
        if (!validateAllJson()) {
            e.preventDefault();
        }
    });

    render();
})();
