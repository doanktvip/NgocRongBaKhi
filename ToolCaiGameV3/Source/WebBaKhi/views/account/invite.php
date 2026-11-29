<div class="card">
    <div class="card-header">
        <h2 class="card-title">🤝 Giới Thiệu Bạn Bè - Nhận Hoa Hồng Thỏi Vàng</h2>
        <a href="<?= url('/account/profile') ?>" class="btn btn-dark btn-sm">Quay Lại</a>
    </div>

    <!-- Referral Link Box -->
    <div style="background: #12151C; padding: 20px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); margin-bottom: 24px;">
        <label class="form-label">Liên Kết Giới Thiệu Của Bạn</label>
        <div style="display: flex; gap: 8px;">
            <input type="text" id="ref-url" class="form-control" value="<?= e($referralUrl) ?>" readonly style="background: #181C24;">
            <button type="button" class="btn btn-primary btn-sm" onclick="copyRefUrl(this)">Sao Chép</button>
        </div>
        <div style="font-size: 13px; color: #9CA3AF; margin-top: 10px;">
            Mã giới thiệu của bạn là: <strong style="color: #F59E0B;"><?= e($referralCode) ?></strong>
        </div>
    </div>

    <!-- Referral Rules -->
    <div style="font-size: 14px; line-height: 1.7; color: #D1D5DB; margin-bottom: 24px;">
        <h3 style="font-size: 16px; color: #EA580C; margin-bottom: 6px;">Chính sách thưởng người giới thiệu:</h3>
        <ul style="margin-left: 20px;">
            <li>Khi bạn bè đăng ký tài khoản qua liên kết giới thiệu và kích hoạt thành viên: Bạn nhận ngay <strong>10 Thỏi Vàng</strong>.</li>
            <li>Mỗi khi người được giới thiệu nạp tiền vào game: Bạn nhận thêm <strong>5% hoa hồng</strong> quy đổi thành thỏi vàng.</li>
        </ul>
    </div>

    <!-- Referees List -->
    <h3 style="font-size: 16px; margin-bottom: 12px;">Danh Sách Bạn Bè Đã Giới Thiệu (<?= count($referrals) ?>)</h3>
    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tên Tài Khoản</th>
                    <th>Trạng Thái Kích Hoạt</th>
                    <th>Ngày Tham Gia</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($referrals)): ?>
                    <?php foreach ($referrals as $idx => $rf): ?>
                        <tr>
                            <td>#<?= $idx + 1 ?></td>
                            <td style="font-weight: 600; color: #FFFFFF;"><?= e($rf['username']) ?></td>
                            <td>
                                <?php if (!empty($rf['active'])): ?>
                                    <span class="badge" style="background: #16A34A; color: #FFF;">Đã Kích Hoạt</span>
                                <?php else: ?>
                                    <span class="badge badge-notice">Chưa Kích Hoạt</span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #6B7280; font-size: 13px;"><?= date('d/m/Y', strtotime($rf['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #6B7280; padding: 20px;">Bạn chưa giới thiệu người chơi nào. Hãy chia sẻ liên kết để nhận quà!</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function copyRefUrl(btn) {
    const input = document.getElementById('ref-url');
    input.select();
    navigator.clipboard.writeText(input.value).then(() => {
        const orig = btn.innerText;
        btn.innerText = 'Đã chép!';
        setTimeout(() => btn.innerText = orig, 2000);
    });
}
</script>
