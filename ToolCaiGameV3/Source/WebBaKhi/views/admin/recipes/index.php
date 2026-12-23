<?php
$typeLabels = [
    'single'        => 'Đơn (1 bậc)',
    'tiered'        => 'Nhiều bậc',
    'random_option' => 'Quay chỉ số',
    'decompose'     => 'Phân rã',
    'exchange'      => 'Trao đổi',
];
$groupLabels = [
    'bong_tai'      => 'Bông Tai',
    'sao_pha_le'    => 'Sao Pha Lê',
    'sach_tuyet_ky' => 'Sách Tuyệt Kỹ',
    'trang_bi'      => 'Trang bị',
    'ngoc_rong'     => 'Ngọc Rồng',
    'chan_thien_tu' => 'Chân Thiên Tử',
    'ngoc_boi'      => 'Ngọc Bội',
    'linh_thu'      => 'Linh Thú',
];
?>
<div class="card">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
        <div>
            <h2 class="card__title" style="margin: 0 0 4px;">Danh sách công thức (<?= count($recipes) ?>)</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">Mọi thay đổi tự xóa cache <code>/guide</code> và gửi hot-reload <code>/api/admin/reload/recipes</code> tới Game Server.</p>
        </div>
        <div class="u-flex u-gap-sm u-items-center u-flex-wrap">
            <form method="GET" action="<?= e(url('/admin/recipes')) ?>" class="u-flex u-gap-xs u-items-center u-flex-wrap">
                <select name="group" class="form-input js-auto-submit" style="min-width: 140px;">
                    <option value="">Tất cả nhóm</option>
                    <?php foreach ($groups ?? [] as $g): ?>
                        <?php $gKey = (string) $g; ?>
                        <option value="<?= e($gKey) ?>" <?= ($activeGroup ?? '') === $gKey ? 'selected' : '' ?>><?= e($groupLabels[$gKey] ?? $gKey) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="type" class="form-input js-auto-submit" style="min-width: 140px;">
                    <option value="">Tất cả loại</option>
                    <?php foreach ($typeLabels as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= ($activeType ?? '') === $tk ? 'selected' : '' ?>><?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a href="<?= e(url('/admin/recipes/create')) ?>" class="btn btn--primary">+ Thêm công thức</a>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã code</th>
                    <th>Tên công thức</th>
                    <th>Nhóm</th>
                    <th>Loại</th>
                    <th class="u-text-center">Số bậc</th>
                    <th class="u-text-center">Trạng thái</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recipes)): ?>
                    <tr><td colspan="7" class="u-text-center u-muted">Chưa có công thức nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($recipes as $r): ?>
                        <?php
                        $rid = (int) $r['id'];
                        $active = (int) ($r['is_active'] ?? 0) === 1;
                        $typeKey = (string) ($r['recipe_type'] ?? 'single');
                        ?>
                        <tr>
                            <td><code><?= e((string) $r['code']) ?></code></td>
                            <td>
                                <strong><?= e((string) $r['name']) ?></strong>
                                <?php if (!empty($r['description'])): ?>
                                    <div class="u-muted u-text-xs"><?= e((string) $r['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php $rGroup = (string) ($r['group_code'] ?? 'general'); ?>
                            <td><span class="badge"><?= e($groupLabels[$rGroup] ?? $rGroup) ?></span></td>
                            <td><?= e($typeLabels[$typeKey] ?? $typeKey) ?></td>
                            <td class="u-text-center tabular"><?= (int) ($r['tier_count'] ?? 0) ?></td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/recipes/{$rid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                        <?= $active ? 'Đang bật' : 'Tạm ẩn' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <a href="<?= e(url("/admin/recipes/{$rid}/edit")) ?>" class="btn btn--primary btn--sm">Sửa</a>
                                <form method="POST" action="<?= e(url("/admin/recipes/{$rid}/delete")) ?>" class="u-inline" data-confirm-title="Xác nhận xóa công thức" data-confirm="Xóa công thức <?= e((string) $r['code']) ?> và toàn bộ các bậc?" data-confirm-danger="1">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--danger btn--sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
