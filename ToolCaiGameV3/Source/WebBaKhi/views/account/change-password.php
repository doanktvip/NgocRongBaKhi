<div style="max-width: 480px; margin: 20px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">🔐 Đổi Mật Khẩu Tài Khoản</h2>
            <a href="<?= url('/account/profile') ?>" class="btn btn-dark btn-sm">Quay Lại</a>
        </div>

        <form action="<?= url('/account/change-password') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Mật Khẩu Hiện Tại</label>
                <input type="password" name="old_password" class="form-control" placeholder="Nhập mật khẩu cũ..." required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Mật Khẩu Mới</label>
                <input type="password" name="new_password" class="form-control" placeholder="Tối thiểu 6 ký tự..." minlength="6" required>
            </div>

            <div class="form-group">
                <label class="form-label">Xác Nhận Mật Khẩu Mới</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Nhập lại mật khẩu mới..." required>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">Lưu Thay Đổi</button>
        </form>
    </div>
</div>
