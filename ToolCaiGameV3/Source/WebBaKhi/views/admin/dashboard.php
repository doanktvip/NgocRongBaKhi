<!-- KPI Cards -->
<div class="grid-4" style="margin-bottom: 24px;">
    <div class="card" style="margin-bottom: 0;">
        <span style="color: #9CA3AF; font-size: 13px; text-transform: uppercase;">Tổng Tài Khoản</span>
        <div style="font-family: var(--font-heading); font-size: 26px; font-weight: 800; color: #FFFFFF; margin-top: 4px;">
            <?= number_format($kpi['total_accounts'] ?? 0) ?>
        </div>
    </div>
    <div class="card" style="margin-bottom: 0;">
        <span style="color: #9CA3AF; font-size: 13px; text-transform: uppercase;">Tổng Nhân Vật</span>
        <div style="font-family: var(--font-heading); font-size: 26px; font-weight: 800; color: #60A5FA; margin-top: 4px;">
            <?= number_format($kpi['total_players'] ?? 0) ?>
        </div>
    </div>
    <div class="card" style="margin-bottom: 0;">
        <span style="color: #9CA3AF; font-size: 13px; text-transform: uppercase;">Đang Online</span>
        <div style="font-family: var(--font-heading); font-size: 26px; font-weight: 800; color: #4ADE80; margin-top: 4px;">
            <?= number_format($kpi['online_players'] ?? 0) ?>
        </div>
    </div>
    <div class="card" style="margin-bottom: 0;">
        <span style="color: #9CA3AF; font-size: 13px; text-transform: uppercase;">Doanh Thu Hôm Nay</span>
        <div style="font-family: var(--font-heading); font-size: 26px; font-weight: 800; color: #F59E0B; margin-top: 4px;">
            <?= number_format($kpi['revenue_today'] ?? 0) ?>đ
        </div>
    </div>
</div>

