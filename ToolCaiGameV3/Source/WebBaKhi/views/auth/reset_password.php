<section class="auth-page">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-card__head">
                <h1 class="auth-card__title">Đặt lại mật khẩu</h1>
                <p class="auth-card__sub">Nhập mật khẩu mới cho tài khoản của bạn.</p>
            </div>

            <form method="POST" action="<?= url('/reset-password') ?>" class="auth-form" data-auth-form>
                <?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int) $uid ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="form-group">
                    <label for="reset_password" class="form-label">Mật khẩu mới</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="reset_password"
                            name="password"
                            class="form-input"
                            placeholder="Tối thiểu 6 ký tự"
                            autocomplete="new-password"
                            maxlength="50"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="reset_password" aria-label="Hiện mật khẩu" aria-pressed="false">
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reset_password_confirmation" class="form-label">Nhập lại mật khẩu mới</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="reset_password_confirmation"
                            name="password_confirmation"
                            class="form-input"
                            autocomplete="new-password"
                            maxlength="50"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="reset_password_confirmation" aria-label="Hiện mật khẩu" aria-pressed="false">
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--full auth-submit" data-submit-btn>
                    Xác nhận đổi mật khẩu
                </button>
            </form>
        </div>
    </div>
</section>
