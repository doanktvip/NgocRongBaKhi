<?php
$queryArgs = array_filter([
    'q'        => $keyword !== '' ? $keyword : null,
    'status'   => $status !== 'all' ? $status : null,
    'credited' => $credited !== 'all' ? $credited : null,
], static fn ($v) => $v !== null);
$baseFilterUrl = url('/admin/transfers' . (!empty($queryArgs) ? '?' . http_build_query($queryArgs) : ''));
?>

<div class="card" style="margin-bottom: 18px;">
    <form method="GET" action="<?= e(url('/admin/transfers')) ?>" class="grid grid--4" style="gap: 12px; align-items: end;">
        <div class="form-group">
            <label class="form-label" for="tx-q">Tìm kiếm</label>
            <input id="tx-q" class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Mã GD hoặc username...">
        </div>
        <div class="form-group">
            <label class="form-label" for="tx-status">Trạng thái</label>
            <select id="tx-status" class="form-input" name="status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Chờ duyệt (0)</option>
                <option value="2" <?= $status === '2' ? 'selected' : '' ?>>Đang đồng bộ (2)</option>
                <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Thành công (1)</option>
                <option value="-1" <?= $status === '-1' ? 'selected' : '' ?>>Từ chối (-1)</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="tx-credited">Cộng tiền</label>
            <select id="tx-credited" class="form-input" name="credited">
                <option value="all" <?= $credited === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="0" <?= $credited === '0' ? 'selected' : '' ?>>Chưa cộng (0)</option>
                <option value="1" <?= $credited === '1' ? 'selected' : '' ?>>Đã cộng (1)</option>
            </select>
        </div>
        <div style="display: flex; gap: 8px;">
            <button class="btn btn--primary" type="submit">Lọc</button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/transfers')) ?>">Đặt lại</a>
        </div>
    </form>
</div>

<div class="card">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
        <h2 class="card__title" style="margin: 0;">Danh sách Giao dịch (<?= (int) $totalCount ?>)</h2>
        <div class="badge badge--gold">Tổng tiền theo bộ lọc: <strong class="tabular"><?= number_format((int) $totalAmount) ?>đ</strong></div>
    </div>

    <?php if (empty($transfers)): ?>
        <p class="text-muted">Không có giao dịch nào khớp bộ lọc.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã GD</th>
                        <th>Tài khoản</th>
                        <th>Ngân hàng</th>
                        <th>Số tiền</th>
                        <th>Hồng ngọc</th>
                        <th>Nội dung CK</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transfers as $tx): ?>
                        <?php
                        $st         = (int) ($tx['status'] ?? 0);
                        $cred       = (int) ($tx['is_credited'] ?? 0);
                        $canAct     = $st === 0 && $cred === 0;
                        $canRetry   = $st === 2 && $cred === 0;
                        ?>
                        <tr>
                            <td class="tabular"><code><?= e((string) $tx['transaction_id']) ?></code></td>
                            <td>
                                <a href="<?= e(url('/admin/accounts/' . (int) $tx['account_id'])) ?>" style="color: var(--accent-hover);">
                                    <?= e((string) $tx['username']) ?>
                                </a>
                            </td>
                            <td><?= e((string) $tx['bank_name']) ?></td>
                            <td class="tabular"><?= number_format((int) $tx['amount']) ?>đ</td>
                            <td class="tabular"><?= number_format((int) $tx['hong_ngoc_nhan']) ?></td>
                            <td><?= e((string) $tx['description']) ?></td>
                            <td>
                                <?php if ($st === 1): ?>
                                    <span class="badge badge--green">Thành công</span>
                                <?php elseif ($st === 2): ?>
                                    <span class="badge badge--gold">Đang đồng bộ</span>
                                <?php elseif ($st === -1): ?>
                                    <span class="badge badge--red">Từ chối</span>
                                <?php else: ?>
                                    <span class="badge badge--orange">Chờ duyệt</span>
                                <?php endif; ?>
                                <span class="badge <?= $cred === 1 ? 'badge--green' : 'badge--orange' ?>">
                                    <?= $cred === 1 ? 'Đã cộng' : 'Chưa cộng' ?>
                                </span>
                            </td>
                            <td class="tabular"><?= e((string) $tx['created_at']) ?></td>
                            <td style="display: flex; gap: 6px;">
                                <?php if ($canAct): ?>
                                    <form method="POST" action="<?= e(url('/admin/transfers/' . (int) $tx['id'] . '/approve')) ?>" data-confirm="Duyệt và cộng <?= number_format((int) $tx['amount']) ?>đ + <?= number_format((int) $tx['hong_ngoc_nhan']) ?> hồng ngọc cho <?= e((string) $tx['username']) ?>?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--primary" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Duyệt cộng tiền</button>
                                    </form>
                                    <form method="POST" action="<?= e(url('/admin/transfers/' . (int) $tx['id'] . '/reject')) ?>" data-confirm="Từ chối giao dịch <?= e((string) $tx['transaction_id']) ?>?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--danger" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Từ chối</button>
                                    </form>
                                <?php elseif ($canRetry): ?>
                                    <form method="POST" action="<?= e(url('/admin/transfers/' . (int) $tx['id'] . '/approve')) ?>" data-confirm="Thử đồng bộ lại giao dịch <?= e((string) $tx['transaction_id']) ?> (có khóa chống cộng đúp)?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--primary" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Thử đồng bộ lại</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.8rem;">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render($baseFilterUrl) ?>
    <?php endif; ?>
</div>
