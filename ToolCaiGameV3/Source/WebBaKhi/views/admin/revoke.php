<div class="card">
    <div class="card-header">
        <h3 class="card-title">🔍 Quét & Thu Hồi Vật Phẩm Toàn Máy Chủ</h3>
    </div>

    <!-- Search / Scan Form -->
    <form action="<?= url('/admin/revoke') ?>" method="GET" style="display: flex; gap: 12px; align-items: flex-end; margin-bottom: 24px;">
        <div style="flex: 1; max-width: 300px;">
            <label class="form-label">Mã Vật Phẩm (Item Template ID)</label>
            <input type="number" name="item_id" class="form-control" placeholder="Ví dụ: 457 (Thỏi vàng)..." value="<?= $templateId ?: '' ?>" required>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" style="padding: 10px 18px;">
            Bắt Đầu Quét
        </button>

        <?php if ($templateId > 0 && !empty($holders)): ?>
            <form action="<?= url('/admin/revoke/server') ?>" method="POST" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="item_id" value="<?= $templateId ?>">
                <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; padding: 10px 18px;" onclick="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn thu hồi toàn bộ vật phẩm ID <?= $templateId ?> trên toàn bộ máy chủ?')">
                    🚨 Thu Hồi Toàn Bộ Server
                </button>
            </form>
        <?php endif; ?>
    </form>

    <?php if ($templateId > 0): ?>
        <div style="background: #12151C; padding: 14px 18px; border-radius: var(--radius-sm); border: 1px solid var(--border-color); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <span style="color: #9CA3AF; font-size: 13px;">Vật phẩm quét:</span>
                <strong style="color: #F59E0B; font-size: 16px; margin-left: 6px;">
                    <?= e($itemInfo['name'] ?? "Item #{$templateId}") ?>
                </strong>
            </div>
            <div>
                <span style="color: #9CA3AF; font-size: 13px;">Số nhân vật đang giữ:</span>
                <strong style="color: #4ADE80; font-size: 16px; margin-left: 6px;"><?= count($holders) ?> người</strong>
            </div>
        </div>

        <!-- Kết Quả Quét -->
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Nhân Vật</th>
                        <th>Account ID</th>
                        <th>Tổng Số Lượng</th>
                        <th>Vị Trí Cụ Thể (Hành trang / Rương / Người)</th>
                        <th>Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($holders)): ?>
                        <?php foreach ($holders as $h): ?>
                            <tr>
                                <td style="font-weight: 700; color: #FFFFFF;"><?= e($h['player_name']) ?></td>
                                <td>#<?= $h['account_id'] ?></td>
                                <td style="font-weight: 800; color: #F87171; font-size: 15px;">x<?= number_format($h['total_qty']) ?></td>
                                <td style="font-size: 13px; color: #D1D5DB;">
                                    <?php foreach ($h['details'] as $dt): ?>
                                        <span class="badge" style="background: #1F2937; color: #9CA3AF; margin-right: 4px;">
                                            <?= $dt['location'] ?> (Ô <?= $dt['slot'] ?>): x<?= $dt['quantity'] ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <form action="<?= url('/admin/revoke/player') ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="player_id" value="<?= $h['player_id'] ?>">
                                        <input type="hidden" name="item_id" value="<?= $templateId ?>">
                                        <button type="submit" class="btn btn-sm" style="background: #DC2626; color: #FFF; padding: 4px 8px; font-size: 11px;" onclick="return confirm('Thu hồi toàn bộ item này khỏi nhân vật <?= e($h['player_name']) ?>?')">
                                            Thu Hồi
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: #6B7280; padding: 20px;">Không có nhân vật nào đang giữ vật phẩm này.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
