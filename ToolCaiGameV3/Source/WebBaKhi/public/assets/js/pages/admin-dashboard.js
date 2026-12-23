(function () {
    const dataEl = document.getElementById('dashboard-charts-data');
    const revCanvas = document.getElementById('chart-revenue');
    const regCanvas = document.getElementById('chart-registrations');
    if (!dataEl || !revCanvas || !regCanvas) {
        return;
    }

    let payload = null;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (err) {
        return;
    }

    let currentRange = '7';
    const rangeButtons = Array.from(document.querySelectorAll('[data-chart-range]'));
    const totalRevEl = document.getElementById('chart-total-revenue');
    const totalTxEl = document.getElementById('chart-total-transfers');
    const totalRegEl = document.getElementById('chart-total-registrations');

    function formatNumber(n) {
        return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatCompact(n) {
        if (n >= 1000000000) return (n / 1000000000).toFixed(1).replace(/\.0$/, '') + 'B';
        if (n >= 1000000) return (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        if (n >= 1000) return (n / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
        return String(Math.round(n));
    }

    function drawBarChart(canvas, labels, values, options) {
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        const width = Math.max(280, Math.floor(rect.width || 520));
        const height = 220;
        canvas.width = width * dpr;
        canvas.height = height * dpr;
        canvas.style.height = height + 'px';

        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.scale(dpr, dpr);
        ctx.clearRect(0, 0, width, height);

        const padLeft = 52;
        const padRight = 14;
        const padTop = 18;
        const padBottom = 32;
        const plotW = width - padLeft - padRight;
        const plotH = height - padTop - padBottom;

        const maxVal = Math.max(1, ...values);
        const gridSteps = 4;

        ctx.font = '11px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';

        for (let i = 0; i <= gridSteps; i++) {
            const ratio = i / gridSteps;
            const y = padTop + plotH - ratio * plotH;
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.08)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(width - padRight, y);
            ctx.stroke();

            const tickVal = maxVal * ratio;
            ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
            ctx.fillText(formatCompact(tickVal), padLeft - 8, y);
        }

        const n = labels.length;
        if (n === 0) return;
        const step = plotW / n;
        const barW = Math.max(4, Math.min(28, step * 0.62));
        const labelStep = n > 12 ? Math.ceil(n / 7) : 1;

        for (let i = 0; i < n; i++) {
            const val = Number(values[i] || 0);
            const barH = (val / maxVal) * plotH;
            const x = padLeft + i * step + (step - barW) / 2;
            const y = padTop + plotH - barH;

            ctx.fillStyle = val > 0 ? options.color : 'rgba(255, 255, 255, 0.08)';
            const drawH = val > 0 ? Math.max(2, barH) : 2;
            const drawY = padTop + plotH - drawH;
            ctx.fillRect(x, drawY, barW, drawH);

            if (i % labelStep === 0 || i === n - 1) {
                ctx.fillStyle = 'rgba(255, 255, 255, 0.6)';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'top';
                ctx.fillText(labels[i], padLeft + i * step + step / 2, padTop + plotH + 8);
            }
        }
    }

    function renderRange(rangeKey) {
        const series = payload && payload[rangeKey];
        if (!series) return;
        currentRange = rangeKey;

        rangeButtons.forEach(function (btn) {
            const active = btn.getAttribute('data-chart-range') === rangeKey;
            btn.classList.toggle('btn--primary', active);
            btn.classList.toggle('btn--ghost', !active);
        });

        if (totalRevEl) {
            totalRevEl.textContent = formatNumber(series.total_revenue || 0) + ' đ';
        }
        if (totalTxEl) {
            totalTxEl.textContent = formatNumber(series.total_transfers || 0) + ' giao dịch';
        }
        if (totalRegEl) {
            totalRegEl.textContent = formatNumber(series.total_registrations || 0) + ' tài khoản';
        }

        drawBarChart(revCanvas, series.labels || [], series.revenue || [], {
            color: '#f59e0b'
        });
        drawBarChart(regCanvas, series.labels || [], series.registrations || [], {
            color: '#4ade80'
        });
    }

    rangeButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            renderRange(btn.getAttribute('data-chart-range') || '7');
        });
    });

    window.addEventListener('resize', function () {
        renderRange(currentRange);
    });

    renderRange(currentRange);
})();
