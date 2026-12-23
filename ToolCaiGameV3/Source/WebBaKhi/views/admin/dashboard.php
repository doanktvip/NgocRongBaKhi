<?php
$serversHealth = is_array($serversHealth ?? null) ? $serversHealth : [];
$serverSummary = is_array($serverSummary ?? null) ? $serverSummary : ['total_servers' => 0, 'online_servers' => 0, 'total_online_players' => 0, 'any_maintenance' => false];
$hasLiveHealth = (int) ($serverSummary['online_servers'] ?? 0) > 0;
$liveOnlineCount = $hasLiveHealth
    ? (int) ($serverSummary['total_online_players'] ?? 0)
    : (int) ($stats['online_accounts'] ?? 0);
$chartPayload = is_array($chartPayload ?? null) ? $chartPayload : [];
?>

<div class="admin-stats">
    <div class="admin-stat">
        <div class="admin-stat__label">Tổng tài khoản</div>
        <div class="admin-stat__value tabular"><?= number_format((int) $stats['total_accounts'], 0, ',', '.') ?></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat__label"><?= $hasLiveHealth ? 'Đang Online (Live)' : 'Đang Online (DB)' ?></div>
        <div class="admin-stat__value tabular" style="color: #4ade80;"><?= number_format($liveOnlineCount, 0, ',', '.') ?></div>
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

<?php if (!empty($serversHealth)): ?>
<div class="card u-mb-md">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-sm">
        <h2 class="card__title" style="margin: 0;">Trạng thái Máy chủ Realtime</h2>
        <span class="badge <?= $hasLiveHealth ? 'badge--green' : 'badge--red' ?> tabular">
            <?= (int) ($serverSummary['online_servers'] ?? 0) ?> / <?= (int) ($serverSummary['total_servers'] ?? 0) ?> máy chủ online
        </span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Máy chủ</th>
                    <th>Trạng thái</th>
                    <th>Người chơi</th>
                    <th>Tỉ lệ EXP</th>
                    <th>Bảo trì</th>
                    <th>vs_item</th>
                    <th>Kiểm tra lúc</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($serversHealth as $sv):
                    $isOnline = !empty($sv['online']);
                    $isMaint = !empty($sv['maintenance_running']);
                ?>
                    <tr>
                        <td><strong>#<?= (int) $sv['id'] ?> — <?= e((string) $sv['name']) ?></strong></td>
                        <td>
                            <span class="badge <?= $isOnline ? 'badge--green' : 'badge--red' ?>">
                                <?= $isOnline ? 'Online' : 'Offline' ?>
                            </span>
                        </td>
                        <td class="tabular">
                            <strong><?= number_format((int) $sv['online_players'], 0, ',', '.') ?></strong>
                            / <?= number_format((int) $sv['max_player'], 0, ',', '.') ?>
                        </td>
                        <td class="tabular">x<?= (int) $sv['rate_exp_server'] ?></td>
                        <td>
                            <span class="badge <?= $isMaint ? 'badge--orange' : 'badge--green' ?>">
                                <?= $isMaint ? 'Đang bảo trì' : 'Bình thường' ?>
                            </span>
                        </td>
                        <td class="tabular"><?= $isOnline ? (int) $sv['vs_item'] : '—' ?></td>
                        <td class="tabular u-text-xs u-muted">
                            <?= e((string) ($sv['checked_at'] ?? '')) ?>
                            <?php if (!$isOnline && !empty($sv['message'])): ?>
                                <div class="u-text-xs" style="color: #f87171;"><?= e((string) $sv['message']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card u-mb-md">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-md">
        <div>
            <h2 class="card__title" style="margin: 0 0 4px;">Biểu đồ Doanh thu nạp và Đăng ký mới</h2>
            <div class="u-flex-wrap u-gap-md u-text-sm u-muted tabular">
                <span>Doanh thu: <strong id="chart-total-revenue" style="color: var(--gold);">—</strong> (<span id="chart-total-transfers">—</span>)</span>
                <span>Đăng ký mới: <strong id="chart-total-registrations" style="color: #4ade80;">—</strong></span>
            </div>
        </div>
        <div class="u-flex-wrap u-gap-xs">
            <button type="button" class="btn btn--primary btn--sm" data-chart-range="7">7 ngày</button>
            <button type="button" class="btn btn--ghost btn--sm" data-chart-range="30">30 ngày</button>
        </div>
    </div>

    <div class="grid grid--2" style="gap: 18px;">
        <div>
            <div class="u-text-sm u-muted u-mb-xs">Doanh thu nạp thành công (VNĐ / ngày)</div>
            <canvas id="chart-revenue" style="width: 100%; display: block;" aria-label="Biểu đồ doanh thu nạp theo ngày"></canvas>
        </div>
        <div>
            <div class="u-text-sm u-muted u-mb-xs">Tài khoản đăng ký mới (tài khoản / ngày)</div>
            <canvas id="chart-registrations" style="width: 100%; display: block;" aria-label="Biểu đồ đăng ký mới theo ngày"></canvas>
        </div>
    </div>
    <script type="application/json" id="dashboard-charts-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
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
                        $statusBadgeClass = match ($txStatus) {
                            1 => 'badge--green',
                            2 => 'badge--gold',
                            -1 => 'badge--red',
                            default => 'badge--orange',
                        };
                        $statusLabel = match ($txStatus) {
                            1 => 'Thành công',
                            2 => 'Đang đồng bộ',
                            -1 => 'Từ chối',
                            default => 'Chờ duyệt',
                        };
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
