<?php
$hasCaptcha = !empty($showCaptcha) && !empty($turnstileSiteKey);
?>

<section class="auth-page">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-card__head">
                <h1 class="auth-card__title">Quên mật khẩu</h1>
                <p class="auth-card__sub">Nhập email đã liên kết với tài khoản để nhận liên kết đặt lại mật khẩu.</p>
            </div>

            <form method="POST" action="<?= url('/forgot-password') ?>" class="auth-form" data-auth-form>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="forgot_email" class="form-label">Địa chỉ email</label>
                    <input
                        type="email"
                        id="forgot_email"
                        name="email"
                        class="form-input"
                        placeholder="nhapemail@domain.com"
                        maxlength="255"
                        required
                    >
                </div>

                <?php if ($hasCaptcha): ?>
                    <div class="auth-captcha">
                        <div
                            class="cf-turnstile"
                            data-sitekey="<?= e($turnstileSiteKey) ?>"
                            data-theme="dark"
                        ></div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn--primary btn--full auth-submit" data-submit-btn>
                    Gửi yêu cầu khôi phục
                </button>
            </form>

            <div class="auth-card__foot">
                <a href="<?= url('/login') ?>" class="auth-link">Quay lại đăng nhập</a>
            </div>
        </div>
    </div>
</section>

<?php if ($hasCaptcha): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
