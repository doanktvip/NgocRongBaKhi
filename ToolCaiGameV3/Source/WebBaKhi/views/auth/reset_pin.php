<section class="auth-page container">
    <div class="auth-card card">
        <h1 class="auth-card__title">Đặt lại mã PIN mới</h1>
        <p class="auth-card__sub">
            Nhập mã PIN mới gồm 6 chữ số để hoàn tất khôi phục.
        </p>

        <form method="POST" action="<?= e(url('/pin-reset')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="uid" value="<?= (int) $uid ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="form-group">
                <label class="form-label" for="new-pin">Mã PIN mới (6 chữ số)</label>
                <input id="new-pin" class="form-input" type="password" name="new_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="Nhập 6 chữ số">
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm-pin">Xác nhận mã PIN mới</label>
                <input id="confirm-pin" class="form-input" type="password" name="new_pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập lại 6 chữ số">
            </div>

            <button class="btn btn--primary btn--full" type="submit">Lưu mã PIN mới</button>
        </form>
    </div>
</section>