<!-- Nghi Vấn Clone IPs (>=3 accs) -->
<?php if (!empty($cloneIps)): ?>
    <div class="card" style="border-color: #DC2626; background: rgba(220, 38, 38, 0.05);">
        <div class="card-header" style="border-bottom-color: rgba(220, 38, 38, 0.3);">
            <h3 class="card-title" style="color: #F87171;">⚠️ Cảnh Báo Nghi Vấn Tài Khoản Clone (Cùng IP >= 3 Acc)</h3>
        </div>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
            <?php foreach ($cloneIps as $cl): ?>
                <div style="background: #181C24; border: 1px solid var(--border-color); padding: 10px 14px; border-radius: var(--radius-sm); display: flex; align-items: center; gap: 12px;">
                    <div>
                        <span style="font-family: monospace; font-weight: 700; color: #FFFFFF;"><?= e($cl['ip_address']) ?></span>
                        <span style="font-size: 12px; color: #F59E0B; margin-left: 6px;">(<?= $cl['account_count'] ?> tài khoản)</span>
                    </div>
                    <form action="<?= url('/admin/ban-clones') ?>" method="POST" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ip" value="<?= e($cl['ip_address']) ?>">
                        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; padding: 4px 8px; font-size: 11px;" onclick="return confirm('Cấm IP <?= e($cl['ip_address']) ?> và khóa toàn bộ tài khoản liên quan?')">
                            Cấm Hàng Loạt
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Quản Lý Tài Khoản -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">👥 Quản Lý Tài Khoản Người Chơi</h3>
        <form action="<?= url('/admin') ?>" method="GET" style="display: flex; gap: 8px;">
            <input type="text" name="search" class="form-control" style="width: 240px; padding: 6px 10px; font-size: 13px;" placeholder="Tìm username, email, IP..." value="<?= e($search) ?>">
            <button type="submit" class="btn btn-dark btn-sm">Tìm Kiếm</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên Tài Khoản</th>
                    <th>VND</th>
                    <th>Thỏi Vàng</th>
                    <th>Kích Hoạt</th>
                    <th>Trạng Thái</th>
                    <th>IP Đăng Nhập</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($paginator) && !empty($paginator->getItems())): ?>
                    <?php foreach ($paginator->getItems() as $acc): ?>
                        <tr>
                            <td>#<?= $acc['id'] ?></td>
                            <td>
                                <strong style="color: #FFFFFF;"><?= e($acc['username']) ?></strong>
                                <?php if (!empty($acc['is_admin'])): ?>
                                    <span class="badge badge-admin" style="font-size: 10px; margin-left: 4px;">ADMIN</span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #4ADE80; font-weight: 600;"><?= number_format($acc['vnd']) ?>đ</td>
                            <td style="color: #FBBF24; font-weight: 600;"><?= number_format($acc['thoi_vang']) ?></td>
                            <td>
                                <?php if (!empty($acc['active'])): ?>
                                    <span class="badge" style="background: #16A34A; color: #FFF;">Active</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #4B5563; color: #D1D5DB;">Chưa</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($acc['ban'])): ?>
                                    <span class="badge badge-notice">ĐÃ KHÓA</span>
                                <?php else: ?>
                                    <span class="badge" style="background: #16A34A; color: #FFF;">Bình Thường</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-family: monospace; font-size: 12px; color: #9CA3AF;"><?= e($acc['ip_address'] ?? 'N/A') ?></td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <!-- Nút Khóa / Mở Khóa -->
                                    <form action="<?= url('/admin/ban') ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="account_id" value="<?= $acc['id'] ?>">
                                        <input type="hidden" name="status" value="<?= !empty($acc['ban']) ? '0' : '1' ?>">
                                        <button type="submit" class="btn btn-dark btn-sm" style="padding: 4px 8px; font-size: 11px;">
                                            <?= !empty($acc['ban']) ? 'Mở Khóa' : 'Khóa Acc' ?>
                                        </button>
                                    </form>

                                    <!-- Nút Cộng/Trừ Tiền Modal Popup -->
                                    <button type="button" class="btn btn-primary btn-sm" style="padding: 4px 8px; font-size: 11px;" onclick="promptAdjustBalance(<?= $acc['id'] ?>, '<?= e($acc['username']) ?>')">
                                        ± Tiền
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align: center; color: #6B7280; padding: 20px;">Không tìm thấy tài khoản nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if (!empty($paginator) && $paginator->getTotalPages() > 1): ?>
        <div style="display: flex; justify-content: center; gap: 6px; margin-top: 20px;">
            <?php for ($i = 1; $i <= $paginator->getTotalPages(); $i++): ?>
                <a href="<?= url('/admin?search=' . urlencode($search) . '&page=' . $i) ?>" 
                   class="btn <?= $i === $paginator->getCurrentPage() ? 'btn-primary' : 'btn-dark' ?> btn-sm">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Hidden Form Điều Chỉnh Tiền -->
<form id="form-adjust" action="<?= url('/admin/adjust-balance') ?>" method="POST" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="account_id" id="adjust-account-id">
    <input type="hidden" name="vnd" id="adjust-vnd">
    <input type="hidden" name="thoi_vang" id="adjust-thoi-vang">
</form>

<script>
function promptAdjustBalance(accId, username) {
    const vnd = prompt(`Nhập số tiền VND muốn cộng (hoặc trừ ghi số âm) cho tài khoản [${username}]:`, '0');
    if (vnd === null) return;
    const tv = prompt(`Nhập số Thỏi Vàng muốn cộng (hoặc trừ ghi số âm) cho tài khoản [${username}]:`, '0');
    if (tv === null) return;

    document.getElementById('adjust-account-id').value = accId;
    document.getElementById('adjust-vnd').value = parseInt(vnd) || 0;
    document.getElementById('adjust-thoi-vang').value = parseInt(tv) || 0;
    document.getElementById('form-adjust').submit();
}
</script>
