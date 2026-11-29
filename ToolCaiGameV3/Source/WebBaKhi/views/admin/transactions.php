<div class="card">
    <div class="card-header">
        <h3 class="card-title">💳 Lịch Sử Giao Dịch & Biến Động Số Dư</h3>
    </div>

    <!-- Filter Type -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px;">
        <a href="<?= url('/admin/transactions?type=card') ?>" class="btn <?= ($type ?? 'card') === 'card' ? 'btn-primary' : 'btn-dark' ?> btn-sm">
            📱 Giao Dịch Thẻ Cào
        </a>
        <a href="<?= url('/admin/transactions?type=bank') ?>" class="btn <?= ($type ?? '') === 'bank' ? 'btn-primary' : 'btn-dark' ?> btn-sm">
            🏦 Chuyển Khoản Ngân Hàng
        </a>
    </div>

    <div class="table-responsive">
        <table class="table-custom">
            <thead>
                <?php if (($type ?? 'card') === 'bank'): ?>
                    <tr>
                        <th>Mã GD</th>
                        <th>Ngân Hàng</th>
                        <th>Số Tiền</th>
                        <th>Nội Dung</th>
                        <th>Account ID</th>
                        <th>Trạng Thái</th>
                        <th>Thời Gian</th>
                    </tr>
                <?php else: ?>
                    <tr>
                        <th>Mã Yêu Cầu</th>
                        <th>Account ID</th>
                        <th>Loại Thẻ</th>
                        <th>Mệnh Giá</th>
                        <th>Mã Thẻ / Serial</th>
                        <th>Trạng Thái</th>
                        <th>Thời Gian</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php if (!empty($transactions)): ?>
                    <?php foreach ($transactions as $tr): ?>
                        <tr>
                            <?php if (($type ?? 'card') === 'bank'): ?>
                                <td style="font-family: monospace; font-size: 13px;"><?= e($tr['tran_id']) ?></td>
                                <td><?= e($tr['bank_name']) ?></td>
                                <td style="color: #4ADE80; font-weight: 700;">+<?= number_format($tr['amount']) ?>đ</td>
                                <td style="font-size: 13px; color: #9CA3AF;"><?= e($tr['description']) ?></td>
                                <td><?= !empty($tr['account_id']) ? '#' . $tr['account_id'] : 'Chưa gán' ?></td>
                                <td><span class="badge" style="background: #16A34A; color: #FFF;"><?= e($tr['status']) ?></span></td>
                                <td style="font-size: 12px; color: #6B7280;"><?= date('d/m/Y H:i', strtotime($tr['created_at'])) ?></td>
                            <?php else: ?>
                                <td style="font-family: monospace; font-size: 12px;"><?= e($tr['request_id']) ?></td>
                                <td>#<?= $tr['account_id'] ?></td>
                                <td><span class="badge badge-guide"><?= e($tr['telco']) ?></span></td>
                                <td style="font-weight: 700; color: #F59E0B;"><?= number_format($tr['declared_value']) ?>đ</td>
                                <td style="font-family: monospace; font-size: 12px;"><?= e($tr['pin']) ?> / <?= e($tr['serial']) ?></td>
                                <td>
                                    <?php if ($tr['status'] === 1): ?>
                                        <span class="badge" style="background: #16A34A; color: #FFF;">Thành Công</span>
                                    <?php elseif ($tr['status'] === 2): ?>
                                        <span class="badge badge-notice">Thất Bại</span>
                                    <?php else: ?>
                                        <span class="badge badge-gold">Đang Xử Lý</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 12px; color: #6B7280;"><?= date('d/m/Y H:i', strtotime($tr['created_at'])) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; color: #6B7280; padding: 20px;">Chưa có dữ liệu giao dịch.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
