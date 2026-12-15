<section class="auth-page container">
    <div class="auth-card card" style="text-align: center;">
        <h1 class="auth-card__title"><?= e($heading ?? 'Đang chờ xác nhận email') ?></h1>
        <p class="auth-card__sub">
            Chúng tôi đã gửi liên kết xác nhận đến <strong><?= e($email) ?></strong>.
        </p>

        <div class="alert alert--info" style="text-align: left; margin-bottom: 18px;">
            <?= $description ?? 'Hãy mở hộp thư (trên máy tính hoặc điện thoại) và bấm nút <strong>"Đặt lại mật khẩu"</strong>. Trang này sẽ <strong>tự động chuyển</strong> sang bước tiếp theo ngay khi bạn xác nhận.' ?>
        </div>

        <p id="waiting-status" data-status-url="<?= e($statusUrl ?? url('/forgot-password/status')) ?>" class="text-muted" style="font-size: 0.9rem; margin-bottom: 18px;">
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

