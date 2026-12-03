<div class="admin-stats">
    <div class="admin-stat">
        <div class="admin-stat__label">Tổng tài khoản</div>
        <div class="admin-stat__value tabular"><?= number_format((int) $stats['total_accounts'], 0, ',', '.') ?></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat__label">Đang Online</div>
        <div class="admin-stat__value tabular" style="color: #4ade80;"><?= number_format((int) $stats['online_accounts'], 0, ',', '.') ?></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat__label">Bị khóa (Ban)</div>
        <div class="admin-stat__value tabular" style="color: #f87171;"><?= number_format((int) $stats['banned_accounts'], 0, ',', '.') ?></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat__label">Tổng nạp hệ thống</div>
        <div class="admin-stat__value tabular" style="color: var(--gold);"><?= number_format((int) $stats['total_topup'], 0, ',', '.') ?> đ</div>
    </div>
</div>

<div class="card">
    <h2 class="card__title">Giao dịch nạp gần đây</h2>
    <?php if (empty($stats['recent_transfers'])): ?>
        <p class="text-muted">Chưa có giao dịch nạp nào.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tài khoản</th>
                        <th>Ngân hàng</th>
                        <th>Số tiền</th>
                        <th>Hồng ngọc</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_transfers'] as $tx): ?>
                        <tr>
                            <td class="tabular">#<?= (int) $tx['id'] ?></td>
                            <td>
                                <?php if (!empty($tx['account_id'])): ?>
                                    <a href="<?= e(url('/admin/accounts/' . (int) $tx['account_id'])) ?>" style="color: var(--accent-hover);">
                                        <?= e($tx['username'] ?? ('#' . (int) $tx['account_id'])) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($tx['bank_name']) ?></td>
                            <td class="tabular"><?= number_format((int) $tx['amount'], 0, ',', '.') ?> đ</td>
                            <td class="tabular"><?= number_format((int) $tx['hong_ngoc_nhan'], 0, ',', '.') ?></td>
                            <td><span class="badge badge--orange"><?= e($tx['status']) ?></span></td>
                            <td class="tabular"><?= e(date('d/m/Y H:i', strtotime((string) $tx['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
