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
    <a class="admin-stat admin-stat--link" href="<?= e(url('/admin/transfers?status=0')) ?>">
        <div class="admin-stat__label">Chờ duyệt</div>
        <div class="admin-stat__value tabular" style="color: #fb923c;"><?= number_format((int) ($stats['pending_transfers'] ?? 0), 0, ',', '.') ?></div>
    </a>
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
                        <th>Cộng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_transfers'] as $tx): ?>
                        <?php
                        $isCredited = (int) ($tx['is_credited'] ?? 0) === 1;
                        $txStatus = (int) ($tx['status'] ?? 0);
                        $statusBadgeClass = $txStatus === 1 ? 'badge--green' : ($txStatus === -1 ? 'badge--red' : 'badge--orange');
                        $statusLabel = $txStatus === 1 ? 'Thành công' : ($txStatus === -1 ? 'Từ chối' : 'Chờ duyệt');
                        ?>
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
                            <td>
                                <span class="badge <?= $isCredited ? 'badge--green' : 'badge--orange' ?>">
                                    <?= $isCredited ? 'Đã cộng' : 'Chưa cộng' ?>
                                </span>
                            </td>
                            <td><span class="badge <?= $statusBadgeClass ?>"><?= $statusLabel ?></span></td>
                            <td class="tabular"><?= e(date('d/m/Y H:i', strtotime((string) $tx['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
