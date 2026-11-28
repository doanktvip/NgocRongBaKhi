<div class="auth-box">
    <div class="panel-box form-panel">
        <h2 class="panel-title">ĐĂNG KÝ TÀI KHOẢN MỚI</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="/auth/register" method="POST" class="nro-form">
            <div class="form-group">
                <label for="username">Tên tài khoản:</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Từ 4 - 20 ký tự..." required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu:</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Nhập mật khẩu..." required>
            </div>

            <div class="form-group">
                <label for="repassword">Xác nhận mật khẩu:</label>
                <input type="password" id="repassword" name="repassword" class="form-control" placeholder="Nhập lại mật khẩu..." required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit btn-register">Đăng Ký Tài Khoản</button>
            </div>

            <div class="form-footer">
                <p>Đã có tài khoản? <a href="/auth/login">Đăng nhập tại đây</a></p>
            </div>
        </form>
    </div>
</div>
