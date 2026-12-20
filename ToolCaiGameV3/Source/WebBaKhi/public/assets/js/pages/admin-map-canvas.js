(function () {
    'use strict';

    const wrap = document.getElementById('map-canvas-card');
    const canvas = document.getElementById('map-preview-canvas');
    const root = document.getElementById('map-form-root');
    if (!wrap || !canvas || !root) return;

    const ctx = canvas.getContext('2d');
    const tileDataUrl = wrap.dataset.tileUrl || '';
    const saveTileUrl = wrap.dataset.saveTileUrl || '';
    const tilesetBase = wrap.dataset.tilesetBase || '/admin/maps/tileset/';
    const csrfToken = wrap.dataset.csrf || '';
    const iconBase = root.dataset.iconBase || '/admin/items/icon/x2/';

    const statusEl = document.getElementById('mc-status');
    const coordsEl = document.getElementById('mc-coords');
    const zoomEl = document.getElementById('mc-zoom');
    const selectedEl = document.getElementById('mc-selected');
    const dragModeEl = document.getElementById('mc-drag-mode');
    const snapEl = document.getElementById('mc-snap');
    const tilePickerEl = document.getElementById('mc-tile-picker');
    const tileIdInput = document.getElementById('mc-tile-id');
    const paletteEl = document.getElementById('mc-palette');
    const saveTilesBtn = document.getElementById('mc-save-tiles');

    const parseJson = (raw, fb) => { try { return JSON.parse(raw || '[]'); } catch { return fb; } };
    const mobNames = Object.create(null);
    parseJson(root.dataset.mobs, []).forEach(m => { mobNames[m.id] = m.name; });
    const npcNames = Object.create(null);
    parseJson(root.dataset.npcs, []).forEach(n => { npcNames[n.id] = n.name; });
    const npcAvatars = parseJson(wrap.dataset.npcAvatars, {});

    const avatarCache = new Map();
    const getNpcAvatarImg = npcId => {
        const avId = Number(npcAvatars[npcId] || 0);
        if (avId <= 0) return null;
        if (avatarCache.has(avId)) return avatarCache.get(avId);
        const img = new Image();
        const entry = { img, loaded: false, failed: false };
        img.onload = () => { entry.loaded = true; draw(); };
        img.onerror = () => { entry.failed = true; };
        img.src = iconBase.replace(/\/$/, '') + '/' + avId;
        avatarCache.set(avId, entry);
        return entry;
    };

    // Tileset ảnh thật: ưu tiên frame rời data/res/x2/{tileSetId}${tid} (PNG không đuôi)
    let tilesetImg = null;
    let tilesetLoaded = false;
    const frameCache = new Map();
    let useSplitFrames = false;
    let availableFrames = [];
    let rebuildQueued = false;

    let tileData = null;
    let solidTopSet = new Set();
    let offscreen = null;
    let mapW = 1200;
    let mapH = 600;
    let tileSize = 24;
    let hoverCell = null;

    let zoom = 0.7;
    let panX = 24;
    let panY = 24;

    let activeTool = 'select'; // 'select' | 'paint' | 'erase'
    let isPanning = false;
    let isPainting = false;
    let paintButton = 0;
    let dragTarget = null;
    let selected = null;
    let lastHighlightedRow = null;
    let lastX = 0;
    let lastY = 0;

    const layers = {
        tiles: true,
        solidTop: true,
        grid: false,
        waypoints: true,
        mobs: true,
        npcs: true,
    };

    const scheduleRebuild = () => {
        if (rebuildQueued) return;
        rebuildQueued = true;
        requestAnimationFrame(() => {
            rebuildQueued = false;
            buildOffscreenTiles();
            draw();
        });
    };

    const getWpInputs = () => ({
        names: document.querySelectorAll('input[name="wp_name[]"]'),
        minX: document.querySelectorAll('input[name="wp_min_x[]"]'),
        minY: document.querySelectorAll('input[name="wp_min_y[]"]'),
        maxX: document.querySelectorAll('input[name="wp_max_x[]"]'),
        maxY: document.querySelectorAll('input[name="wp_max_y[]"]'),
        goMap: document.querySelectorAll('input[name="wp_go_map[]"]'),
    });

    const getMobInputs = () => ({
        ids: document.querySelectorAll('select[name="mob_id[]"]'),
        hps: document.querySelectorAll('input[name="mob_hp[]"]'),
        xs: document.querySelectorAll('input[name="mob_x[]"]'),
        ys: document.querySelectorAll('input[name="mob_y[]"]'),
    });

    const getNpcInputs = () => ({
        ids: document.querySelectorAll('select[name="npc_id[]"]'),
        xs: document.querySelectorAll('input[name="npc_x[]"]'),
        ys: document.querySelectorAll('input[name="npc_y[]"]'),
    });

    const readFormWaypoints = () => {
        const f = getWpInputs();
        const out = [];
        f.names.forEach((el, i) => {
            const x1 = Number(f.minX[i]?.value || 0);
            const y1 = Number(f.minY[i]?.value || 0);
            const x2 = Number(f.maxX[i]?.value || x1 + tileSize);
            const y2 = Number(f.maxY[i]?.value || y1 + tileSize);
            out.push({
                index: i, name: el.value || 'Cổng', x1, y1,
                w: Math.max(12, x2 - x1), h: Math.max(12, y2 - y1),
                rawW: Math.max(1, x2 - x1), rawH: Math.max(1, y2 - y1),
                goMap: Number(f.goMap[i]?.value ?? -1),
            });
        });
        return out;
    };

    const readFormMobs = () => {
        const f = getMobInputs();
        const out = [];
        f.ids.forEach((el, i) => {
            const id = Number(el.value || 0);
            out.push({
                index: i, id,
                name: mobNames[id] || ('Mob #' + id),
                hp: Number(f.hps[i]?.value || 0),
                x: Number(f.xs[i]?.value || 0),
                y: Number(f.ys[i]?.value || 0),
            });
        });
        return out;
    };

    const readFormNpcs = () => {
        const f = getNpcInputs();
        const out = [];
        f.ids.forEach((el, i) => {
            const id = Number(el.value || 0);
            out.push({
                index: i, id,
                name: npcNames[id] || ('NPC #' + id),
                x: Number(f.xs[i]?.value || 0),
                y: Number(f.ys[i]?.value || 0),
            });
        });
        return out;
    };

    const snap = val => {
        const n = Math.round(val);
        return snapEl?.checked ? Math.round(n / tileSize) * tileSize : n;
    };

    const clampCoord = (val, max) => Math.max(0, Math.min(Math.max(0, max), val));

    const toWorld = (clientX, clientY) => {
        const rect = canvas.getBoundingClientRect();
        return { x: (clientX - rect.left - panX) / zoom, y: (clientY - rect.top - panY) / zoom };
    };

    const hitTest = (wx, wy) => {
        if (layers.npcs) {
            const npcs = readFormNpcs();
            for (let i = npcs.length - 1; i >= 0; i--) {
                const n = npcs[i];
                if (wx >= n.x - 12 && wx <= n.x + 12 && wy >= n.y - 30 && wy <= n.y + 4) {
                    return { kind: 'npc', index: n.index, x: n.x, y: n.y, w: 0, h: 0 };
                }
            }
        }
        if (layers.mobs) {
            const mobs = readFormMobs();
            for (let i = mobs.length - 1; i >= 0; i--) {
                const m = mobs[i];
                const dx = wx - m.x;
                const dy = wy - (m.y - 10);
                if (dx * dx + dy * dy <= 144) return { kind: 'mob', index: m.index, x: m.x, y: m.y, w: 0, h: 0 };
            }
        }
        if (layers.waypoints) {
            const wps = readFormWaypoints();
            for (let i = wps.length - 1; i >= 0; i--) {
                const w = wps[i];
                if (wx >= w.x1 - 4 && wx <= w.x1 + w.w + 4 && wy >= w.y1 - 4 && wy <= w.y1 + w.h + 4) {
                    return { kind: 'waypoint', index: w.index, x: w.x1, y: w.y1, w: w.rawW, h: w.rawH };
                }
            }
        }
        return null;
    };

    const updateSelectedStatus = () => {
        if (!selectedEl) return;
        if (!selected) { selectedEl.textContent = ''; return; }
        if (selected.kind === 'npc') {
            const n = readFormNpcs()[selected.index];
            selectedEl.textContent = n ? `Đang chọn: NPC ${n.name} (${n.x}, ${n.y})` : '';
        } else if (selected.kind === 'mob') {
            const m = readFormMobs()[selected.index];
            selectedEl.textContent = m ? `Đang chọn: #${m.id} ${m.name} (${m.x}, ${m.y})` : '';
        } else if (selected.kind === 'waypoint') {
            const w = readFormWaypoints()[selected.index];
            selectedEl.textContent = w ? `Đang chọn: Cổng ${w.name} (${w.x1}, ${w.y1})` : '';
        }
    };

    const clearRowHighlight = () => {
        if (lastHighlightedRow) {
            lastHighlightedRow.style.background = '';
            lastHighlightedRow.style.boxShadow = '';
            lastHighlightedRow = null;
        }
    };

    const highlightRow = (sel, switchTab) => {
        clearRowHighlight();
        if (!sel) return;
        const map = {
            waypoint: { tab: 'waypoints', tbody: 'wp-tbody' },
            mob: { tab: 'mobs', tbody: 'mob-tbody' },
            npc: { tab: 'npcs', tbody: 'npc-tbody' },
        };
        const info = map[sel.kind];
        if (!info) return;
        if (switchTab) document.querySelector(`.js-map-tab[data-tab="${info.tab}"]`)?.click();
        const row = document.getElementById(info.tbody)?.querySelectorAll('tr')[sel.index];
        if (row) {
            row.style.background = 'rgba(56, 189, 248, 0.14)';
            row.style.boxShadow = 'inset 3px 0 0 #38bdf8';
            lastHighlightedRow = row;
            if (switchTab) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    const applyMoveToForm = (target, newX, newY) => {
        const sx = clampCoord(newX, mapW);
        const sy = clampCoord(newY, mapH);
        if (target.kind === 'npc') {
            const f = getNpcInputs();
            if (f.xs[target.index]) f.xs[target.index].value = String(sx);
            if (f.ys[target.index]) f.ys[target.index].value = String(sy);
        } else if (target.kind === 'mob') {
            const f = getMobInputs();
            if (f.xs[target.index]) f.xs[target.index].value = String(sx);
            if (f.ys[target.index]) f.ys[target.index].value = String(sy);
        } else if (target.kind === 'waypoint') {
            const f = getWpInputs();
            const wx = clampCoord(sx, Math.max(0, mapW - target.w));
            const wy = clampCoord(sy, Math.max(0, mapH - target.h));
            if (f.minX[target.index]) f.minX[target.index].value = String(wx);
            if (f.minY[target.index]) f.minY[target.index].value = String(wy);
            if (f.maxX[target.index]) f.maxX[target.index].value = String(wx + target.w);
            if (f.maxY[target.index]) f.maxY[target.index].value = String(wy + target.h);
        }
        updateSelectedStatus();
    };

    const tileColor = tid => (tid <= 0 ? null : `hsl(${(tid * 37) % 360}, 26%, 32%)`);

    const frameUrl = (tileSetId, tid) => `${tilesetBase.replace(/\/$/, '')}/${tileSetId}?frame=${tid}`;

    const getSplitFrameImg = (tileSetId, tid) => {
        const key = `${tileSetId}_${tid}`;
        if (frameCache.has(key)) return frameCache.get(key);
        const img = new Image();
        const entry = { img, loaded: false, failed: false };
        img.onload = () => { entry.loaded = true; scheduleRebuild(); };
        img.onerror = () => { entry.failed = true; };
        img.src = frameUrl(tileSetId, tid);
        frameCache.set(key, entry);
        return entry;
    };

    const drawSingleTileOnOffscreen = (octx, tx, ty, tid) => {
        const px = tx * tileSize;
        const py = ty * tileSize;
        octx.clearRect(px, py, tileSize, tileSize);
        if (tid <= 0) return;

        let drawnReal = false;
        if (useSplitFrames && tileData && tileData.tileSetId > 0) {
            const fEntry = getSplitFrameImg(tileData.tileSetId, tid);
            if (fEntry && fEntry.loaded && !fEntry.failed) {
                octx.imageSmoothingEnabled = false;
                octx.drawImage(fEntry.img, px, py, tileSize, tileSize);
                drawnReal = true;
            }
        } else if (tilesetLoaded && tilesetImg) {
            const srcSize = tilesetImg.naturalWidth;
            const sy = (tid - 1) * srcSize;
            if (srcSize > 0 && sy >= 0 && sy + srcSize <= tilesetImg.naturalHeight) {
                octx.imageSmoothingEnabled = false;
                octx.drawImage(tilesetImg, 0, sy, srcSize, srcSize, px, py, tileSize, tileSize);
                drawnReal = true;
            }
        }

        if (!drawnReal) {
            const col = tileColor(tid);
            if (col) {
                octx.fillStyle = col;
                octx.fillRect(px, py, tileSize, tileSize);
                octx.strokeStyle = 'rgba(255,255,255,.08)';
                octx.strokeRect(px + 0.5, py + 0.5, tileSize - 1, tileSize - 1);
            }
        }

        if (layers.solidTop && solidTopSet.has(tid)) {
            octx.fillStyle = '#22c55e';
            octx.fillRect(px, py, tileSize, 3);
        }
    };

    const buildOffscreenTiles = () => {
        if (!tileData || !tileData.exists) { offscreen = null; return; }
        offscreen = document.createElement('canvas');
        offscreen.width = mapW;
        offscreen.height = mapH;
        const octx = offscreen.getContext('2d');
        for (let y = 0; y < tileData.height; y++) {
            const row = tileData.tiles[y] || [];
            for (let x = 0; x < tileData.width; x++) {
                drawSingleTileOnOffscreen(octx, x, y, row[x] || 0);
            }
        }
    };

    const setDirty = dirty => {
        if (saveTilesBtn) {
            saveTilesBtn.hidden = !dirty;
            saveTilesBtn.textContent = dirty ? 'Lưu địa hình *' : 'Lưu địa hình';
        }
    };

    const syncPaletteHighlight = tid => {
        if (!paletteEl) return;
        paletteEl.querySelectorAll('.js-mc-pal-item').forEach(btn => {
            const active = Number(btn.dataset.tid) === tid;
            btn.style.borderColor = active ? '#38bdf8' : 'rgba(255,255,255,.15)';
            btn.style.background = active ? 'rgba(56,189,248,.22)' : '#161b26';
        });
    };

    const renderPalette = () => {
        if (!paletteEl || !tileData || !availableFrames.length) return;
        const curTid = Number(tileIdInput?.value || 1);
        paletteEl.innerHTML = '';
        availableFrames.forEach(tid => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'js-mc-pal-item';
            btn.dataset.tid = String(tid);
            btn.title = `Tile #${tid}` + (solidTopSet.has(tid) ? ' (mặt đất rắn)' : '');
            btn.style.cssText = 'display:inline-flex;flex-direction:column;align-items:center;gap:2px;padding:3px;border-radius:6px;border:2px solid rgba(255,255,255,.15);background:#161b26;color:#cbd5e1;font-size:10px;cursor:pointer;';
            const img = document.createElement('img');
            img.src = frameUrl(tileData.tileSetId, tid);
            img.alt = `#${tid}`;
            img.loading = 'lazy';
            img.style.cssText = 'width:32px;height:32px;image-rendering:pixelated;display:block;';
            const lbl = document.createElement('span');
            lbl.textContent = String(tid) + (solidTopSet.has(tid) ? '•' : '');
            if (solidTopSet.has(tid)) lbl.style.color = '#4ade80';
            btn.appendChild(img);
            btn.appendChild(lbl);
            btn.addEventListener('click', () => {
                if (tileIdInput) tileIdInput.value = String(tid);
                syncPaletteHighlight(tid);
                if (activeTool !== 'paint') {
                    const paintBtn = wrap.querySelector('.js-mc-tool[data-tool="paint"]');
                    if (paintBtn) paintBtn.click();
                }
            });
            paletteEl.appendChild(btn);
        });
        syncPaletteHighlight(curTid);
    };

    const togglePaletteVisibility = () => {
        if (!paletteEl) return;
        const show = activeTool === 'paint' && availableFrames.length > 0;
        paletteEl.hidden = !show;
        paletteEl.style.display = show ? 'flex' : 'none';
    };

    const paintTileAt = (wx, wy, newTid) => {
        if (!tileData || !tileData.exists || !offscreen) return;
        const tx = Math.floor(wx / tileSize);
        const ty = Math.floor(wy / tileSize);
        if (tx < 0 || ty < 0 || tx >= tileData.width || ty >= tileData.height) return;
        if (tileData.tiles[ty][tx] === newTid) return;
        tileData.tiles[ty][tx] = newTid;
        drawSingleTileOnOffscreen(offscreen.getContext('2d'), tx, ty, newTid);
        setDirty(true);
        draw();
    };

    const computeBoundsFallback = () => {
        let maxX = 1200, maxY = 500;
        readFormWaypoints().forEach(w => { maxX = Math.max(maxX, w.x1 + w.w + 80); maxY = Math.max(maxY, w.y1 + w.h + 80); });
        readFormMobs().forEach(m => { maxX = Math.max(maxX, m.x + 80); maxY = Math.max(maxY, m.y + 80); });
        readFormNpcs().forEach(n => { maxX = Math.max(maxX, n.x + 80); maxY = Math.max(maxY, n.y + 80); });
        mapW = Math.ceil(maxX / tileSize) * tileSize;
        mapH = Math.ceil(maxY / tileSize) * tileSize;
    };

    const rectsOverlap = (a, b) => !(a.x + a.w < b.x || b.x + b.w < a.x || a.y + a.h < b.y || b.y + b.h < a.y);

    const drawSmartLabel = (text, anchorX, baseY, color, fontPx, placed, isSelected) => {
        const padX = 4, padY = 2;
        const tw = ctx.measureText(text).width;
        const boxW = tw + padX * 2, boxH = fontPx + padY * 2;
        const bx = Math.max(2, Math.min(mapW - boxW - 2, anchorX - boxW / 2));
        let by = Math.max(2, baseY - boxH);

        for (let tier = 0; tier < 4; tier++) {
            const box = { x: bx, y: by, w: boxW, h: boxH };
            if (!placed.some(p => rectsOverlap(box, p))) { placed.push(box); break; }
            by = Math.max(2, by - boxH - 2);
            if (tier === 3) placed.push({ x: bx, y: by, w: boxW, h: boxH });
        }

        ctx.fillStyle = isSelected ? 'rgba(14, 116, 144, 0.92)' : 'rgba(13, 17, 23, 0.80)';
        ctx.fillRect(bx, by, boxW, boxH);
        if (isSelected) {
            ctx.strokeStyle = '#38bdf8';
            ctx.lineWidth = 1 / zoom;
            ctx.strokeRect(bx, by, boxW, boxH);
        }
        ctx.fillStyle = color;
        ctx.fillText(text, bx + padX, by + boxH - padY - 1);
    };

    const draw = () => {
        const dpr = window.devicePixelRatio || 1;
        const cw = canvas.clientWidth || 800;
        const ch = canvas.clientHeight || 380;
        if (canvas.width !== Math.round(cw * dpr) || canvas.height !== Math.round(ch * dpr)) {
            canvas.width = Math.round(cw * dpr);
            canvas.height = Math.round(ch * dpr);
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.fillStyle = '#0d1117';
        ctx.fillRect(0, 0, cw, ch);

        ctx.save();
        ctx.translate(panX, panY);
        ctx.scale(zoom, zoom);

        ctx.fillStyle = '#131926';
        ctx.fillRect(0, 0, mapW, mapH);
        ctx.strokeStyle = 'rgba(255,255,255,.22)';
        ctx.lineWidth = 1 / zoom;
        ctx.strokeRect(0, 0, mapW, mapH);

        if (layers.tiles && offscreen) {
            ctx.imageSmoothingEnabled = false;
            ctx.drawImage(offscreen, 0, 0);
        }

        if (layers.grid || activeTool === 'paint' || activeTool === 'erase') {
            ctx.strokeStyle = activeTool === 'select' ? 'rgba(255,255,255,.07)' : 'rgba(255,255,255,.14)';
            ctx.lineWidth = 1 / zoom;
            ctx.beginPath();
            for (let x = tileSize; x < mapW; x += tileSize) { ctx.moveTo(x, 0); ctx.lineTo(x, mapH); }
            for (let y = tileSize; y < mapH; y += tileSize) { ctx.moveTo(0, y); ctx.lineTo(mapW, y); }
            ctx.stroke();
        }

        if ((activeTool === 'paint' || activeTool === 'erase') && hoverCell && tileData && tileData.exists) {
            const { tx, ty } = hoverCell;
            if (tx >= 0 && ty >= 0 && tx < tileData.width && ty < tileData.height) {
                ctx.fillStyle = activeTool === 'erase' ? 'rgba(244, 63, 94, 0.28)' : 'rgba(56, 189, 248, 0.28)';
                ctx.strokeStyle = activeTool === 'erase' ? '#f43f5e' : '#38bdf8';
                ctx.lineWidth = 2 / zoom;
                ctx.fillRect(tx * tileSize, ty * tileSize, tileSize, tileSize);
                ctx.strokeRect(tx * tileSize, ty * tileSize, tileSize, tileSize);
            }
        }

        const fontPx = Math.max(9, Math.round(11 / Math.sqrt(zoom)));
        ctx.font = `600 ${fontPx}px system-ui, sans-serif`;
        const labelsToDraw = [];
        const isSel = (kind, index) => selected && selected.kind === kind && selected.index === index;

        if (layers.waypoints) {
            readFormWaypoints().forEach(w => {
                const sel = isSel('waypoint', w.index);
                ctx.fillStyle = sel ? 'rgba(56, 189, 248, 0.40)' : 'rgba(56, 189, 248, 0.25)';
                ctx.strokeStyle = sel ? '#ffffff' : '#38bdf8';
                ctx.lineWidth = (sel ? 2.5 : 2) / zoom;
                ctx.fillRect(w.x1, w.y1, w.w, w.h);
                ctx.strokeRect(w.x1, w.y1, w.w, w.h);
                labelsToDraw.push({ text: `${w.name} → #${w.goMap}`, ax: w.x1 + w.w / 2, by: w.y1 - 4, color: '#bae6fd', sel });
            });
        }

        if (layers.mobs) {
            readFormMobs().forEach(m => {
                const sel = isSel('mob', m.index);
                ctx.fillStyle = '#f43f5e';
                ctx.beginPath();
                ctx.arc(m.x, m.y - 10, 8, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = sel ? '#38bdf8' : '#fff';
                ctx.lineWidth = (sel ? 3 : 1) / zoom;
                ctx.stroke();
                labelsToDraw.push({ text: `#${m.id} ${m.name}`, ax: m.x, by: m.y - 22, color: '#fecdd3', sel });
            });
        }

        if (layers.npcs) {
            readFormNpcs().forEach(n => {
                const sel = isSel('npc', n.index);
                const av = getNpcAvatarImg(n.id);
                if (av && av.loaded && !av.failed) {
                    const iw = av.img.naturalWidth || 24, ih = av.img.naturalHeight || 24;
                    const scale = Math.min(26 / ih, 26 / iw);
                    const dw = Math.round(iw * scale), dh = Math.round(ih * scale);
                    ctx.drawImage(av.img, n.x - dw / 2, n.y - dh, dw, dh);
                    if (sel) {
                        ctx.strokeStyle = '#38bdf8';
                        ctx.lineWidth = 2.5 / zoom;
                        ctx.strokeRect(n.x - dw / 2 - 2, n.y - dh - 2, dw + 4, dh + 4);
                    }
                    labelsToDraw.push({ text: `NPC ${n.name}`, ax: n.x, by: n.y - dh - 5, color: '#fef08a', sel });
                } else {
                    ctx.fillStyle = '#facc15';
                    ctx.fillRect(n.x - 8, n.y - 26, 16, 26);
                    ctx.strokeStyle = sel ? '#38bdf8' : '#111827';
                    ctx.lineWidth = (sel ? 3 : 1.5) / zoom;
                    ctx.strokeRect(n.x - 8, n.y - 26, 16, 26);
                    labelsToDraw.push({ text: `NPC ${n.name}`, ax: n.x, by: n.y - 30, color: '#fef08a', sel });
                }
            });
        }

        const placed = [];
        labelsToDraw
            .sort((a, b) => (a.sel === b.sel ? a.ax - b.ax : (a.sel ? 1 : -1)))
            .forEach(l => drawSmartLabel(l.text, l.ax, l.by, l.color, fontPx, placed, l.sel));

        ctx.restore();
        if (zoomEl) zoomEl.textContent = Math.round(zoom * 100) + '%';
        updateSelectedStatus();
    };

    const fitView = () => {
        const cw = canvas.clientWidth || 800, ch = canvas.clientHeight || 380;
        zoom = Math.max(0.2, Math.min(2, Math.min((cw - 32) / mapW, (ch - 32) / mapH)));
        panX = Math.round((cw - mapW * zoom) / 2);
        panY = Math.round((ch - mapH * zoom) / 2);
        draw();
    };

    const updateStatusText = () => {
        if (!statusEl || !tileData || !tileData.exists) return;
        const topInfo = solidTopSet.size > 0 ? ` · ${solidTopSet.size} loại mặt đất rắn` : '';
        const imgInfo = useSplitFrames
            ? ` · Tileset #${tileData.tileSetId} (${availableFrames.length} ảnh gạch)`
            : (tilesetLoaded ? ` · Tileset #${tileData.tileSetId} (strip)` : ` · Tileset #${tileData.tileSetId} (màu dự phòng)`);
        statusEl.textContent = `Lưới gạch: ${tileData.width}×${tileData.height} ô (${mapW}×${mapH} px)${topInfo}${imgInfo}`;
    };

    const loadStripTileset = tileSetId => {
        if (!tileSetId || tileSetId <= 0) return;
        const img = new Image();
        img.onload = () => {
            tilesetImg = img;
            tilesetLoaded = true;
            buildOffscreenTiles();
            updateStatusText();
            draw();
        };
        img.onerror = () => { tilesetLoaded = false; updateStatusText(); };
        img.src = tilesetBase.replace(/\/$/, '') + '/' + tileSetId;
    };

    wrap.querySelectorAll('.js-mc-tool').forEach(btn => {
        btn.addEventListener('click', () => {
            activeTool = btn.dataset.tool || 'select';
            wrap.querySelectorAll('.js-mc-tool').forEach(b => {
                b.classList.toggle('btn--primary', b === btn);
                b.classList.toggle('btn--ghost', b !== btn);
            });
            if (tilePickerEl) tilePickerEl.hidden = activeTool !== 'paint';
            togglePaletteVisibility();
            canvas.style.cursor = activeTool === 'select' ? 'grab' : 'crosshair';
            draw();
        });
    });

    tileIdInput?.addEventListener('input', () => syncPaletteHighlight(Number(tileIdInput.value || 1)));

    saveTilesBtn?.addEventListener('click', async () => {
        if (!tileData || !tileData.exists || !saveTileUrl) return;
        saveTilesBtn.disabled = true;
        try {
            const res = await fetch(saveTileUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ _csrf: csrfToken, width: tileData.width, height: tileData.height, tiles: tileData.tiles }),
            });
            const json = await res.json();
            if (json && json.ok) {
                setDirty(false);
                if (statusEl) statusEl.textContent = json.message || 'Đã lưu địa hình thành công.';
            } else {
                alert((json && json.error) ? json.error : 'Lưu địa hình thất bại.');
            }
        } catch {
            alert('Lỗi kết nối khi lưu địa hình.');
        } finally {
            saveTilesBtn.disabled = false;
        }
    });

    wrap.querySelectorAll('.js-mc-layer').forEach(cb => {
        cb.addEventListener('change', () => {
            layers[cb.dataset.layer] = cb.checked;
            if (cb.dataset.layer === 'solidTop') buildOffscreenTiles();
            draw();
        });
    });
    document.getElementById('mc-zoom-in')?.addEventListener('click', () => { zoom = Math.min(3, zoom * 1.25); draw(); });
    document.getElementById('mc-zoom-out')?.addEventListener('click', () => { zoom = Math.max(0.2, zoom / 1.25); draw(); });
    document.getElementById('mc-fit')?.addEventListener('click', fitView);

    canvas.addEventListener('contextmenu', e => {
        if (activeTool === 'paint' || activeTool === 'erase') e.preventDefault();
    });

    canvas.addEventListener('wheel', e => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.15 : 1 / 1.15;
        const rect = canvas.getBoundingClientRect();
        const mx = e.clientX - rect.left, my = e.clientY - rect.top;
        const newZoom = Math.max(0.2, Math.min(3, zoom * factor));
        panX = mx - ((mx - panX) / zoom) * newZoom;
        panY = my - ((my - panY) / zoom) * newZoom;
        zoom = newZoom;
        draw();
    }, { passive: false });

    canvas.addEventListener('mousedown', e => {
        const w = toWorld(e.clientX, e.clientY);
        if (activeTool === 'paint' || activeTool === 'erase') {
            if (!tileData || !tileData.exists) return;
            isPainting = true;
            paintButton = e.button;
            const tid = (activeTool === 'erase' || e.button === 2) ? 0 : Math.max(1, Math.min(255, Number(tileIdInput?.value || 1)));
            paintTileAt(w.x, w.y, tid);
            return;
        }
        if (e.button !== 0) return;
        const hit = hitTest(w.x, w.y);
        if (hit && dragModeEl?.checked) {
            selected = { kind: hit.kind, index: hit.index };
            dragTarget = { kind: hit.kind, index: hit.index, offsetX: hit.x - w.x, offsetY: hit.y - w.y, w: hit.w, h: hit.h, startClientX: e.clientX, startClientY: e.clientY, moved: false };
            canvas.style.cursor = 'move';
            highlightRow(selected, false);
            draw();
            return;
        }
        if (hit && !dragModeEl?.checked) {
            selected = { kind: hit.kind, index: hit.index };
            highlightRow(selected, true);
            draw();
            return;
        }
        isPanning = true;
        lastX = e.clientX;
        lastY = e.clientY;
        canvas.style.cursor = 'grabbing';
    });

    canvas.addEventListener('mouseleave', () => {
        hoverCell = null;
        if (activeTool !== 'select') draw();
    });

    window.addEventListener('mousemove', e => {
        const w = toWorld(e.clientX, e.clientY);
        const tx = Math.floor(Math.round(w.x) / tileSize);
        const ty = Math.floor(Math.round(w.y) / tileSize);
        if (e.target === canvas) {
            hoverCell = { tx, ty };
            if (coordsEl) {
                const wx = Math.round(w.x), wy = Math.round(w.y);
                const tid = (tileData && tileData.exists && tileData.tiles[ty] && tileData.tiles[ty][tx] !== undefined) ? tileData.tiles[ty][tx] : null;
                coordsEl.textContent = tid !== null ? `x: ${wx}, y: ${wy} (ô ${tx}, ${ty} | tile #${tid})` : `x: ${wx}, y: ${wy} (ô ${tx}, ${ty})`;
            }
        }
        if (isPainting) {
            const tid = (activeTool === 'erase' || paintButton === 2) ? 0 : Math.max(1, Math.min(255, Number(tileIdInput?.value || 1)));
            paintTileAt(w.x, w.y, tid);
            return;
        }
        if (dragTarget) {
            if (Math.abs(e.clientX - dragTarget.startClientX) > 3 || Math.abs(e.clientY - dragTarget.startClientY) > 3) dragTarget.moved = true;
            applyMoveToForm(dragTarget, snap(w.x + dragTarget.offsetX), snap(w.y + dragTarget.offsetY));
            draw();
            return;
        }
        if (isPanning) {
            panX += e.clientX - lastX;
            panY += e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            draw();
            return;
        }
        if (e.target === canvas) {
            if (activeTool !== 'select') { canvas.style.cursor = 'crosshair'; draw(); }
            else {
                const hoverHit = hitTest(w.x, w.y);
                canvas.style.cursor = (hoverHit && dragModeEl?.checked) ? 'move' : (hoverHit ? 'pointer' : 'grab');
            }
        }
    });

    window.addEventListener('mouseup', () => {
        isPainting = false;
        if (dragTarget) {
            const wasClick = !dragTarget.moved;
            const sel = { kind: dragTarget.kind, index: dragTarget.index };
            dragTarget = null;
            canvas.style.cursor = 'grab';
            if (wasClick) highlightRow(sel, true);
            draw();
            return;
        }
        isPanning = false;
        if (activeTool === 'select') canvas.style.cursor = 'grab';
    });

    window.addEventListener('keydown', e => {
        if (!selected || activeTool !== 'select') return;
        const tag = (document.activeElement?.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'select' || tag === 'textarea') return;
        const step = e.shiftKey ? tileSize : 1;
        let dx = 0, dy = 0;
        if (e.key === 'ArrowLeft') dx = -step;
        else if (e.key === 'ArrowRight') dx = step;
        else if (e.key === 'ArrowUp') dy = -step;
        else if (e.key === 'ArrowDown') dy = step;
        else if (e.key === 'Escape') { selected = null; clearRowHighlight(); draw(); return; }
        else return;
        e.preventDefault();
        if (selected.kind === 'npc') {
            const n = readFormNpcs()[selected.index];
            if (n) applyMoveToForm({ kind: 'npc', index: selected.index, w: 0, h: 0 }, n.x + dx, n.y + dy);
        } else if (selected.kind === 'mob') {
            const m = readFormMobs()[selected.index];
            if (m) applyMoveToForm({ kind: 'mob', index: selected.index, w: 0, h: 0 }, m.x + dx, m.y + dy);
        } else if (selected.kind === 'waypoint') {
            const wp = readFormWaypoints()[selected.index];
            if (wp) applyMoveToForm({ kind: 'waypoint', index: selected.index, w: wp.rawW, h: wp.rawH }, wp.x1 + dx, wp.y1 + dy);
        }
        draw();
    });

    const mainForm = document.getElementById('map-main-form');
    mainForm?.addEventListener('input', () => draw());
    mainForm?.addEventListener('change', () => draw());
    mainForm?.addEventListener('click', e => {
        if (e.target.closest('.js-del-row')) { selected = null; clearRowHighlight(); setTimeout(draw, 10); }
    });
    ['btn-add-wp', 'btn-add-mob', 'btn-add-npc'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', () => setTimeout(draw, 10));
    });
    window.addEventListener('resize', draw);

    const init = async () => {
        if (!tileDataUrl) { computeBoundsFallback(); fitView(); return; }
        try {
            const res = await fetch(tileDataUrl);
            const json = await res.json();
            if (json && json.exists) {
                tileData = json;
                tileSize = json.tileSize || 24;
                solidTopSet = new Set(Array.isArray(json.solidTop) ? json.solidTop : []);
                availableFrames = Array.isArray(json.tileFrames) ? json.tileFrames : [];
                useSplitFrames = availableFrames.length > 0;
                mapW = json.width * tileSize;
                mapH = json.height * tileSize;
                buildOffscreenTiles();
                renderPalette();
                togglePaletteVisibility();
                updateStatusText();
                if (!useSplitFrames && json.hasTilesetStrip && json.tileSetId > 0) {
                    loadStripTileset(json.tileSetId);
                }
            } else {
                computeBoundsFallback();
                if (statusEl) statusEl.textContent = (json && json.error) ? json.error : 'Chưa có tile_map_data — đang vẽ theo tọa độ JSON.';
            }
        } catch {
            computeBoundsFallback();
            if (statusEl) statusEl.textContent = 'Không tải được tile_map_data — đang vẽ theo tọa độ JSON.';
        }
        fitView();
    };
    init();
})();