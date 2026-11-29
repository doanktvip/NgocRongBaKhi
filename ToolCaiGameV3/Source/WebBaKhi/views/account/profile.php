<div class="grid-2">
    <!-- Left Column: Thông Tin Tài Khoản -->
    <div>
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">👤 Thông Tin Tài Khoản</h2>
                <?php if (!empty($account['active'])): ?>
                    <span class="badge" style="background: #16A34A; color: #FFF;">Đã Kích Hoạt</span>
                <?php else: ?>
                    <a href="<?= url('/account/active') ?>" class="badge badge-notice" style="text-decoration: underline;">Chưa Kích Hoạt (Kích hoạt ngay)</a>
                <?php endif; ?>
            </div>

            <div style="display: flex; flex-direction: column; gap: 14px; font-size: 14px;">
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">
                    <span style="color: #9CA3AF;">Mã tài khoản (ID):</span>
                    <span style="font-weight: 700;">#<?= $account['id'] ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">
                    <span style="color: #9CA3AF;">Tên đăng nhập:</span>
                    <span style="font-weight: 700; color: #F59E0B;"><?= e($account['username']) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">
                    <span style="color: #9CA3AF;">Hòm thư Email:</span>
                    <span><?= e($account['email'] ?: 'Chưa cập nhật') ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">
                    <span style="color: #9CA3AF;">Số dư VND:</span>
                    <span style="font-weight: 800; color: #4ADE80; font-family: var(--font-heading); font-size: 16px;">
                        <?= number_format($account['vnd']) ?> VNĐ
                    </span>
                </div>
                <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06); padding-bottom: 8px;">
                    <span style="color: #9CA3AF;">Thỏi Vàng Web:</span>
                    <span style="font-weight: 800; color: #FBBF24; font-family: var(--font-heading); font-size: 16px;">
                        <?= number_format($account['thoi_vang']) ?> Thỏi
                    </span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #9CA3AF;">Tổng đã nạp:</span>
                    <span style="font-weight: 700; color: #94A3B8;"><?= number_format($account['tongnap']) ?> VNĐ</span>
                </div>
            </div>

            <!-- Action Buttons Grid -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 24px;">
                <a href="<?= url('/payment') ?>" class="btn btn-primary btn-sm">Nạp Tiền</a>
                <a href="<?= url('/account/exchange') ?>" class="btn btn-gold btn-sm">Đổi Thỏi Vàng</a>
                <a href="<?= url('/account/change-password') ?>" class="btn btn-dark btn-sm">Đổi Mật Khẩu</a>
                <a href="<?= url('/account/invite') ?>" class="btn btn-dark btn-sm">Mời Bạn Bè</a>
            </div>

            <!-- Nút Giải kẹt acc -->
            <form action="<?= url('/account/kick') ?>" method="POST" style="margin-top: 14px;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-dark btn-block btn-sm" style="border-color: #DC2626; color: #F87171;" onclick="return confirm('Bạn có chắc muốn giải kẹt nhân vật và đưa về nhà không?')">
                    🚪 Giải Kẹt Tài Khoản / Đưa Về Nhà
                </button>
            </form>
        </div>
    </div>

    <!-- Right Column: Danh Sách Nhân Vật Trong Game -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">🎮 Nhân Vật Trong Game</h3>
            </div>

            <?php if (!empty($characters)): ?>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($characters as $char): ?>
                        <div style="background: #12151C; padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-weight: 700; color: #FFFFFF; font-size: 16px;"><?= e($char['name']) ?></span>
                                    <?php 
                                        $gender = (int)($char['gender'] ?? 0);
                                        $planet = $gender === 0 ? 'Trái Đất' : ($gender === 1 ? 'Namếc' : 'Xayda');
                                        $badgeClass = $gender === 0 ? 'badge-guide' : ($gender === 1 ? 'badge-chat' : 'badge-notice');
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= $planet ?></span>
                                </div>
                                <div style="font-size: 12px; color: #9CA3AF; margin-top: 4px;">
                                    <span>Sức mạnh: </span>
                                    <strong style="color: #F59E0B;"><?= number_format($char['power'] ?? 0) ?></strong>
                                </div>
                            </div>
                            <span class="badge" style="background: rgba(37,99,235,0.2); color: #60A5FA;">ID: #<?= $char['id'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 24px 0; color: #6B7280;">
                    <p style="font-size: 32px; margin-bottom: 8px;">🕹️</p>
                    <p>Bạn chưa tạo nhân vật nào trong game.</p>
                    <p style="font-size: 12px; margin-top: 4px;">Hãy tải game và đăng nhập bằng tài khoản này để tạo nhân vật!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
