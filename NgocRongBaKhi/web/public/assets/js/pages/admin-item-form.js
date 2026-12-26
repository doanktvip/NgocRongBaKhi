(function () {
    const iconInput = document.getElementById('f-icon-id');
    const grid = document.getElementById('icon-zoom-grid');
    if (!iconInput || !grid) return;

    const metaBase = grid.dataset.metaBase || '/admin/items/icon-meta/';
    let timer = null;

    iconInput.addEventListener('input', function () {
        clearTimeout(timer);
        const val = iconInput.value.trim();
        if (!/^\d+$/.test(val)) return;

        timer = setTimeout(function () {
            fetch(metaBase + encodeURIComponent(val), { headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data || !Array.isArray(data.zooms)) return;
                    data.zooms.forEach(function (z) {
                        const card = grid.querySelector('[data-zoom="' + z.zoom + '"]');
                        if (!card) return;
                        const preview = card.querySelector('.icon-zoom-card__preview');
                        const info = card.querySelector('.text-muted');
                        const badge = card.querySelector('.badge');
                        const isPix = z.zoom === 'x1' || z.zoom === 'x2';

                        if (preview) {
                            preview.innerHTML = z.exists
                                ? '<img src="' + z.url + '" alt="' + z.zoom + '" class="' + (isPix ? 'icon-thumb--pixelated' : '') + '">'
                                : '<span class="text-muted" style="font-size: 0.75rem;">N/A</span>';
                        }
                        if (info) {
                            info.textContent = z.exists ? (z.width + ' × ' + z.height + ' px · ' + z.size_label) : '0 × 0 px';
                        }
                        if (badge) {
                            badge.className = 'badge ' + (z.exists ? 'badge--gold' : 'badge--orange');
                            badge.textContent = z.exists ? 'Có ảnh' : 'Thiếu file';
                        }
                    });
                });
        }, 300);
    });
})();
