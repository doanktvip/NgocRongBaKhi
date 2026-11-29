<div style="max-width: 440px; margin: 40px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">🔑 Khôi Phục Mật Khẩu</h2>
        </div>

        <form action="<?= url('/forgot-password') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Tên Đăng Nhập</label>
                <input type="text" name="username" class="form-control" placeholder="Nhập tên tài khoản..." required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Địa Chỉ Email Đã Đăng Ký</label>
                <input type="email" name="email" class="form-control" placeholder="Nhập email..." required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">Gửi Liên Kết Đặt Lại</button>

            <div style="text-align: center; margin-top: 16px; font-size: 13px;">
                <a href="<?= url('/login') ?>" style="color: #9CA3AF;">Quay lại Đăng nhập</a>
            </div>
        </form>
    </div>
</div>
