<div style="max-width: 440px; margin: 40px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">🔐 Đăng Nhập Tài Khoản</h2>
        </div>

        <form action="<?= url('/login') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Tên Đăng Nhập</label>
                <input type="text" name="username" class="form-control" placeholder="Nhập tên tài khoản..." required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Mật Khẩu</label>
                <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu..." required>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; font-size: 13px;">
                <a href="<?= url('/forgot-password') ?>" style="color: #9CA3AF;">Quên mật khẩu?</a>
                <a href="<?= url('/register') ?>" style="color: #F59E0B; font-weight: 600;">Chưa có tài khoản? Đăng ký</a>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Đăng Nhập Ngay</button>
        </form>
    </div>
</div>
