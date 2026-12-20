(function () {
    'use strict';

    const wrap = document.getElementById('map-canvas-card');
    const canvas = document.getElementById('map-preview-canvas');
    const root = document.getElementById('map-form-root');
    if (!wrap || !canvas || !root) return;

    const ctx = canvas.getContext('2d');
    const tileDataUrl = wrap.dataset.tileUrl || '';
    const statusEl = document.getElementById('mc-status');
    const coordsEl = document.getElementById('mc-coords');
    const zoomEl = document.getElementById('mc-zoom');

    const parseJson = (raw, fb) => { try { return JSON.parse(raw || '[]'); } catch { return fb; } };
    const mobNames = Object.create(null);
    parseJson(root.dataset.mobs, []).forEach(m => { mobNames[m.id] = m.name; });
    const npcNames = Object.create(null);
    parseJson(root.dataset.npcs, []).forEach(n => { npcNames[n.id] = n.name; });

    let tileData = null; // { exists, width, height, tileSize, tiles }
    let offscreen = null;
    let mapW = 1200;
    let mapH = 600;
    let tileSize = 24;

    let zoom = 0.7;
    let panX = 24;
    let panY = 24;
    let dragging = false;
    let lastX = 0;
    let lastY = 0;

    const layers = {
        tiles: true,
        grid: false,
        waypoints: true,
        mobs: true,
        npcs: true,
    };

    const readFormWaypoints = () => {
        const names = document.querySelectorAll('input[name="wp_name[]"]');
        const minX = document.querySelectorAll('input[name="wp_min_x[]"]');
        const minY = document.querySelectorAll('input[name="wp_min_y[]"]');
        const maxX = document.querySelectorAll('input[name="wp_max_x[]"]');
        const maxY = document.querySelectorAll('input[name="wp_max_y[]"]');
        const goMap = document.querySelectorAll('input[name="wp_go_map[]"]');
        const out = [];
        names.forEach((el, i) => {
            const x1 = Number(minX[i]?.value || 0);
            const y1 = Number(minY[i]?.value || 0);
            const x2 = Number(maxX[i]?.value || x1 + 24);
            const y2 = Number(maxY[i]?.value || y1 + 24);
            out.push({
                name: el.value || 'Cổng',
                x1, y1,
                w: Math.max(12, x2 - x1),
                h: Math.max(12, y2 - y1),
                goMap: Number(goMap[i]?.value ?? -1),
            });
        });
        return out;
    };

    const readFormMobs = () => {
        const ids = document.querySelectorAll('select[name="mob_id[]"]');
        const hps = document.querySelectorAll('input[name="mob_hp[]"]');
        const xs = document.querySelectorAll('input[name="mob_x[]"]');
        const ys = document.querySelectorAll('input[name="mob_y[]"]');
        const out = [];
        ids.forEach((el, i) => {
            const id = Number(el.value || 0);
            out.push({
                id,
                name: mobNames[id] || ('Mob #' + id),
                hp: Number(hps[i]?.value || 0),
                x: Number(xs[i]?.value || 0),
                y: Number(ys[i]?.value || 0),
            });
        });
        return out;
    };

    const readFormNpcs = () => {
        const ids = document.querySelectorAll('select[name="npc_id[]"]');
        const xs = document.querySelectorAll('input[name="npc_x[]"]');
        const ys = document.querySelectorAll('input[name="npc_y[]"]');
        const out = [];
        ids.forEach((el, i) => {
            const id = Number(el.value || 0);
            out.push({
                id,
                name: npcNames[id] || ('NPC #' + id),
                x: Number(xs[i]?.value || 0),
                y: Number(ys[i]?.value || 0),
            });
        });
        return out;
    };

    const tileColor = tid => {
        if (tid <= 0) return null;
        const hue = (tid * 37) % 360;
        return `hsl(${hue}, 26%, 32%)`;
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
                const tid = row[x] || 0;
                const col = tileColor(tid);
                if (!col) continue;
                octx.fillStyle = col;
                octx.fillRect(x * tileSize, y * tileSize, tileSize, tileSize);
                octx.strokeStyle = 'rgba(255,255,255,.08)';
                octx.strokeRect(x * tileSize + 0.5, y * tileSize + 0.5, tileSize - 1, tileSize - 1);
            }
        }
    };

    const computeBoundsFallback = () => {
        let maxX = 1200;
        let maxY = 500;
        readFormWaypoints().forEach(w => { maxX = Math.max(maxX, w.x1 + w.w + 80); maxY = Math.max(maxY, w.y1 + w.h + 80); });
        readFormMobs().forEach(m => { maxX = Math.max(maxX, m.x + 80); maxY = Math.max(maxY, m.y + 80); });
        readFormNpcs().forEach(n => { maxX = Math.max(maxX, n.x + 80); maxY = Math.max(maxY, n.y + 80); });
        mapW = Math.ceil(maxX / tileSize) * tileSize;
        mapH = Math.ceil(maxY / tileSize) * tileSize;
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

        // Nền map
        ctx.fillStyle = '#131926';
        ctx.fillRect(0, 0, mapW, mapH);
        ctx.strokeStyle = 'rgba(255,255,255,.22)';
        ctx.lineWidth = 1 / zoom;
        ctx.strokeRect(0, 0, mapW, mapH);

        // Lớp tile địa hình (offscreen)
        if (layers.tiles && offscreen) {
            ctx.drawImage(offscreen, 0, 0);
        }

        // Lưới tọa độ 24px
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

        // Waypoints
        if (layers.waypoints) {
            readFormWaypoints().forEach(w => {
                ctx.fillStyle = 'rgba(56, 189, 248, 0.25)';
                ctx.strokeStyle = '#38bdf8';
                ctx.lineWidth = 2 / zoom;
                ctx.fillRect(w.x1, w.y1, w.w, w.h);
                ctx.strokeRect(w.x1, w.y1, w.w, w.h);
                ctx.fillStyle = '#bae6fd';
                ctx.fillText(`${w.name} → #${w.goMap}`, w.x1 + 2, Math.max(fontPx, w.y1 - 4));
            });
        }

        // Mobs
        if (layers.mobs) {
            readFormMobs().forEach(m => {
                ctx.fillStyle = '#f43f5e';
                ctx.beginPath();
                ctx.arc(m.x, m.y - 10, 8, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#fff';
                ctx.lineWidth = 1 / zoom;
                ctx.stroke();
                ctx.fillStyle = '#fecdd3';
                ctx.fillText(`#${m.id} ${m.name}`, m.x - 16, m.y - 22);
            });
        }

        // NPCs
        if (layers.npcs) {
            readFormNpcs().forEach(n => {
                ctx.fillStyle = '#facc15';
                ctx.fillRect(n.x - 8, n.y - 26, 16, 26);
                ctx.strokeStyle = '#111827';
                ctx.lineWidth = 1.5 / zoom;
                ctx.strokeRect(n.x - 8, n.y - 26, 16, 26);
                ctx.fillStyle = '#fef08a';
                ctx.fillText(`NPC ${n.name}`, n.x - 18, n.y - 31);
            });
        }

        ctx.restore();
        if (zoomEl) zoomEl.textContent = Math.round(zoom * 100) + '%';
    };

    const fitView = () => {
        const cw = canvas.clientWidth || 800;
        const ch = canvas.clientHeight || 380;
        zoom = Math.max(0.2, Math.min(2, Math.min((cw - 32) / mapW, (ch - 32) / mapH)));
        panX = Math.round((cw - mapW * zoom) / 2);
        panY = Math.round((ch - mapH * zoom) / 2);
        draw();
    };

    // Controls
    wrap.querySelectorAll('.js-mc-layer').forEach(cb => {
        cb.addEventListener('change', () => {
            layers[cb.dataset.layer] = cb.checked;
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
        const mx = e.clientX - rect.left;
        const my = e.clientY - rect.top;
        const newZoom = Math.max(0.2, Math.min(3, zoom * factor));
        panX = mx - ((mx - panX) / zoom) * newZoom;
        panY = my - ((my - panY) / zoom) * newZoom;
        zoom = newZoom;
        draw();
    }, { passive: false });

    canvas.addEventListener('mousedown', e => {
        dragging = true;
        lastX = e.clientX;
        lastY = e.clientY;
        canvas.style.cursor = 'grabbing';
    });
    window.addEventListener('mousemove', e => {
        const rect = canvas.getBoundingClientRect();
        if (e.target === canvas && coordsEl) {
            const wx = Math.round((e.clientX - rect.left - panX) / zoom);
            const wy = Math.round((e.clientY - rect.top - panY) / zoom);
            coordsEl.textContent = `x: ${wx}, y: ${wy} (ô ${Math.floor(wx / tileSize)}, ${Math.floor(wy / tileSize)})`;
        }
        if (!dragging) return;
        panX += e.clientX - lastX;
        panY += e.clientY - lastY;
        lastX = e.clientX;
        lastY = e.clientY;
        draw();
    });
    window.addEventListener('mouseup', () => {
        dragging = false;
        canvas.style.cursor = 'grab';
    });

    // Live redraw khi người dùng sửa input hoặc thêm/xóa dòng trong form
    const mainForm = document.getElementById('map-main-form');
    mainForm?.addEventListener('input', () => draw());
    mainForm?.addEventListener('change', () => draw());
    mainForm?.addEventListener('click', e => {
        if (e.target.closest('.js-del-row')) setTimeout(draw, 10);
    });
    ['btn-add-wp', 'btn-add-mob', 'btn-add-npc'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', () => setTimeout(draw, 10));
    });
    window.addEventListener('resize', draw);

    // Load tile_map_data
    const init = async () => {
        if (!tileDataUrl) {
            computeBoundsFallback();
            fitView();
            return;
        }
        try {
            const res = await fetch(tileDataUrl);
            const json = await res.json();
            if (json && json.exists) {
                tileData = json;
                tileSize = json.tileSize || 24;
                mapW = json.width * tileSize;
                mapH = json.height * tileSize;
                buildOffscreenTiles();
                if (statusEl) statusEl.textContent = `Lưới gạch: ${json.width}×${json.height} ô (${mapW}×${mapH} px)`;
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