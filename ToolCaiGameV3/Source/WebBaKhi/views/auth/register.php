<div style="max-width: 480px; margin: 40px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">📝 Đăng Ký Tài Khoản Ngọc Rồng</h2>
        </div>

        <form action="<?= url('/register') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Tên Tài Khoản (Username)</label>
                <input type="text" name="username" class="form-control" placeholder="4-20 ký tự (chữ thường, số, _)" pattern="^[a-z0-9_]{4,20}$" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Mật Khẩu</label>
                <input type="password" name="password" class="form-control" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
            </div>

            <div class="form-group">
                <label class="form-label">Xác Nhận Mật Khẩu</label>
                <input type="password" name="password_confirmation" class="form-control" placeholder="Nhập lại mật khẩu..." required>
            </div>

            <div class="form-group">
                <label class="form-label">Email (Dùng để khôi phục mật khẩu)</label>
                <input type="email" name="email" class="form-control" placeholder="email@example.com">
            </div>

            <div class="form-group">
                <label class="form-label">Người Giới Thiệu (Không bắt buộc)</label>
                <input type="text" name="ref" class="form-control" value="<?= e($ref ?? '') ?>" placeholder="Tên tài khoản người giới thiệu...">
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 24px;">Xác Nhận Đăng Ký</button>

            <div style="text-align: center; margin-top: 16px; font-size: 13px;">
                <span style="color: #9CA3AF;">Đã có tài khoản?</span>
                <a href="<?= url('/login') ?>" style="color: #F59E0B; font-weight: 600; margin-left: 4px;">Đăng nhập tại đây</a>
            </div>
        </form>
    </div>
</div>
