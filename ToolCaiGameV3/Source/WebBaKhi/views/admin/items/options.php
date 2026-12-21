<?php
$typeList = $typeList ?? [];
$sort     = $sort ?? 'id_asc';
$nextId   = (int) ($nextId ?? 0);
$typeLabels = [
    0 => 'Chỉ số cơ bản',
    1 => 'Hút / Phản / Chiến đấu',
    2 => 'Hệ thống / Giao dịch',
    3 => 'Set kích hoạt',
    4 => 'Tiềm năng / Rơi đồ',
    5 => 'Nội tại / Đặc biệt',
];
$queryArgs = array_filter([
    'q'    => $keyword !== '' ? $keyword : null,
    'type' => $type !== null ? (string) $type : null,
    'sort' => $sort !== 'id_asc' ? $sort : null,
], static fn ($v) => $v !== null);
$pageNum = max(1, (int) \App\Core\Request::query('page', 1));
$listQueryArgs = $queryArgs;
if ($pageNum > 1) {
    $listQueryArgs['page'] = (string) $pageNum;
}
$currentListUrl = '/admin/item-options' . (!empty($listQueryArgs) ? '?' . http_build_query($listQueryArgs) : '');
$baseUrl = url('/admin/item-options' . (!empty($queryArgs) ? '?' . http_build_query($queryArgs) : ''));

$highlightHash = static function (string $name): string {
    $escaped = e($name);
    return str_replace('#', '<span class="opt-hash">#</span>', $escaped);
};
?>

