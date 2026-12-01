<section class="auth-page">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-card__head">
                <h1 class="auth-card__title">Đặt lại mật khẩu</h1>
                <p class="auth-card__sub">Nhập mật khẩu mới cho tài khoản của bạn.</p>
            </div>

            <form method="POST" action="<?= url('/reset-password') ?>" class="auth-form">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int) $uid ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="form-group">
                    <label for="reset_password" class="form-label">Mật khẩu mới</label>
                    <input
                        type="password"
                        id="reset_password"
                        name="password"
                        class="form-input"
                        placeholder="Tối thiểu 6 ký tự"
                        maxlength="50"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="reset_password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
                    <input
                        type="password"
                        id="reset_password_confirmation"
                        name="password_confirmation"
                        class="form-input"
                        maxlength="50"
                        required
                    >
                </div>

                <button type="submit" class="btn btn--primary btn--full auth-submit">
                    Xác nhận đổi mật khẩu
                </button>
            </form>
        </div>
    </div>
</section>
