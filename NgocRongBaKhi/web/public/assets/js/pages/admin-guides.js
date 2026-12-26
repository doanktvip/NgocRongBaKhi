(function () {
    'use strict';

    const form = document.getElementById('guide-editor-form');
    const wrap = document.getElementById('guide-blocks-wrap');
    const out = document.getElementById('guide-sections-json');
    const cfgEl = document.getElementById('guide-builder-config');
    if (!form || !wrap || !out) return;

    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};
    const recipes = Array.isArray(cfg.recipes) ? cfg.recipes : [];
    const esc = window.escapeHtml || function (v) { return String(v ?? ''); };

    let blocks = Array.isArray(cfg.sections) ? cfg.sections : [];

    const TYPE_LABELS = {
        recipe_ref: 'Công thức game (recipe_ref)',
        steps: 'Các bước (steps)',
        callout: 'Lưu ý (callout)',
        materials: 'Nguyên liệu tự do (materials)',
        costs: 'Chi phí tự do (costs)',
        table: 'Bảng (table)',
        boss_ref: 'Tham chiếu Boss (boss_ref)',
        map_drop_ref: 'Drop theo Map (map_drop_ref)',
        shop_ref: 'Cửa hàng (shop_ref)',
        richtext: 'Văn bản HTML (richtext)',
    };

    function syncOutput() {
        out.value = JSON.stringify(blocks);
    }

    function defaultBlock(type) {
        switch (type) {
            case 'recipe_ref': return { type: 'recipe_ref', title: '', recipe_code: recipes[0] ? recipes[0].code : '' };
            case 'steps': return { type: 'steps', title: '', items: ['Bước 1'] };
            case 'callout': return { type: 'callout', tone: 'info', title: 'Lưu ý', text: '' };
            case 'materials': return { type: 'materials', title: 'Nguyên liệu', items: [{ item_id: 454, qty: 1, fail_qty: 0, note: '' }] };
            case 'costs': return { type: 'costs', title: 'Chi phí', gold: 0, gem: 0, ruby: 0, success_rate: 100, note: '' };
            case 'table': return { type: 'table', title: 'Bảng dữ liệu', headers: ['Cột 1', 'Cột 2'], rows: [['', '']] };
            case 'boss_ref': return { type: 'boss_ref', title: '', boss_id: -1 };
            case 'map_drop_ref': return { type: 'map_drop_ref', title: '', map_id: 5 };
            case 'shop_ref': return { type: 'shop_ref', title: '', shop_id: 1 };
            default: return { type: 'richtext', title: '', html: '<p></p>' };
        }
    }

    function buildFieldsHtml(b, idx) {
        const titleField = '<input class="form-input" type="text" data-k="title" value="' + esc(b.title || '') + '" placeholder="Tiêu đề block (tùy chọn)">';
        if (b.type === 'recipe_ref') {
            const opts = recipes.map(function (r) {
                const sel = r.code === b.recipe_code ? ' selected' : '';
                return '<option value="' + esc(r.code) + '"' + sel + '>' + esc(r.code) + ' — ' + esc(r.name) + '</option>';
            }).join('');
            return '<div class="grid grid--2" style="gap:8px;">' + titleField
                + '<select class="form-input" data-k="recipe_code">' + opts + '</select></div>';
        }
        if (b.type === 'steps') {
            const txt = Array.isArray(b.items) ? b.items.join('\n') : '';
            return titleField + '<textarea class="form-input" rows="4" data-k="steps_lines" placeholder="Mỗi dòng 1 bước...">' + esc(txt) + '</textarea>';
        }
        if (b.type === 'callout') {
            const tones = ['info', 'warn', 'success', 'danger'].map(function (t) {
                return '<option value="' + t + '"' + (b.tone === t ? ' selected' : '') + '>' + t + '</option>';
            }).join('');
            return '<div class="grid grid--2" style="gap:8px;">' + titleField
                + '<select class="form-input" data-k="tone">' + tones + '</select></div>'
                + '<textarea class="form-input" rows="2" data-k="text" placeholder="Nội dung lưu ý...">' + esc(b.text || '') + '</textarea>';
        }
        if (b.type === 'boss_ref') {
            return '<div class="grid grid--2" style="gap:8px;">' + titleField
                + '<input class="form-input" type="number" data-k="boss_id" value="' + esc(b.boss_id ?? -1) + '" placeholder="Boss ID"></div>';
        }
        if (b.type === 'map_drop_ref') {
            return '<div class="grid grid--2" style="gap:8px;">' + titleField
                + '<input class="form-input" type="number" data-k="map_id" value="' + esc(b.map_id ?? 0) + '" placeholder="Map ID"></div>';
        }
        if (b.type === 'shop_ref') {
            return '<div class="grid grid--2" style="gap:8px;">' + titleField
                + '<input class="form-input" type="number" min="1" data-k="shop_id" value="' + esc(b.shop_id ?? 1) + '" placeholder="Shop ID"></div>';
        }
        if (b.type === 'costs') {
            return titleField + '<div class="grid grid--4" style="gap:8px;">'
                + '<input class="form-input" type="number" min="0" data-k="gold" value="' + esc(b.gold ?? 0) + '" placeholder="Vàng">'
                + '<input class="form-input" type="number" min="0" data-k="gem" value="' + esc(b.gem ?? 0) + '" placeholder="Ngọc">'
                + '<input class="form-input" type="number" min="0" data-k="ruby" value="' + esc(b.ruby ?? 0) + '" placeholder="Hồng ngọc">'
                + '<input class="form-input" type="number" min="0" max="100" data-k="success_rate" value="' + esc(b.success_rate ?? 100) + '" placeholder="Tỷ lệ %">'
                + '</div>';
        }
        if (b.type === 'materials') {
            return titleField + '<textarea class="form-input" rows="3" data-k="raw_items" placeholder=\'[{"item_id":454,"qty":1,"fail_qty":0,"note":""}]\'>' + esc(JSON.stringify(b.items || [])) + '</textarea>';
        }
        if (b.type === 'table') {
            return titleField
                + '<input class="form-input" type="text" data-k="headers_csv" value="' + esc((b.headers || []).join(' | ')) + '" placeholder="Tiêu đề cột, ngăn cách bởi dấu |">'
                + '<textarea class="form-input" rows="3" data-k="rows_lines" placeholder="Mỗi dòng 1 hàng, cột ngăn cách bởi dấu |">' + esc((b.rows || []).map(function (r) { return r.join(' | '); }).join('\n')) + '</textarea>';
        }
        return titleField + '<textarea class="form-input" rows="4" data-k="html" placeholder="<p>Nội dung HTML an toàn...</p>">' + esc(b.html || '') + '</textarea>';
    }

    function render() {
        wrap.innerHTML = blocks.map(function (b, idx) {
            return '<div data-block-idx="' + idx + '" style="padding:12px;border:1px solid var(--border-strong);border-radius:10px;background:var(--bg);display:flex;flex-direction:column;gap:8px;">'
                + '<div class="u-flex u-justify-between u-items-center u-gap-sm">'
                + '<strong>#' + (idx + 1) + ' — ' + esc(TYPE_LABELS[b.type] || b.type) + '</strong>'
                + '<div class="u-flex u-gap-xs">'
                + '<button type="button" class="btn btn--ghost btn--xs js-blk-up" title="Lên">&uarr;</button>'
                + '<button type="button" class="btn btn--ghost btn--xs js-blk-down" title="Xuống">&darr;</button>'
                + '<button type="button" class="btn btn--danger btn--xs js-blk-del" title="Xóa">&times;</button>'
                + '</div></div>'
                + buildFieldsHtml(b, idx)
                + '</div>';
        }).join('');
        syncOutput();
    }

    document.querySelectorAll('.js-add-block').forEach(function (btn) {
        btn.addEventListener('click', function () {
            blocks.push(defaultBlock(btn.getAttribute('data-type') || 'richtext'));
            render();
        });
    });

    wrap.addEventListener('click', function (e) {
        const t = e.target instanceof Element ? e.target : null;
        if (!t) return;
        const card = t.closest('[data-block-idx]');
        if (!card) return;
        const idx = Number(card.getAttribute('data-block-idx'));
        if (t.closest('.js-blk-del')) {
            blocks.splice(idx, 1);
            render();
        } else if (t.closest('.js-blk-up') && idx > 0) {
            const tmp = blocks[idx - 1];
            blocks[idx - 1] = blocks[idx];
            blocks[idx] = tmp;
            render();
        } else if (t.closest('.js-blk-down') && idx < blocks.length - 1) {
            const tmp = blocks[idx + 1];
            blocks[idx + 1] = blocks[idx];
            blocks[idx] = tmp;
            render();
        }
    });

    function onFieldChange(e) {
        const el = e.target;
        if (!(el instanceof Element)) return;
        const card = el.closest('[data-block-idx]');
        if (!card) return;
        const idx = Number(card.getAttribute('data-block-idx'));
        const k = el.getAttribute('data-k');
        if (!k || !blocks[idx]) return;
        const v = el.value;
        if (k === 'steps_lines') {
            blocks[idx].items = v.split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
        } else if (k === 'headers_csv') {
            blocks[idx].headers = v.split('|').map(function (s) { return s.trim(); }).filter(Boolean);
        } else if (k === 'rows_lines') {
            blocks[idx].rows = v.split('\n').filter(function (s) { return s.trim() !== ''; }).map(function (line) {
                return line.split('|').map(function (c) { return c.trim(); });
            });
        } else if (k === 'raw_items') {
            try {
                const parsed = JSON.parse(v || '[]');
                if (Array.isArray(parsed)) blocks[idx].items = parsed;
            } catch (_) {
                // giữ nguyên dữ liệu cũ khi đang gõ JSON dở
            }
        } else if (k === 'boss_id' || k === 'map_id' || k === 'shop_id' || k === 'gold' || k === 'gem' || k === 'ruby' || k === 'success_rate') {
            blocks[idx][k] = Number(v || 0);
        } else {
            blocks[idx][k] = v;
        }
        syncOutput();
    }

    wrap.addEventListener('input', onFieldChange);
    wrap.addEventListener('change', onFieldChange);
    form.addEventListener('submit', syncOutput);

    render();
})();