<div class="card" style="margin-bottom: 18px;">
    <form method="GET" action="<?= e(url('/admin/item-options')) ?>" class="opt-filter-bar">
        <div class="form-group opt-filter-bar__grow">
            <label class="form-label" for="opt-q">Tìm kiếm</label>
            <input id="opt-q" class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="ID hoặc tên chỉ số...">
        </div>
        <div class="form-group opt-filter-bar__select">
            <label class="form-label" for="opt-type">Loại (type)</label>
            <select id="opt-type" class="form-input" name="type">
                <option value="">Tất cả loại</option>
                <?php foreach ($typeList as $tRow): ?>
                    <?php $tVal = (int) $tRow['type']; ?>
                    <option value="<?= $tVal ?>" <?= ($type !== null && $type === $tVal) ? 'selected' : '' ?>>
                        Type <?= $tVal ?><?= isset($typeLabels[$tVal]) ? ' — ' . e($typeLabels[$tVal]) : '' ?> (<?= (int) $tRow['cnt'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group opt-filter-bar__select">
            <label class="form-label" for="opt-sort">Sắp xếp</label>
            <select id="opt-sort" class="form-input" name="sort">
                <option value="id_asc" <?= $sort === 'id_asc' ? 'selected' : '' ?>>ID tăng dần</option>
                <option value="id_desc" <?= $sort === 'id_desc' ? 'selected' : '' ?>>ID giảm dần</option>
                <option value="popular_desc" <?= $sort === 'popular_desc' ? 'selected' : '' ?>>Dùng nhiều nhất</option>
                <option value="unused_first" <?= $sort === 'unused_first' ? 'selected' : '' ?>>Chưa dùng trước</option>
            </select>
        </div>
        <div class="opt-filter-bar__actions">
            <button class="btn btn--primary" type="submit">Lọc</button>
            <a class="btn btn--ghost" href="<?= e(url('/admin/item-options')) ?>">Đặt lại</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="opt-table-head">
        <div>
            <h2 class="card__title" style="margin: 0;">Chỉ số Option Template (<?= number_format((int) $total) ?>)</h2>
            <p class="text-muted" style="margin: 4px 0 0; font-size: 0.82rem;">Ký tự <span class="opt-hash">#</span> là vị trí tự động thay bằng tham số chỉ số khi gắn lên vật phẩm.</p>
        </div>
        <button type="button" class="btn btn--primary js-opt-open-create" data-next-id="<?= $nextId ?>">+ Thêm chỉ số</button>
    </div>

    <?php if (empty($options)): ?>
        <p class="text-muted">Không có chỉ số nào khớp bộ lọc.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table opt-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên hiển thị (name)</th>
                        <th>Loại (type)</th>
                        <th>Vật phẩm đang dùng</th>
                        <th style="text-align: right;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($options as $opt): ?>
                        <?php
                        $optId     = (int) $opt['id'];
                        $optName   = (string) $opt['name'];
                        $optType   = (int) $opt['type'];
                        $itemCount = (int) $opt['item_count'];
                        ?>
                        <tr>
                            <td class="tabular">
                                <span class="opt-id-pill">#<?= $optId ?></span>
                            </td>
                            <td>
                                <span class="opt-name-text"><?= $highlightHash($optName) ?></span>
                            </td>
                            <td class="tabular">
                                <span class="badge" title="<?= isset($typeLabels[$optType]) ? e($typeLabels[$optType]) : '' ?>">
                                    Type <?= $optType ?><?= isset($typeLabels[$optType]) ? ' · ' . e($typeLabels[$optType]) : '' ?>
                                </span>
                            </td>
                            <td class="tabular">
                                <?php if ($itemCount > 0): ?>
                                    <button type="button"
                                            class="opt-items-btn js-opt-show-items"
                                            data-id="<?= $optId ?>"
                                            data-name="<?= e($optName) ?>">
                                        <?= number_format($itemCount) ?> vật phẩm ↗
                                    </button>
                                <?php else: ?>
                                    <span class="text-dim" style="font-size: 0.82rem;">Chưa dùng</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <div class="opt-row-actions">
                                    <button type="button"
                                            class="btn btn--ghost opt-btn-sm js-opt-open-edit"
                                            data-id="<?= $optId ?>"
                                            data-name="<?= e($optName) ?>"
                                            data-type="<?= $optType ?>">Sửa</button>
                                    <form method="POST"
                                          action="<?= e(url("/admin/item-options/{$optId}/delete")) ?>"
                                          data-confirm="Xóa chỉ số #<?= $optId ?> (<?= e($optName) ?>)?"
                                          style="margin: 0;">
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
                                        <button type="submit"
                                                class="btn btn--danger opt-btn-sm"
                                                <?= $itemCount > 0 ? 'disabled title="Đang có ' . $itemCount . ' vật phẩm sử dụng, không thể xóa"' : '' ?>>Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= $paginator->render($baseUrl) ?>
    <?php endif; ?>
</div>

<!-- Modal Thêm / Sửa Option Template -->
<div class="opt-modal" id="optFormModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="optFormModalTitle">
    <div class="opt-modal__backdrop" data-opt-close></div>
    <div class="opt-modal__dialog">
        <div class="opt-modal__head">
            <h3 class="opt-modal__title" id="optFormModalTitle">Thêm chỉ số mới</h3>
            <button type="button" class="opt-modal__close" data-opt-close aria-label="Đóng">&times;</button>
        </div>
        <form method="POST" id="optTemplateForm" action="<?= e(url('/admin/item-options')) ?>" class="opt-modal__body">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
            <div class="grid grid--2" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="opt-form-id">Option ID</label>
                    <input id="opt-form-id" class="form-input" type="number" name="id" min="0" required value="<?= $nextId ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="opt-form-type">Loại (type)</label>
                    <input id="opt-form-type" class="form-input" type="number" name="type" min="0" required value="0">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="opt-form-name">Tên hiển thị (dùng <code>#</code> làm vị trí số)</label>
                <input id="opt-form-name" class="form-input" type="text" name="name" maxlength="150" required placeholder="VD: Sức đánh +#%">
            </div>
            <div class="opt-modal__foot">
                <button type="button" class="btn btn--ghost" data-opt-close>Hủy</button>
                <button type="submit" class="btn btn--primary" id="optFormSubmitBtn">Lưu chỉ số</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xem vật phẩm đang dùng Option -->
<div class="opt-modal" id="optItemsModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="optItemsModalTitle">
    <div class="opt-modal__backdrop" data-opt-close></div>
    <div class="opt-modal__dialog opt-modal__dialog--lg">
        <div class="opt-modal__head">
            <div>
                <span class="text-muted" style="font-size: 0.76rem; display: block;">Vật phẩm đang gắn chỉ số</span>
                <h3 class="opt-modal__title" id="optItemsModalTitle"></h3>
            </div>
            <button type="button" class="opt-modal__close" data-opt-close aria-label="Đóng">&times;</button>
        </div>
        <div class="opt-modal__body opt-items-body" id="optItemsModalBody"></div>
    </div>
</div>

<script type="application/json" id="item-options-config"><?= json_encode([
    'createAction' => url('/admin/item-options'),
    'updateBase'   => url('/admin/item-options/'),
    'iconBase'     => url('/admin/items/icon/x2/'),
    'itemEditBase' => url('/admin/items/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
