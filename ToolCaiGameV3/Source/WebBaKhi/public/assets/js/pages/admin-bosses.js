(function () {
    'use strict';

    // Bảng frame chuẩn từ admin-items.js (pixel-identical với client NRO)
    const CHAR_INFO = [[[0,-13,34],[1,-8,10],[1,-9,16]],[[0,-13,35],[1,-8,10],[1,-9,17]],[[1,-10,33],[2,-10,11],[2,-8,16]],[[1,-10,32],[3,-12,10],[3,-11,15]],[[1,-10,34],[4,-8,11],[4,-7,17]],[[1,-10,34],[5,-12,11],[5,-9,17]],[[1,-10,33],[6,-10,10],[6,-8,16]],[[0,-9,36],[7,-5,17],[7,-11,25]],[[0,-7,35],[0,-18,22],[7,-10,25]],[[1,-11,35],[10,-3,25],[12,-10,26]],[[1,-11,37],[11,-3,25],[12,-11,27]],[[0,-14,34],[12,-8,21],[9,-7,31]],[[0,-12,35],[8,-5,14],[8,-15,29]],[[1,-9,34],[9,-12,9],[10,-7,19]],[[1,-13,34],[9,-12,9],[11,-10,19]],[[1,-8,32],[9,-12,9],[2,-6,15]],[[1,-8,32],[9,-12,9],[13,-12,16]],[[0,-10,31],[9,-12,9],[7,-13,20]],[[0,-11,32],[9,-12,9],[8,-15,26]],[[0,-9,33],[9,-12,9],[14,-8,18]],[[0,-11,33],[9,-12,9],[15,-6,19]],[[0,-16,31],[9,-12,9],[9,-8,28]],[[0,-14,34],[1,-8,10],[8,-16,28]],[[0,-8,36],[7,-5,17],[0,-5,25]],[[0,-9,31],[9,-12,9],[0,-6,20]],[[2,-9,36],[13,-5,17],[16,-11,25]],[[1,-9,34],[8,-5,13],[10,-7,19]],[[1,-13,34],[8,-5,13],[11,-10,19]],[[1,-8,32],[8,-5,13],[2,-6,15]],[[1,-8,32],[8,-5,13],[13,-12,16]],[[0,-9,33],[8,-5,13],[14,-8,18]],[[0,-11,33],[8,-5,13],[15,-6,19]],[[0,-16,32],[8,-5,13],[9,-8,29]]];

    const POSES = {
        stand:  [0, 1],
        run:    [2, 3, 4, 5, 6],
        jump:   [7, 8],
        attack: [13, 14, 15, 16],
        charge: [17, 18]
    };

    const imgCache = Object.create(null);
    const partCache = Object.create(null);

    function loadImg(src) {
        if (!src) return Promise.resolve(null);
        if (imgCache[src]) return Promise.resolve(imgCache[src]);
        return new Promise(resolve => {
            const img = new Image();
            img.onload = () => { imgCache[src] = img; resolve(img); };
            img.onerror = () => resolve(null);
            img.src = src;
        });
    }

    function fetchPartData(partBase, gender, head, body, leg) {
        const key = `${gender}:${head}:${body}:${leg}`;
        if (partCache[key]) return Promise.resolve(partCache[key]);
        const qs = `type=5&gender=${encodeURIComponent(gender)}&head=${encodeURIComponent(head)}&body=${encodeURIComponent(body)}&leg=${encodeURIComponent(leg)}`;
        return fetch(`${partBase}?${qs}`, { credentials: 'same-origin' })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return null;
                partCache[key] = data;
                const urls = [];
                ['head', 'leg', 'body'].forEach(k => {
                    (data[k] || []).forEach(pi => { if (pi && pi.url) urls.push(pi.url); });
                });
                return Promise.all(urls.map(loadImg)).then(() => data);
            })
            .catch(() => null);
    }

    function drawChar(canvas, partData, cf, dir) {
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
            const z = Number(pi.zoom || 4);
            const w0 = img.naturalWidth / z;
            const h0 = img.naturalHeight / z;
            const y0 = -ci[2] + Number(pi.dy || 0);
            const x0 = dir === 1 ? (ci[1] + Number(pi.dx || 0)) : -(ci[1] + Number(pi.dx || 0)) - w0;
            if (x0 < minX) minX = x0;
            if (y0 < minY) minY = y0;
            if (x0 + w0 > maxX) maxX = x0 + w0;
            if (y0 + h0 > maxY) maxY = y0 + h0;
        };
        measure(headImg, headPi, info[0]);
        measure(legImg, legPi, info[1]);
        measure(bodyImg, bodyPi, info[2]);

        const pad = canvas.width <= 64 ? 4 : 16;
        const bw = Number.isFinite(minX) ? Math.max(1, maxX - minX) : 40;
        const bh = Number.isFinite(minY) ? Math.max(1, maxY - minY) : 50;
        const k = Math.min(4, (canvas.width - pad * 2) / bw, (canvas.height - pad * 2) / bh);
        const cx = Number.isFinite(minX) ? (canvas.width / 2 - ((minX + maxX) / 2) * k) : canvas.width / 2;
        const cy = Number.isFinite(minY) ? (canvas.height / 2 - ((minY + maxY) / 2) * k) : canvas.height * 0.85;

        const draw = (img, pi, ci) => {
            if (!img || !pi) return;
            const z = Number(pi.zoom || 4);
            const w = img.naturalWidth * (k / z);
            const h = img.naturalHeight * (k / z);
            const y = cy + (-ci[2] + Number(pi.dy || 0)) * k;
            if (dir === 1) {
                const x = cx + (ci[1] + Number(pi.dx || 0)) * k;
                ctx.drawImage(img, x, y, w, h);
            } else {
                const x = cx - (ci[1] + Number(pi.dx || 0)) * k;
                ctx.save();
                ctx.translate(x, y);
                ctx.scale(-1, 1);
                ctx.drawImage(img, 0, 0, w, h);
                ctx.restore();
            }
        };
        draw(legImg, legPi, info[1]);
        draw(bodyImg, bodyPi, info[2]);
        draw(headImg, headPi, info[0]);
    }

    // ==================== 0. MODAL XÁC NHẬN XÓA (THAY WINDOW.CONFIRM) ====================
    (function setupBossConfirmModal() {
        let pendingForm = null;
        let overlay = null;
        let titleEl = null;
        let msgEl = null;

        const ensureModal = () => {
            if (overlay) return;
            overlay = document.createElement('div');
            overlay.id = 'boss-confirm-overlay';
            overlay.hidden = true;
            overlay.style.cssText = [
                'position:fixed', 'inset:0', 'z-index:9999',
                'background:rgba(0,0,0,.62)', 'backdrop-filter:blur(3px)',
                'display:flex', 'align-items:center', 'justify-content:center', 'padding:16px'
            ].join(';');
            overlay.innerHTML = `
                <div role="dialog" aria-modal="true" style="width:100%;max-width:400px;background:#161b26;border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:18px 20px;box-shadow:0 18px 50px rgba(0,0,0,.55);color:#e6edf3;">
                    <h4 id="boss-confirm-title" style="margin:0 0 8px;font-size:1.05rem;">Xác nhận</h4>
                    <p id="boss-confirm-msg" style="margin:0 0 18px;font-size:.93rem;line-height:1.45;opacity:.85;"></p>
                    <div style="display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" id="boss-confirm-cancel" class="btn btn--ghost" style="padding:6px 14px;">Hủy</button>
                        <button type="button" id="boss-confirm-ok" class="btn btn--danger" style="padding:6px 14px;">Xóa</button>
                    </div>
                </div>
            `;
            document.body.appendChild(overlay);
            titleEl = overlay.querySelector('#boss-confirm-title');
            msgEl = overlay.querySelector('#boss-confirm-msg');

            const close = () => {
                overlay.hidden = true;
                overlay.style.display = 'none';
                pendingForm = null;
            };
            overlay.querySelector('#boss-confirm-cancel').addEventListener('click', close);
            overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && overlay && !overlay.hidden) close(); });
            overlay.querySelector('#boss-confirm-ok').addEventListener('click', () => {
                const form = pendingForm;
                close();
                if (form) {
                    form.dataset.bossConfirmed = '1';
                    form.submit();
                }
            });
        };

        document.addEventListener('submit', e => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const msg = form.dataset.bossConfirm;
            if (!msg || form.dataset.bossConfirmed === '1') return;
            e.preventDefault();
            ensureModal();
            pendingForm = form;
            if (titleEl) titleEl.textContent = form.dataset.bossConfirmTitle || 'Xác nhận';
            if (msgEl) msgEl.textContent = msg;
            overlay.hidden = false;
            overlay.style.display = 'flex';
            overlay.querySelector('#boss-confirm-ok')?.focus();
        });
    })();

    // ==================== 1. DANH SÁCH BOSS: THUMBNAIL PART ====================
    const listRoot = document.getElementById('boss-list-root');
    if (listRoot) {
        const partBase = listRoot.dataset.partBase;
        const canvases = Array.from(listRoot.querySelectorAll('.boss-mini-canvas'));
        // Load tuần tự theo lô nhỏ để không làm nghẽn PHP session/server
        const batchSize = 6;
        let idx = 0;
        const pump = () => {
            const slice = canvases.slice(idx, idx + batchSize);
            idx += batchSize;
            if (!slice.length) return;
            Promise.all(slice.map(c =>
                fetchPartData(partBase, c.dataset.gender || 0, c.dataset.head || -1, c.dataset.body || -1, c.dataset.leg || -1)
                    .then(data => { if (data) drawChar(c, data, 0, 1); })
            )).then(pump);
        };
        pump();
    }

    // ==================== 2. FORM SỬA BOSS: PREVIEW PART SỐNG + TAB + AUTOCOMPLETE ====================
    const editorRoot = document.getElementById('boss-editor-root');
    if (!editorRoot) return;

    const partBase = editorRoot.dataset.partBase;
    const itemSearchUrl = editorRoot.dataset.itemSearch;
    const iconBase = editorRoot.dataset.iconBase;
    const canvas = document.getElementById('boss-part-canvas');
    const caption = document.getElementById('boss-part-caption');
    const inGender = document.getElementById('b-gender');
    const inHead = document.getElementById('p-head');
    const inBody = document.getElementById('p-body');
    const inLeg = document.getElementById('p-leg');

    let currentData = null;
    let currentPose = 'stand';
    let currentDir = 1;
    let poseIdx = 0;

    setInterval(() => {
        if (!currentData) return;
        const seq = POSES[currentPose] || [0];
        poseIdx = (poseIdx + 1) % seq.length;
        drawChar(canvas, currentData, seq[poseIdx], currentDir);
    }, 260);

    let debounceTimer = null;
    const refreshPreview = () => {
        const g = inGender ? inGender.value : 0;
        const h = inHead ? inHead.value : -1;
        const b = inBody ? inBody.value : -1;
        const l = inLeg ? inLeg.value : -1;
        if (caption) caption.textContent = `Head: ${h} · Body: ${b} · Leg: ${l}`;
        fetchPartData(partBase, g, h, b, l).then(data => {
            if (!data) return;
            currentData = data;
            const seq = POSES[currentPose] || [0];
            drawChar(canvas, data, seq[0], currentDir);
        });
    };

    [inGender, inHead, inBody, inLeg].forEach(el => {
        if (!el) return;
        el.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(refreshPreview, 220);
        });
    });
    refreshPreview();

    document.querySelectorAll('.js-pose-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            currentPose = btn.dataset.pose || 'stand';
            poseIdx = 0;
            document.querySelectorAll('.js-pose-btn').forEach(x => {
                x.classList.toggle('btn--primary', x === btn);
                x.classList.toggle('btn--ghost', x !== btn);
            });
            if (currentData) drawChar(canvas, currentData, (POSES[currentPose] || [0])[0], currentDir);
        });
    });

    const flipBtn = document.getElementById('btn-boss-flip');
    if (flipBtn) {
        flipBtn.addEventListener('click', () => {
            currentDir = currentDir === 1 ? -1 : 1;
            if (currentData) drawChar(canvas, currentData, (POSES[currentPose] || [0])[poseIdx], currentDir);
        });
    }

    // Tab switcher
    const tabInput = document.getElementById('boss-active-tab-input');
    document.querySelectorAll('[data-boss-tab]').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.bossTab;
            if (tabInput) tabInput.value = tab;
            document.querySelectorAll('[data-boss-tab]').forEach(x => {
                x.classList.toggle('btn--primary', x === btn);
                x.classList.toggle('btn--ghost', x !== btn);
            });
            document.querySelectorAll('[data-boss-pane]').forEach(p => {
                p.hidden = p.dataset.bossPane !== tab;
            });
            document.querySelectorAll('.js-boss-nav').forEach(a => {
                const bid = a.dataset.bossId;
                const ramp = a.dataset.returnAmp || '';
                if (bid) a.href = `/admin/bosses/${bid}/edit?tab=${encodeURIComponent(tab)}${ramp}`;
            });
        });
    });

    // Quick-add map picker
    const mapPicker = document.getElementById('b-map-picker');
    const mapCsv = document.getElementById('b-map-csv');
    if (mapPicker && mapCsv) {
        mapPicker.addEventListener('change', () => {
            const val = mapPicker.value;
            if (!val) return;
            const existing = mapCsv.value.split(/[\s,;]+/).filter(Boolean);
            if (!existing.includes(val)) existing.push(val);
            mapCsv.value = existing.join(', ');
            mapPicker.value = '';
        });
    }

    // Dynamic remove row handler
    editorRoot.addEventListener('click', e => {
        if (e.target.classList.contains('js-remove-row')) {
            e.target.closest('.skill-row, .opt-row')?.remove();
        }
    });

    // Nạp danh sách Skill & Option từ JSON do server render sẵn
    let metaSkills = [];
    let metaOptions = [];
    try {
        const metaEl = document.getElementById('boss-form-options-data');
        if (metaEl) {
            const parsed = JSON.parse(metaEl.textContent || '{}');
            metaSkills = parsed.skills || [];
            metaOptions = parsed.options || [];
        }
    } catch (_) {}

    const escHtml = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const buildSkillOptionsHtml = selectedId => {
        if (!metaSkills.length) return '';
        return metaSkills.map(st =>
            `<option value="${st.id}" ${Number(selectedId) === Number(st.id) ? 'selected' : ''}>#${st.id} — ${escHtml(st.name)}</option>`
        ).join('');
    };

    const buildOptionSelectHtml = selectedId => {
        if (!metaOptions.length) return '';
        return metaOptions.map(ot =>
            `<option value="${ot.id}" ${Number(selectedId) === Number(ot.id) ? 'selected' : ''}>#${ot.id} — ${escHtml(ot.name)}</option>`
        ).join('');
    };

    // Add skill row (dropdown tên kỹ năng)
    const addSkillBtn = document.getElementById('btn-add-skill');
    const skillWrap = document.getElementById('skill-rows-wrap');
    if (addSkillBtn && skillWrap) {
        addSkillBtn.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'skill-row';
            row.style.cssText = 'display:grid;grid-template-columns:1.6fr 0.7fr 1fr auto;gap:8px;';
            row.innerHTML = metaSkills.length
                ? `<select class="form-input" name="skill_id[]" required>${buildSkillOptionsHtml(0)}</select>`
                : `<input class="form-input" type="number" name="skill_id[]" placeholder="Skill ID">`;
            row.innerHTML += `
                <input class="form-input" type="number" name="skill_level[]" value="7" placeholder="Level">
                <input class="form-input" type="number" name="skill_cd[]" placeholder="Cooldown ms (trống = mặc định)">
                <button type="button" class="btn btn--danger js-remove-row">&times;</button>
            `;
            skillWrap.appendChild(row);
        });
    }

    // Add drop option row (dropdown tên option)
    const optWrap = document.getElementById('opt-rows-wrap');
    const appendOptRow = (oid = '', omin = 0, omax = 0, orate = 100) => {
        if (!optWrap) return;
        const row = document.createElement('div');
        row.className = 'opt-row';
        row.style.cssText = 'display:grid;grid-template-columns:2fr 0.6fr 0.6fr 0.7fr auto;gap:8px;';
        row.innerHTML = metaOptions.length
            ? `<select class="form-input" name="opt_id[]">${buildOptionSelectHtml(oid)}</select>`
            : `<input class="form-input" type="number" name="opt_id[]" value="${escHtml(oid)}" placeholder="Option ID">`;
        row.innerHTML += `
            <input class="form-input" type="number" name="opt_min[]" value="${escHtml(omin)}" placeholder="Min">
            <input class="form-input" type="number" name="opt_max[]" value="${escHtml(omax)}" placeholder="Max">
            <input class="form-input" type="number" step="0.01" min="0.01" max="100" name="opt_rate[]" value="${escHtml(orate)}" placeholder="Tỷ lệ %" title="Tỷ lệ xuất hiện option này (%), trống/100 = chắc chắn có">
            <button type="button" class="btn btn--danger js-remove-row">&times;</button>
        `;
        optWrap.appendChild(row);
    };
    const addOptBtn = document.getElementById('btn-add-opt');
    if (addOptBtn && optWrap) {
        addOptBtn.addEventListener('click', () => appendOptRow('', 0, 0, 100));
    }

    // Inline edit drop row (Sửa / Hủy sửa ngay tại tab Vật phẩm rớt)
    const dropForm = document.getElementById('boss-drop-form');
    const dropTitle = document.getElementById('drop-form-title');
    const dropSubmit = document.getElementById('drop-form-submit');
    const cancelEditBtn = document.getElementById('btn-cancel-edit-drop');
    const resetDropForm = () => {
        if (!dropForm) return;
        dropForm.action = dropForm.dataset.createUrl;
        if (dropTitle) dropTitle.textContent = '+ Thêm dòng vật phẩm rớt';
        if (dropSubmit) dropSubmit.textContent = '+ Lưu dòng rớt đồ';
        if (cancelEditBtn) cancelEditBtn.hidden = true;
        dropForm.reset();
        const searchEl = document.getElementById('d-item-search');
        if (searchEl) searchEl.value = '';
        if (optWrap) optWrap.innerHTML = '';
    };
    if (cancelEditBtn) cancelEditBtn.addEventListener('click', resetDropForm);

    editorRoot.addEventListener('click', e => {
        const editBtn = e.target.closest('.js-edit-drop');
        if (!editBtn || !dropForm) return;
        try {
            const d = JSON.parse(editBtn.dataset.drop || '{}');
            dropForm.action = d.update_url;
            if (dropTitle) dropTitle.textContent = `Sửa dòng drop #${d.id}`;
            if (dropSubmit) dropSubmit.textContent = 'Cập nhật dòng drop';
            if (cancelEditBtn) cancelEditBtn.hidden = false;

            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
            setVal('d-group', d.group_code || 'FREE');
            setVal('d-item-id', d.item_id ?? '');
            setVal('d-item-search', d.item_id ? `#${d.item_id} ${d.item_name || ''}`.trim() : '');
            setVal('d-rate', d.rate_pct ?? '100.00');
            setVal('d-qmin', d.quantity_min ?? 1);
            setVal('d-qmax', d.quantity_max ?? 1);
            setVal('d-count', d.drop_count ?? 1);
            setVal('d-owner', d.owner_only ?? 1);
            setVal('d-note', d.note || '');

            if (optWrap) {
                optWrap.innerHTML = '';
                (d.options || []).forEach(op => {
                    if (Array.isArray(op) && op.length >= 1) {
                        const oid = op[0];
                        const omin = op[1] ?? 0;
                        const omax = op[2] ?? omin;
                        const orate = op[3] ?? 100;
                        appendOptRow(oid, omin, omax, orate);
                    }
                });
            }
            dropForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            console.error(err);
        }
    });

    // Item autocomplete in Drops tab
    const itemSearchInput = document.getElementById('d-item-search');
    const itemResults = document.getElementById('d-item-results');
    const itemIdInput = document.getElementById('d-item-id');
    if (itemSearchInput && itemResults && itemIdInput) {
        let sTimer = null;
        itemSearchInput.addEventListener('input', () => {
            clearTimeout(sTimer);
            const q = itemSearchInput.value.trim();
            sTimer = setTimeout(() => {
                fetch(`${itemSearchUrl}?q=${encodeURIComponent(q)}`, { credentials: 'same-origin' })
                    .then(r => r.ok ? r.json() : { items: [] })
                    .then(res => {
                        const list = res.items || [];
                        if (!list.length) { itemResults.hidden = true; return; }
                        itemResults.innerHTML = list.map(it => `
                            <div data-id="${it.id}" data-name="${String(it.name || '').replace(/"/g, '&quot;')}"
                                 style="display:flex;align-items:center;gap:8px;padding:7px 10px;cursor:pointer;border-bottom:1px solid rgba(255,255,255,.06);">
                                ${it.icon_id ? `<img src="${iconBase}${it.icon_id}" width="22" height="22" style="image-rendering:pixelated;">` : ''}
                                <span><strong>#${it.id}</strong> ${String(it.name || '')}</span>
                            </div>
                        `).join('');
                        itemResults.hidden = false;
                    })
                    .catch(() => { itemResults.hidden = true; });
            }, 220);
        });
        itemResults.addEventListener('click', e => {
            const pick = e.target.closest('[data-id]');
            if (!pick) return;
            itemIdInput.value = pick.dataset.id;
            itemSearchInput.value = `#${pick.dataset.id} ${pick.dataset.name}`;
            itemResults.hidden = true;
        });
    }
})();