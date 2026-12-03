<section class="auth-page container">
    <div class="auth-card card" style="text-align: center;">
        <h1 class="auth-card__title"><?= e($heading ?? 'Đang chờ xác nhận email') ?></h1>
        <p class="auth-card__sub">
            Chúng tôi đã gửi liên kết xác nhận đến <strong><?= e($email) ?></strong>.
        </p>

        <div class="alert alert--info" style="text-align: left; margin-bottom: 18px;">
            <?= $description ?? 'Hãy mở hộp thư (trên máy tính hoặc điện thoại) và bấm nút <strong>"Đặt lại mật khẩu"</strong>. Trang này sẽ <strong>tự động chuyển</strong> sang bước tiếp theo ngay khi bạn xác nhận.' ?>
        </div>

        <p id="waiting-status" class="text-muted" style="font-size: 0.9rem; margin-bottom: 18px;">
            Đang chờ tín hiệu xác nhận...
        </p>

        <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
            <a class="btn btn--ghost" href="<?= e($backUrl ?? url('/forgot-password')) ?>"><?= e($backLabel ?? 'Gửi lại yêu cầu') ?></a>
            <?php if (auth() === null): ?>
                <a class="btn btn--ghost" href="<?= e(url('/login')) ?>">Quay lại đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    const statusEl = document.getElementById('waiting-status');
    const statusUrl = <?= json_encode($statusUrl ?? url('/forgot-password/status')) ?>;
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
</script>
