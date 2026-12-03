<?php
use App\Repositories\Admin\AdminItemRepository;

$actionUrl = $isEdit
    ? url('/admin/items/' . (int) $item['id'] . '/update')
    : url('/admin/items');
?>

<div style="margin-bottom: 14px;">
    <a href="<?= e(url('/admin/items')) ?>" class="btn btn--ghost">&larr; Quay lại danh sách vật phẩm</a>
</div>

<div class="card" style="margin-bottom: 18px;">
    <h2 class="card__title">Kiểm tra ảnh Icon 4 cấp độ (x1 &ndash; x2 &ndash; x3 &ndash; x4)</h2>
    <div id="icon-zoom-grid" class="icon-zoom-grid">
        <?php foreach ($iconZooms as $z): ?>
            <?php $isPix = in_array($z['zoom'], ['x1', 'x2'], true); ?>
            <div class="icon-zoom-card" data-zoom="<?= e($z['zoom']) ?>">
                <strong><?= e(strtoupper($z['zoom'])) ?></strong>
                <div class="icon-zoom-card__preview">
                    <?php if ($z['exists']): ?>
                        <img src="<?= e($z['url']) ?>" alt="<?= e($z['zoom']) ?>" class="<?= $isPix ? 'icon-thumb--pixelated' : '' ?>">
                    <?php else: ?>
                        <span class="text-muted" style="font-size: 0.75rem;">N/A</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted tabular" style="font-size: 0.78rem;">
                    <?= $z['exists'] ? ((int) $z['width'] . ' &times; ' . (int) $z['height'] . ' px &middot; ' . e($z['size_label'])) : '0 &times; 0 px' ?>
                </div>
                <span class="badge <?= $z['exists'] ? 'badge--gold' : 'badge--orange' ?>">
                    <?= $z['exists'] ? 'Có ảnh' : 'Thiếu file' ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card" style="margin-bottom: 18px;">
    <h2 class="card__title"><?= $isEdit ? ('Chỉnh sửa vật phẩm #' . (int) $item['id']) : 'Thông tin vật phẩm mới' ?></h2>
    <form method="POST" action="<?= e($actionUrl) ?>" class="stack stack--md">
        <?= \App\Core\Csrf::field() ?>

        <div class="grid grid--4" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="f-id">ID</label>
                <input id="f-id" class="form-input" type="number" name="id" min="0" required value="<?= (int) $item['id'] ?>" <?= $isEdit ? 'readonly' : '' ?>>
            </div>
            <div class="form-group">
                <label class="form-label" for="f-type">Loại (type)</label>
                <select id="f-type" class="form-input" name="type">
                    <?php foreach (AdminItemRepository::TYPE_GROUPS as $groupLabel => $types): ?>
                        <optgroup label="<?= e($groupLabel) ?>">
                            <?php foreach ($types as $tId => $tName): ?>
                                <option value="<?= (int) $tId ?>" <?= (int) $item['type'] === (int) $tId ? 'selected' : '' ?>>
                                    <?= (int) $tId ?> &mdash; <?= e($tName) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="f-gender">Hành tinh (gender)</label>
                <select id="f-gender" class="form-input" name="gender">
                    <?php foreach (AdminItemRepository::GENDERS as $gId => $gName): ?>
                        <option value="<?= (int) $gId ?>" <?= (int) $item['gender'] === (int) $gId ? 'selected' : '' ?>>
                            <?= e($gName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="f-level">Level</label>
                <input id="f-level" class="form-input" type="number" name="level" min="0" required value="<?= (int) $item['level'] ?>">
            </div>
        </div>

        <div class="grid grid--2" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="f-name">Tên vật phẩm</label>
                <input id="f-name" class="form-input" type="text" name="name" maxlength="255" required value="<?= e((string) $item['name']) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="f-icon-id">Icon ID</label>
                <input id="f-icon-id" class="form-input" type="number" name="icon_id" min="0" required value="<?= (int) $item['icon_id'] ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="f-desc">Mô tả</label>
            <textarea id="f-desc" class="form-input" name="description" rows="2"><?= e((string) $item['description']) ?></textarea>
        </div>

        <div class="grid grid--4" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="f-part">Part</label>
                <input id="f-part" class="form-input" type="number" name="part" required value="<?= (int) $item['part'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="f-head">Head</label>
                <input id="f-head" class="form-input" type="number" name="head" required value="<?= (int) $item['head'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="f-body">Body</label>
                <input id="f-body" class="form-input" type="number" name="body" required value="<?= (int) $item['body'] ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="f-leg">Leg</label>
                <input id="f-leg" class="form-input" type="number" name="leg" required value="<?= (int) $item['leg'] ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="f-up">Cộng dồn (is_up_to_up)</label>
            <select id="f-up" class="form-input" name="is_up_to_up" style="max-width: 240px;">
                <option value="0" <?= (int) $item['is_up_to_up'] === 0 ? 'selected' : '' ?>>0 &mdash; Không cộng dồn</option>
                <option value="1" <?= (int) $item['is_up_to_up'] === 1 ? 'selected' : '' ?>>1 &mdash; Có cộng dồn</option>
            </select>
        </div>

        <div>
            <button class="btn btn--primary" type="submit"><?= $isEdit ? 'Lưu thay đổi' : 'Tạo vật phẩm' ?></button>
        </div>
    </form>
</div>

<?php if ($isEdit): ?>
    <div id="options" class="card">
        <h2 class="card__title">Chỉ số mặc định (item_template_option)</h2>

        <?php if (empty($options)): ?>
            <p class="text-muted">Chưa có chỉ số mặc định nào.</p>
        <?php else: ?>
            <div class="table-wrap" style="margin-bottom: 16px;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Option ID</th>
                            <th>Mô tả chỉ số</th>
                            <th>Param</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($options as $opt): ?>
                            <?php
                            $rawName = (string) ($opt['name'] ?? ('Option #' . (int) $opt['option_id']));
                            $renderedName = str_replace('#', (string) (int) $opt['param'], $rawName);
                            ?>
                            <tr>
                                <td class="tabular">#<?= (int) $opt['option_id'] ?></td>
                                <td><?= e($renderedName) ?></td>
                                <td class="tabular"><?= (int) $opt['param'] ?></td>
                                <td>
                                    <form method="POST" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/options/' . (int) $opt['id'] . '/delete')) ?>" data-confirm="Xóa chỉ số này khỏi vật phẩm?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button class="btn btn--danger" type="submit" style="padding: 4px 8px; font-size: 0.78rem;">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(url('/admin/items/' . (int) $item['id'] . '/options')) ?>" class="grid grid--3" style="gap: 10px; align-items: end;">
            <?= \App\Core\Csrf::field() ?>
            <div class="form-group">
                <label class="form-label" for="opt-id">Chọn chỉ số</label>
                <select id="opt-id" class="form-input" name="option_id" required>
                    <?php foreach ($optionTemplates as $tpl): ?>
                        <option value="<?= (int) $tpl['id'] ?>">#<?= (int) $tpl['id'] ?> &mdash; <?= e((string) $tpl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="opt-param">Giá trị (param)</label>
                <input id="opt-param" class="form-input" type="number" name="param" required value="0">
            </div>
            <div>
                <button class="btn btn--primary" type="submit">Thêm chỉ số</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<script>
(function () {
    const iconInput = document.getElementById('f-icon-id');
    const grid = document.getElementById('icon-zoom-grid');
    if (!iconInput || !grid) return;

    const metaBase = <?= json_encode(url('/admin/items/icon-meta/')) ?>;
    let timer = null;

    iconInput.addEventListener('input', function () {
        clearTimeout(timer);
        const val = iconInput.value.trim();
        if (!/^\d+$/.test(val)) return;

        timer = setTimeout(function () {
            fetch(metaBase + encodeURIComponent(val), { headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data || !Array.isArray(data.zooms)) return;
                    data.zooms.forEach(function (z) {
                        const card = grid.querySelector('[data-zoom="' + z.zoom + '"]');
                        if (!card) return;
                        const preview = card.querySelector('.icon-zoom-card__preview');
                        const info = card.querySelector('.text-muted');
                        const badge = card.querySelector('.badge');
                        const isPix = z.zoom === 'x1' || z.zoom === 'x2';

                        if (preview) {
                            preview.innerHTML = z.exists
                                ? '<img src="' + z.url + '" alt="' + z.zoom + '" class="' + (isPix ? 'icon-thumb--pixelated' : '') + '">'
                                : '<span class="text-muted" style="font-size: 0.75rem;">N/A</span>';
                        }
                        if (info) {
                            info.textContent = z.exists ? (z.width + ' × ' + z.height + ' px · ' + z.size_label) : '0 × 0 px';
                        }
                        if (badge) {
                            badge.className = 'badge ' + (z.exists ? 'badge--gold' : 'badge--orange');
                            badge.textContent = z.exists ? 'Có ảnh' : 'Thiếu file';
                        }
                    });
                });
        }, 300);
    });
})();
</script>
