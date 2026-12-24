<?php
/** @var array<int, array<string, mixed>> $boxes */
/** @var int $total */
/** @var \App\Core\Paginator $paginator */
/** @var string $search */
/** @var string $filterStatus */
/** @var array<int, string> $genders */

$statusOptions = [
    'all'          => 'Tất cả trạng thái',
    'configured'   => 'Đã cấu hình drop',
    'unconfigured' => 'Chưa cấu hình',
];
?>
<div class="card">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
        <div>
            <h2 class="card__title" style="margin: 0 0 4px;">Danh sách Hộp Quà (<?= number_format($total) ?>)</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">Quản lý tỷ lệ và phần thưởng mở hộp quà trong bảng <code>item_box_drop_template</code>.</p>
        </div>
        <form method="GET" action="<?= e(url('/admin/box-drops')) ?>" class="u-flex u-gap-xs u-items-center u-flex-wrap">
            <input
                type="text"
                name="q"
                class="form-input"
                value="<?= e($search) ?>"
                placeholder="Tìm theo ID hoặc tên hộp..."
                style="min-width: 220px;"
            >
            <select name="status" class="form-input" style="min-width: 170px;">
                <?php foreach ($statusOptions as $sk => $sl): ?>
                    <option value="<?= e($sk) ?>" <?= $filterStatus === $sk ? 'selected' : '' ?>><?= e($sl) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn--primary btn--sm">Tìm</button>
            <?php if ($search !== '' || $filterStatus !== 'all'): ?>
                <a href="<?= e(url('/admin/box-drops')) ?>" class="btn btn--ghost btn--sm">Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 56px;">Icon</th>
                    <th style="width: 80px;">ID</th>
                    <th>Tên hộp quà</th>
                    <th>Mô tả</th>
                    <th class="u-text-center" style="width: 140px;">Active / Tổng</th>
                    <th class="u-text-right" style="width: 120px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($boxes)): ?>
                    <tr>
                        <td colspan="6" class="u-text-center u-muted" style="padding: 20px;">Không tìm thấy hộp quà nào khớp bộ lọc.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($boxes as $b): ?>
                        <?php
                        $bid = (int) $b['id'];
                        $dropCount = (int) ($b['drop_count'] ?? 0);
                        $activeCount = (int) ($b['active_drop_count'] ?? 0);
                        $badgeClass = $activeCount > 0 ? 'badge--green' : ($dropCount > 0 ? 'badge--orange' : '');
                        ?>
                        <tr>
                            <td>
                                <?php if (!empty($b['icon_id'])): ?>
                                    <?= \App\Services\InlineIconSheet::render((int) $b['icon_id'], (string) $b['name'], 30) ?>
                                <?php else: ?>
                                    <span class="u-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="tabular"><code>#<?= $bid ?></code></td>
                            <td>
                                <strong><?= e((string) $b['name']) ?></strong>
                                <?php $gVal = (int) ($b['gender'] ?? -1); ?>
                                <?php if ($gVal >= 0 && isset($genders[$gVal])): ?>
                                    <span class="badge" style="margin-left: 6px;"><?= e($genders[$gVal]) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="u-muted u-text-sm"><?= e((string) ($b['description'] ?? '')) ?></td>
                            <td class="u-text-center tabular">
                                <?php if ($dropCount > 0): ?>
                                    <span class="badge <?= e($badgeClass) ?>"><?= $activeCount ?> / <?= $dropCount ?></span>
                                <?php else: ?>
                                    <span class="u-muted">0 / 0</span>
                                <?php endif; ?>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <a href="<?= e(url("/admin/box-drops/{$bid}/edit")) ?>" class="btn btn--primary btn--sm">Cấu hình</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($paginator->totalPages() > 1): ?>
        <?php
        $curPage = $paginator->page();
        $lastPage = $paginator->totalPages();
        $baseQuery = http_build_query([
            'q'      => $search,
            'status' => $filterStatus,
        ]);
        $baseUrl = url('/admin/box-drops') . ($baseQuery !== '' ? ('?' . $baseQuery) : '');
        ?>
        <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mt-md">
            <span class="u-muted u-text-sm">Trang <?= $curPage ?> / <?= $lastPage ?></span>
            <?= $paginator->render($baseUrl) ?>
        </div>
    <?php endif; ?>
</div>
