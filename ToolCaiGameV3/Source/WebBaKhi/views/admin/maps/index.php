<?php
$baseArgs = array_filter([
    'q'        => ($filters['q'] ?? '') !== '' ? $filters['q'] : null,
    'planet'   => ($filters['planet'] ?? 'all') !== 'all' ? $filters['planet'] : null,
    'type'     => ($filters['type'] ?? 'all') !== 'all' ? $filters['type'] : null,
    'per_page' => ($perPage ?? 25) !== 25 ? (int) $perPage : null,
], static fn ($v) => $v !== null && $v !== '');

$buildUrl = static function (array $overrides = []) use ($baseArgs): string {
    $merged = array_filter(array_merge($baseArgs, $overrides), static fn ($v) => $v !== null && $v !== '');
    return url('/admin/maps' . (!empty($merged) ? '?' . http_build_query($merged) : ''));
};
?>
<div class="card u-mb-md">
    <form method="GET" action="<?= url('/admin/maps') ?>" class="u-flex-wrap u-gap-md u-items-end">
        <div style="min-width:200px;">
            <label class="form-label">Tìm kiếm (ID / tên map)</label>
            <input type="text" name="q" class="form-input" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="VD: 0 hoặc Làng Aru">
        </div>
        <div>
            <label class="form-label">Hành tinh</label>
            <select name="planet" class="form-input">
                <option value="all" <?= ($filters['planet'] ?? 'all') === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <?php foreach ($planets as $pid => $pname): ?>
                    <option value="<?= (int) $pid ?>" <?= (string) ($filters['planet'] ?? 'all') === (string) $pid ? 'selected' : '' ?>><?= e($pname) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Loại map</label>
            <select name="type" class="form-input">
                <option value="all" <?= ($filters['type'] ?? 'all') === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <?php foreach ($mapTypes as $tid => $tname): ?>
                    <option value="<?= (int) $tid ?>" <?= (string) ($filters['type'] ?? 'all') === (string) $tid ? 'selected' : '' ?>><?= e($tname) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn--primary">Lọc</button>
        <a class="btn btn--ghost" href="<?= url('/admin/maps') ?>">Reset</a>
        <a class="btn btn--primary u-ml-auto" href="<?= url('/admin/maps/create') ?>">+ Thêm Map</a>
    </form>
</div>

<div class="card">
    <div class="u-flex u-justify-between u-items-center u-mb-sm">
        <strong>Danh sách Map (<?= (int) $total ?>)</strong>
        <span class="u-text-sm u-muted">Trang <?= (int) $paginator->page() ?> / <?= (int) $paginator->totalPages() ?></span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên Map</th>
                    <th>Hành tinh</th>
                    <th>Loại</th>
                    <th>Khu / Max</th>
                    <th>Cổng</th>
                    <th>Quái</th>
                    <th>NPC</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($maps)): ?>
                <tr><td colspan="9" class="u-text-center u-muted">Không có map nào phù hợp.</td></tr>
            <?php endif; ?>
            <?php foreach ($maps as $m):
                $mid = (int) $m['id'];
                $wpArr = json_decode((string) ($m['waypoints'] ?? '[]'), true);
                $mobArr = json_decode((string) ($m['mobs'] ?? '[]'), true);
                $npcArr = json_decode((string) ($m['npcs'] ?? '[]'), true);
                $wpCnt = is_array($wpArr) ? count($wpArr) : 0;
                $mobCnt = is_array($mobArr) ? count($mobArr) : 0;
                $npcCnt = is_array($npcArr) ? count($npcArr) : 0;
            ?>
                <tr>
                    <td><strong>#<?= $mid ?></strong></td>
                    <td><?= e((string) $m['NAME']) ?></td>
                    <td><?= e($planets[(int) $m['planet_id']] ?? ('#' . (int) $m['planet_id'])) ?></td>
                    <td><span class="badge"><?= e($mapTypes[(int) $m['type']] ?? ('#' . (int) $m['type'])) ?></span></td>
                    <td class="u-nowrap"><?= (int) $m['zones'] ?> / <?= (int) $m['max_player'] ?></td>
                    <td><?= $wpCnt ?></td>
                    <td><?= $mobCnt ?></td>
                    <td><?= $npcCnt ?></td>
                    <td class="u-text-right u-nowrap">
                        <a class="btn btn--primary btn--sm" href="<?= e(url('/admin/maps/' . $mid . '/edit')) ?>">Sửa</a>
                        <form method="POST" action="<?= e(url('/admin/maps/' . $mid . '/delete')) ?>" class="u-inline"
                              data-confirm="Xóa map #<?= $mid ?> (<?= e((string) $m['NAME']) ?>)? Các dòng drop riêng của map cũng bị xóa."
                              data-confirm-title="Xóa map" data-confirm-danger="1">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--danger btn--sm">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="u-mt-md">
        <?= $paginator->render($buildUrl()) ?>
    </div>
</div>