<style>
    .profile-grid { display: grid; grid-template-columns: 320px 1fr; gap: 24px; }
    .card {
        background: var(--card-dark);
        border: 1px solid var(--card-border);
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        margin-bottom: 24px;
    }
    .card-title {
        font-size: 1.1rem;
        font-weight: 800;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 8px;
        color: #fff;
    }
    .user-info-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.06);
        font-size: 0.9rem;
    }
    .user-info-row:last-child { border-bottom: none; }
    .user-info-row .label { color: var(--text-muted); }
    .user-info-row .val { font-weight: 700; color: #fff; }
    .badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 800;
    }
    .badge-active { background: rgba(34, 197, 94, 0.2); color: #4ade80; border: 1px solid var(--success); }
    .badge-inactive { background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid var(--danger); }
    .btn-act {
        display: inline-block;
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-weight: 700;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
        width: 100%;
        text-align: center;
        margin-top: 10px;
    }
    .btn-act:hover { background: var(--primary-hover); }
    .player-card {
        background: rgba(15, 23, 42, 0.6);
        border: 1px solid var(--card-border);
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .player-name { font-size: 1.05rem; font-weight: 800; color: #38bdf8; }
    .player-stats { font-size: 0.85rem; color: var(--text-muted); margin-top: 4px; }
    @media (max-width: 850px) {
        .profile-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="profile-grid">
    <!-- CỘT TRÁI: THÔNG TIN TÀI KHOẢN -->
    <div>
        <div class="card">
            <h3 class="card-title"><i class="fa-solid fa-id-card"></i> Tài Khoản</h3>
            <div class="user-info-row">
                <span class="label">Tên đăng nhập:</span>
                <span class="val"><?= htmlspecialchars($user['username']) ?></span>
            </div>
            <div class="user-info-row">
                <span class="label">ID tài khoản:</span>
                <span class="val">#<?= $user['id'] ?></span>
            </div>
            <div class="user-info-row">
                <span class="label">Số dư VNĐ:</span>
                <span class="val" style="color:#38bdf8;"><?= number_format($user['vnd']) ?> đ</span>
            </div>
            <div class="user-info-row">
                <span class="label">Thỏi vàng trên Web:</span>
                <span class="val" style="color:#facc15;"><?= number_format($user['thoi_vang']) ?> thỏi</span>
            </div>
            <div class="user-info-row">
                <span class="label">Tổng nạp tích lũy:</span>
                <span class="val"><?= number_format($user['tongnap']) ?> đ</span>
            </div>
            <div class="user-info-row">
                <span class="label">Trạng thái:</span>
                <span class="val">
                    <?php if ((int)$user['active'] === 1): ?>
                        <span class="badge badge-active"><i class="fa-solid fa-check"></i> Đã Kích Hoạt</span>
                    <?php else: ?>
                        <span class="badge badge-inactive"><i class="fa-solid fa-lock"></i> Chưa Kích Hoạt</span>
                    <?php endif; ?>
                </span>
            </div>

            <?php if ((int)$user['active'] === 0): ?>
                <form action="/tai-khoan/kich-hoat" method="POST" style="margin-top:14px;" onsubmit="return confirm('Bạn có chắc muốn dùng 20.000 VNĐ để mở thành viên vĩnh viễn?');">
                    <button type="submit" class="btn-act" style="background:linear-gradient(135deg, #10b981, #059669);">
                        <i class="fa-solid fa-unlock"></i> Mở Thành Viên (20.000 đ)
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fa-solid fa-key"></i> Đổi Mật Khẩu</h3>
            <form action="/tai-khoan/doi-mat-khau" method="POST">
                <div style="margin-bottom:12px;">
                    <input type="password" name="old_password" class="form-control" placeholder="Mật khẩu hiện tại..." required style="width:100%; padding:10px; border-radius:8px; background:#0f172a; border:1px solid #334155; color:#fff;">
                </div>
                <div style="margin-bottom:12px;">
                    <input type="password" name="new_password" class="form-control" placeholder="Mật khẩu mới (>= 6 ký tự)..." required style="width:100%; padding:10px; border-radius:8px; background:#0f172a; border:1px solid #334155; color:#fff;">
                </div>
                <div style="margin-bottom:12px;">
                    <input type="password" name="re_password" class="form-control" placeholder="Nhập lại mật khẩu mới..." required style="width:100%; padding:10px; border-radius:8px; background:#0f172a; border:1px solid #334155; color:#fff;">
                </div>
                <button type="submit" class="btn-act"><i class="fa-solid fa-check"></i> Lưu Mật Khẩu</button>
            </form>
        </div>
    </div>

    <!-- CỘT PHẢI: NHÂN VẬT & GIAO DỊCH -->
    <div>
        <div class="card">
            <h3 class="card-title"><i class="fa-solid fa-gamepad"></i> Nhân Vật Trong Game (<?= count($players) ?>)</h3>
            <?php if (empty($players)): ?>
                <p style="color:var(--text-muted); font-size:0.95rem;">Bạn chưa tạo nhân vật nào trong game. Hãy tải game và đăng nhập để tạo nhân vật đầu tiên!</p>
            <?php else: ?>
                <?php foreach ($players as $pl): ?>
                    <div class="player-card">
                        <div>
                            <div class="player-name"><?= htmlspecialchars($pl['name']) ?></div>
                            <div class="player-stats">
                                Hành tinh: <strong><?= $pl['gender_name'] ?></strong> | 
                                Vàng: <strong><?= number_format($pl['gold']) ?></strong> | 
                                Ngọc: <strong><?= number_format($pl['gem']) ?></strong>
                            </div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:0.85rem; color:#facc15; font-weight:700;">Sức mạnh:</div>
                            <div style="font-size:1.05rem; font-weight:900; color:#fff;"><?= number_format($pl['power']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fa-solid fa-coins"></i> Đổi Thỏi Vàng Vào Game</h3>
            <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:14px;">Tỉ lệ quy đổi: <strong>10.000 VNĐ = 10 Thỏi vàng</strong> (Sau khi đổi, thỏi vàng sẽ được lưu trên tài khoản web để rút về nhân vật).</p>
            <form action="/tai-khoan/doi-thoi-vang" method="POST" style="display:flex; gap:10px; align-items:center;">
                <select name="vnd_amount" style="flex:1; padding:11px; border-radius:8px; background:#0f172a; border:1px solid #334155; color:#fff; font-weight:600;">
                    <option value="10000">10.000 đ (Nhận 10 Thỏi vàng)</option>
                    <option value="20000">20.000 đ (Nhận 20 Thỏi vàng)</option>
                    <option value="50000">50.000 đ (Nhận 50 Thỏi vàng)</option>
                    <option value="100000">100.000 đ (Nhận 100 Thỏi vàng)</option>
                    <option value="200000">200.000 đ (Nhận 200 Thỏi vàng)</option>
                    <option value="500000">500.000 đ (Nhận 500 Thỏi vàng)</option>
                </select>
                <button type="submit" class="btn-act" style="width:auto; padding:11px 24px; margin:0;"><i class="fa-solid fa-arrow-right-arrow-left"></i> Đổi Ngay</button>
            </form>
        </div>
    </div>
</div>
