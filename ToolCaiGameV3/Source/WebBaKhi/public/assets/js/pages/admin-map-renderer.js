window.createAdminMapRenderer = function (deps) {
    'use strict';

    const canvas = deps.canvas;
    const ctx = deps.ctx;
    const getState = deps.getState;
    const readFormWaypoints = deps.readFormWaypoints;
    const readFormMobs = deps.readFormMobs;
    const readFormNpcs = deps.readFormNpcs;
    const getNpcAvatarImg = deps.getNpcAvatarImg;
    const scheduleRebuild = deps.scheduleRebuild;
    const updateSelectedStatus = deps.updateSelectedStatus;
    const zoomEl = deps.zoomEl;

    const frameCache = new Map();
    let offscreen = null;

    const tileColor = tid => (tid <= 0 ? null : `hsl(${(tid * 37) % 360}, 26%, 32%)`);

    const getBundleFrameImg = (tid, frameDataMap) => {
        const key = String(tid);
        if (frameCache.has(key)) return frameCache.get(key);
        const src = frameDataMap[key];
        if (!src) return null;
        const img = new Image();
        const entry = { img, loaded: false, failed: false };
        img.onload = () => { entry.loaded = true; scheduleRebuild(); };
        img.onerror = () => { entry.failed = true; };
        img.src = src;
        frameCache.set(key, entry);
        return entry;
    };

    const drawSingleTileOnOffscreen = (octx, tx, ty, tid, state) => {
        const { tileSize, useSplitFrames, frameDataMap, tilesetLoaded, tilesetImg, layers, solidTopSet } = state;
        const px = tx * tileSize;
        const py = ty * tileSize;
        octx.clearRect(px, py, tileSize, tileSize);
        if (tid <= 0) return;

        let drawnReal = false;
        if (useSplitFrames) {
            const fEntry = getBundleFrameImg(tid, frameDataMap);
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
        const state = getState();
        const { tileData, mapW, mapH } = state;
        if (!tileData || !tileData.exists) {
            offscreen = null;
            return;
        }
        offscreen = document.createElement('canvas');
        offscreen.width = mapW;
        offscreen.height = mapH;
        const octx = offscreen.getContext('2d');
        for (let y = 0; y < tileData.height; y++) {
            const row = tileData.tiles[y] || [];
            for (let x = 0; x < tileData.width; x++) {
                drawSingleTileOnOffscreen(octx, x, y, row[x] || 0, state);
            }
        }
    };

    const rectsOverlap = (a, b) => !(a.x + a.w < b.x || b.x + b.w < a.x || a.y + a.h < b.y || b.y + b.h < a.y);

    const drawSmartLabel = (text, anchorX, baseY, color, fontPx, placed, isSelected, mapW, zoom) => {
        const padX = 4, padY = 2;
        const tw = ctx.measureText(text).width;
        const boxW = tw + padX * 2, boxH = fontPx + padY * 2;
        const bx = Math.max(2, Math.min(mapW - boxW - 2, anchorX - boxW / 2));
        let by = Math.max(2, baseY - boxH);

        for (let tier = 0; tier < 4; tier++) {
            const box = { x: bx, y: by, w: boxW, h: boxH };
            if (!placed.some(p => rectsOverlap(box, p))) {
                placed.push(box);
                break;
            }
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
        const { mapW, mapH, tileSize, zoom, panX, panY, layers, selected } = getState();
        const dpr = window.devicePixelRatio || 1;
        const cw = canvas.clientWidth || 800, ch = canvas.clientHeight || 380;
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

        if (layers.grid) {
            ctx.strokeStyle = 'rgba(255,255,255,.07)';
            ctx.lineWidth = 1 / zoom;
            ctx.beginPath();
            for (let x = tileSize; x < mapW; x += tileSize) { ctx.moveTo(x, 0); ctx.lineTo(x, mapH); }
            for (let y = tileSize; y < mapH; y += tileSize) { ctx.moveTo(0, y); ctx.lineTo(mapW, y); }
            ctx.stroke();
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
            .forEach(l => drawSmartLabel(l.text, l.ax, l.by, l.color, fontPx, placed, l.sel, mapW, zoom));

        ctx.restore();
        if (zoomEl) zoomEl.textContent = Math.round(zoom * 100) + '%';
        updateSelectedStatus();
    };

    return { draw, buildOffscreenTiles };
};
