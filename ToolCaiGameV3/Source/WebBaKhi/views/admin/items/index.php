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
                        <th>ID / Icon</th>
                        <th>Tên &amp; Mô tả</th>
                        <th>Loại</th>
                        <th>Level</th>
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
                            <td class="tabular">
                                <strong>#<?= $itemId ?></strong>
                                <div class="text-muted" style="font-size: 0.76rem;">Icon #<?= $iconId ?></div>
                            </td>
                            <td>
                                <strong><?= e((string) $it['name']) ?></strong>
                                <?php if (!empty($it['description'])): ?>
                                    <div class="text-muted" style="font-size: 0.78rem; max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e((string) $it['description']) ?>
                                    </div>
                                <?php endif; ?>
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
                            <td class="tabular">
                                <input class="form-input" type="number" name="level" min="0" required form="<?= e($formId) ?>" value="<?= (int) $it['level'] ?>" style="width: 60px; padding: 4px 6px; font-size: 0.8rem;">
                            </td>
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

            <div id="part-coord-editor" tabindex="0" style="width: 100%; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border); font-size: 0.78rem; outline: none;">
                <div style="display: flex; flex-wrap: wrap; gap: 4px; justify-content: center; margin-bottom: 6px;">
                    <button type="button" class="btn btn--ghost js-part-slot" data-slot="head" style="padding: 3px 7px; font-size: 0.74rem;">Đầu</button>
                    <button type="button" class="btn btn--ghost js-part-slot" data-slot="body" style="padding: 3px 7px; font-size: 0.74rem;">Thân</button>
                    <button type="button" class="btn btn--ghost js-part-slot" data-slot="leg" style="padding: 3px 7px; font-size: 0.74rem;">Chân</button>
                </div>
                <div id="part-coord-piece-label" class="text-muted tabular" style="text-align: center; margin-bottom: 6px;">—</div>
                <div style="display: flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap; margin-bottom: 6px;">
                    <label style="display: inline-flex; align-items: center; gap: 3px;">dx <input id="part-coord-dx" type="number" min="-128" max="127" class="form-input" style="width: 58px; padding: 2px 5px; font-size: 0.76rem;"></label>
                    <label style="display: inline-flex; align-items: center; gap: 3px;">dy <input id="part-coord-dy" type="number" min="-128" max="127" class="form-input" style="width: 58px; padding: 2px 5px; font-size: 0.76rem;"></label>
                    <div style="display: inline-flex; gap: 2px;">
                        <button type="button" class="btn btn--ghost js-nudge" data-dx="-1" data-dy="0" style="padding: 2px 6px; font-size: 0.74rem;">←</button>
                        <button type="button" class="btn btn--ghost js-nudge" data-dx="0" data-dy="-1" style="padding: 2px 6px; font-size: 0.74rem;">↑</button>
                        <button type="button" class="btn btn--ghost js-nudge" data-dx="0" data-dy="1" style="padding: 2px 6px; font-size: 0.74rem;">↓</button>
                        <button type="button" class="btn btn--ghost js-nudge" data-dx="1" data-dy="0" style="padding: 2px 6px; font-size: 0.74rem;">→</button>
                    </div>
                </div>
                <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-bottom: 6px;">
                    <label style="display: inline-flex; align-items: center; gap: 4px; cursor: pointer;"><input id="part-move-all" type="checkbox"> Dịch tất cả piece của bộ phận này</label>
                    <label style="display: inline-flex; align-items: center; gap: 4px; cursor: pointer;"><input id="part-grid-toggle" type="checkbox" checked> Lưới căn (cx/cy)</label>
                </div>
                <div style="display: flex; justify-content: center; gap: 6px;">
                    <button type="button" id="part-coord-reset" class="btn btn--ghost" style="padding: 3px 9px; font-size: 0.75rem;">Hoàn tác</button>
                    <button type="button" id="part-coord-save" class="btn btn--primary" style="padding: 3px 9px; font-size: 0.75rem;">Lưu tọa độ</button>
                </div>
                <div id="part-coord-status" class="text-muted" style="text-align: center; margin-top: 5px; min-height: 16px;"></div>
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
    const partBase = <?= json_encode(url('/admin/items/part-preview')) ?>;
    const csrfToken = <?= json_encode(\App\Core\Csrf::token()) ?>;
    const optListEl = document.getElementById('detail-options-list');
    const optStatusEl = document.getElementById('detail-opt-status');
    const addOptForm = document.getElementById('detail-add-option-form');
    let currentItemId = 0;

    const CHAR_INFO = [[[0,-13,34],[1,-8,10],[1,-9,16]],[[0,-13,35],[1,-8,10],[1,-9,17]],[[1,-10,33],[2,-10,11],[2,-8,16]],[[1,-10,32],[3,-12,10],[3,-11,15]],[[1,-10,34],[4,-8,11],[4,-7,17]],[[1,-10,34],[5,-12,11],[5,-9,17]],[[1,-10,33],[6,-10,10],[6,-8,16]],[[0,-9,36],[7,-5,17],[7,-11,25]],[[0,-7,35],[0,-18,22],[7,-10,25]],[[1,-11,35],[10,-3,25],[12,-10,26]],[[1,-11,37],[11,-3,25],[12,-11,27]],[[0,-14,34],[12,-8,21],[9,-7,31]],[[0,-12,35],[8,-5,14],[8,-15,29]],[[1,-9,34],[9,-12,9],[10,-7,19]],[[1,-13,34],[9,-12,9],[11,-10,19]],[[1,-8,32],[9,-12,9],[2,-6,15]],[[1,-8,32],[9,-12,9],[13,-12,16]],[[0,-10,31],[9,-12,9],[7,-13,20]],[[0,-11,32],[9,-12,9],[8,-15,26]],[[0,-9,33],[9,-12,9],[14,-8,18]],[[0,-11,33],[9,-12,9],[15,-6,19]],[[0,-16,31],[9,-12,9],[9,-8,28]],[[0,-14,34],[1,-8,10],[8,-16,28]],[[0,-8,36],[7,-5,17],[0,-5,25]],[[0,-9,31],[9,-12,9],[0,-6,20]],[[2,-9,36],[13,-5,17],[16,-11,25]],[[1,-9,34],[8,-5,13],[10,-7,19]],[[1,-13,34],[8,-5,13],[11,-10,19]],[[1,-8,32],[8,-5,13],[2,-6,15]],[[1,-8,32],[8,-5,13],[13,-12,16]],[[0,-9,33],[8,-5,13],[14,-8,18]],[[0,-11,33],[8,-5,13],[15,-6,19]],[[0,-16,32],[8,-5,13],[9,-8,29]]];
    let currentPartData = null;
    let originalPartData = null;
    let activeSlot = 'head';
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
        const cx = 130;
        const cy = 235;
        const k = 4;
        const gridToggle = document.getElementById('part-grid-toggle');
        if (!gridToggle || gridToggle.checked) {
            ctx.save();
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
            ctx.lineWidth = 1;
            ctx.setLineDash([4, 4]);
            ctx.beginPath();
            ctx.moveTo(0, cy + 0.5);
            ctx.lineTo(canvas.width, cy + 0.5);
            ctx.moveTo(cx + 0.5, 0);
            ctx.lineTo(cx + 0.5, canvas.height);
            ctx.stroke();
            ctx.restore();
        }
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
        // Char.paintCharBody: Head -> Leg -> Body
        drawPiece(headImg, headPi, info[0]);
        drawPiece(legImg, legPi, info[1]);
        drawPiece(bodyImg, bodyPi, info[2]);
        caption.textContent = 'Frame ' + currentCf + (currentDir === -1 ? ' (Lật)' : '');
        syncCoordInputs();
    }

    async function drawParts(item) {
        stopAuto();
        const type = Number(item.type);
        if (type !== 5 && type !== 6) {
            partWrap.hidden = true;
            currentPartData = null;
            return;
        }
        partWrap.hidden = false;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        caption.textContent = 'Đang tải part...';

        const qs = new URLSearchParams({
            type: String(type),
            gender: String(item.gender ?? 3),
            head: String(item.head ?? -1),
            body: String(item.body ?? -1),
            leg: String(item.leg ?? -1)
        });
        const res = await fetch(partBase + '?' + qs.toString(), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            caption.textContent = 'Không tải được dữ liệu part.';
            return;
        }
        currentPartData = await res.json();
        originalPartData = JSON.parse(JSON.stringify(currentPartData));
        initCoordEditor();
        const urls = new Set();
        ['head', 'body', 'leg'].forEach(function (partKey) {
            (currentPartData[partKey] || []).forEach(function (pi) {
                if (pi && pi.url) urls.add(pi.url);
            });
        });
        await Promise.all(Array.from(urls).map(loadImg));
        startPoseLoop('stand');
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

    const SLOT_INDEX = { head: 0, leg: 1, body: 2 };
    const SLOT_LABEL = { head: 'Đầu', body: 'Thân', leg: 'Chân' };
    const coordEditor = document.getElementById('part-coord-editor');
    const coordDxInput = document.getElementById('part-coord-dx');
    const coordDyInput = document.getElementById('part-coord-dy');
    const coordPieceLabel = document.getElementById('part-coord-piece-label');
    const coordStatus = document.getElementById('part-coord-status');
    const moveAllCheck = document.getElementById('part-move-all');
    const gridToggleEl = document.getElementById('part-grid-toggle');

    function clampByte(v) {
        return Math.max(-128, Math.min(127, Math.round(Number(v) || 0)));
    }

    function getActivePieceIndex() {
        if (!currentPartData || !currentPartData[activeSlot]) return 0;
        const info = CHAR_INFO[currentCf] || CHAR_INFO[0];
        const rawIdx = info[SLOT_INDEX[activeSlot]][0];
        return currentPartData[activeSlot][rawIdx] ? rawIdx : 0;
    }

    function syncCoordInputs() {
        if (!currentPartData || !coordDxInput || !coordDyInput) return;
        const list = currentPartData[activeSlot] || [];
        const pIdx = getActivePieceIndex();
        const pi = list[pIdx] || null;
        const partId = (currentPartData.part_ids && currentPartData.part_ids[activeSlot] !== undefined)
            ? currentPartData.part_ids[activeSlot] : -1;
        if (coordPieceLabel) {
            coordPieceLabel.textContent = 'Part #' + partId + ' · Piece #' + pIdx;
        }
        coordDxInput.value = pi ? String(pi.dx) : '0';
        coordDyInput.value = pi ? String(pi.dy) : '0';
        const isEditable = Boolean(currentPartData.editable && currentPartData.editable[activeSlot]);
        coordDxInput.disabled = !isEditable || !pi;
        coordDyInput.disabled = !isEditable || !pi;
    }

    function initCoordEditor() {
        if (!coordEditor || !currentPartData) return;
        if (coordStatus) coordStatus.textContent = '';
        const editable = currentPartData.editable || {};
        const partIds = currentPartData.part_ids || {};
        const order = ['head', 'body', 'leg'];
        if (!editable[activeSlot]) {
            const first = order.find(function (s) { return editable[s]; });
            activeSlot = first || 'head';
        }
        coordEditor.querySelectorAll('.js-part-slot').forEach(function (btn) {
            const slot = btn.getAttribute('data-slot');
            const pid = partIds[slot] !== undefined ? partIds[slot] : -1;
            const canEdit = Boolean(editable[slot]);
            btn.textContent = SLOT_LABEL[slot] + ' (#' + pid + ')';
            btn.disabled = !canEdit;
            btn.title = canEdit ? '' : 'Đang dùng part mặc định, không chỉnh trực tiếp tại đây';
            btn.classList.toggle('btn--primary', slot === activeSlot && canEdit);
            btn.classList.toggle('btn--ghost', !(slot === activeSlot && canEdit));
        });
        syncCoordInputs();
    }

    function applyDelta(ddx, ddy) {
        if (!currentPartData || !(currentPartData.editable && currentPartData.editable[activeSlot])) return;
        const list = currentPartData[activeSlot] || [];
        if (moveAllCheck && moveAllCheck.checked) {
            list.forEach(function (pi) {
                if (!pi) return;
                pi.dx = clampByte(Number(pi.dx || 0) + ddx);
                pi.dy = clampByte(Number(pi.dy || 0) + ddy);
            });
        } else {
            const pi = list[getActivePieceIndex()];
            if (!pi) return;
            pi.dx = clampByte(Number(pi.dx || 0) + ddx);
            pi.dy = clampByte(Number(pi.dy || 0) + ddy);
        }
        renderPose(currentCf);
    }

    if (gridToggleEl) {
        gridToggleEl.addEventListener('change', function () { renderPose(currentCf); });
    }

    if (coordEditor) {
        coordEditor.addEventListener('click', function (e) {
            const t = e.target instanceof Element ? e.target : null;
            if (!t) return;
            const slotBtn = t.closest('.js-part-slot');
            if (slotBtn && !slotBtn.disabled) {
                activeSlot = slotBtn.getAttribute('data-slot');
                initCoordEditor();
                return;
            }
            const nudgeBtn = t.closest('.js-nudge');
            if (nudgeBtn) {
                applyDelta(Number(nudgeBtn.getAttribute('data-dx') || 0), Number(nudgeBtn.getAttribute('data-dy') || 0));
            }
        });

        coordEditor.addEventListener('keydown', function (e) {
            if (e.target === coordDxInput || e.target === coordDyInput) return;
            const step = e.shiftKey ? 5 : 1;
            if (e.key === 'ArrowLeft') { e.preventDefault(); applyDelta(-step, 0); }
            else if (e.key === 'ArrowRight') { e.preventDefault(); applyDelta(step, 0); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); applyDelta(0, -step); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); applyDelta(0, step); }
        });

        [coordDxInput, coordDyInput].forEach(function (inp) {
            if (!inp) return;
            inp.addEventListener('change', function () {
                if (!currentPartData || !(currentPartData.editable && currentPartData.editable[activeSlot])) return;
                const pi = (currentPartData[activeSlot] || [])[getActivePieceIndex()];
                if (!pi) return;
                pi.dx = clampByte(coordDxInput.value);
                pi.dy = clampByte(coordDyInput.value);
                renderPose(currentCf);
            });
        });

        const resetBtn = document.getElementById('part-coord-reset');
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (!originalPartData) return;
                currentPartData = JSON.parse(JSON.stringify(originalPartData));
                initCoordEditor();
                renderPose(currentCf);
                if (coordStatus) coordStatus.textContent = 'Đã hoàn tác về bản gốc.';
            });
        }

        const saveBtn = document.getElementById('part-coord-save');
        if (saveBtn) {
            saveBtn.addEventListener('click', async function () {
                if (!currentPartData || !(currentPartData.editable && currentPartData.editable[activeSlot])) return;
                const partId = currentPartData.part_ids ? currentPartData.part_ids[activeSlot] : -1;
                if (partId < 0) return;
                const list = currentPartData[activeSlot] || [];
                const coords = [];
                list.forEach(function (pi, idx) {
                    if (pi) coords.push({ index: idx, dx: clampByte(pi.dx), dy: clampByte(pi.dy) });
                });
                if (coordStatus) coordStatus.textContent = 'Đang lưu...';
                const fd = new URLSearchParams();
                fd.set('_csrf', csrfToken);
                fd.set('coords', JSON.stringify(coords));
                const res = await fetch(detailBase + 'parts/' + partId + '/update', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                    body: fd.toString()
                });
                const data = await res.json().catch(function () { return null; });
                if (!res.ok || !data || !data.ok) {
                    if (coordStatus) coordStatus.textContent = (data && data.message) ? data.message : 'Lỗi lưu tọa độ.';
                    return;
                }
                originalPartData = JSON.parse(JSON.stringify(currentPartData));
                if (coordStatus) coordStatus.textContent = data.message || 'Đã lưu.';
            });
        }
    }

    (function bindCanvasDrag() {
        let dragging = false;
        let startX = 0;
        let startY = 0;
        let lastStepX = 0;
        let lastStepY = 0;
        canvas.style.cursor = 'grab';
        canvas.addEventListener('pointerdown', function (e) {
            if (!currentPartData || !(currentPartData.editable && currentPartData.editable[activeSlot])) return;
            dragging = true;
            startX = e.clientX;
            startY = e.clientY;
            lastStepX = 0;
            lastStepY = 0;
            canvas.style.cursor = 'grabbing';
            canvas.setPointerCapture(e.pointerId);
        });
        canvas.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            const rect = canvas.getBoundingClientRect();
            const scaleX = rect.width ? (canvas.width / rect.width) : 1;
            const scaleY = rect.height ? (canvas.height / rect.height) : 1;
            const stepX = Math.round(((e.clientX - startX) * scaleX) / 4);
            const stepY = Math.round(((e.clientY - startY) * scaleY) / 4);
            const ddx = (stepX - lastStepX) * (currentDir === -1 ? -1 : 1);
            const ddy = stepY - lastStepY;
            if (ddx !== 0 || ddy !== 0) {
                lastStepX = stepX;
                lastStepY = stepY;
                applyDelta(ddx, ddy);
            }
        });
        function endDrag() {
            if (!dragging) return;
            dragging = false;
            canvas.style.cursor = 'grab';
        }
        canvas.addEventListener('pointerup', endDrag);
        canvas.addEventListener('pointercancel', endDrag);
    })();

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
        currentItemId = Number(it.id);
        if (optStatusEl) optStatusEl.textContent = '';
        document.getElementById('detail-title').textContent = '#' + it.id + ' — ' + it.name;
        document.getElementById('detail-full-edit').href = detailBase + it.id + '/edit';
        document.getElementById('detail-desc').textContent = it.description || '(Không có mô tả)';
        document.getElementById('detail-icon').textContent = '#' + it.icon_id;
        document.getElementById('detail-part').textContent = it.part;
        document.getElementById('detail-head').textContent = it.head;
        document.getElementById('detail-body').textContent = it.body;
        document.getElementById('detail-leg').textContent = it.leg;
        document.getElementById('detail-up').textContent = Number(it.is_up_to_up) === 1 ? 'Có' : 'Không';

        renderOptions(data.options || []);
        drawParts(it);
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
        Object.keys(bodyObj || {}).forEach(function (k) { fd.set(k, String(bodyObj[k])); });

        const res = await fetch(urlPath, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: fd.toString()
        });
        const data = await res.json().catch(function () { return null; });
        if (!res.ok || !data || !data.ok) {
            if (optStatusEl) optStatusEl.textContent = (data && data.message) ? data.message : 'Lỗi thao tác.';
            return;
        }
        if (optStatusEl) optStatusEl.textContent = data.message || 'Đã lưu.';
        renderOptions(data.options || []);
    }

    if (addOptForm) {
        addOptForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!currentItemId) return;
            const optId = document.getElementById('detail-opt-select').value;
            const param = document.getElementById('detail-opt-param').value;
            postOptionAction(detailBase + currentItemId + '/options', { option_id: optId, param: param });
        });
    }

    if (optListEl) {
        optListEl.addEventListener('click', function (e) {
            const t = e.target instanceof Element ? e.target : null;
            if (!t || !currentItemId) return;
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
