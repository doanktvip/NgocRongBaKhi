<div style="max-width: 520px; margin: 20px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">⭐ Kích Hoạt Thành Viên</h2>
            <a href="<?= url('/account/profile') ?>" class="btn btn-dark btn-sm">Quay Lại</a>
        </div>

        <div style="font-size: 14px; line-height: 1.8; color: #D1D5DB; margin-bottom: 24px;">
            <p><strong>Đặc quyền khi kích hoạt tài khoản chính thức:</strong></p>
            <ul style="margin-left: 20px; margin-top: 8px;">
                <li>Mở khóa toàn quyền giao dịch vật phẩm giữa người chơi.</li>
                <li>Mở khóa tính năng trò chuyện trên kênh Thế Giới (Chat KTG).</li>
                <li>Không bị giới hạn thời gian chơi mỗi ngày.</li>
                <li>Nhận thêm ưu đãi khi tham gia các sự kiện máy chủ.</li>
            </ul>

            <div style="background: #12151C; padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); margin-top: 16px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                    <span style="color: #9CA3AF;">Phí kích hoạt:</span>
                    <strong style="color: #EA580C; font-family: var(--font-heading); font-size: 16px;">10.000 VNĐ</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Số dư hiện có:</span>
                    <strong style="color: #4ADE80; font-family: var(--font-heading); font-size: 16px;"><?= number_format($account['vnd'] ?? 0) ?> VNĐ</strong>
                </div>
            </div>
        </div>

        <?php if (!empty($account['active'])): ?>
            <div class="alert alert-success" style="text-align: center; justify-content: center;">
                <span>✓ Tài khoản của bạn đã được kích hoạt thành công!</span>
            </div>
        <?php else: ?>
            <?php if (($account['vnd'] ?? 0) >= 10000): ?>
                <form action="<?= url('/account/activate') ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-block" onclick="return confirm('Bạn có chắc chắn muốn dùng 10.000 VNĐ để kích hoạt tài khoản không?')">
                        Xác Nhận Kích Hoạt (Trừ 10.000 VNĐ)
                    </button>
                </form>
            <?php else: ?>
                <div style="text-align: center;">
                    <p style="color: #F87171; margin-bottom: 12px; font-size: 13px;">Số dư của bạn không đủ 10.000 VNĐ để kích hoạt.</p>
                    <a href="<?= url('/payment') ?>" class="btn btn-primary btn-block">Nạp Tiền Vào Tài Khoản</a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
