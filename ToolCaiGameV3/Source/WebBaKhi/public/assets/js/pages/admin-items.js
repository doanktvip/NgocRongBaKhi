(function () {
    const panelEmpty = document.getElementById('item-detail-empty');
    const panelBody = document.getElementById('item-detail-body');
    const partWrap = document.getElementById('part-preview-wrap');
    const canvas = document.getElementById('part-preview-canvas');
    const caption = document.getElementById('part-preview-caption');
    if (!panelEmpty || !panelBody || !canvas) return;

    const cfgEl = document.getElementById('items-page-config');
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};
    const detailBase = cfg.detailBase || '/admin/items/';
    const currentListUrl = cfg.currentListUrl || '/admin/items';
    const editReturnQuery = currentListUrl !== '/admin/items'
        ? '?return_url=' + encodeURIComponent(currentListUrl)
        : '';
    const csrfToken = cfg.csrfToken || '';
    const optListEl = document.getElementById('detail-options-list');
    const optStatusEl = document.getElementById('detail-opt-status');
    const addOptForm = document.getElementById('detail-add-option-form');
    let currentItemId = null;

    const detailCache = new Map();
    (function preloadPageItems() {
        const pageItems = cfg.pageItems || [];
        const pageOptionsMap = cfg.pageOptionsMap || {};
        if (Array.isArray(pageItems)) {
            pageItems.forEach(function (it) {
                if (!it || it.id === undefined) return;
                const key = String(it.id);
                detailCache.set(key, {
                    item: it,
                    options: Array.isArray(pageOptionsMap[key]) ? pageOptionsMap[key] : []
                });
            });
        }
    })();

    let selectSeq = 0;
    let selectAbort = null;

    let previewApi = { drawParts: function () {} };
    if (typeof window.createAdminItemPreview === 'function') {
        previewApi = window.createAdminItemPreview({
            partWrap: partWrap,
            canvas: canvas,
            caption: caption,
            activeZoom: cfg.activeZoom || 'x4',
            imgByNameBase: cfg.imgByNameBase || '/admin/items/img-by-name/',
            imgByNameMetaBase: cfg.imgByNameMetaBase || '/admin/items/img-by-name-meta/',
            effectBase: cfg.effectBase || '/admin/items/effect/',
            effectDataBase: cfg.effectDataBase || '/admin/items/effect-data/',
            flagBagBase: cfg.flagBagBase || '/admin/items/flag-bag/',
            iconBase: cfg.iconBase || '/admin/items/icon/',
            partBase: cfg.partBase || '/admin/items/part-preview',
            isCurrentSeq: function (seq) { return seq === undefined || seq === selectSeq; }
        });
    } else {
        console.error('[admin-items] Thiếu module window.createAdminItemPreview (kiểm tra script admin-items-preview.js).');
    }

    let optionsApi = { renderOptions: function () {} };
    if (typeof window.createAdminItemOptions === 'function') {
        optionsApi = window.createAdminItemOptions({
            optListEl: optListEl,
            optStatusEl: optStatusEl,
            addOptForm: addOptForm,
            csrfToken: csrfToken,
            detailBase: detailBase,
            detailCache: detailCache,
            getCurrentItemId: function () { return currentItemId; }
        });
    } else {
        console.error('[admin-items] Thiếu module window.createAdminItemOptions (kiểm tra script admin-item-options.js).');
    }
    const renderOptions = optionsApi.renderOptions;

    async function selectItem(itemId, rowEl) {
        const seq = ++selectSeq;
        if (selectAbort) {
            selectAbort.abort();
        }
        selectAbort = new AbortController();
        const signal = selectAbort.signal;

        document.querySelectorAll('.items-row.is-selected').forEach(function (el) {
            el.classList.remove('is-selected');
        });
        if (rowEl) rowEl.classList.add('is-selected');

        panelEmpty.hidden = true;
        panelBody.hidden = false;
        currentItemId = Number(itemId);
        if (optStatusEl) optStatusEl.textContent = '';
        document.getElementById('detail-title').textContent = '#' + itemId + ' — Đang tải...';
        document.getElementById('detail-desc').textContent = 'Đang tải...';

        const cacheKey = String(itemId);
        let data = detailCache.get(cacheKey);
        if (!data) {
            try {
                const res = await fetch(detailBase + itemId + '/json', {
                    headers: { 'Accept': 'application/json' },
                    signal: signal
                });
                if (seq !== selectSeq) return;
                if (!res.ok) return;
                data = await res.json();
                detailCache.set(cacheKey, data);
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                return;
            }
        }
        if (seq !== selectSeq) return;
        const it = data.item;
        if (!it) return;

        currentItemId = Number(it.id);
        document.getElementById('detail-title').textContent = '#' + it.id + ' — ' + it.name;
        document.getElementById('detail-full-edit').href = detailBase + it.id + '/edit' + editReturnQuery;
        document.getElementById('detail-desc').textContent = it.description || '(Không có mô tả)';
        document.getElementById('detail-icon').textContent = '#' + it.icon_id;
        document.getElementById('detail-part').textContent = it.part;
        document.getElementById('detail-head').textContent = it.head;
        document.getElementById('detail-body').textContent = it.body;
        document.getElementById('detail-leg').textContent = it.leg;
        document.getElementById('detail-up').textContent = Number(it.is_up_to_up) === 1 ? 'Có' : 'Không';

        renderOptions(data.options || []);
        previewApi.drawParts(it, seq, signal);
    }

    document.addEventListener('click', function (e) {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        const btn = target.closest('.js-item-inspect');
        if (btn) {
            e.preventDefault();
            selectItem(btn.getAttribute('data-item-id'), btn.closest('.items-row'));
            return;
        }

        if (target.closest('input, select, button, form, a')) return;
        const row = target.closest('.items-row');
        if (row) {
            selectItem(row.getAttribute('data-item-id'), row);
        }
    });
})();
