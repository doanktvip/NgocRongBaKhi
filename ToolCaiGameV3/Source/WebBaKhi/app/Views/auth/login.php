<div class="auth-box">
    <div class="panel-box form-panel">
        <h2 class="panel-title">ĐĂNG NHẬP TÀI KHOẢN</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form action="/auth/login" method="POST" class="nro-form">
            <div class="form-group">
                <label for="username">Tên tài khoản:</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Nhập tên tài khoản..." required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Mật khẩu:</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Nhập mật khẩu..." required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">Đăng Nhập Ngay</button>
            </div>

            <div class="form-footer">
                <p>Chưa có tài khoản? <a href="/auth/register">Đăng ký ngay tại đây</a></p>
            </div>
        </form>
    </div>
</div>
