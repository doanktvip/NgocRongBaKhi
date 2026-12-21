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

$currentListUrl = '/admin/items' . (!empty($baseArgs)
    ? '?' . http_build_query(array_merge($baseArgs, ['page' => $paginator->page()]))
    : ($paginator->page() > 1 ? '?page=' . $paginator->page() : ''));
$returnQuery = $currentListUrl !== '/admin/items' ? '?return_url=' . rawurlencode($currentListUrl) : '';
?>

<p class="text-muted" style="margin: 0 0 12px; font-size: 0.85rem;">
    Thay đổi <code>item_template</code> có hiệu lực trong game sau khi reload dữ liệu hoặc khởi động lại Server Java.
</p>

<?php if (empty($iconConfigured)): ?>
    <div class="flash flash--error" style="margin-bottom: 14px;">
        Chưa cấu hình <code>GAME_DATA_PATH</code> hợp lệ trong <code>.env</code> (ví dụ: <code>D:/NgocRongBaKhi/ToolCaiGameV3/Source/NroBaKhi/data</code>) nên không thể tải ảnh icon.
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

<div class="items-split">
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
        <a href="<?= e(url('/admin/items/create' . $returnQuery)) ?>" class="btn btn--primary">+ Thêm vật phẩm</a>
    </div>

    <?php if (empty($items)): ?>
        <p class="text-muted">Không tìm thấy vật phẩm nào.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ảnh (<?= e($zoom) ?>)</th>
                        <th>ID / Icon</th>
                        <th>Tên và Mô tả</th>
                        <th>Loại</th>
                        <th>Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $isPix = in_array($zoom, ['x1', 'x2'], true);
                    ?>
                    <?php foreach ($items as $it): ?>
                        <?php
                        $itemId = (int) $it['id'];
                        $iconId = (int) $it['icon_id'];
                        $formId = 'quick-item-' . $itemId;
                        ?>
                        <tr class="items-row" data-item-id="<?= $itemId ?>" style="cursor: pointer;">
                            <td>
                                <img src="<?= e(url("/admin/items/icon/{$zoom}/{$iconId}")) ?>"
                                     alt="#<?= $iconId ?>"
                                     loading="lazy"
                                     class="icon-thumb <?= $isPix ? 'icon-thumb--pixelated' : '' ?>"
                                     data-fallback-sibling="1">
                                <span class="badge badge--orange" style="display: none;">#<?= $iconId ?></span>
                            </td>
                            <td class="tabular">
                                <strong>#<?= $itemId ?></strong>
                                <div style="margin-top: 2px;">
                                    <input class="form-input" type="number" name="icon_id" min="0" form="<?= e($formId) ?>" value="<?= $iconId ?>" title="Icon ID" style="width: 76px; padding: 3px 6px; font-size: 0.76rem;">
                                </div>
                            </td>
                            <td>
                                <input class="form-input" type="text" name="name" required form="<?= e($formId) ?>" value="<?= e((string) $it['name']) ?>" title="Tên vật phẩm" style="width: 100%; min-width: 150px; max-width: 220px; padding: 4px 6px; font-size: 0.82rem; font-weight: 600;">
                                <div style="margin-top: 4px;">
                                    <input class="form-input" type="text" name="description" form="<?= e($formId) ?>" value="<?= e((string) ($it['description'] ?? '')) ?>" placeholder="Mô tả..." title="Mô tả vật phẩm" style="width: 100%; min-width: 150px; max-width: 220px; padding: 3px 6px; font-size: 0.76rem;">
                                </div>
                            </td>
                            <td>
                                <select class="form-input" name="type" form="<?= e($formId) ?>" style="min-width: 120px; padding: 4px 6px; font-size: 0.8rem;">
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
                            <td class="tabular" style="display: flex; gap: 6px; align-items: center;">
                                <input class="form-input" type="number" name="level" min="0" required form="<?= e($formId) ?>" value="<?= (int) $it['level'] ?>" title="Level" style="width: 60px; padding: 4px 6px; font-size: 0.8rem;">
                                <input class="form-input" type="number" name="part" form="<?= e($formId) ?>" value="<?= (int) $it['part'] ?>" title="Part (DataEffect ID)" placeholder="Part" style="width: 72px; padding: 4px 6px; font-size: 0.8rem;">
                                <select class="form-input" name="is_up_to_up" form="<?= e($formId) ?>" title="Cộng dồn" style="width: 82px; padding: 4px 6px; font-size: 0.78rem;">
                                    <option value="0" <?= (int) ($it['is_up_to_up'] ?? 0) === 0 ? 'selected' : '' ?>>Không</option>
                                    <option value="1" <?= (int) ($it['is_up_to_up'] ?? 0) === 1 ? 'selected' : '' ?>>Cộng dồn</option>
                                </select>
                            </td>
                            <td style="display: flex; gap: 6px; align-items: center;">
                                <form id="<?= e($formId) ?>" method="POST" action="<?= e(url('/admin/items/' . $itemId . '/quick-update')) ?>" style="margin: 0;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
                                    <button class="btn btn--primary" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Lưu</button>
                                </form>
                                <a href="<?= e(url('/admin/items/' . $itemId . '/edit' . $returnQuery)) ?>" class="btn btn--ghost js-item-inspect" data-item-id="<?= $itemId ?>" style="padding: 4px 8px; font-size: 0.78rem;">Xem</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render($buildUrl()) ?>
    <?php endif; ?>
