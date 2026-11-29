<div style="max-width: 680px; margin: 20px auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">🪙 Quy Đổi Thỏi Vàng Vào Game</h2>
            <a href="<?= url('/account/profile') ?>" class="btn btn-dark btn-sm">Quay Lại</a>
        </div>

        <!-- Current Balance -->
        <div style="background: #12151C; padding: 14px 18px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <div>
                <span style="color: #9CA3AF; font-size: 13px;">Số Dư Hiện Tại:</span>
                <div style="font-family: var(--font-heading); font-size: 20px; font-weight: 800; color: #4ADE80;">
                    <?= number_format($account['vnd'] ?? 0) ?> VNĐ
                </div>
            </div>
            <div>
                <span style="color: #9CA3AF; font-size: 13px;">Thỏi Vàng Sở Hữu:</span>
                <div style="font-family: var(--font-heading); font-size: 20px; font-weight: 800; color: #FBBF24;">
                    <?= number_format($account['thoi_vang'] ?? 0) ?> Thỏi
                </div>
            </div>
            <a href="<?= url('/payment') ?>" class="btn btn-primary btn-sm">Nạp Thêm</a>
        </div>

        <!-- Rate Options Form -->
        <form action="<?= url('/account/exchange') ?>" method="POST">
            <?= csrf_field() ?>

            <label class="form-label">Chọn Gói Quy Đổi Thỏi Vàng</label>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; margin-bottom: 24px;">
                <?php foreach ($rates as $tier): ?>
                    <label style="background: #141820; border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 14px; display: flex; align-items: center; gap: 12px; cursor: pointer; transition: all 0.2s;" class="rate-radio-card">
                        <input type="radio" name="amount" value="<?= $tier['vnd'] ?>" required style="accent-color: #EA580C; width: 18px; height: 18px;">
                        <div style="flex: 1;">
                            <div style="font-weight: 700; color: #FFFFFF; font-size: 15px;"><?= number_format($tier['vnd']) ?> VNĐ</div>
                            <div style="color: #F59E0B; font-weight: 600; font-size: 13px;">
                                🪙 Nhận: <strong><?= $tier['thoi_vang'] ?> Thỏi Vàng</strong>
                                <?php if ($tier['bonus'] > 0): ?>
                                    <span class="badge badge-gold" style="font-size: 10px; margin-left: 4px;">+<?= $tier['bonus'] ?>%</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block" onclick="return confirm('Bạn có chắc chắn muốn thực hiện quy đổi gói này không?')">
                Xác Nhận Quy Đổi Ngay
            </button>
        </form>

        <p style="margin-top: 16px; font-size: 12px; color: #9CA3AF; text-align: center;">
            * Thỏi vàng sẽ được cộng trực tiếp vào hòm thư hoặc nhân vật trong game khi người chơi vào game gặp NPC Quy Đổi.
        </p>
    </div>
</div>
