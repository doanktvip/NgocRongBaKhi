(function () {
    'use strict';
    // ==================== 0. MODAL XÁC NHẬN XÓA (DÙNG CHUNG confirm-modal.js) ====================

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

    const drawChar = (canvas, partData, cf, dir, layerMode = 1) => {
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
        if (Number(layerMode) === 0) {
            draw(legImg, legPi, info[1]); draw(bodyImg, bodyPi, info[2]); draw(headImg, headPi, info[0]);
        } else {
            draw(headImg, headPi, info[0]); draw(legImg, legPi, info[1]); draw(bodyImg, bodyPi, info[2]);
        }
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
                    .then(d => { if (d) drawChar(c, d, 0, 1, c.dataset.layerMode ?? 1); })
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
        const inLayer = document.getElementById('n-layer-mode');
        const inRenderType = document.getElementById('n-render-type');
        const inAv = document.getElementById('n-avatar'), avImg = document.getElementById('n-avatar-preview');
        const staticSection = document.getElementById('n-static-icons-section');
        const staticHidden = document.getElementById('n-icon-ids-json');
        const staticList = document.getElementById('n-static-icons-list');
        const addStaticBtn = document.getElementById('n-add-static-icon-btn');
        const poseControls = document.getElementById('ns-pose-controls');
        const staticFrameControls = document.getElementById('ns-static-frame-controls');
        const staticFrameLabel = document.getElementById('ns-static-frame-label');
        const staticPrevBtn = document.getElementById('btn-ns-static-prev');
        const staticNextBtn = document.getElementById('btn-ns-static-next');
        const getLayerMode = () => Number(inLayer ? inLayer.value : 1);
        const getRenderType = () => (inRenderType ? inRenderType.value : 'character');

        let curData = null, curPose = 'stand', curDir = 1, pIdx = 0, timer = null;
        let staticIcons = [];
        let activeStaticIdx = 0;
        let isStaticPreview = false;
        let staticDrawSeq = 0;

        const initStaticIcons = () => {
            const raw = (staticHidden ? staticHidden.value : '').trim();
            if (!raw) { staticIcons = []; return; }
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    staticIcons = parsed.map(v => String(v ?? '').trim()).filter(v => /^\d+$/.test(v) && Number(v) > 0);
                    return;
                }
            } catch (_) {
                // Fallback cho chuỗi phân tách bằng dấu phẩy / khoảng trắng
            }
            staticIcons = raw.split(/[\s,;]+/).map(v => v.trim()).filter(v => /^\d+$/.test(v) && Number(v) > 0);
        };

        const getValidStaticIds = () => staticIcons
            .map(v => Number(v))
            .filter(v => Number.isInteger(v) && v > 0 && v <= 999999);

        const syncStaticHidden = () => {
            if (!staticHidden) return;
            const valid = getValidStaticIds();
            staticHidden.value = valid.length > 0 ? JSON.stringify(valid) : '';
        };

        const updateStaticSectionHighlight = () => {
            if (!staticSection) return;
            const isStatic = getRenderType() === 'static_icon';
            staticSection.style.borderColor = isStatic ? 'var(--accent, #ea580c)' : 'var(--border-strong)';
            staticSection.style.background = isStatic ? 'rgba(234,88,12,.06)' : 'rgba(255,255,255,.02)';
            staticSection.style.opacity = isStatic ? '1' : '0.82';
        };

        const drawStaticIcon = (targetCanvas, img) => {
            if (!targetCanvas) return;
            const ctx = targetCanvas.getContext('2d');
            ctx.clearRect(0, 0, targetCanvas.width, targetCanvas.height);
            ctx.imageSmoothingEnabled = false;
            if (!img || !img.naturalWidth || !img.naturalHeight) return;
            const pad = 16;
            const maxW = targetCanvas.width - pad * 2;
            const maxH = targetCanvas.height - pad * 2;
            const scale = Math.min(4, maxW / img.naturalWidth, maxH / img.naturalHeight);
            const drawW = Math.max(1, Math.round(img.naturalWidth * scale));
            const drawH = Math.max(1, Math.round(img.naturalHeight * scale));
            const x = Math.round((targetCanvas.width - drawW) / 2);
            const y = Math.round(targetCanvas.height - pad - drawH);
            ctx.drawImage(img, x, y, drawW, drawH);
        };

        const renderStaticList = (focusIndex = -1) => {
            if (!staticList) return;
            staticList.innerHTML = '';
            if (staticIcons.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'u-muted u-text-xs';
                empty.textContent = 'Chưa có ảnh tĩnh nào. Bấm "+ Thêm ảnh" để cấu hình.';
                staticList.appendChild(empty);
                syncStaticHidden();
                return;
            }
            staticIcons.forEach((val, i) => {
                const row = document.createElement('div');
                row.dataset.sidx = String(i);
                row.style.cssText = 'display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:6px 8px;border-radius:8px;background:rgba(255,255,255,.03);border:1px solid var(--border);';

                const badge = document.createElement('span');
                badge.className = 'badge tabular';
                badge.textContent = `#${i}`;

                const thumbWrap = document.createElement('div');
                thumbWrap.style.cssText = 'width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:6px;background:rgba(255,255,255,.05);flex-shrink:0;';
                const img = document.createElement('img');
                img.className = 'js-static-thumb';
                img.alt = `Giai đoạn #${i}`;
                img.width = 40;
                img.height = 40;
                img.style.cssText = 'width:40px;height:40px;object-fit:contain;image-rendering:pixelated;';
                const numVal = Number(val);
                if (Number.isInteger(numVal) && numVal > 0) {
                    img.src = `${iconBase}${numVal}`;
                } else {
                    img.style.display = 'none';
                }
                thumbWrap.appendChild(img);

                const input = document.createElement('input');
                input.type = 'number';
                input.min = '1';
                input.max = '999999';
                input.className = 'form-input tabular js-static-icon-input';
                input.placeholder = 'Icon ID (VD: 265)';
                input.value = String(val);
                input.style.cssText = 'width:140px;flex:1;min-width:110px;';

                const btnUp = document.createElement('button');
                btnUp.type = 'button';
                btnUp.className = 'btn btn--ghost btn--xs js-static-up';
                btnUp.textContent = '↑';
                btnUp.title = 'Đưa lên trên';
                btnUp.disabled = i === 0;

                const btnDown = document.createElement('button');
                btnDown.type = 'button';
                btnDown.className = 'btn btn--ghost btn--xs js-static-down';
                btnDown.textContent = '↓';
                btnDown.title = 'Đưa xuống dưới';
                btnDown.disabled = i === staticIcons.length - 1;

                const btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.className = 'btn btn--danger btn--xs js-static-del';
                btnDel.textContent = 'Xóa';

                row.append(badge, thumbWrap, input, btnUp, btnDown, btnDel);
                staticList.appendChild(row);
            });
            syncStaticHidden();
            if (focusIndex >= 0) {
                const targetInput = staticList.querySelector(`[data-sidx="${focusIndex}"] .js-static-icon-input`);
                if (targetInput) targetInput.focus();
            }
        };

        setInterval(() => {
            if (isStaticPreview || !curData) return;
            const seq = POSES[curPose] || [0]; pIdx = (pIdx + 1) % seq.length;
            drawChar(canvas, curData, seq[pIdx], curDir, getLayerMode());
        }, 280);

        const refresh = () => {
            updateStaticSectionHighlight();
            const validIds = getValidStaticIds();
            const useStatic = getRenderType() === 'static_icon' && validIds.length > 0;
            isStaticPreview = useStatic;

            if (useStatic) {
                if (activeStaticIdx >= validIds.length) activeStaticIdx = 0;
                if (activeStaticIdx < 0) activeStaticIdx = validIds.length - 1;
                if (poseControls) { poseControls.hidden = true; poseControls.style.display = 'none'; }
                if (staticFrameControls) {
                    const showNav = validIds.length > 1;
                    staticFrameControls.hidden = !showNav;
                    staticFrameControls.style.display = showNav ? 'flex' : 'none';
                }
                if (staticFrameLabel) staticFrameLabel.textContent = `Giai đoạn ${activeStaticIdx + 1} / ${validIds.length}`;
                const iconId = validIds[activeStaticIdx];
                if (caption) {
                    caption.textContent = validIds.length > 1
                        ? `Ảnh tĩnh #${iconId} (Giai đoạn #${activeStaticIdx})`
                        : `Ảnh tĩnh #${iconId}`;
                }
                const seqId = ++staticDrawSeq;
                loadImg(`${iconBase}${iconId}`).then(img => {
                    if (seqId !== staticDrawSeq || !isStaticPreview) return;
                    drawStaticIcon(canvas, img);
                });
                return;
            }

            if (poseControls) { poseControls.hidden = false; poseControls.style.display = 'flex'; }
            if (staticFrameControls) { staticFrameControls.hidden = true; staticFrameControls.style.display = 'none'; }
            const h = inH?.value ?? -1, b = inB?.value ?? -1, l = inL?.value ?? -1;
            if (caption) caption.textContent = `Head: ${h} · Body: ${b} · Leg: ${l}`;
            fetchPartData(partBase, 0, h, b, l).then(d => {
                if (d && !isStaticPreview) {
                    curData = d;
                    drawChar(canvas, d, (POSES[curPose] || [0])[0], curDir, getLayerMode());
                }
            });
        };

        if (addStaticBtn) {
            addStaticBtn.addEventListener('click', () => {
                if (staticIcons.length >= 50) return;
                staticIcons.push('');
                renderStaticList(staticIcons.length - 1);
            });
        }

        if (staticList) {
            const onStaticInput = e => {
                const input = e.target instanceof Element ? e.target.closest('.js-static-icon-input') : null;
                if (!input) return;
                const row = input.closest('[data-sidx]');
                if (!row) return;
                const idx = Number(row.dataset.sidx);
                if (Number.isNaN(idx) || idx < 0 || idx >= staticIcons.length) return;
                const rawVal = input.value.trim();
                staticIcons[idx] = rawVal;
                const thumb = row.querySelector('.js-static-thumb');
                const numVal = Number(rawVal);
                if (thumb) {
                    if (Number.isInteger(numVal) && numVal > 0 && numVal <= 999999) {
                        thumb.src = `${iconBase}${numVal}`;
                        thumb.style.display = '';
                    } else {
                        thumb.removeAttribute('src');
                        thumb.style.display = 'none';
                    }
                }
                syncStaticHidden();
                clearTimeout(timer);
                timer = setTimeout(refresh, 180);
            };
            staticList.addEventListener('input', onStaticInput);
            staticList.addEventListener('change', onStaticInput);

            staticList.addEventListener('click', e => {
                const el = e.target instanceof Element ? e.target : null;
                if (!el) return;
                const row = el.closest('[data-sidx]');
                if (!row) return;
                const idx = Number(row.dataset.sidx);
                if (Number.isNaN(idx) || idx < 0 || idx >= staticIcons.length) return;
                if (el.closest('.js-static-up') && idx > 0) {
                    const tmp = staticIcons[idx - 1];
                    staticIcons[idx - 1] = staticIcons[idx];
                    staticIcons[idx] = tmp;
                    renderStaticList();
                    refresh();
                } else if (el.closest('.js-static-down') && idx < staticIcons.length - 1) {
                    const tmp = staticIcons[idx + 1];
                    staticIcons[idx + 1] = staticIcons[idx];
                    staticIcons[idx] = tmp;
                    renderStaticList();
                    refresh();
                } else if (el.closest('.js-static-del')) {
                    staticIcons.splice(idx, 1);
                    if (activeStaticIdx >= staticIcons.length) activeStaticIdx = Math.max(0, staticIcons.length - 1);
                    renderStaticList();
                    refresh();
                }
            });
        }

        if (staticPrevBtn) {
            staticPrevBtn.addEventListener('click', () => {
                const validIds = getValidStaticIds();
                if (validIds.length <= 1) return;
                activeStaticIdx = (activeStaticIdx - 1 + validIds.length) % validIds.length;
                refresh();
            });
        }
        if (staticNextBtn) {
            staticNextBtn.addEventListener('click', () => {
                const validIds = getValidStaticIds();
                if (validIds.length <= 1) return;
                activeStaticIdx = (activeStaticIdx + 1) % validIds.length;
                refresh();
            });
        }

        if (inRenderType) {
            inRenderType.addEventListener('change', () => {
                activeStaticIdx = 0;
                refresh();
            });
        }

        [inH, inB, inL].forEach(el => el && el.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 220); }));
        if (inLayer) inLayer.addEventListener('change', () => {
            if (!isStaticPreview && curData) drawChar(canvas, curData, (POSES[curPose] || [0])[pIdx], curDir, getLayerMode());
        });
        if (inAv && avImg) inAv.addEventListener('input', () => {
            const v = Number(inAv.value || 0);
            if (v > 0) { avImg.src = `${iconBase}${v}`; avImg.style.display = ''; } else { avImg.style.display = 'none'; }
        });
        initStaticIcons();
        renderStaticList();
        refresh();
        document.querySelectorAll('.js-ns-pose').forEach(btn => btn.addEventListener('click', () => {
            curPose = btn.dataset.pose || 'stand'; pIdx = 0;
            document.querySelectorAll('.js-ns-pose').forEach(x => { x.classList.toggle('btn--primary', x === btn); x.classList.toggle('btn--ghost', x !== btn); });
            if (!isStaticPreview && curData) drawChar(canvas, curData, (POSES[curPose] || [0])[0], curDir, getLayerMode());
        }));
        document.getElementById('btn-ns-flip')?.addEventListener('click', () => {
            curDir = curDir === 1 ? -1 : 1;
            if (!isStaticPreview && curData) drawChar(canvas, curData, (POSES[curPose] || [0])[pIdx], curDir, getLayerMode());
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
    const esc = window.escapeHtml || (s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));

    let metaOptions = [];
    try { metaOptions = (JSON.parse(document.getElementById('ns-shop-options-data')?.textContent || '{}')).options || []; } catch (err) { console.error('[admin-npcs-shops] Lỗi parse options JSON:', err); }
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