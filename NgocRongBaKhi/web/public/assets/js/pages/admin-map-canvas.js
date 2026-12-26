(function () {
    'use strict';

    const wrap = document.getElementById('map-canvas-card');
    const canvas = document.getElementById('map-preview-canvas');
    const root = document.getElementById('map-form-root');
    if (!wrap || !canvas || !root) return;
    if (typeof window.createAdminMapRenderer !== 'function') {
        console.error('[admin-map-canvas] Thiếu module window.createAdminMapRenderer (kiểm tra script admin-map-renderer.js).');
        return;
    }

    const ctx = canvas.getContext('2d');
    const tileDataUrl = wrap.dataset.tileUrl || '';
    const tilesetBase = wrap.dataset.tilesetBase || '/admin/maps/tileset/';
    const iconBase = root.dataset.iconBase || '/admin/items/icon/x2/';

    const statusEl = document.getElementById('mc-status');
    const coordsEl = document.getElementById('mc-coords');
    const zoomEl = document.getElementById('mc-zoom');
    const selectedEl = document.getElementById('mc-selected');
    const dragModeEl = document.getElementById('mc-drag-mode');
    const snapEl = document.getElementById('mc-snap');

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

    let tilesetImg = null;
    let tilesetLoaded = false;
    let frameDataMap = Object.create(null);
    let useSplitFrames = false;
    let availableFrames = [];
    let rebuildQueued = false;

    let tileData = null;
    let solidTopSet = new Set();
    let mapW = 1200;
    let mapH = 600;
    let tileSize = 24;

    let zoom = 0.7;
    let panX = 24;
    let panY = 24;

    let isPanning = false;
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

    const scheduleRebuild = () => {
        if (rebuildQueued) return;
        rebuildQueued = true;
        requestAnimationFrame(() => {
            rebuildQueued = false;
            renderer.buildOffscreenTiles();
            renderer.draw();
        });
    };

    const renderer = window.createAdminMapRenderer({
        canvas,
        ctx,
        zoomEl,
        getState: () => ({
            tileData,
            tileSize,
            mapW,
            mapH,
            zoom,
            panX,
            panY,
            layers,
            selected,
            useSplitFrames,
            frameDataMap,
            tilesetLoaded,
            tilesetImg,
            solidTopSet,
        }),
        readFormWaypoints,
        readFormMobs,
        readFormNpcs,
        getNpcAvatarImg,
        scheduleRebuild,
        updateSelectedStatus,
    });

    const draw = () => renderer.draw();
    const buildOffscreenTiles = () => renderer.buildOffscreenTiles();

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
                const dx = wx - m.x, dy = wy - (m.y - 10);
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

    const computeBoundsFallback = () => {
        let maxX = 1200, maxY = 500;
        readFormWaypoints().forEach(w => { maxX = Math.max(maxX, w.x1 + w.w + 80); maxY = Math.max(maxY, w.y1 + w.h + 80); });
        readFormMobs().forEach(m => { maxX = Math.max(maxX, m.x + 80); maxY = Math.max(maxY, m.y + 80); });
        readFormNpcs().forEach(n => { maxX = Math.max(maxX, n.x + 80); maxY = Math.max(maxY, n.y + 80); });
        mapW = Math.ceil(maxX / tileSize) * tileSize;
        mapH = Math.ceil(maxY / tileSize) * tileSize;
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
        img.onload = () => { tilesetImg = img; tilesetLoaded = true; buildOffscreenTiles(); updateStatusText(); draw(); };
        img.onerror = () => { tilesetLoaded = false; updateStatusText(); };
        img.src = tilesetBase.replace(/\/$/, '') + '/' + tileSetId;
    };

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

    window.addEventListener('mousemove', e => {
        const w = toWorld(e.clientX, e.clientY);
        const tx = Math.floor(Math.round(w.x) / tileSize), ty = Math.floor(Math.round(w.y) / tileSize);
        if (e.target === canvas && coordsEl) {
            const wx = Math.round(w.x), wy = Math.round(w.y);
            const tid = (tileData && tileData.exists && tileData.tiles[ty] && tileData.tiles[ty][tx] !== undefined) ? tileData.tiles[ty][tx] : null;
            coordsEl.textContent = tid !== null ? `x: ${wx}, y: ${wy} (ô ${tx}, ${ty} | tile #${tid})` : `x: ${wx}, y: ${wy} (ô ${tx}, ${ty})`;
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
            const hoverHit = hitTest(w.x, w.y);
            canvas.style.cursor = (hoverHit && dragModeEl?.checked) ? 'move' : (hoverHit ? 'pointer' : 'grab');
        }
    });

    window.addEventListener('mouseup', () => {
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
        canvas.style.cursor = 'grab';
    });

    window.addEventListener('keydown', e => {
        if (!selected) return;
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
                frameDataMap = (json.frameImages && typeof json.frameImages === 'object') ? json.frameImages : Object.create(null);
                availableFrames = Array.isArray(json.tileFrames) ? json.tileFrames : [];
                useSplitFrames = availableFrames.length > 0 && Object.keys(frameDataMap).length > 0;
                mapW = json.width * tileSize;
                mapH = json.height * tileSize;
                buildOffscreenTiles();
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