</div>

<aside id="item-detail-panel" class="card items-detail-panel">
    <div id="item-detail-empty" class="text-muted" style="text-align: center; padding: 36px 12px;">
        Bấm vào một vật phẩm bên trái (hoặc nút <strong>Xem</strong>) để xem chi tiết và vẽ part nhân vật.
    </div>

    <div id="item-detail-body" hidden>
        <div id="part-preview-wrap" class="part-preview-box" hidden>
            <canvas id="part-preview-canvas" class="part-preview-canvas" width="260" height="280" style="width: 200px; height: 215px; image-rendering: pixelated;"></canvas>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 4px; margin-top: 8px;">
                <button type="button" class="btn btn--primary js-pose" data-pose="stand" style="padding: 3px 8px; font-size: 0.75rem;">Đứng</button>
                <button type="button" class="btn btn--ghost js-pose" data-pose="run" style="padding: 3px 8px; font-size: 0.75rem;">Chạy</button>
                <button type="button" class="btn btn--ghost js-pose" data-pose="jump" style="padding: 3px 8px; font-size: 0.75rem;">Nhảy</button>
                <button type="button" class="btn btn--ghost js-pose" data-pose="attack" style="padding: 3px 8px; font-size: 0.75rem;">Đánh</button>
                <button type="button" class="btn btn--ghost js-pose" data-pose="charge" style="padding: 3px 8px; font-size: 0.75rem;">Gồng</button>
                <button type="button" id="pose-flip" class="btn btn--ghost" style="padding: 3px 8px; font-size: 0.75rem;">Lật hướng</button>
            </div>
            <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
                <span id="part-preview-caption" class="text-muted tabular" style="font-size: 0.78rem;">Frame 0</span>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px;">
            <h3 id="detail-title" class="card__title" style="margin: 0;">Vật phẩm</h3>
            <a id="detail-full-edit" href="#" class="btn btn--ghost" style="padding: 4px 10px; font-size: 0.8rem;">Sửa đầy đủ &rarr;</a>
        </div>

        <div class="stack stack--sm" style="font-size: 0.88rem;">
            <div><strong>Mô tả:</strong> <span id="detail-desc" class="text-muted"></span></div>
            <div class="grid grid--2" style="gap: 8px;">
                <div><strong>Icon ID:</strong> <span id="detail-icon" class="tabular"></span></div>
                <div><strong>Part:</strong> <span id="detail-part" class="tabular"></span></div>
                <div><strong>Head:</strong> <span id="detail-head" class="tabular"></span></div>
                <div><strong>Body:</strong> <span id="detail-body" class="tabular"></span></div>
                <div><strong>Leg:</strong> <span id="detail-leg" class="tabular"></span></div>
                <div><strong>Cộng dồn:</strong> <span id="detail-up"></span></div>
            </div>
        </div>

        <div style="border-top: 1px solid var(--border); margin-top: 14px; padding-top: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <strong style="font-size: 0.9rem;">Chỉ số mặc định (item_template_option)</strong>
                <span id="detail-opt-status" class="text-muted" style="font-size: 0.76rem;"></span>
            </div>
            <div id="detail-options-list" class="stack stack--sm" style="margin-bottom: 10px;"></div>
            <form id="detail-add-option-form" method="POST" action="<?= e(url('/admin/items')) ?>" style="display: flex; gap: 6px; align-items: center;">
                <?= \App\Core\Csrf::field() ?>
                <select id="detail-opt-select" class="form-input" style="flex: 1; min-width: 0; padding: 5px 8px; font-size: 0.8rem;" required>
                    <?php foreach ($optionTemplates ?? [] as $tpl): ?>
                        <option value="<?= (int) $tpl['id'] ?>">#<?= (int) $tpl['id'] ?> &mdash; <?= e((string) $tpl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input id="detail-opt-param" class="form-input" type="number" value="0" style="width: 72px; padding: 5px 8px; font-size: 0.8rem;" required>
                <button class="btn btn--primary" type="submit" style="padding: 5px 10px; font-size: 0.8rem;">Thêm</button>
            </form>
        </div>
    </div>
</aside>
</div>


<script type="application/json" id="items-page-config"><?= json_encode([
    'detailBase'        => url('/admin/items/'),
    'currentListUrl'    => $currentListUrl ?? '/admin/items',
    'partBase'          => url('/admin/items/part-preview'),
    'csrfToken'         => \App\Core\Csrf::token(),
    'activeZoom'        => (string) ($zoom ?? 'x4'),
    'imgByNameBase'     => url('/admin/items/img-by-name/'),
    'imgByNameMetaBase' => url('/admin/items/img-by-name-meta/'),
    'effectBase'        => url('/admin/items/effect/'),
    'effectDataBase'    => url('/admin/items/effect-data/'),
    'flagBagBase'       => url('/admin/items/flag-bag/'),
    'iconBase'          => url('/admin/items/icon/'),
    'pageItems'         => $items ?? [],
    'pageOptionsMap'    => $itemOptionsMap ?? [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>