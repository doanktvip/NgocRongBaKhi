<?php
$pendingCount = count($pending);
$serversHealth = is_array($serversHealth ?? null) ? $serversHealth : [];
?>
<?php if (!empty($serversHealth)): ?>
<div class="card u-mb-md">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-sm">
        <strong>Trạng thái Máy chủ Realtime</strong>
        <span class="u-muted u-text-xs">Tự làm mới cache mỗi 12 giây</span>
    </div>
    <div class="u-flex-wrap u-gap-sm">
        <?php foreach ($serversHealth as $svh):
            $isOnline = !empty($svh['online']);
            $isMaint = !empty($svh['maintenance_running']);
            $badgeClass = !$isOnline ? 'badge--red' : ($isMaint ? 'badge--orange' : 'badge--green');
            $badgeText = !$isOnline ? 'Offline' : ($isMaint ? 'Đang bảo trì' : 'Online');
        ?>
            <div style="padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <strong>#<?= (int) $svh['id'] ?> <?= e((string) $svh['name']) ?></strong>
                <span class="badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                <span class="u-text-sm u-muted tabular">
                    Online: <strong><?= number_format((int) $svh['online_players'], 0, ',', '.') ?></strong>/<?= number_format((int) $svh['max_player'], 0, ',', '.') ?>
                    &middot; EXP x<?= (int) $svh['rate_exp_server'] ?>
                    <?php if ($isOnline && (int) $svh['vs_item'] > 0): ?>
                        &middot; vs_item: <?= (int) $svh['vs_item'] ?>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<div class="card u-mb-md">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-md">
        <div>
            <h2 class="card__title" style="margin: 0 0 4px;">Hàng đợi đồng bộ sang Java Server</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">
                Chế độ hiện tại:
                <?php if ($autoSync): ?>
                    <span class="badge badge--green">Tự động đồng bộ (auto_sync_data = true)</span>
                <?php else: ?>
                    <span class="badge badge--orange">Đồng bộ thủ công (auto_sync_data = false)</span>
                <?php endif; ?>
                &middot; Thứ tự nạp tự động: <code>item_options &rarr; items &rarr; shops &rarr; các module còn lại</code>.
            </p>
        </div>

        <form method="POST" action="<?= e(url('/admin/sync/push')) ?>" class="u-flex-wrap u-gap-sm u-items-center" id="sync-all-form">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="mode" value="pending">
            <select name="server_id" class="form-input" aria-label="Chọn máy chủ đồng bộ" style="min-width: 180px;">
                <option value="all">Tất cả máy chủ (<?= count($servers) ?>)</option>
                <?php foreach ($servers as $sv): ?>
                    <option value="<?= (int) $sv['id'] ?>">#<?= (int) $sv['id'] ?> — <?= e((string) ($sv['name'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn--primary" id="btn-sync-pending" <?= $pendingCount === 0 ? 'disabled' : '' ?>>
                Đồng bộ tất cả đang chờ (<?= $pendingCount ?>)
            </button>
        </form>
    </div>
</div>

<?php if ($lastReport !== null): ?>
<div class="card u-mb-md">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-sm">
        <strong>Kết quả đồng bộ gần nhất (<?= e((string) ($lastReport['pushed_at'] ?? '')) ?>)</strong>
        <span class="badge <?= (int) ($lastReport['ok_count'] ?? 0) === (int) ($lastReport['total_count'] ?? 0) ? 'badge--green' : 'badge--orange' ?>">
            <?= (int) ($lastReport['ok_count'] ?? 0) ?> / <?= (int) ($lastReport['total_count'] ?? 0) ?> module thành công &middot; <?= e((string) ($lastReport['target'] ?? '')) ?>
        </span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Endpoint</th>
                    <th>Trạng thái</th>
                    <th>Chi tiết từng máy chủ</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($lastReport['rows'] ?? [] as $row): ?>
                <tr>
                    <td><strong><?= e((string) ($row['label'] ?? $row['module'])) ?></strong></td>
                    <td><code><?= e((string) ($row['endpoint'] ?? '')) ?></code></td>
                    <td>
                        <span class="badge <?= !empty($row['synced']) ? 'badge--green' : 'badge--red' ?>">
                            <?= !empty($row['synced']) ? 'Thành công' : 'Thất bại' ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($row['per_server']) && is_array($row['per_server'])): ?>
                            <div class="u-flex-wrap u-gap-xs">
                                <?php foreach ($row['per_server'] as $svRow): ?>
                                    <span class="badge <?= !empty($svRow['synced']) ? 'badge--green' : 'badge--red' ?>">
                                        <?= e((string) ($svRow['server_name'] ?? '')) ?>: <?= e((string) ($svRow['message'] ?? '')) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span class="u-text-sm u-muted"><?= e((string) ($row['message'] ?? '')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="<?= e(url('/admin/sync/push')) ?>" id="sync-selected-form">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="mode" value="selected">

        <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-md">
            <div class="u-flex-wrap u-gap-xs u-items-center">
                <strong>Chọn module cần đồng bộ</strong>
                <button type="button" class="btn btn--ghost btn--xs" id="btn-select-pending">Chọn đang chờ (<?= $pendingCount ?>)</button>
                <button type="button" class="btn btn--ghost btn--xs" id="btn-select-all">Chọn tất cả</button>
                <button type="button" class="btn btn--ghost btn--xs" id="btn-select-none">Bỏ chọn</button>
            </div>
            <div class="u-flex-wrap u-gap-sm u-items-center">
                <select name="server_id" class="form-input" aria-label="Máy chủ đích" style="min-width: 180px;">
                    <option value="all">Tất cả máy chủ (<?= count($servers) ?>)</option>
                    <?php foreach ($servers as $sv): ?>
                        <option value="<?= (int) $sv['id'] ?>">#<?= (int) $sv['id'] ?> — <?= e((string) ($sv['name'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--primary" id="btn-sync-selected">Đồng bộ mục đã chọn</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 42px;">Chọn</th>
                        <th>Module (theo thứ tự nạp)</th>
                        <th>Endpoint</th>
                        <th>Trạng thái</th>
                        <th>Lần sửa gần nhất</th>
                        <th>Người sửa</th>
                    </tr>
                </thead>
                <tbody>
                <?php $orderNo = 1; ?>
                <?php foreach ($allModules as $modKey => $modDef):
                    $dirty = $pendingMap[$modKey] ?? null;
                ?>
                    <tr>
                        <td>
                            <input type="checkbox"
                                   class="js-sync-module"
                                   name="modules[]"
                                   value="<?= e($modKey) ?>"
                                   data-dirty="<?= $dirty !== null ? '1' : '0' ?>"
                                   <?= $dirty !== null ? 'checked' : '' ?>>
                        </td>
                        <td>
                            <div><strong><?= $orderNo++ ?>. <?= e($modDef['label']) ?></strong></div>
                            <div class="u-muted u-text-xs"><?= e($modDef['description']) ?></div>
                        </td>
                        <td><code><?= e($modDef['endpoint']) ?></code></td>
                        <td>
                            <?php if ($dirty !== null): ?>
                                <span class="badge badge--orange">Chờ đồng bộ (<?= (int) $dirty['changes'] ?> thay đổi)</span>
                            <?php else: ?>
                                <span class="badge badge--green">Đã đồng bộ</span>
                            <?php endif; ?>
                        </td>
                        <td class="u-nowrap tabular"><?= $dirty !== null ? e((string) $dirty['updated_at']) : '<span class="u-muted">—</span>' ?></td>
                        <td><?= $dirty !== null ? e((string) $dirty['admin']) : '<span class="u-muted">—</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>
