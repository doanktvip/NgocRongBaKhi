<section class="auth-page container">
    <div class="auth-card card" style="text-align: center;">
        <h1 class="auth-card__title"><?= e($heading ?? 'Đã xác nhận yêu cầu') ?></h1>
        <p class="auth-card__sub">
            <?= e($sub ?? 'Yêu cầu đặt lại mật khẩu của bạn đã được xác nhận thành công.') ?>
        </p>

        <div class="alert alert--success" style="text-align: left; margin-bottom: 18px;">
            <?= $infoText ?? 'Nếu bạn đang mở trang web trên máy tính, trình duyệt trên máy tính sẽ <strong>tự động chuyển</strong> sang trang đổi mật khẩu trong vài giây.' ?>
        </div>

        <p class="text-muted" style="font-size: 0.9rem; margin-bottom: 18px;">
            <?= e($promptText ?? 'Hoặc bạn có thể bấm nút bên dưới để đổi mật khẩu ngay trên thiết bị này:') ?>
        </p>

        <a class="btn btn--primary" href="<?= e($directUrl) ?>"><?= e($btnLabel ?? 'Đổi mật khẩu ngay') ?></a>
    </div>
</section>
