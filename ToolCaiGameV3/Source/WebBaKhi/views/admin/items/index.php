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
                        <tr class="items-row" data-item-id="<?= $itemId ?>" style="cursor: pointer;">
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
                                <a href="<?= e(url('/admin/items/' . $itemId . '/edit')) ?>" class="btn btn--ghost js-item-inspect" data-item-id="<?= $itemId ?>" style="padding: 4px 8px; font-size: 0.78rem;">Xem</a>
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
        Bấm vào một vật phẩm bên trái (hoặc nút <strong>Xem</strong>) để xem chi tiết &amp; vẽ part nhân vật.
    </div>

    <div id="item-detail-body" hidden>
        <div id="part-preview-wrap" class="part-preview-box" hidden>
            <canvas id="part-preview-canvas" class="part-preview-canvas" width="160" height="180"></canvas>
            <div id="part-preview-caption" class="text-muted" style="font-size: 0.78rem; margin-top: 6px;"></div>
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
    </div>
</aside>
</div>

<script>
(function () {
    const panelEmpty = document.getElementById('item-detail-empty');
    const panelBody = document.getElementById('item-detail-body');
    const partWrap = document.getElementById('part-preview-wrap');
    const canvas = document.getElementById('part-preview-canvas');
    const caption = document.getElementById('part-preview-caption');
    if (!panelEmpty || !panelBody || !canvas) return;

    const ctx = canvas.getContext('2d');
    const detailBase = <?= json_encode(url('/admin/items/')) ?>;
    const partBase = <?= json_encode(url('/admin/items/part-preview')) ?>;

    function loadImg(src) {
        return new Promise(function (resolve) {
            const img = new Image();
            img.onload = function () { resolve(img); };
            img.onerror = function () { resolve(null); };
            img.src = src;
        });
    }

    async function drawParts(item) {
        const type = Number(item.type);
        if (type !== 5 && type !== 6) {
            partWrap.hidden = true;
            return;
        }
        partWrap.hidden = false;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải part...';

        const qs = new URLSearchParams({
            type: String(type),
            head: String(item.head ?? -1),
            body: String(item.body ?? -1),
            leg: String(item.leg ?? -1)
        });
        const res = await fetch(partBase + '?' + qs.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            caption.textContent = 'Không tải được dữ liệu part.';
            return;
        }
        const data = await res.json();
        const [legImg, bodyImg, headImg] = await Promise.all([
            data.leg ? loadImg(data.leg.url) : Promise.resolve(null),
            data.body ? loadImg(data.body.url) : Promise.resolve(null),
            data.head ? loadImg(data.head.url) : Promise.resolve(null)
        ]);

        // Tọa độ gốc giữa canvas (tỉ lệ x4 -> scale 2.5x cho vừa khung 160x180)
        const cx = 80;
        const cy = 148;
        const k = 1.6;
        // CharInfo[0] chuẩn Client 2D: head(0,-18), leg(0,0), body(0,-10)
        const drawPiece = function (img, info, baseX, baseY) {
            if (!img || !info) return;
            const w = img.naturalWidth * (k / 4);
            const h = img.naturalHeight * (k / 4);
            const x = cx + (baseX + Number(info.dx || 0)) * k - w / 2;
            const y = cy + (baseY + Number(info.dy || 0)) * k - h;
            ctx.drawImage(img, x, y, w, h);
        };

        drawPiece(legImg, data.leg, 0, 0);
        drawPiece(bodyImg, data.body, 0, -10);
        drawPiece(headImg, data.head, 0, -18);

        caption.textContent = type === 6
            ? 'Avatar (Head ' + item.head + ' + Body 57 + Leg 58)'
            : 'Cải trang (H ' + item.head + ' / B ' + item.body + ' / L ' + item.leg + ')';
    }

    async function selectItem(itemId, rowEl) {
        document.querySelectorAll('.items-row.is-selected').forEach(function (el) {
            el.classList.remove('is-selected');
        });
        if (rowEl) rowEl.classList.add('is-selected');

        const res = await fetch(detailBase + itemId + '/json', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        const it = data.item;
        if (!it) return;

        panelEmpty.hidden = true;
        panelBody.hidden = false;
        document.getElementById('detail-title').textContent = '#' + it.id + ' — ' + it.name;
        document.getElementById('detail-full-edit').href = detailBase + it.id + '/edit';
        document.getElementById('detail-desc').textContent = it.description || '(Không có mô tả)';
        document.getElementById('detail-icon').textContent = '#' + it.icon_id;
        document.getElementById('detail-part').textContent = it.part;
        document.getElementById('detail-head').textContent = it.head;
        document.getElementById('detail-body').textContent = it.body;
        document.getElementById('detail-leg').textContent = it.leg;
        document.getElementById('detail-up').textContent = Number(it.is_up_to_up) === 1 ? 'Có' : 'Không';

        drawParts(it);
    }

    document.addEventListener('click', function (e) {
        const target = e.target instanceof Element ? e.target : null;
        if (!target) return;

        const btn = target.closest('.js-item-inspect');
        if (btn) {
            e.preventDefault();
            selectItem(btn.getAttribute('data-item-id'), btn.closest('.items-row'));
            return;
        }

        if (target.closest('input, select, button, form, a')) return;
        const row = target.closest('.items-row');
        if (row) {
            selectItem(row.getAttribute('data-item-id'), row);
        }
    });
})();
</script>
