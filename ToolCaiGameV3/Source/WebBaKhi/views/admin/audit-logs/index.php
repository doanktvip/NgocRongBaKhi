<?php

use App\Repositories\Admin\AdminAuditRepository;

$filters = is_array($filters ?? null) ? $filters : [];
$hasFilter = ($filters['admin'] ?? '') !== ''
    || ($filters['action'] ?? '') !== ''
    || ($filters['target'] ?? '') !== ''
    || ($filters['from'] ?? '') !== ''
    || ($filters['to'] ?? '') !== '';
?>

<?php if (empty($tableReady)): ?>
    <div class="alert alert--error u-mb-md">
        Bảng <code>admin_audit_logs</code> chưa tồn tại trong CSDL. Vui lòng chạy file migration
        <code>database/migrations/2026_12_23_phase2_audit_downloads_forum.sql</code>.
    </div>
<?php endif; ?>

<div class="card u-mb-md">
    <form method="GET" action="<?= e(url('/admin/audit-logs')) ?>" class="u-flex-wrap u-gap-sm u-items-center">
        <input class="form-input" type="text" name="admin" value="<?= e((string) ($filters['admin'] ?? '')) ?>" placeholder="Tên Admin..." style="width: 150px;">
        <select class="form-input" name="action" aria-label="Loại hành động" style="min-width: 210px;">
            <option value="">-- Tất cả hành động --</option>
            <?php foreach ($actions ?? [] as $act): ?>
                <option value="<?= e($act) ?>" <?= ($filters['action'] ?? '') === $act ? 'selected' : '' ?>>
                    <?= e(AdminAuditRepository::actionLabel($act)) ?> (<?= e($act) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <input class="form-input" type="text" name="target" value="<?= e((string) ($filters['target'] ?? '')) ?>" placeholder="Mã / loại đối tượng..." style="width: 170px;">
        <input class="form-input" type="date" name="from" value="<?= e((string) ($filters['from'] ?? '')) ?>" aria-label="Từ ngày" style="width: 155px;">
        <input class="form-input" type="date" name="to" value="<?= e((string) ($filters['to'] ?? '')) ?>" aria-label="Đến ngày" style="width: 155px;">
        <button class="btn btn--primary" type="submit">Lọc</button>
        <?php if ($hasFilter): ?>
            <a class="btn btn--ghost" href="<?= e(url('/admin/audit-logs')) ?>">Xóa lọc</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="u-flex-wrap u-justify-between u-items-center u-gap-sm u-mb-md">
        <strong>Danh sách thao tác quản trị (<?= number_format((int) ($total ?? 0), 0, ',', '.') ?> bản ghi)</strong>
    </div>

    <?php if (empty($logs)): ?>
        <p class="text-muted">Chưa có nhật ký nào phù hợp bộ lọc.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Thời gian</th>
                        <th>Admin</th>
                        <th>Hành động</th>
                        <th>Đối tượng</th>
                        <th>Chi tiết</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $row):
                    $act = (string) ($row['action'] ?? '');
                    $isDanger = str_contains($act, 'delete') || str_contains($act, 'ban') || str_contains($act, 'reject') || str_contains($act, 'reset_pin');
                    $badgeClass = $isDanger ? 'badge--red' : (str_contains($act, 'balance') || str_contains($act, 'approve') ? 'badge--orange' : 'badge--green');
                    $detailRaw = (string) ($row['detail_json'] ?? '');
                    $detailDecoded = $detailRaw !== '' ? json_decode($detailRaw, true) : null;
                ?>
                    <tr>
                        <td class="tabular">#<?= (int) $row['id'] ?></td>
                        <td class="u-nowrap tabular"><?= e(date('d/m/Y H:i:s', strtotime((string) $row['created_at']))) ?></td>
                        <td>
                            <strong><?= e((string) $row['admin_username']) ?></strong>
                            <span class="u-muted u-text-xs">#<?= (int) $row['admin_id'] ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $badgeClass ?>"><?= e(AdminAuditRepository::actionLabel($act)) ?></span>
                            <div class="u-muted u-text-xs"><code><?= e($act) ?></code></div>
                        </td>
                        <td class="u-nowrap">
                            <code><?= e((string) $row['target_type']) ?></code>
                            <?php if ((string) ($row['target_id'] ?? '') !== ''): ?>
                                <strong>#<?= e((string) $row['target_id']) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td style="max-width: 340px;">
                            <?php if (is_array($detailDecoded) && !empty($detailDecoded)): ?>
                                <div class="u-flex-wrap u-gap-xs">
                                    <?php foreach ($detailDecoded as $dk => $dv): ?>
                                        <span class="badge">
                                            <?= e((string) $dk) ?>:
                                            <?= e(is_scalar($dv) ? (string) $dv : (string) json_encode($dv, JSON_UNESCAPED_UNICODE)) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="u-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="u-nowrap tabular u-text-xs u-muted"><?= e((string) ($row['ip_address'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            <?= $paginator->render(url($baseUrl)) ?>
        </div>
    <?php endif; ?>
</div>
