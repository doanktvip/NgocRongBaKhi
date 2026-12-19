(function () {
    'use strict';

    // ==================== 0. MODAL XÁC NHẬN XÓA (DARK MODE) ====================
    (function setupConfirmModal() {
        let pendingForm = null, overlay = null, titleEl = null, msgEl = null;
        const ensure = () => {
            if (overlay) return;
            overlay = document.createElement('div');
            overlay.hidden = true;
            overlay.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.62);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:16px;';
            overlay.innerHTML = `
                <div role="dialog" aria-modal="true" style="width:100%;max-width:400px;background:#161b26;border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:18px 20px;box-shadow:0 18px 50px rgba(0,0,0,.55);color:#e6edf3;">
                    <h4 id="ns-c-title" style="margin:0 0 8px;font-size:1.05rem;">Xác nhận</h4>
                    <p id="ns-c-msg" style="margin:0 0 18px;font-size:.93rem;line-height:1.45;opacity:.85;"></p>
                    <div style="display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" id="ns-c-cancel" class="btn btn--ghost" style="padding:6px 14px;">Hủy</button>
                        <button type="button" id="ns-c-ok" class="btn btn--danger" style="padding:6px 14px;">Xóa</button>
                    </div>
                </div>`;
            document.body.appendChild(overlay);
            titleEl = overlay.querySelector('#ns-c-title');
            msgEl = overlay.querySelector('#ns-c-msg');
            const close = () => { overlay.hidden = true; overlay.style.display = 'none'; pendingForm = null; };
            overlay.querySelector('#ns-c-cancel').addEventListener('click', close);
            overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && overlay && !overlay.hidden) close(); });
            overlay.querySelector('#ns-c-ok').addEventListener('click', () => {
                const f = pendingForm; close();
                if (f) { f.dataset.nsConfirmed = '1'; f.submit(); }
            });
        };
        document.addEventListener('submit', e => {
            const f = e.target;
            if (!(f instanceof HTMLFormElement)) return;
            const msg = f.dataset.nsConfirm;
            if (!msg || f.dataset.nsConfirmed === '1') return;
            e.preventDefault(); ensure(); pendingForm = f;
            titleEl.textContent = f.dataset.nsConfirmTitle || 'Xác nhận';
            msgEl.textContent = msg;
            overlay.hidden = false; overlay.style.display = 'flex';
            overlay.querySelector('#ns-c-ok')?.focus();
        });
    })();

    // ==================== 1. PART CANVAS RENDERER (DÙNG CHUNG CHO NPC) ====================
    const CHAR_INFO = [[[0,-13,34],[1,-8,10],[1,-9,16]],[[0,-13,35],[1,-8,10],[1,-9,17]],[[1,-10,33],[2,-10,11],[2,-8,16]],[[1,-10,32],[3,-12,10],[3,-11,15]],[[1,-10,34],[4,-8,11],[4,-7,17]],[[1,-10,34],[5,-12,11],[5,-9,17]],[[1,-10,33],[6,-10,10],[6,-8,16]]];
    const POSES = { stand: [0, 1], run: [2, 3, 4, 5, 6] };
    const imgCache = Object.create(null);
    const partCache = Object.create(null);

    const loadImg = src => {
        if (!src) return Promise.resolve(null);
        if (imgCache[src]) return Promise.resolve(imgCache[src]);
        return new Promise(res => {
            const img = new Image();
            img.onload = () => { imgCache[src] = img; res(img); };
            img.onerror = () => res(null);
            img.src = src;
        });
    };

    const fetchPartData = (partBase, gender, head, body, leg) => {
        const key = `${gender}:${head}:${body}:${leg}`;
        if (partCache[key]) return Promise.resolve(partCache[key]);
        const qs = `type=5&gender=${encodeURIComponent(gender)}&head=${encodeURIComponent(head)}&body=${encodeURIComponent(body)}&leg=${encodeURIComponent(leg)}`;
        return fetch(`${partBase}?${qs}`, { credentials: 'same-origin' })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return null;
                partCache[key] = data;
                const urls = [];
                ['head', 'leg', 'body'].forEach(k => (data[k] || []).forEach(pi => { if (pi && pi.url) urls.push(pi.url); }));
                return Promise.all(urls.map(loadImg)).then(() => data);
            }).catch(() => null);
    };

    const drawChar = (canvas, partData, cf, dir) => {
        if (!canvas || !partData) return;
        const ctx = canvas.getContext('2d');
        const info = CHAR_INFO[((cf % CHAR_INFO.length) + CHAR_INFO.length) % CHAR_INFO.length];
        const headPi = (partData.head || [])[info[0][0]] || (partData.head || [])[0] || null;
        const legPi  = (partData.leg  || [])[info[1][0]] || (partData.leg  || [])[0] || null;
        const bodyPi = (partData.body || [])[info[2][0]] || (partData.body || [])[0] || null;
        const headImg = headPi ? imgCache[headPi.url] : null;
        const legImg  = legPi  ? imgCache[legPi.url]  : null;
        const bodyImg = bodyPi ? imgCache[bodyPi.url] : null;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.imageSmoothingEnabled = false;
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        const measure = (img, pi, ci) => {
            if (!img || !pi) return;
            const z = Number(pi.zoom || 4), w0 = img.naturalWidth / z, h0 = img.naturalHeight / z;
            const y0 = -ci[2] + Number(pi.dy || 0);
            const x0 = dir === 1 ? (ci[1] + Number(pi.dx || 0)) : -(ci[1] + Number(pi.dx || 0)) - w0;
            minX = Math.min(minX, x0); minY = Math.min(minY, y0);
            maxX = Math.max(maxX, x0 + w0); maxY = Math.max(maxY, y0 + h0);
        };
        measure(headImg, headPi, info[0]); measure(legImg, legPi, info[1]); measure(bodyImg, bodyPi, info[2]);
        const pad = canvas.width <= 64 ? 4 : 16;
        const bw = Number.isFinite(minX) ? Math.max(1, maxX - minX) : 40;
        const bh = Number.isFinite(minY) ? Math.max(1, maxY - minY) : 50;
        const k = Math.min(4, (canvas.width - pad * 2) / bw, (canvas.height - pad * 2) / bh);
        const cx = Number.isFinite(minX) ? (canvas.width / 2 - ((minX + maxX) / 2) * k) : canvas.width / 2;
        const cy = Number.isFinite(minY) ? (canvas.height / 2 - ((minY + maxY) / 2) * k) : canvas.height * 0.85;
        const draw = (img, pi, ci) => {
            if (!img || !pi) return;
            const z = Number(pi.zoom || 4), w = img.naturalWidth * (k / z), h = img.naturalHeight * (k / z);
            const y = cy + (-ci[2] + Number(pi.dy || 0)) * k;
            if (dir === 1) { ctx.drawImage(img, cx + (ci[1] + Number(pi.dx || 0)) * k, y, w, h); }
            else { ctx.save(); ctx.translate(cx - (ci[1] + Number(pi.dx || 0)) * k, y); ctx.scale(-1, 1); ctx.drawImage(img, 0, 0, w, h); ctx.restore(); }
        };
        draw(legImg, legPi, info[1]); draw(bodyImg, bodyPi, info[2]); draw(headImg, headPi, info[0]);
    };

    // NPC List thumbnails
    const npcList = document.getElementById('ns-npc-list-root');
    if (npcList) {
        const partBase = npcList.dataset.partBase;
        const canvases = Array.from(npcList.querySelectorAll('.ns-mini-canvas'));
        let idx = 0;
        const pump = () => {
            const slice = canvases.slice(idx, idx + 6); idx += 6;
            if (!slice.length) return;
            Promise.all(slice.map(c =>
                fetchPartData(partBase, c.dataset.gender || 0, c.dataset.head || -1, c.dataset.body || -1, c.dataset.leg || -1)
                    .then(d => { if (d) drawChar(c, d, 0, 1); })
            )).then(pump);
        };
        pump();
    }

    // NPC Editor preview & tabs
    const npcEditor = document.getElementById('ns-npc-editor-root');
    if (npcEditor) {
        const partBase = npcEditor.dataset.partBase;
        const iconBase = npcEditor.dataset.iconBase;
        const canvas = document.getElementById('ns-part-canvas');
        const caption = document.getElementById('ns-part-caption');
        const inH = document.getElementById('n-head'), inB = document.getElementById('n-body'), inL = document.getElementById('n-leg');
        const inAv = document.getElementById('n-avatar'), avImg = document.getElementById('n-avatar-preview');
        let curData = null, curPose = 'stand', curDir = 1, pIdx = 0, timer = null;
        setInterval(() => {
            if (!curData) return;
            const seq = POSES[curPose] || [0]; pIdx = (pIdx + 1) % seq.length;
            drawChar(canvas, curData, seq[pIdx], curDir);
        }, 280);
        const refresh = () => {
            const h = inH?.value ?? -1, b = inB?.value ?? -1, l = inL?.value ?? -1;
            if (caption) caption.textContent = `Head: ${h} · Body: ${b} · Leg: ${l}`;
            fetchPartData(partBase, 0, h, b, l).then(d => { if (d) { curData = d; drawChar(canvas, d, (POSES[curPose] || [0])[0], curDir); } });
        };
        [inH, inB, inL].forEach(el => el && el.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 220); }));
        if (inAv && avImg) inAv.addEventListener('input', () => {
            const v = Number(inAv.value || 0);
            if (v > 0) { avImg.src = `${iconBase}${v}`; avImg.style.display = ''; } else { avImg.style.display = 'none'; }
        });
        refresh();
        document.querySelectorAll('.js-ns-pose').forEach(btn => btn.addEventListener('click', () => {
            curPose = btn.dataset.pose || 'stand'; pIdx = 0;
            document.querySelectorAll('.js-ns-pose').forEach(x => { x.classList.toggle('btn--primary', x === btn); x.classList.toggle('btn--ghost', x !== btn); });
            if (curData) drawChar(canvas, curData, (POSES[curPose] || [0])[0], curDir);
        }));
        document.getElementById('btn-ns-flip')?.addEventListener('click', () => {
            curDir = curDir === 1 ? -1 : 1;
            if (curData) drawChar(canvas, curData, (POSES[curPose] || [0])[pIdx], curDir);
        });
        const tabInput = document.getElementById('ns-active-tab-input');
        document.querySelectorAll('[data-ns-tab]').forEach(btn => btn.addEventListener('click', () => {
            const tab = btn.dataset.nsTab;
            if (tabInput) tabInput.value = tab;
            document.querySelectorAll('[data-ns-tab]').forEach(x => { x.classList.toggle('btn--primary', x === btn); x.classList.toggle('btn--ghost', x !== btn); });
            document.querySelectorAll('[data-ns-pane]').forEach(p => { p.hidden = p.dataset.nsPane !== tab; });
            document.querySelectorAll('.js-ns-nav').forEach(a => { a.href = `${a.dataset.base}?tab=${encodeURIComponent(tab)}${a.dataset.returnAmp || ''}`; });
        }));
    }

    // ==================== 2. SHOP EDITOR: AUTOCOMPLETE + OPTIONS + INLINE EDIT ====================
    const shopRoot = document.getElementById('ns-shop-editor-root');
    if (!shopRoot) return;
    const iconBase = shopRoot.dataset.iconBase;
    const searchUrl = shopRoot.dataset.itemSearch;
    const baseOptUrl = shopRoot.dataset.baseOptUrl;
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    let metaOptions = [];
    try { metaOptions = (JSON.parse(document.getElementById('ns-shop-options-data')?.textContent || '{}')).options || []; } catch (_) {}
    const buildOptSelect = sel => metaOptions.map(ot => `<option value="${ot.id}" ${Number(sel) === Number(ot.id) ? 'selected' : ''}>#${ot.id} — ${esc(ot.name)}</option>`).join('');

    const optWrap = document.getElementById('si-opt-wrap');
    const appendOpt = (oid = '', omin = 0, omax = 0, orate = 100) => {
        if (!optWrap) return;
        const row = document.createElement('div');
        row.className = 'si-opt-row';
        row.style.cssText = 'display:grid;grid-template-columns:2fr 0.6fr 0.6fr 0.7fr auto;gap:8px;';
        row.innerHTML = (metaOptions.length ? `<select class="form-input" name="opt_id[]">${buildOptSelect(oid)}</select>` : `<input class="form-input" type="number" name="opt_id[]" value="${esc(oid)}" placeholder="Option ID">`)
            + `<input class="form-input" type="number" name="opt_min[]" value="${esc(omin)}" placeholder="Min">`
            + `<input class="form-input" type="number" name="opt_max[]" value="${esc(omax)}" placeholder="Max">`
            + `<input class="form-input" type="number" step="0.01" min="0.01" max="100" name="opt_rate[]" value="${esc(orate)}" placeholder="Tỷ lệ %">`
            + `<button type="button" class="btn btn--danger js-rm-si-opt">&times;</button>`;
        optWrap.appendChild(row);
    };
    document.getElementById('btn-add-si-opt')?.addEventListener('click', () => appendOpt('', 0, 0, 100));
    shopRoot.addEventListener('click', e => { if (e.target.classList.contains('js-rm-si-opt')) e.target.closest('.si-opt-row')?.remove(); });

    // Load base options from item_template_option
    const tempInput = document.getElementById('si-temp-id');
    document.getElementById('btn-load-base-opt')?.addEventListener('click', () => {
        const tid = Number(tempInput?.value || -1);
        if (tid < 0 || !optWrap) return;
        fetch(`${baseOptUrl}/${tid}`, { credentials: 'same-origin' })
            .then(r => r.ok ? r.json() : { options: [] })
            .then(res => {
                optWrap.innerHTML = '';
                (res.options || []).forEach(op => appendOpt(op[0], op[1] ?? 0, op[2] ?? op[1] ?? 0, 100));
            });
    });

    // Inline edit shop item
    const form = document.getElementById('shop-item-form');
    const title = document.getElementById('si-form-title');
    const submit = document.getElementById('si-form-submit');
    const cancel = document.getElementById('btn-cancel-edit-si');
    const setV = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
    cancel?.addEventListener('click', () => {
        if (!form) return;
        form.action = form.dataset.createUrl;
        if (title) title.textContent = '+ Thêm món vào tab';
        if (submit) submit.textContent = '+ Lưu món bán';
        cancel.hidden = true; form.reset(); setV('si-search', '');
        if (optWrap) optWrap.innerHTML = '';
    });
    shopRoot.addEventListener('click', e => {
        const btn = e.target.closest('.js-edit-shop-item');
        if (!btn || !form) return;
        const d = JSON.parse(btn.dataset.item || '{}');
        form.action = d.update_url;
        if (title) title.textContent = `Sửa món #${d.id}`;
        if (submit) submit.textContent = 'Cập nhật món';
        if (cancel) cancel.hidden = false;
        setV('si-temp-id', d.temp_id ?? '');
        setV('si-search', d.temp_id ? `#${d.temp_id} ${d.item_name || ''}`.trim() : '');
        setV('si-qty', d.quantity ?? 1); setV('si-cost', d.cost ?? 0);
        setV('si-type-sell', d.type_sell ?? 1); setV('si-icon-spec', d.icon_spec ?? 0);
        setV('si-is-new', d.is_new ?? 0); setV('si-is-sell', d.is_sell ?? 1);
        if (optWrap) {
            optWrap.innerHTML = '';
            (d.options || []).forEach(op => { if (Array.isArray(op) && op.length >= 1) appendOpt(op[0], op[1] ?? 0, op[2] ?? op[1] ?? 0, op[3] ?? 100); });
        }
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // Item autocomplete
    const sIn = document.getElementById('si-search'), sRes = document.getElementById('si-results');
    if (sIn && sRes && tempInput) {
        let t = null;
        sIn.addEventListener('input', () => {
            clearTimeout(t);
            t = setTimeout(() => {
                fetch(`${searchUrl}?q=${encodeURIComponent(sIn.value.trim())}`, { credentials: 'same-origin' })
                    .then(r => r.ok ? r.json() : { items: [] })
                    .then(res => {
                        const list = res.items || [];
                        if (!list.length) { sRes.hidden = true; return; }
                        sRes.innerHTML = list.map(it => `<div data-id="${it.id}" data-name="${esc(it.name)}" style="display:flex;align-items:center;gap:8px;padding:7px 10px;cursor:pointer;border-bottom:1px solid rgba(255,255,255,.06);">${it.icon_id ? `<img src="${iconBase}${it.icon_id}" width="22" height="22" style="image-rendering:pixelated;">` : ''}<span><strong>#${it.id}</strong> ${esc(it.name)}</span></div>`).join('');
                        sRes.hidden = false;
                    }).catch(() => { sRes.hidden = true; });
            }, 220);
        });
        sRes.addEventListener('click', e => {
            const p = e.target.closest('[data-id]');
            if (!p) return;
            tempInput.value = p.dataset.id; sIn.value = `#${p.dataset.id} ${p.dataset.name}`; sRes.hidden = true;
        });
    }
})();