<div class="auth-wrap">
    <div class="card auth-card" style="text-align: center;">
        <h1 class="auth-title">Đang chờ xác nhận email</h1>
        <p class="auth-subtitle">
            Chúng tôi đã gửi liên kết xác nhận đến <strong><?= e($email) ?></strong>.
        </p>

        <div class="alert alert-info" style="text-align: left; margin-bottom: 18px;">
            Hãy mở hộp thư (trên máy tính hoặc điện thoại) và bấm nút <strong>"Đặt lại mật khẩu"</strong>.
            Trang này sẽ <strong>tự động chuyển</strong> sang bước nhập mật khẩu mới ngay khi bạn xác nhận.
        </div>

        <p id="waiting-status" class="text-muted" style="font-size: 0.9rem; margin-bottom: 18px;">
            Đang chờ tín hiệu xác nhận...
        </p>

        <div style="display: flex; justify-content: center; gap: 10px;">
            <a class="btn btn-secondary" href="<?= e(url('/forgot-password')) ?>">Gửi lại yêu cầu</a>
            <a class="btn btn-secondary" href="<?= e(url('/login')) ?>">Quay lại đăng nhập</a>
        </div>
    </div>
</div>

<script>
(function () {
    const statusEl = document.getElementById('waiting-status');
    const statusUrl = <?= json_encode(url('/forgot-password/status')) ?>;
    let stopped = false;

    async function poll() {
        if (stopped) return;
        try {
            const res = await fetch(statusUrl, { credentials: 'same-origin', cache: 'no-store' });
            if (res.ok) {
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
            // Bỏ qua lỗi mạng tạm thời, thử lại ở chu kỳ tiếp theo
        }
        setTimeout(poll, 2500);
    }

    setTimeout(poll, 2500);
})();
</script>
