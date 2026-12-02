<section class="auth-page container">
    <div class="auth-card card" style="text-align: center;">
        <h1 class="auth-card__title">Xác nhận đặt lại mật khẩu</h1>
        <p class="auth-card__sub">
            Nhấn nút bên dưới để xác nhận yêu cầu đặt lại mật khẩu cho tài khoản của bạn.
        </p>

        <form method="POST" action="<?= e(url('/reset-password/confirm')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="uid" value="<?= (int) $uid ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <button class="btn btn--primary" type="submit">Xác nhận đặt lại mật khẩu</button>
        </form>
    </div>
</section>
