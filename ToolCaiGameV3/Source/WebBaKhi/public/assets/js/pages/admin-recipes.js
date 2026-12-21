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

    function toAscii(str) {
        return String(str ?? '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .trim();
    }

    function initTagPicker(rootId, fieldName, options, initialIds) {
        const root = document.getElementById(rootId);
        if (!root) return;
        const chipsEl = root.querySelector('.js-tp-chips');
        const inputEl = root.querySelector('.js-tp-search');
        const dropEl = root.querySelector('.js-tp-dropdown');
        const inputsEl = root.querySelector('.js-tp-inputs');
        if (!chipsEl || !inputEl || !dropEl || !inputsEl) return;

        const byId = new Map();
        const indexed = (Array.isArray(options) ? options : []).map(function (o) {
            const id = Number(o.id);
            const name = String(o.name ?? '');
            const rec = { id: id, name: name, search: toAscii(id + ' ' + name) };
            byId.set(id, rec);
            return rec;
        });

        let selected = [];
        (Array.isArray(initialIds) ? initialIds : []).forEach(function (v) {
            const id = Number(v);
            if (!Number.isNaN(id) && selected.indexOf(id) === -1) {
                selected.push(id);
            }
        });

        function renderChips() {
            if (selected.length === 0) {
                chipsEl.innerHTML = '<span class="u-muted u-text-xs">Chưa chọn mục nào</span>';
            } else {
                chipsEl.innerHTML = selected.map(function (id) {
                    const rec = byId.get(id);
                    const label = rec ? ('#' + id + ' — ' + rec.name) : ('#' + id);
                    return '<span class="badge" style="display:inline-flex;align-items:center;gap:6px;padding:4px 8px;background:rgba(234,88,12,0.18);border:1px solid rgba(234,88,12,0.45);color:var(--text);">'
                        + esc(label)
                        + '<button type="button" class="js-tp-remove" data-id="' + esc(id) + '" aria-label="Xóa" style="background:transparent;border:0;color:var(--text);cursor:pointer;padding:0 2px;font-size:0.95rem;line-height:1;">&times;</button>'
                        + '</span>';
                }).join('');
            }
            inputsEl.innerHTML = selected.map(function (id) {
                return '<input type="hidden" name="' + esc(fieldName) + '" value="' + esc(id) + '">';
            }).join('');
        }

        function renderDropdown() {
            const q = toAscii(inputEl.value);
            const matches = indexed.filter(function (rec) {
                if (selected.indexOf(rec.id) !== -1) return false;
                return q === '' || rec.search.indexOf(q) !== -1;
            }).slice(0, 15);

            if (matches.length === 0) {
                dropEl.innerHTML = '<div style="padding:8px 10px;" class="u-muted u-text-sm">Không còn kết quả phù hợp.</div>';
            } else {
                dropEl.innerHTML = matches.map(function (rec) {
                    return '<button type="button" class="js-tp-pick" data-id="' + esc(rec.id) + '" style="display:block;width:100%;text-align:left;padding:7px 10px;background:transparent;border:0;border-bottom:1px solid var(--border);color:var(--text);cursor:pointer;">'
                        + '<strong>#' + esc(rec.id) + '</strong> — ' + esc(rec.name)
                        + '</button>';
                }).join('');
            }
            dropEl.hidden = false;
        }

        inputEl.addEventListener('focus', renderDropdown);
        inputEl.addEventListener('input', renderDropdown);

        inputEl.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                dropEl.hidden = true;
                inputEl.blur();
            }
        });

        dropEl.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.js-tp-pick') : null;
            if (!btn) return;
            const id = Number(btn.getAttribute('data-id'));
            if (!Number.isNaN(id) && selected.indexOf(id) === -1) {
                selected.push(id);
                renderChips();
            }
            inputEl.value = '';
            renderDropdown();
            inputEl.focus();
        });

        chipsEl.addEventListener('click', function (e) {
            const btn = e.target instanceof Element ? e.target.closest('.js-tp-remove') : null;
            if (!btn) return;
            const id = Number(btn.getAttribute('data-id'));
            selected = selected.filter(function (x) { return x !== id; });
            renderChips();
        });

        document.addEventListener('click', function (e) {
            if (!dropEl.hidden && e.target instanceof Node && !root.contains(e.target)) {
                dropEl.hidden = true;
            }
        });

        renderChips();
    }

    initTagPicker('r-npc-picker', 'npc_ids[]', cfg.npcOptions, cfg.selectedNpcIds);
    initTagPicker('r-map-picker', 'map_ids[]', cfg.mapOptions, cfg.selectedMapIds);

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
            fail_penalty: { keep_base_item: true, downgrade_to: '', note: '' },
            extra_raw: '',
        };
    }

    function ensureResultShape(r) {
        if (!Array.isArray(r.options)) r.options = [];
        if (!r.random_options || typeof r.random_options !== 'object') {
            r.random_options = { roll_count: 1, pool: [] };
        }
        if (!Array.isArray(r.random_options.pool)) {
            r.random_options.pool = [];
        }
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
            const fp = t.fail_penalty && typeof t.fail_penalty === 'object' ? t.fail_penalty : { keep_base_item: true, downgrade_to: '', note: '' };

            const matsHtml = mats.map(function (m, mi) {
                if (m.group || m.tag) {
                    const grp = m.group || m.tag || '';
                    return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-mi="' + mi + '">'
                        + '<span class="badge">Nhóm</span>'
                        + '<input class="form-input" type="text" data-mf="group" value="' + esc(grp) + '" style="width:120px;" placeholder="huy_diet">'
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
                ensureResultShape(r);
                const rname = r.label || itemNames[String(r.item_id)] || '';
                const fixedHtml = r.options.map(function (op, fi) {
                    const mode = op.mode === 'fixed_range' ? 'fixed_range' : 'fixed';
                    return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-fi="' + fi + '">'
                        + '<select class="form-input" data-fof="id" style="flex:1;min-width:170px;">' + renderOptionSelect(op.id) + '</select>'
                        + '<select class="form-input" data-fof="mode" style="width:120px;">'
                        + '<option value="fixed"' + (mode === 'fixed' ? ' selected' : '') + '>Cố định</option>'
                        + '<option value="fixed_range"' + (mode === 'fixed_range' ? ' selected' : '') + '>Khoảng</option>'
                        + '</select>'
                        + (mode === 'fixed_range'
                            ? '<input class="form-input tabular" type="number" data-fof="min" value="' + esc(op.min ?? 0) + '" style="width:72px;" placeholder="Min">'
                              + '<input class="form-input tabular" type="number" data-fof="max" value="' + esc(op.max ?? 0) + '" style="width:72px;" placeholder="Max">'
                            : '<input class="form-input tabular" type="number" data-fof="value" value="' + esc(op.value ?? op.min ?? 0) + '" style="width:90px;" placeholder="Giá trị">')
                        + '<button type="button" class="btn btn--danger btn--xs js-del-fopt">&times;</button>'
                        + '</div>';
                }).join('');

                const poolHtml = r.random_options.pool.map(function (op, pi) {
                    return '<div class="u-flex u-gap-xs u-items-center u-flex-wrap" data-pi="' + pi + '">'
                        + '<select class="form-input" data-pof="id" style="flex:1;min-width:170px;">' + renderOptionSelect(op.id) + '</select>'
                        + '<input class="form-input tabular" type="number" data-pof="min" value="' + esc(op.min ?? 0) + '" style="width:68px;" placeholder="Min" title="Min">'
                        + '<input class="form-input tabular" type="number" data-pof="max" value="' + esc(op.max ?? 0) + '" style="width:68px;" placeholder="Max" title="Max">'
                        + '<input class="form-input tabular" type="number" min="1" data-pof="weight" value="' + esc(op.weight ?? 1) + '" style="width:68px;" placeholder="Trọng số" title="Weight">'
                        + '<button type="button" class="btn btn--danger btn--xs js-del-popt">&times;</button>'
                        + '</div>';
                }).join('');

                return '<div data-ri="' + ri + '" style="padding:10px;border:1px solid var(--border);border-radius:10px;background:var(--surface);display:flex;flex-direction:column;gap:8px;">'
                    + '<div class="u-flex u-gap-xs u-items-center u-flex-wrap">'
                    + '<input class="form-input tabular" type="number" min="0" data-rf="item_id" value="' + esc(r.item_id ?? 0) + '" style="width:86px;" title="Item ID">'
                    + '<input class="form-input" type="text" data-rf="label" value="' + esc(rname) + '" style="flex:1;min-width:150px;" placeholder="Nhãn thành phẩm">'
                    + '<input class="form-input tabular" type="number" min="1" data-rf="qty" value="' + esc(r.qty ?? 1) + '" style="width:68px;" title="SL">'
                    + '<input class="form-input tabular" type="number" min="0" max="100" step="0.01" data-rf="rate" value="' + esc(r.rate ?? 100) + '" style="width:84px;" title="Tỷ lệ %">'
                    + '<button type="button" class="btn btn--danger btn--xs js-del-res">&times;</button>'
                    + '</div>'
                    + '<div style="padding-left:10px;border-left:2px solid rgba(34,197,94,0.45);display:flex;flex-direction:column;gap:5px;">'
                    + '<div class="u-flex u-justify-between u-items-center u-gap-xs">'
                    + '<small class="u-muted">Chỉ số cố định / khoảng cố định</small>'
                    + '<button type="button" class="btn btn--ghost btn--xs js-add-fopt">+ Chỉ số cố định</button>'
                    + '</div>'
                    + fixedHtml
                    + '</div>'
                    + '<div style="padding-left:10px;border-left:2px solid rgba(59,130,246,0.45);display:flex;flex-direction:column;gap:5px;">'
                    + '<div class="u-flex u-justify-between u-items-center u-gap-xs u-flex-wrap">'
                    + '<small class="u-muted">Chỉ số ngẫu nhiên (random_options) — roll_count:</small>'
                    + '<div class="u-flex u-gap-xs u-items-center">'
                    + '<input class="form-input tabular" type="number" min="1" data-rof="roll_count" value="' + esc(r.random_options.roll_count ?? 1) + '" style="width:62px;height:28px;">'
                    + '<button type="button" class="btn btn--ghost btn--xs js-add-popt">+ Option ngẫu nhiên</button>'
                    + '</div></div>'
                    + poolHtml
                    + '</div>'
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
                + '<label class="form-label" style="margin:0;">Thành phẩm và Chỉ số riêng từng món (results_json)</label>'
                + '<div class="u-flex u-gap-xs u-items-center" style="position:relative;">'
                + '<input class="form-input js-tier-item-search" data-target="res" type="text" placeholder="Tìm thành phẩm..." style="width:190px;height:32px;">'
                + '<div class="js-tier-item-results" hidden style="position:absolute;z-index:30;left:0;top:100%;width:240px;max-height:200px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;"></div>'
                + '</div></div>'
                + '<div class="u-flex" style="flex-direction:column;gap:8px;">' + resHtml + '</div>'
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
        } else if (el.closest('.js-add-fopt')) {
            const resRow = el.closest('[data-ri]');
            if (resRow) {
                const r = t.results[Number(resRow.getAttribute('data-ri'))];
                ensureResultShape(r);
                const firstId = optionTemplates[0] ? Number(optionTemplates[0].id) : 72;
                r.options.push({ id: firstId, value: 1, min: 1, max: 5, mode: 'fixed' });
                render();
            }
        } else if (el.closest('.js-del-fopt')) {
            const resRow = el.closest('[data-ri]');
            const fRow = el.closest('[data-fi]');
            if (resRow && fRow) {
                const r = t.results[Number(resRow.getAttribute('data-ri'))];
                ensureResultShape(r);
                r.options.splice(Number(fRow.getAttribute('data-fi')), 1);
                render();
            }
        } else if (el.closest('.js-add-popt')) {
            const resRow = el.closest('[data-ri]');
            if (resRow) {
                const r = t.results[Number(resRow.getAttribute('data-ri'))];
                ensureResultShape(r);
                const firstId = optionTemplates[0] ? Number(optionTemplates[0].id) : 77;
                r.random_options.pool.push({ id: firstId, min: 5, max: 15, weight: 1 });
                render();
            }
        } else if (el.closest('.js-del-popt')) {
            const resRow = el.closest('[data-ri]');
            const pRow = el.closest('[data-pi]');
            if (resRow && pRow) {
                const r = t.results[Number(resRow.getAttribute('data-ri'))];
                ensureResultShape(r);
                r.random_options.pool.splice(Number(pRow.getAttribute('data-pi')), 1);
                render();
            }
        } else if (el.closest('.js-pick-tier-item')) {
            const btn = el.closest('.js-pick-tier-item');
            const id = Number(btn.getAttribute('data-id'));
            const name = btn.getAttribute('data-name') || '';
            const kind = btn.getAttribute('data-target');
            itemNames[String(id)] = name;
            if (kind === 'res') {
                t.results = Array.isArray(t.results) ? t.results : [];
                t.results.push({ item_id: id, qty: 1, rate: 100, label: name, options: [], random_options: { roll_count: 1, pool: [] } });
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
            if (r) r[k] = k === 'label' ? el.value : Number(el.value || 0);
        } else if (el.hasAttribute('data-fof')) {
            const resRow = el.closest('[data-ri]');
            const fRow = el.closest('[data-fi]');
            if (!resRow || !fRow) return;
            const r = t.results[Number(resRow.getAttribute('data-ri'))];
            ensureResultShape(r);
            const op = r.options[Number(fRow.getAttribute('data-fi'))];
            const k = el.getAttribute('data-fof');
            if (op) {
                op[k] = k === 'mode' ? el.value : Number(el.value || 0);
                if (k === 'mode') {
                    render();
                    return;
                }
            }
        } else if (el.hasAttribute('data-rof')) {
            const resRow = el.closest('[data-ri]');
            if (!resRow) return;
            const r = t.results[Number(resRow.getAttribute('data-ri'))];
            ensureResultShape(r);
            r.random_options.roll_count = Math.max(1, Number(el.value || 1));
        } else if (el.hasAttribute('data-pof')) {
            const resRow = el.closest('[data-ri]');
            const pRow = el.closest('[data-pi]');
            if (!resRow || !pRow) return;
            const r = t.results[Number(resRow.getAttribute('data-ri'))];
            ensureResultShape(r);
            const op = r.random_options.pool[Number(pRow.getAttribute('data-pi'))];
            if (op) op[el.getAttribute('data-pof')] = Number(el.value || 0);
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
