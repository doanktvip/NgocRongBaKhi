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
                        <th>Tên &amp; Mô tả</th>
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
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block';">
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
        Bấm vào một vật phẩm bên trái (hoặc nút <strong>Xem</strong>) để xem chi tiết &amp; vẽ part nhân vật.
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
            <form id="detail-add-option-form" style="display: flex; gap: 6px; align-items: center;">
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
    const currentListUrl = <?= json_encode($currentListUrl, JSON_UNESCAPED_SLASHES) ?>;
    const editReturnQuery = currentListUrl !== '/admin/items'
        ? '?return_url=' + encodeURIComponent(currentListUrl)
        : '';
    const partBase = <?= json_encode(url('/admin/items/part-preview')) ?>;
    const csrfToken = <?= json_encode(\App\Core\Csrf::token()) ?>;
    const optListEl = document.getElementById('detail-options-list');
    const optStatusEl = document.getElementById('detail-opt-status');
    const addOptForm = document.getElementById('detail-add-option-form');
    let currentItemId = null;

    const CHAR_INFO = [[[0,-13,34],[1,-8,10],[1,-9,16]],[[0,-13,35],[1,-8,10],[1,-9,17]],[[1,-10,33],[2,-10,11],[2,-8,16]],[[1,-10,32],[3,-12,10],[3,-11,15]],[[1,-10,34],[4,-8,11],[4,-7,17]],[[1,-10,34],[5,-12,11],[5,-9,17]],[[1,-10,33],[6,-10,10],[6,-8,16]],[[0,-9,36],[7,-5,17],[7,-11,25]],[[0,-7,35],[0,-18,22],[7,-10,25]],[[1,-11,35],[10,-3,25],[12,-10,26]],[[1,-11,37],[11,-3,25],[12,-11,27]],[[0,-14,34],[12,-8,21],[9,-7,31]],[[0,-12,35],[8,-5,14],[8,-15,29]],[[1,-9,34],[9,-12,9],[10,-7,19]],[[1,-13,34],[9,-12,9],[11,-10,19]],[[1,-8,32],[9,-12,9],[2,-6,15]],[[1,-8,32],[9,-12,9],[13,-12,16]],[[0,-10,31],[9,-12,9],[7,-13,20]],[[0,-11,32],[9,-12,9],[8,-15,26]],[[0,-9,33],[9,-12,9],[14,-8,18]],[[0,-11,33],[9,-12,9],[15,-6,19]],[[0,-16,31],[9,-12,9],[9,-8,28]],[[0,-14,34],[1,-8,10],[8,-16,28]],[[0,-8,36],[7,-5,17],[0,-5,25]],[[0,-9,31],[9,-12,9],[0,-6,20]],[[2,-9,36],[13,-5,17],[16,-11,25]],[[1,-9,34],[8,-5,13],[10,-7,19]],[[1,-13,34],[8,-5,13],[11,-10,19]],[[1,-8,32],[8,-5,13],[2,-6,15]],[[1,-8,32],[8,-5,13],[13,-12,16]],[[0,-9,33],[8,-5,13],[14,-8,18]],[[0,-11,33],[8,-5,13],[15,-6,19]],[[0,-16,32],[8,-5,13],[9,-8,29]]];
    let currentPartData = null;
    let currentCf = 0;
    let currentDir = 1;
    let autoTimer = null;
    const imgCache = Object.create(null);

    function loadImg(src) {
        if (!src) return Promise.resolve(null);
        if (imgCache[src]) return Promise.resolve(imgCache[src]);
        return new Promise(function (resolve) {
            const img = new Image();
            img.onload = function () { imgCache[src] = img; resolve(img); };
            img.onerror = function () { resolve(null); };
            img.src = src;
        });
    }

    function stopAuto() {
        if (autoTimer) {
            clearInterval(autoTimer);
            autoTimer = null;
        }
    }

    function renderPose(cf) {
        if (!currentPartData) return;
        currentCf = ((cf % CHAR_INFO.length) + CHAR_INFO.length) % CHAR_INFO.length;
        const info = CHAR_INFO[currentCf];
        const headPi = currentPartData.head[info[0][0]] || currentPartData.head[0] || null;
        const legPi  = currentPartData.leg[info[1][0]]  || currentPartData.leg[0]  || null;
        const bodyPi = currentPartData.body[info[2][0]] || currentPartData.body[0] || null;

        const legImg  = legPi  ? imgCache[legPi.url]  : null;
        const bodyImg = bodyPi ? imgCache[bodyPi.url] : null;
        const headImg = headPi ? imgCache[headPi.url] : null;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.imageSmoothingEnabled = false;

        // Tính bounding box tự động (tọa độ gốc x1) để không bị cắt mất rìa cánh/cải trang to
        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
        const addBox = function (x0, y0, w0, h0) {
            if (x0 < minX) minX = x0;
            if (y0 < minY) minY = y0;
            if (x0 + w0 > maxX) maxX = x0 + w0;
            if (y0 + h0 > maxY) maxY = y0 + h0;
        };
        const measurePiece = function (img, pi, ci) {
            if (!img || !pi) return;
            const zoom = Number(pi.zoom || 4);
            const w0 = img.naturalWidth / zoom;
            const h0 = img.naturalHeight / zoom;
            const y0 = -ci[2] + Number(pi.dy || 0);
            const x0 = currentDir === 1 ? (ci[1] + Number(pi.dx || 0)) : -(ci[1] + Number(pi.dx || 0)) - w0;
            addBox(x0, y0, w0, h0);
        };
        measurePiece(headImg, headPi, info[0]);
        measurePiece(legImg, legPi, info[1]);
        measurePiece(bodyImg, bodyPi, info[2]);

        let fbImg = null;
        let fbZoom = 4;
        if (currentFlagBag && currentFlagBag.imgs && currentFlagBag.imgs.length > 0) {
            fbImg = currentFlagBag.imgs[currentFlagBag.frameIdx % currentFlagBag.imgs.length];
            fbZoom = Number(currentFlagBag.zoomFactor || 4);
            if (fbImg) {
                const fw0 = fbImg.naturalWidth / fbZoom;
                const fh0 = fbImg.naturalHeight / fbZoom;
                const fx0 = (currentDir === 1 ? -8 : 8) - fw0 / 2;
                const fy0 = -17 - fh0 / 2;
                addBox(fx0, fy0, fw0, fh0);
            }
        }

        const pad = 16;
        const bw = Number.isFinite(minX) ? Math.max(1, maxX - minX) : 40;
        const bh = Number.isFinite(minY) ? Math.max(1, maxY - minY) : 50;
        const k = Math.min(4, (canvas.width - pad * 2) / bw, (canvas.height - pad * 2) / bh);
        const cx = Number.isFinite(minX) ? (canvas.width / 2 - ((minX + maxX) / 2) * k) : 130;
        const cy = Number.isFinite(minY) ? (canvas.height / 2 - ((minY + maxY) / 2) * k) : 235;

        const drawPiece = function (img, pi, ci) {
            if (!img || !pi) return;
            const zoom = Number(pi.zoom || 4);
            const w = img.naturalWidth * (k / zoom);
            const h = img.naturalHeight * (k / zoom);
            const y = cy + (-ci[2] + Number(pi.dy || 0)) * k;
            if (currentDir === 1) {
                const x = cx + (ci[1] + Number(pi.dx || 0)) * k;
                ctx.drawImage(img, x, y, w, h);
            } else {
                const x = cx - (ci[1] + Number(pi.dx || 0)) * k;
                ctx.save();
                ctx.translate(x, y);
                ctx.scale(-1, 1);
                ctx.drawImage(img, 0, 0, w, h);
                ctx.restore();
            }
        };
        // Char.paintBag (behind body)
        if (fbImg) {
            const fw = fbImg.naturalWidth * (k / fbZoom);
            const fh = fbImg.naturalHeight * (k / fbZoom);
            const fx = cx + (currentDir === 1 ? -8 * k : 8 * k);
            const fy = cy - 17 * k;
            if (currentDir === 1) {
                ctx.drawImage(fbImg, Math.round(fx - fw / 2), Math.round(fy - fh / 2), fw, fh);
            } else {
                ctx.save();
                ctx.translate(Math.round(fx), Math.round(fy));
                ctx.scale(-1, 1);
                ctx.drawImage(fbImg, Math.round(-fw / 2), Math.round(-fh / 2), fw, fh);
                ctx.restore();
            }
        }
        // Char.paintCharBody: Head -> Leg -> Body
        drawPiece(headImg, headPi, info[0]);
        drawPiece(legImg, legPi, info[1]);
        drawPiece(bodyImg, bodyPi, info[2]);
        caption.textContent = 'Frame ' + currentCf + (currentDir === -1 ? ' (Lật)' : '');
    }

    let effectTimer = null;
    let currentFlagBag = null;
    function hideMountFrameSelect() {
        const sel = document.getElementById('mount-frame-override');
        if (sel) sel.style.display = 'none';
    }
    function stopEffectLoop() {
        if (effectTimer) {
            clearInterval(effectTimer);
            effectTimer = null;
        }
        hideMountFrameSelect();
    }

    async function drawImgByName(partId, seq, signal) {
        stopEffectLoop();
        partWrap.hidden = false;
        partWrap.style.display = '';
        currentPartData = null;
        currentFlagBag = null;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải img_by_name (' + partId + ')...';
        const activeZoom = <?= json_encode((string) ($zoom ?? 'x4')) ?>;
        const baseUrl = <?= json_encode(url('/admin/items/img-by-name/'), JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(String(partId));
        const metaUrl = <?= json_encode(url('/admin/items/img-by-name-meta/'), JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(String(partId)) + '?zoom=' + encodeURIComponent(activeZoom);
        try {
            const meta = await fetch(metaUrl, { headers: { 'Accept': 'application/json' }, signal: signal })
                .then(function (r) { return r.ok ? r.json() : null; })
                .catch(function () { return null; });
            if (seq !== undefined && seq !== selectSeq) return;

            const layersMeta = (meta && Array.isArray(meta.layers) && meta.layers.length > 0)
                ? meta.layers
                : [{ file: 'mount_' + partId + '_0', n_frame: (meta && meta.n_frame > 0) ? Number(meta.n_frame) : 1, from_db: false }];

            const layerImgs = await Promise.all(layersMeta.map(function (l) {
                const u = baseUrl + '?zoom=' + encodeURIComponent(activeZoom) + '&file=' + encodeURIComponent(String(l.file));
                return loadImg(u);
            }));
            if (seq !== undefined && seq !== selectSeq) return;

            const validLayers = [];
            layerImgs.forEach(function (img, idx) {
                if (img && img.width && img.height) {
                    const lm = layersMeta[idx] || {};
                    validLayers.push({
                        img: img,
                        n_frame: Math.max(1, Number(lm.n_frame || 1)),
                        from_db: lm.from_db !== false
                    });
                }
            });
            if (validLayers.length === 0) {
                caption.textContent = 'Chưa có ảnh img_by_name/' + activeZoom + '/mount_' + partId + '_0.png';
                return;
            }
            const missingDb = validLayers.some(function (l) { return !l.from_db; });
            let overrideSel = document.getElementById('mount-frame-override');
            if (missingDb) {
                if (!overrideSel && caption && caption.parentNode) {
                    overrideSel = document.createElement('select');
                    overrideSel.id = 'mount-frame-override';
                    overrideSel.className = 'form-input';
                    overrideSel.style.cssText = 'display:inline-block;width:auto;padding:2px 6px;font-size:0.75rem;margin-left:8px;vertical-align:middle;';
                    [1, 2, 3, 4, 5, 6, 8].forEach(function (n) {
                        const opt = document.createElement('option');
                        opt.value = String(n);
                        opt.textContent = n + ' frame';
                        overrideSel.appendChild(opt);
                    });
                    caption.parentNode.insertBefore(overrideSel, caption.nextSibling);
                }
                if (overrideSel) {
                    overrideSel.value = String(validLayers[0].n_frame);
                    overrideSel.style.display = 'inline-block';
                    overrideSel.onchange = function () {
                        const v = Math.max(1, Number(overrideSel.value || 1));
                        validLayers.forEach(function (l) {
                            if (!l.from_db) l.n_frame = v;
                        });
                        f = 0;
                        renderMountFrame();
                    };
                }
            } else {
                hideMountFrameSelect();
            }

            let f = 0;
            const renderMountFrame = function () {
                const frames = Math.max.apply(null, validLayers.map(function (l) { return l.n_frame; }));
                const maxFw = Math.max.apply(null, validLayers.map(function (l) { return l.img.width; }));
                const maxFh = Math.max.apply(null, validLayers.map(function (l) { return Math.floor(l.img.height / l.n_frame); }));
                const maxScale = Math.min(2.5, (canvas.width - 20) / maxFw, (canvas.height - 20) / maxFh);
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.imageSmoothingEnabled = false;
                validLayers.forEach(function (layer) {
                    const fw = layer.img.width;
                    const fh = Math.floor(layer.img.height / layer.n_frame);
                    const dw = fw * maxScale;
                    const dh = fh * maxScale;
                    const dx = (canvas.width - dw) / 2;
                    const dy = (canvas.height - dh) / 2;
                    const lf = f % layer.n_frame;
                    ctx.drawImage(layer.img, 0, lf * fh, fw, fh, dx, dy, dw, dh);
                });
                const dbNote = missingDb ? ' — Chưa có trong img_by_name (mặc định 1 frame)' : '';
                caption.textContent = 'Frame ' + f + '/' + (frames - 1) + ' (img_by_name: ' + partId + ')' + dbNote;
                f = (f + 1) % frames;
            };
            renderMountFrame();
            effectTimer = setInterval(renderMountFrame, 120);
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            caption.textContent = 'Chưa có ảnh img_by_name/' + activeZoom + '/' + partId + '.png';
        }
    }

    async function drawEffectPart(partId, seq, signal) {
        stopEffectLoop();
        partWrap.hidden = false;
        partWrap.style.display = '';
        currentPartData = null;
        currentFlagBag = null;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải DataEffect_' + partId + '...';
        const activeZoom = <?= json_encode((string) ($zoom ?? 'x4')) ?>;
        const zoomFactor = activeZoom === 'x4' ? 4 : (activeZoom === 'x3' ? 3 : (activeZoom === 'x2' ? 2 : 1));
        const url = <?= json_encode(url('/admin/items/effect/'), JSON_UNESCAPED_SLASHES) ?> + partId + '?zoom=' + encodeURIComponent(activeZoom);
        const dataUrl = <?= json_encode(url('/admin/items/effect-data/'), JSON_UNESCAPED_SLASHES) ?> + partId;
        try {
            const [img, metaRes] = await Promise.all([
                loadImg(url),
                fetch(dataUrl, { headers: { 'Accept': 'application/json' }, signal: signal }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
            ]);
            if (seq !== undefined && seq !== selectSeq) return;
            if (!img || !img.width || !img.height) {
                caption.textContent = 'Chưa có ảnh ' + url;
                return;
            }
            if (metaRes && metaRes.ok && Array.isArray(metaRes.frames) && metaRes.frames.length > 0) {
                const imgInfo = metaRes.imgInfo || {};
                const frames = metaRes.frames;
                const frameSeq = (Array.isArray(metaRes.arrFrame) && metaRes.arrFrame.length > 0)
                    ? metaRes.arrFrame
                    : frames.map(function (_, i) { return i; });

                let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
                frameSeq.forEach(function (fIdx) {
                    const parts = frames[fIdx] || [];
                    parts.forEach(function (p) {
                        const info = imgInfo[p.idImg];
                        if (!info || info.w <= 0 || info.h <= 0) return;
                        if (p.dx < minX) minX = p.dx;
                        if (p.dy < minY) minY = p.dy;
                        if (p.dx + info.w > maxX) maxX = p.dx + info.w;
                        if (p.dy + info.h > maxY) maxY = p.dy + info.h;
                    });
                });

                const bw = Number.isFinite(minX) ? Math.max(1, maxX - minX) : 1;
                const bh = Number.isFinite(minY) ? Math.max(1, maxY - minY) : 1;
                const scale = Math.min(3, (canvas.width - 24) / bw, (canvas.height - 24) / bh);
                const cx = Math.floor(canvas.width / 2);
                const cy = Math.floor(canvas.height / 2);
                const ox = Number.isFinite(minX) ? cx - ((minX + maxX) / 2) * scale : cx;
                const oy = Number.isFinite(minY) ? cy - ((minY + maxY) / 2) * scale : cy;
                const actualZoom = zoomFactor;

                let seqIdx = 0;
                const renderBinaryFrame = function () {
                    const fIdx = frameSeq[seqIdx];
                    const parts = frames[fIdx] || [];
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    ctx.imageSmoothingEnabled = false;
                    parts.forEach(function (p) {
                        const info = imgInfo[p.idImg];
                        if (!info || info.w <= 0 || info.h <= 0) return;
                        ctx.drawImage(
                            img,
                            info.x0 * actualZoom, info.y0 * actualZoom, info.w * actualZoom, info.h * actualZoom,
                            ox + p.dx * scale, oy + p.dy * scale,
                            info.w * scale, info.h * scale
                        );
                    });
                    caption.textContent = 'Frame ' + fIdx + '/' + (frames.length - 1) + ' (DataEffect_' + partId + ')';
                    seqIdx = (seqIdx + 1) % frameSeq.length;
                };
                renderBinaryFrame();
                effectTimer = setInterval(renderBinaryFrame, 100);
                return;
            }

            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.imageSmoothingEnabled = false;
            const scale = Math.min(2, (canvas.width - 20) / img.width, (canvas.height - 20) / img.height);
            const dw = img.width * scale;
            const dh = img.height * scale;
            ctx.drawImage(img, (canvas.width - dw) / 2, (canvas.height - dh) / 2, dw, dh);
            caption.textContent = 'Thiếu DataEffect_' + partId + ' (ảnh gốc)';
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            caption.textContent = 'Chưa có ảnh ' + url;
        }
    }

    async function drawFlagBag(bagId, item, seq, signal) {
        stopEffectLoop();
        partWrap.hidden = false;
        partWrap.style.display = '';
        currentPartData = null;
        currentFlagBag = null;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải flag_bag #' + bagId + '...';
        const activeZoom = <?= json_encode((string) ($zoom ?? 'x4')) ?>;

        const url = <?= json_encode(url('/admin/items/flag-bag/'), JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(String(bagId));
        const bodyQs = new URLSearchParams({
            type: '6',
            gender: String(item ? (item.gender ?? 3) : 3),
            head: '-1',
            body: '-1',
            leg: '-1'
        });
        try {
            const [res, bodyData] = await Promise.all([
                fetch(url, { headers: { 'Accept': 'application/json' }, signal: signal }),
                fetch(partBase + '?' + bodyQs.toString(), { headers: { 'Accept': 'application/json' }, signal: signal })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .catch(function () { return null; })
            ]);
            if (seq !== undefined && seq !== selectSeq) return;
            if (!res.ok) {
                let errMsg = 'HTTP ' + res.status;
                try {
                    const errData = await res.json();
                    if (errData && errData.error) errMsg += ': ' + errData.error;
                } catch (_) {}
                caption.textContent = 'Không tìm thấy flag_bag #' + bagId + ' (' + errMsg + ')';
                return;
            }
            const data = await res.json();
            if (seq !== undefined && seq !== selectSeq) return;
            const frames = Array.isArray(data.frames) ? data.frames : [];
            if (frames.length === 0) {
                caption.textContent = 'flag_bag #' + bagId + ' chưa có icon_data';
                return;
            }

            const fbZoomFactor = activeZoom === 'x4' ? 4 : (activeZoom === 'x3' ? 3 : (activeZoom === 'x2' ? 2 : 1));
            const rawImgs = await Promise.all(frames.map(function (iconId) {
                const iconUrl = <?= json_encode(url('/admin/items/icon/'), JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(activeZoom) + '/' + encodeURIComponent(String(iconId));
                return loadImg(iconUrl);
            }));
            if (seq !== undefined && seq !== selectSeq) return;
            const imgs = rawImgs.filter(Boolean);
            if (imgs.length === 0) {
                caption.textContent = 'Không tải được ảnh frame của flag_bag #' + bagId;
                return;
            }

            if (bodyData && (bodyData.head || bodyData.body || bodyData.leg)) {
                const standUrls = new Set();
                (POSES.stand || [0, 1]).forEach(function (f) {
                    const ci = (typeof CHAR_INFO !== 'undefined' && CHAR_INFO[f]) ? CHAR_INFO[f] : null;
                    if (ci) {
                        ['head', 'leg', 'body'].forEach(function (pk, pIdx) {
                            const pi = (bodyData[pk] || [])[ci[pIdx][0]] || (bodyData[pk] || [])[0];
                            if (pi && pi.url) standUrls.add(pi.url);
                        });
                    }
                });
                await Promise.all(Array.from(standUrls).map(loadImg));
                if (seq !== undefined && seq !== selectSeq) return;

                currentPartData = bodyData;
                currentFlagBag = { imgs: imgs, bagId: bagId, name: data.name || '', frameIdx: 0, zoomFactor: fbZoomFactor };
                startPoseLoop('stand');
                if (imgs.length > 1) {
                    effectTimer = setInterval(function () {
                        if (currentFlagBag) {
                            currentFlagBag.frameIdx = (currentFlagBag.frameIdx + 1) % imgs.length;
                            renderPose(currentCf);
                        }
                    }, 180);
                }
                return;
            }

            let f = 0;
            const renderFrame = function () {
                const img = imgs[f];
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.imageSmoothingEnabled = false;
                if (img) {
                    const scale = Math.min(3, Math.floor(Math.min((canvas.width - 40) / img.width, (canvas.height - 40) / img.height)) || 1);
                    const w = img.width * Math.max(1, scale);
                    const h = img.height * Math.max(1, scale);
                    ctx.drawImage(img, Math.round((canvas.width - w) / 2), Math.round((canvas.height - h) / 2), w, h);
                }
                caption.textContent = 'Frame ' + f + '/' + (frames.length - 1) + ' (flag_bag #' + bagId + ': ' + (data.name || '') + ')';
                f = (f + 1) % frames.length;
            };

            renderFrame();
            if (frames.length > 1) {
                effectTimer = setInterval(renderFrame, 180);
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            caption.textContent = 'Lỗi tải flag_bag #' + bagId;
        }
    }

    async function drawParts(item, seq, signal) {
        stopAuto();
        stopEffectLoop();
        currentFlagBag = null;
        const type = Number(item.type);
        const partId = Number(item.part ?? -1);
        const hasBodyPart = Number(item.head ?? -1) >= 0 || Number(item.body ?? -1) >= 0 || Number(item.leg ?? -1) >= 0;
        if (type === 8 && partId >= 0) {
            await drawFlagBag(partId, item, seq, signal);
            return;
        }
        if (type === 9 && !hasBodyPart && partId >= 0) {
            await drawImgByName(partId, seq, signal);
            return;
        }
        if ((type === 10 || type === 13 || type === 15 || type === 16) && partId > 0) {
            await drawEffectPart(partId, seq, signal);
            return;
        }
        const isWearable = (type === 0 && partId >= 0) || (type === 1 && partId >= 0);
        if (!isWearable && type !== 5 && type !== 6 && !((type === 11 || type === 9) && hasBodyPart)) {
            const iconId = Number(item.icon_id ?? -1);
            if (iconId >= 0) {
                partWrap.hidden = false;
                partWrap.style.display = '';
                currentPartData = null;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                const activeZoom = <?= json_encode((string) ($zoom ?? 'x4')) ?>;
                const iconUrl = <?= json_encode(url('/admin/items/icon/'), JSON_UNESCAPED_SLASHES) ?> + encodeURIComponent(activeZoom) + '/' + encodeURIComponent(String(iconId));
                caption.textContent = 'Đang tải icon #' + iconId + '...';
                const img = await loadImg(iconUrl);
                if (seq !== undefined && seq !== selectSeq) return;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.imageSmoothingEnabled = false;
                if (img && img.naturalWidth > 0 && img.naturalHeight > 0) {
                    const scale = Math.min(3, (canvas.width - 32) / img.naturalWidth, (canvas.height - 32) / img.naturalHeight);
                    const dw = Math.round(img.naturalWidth * scale);
                    const dh = Math.round(img.naturalHeight * scale);
                    ctx.drawImage(img, Math.round((canvas.width - dw) / 2), Math.round((canvas.height - dh) / 2), dw, dh);
                    caption.textContent = 'Icon #' + iconId + ' (' + img.naturalWidth + '×' + img.naturalHeight + ')';
                } else {
                    caption.textContent = 'Chưa có ảnh icon #' + iconId;
                }
                return;
            }
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            partWrap.hidden = true;
            partWrap.style.display = 'none';
            currentPartData = null;
            return;
        }
        partWrap.hidden = false;
        partWrap.style.display = '';
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải part...';

        const qs = new URLSearchParams({
            type: String(type),
            gender: String(item.gender ?? 3),
            part: String(partId),
            head: String(item.head ?? -1),
            body: String(item.body ?? -1),
            leg: String(item.leg ?? -1)
        });
        const cacheKey = qs.toString();
        let partData = partCache.get(cacheKey);
        if (!partData) {
            try {
                const res = await fetch(partBase + '?' + cacheKey, { headers: { 'Accept': 'application/json' }, signal: signal });
                if (seq !== undefined && seq !== selectSeq) return;
                if (!res.ok) {
                    caption.textContent = 'Không tải được dữ liệu part.';
                    return;
                }
                partData = await res.json();
                partCache.set(cacheKey, partData);
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                caption.textContent = 'Không tải được dữ liệu part.';
                return;
            }
        }
        if (seq !== undefined && seq !== selectSeq) return;
        currentPartData = partData;

        const standUrls = new Set();
        const otherUrls = new Set();
        const standFrames = new Set();
        (POSES.stand || [0, 1]).forEach(function (f) {
            const ci = (typeof CHAR_INFO !== 'undefined' && CHAR_INFO[f]) ? CHAR_INFO[f] : null;
            if (ci) {
                standFrames.add(ci[0][0]);
                standFrames.add(ci[1][0]);
                standFrames.add(ci[2][0]);
            }
        });
        ['head', 'body', 'leg'].forEach(function (partKey) {
            (currentPartData[partKey] || []).forEach(function (pi, idx) {
                if (!pi || !pi.url) return;
                if (standFrames.size === 0 || standFrames.has(idx)) {
                    standUrls.add(pi.url);
                } else {
                    otherUrls.add(pi.url);
                }
            });
        });
        await Promise.all(Array.from(standUrls).map(loadImg));
        if (seq !== undefined && seq !== selectSeq) return;
        startPoseLoop('stand');
        if (otherUrls.size > 0) {
            Promise.all(Array.from(otherUrls).map(loadImg));
        }
    }

    const POSES = {
        stand:  [0, 1],
        run:    [2, 3, 4, 5, 6],
        jump:   [7, 8],
        attack: [13, 14, 15, 16],
        charge: [17, 18]
    };

    function startPoseLoop(poseKey) {
        const seq = POSES[poseKey] || POSES.stand;
        let idx = 0;
        if (autoTimer) clearInterval(autoTimer);
        renderPose(seq[0]);
        autoTimer = setInterval(function () {
            idx = (idx + 1) % seq.length;
            renderPose(seq[idx]);
        }, 200);
    }

    document.addEventListener('click', function (e) {
        const t = e.target instanceof Element ? e.target : null;
        if (!t) return;
        if (t.id === 'pose-flip') {
            currentDir = currentDir === 1 ? -1 : 1;
            t.classList.toggle('btn--primary', currentDir === -1);
            t.classList.toggle('btn--ghost', currentDir === 1);
            renderPose(currentCf);
            return;
        }
        const poseBtn = t.closest('.js-pose');
        if (poseBtn) {
            document.querySelectorAll('.js-pose').forEach(function (b) {
                b.classList.remove('btn--primary');
                b.classList.add('btn--ghost');
            });
            poseBtn.classList.remove('btn--ghost');
            poseBtn.classList.add('btn--primary');
            startPoseLoop(poseBtn.getAttribute('data-pose') || 'stand');
            return;
        }
    });

    const detailCache = new Map();
    (function preloadPageItems() {
        const pageItems = <?= json_encode($items ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const pageOptionsMap = <?= json_encode($itemOptionsMap ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        if (Array.isArray(pageItems)) {
            pageItems.forEach(function (it) {
                if (!it || it.id === undefined) return;
                const key = String(it.id);
                detailCache.set(key, {
                    item: it,
                    options: Array.isArray(pageOptionsMap[key]) ? pageOptionsMap[key] : []
                });
            });
        }
    })();
    const partCache = new Map();
    let selectSeq = 0;
    let selectAbort = null;

    async function selectItem(itemId, rowEl) {
        const seq = ++selectSeq;
        if (selectAbort) {
            selectAbort.abort();
        }
        selectAbort = new AbortController();
        const signal = selectAbort.signal;

        document.querySelectorAll('.items-row.is-selected').forEach(function (el) {
            el.classList.remove('is-selected');
        });
        if (rowEl) rowEl.classList.add('is-selected');

        panelEmpty.hidden = true;
        panelBody.hidden = false;
        currentItemId = Number(itemId);
        if (optStatusEl) optStatusEl.textContent = '';
        document.getElementById('detail-title').textContent = '#' + itemId + ' — Đang tải...';
        document.getElementById('detail-desc').textContent = 'Đang tải...';

        const cacheKey = String(itemId);
        let data = detailCache.get(cacheKey);
        if (!data) {
            try {
                const res = await fetch(detailBase + itemId + '/json', {
                    headers: { 'Accept': 'application/json' },
                    signal: signal
                });
                if (seq !== selectSeq) return;
                if (!res.ok) return;
                data = await res.json();
                detailCache.set(cacheKey, data);
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                return;
            }
        }
        if (seq !== selectSeq) return;
        const it = data.item;
        if (!it) return;

        currentItemId = Number(it.id);
        document.getElementById('detail-title').textContent = '#' + it.id + ' — ' + it.name;
        document.getElementById('detail-full-edit').href = detailBase + it.id + '/edit' + editReturnQuery;
        document.getElementById('detail-desc').textContent = it.description || '(Không có mô tả)';
        document.getElementById('detail-icon').textContent = '#' + it.icon_id;
        document.getElementById('detail-part').textContent = it.part;
        document.getElementById('detail-head').textContent = it.head;
        document.getElementById('detail-body').textContent = it.body;
        document.getElementById('detail-leg').textContent = it.leg;
        document.getElementById('detail-up').textContent = Number(it.is_up_to_up) === 1 ? 'Có' : 'Không';

        renderOptions(data.options || []);
        drawParts(it, seq, signal);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function buildOptionSelectHtml(selectedId) {
        const src = document.getElementById('detail-opt-select');
        if (!src) return '';
        let html = '';
        for (let i = 0; i < src.options.length; i++) {
            const o = src.options[i];
            const sel = Number(o.value) === Number(selectedId) ? ' selected' : '';
            html += '<option value="' + escapeHtml(o.value) + '"' + sel + '>' + escapeHtml(o.text) + '</option>';
        }
        return html;
    }

    function renderOptions(options) {
        if (!optListEl) return;
        if (!options.length) {
            optListEl.innerHTML = '<div class="text-muted" style="font-size: 0.82rem;">Chưa có chỉ số mặc định nào.</div>';
            return;
        }
        optListEl.innerHTML = options.map(function (opt) {
            const rawName = opt.name || ('Option #' + opt.option_id);
            const label = rawName.replace('#', String(opt.param));
            return '<div data-opt-row="' + opt.id + '" style="display: flex; flex-direction: column; gap: 5px; padding: 6px 8px; border-radius: 8px; background: var(--bg); border: 1px solid var(--border); font-size: 0.82rem;">'
                + '<div style="display: flex; align-items: center; gap: 6px;">'
                + '<span class="tabular text-muted">#' + opt.option_id + '</span>'
                + '<span style="flex: 1; min-width: 0;">' + escapeHtml(label) + '</span>'
                + '</div>'
                + '<div style="display: flex; align-items: center; gap: 6px;">'
                + '<select class="form-input js-opt-id" style="flex: 1; min-width: 0; padding: 3px 6px; font-size: 0.78rem;">' + buildOptionSelectHtml(opt.option_id) + '</select>'
                + '<input type="number" class="form-input js-opt-param" value="' + opt.param + '" style="width: 68px; padding: 3px 6px; font-size: 0.78rem;">'
                + '<button type="button" class="btn btn--primary js-opt-save" data-opt-id="' + opt.id + '" style="padding: 3px 8px; font-size: 0.75rem;">Lưu</button>'
                + '<button type="button" class="btn btn--danger js-opt-del" data-opt-id="' + opt.id + '" style="padding: 3px 8px; font-size: 0.75rem;">Xóa</button>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    async function postOptionAction(urlPath, bodyObj) {
        if (optStatusEl) optStatusEl.textContent = 'Đang lưu...';
        const fd = new URLSearchParams();
        fd.set('_csrf', csrfToken);
        fd.set('_token', csrfToken);
        Object.keys(bodyObj || {}).forEach(function (k) { fd.set(k, String(bodyObj[k])); });

        const res = await fetch(urlPath, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-TOKEN': csrfToken
            },
            body: fd.toString()
        });
        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.ok) {
            if (optStatusEl) optStatusEl.textContent = (data && data.message) ? data.message : 'Lỗi thao tác.';
            return;
        }
        if (optStatusEl) optStatusEl.textContent = data.message || 'Đã lưu.';
        if (currentItemId !== null) {
            const cached = detailCache.get(String(currentItemId));
            if (cached) {
                cached.options = data.options || [];
            }
        }
        renderOptions(data.options || []);
    }

    if (addOptForm) {
        addOptForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (currentItemId === null || Number.isNaN(currentItemId)) return;
            const optId = document.getElementById('detail-opt-select').value;
            const param = document.getElementById('detail-opt-param').value;
            postOptionAction(detailBase + currentItemId + '/options', { option_id: optId, param: param });
        });
    }

    if (optListEl) {
        optListEl.addEventListener('click', function (e) {
            const t = e.target instanceof Element ? e.target : null;
            if (!t || currentItemId === null || Number.isNaN(currentItemId)) return;
            const saveBtn = t.closest('.js-opt-save');
            if (saveBtn) {
                const rowId = saveBtn.getAttribute('data-opt-id');
                const rowEl = saveBtn.closest('[data-opt-row]');
                const optIdVal = rowEl ? rowEl.querySelector('.js-opt-id').value : '0';
                const paramVal = rowEl ? rowEl.querySelector('.js-opt-param').value : '0';
                postOptionAction(detailBase + currentItemId + '/options/' + rowId + '/update', { option_id: optIdVal, param: paramVal });
                return;
            }
            const delBtn = t.closest('.js-opt-del');
            if (delBtn) {
                const rowId = delBtn.getAttribute('data-opt-id');
                postOptionAction(detailBase + currentItemId + '/options/' + rowId + '/delete', {});
            }
        });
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