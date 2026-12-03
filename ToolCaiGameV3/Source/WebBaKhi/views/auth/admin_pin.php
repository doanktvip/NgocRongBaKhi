<section class="auth-page container">
    <div class="auth-card card">
        <h1 class="auth-card__title">Xác thực mã PIN Admin</h1>
        <p class="auth-card__sub">
            Nhập mã PIN 6 chữ số để truy cập khu vực quản trị.
        </p>

        <form method="POST" action="<?= e(url('/admin/pin')) ?>">
            <?= \App\Core\Csrf::field() ?>
            <div class="form-group">
                <label class="form-label" for="admin-pin">Mã PIN</label>
                <input id="admin-pin" class="form-input" type="password" name="pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="Nhập 6 chữ số...">
            </div>
            <button class="btn btn--primary btn--full" type="submit">Xác nhận</button>
        </form>
    </div>
</section>
