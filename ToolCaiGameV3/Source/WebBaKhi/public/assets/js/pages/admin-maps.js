(function () {
    'use strict';

    const root = document.getElementById('map-form-root');
    if (!root) return;

    const esc = window.escapeHtml || (s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));
    const parseJson = (raw, fb) => { try { return JSON.parse(raw || '[]'); } catch { return fb; } };

    const mobTemplates = parseJson(root.dataset.mobs, []);
    const npcList = parseJson(root.dataset.npcs, []);
    const eventList = parseJson(root.dataset.events, []);
    const optTemplates = parseJson(root.dataset.options, []);
    const itemSearchUrl = root.dataset.itemSearch || '';
    const iconBase = root.dataset.iconBase || '';

    // 1. Chuyển tab & đồng bộ URL + nút Trước / Sau
    const tabBtns = Array.from(root.querySelectorAll('.js-map-tab'));
    const panes = Array.from(root.querySelectorAll('.js-map-pane'));
    const tabInput = document.getElementById('map-active-tab-input');
    const saveBar = root.querySelector('.js-map-savebar');
    const navLinks = Array.from(root.querySelectorAll('.js-map-nav'));

    const activateTab = tab => {
        tabBtns.forEach(b => {
            const on = b.dataset.tab === tab;
            b.classList.toggle('btn--primary', on);
            b.classList.toggle('btn--ghost', !on);
        });
        panes.forEach(p => { p.hidden = p.dataset.pane !== tab; });
        if (tabInput) tabInput.value = tab;
        if (saveBar) saveBar.hidden = (tab === 'drops');
        navLinks.forEach(a => {
            a.href = a.dataset.base + '?tab=' + encodeURIComponent(tab);
        });
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('tab', tab);
            window.history.replaceState(null, '', u.toString());
        } catch {}
    };

    tabBtns.forEach(b => b.addEventListener('click', () => activateTab(b.dataset.tab)));

    // 2. Xóa dòng động trong bảng
    root.addEventListener('click', e => {
        const del = e.target.closest('.js-del-row');
        if (del) del.closest('tr')?.remove();
    });

    // 3. Thêm cổng dịch chuyển (map_waypoints)
    const wpBody = document.getElementById('wp-tbody');
    const buildWpEventOptions = () => '<option value="">Không gắn sự kiện</option>' + eventList.map(ev =>
        `<option value="${esc(ev.name)}">${esc(ev.title || ev.name)}</option>`
    ).join('');
    document.getElementById('btn-add-wp')?.addEventListener('click', () => {
        if (!wpBody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="wp_name[]" class="form-input" placeholder="Tên cổng" style="min-width:130px;"></td>
            <td><input type="number" name="wp_min_x[]" class="form-input" value="0" style="width:74px;"></td>
            <td><input type="number" name="wp_min_y[]" class="form-input" value="0" style="width:74px;"></td>
            <td><input type="number" name="wp_max_x[]" class="form-input" value="24" style="width:74px;"></td>
            <td><input type="number" name="wp_max_y[]" class="form-input" value="24" style="width:74px;"></td>
            <td><select name="wp_is_enter[]" class="form-input"><option value="0">0</option><option value="1">1</option></select></td>
            <td><select name="wp_is_offline[]" class="form-input"><option value="0">0</option><option value="1">1</option></select></td>
            <td><input type="number" name="wp_go_map[]" class="form-input" value="0" style="width:70px;"></td>
            <td><input type="number" name="wp_go_x[]" class="form-input" value="60" style="width:74px;"></td>
            <td><input type="number" name="wp_go_y[]" class="form-input" value="360" style="width:74px;"></td>
            <td><select name="wp_event_code[]" class="form-input" style="min-width:140px;">${buildWpEventOptions()}</select></td>
            <td><select name="wp_is_active[]" class="form-input" style="width:86px;"><option value="1" selected>Bật</option><option value="0">Tắt</option></select></td>
            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>`;
        wpBody.appendChild(tr);
    });

    // 4. Thêm quái (mobs)
    const mobBody = document.getElementById('mob-tbody');
    const buildMobOptions = () => mobTemplates.map(m =>
        `<option value="${m.id}">#${m.id} — ${esc(m.name)} (${Number(m.type) === 4 ? 'bay' : 'đi bộ'})</option>`
    ).join('');
    mobBody?.addEventListener('change', e => {
        const sel = e.target.closest('.js-mob-dmg-mode');
        if (!sel) return;
        const cap = sel.closest('tr')?.querySelector('.js-mob-dmg-cap');
        if (!cap) return;
        const mode = sel.value;
        if (mode === 'normal') {
            cap.readOnly = true;
            cap.classList.add('u-opacity-dim');
            cap.value = '';
            cap.placeholder = '—';
        } else if (mode === 'max_hp_percent') {
            cap.readOnly = false;
            cap.classList.remove('u-opacity-dim');
            cap.min = '0.01';
            cap.max = '100';
            cap.placeholder = '% HP';
        } else {
            cap.readOnly = false;
            cap.classList.remove('u-opacity-dim');
            cap.min = '1';
            cap.max = '9999.99';
            cap.placeholder = 'HP/đòn';
        }
    });
    document.getElementById('btn-add-mob')?.addEventListener('click', () => {
        if (!mobBody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="mob_id[]" class="form-input" style="min-width:190px;">${buildMobOptions()}</select></td>
            <td><input type="number" name="mob_level[]" class="form-input" min="1" value="1" style="width:62px;"></td>
            <td><input type="number" name="mob_hp[]" class="form-input" min="1" value="100" style="width:105px;"></td>
            <td><input type="number" name="mob_dame[]" class="form-input" min="0" value="" placeholder="Mặc định" style="width:96px;"></td>
            <td><input type="number" name="mob_def[]" class="form-input" min="0" value="0" style="width:76px;"></td>
            <td><input type="number" name="mob_dodge[]" class="form-input" min="0" max="80" value="0" style="width:68px;"></td>
            <td>
                <select name="mob_damage_mode[]" class="form-input js-mob-dmg-mode" style="min-width:170px;">
                    <option value="normal" selected>Bình thường (giáp và né)</option>
                    <option value="max_hp_percent">Trần % HP tối đa / đòn</option>
                    <option value="fixed_hit">Cố định HP / đòn</option>
                </select>
            </td>
            <td><input type="number" name="mob_damage_cap[]" class="form-input js-mob-dmg-cap u-opacity-dim" step="0.01" min="0.01" max="100" value="" placeholder="—" readonly style="width:92px;"></td>
            <td><input type="number" name="mob_x[]" class="form-input" value="200" style="width:74px;"></td>
            <td><input type="number" name="mob_y[]" class="form-input" value="360" style="width:74px;"></td>
            <td><input type="number" name="mob_respawn_ms[]" class="form-input" min="0" value="" placeholder="Mặc định" style="width:96px;"></td>
            <td><select name="mob_is_active[]" class="form-input" style="width:86px;"><option value="1" selected>Hiện</option><option value="0">Ẩn</option></select></td>
            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>`;
        mobBody.appendChild(tr);
    });

    // 5. Thêm NPC (map_npcs)
    const npcBody = document.getElementById('npc-tbody');
    const buildNpcOptions = () => npcList.map(n =>
        `<option value="${n.id}">#${n.id} — ${esc(n.name)}</option>`
    ).join('');
    const buildEventOptions = () => '<option value="">Kế thừa từ NPC</option>' + eventList.map(ev =>
        `<option value="${esc(ev.name)}">${esc(ev.title || ev.name)}</option>`
    ).join('');
    document.getElementById('btn-add-npc')?.addEventListener('click', () => {
        if (!npcBody) return;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="npc_id[]" class="form-input" style="min-width:200px;">${buildNpcOptions()}</select></td>
            <td><input type="number" name="npc_x[]" class="form-input" value="200" style="width:78px;"></td>
            <td><input type="number" name="npc_y[]" class="form-input" value="360" style="width:78px;"></td>
            <td><select name="npc_event_code[]" class="form-input" style="min-width:155px;">${buildEventOptions()}</select></td>
            <td><select name="npc_is_active[]" class="form-input" style="width:104px;"><option value="1" selected>Hiện</option><option value="0">Ẩn</option></select></td>
            <td><span class="u-muted u-text-xs">Lưu để mở link</span></td>
            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>`;
        npcBody.appendChild(tr);
    });

    // 6. Quản lý drop options & tìm kiếm item (map_id khóa cứng ở server)
    const dropForm = document.getElementById('map-drop-form');
    if (!dropForm) return;

    const optsWrap = document.getElementById('df-opts-wrap');
    const buildOptSelect = sel => optTemplates.map(o =>
        `<option value="${o.id}"${Number(o.id) === Number(sel) ? ' selected' : ''}>#${o.id} — ${esc(o.name)}</option>`
    ).join('');

    const addOptRow = (oid = 0, min = 0, max = 0, rate = '') => {
        const row = document.createElement('div');
        row.className = 'u-flex-wrap u-gap-sm u-items-center';
        row.innerHTML = `
            <select name="opt_id[]" class="form-input" style="min-width:210px;">${buildOptSelect(oid)}</select>
            <input type="number" name="opt_min[]" class="form-input" value="${esc(min)}" placeholder="Min" style="width:85px;">
            <input type="number" name="opt_max[]" class="form-input" value="${esc(max)}" placeholder="Max" style="width:85px;">
            <input type="number" step="0.01" min="0" max="100" name="opt_rate[]" class="form-input" value="${esc(rate)}" placeholder="%" style="width:80px;">
            <button type="button" class="btn btn--danger btn--xs js-del-opt">X</button>`;
        row.querySelector('.js-del-opt').addEventListener('click', () => row.remove());
        optsWrap?.appendChild(row);
    };

    document.getElementById('btn-add-drop-opt')?.addEventListener('click', () => addOptRow());

    const sInput = document.getElementById('df-item-search');
    const sId = document.getElementById('df-item-id');
    const sRes = document.getElementById('df-item-results');
    let timer = null;

    sInput?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(async () => {
            try {
                const r = await fetch(itemSearchUrl + '?q=' + encodeURIComponent(sInput.value.trim()));
                const j = await r.json();
                const list = Array.isArray(j.items) ? j.items : [];
                if (!list.length) { sRes.hidden = true; return; }
                sRes.innerHTML = list.map(it =>
                    `<div data-id="${it.id}" data-name="${esc(it.name)}" class="u-flex u-gap-sm u-items-center" style="padding:7px 10px;cursor:pointer;border-bottom:1px solid rgba(255,255,255,.06);">`
                    + (it.icon_id ? `<img src="${iconBase}${it.icon_id}" class="pixel-icon--sm" alt="">` : '')
                    + `<span><strong>#${it.id}</strong> ${esc(it.name)}</span></div>`
                ).join('');
                sRes.hidden = false;
            } catch {}
        }, 200);
    });

    sRes?.addEventListener('click', e => {
        const el = e.target.closest('[data-id]');
        if (!el) return;
        sId.value = el.dataset.id;
        sInput.value = `#${el.dataset.id} ${el.dataset.name}`;
        sRes.hidden = true;
    });
    document.addEventListener('click', e => {
        if (sRes && !sRes.contains(e.target) && e.target !== sInput) sRes.hidden = true;
    });

    const fTitle = document.getElementById('drop-form-title');
    const fCancel = document.getElementById('df-cancel');
    const resetDropForm = () => {
        dropForm.action = dropForm.dataset.createUrl;
        fTitle.textContent = 'Thêm dòng rớt đồ quái';
        fCancel.hidden = true;
        dropForm.reset();
        document.getElementById('df-mob-id')?.querySelectorAll('option[data-legacy="1"]').forEach(o => o.remove());
        sId.value = '';
        if (optsWrap) optsWrap.innerHTML = '';
    };
    fCancel?.addEventListener('click', resetDropForm);

    root.addEventListener('click', e => {
        const btn = e.target.closest('.js-edit-drop');
        if (!btn) return;
        const d = parseJson(btn.dataset.drop, null);
        if (!d) return;
        dropForm.action = d.update_url;
        fTitle.textContent = `Sửa dòng drop #${d.id}`;
        fCancel.hidden = false;
        const mobSel = document.getElementById('df-mob-id');
        if (mobSel) {
            mobSel.querySelectorAll('option[data-legacy="1"]').forEach(o => o.remove());
            const mVal = d.mob_id === null ? '' : String(d.mob_id);
            if (mVal !== '' && !Array.from(mobSel.options).some(o => o.value === mVal)) {
                const opt = document.createElement('option');
                opt.value = mVal;
                opt.dataset.legacy = '1';
                opt.textContent = `#${mVal}${d.mob_name ? ' ' + d.mob_name : ''} (không còn trong map)`;
                mobSel.appendChild(opt);
            }
            mobSel.value = mVal;
        }
        document.getElementById('df-group').value = d.group_code || 'COMMON';
        sId.value = String(d.item_id);
        sInput.value = `#${d.item_id} ${d.item_name || ''}`;
        document.getElementById('df-qmin').value = String(d.quantity_min || 1);
        document.getElementById('df-qmax').value = String(d.quantity_max || 1);
        document.getElementById('df-rate').value = String(d.rate_pct ?? 1);
        document.getElementById('df-active').value = String(d.is_active ?? 1);
        if (optsWrap) {
            optsWrap.innerHTML = '';
            const opts = parseJson(d.options_json, []);
            if (Array.isArray(opts)) {
                opts.forEach(o => {
                    if (Array.isArray(o) && o.length >= 2) {
                        addOptRow(o[0], o[1], o[2] ?? o[1], o[3] ?? '');
                    }
                });
            }
        }
        dropForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
})();