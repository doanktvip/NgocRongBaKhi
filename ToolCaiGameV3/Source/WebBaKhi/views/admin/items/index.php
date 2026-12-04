<?php
use App\Repositories\Admin\AdminItemRepository;
use App\Services\GameIconService;

$baseArgs = array_filter([
    'q'      => $keyword !== '' ? $keyword : null,
    'type'   => $type !== null ? (string) $type : null,
    'gender' => $gender !== null ? (string) $gender : null,
    'level'  => $level !== null ? (string) $level : null,
    'zoom'   => $zoom,
], static fn ($v) => $v !== null);

$buildUrl = static function (array $override = []) use ($baseArgs): string {
    $merged = array_filter(array_merge($baseArgs, $override), static fn ($v) => $v !== null && $v !== '');
    return url('/admin/items' . (!empty($merged) ? '?' . http_build_query($merged) : ''));
};
?>

<p class="text-muted" style="margin: 0 0 12px; font-size: 0.85rem;">
    Thay đổi <code>item_template</code> có hiệu lực trong game sau khi reload dữ liệu hoặc khởi động lại Server Java.
</p>

<?php if (empty($iconConfigured)): ?>
    <div class="flash flash--error" style="margin-bottom: 14px;">
        Chưa cấu hình <code>GAME_ICON_PATH</code> hợp lệ trong <code>.env</code> (ví dụ: <code>D:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data/icon/</code>) nên không thể tải ảnh icon.
    </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 18px;">
    <form method="GET" action="<?= e(url('/admin/items')) ?>" class="grid grid--4" style="gap: 10px; align-items: end;">
        <input type="hidden" name="zoom" value="<?= e($zoom) ?>">
        <div class="form-group">
            <label class="form-label" for="it-q">Tìm kiếm</label>
            <input id="it-q" class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="ID, icon_id, tên, mô tả...">
        </div>
        <div class="form-group">
            <label class="form-label" for="it-type">Loại vật phẩm</label>
            <select id="it-type" class="form-input" name="type">
                <option value="">Tất cả loại</option>
                <?php foreach (AdminItemRepository::TYPE_GROUPS as $groupLabel => $types): ?>
                    <optgroup label="<?= e($groupLabel) ?>">
                        <?php foreach ($types as $tId => $tName): ?>
                            <option value="<?= (int) $tId ?>" <?= $type === (int) $tId ? 'selected' : '' ?>>
                                <?= (int) $tId ?> &mdash; <?= e($tName) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="it-gender">Hành tinh</label>
            <select id="it-gender" class="form-input" name="gender">
                <option value="">Tất cả</option>
                <?php foreach (AdminItemRepository::GENDERS as $gId => $gName): ?>
                    <option value="<?= (int) $gId ?>" <?= $gender === (int) $gId ? 'selected' : '' ?>>
                        <?= e($gName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="display: flex; gap: 8px; align-items: end;">
            <div style="flex: 1;">
                <label class="form-label" for="it-level">Level</label>
                <input id="it-level" class="form-input" type="number" name="level" min="0" value="<?= $level !== null ? (int) $level : '' ?>" placeholder="Tất cả">
            </div>
            <button class="btn btn--primary" type="submit">Lọc</button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/items')) ?>">Đặt lại</a>
        </div>
    </form>
</div>

<div class="card">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
            <h2 class="card__title" style="margin: 0;">Danh sách Vật phẩm (<?= number_format((int) $total) ?>)</h2>
            <div style="display: flex; gap: 4px;">
                <?php foreach (GameIconService::ZOOMS as $z): ?>
                    <a href="<?= e($buildUrl(['zoom' => $z, 'page' => $paginator->page()])) ?>"
                       class="btn <?= $zoom === $z ? 'btn--primary' : 'btn--ghost' ?>"
                       style="padding: 4px 10px; font-size: 0.78rem;"><?= e($z) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <a href="<?= e(url('/admin/items/create')) ?>" class="btn btn--primary">+ Thêm vật phẩm</a>
    </div>

    <?php if (empty($items)): ?>
        <p class="text-muted">Không tìm thấy vật phẩm nào.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ảnh (<?= e($zoom) ?>)</th>
                        <th>ID</th>
                        <th>Icon ID</th>
                        <th>Tên &amp; Mô tả</th>
                        <th>Loại</th>
                        <th>Hành tinh</th>
                        <th>Level</th>
                        <th>H/B/L</th>
                        <th>Cộng dồn</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $isPix = in_array($zoom, ['x1', 'x2'], true);
                    $currentListUrl = '/admin/items' . (!empty($baseArgs) ? '?' . http_build_query(array_merge($baseArgs, ['page' => $paginator->page()])) : '?page=' . $paginator->page());
                    ?>
                    <?php foreach ($items as $it): ?>
                        <?php
                        $itemId = (int) $it['id'];
                        $iconId = (int) $it['icon_id'];
                        $formId = 'quick-item-' . $itemId;
                        ?>
                        <tr>
                            <td>
                                <img src="<?= e(url("/admin/items/icon/{$zoom}/{$iconId}")) ?>"
                                     alt="#<?= $iconId ?>"
                                     loading="lazy"
                                     class="icon-thumb <?= $isPix ? 'icon-thumb--pixelated' : '' ?>"
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
                                <span class="badge badge--orange" style="display: none;">#<?= $iconId ?></span>
                            </td>
                            <td class="tabular">#<?= $itemId ?></td>
                            <td class="tabular">#<?= $iconId ?></td>
                            <td>
                                <strong><?= e((string) $it['name']) ?></strong>
                                <?php if (!empty($it['description'])): ?>
                                    <div class="text-muted" style="font-size: 0.78rem; max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e((string) $it['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <select class="form-input" name="type" form="<?= e($formId) ?>" style="min-width: 135px; padding: 4px 8px; font-size: 0.82rem;">
                                    <?php foreach (AdminItemRepository::TYPE_GROUPS as $groupLabel => $types): ?>
                                        <optgroup label="<?= e($groupLabel) ?>">
                                            <?php foreach ($types as $tId => $tName): ?>
                                                <option value="<?= (int) $tId ?>" <?= (int) $it['type'] === (int) $tId ? 'selected' : '' ?>>
                                                    <?= (int) $tId ?> &mdash; <?= e($tName) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><?= e(AdminItemRepository::genderLabel((int) $it['gender'])) ?></td>
                            <td class="tabular">
                                <input class="form-input" type="number" name="level" min="0" required form="<?= e($formId) ?>" value="<?= (int) $it['level'] ?>" style="width: 72px; padding: 4px 8px; font-size: 0.82rem;">
                            </td>
                            <td class="tabular"><?= (int) $it['head'] ?>/<?= (int) $it['body'] ?>/<?= (int) $it['leg'] ?></td>
                            <td><?= (int) $it['is_up_to_up'] === 1 ? 'Có' : 'Không' ?></td>
                            <td style="display: flex; gap: 6px; align-items: center;">
                                <form id="<?= e($formId) ?>" method="POST" action="<?= e(url('/admin/items/' . $itemId . '/quick-update')) ?>" style="margin: 0;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
                                    <button class="btn btn--primary" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Lưu</button>
                                </form>
                                <a href="<?= e(url('/admin/items/' . $itemId . '/edit')) ?>" class="btn btn--ghost" style="padding: 4px 8px; font-size: 0.78rem;">Sửa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render($buildUrl()) ?>
    <?php endif; ?>
</div>
