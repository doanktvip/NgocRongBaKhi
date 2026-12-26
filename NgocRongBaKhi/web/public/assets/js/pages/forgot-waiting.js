(function () {
    const statusEl = document.getElementById('waiting-status');
    const statusUrl = (statusEl && statusEl.dataset.statusUrl) || '/forgot-password/status';
    const maxDurationMs = 30 * 60 * 1000;
    const startedAt = Date.now();
    let delayMs = 4500;
    let stopped = false;

    async function poll() {
        if (stopped) return;
        if (Date.now() - startedAt > maxDurationMs) {
            stopped = true;
            if (statusEl) statusEl.textContent = 'Phiên chờ đã hết hạn. Vui lòng gửi lại yêu cầu.';
            return;
        }
        if (document.hidden) {
            setTimeout(poll, delayMs);
            return;
        }

        try {
            const res = await fetch(statusUrl, { credentials: 'same-origin', cache: 'no-store' });
            if (res.status === 429 || res.status >= 500) {
                delayMs = Math.min(delayMs * 2, 30000);
                setTimeout(poll, delayMs);
                return;
            }
            if (res.ok) {
                delayMs = 4500;
                const data = await res.json();
                if (data.confirmed && data.redirect) {
                    stopped = true;
                    if (statusEl) statusEl.textContent = 'Đã xác nhận! Đang chuyển trang...';
                    window.location.href = data.redirect;
                    return;
                }
                if (data.expired) {
                    stopped = true;
                    if (statusEl) statusEl.textContent = 'Liên kết đã hết hạn. Vui lòng gửi lại yêu cầu.';
                    return;
                }
            }
        } catch (e) {
            delayMs = Math.min(delayMs * 2, 30000);
        }
        setTimeout(poll, delayMs);
    }

    setTimeout(poll, delayMs);
})();
