<?php
$usernameError = $errors['username'][0] ?? null;
$emailError    = $errors['email'][0] ?? null;
$passwordError = $errors['password'][0] ?? null;
$hasCaptcha    = !empty($showCaptcha) && !empty($turnstileSiteKey);
?>

<section class="auth-page">
    <div class="container">
        <div class="card auth-card">
            <div class="auth-card__head">
                <h1 class="auth-card__title">Đăng ký tài khoản</h1>
                <p class="auth-card__sub">Tạo tài khoản mới để vào game <?= e(setting('ServerName', config('brand.name', 'Ngọc Rồng Ba Khí'))) ?>.</p>
            </div>

            <form method="POST" action="<?= url('/register') ?>" class="auth-form" data-auth-form novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="username" class="form-label">Tên đăng nhập</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-input <?= $usernameError ? 'is-invalid' : '' ?>"
                        value="<?= e($oldUsername ?? '') ?>"
                        placeholder="Từ 4-20 ký tự (chữ, số, _)"
                        autocomplete="username"
                        maxlength="20"
                        required
                        autofocus
                    >
                    <?php if ($usernameError): ?>
                        <p class="form-error"><?= e($usernameError) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input <?= $emailError ? 'is-invalid' : '' ?>"
                        value="<?= e($oldEmail ?? '') ?>"
                        placeholder="Dùng để khôi phục mật khẩu khi cần"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >
                    <?php if ($emailError): ?>
                        <p class="form-error"><?= e($emailError) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-input <?= $passwordError ? 'is-invalid' : '' ?>"
                            placeholder="Tối thiểu 6 ký tự"
                            autocomplete="new-password"
                            maxlength="50"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password"
                            aria-label="Hiện mật khẩu"
                            aria-pressed="false"
                        >
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <?php if ($passwordError): ?>
                        <p class="form-error"><?= e($passwordError) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Nhập lại mật khẩu</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-input <?= $passwordError ? 'is-invalid' : '' ?>"
                            placeholder="Nhập lại mật khẩu giống ở trên"
                            autocomplete="new-password"
                            maxlength="50"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            data-toggle-password="password_confirmation"
                            aria-label="Hiện mật khẩu"
                            aria-pressed="false"
                        >
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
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
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="auth-card__foot">
                <span>Đã có tài khoản?</span>
                <a href="<?= url('/login') ?>" class="auth-link">Đăng nhập ngay</a>
            </div>
        </div>
    </div>
</section>

<?php if ($hasCaptcha): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>