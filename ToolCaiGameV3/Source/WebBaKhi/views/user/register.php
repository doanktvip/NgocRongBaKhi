<style>
    .auth-box {
        max-width: 460px;
        margin: 20px auto 40px;
        background: rgba(10, 20, 36, 0.85);
        border: 1px solid rgba(0, 240, 255, 0.35);
        border-radius: 22px;
        padding: 40px 32px;
        box-shadow: 0 0 40px rgba(0, 240, 255, 0.15), inset 0 0 20px rgba(0, 240, 255, 0.05);
        backdrop-filter: blur(16px);
        text-align: center;
    }
    .auth-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 2px solid #00f0ff;
        box-shadow: 0 0 20px #00f0ff;
        margin-bottom: 16px;
    }
    .auth-title {
        font-size: 1.8rem;
        font-weight: 900;
        margin-bottom: 6px;
        color: #fff;
        text-shadow: 0 0 15px rgba(0, 240, 255, 0.6);
        text-transform: uppercase;
    }
    .auth-desc {
        font-size: 0.92rem;
        color: #94a3b8;
        margin-bottom: 24px;
    }
    .form-group {
        text-align: left;
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        font-size: 0.85rem;
        font-weight: 700;
        color: #cbd5e1;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-control-ice {
        width: 100%;
        background: rgba(3, 7, 18, 0.8);
        border: 1px solid rgba(0, 240, 255, 0.3);
        border-radius: 12px;
        padding: 13px 16px;
        color: #fff;
        font-size: 1rem;
        transition: all 0.25s;
    }
    .form-control-ice:focus {
        outline: none;
        border-color: #00f0ff;
        box-shadow: 0 0 15px rgba(0, 240, 255, 0.4);
        background: rgba(3, 7, 18, 0.95);
    }
    .btn-register-laser {
        width: 100%;
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
        color: #030712;
        border: none;
        border-radius: 12px;
        padding: 15px;
        font-size: 1.05rem;
        font-weight: 900;
        cursor: pointer;
        transition: all 0.25s;
        box-shadow: 0 0 25px rgba(0, 240, 255, 0.6);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 10px;
    }
    .btn-register-laser:hover {
        transform: translateY(-2px);
        box-shadow: 0 0 40px rgba(0, 240, 255, 0.9);
        color: #000;
    }
    .auth-footer {
        margin-top: 24px;
        font-size: 0.9rem;
        color: #94a3b8;
    }
    .auth-footer a {
        color: #00f0ff;
        text-decoration: none;
        font-weight: 700;
        transition: 0.2s;
    }
    .auth-footer a:hover {
        text-shadow: 0 0 10px #00f0ff;
    }
</style>

<div class="auth-box">
    <img src="/images/bakhi_meme.jpg" alt="Bá Khí" class="auth-avatar">
    <h2 class="auth-title">ĐĂNG KÝ TÀI KHOẢN</h2>
    <p class="auth-desc">Gia nhập cộng đồng Ngọc Rồng Bá Khí cực đông vui</p>

    <form action="<?= url('/dang-ky') ?>" method="POST">
        <div class="form-group">
            <label><i class="fa-solid fa-user me-1 text-info"></i> Tên Tài Khoản</label>
            <input type="text" name="username" class="form-control-ice" placeholder="Tên tài khoản (5-20 ký tự)..." required autofocus>
        </div>

        <div class="form-group">
            <label><i class="fa-solid fa-lock me-1 text-info"></i> Mật Khẩu</label>
            <input type="password" name="password" class="form-control-ice" placeholder="Mật khẩu của bạn..." required>
        </div>

        <div class="form-group">
            <label><i class="fa-solid fa-shield me-1 text-info"></i> Nhập Lại Mật Khẩu</label>
            <input type="password" name="re_password" class="form-control-ice" placeholder="Xác nhận lại mật khẩu..." required>
        </div>

        <button type="submit" class="btn-register-laser">
            <i class="fa-solid fa-user-plus me-1"></i> TẠO TÀI KHOẢN BÁ KHÍ
        </button>
    </form>

    <div class="auth-footer">
        Đã có tài khoản? <a href="<?= url('/dang-nhap') ?>">Đăng nhập ngay</a>
    </div>
</div>
