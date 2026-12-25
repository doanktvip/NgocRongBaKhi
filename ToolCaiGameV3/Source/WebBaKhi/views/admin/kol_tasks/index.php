<?php
/** @var array<int, array<string, mixed>> $tasks */
/** @var array{id: int, name: string, maxCount: int, id_item: int}|null $badgeTask */
/** @var array<int, array{id: int, name: string, icon_id: int}> $itemsMap */
/** @var array<string, string> $objectiveTypes */
/** @var array<string, string> $rewardTokens */
/** @var array<int, array{normal: int, vip: int}> $monthlyBoxes */
/** @var int $currentMonth */
/** @var string $currentSeason */
/** @var int $nextSortOrder */

$normalTicket = $itemsMap[\App\Repositories\Admin\AdminKolTaskRepository::NORMAL_TICKET_ITEM_ID] ?? ['name' => 'Vé Nhiệm Vụ KOL', 'icon_id' => 0];
$vipTicket = $itemsMap[\App\Repositories\Admin\AdminKolTaskRepository::VIP_TICKET_ITEM_ID] ?? ['name' => 'Vé Nhiệm Vụ KOL Vip', 'icon_id' => 0];
$kolBadgeItem = $itemsMap[\App\Repositories\Admin\AdminKolTaskRepository::KOL_BADGE_ITEM_ID] ?? ['name' => 'KOL', 'icon_id' => 0];

$renderRewardChips = static function (array $rewards) use ($itemsMap, $rewardTokens, $monthlyBoxes, $currentMonth): string {
    if ($rewards === []) {
        return '<span class="u-muted">—</span>';
    }
    $html = '<div style="display:flex;flex-direction:column;gap:4px;">';
    foreach ($rewards as $rw) {
        $qty = (int) ($rw['qty'] ?? 1);
        if (!empty($rw['token'])) {
            $tok = (string) $rw['token'];
            $tokLabel = $rewardTokens[$tok] ?? $tok;
            $resolvedId = $tok === 'MONTHLY_BOX_VIP'
                ? (int) ($monthlyBoxes[$currentMonth]['vip'] ?? 0)
                : (int) ($monthlyBoxes[$currentMonth]['normal'] ?? 0);
            $meta = $itemsMap[$resolvedId] ?? ['name' => "Item #{$resolvedId}", 'icon_id' => 0];
            $iconHtml = (int) $meta['icon_id'] > 0
                ? \App\Services\InlineIconSheet::render((int) $meta['icon_id'], (string) $meta['name'], 22)
                : '';
            $html .= '<div class="u-flex u-items-center u-gap-xs u-text-sm">'
                . $iconHtml
                . '<span><span class="badge badge--orange">' . e($tokLabel) . '</span> '
                . '<strong class="tabular">&times;' . number_format($qty) . '</strong> '
                . '<span class="u-muted u-text-xs">(T' . $currentMonth . ': #' . $resolvedId . ' ' . e((string) $meta['name']) . ')</span></span>'
                . '</div>';
            continue;
        }
        $iid = (int) ($rw['item_id'] ?? 0);
        $meta = $itemsMap[$iid] ?? ['name' => "Item #{$iid}", 'icon_id' => 0];
        $iconHtml = (int) $meta['icon_id'] > 0
            ? \App\Services\InlineIconSheet::render((int) $meta['icon_id'], (string) $meta['name'], 22)
            : '';
        $html .= '<div class="u-flex u-items-center u-gap-xs u-text-sm">'
            . $iconHtml
            . '<span><code>#' . $iid . '</code> ' . e((string) $meta['name'])
            . ' <strong class="tabular">&times;' . number_format($qty) . '</strong></span>'
            . '</div>';
    }
    $html .= '</div>';
    return $html;
};
?>

<div class="grid grid--2 u-mb-md" style="gap: 14px; align-items: start;">
    <div class="card">
        <h2 class="card__title" style="margin: 0 0 8px;">Tổng quan mùa KOL hiện tại (<code><?= e($currentSeason) ?></code>)</h2>
        <p class="u-muted u-text-sm" style="margin: 0 0 12px;">
            Hệ thống Battle Pass theo tháng chạy song song 10 mốc (reset vào đầu mỗi tháng). Hai loại vé mở khóa theo tháng được bán tại <a href="<?= e(url('/admin/shops/9')) ?>">Shop Santa (Tab Hỗ trợ)</a>:
        </p>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <div class="u-flex u-items-center u-gap-sm" style="padding:8px 10px;border-radius:8px;background:rgba(255,255,255,.03);border:1px solid var(--border);">
                <?php if ((int) $normalTicket['icon_id'] > 0): ?>
                    <?= \App\Services\InlineIconSheet::render((int) $normalTicket['icon_id'], (string) $normalTicket['name'], 30) ?>
                <?php endif; ?>
                <div>
                    <div><code>#1835</code> <strong><?= e((string) $normalTicket['name']) ?></strong></div>
                    <div class="u-muted u-text-xs">Mở khóa nhận quà nhánh <strong>Thường</strong> trong tháng hiện tại.</div>
                </div>
            </div>
            <div class="u-flex u-items-center u-gap-sm" style="padding:8px 10px;border-radius:8px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.35);">
                <?php if ((int) $vipTicket['icon_id'] > 0): ?>
                    <?= \App\Services\InlineIconSheet::render((int) $vipTicket['icon_id'], (string) $vipTicket['name'], 30) ?>
                <?php endif; ?>
                <div>
                    <div><code>#1825</code> <strong><?= e((string) $vipTicket['name']) ?></strong></div>
                    <div class="u-muted u-text-xs">Mở khóa nhận quà nhánh <strong>VIP</strong> trong tháng hiện tại (kích hoạt muộn vẫn nhận bù được mốc đã xong).</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="u-flex u-items-center u-gap-sm u-mb-sm">
            <?php if ((int) $kolBadgeItem['icon_id'] > 0): ?>
                <?= \App\Services\InlineIconSheet::render((int) $kolBadgeItem['icon_id'], (string) $kolBadgeItem['name'], 32) ?>
            <?php endif; ?>
            <div>
                <h2 class="card__title" style="margin: 0;">Nhiệm vụ Danh hiệu KOL (<code>#1297</code>)</h2>
                <div class="u-muted u-text-xs">Cộng dồn xuyên các tháng — không reset khi sang tháng mới (<code>task_badges_template.id = 9</code>).</div>
            </div>
        </div>
        <?php if ($badgeTask === null): ?>
            <p class="u-muted u-text-sm">Chưa tìm thấy dòng <code>id = 9</code> trong <code>task_badges_template</code>.</p>
        <?php else: ?>
            <form method="POST" action="<?= e(url('/admin/kol-tasks/badge')) ?>" class="u-flex u-flex-wrap u-gap-sm u-items-end">
                <?= \App\Core\Csrf::field() ?>
                <div style="flex: 1; min-width: 200px;">
                    <label class="form-label" for="kol-badge-name">Nội dung yêu cầu</label>
                    <input id="kol-badge-name" class="form-input" type="text" name="badge_name" maxlength="255" required value="<?= e($badgeTask['name']) ?>">
                </div>
                <div style="width: 110px;">
                    <label class="form-label" for="kol-badge-max">Mục tiêu</label>
                    <input id="kol-badge-max" class="form-input tabular" type="number" name="badge_max_count" min="1" required value="<?= $badgeTask['maxCount'] ?>">
                </div>
                <button type="submit" class="btn btn--primary btn--sm">Lưu danh hiệu</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card u-mb-md">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-sm">
        <div>
            <h2 class="card__title" style="margin: 0 0 2px;">Danh sách mốc Nhiệm vụ KOL (<?= count($tasks) ?> mốc)</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">Chạy song song (<code>PARALLEL</code>). Thay đổi tự đánh dấu đồng bộ <code>tasks</code> cho nút Đồng bộ Game.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 54px;">TT</th>
                    <th>Nội dung nhiệm vụ</th>
                    <th>Mục tiêu / Điều kiện</th>
                    <th>Quà nhánh Thường (<code>#1835</code>)</th>
                    <th>Quà nhánh VIP (<code>#1825</code>)</th>
                    <th class="u-text-center" style="width: 80px;">Bật</th>
                    <th class="u-text-right" style="width: 120px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr>
                        <td colspan="7" class="u-text-center u-muted" style="padding: 20px;">Chưa có mốc nhiệm vụ KOL nào. Hãy chạy file migration <code>2026_12_25_kol_monthly_tasks_common.sql</code> hoặc thêm mới bên dưới.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tasks as $t): ?>
                        <?php
                        $tid = (int) $t['id'];
                        $isActive = (int) ($t['is_active'] ?? 1) === 1;
                        $objType = (string) ($t['objective_type'] ?? '');
                        $paramsRaw = (string) ($t['params_json'] ?? '{}');
                        $editPayload = json_encode([
                            'id'                  => $tid,
                            'update_url'          => url("/admin/kol-tasks/{$tid}/update"),
                            'sort_order'          => (int) ($t['sort_order'] ?? 0),
                            'info'                => (string) $t['info'],
                            'objective_type'      => $objType,
                            'params_json'         => $paramsRaw,
                            'max_count'           => (int) $t['max_count'],
                            'normal_rewards_json' => (string) ($t['normal_rewards_json'] ?? '[]'),
                            'vip_rewards_json'    => (string) ($t['vip_rewards_json'] ?? '[]'),
                            'is_active'           => $isActive ? 1 : 0,
                        ], JSON_UNESCAPED_UNICODE);
                        ?>
                        <tr>
                            <td class="tabular">
                                <strong>#<?= (int) ($t['sort_order'] ?? $tid) ?></strong>
                                <div class="u-muted u-text-xs">ID <?= $tid ?></div>
                            </td>
                            <td><strong><?= e((string) $t['info']) ?></strong></td>
                            <td class="u-text-sm">
                                <div>
                                    <span class="badge"><?= e($objectiveTypes[$objType] ?? $objType) ?></span>
                                    <strong class="tabular">&times;<?= number_format((int) $t['max_count']) ?></strong>
                                </div>
                                <?php if ($paramsRaw !== '' && $paramsRaw !== '{}'): ?>
                                    <div class="u-text-xs u-mt-xs"><code><?= e($paramsRaw) ?></code></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $renderRewardChips(is_array($t['normal_rewards'] ?? null) ? $t['normal_rewards'] : []) ?></td>
                            <td><?= $renderRewardChips(is_array($t['vip_rewards'] ?? null) ? $t['vip_rewards'] : []) ?></td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/kol-tasks/{$tid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $isActive ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                        <?= $isActive ? 'Bật' : 'Tắt' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <button type="button" class="btn btn--primary btn--xs js-edit-kol-task" data-task="<?= e((string) $editPayload) ?>">Sửa</button>
                                <form
                                    method="POST"
                                    action="<?= e(url("/admin/kol-tasks/{$tid}/delete")) ?>"
                                    class="u-inline"
                                    data-confirm-title="Xác nhận xóa mốc KOL"
                                    data-confirm="Xóa mốc nhiệm vụ KOL #<?= $tid ?>?"
                                    data-confirm-danger="1"
                                >
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--danger btn--xs">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card u-mb-md">
    <form
        id="kol-task-form"
        method="POST"
        action="<?= e(url('/admin/kol-tasks')) ?>"
        data-create-url="<?= e(url('/admin/kol-tasks')) ?>"
        data-search-url="<?= e(url('/admin/kol-tasks/items/search')) ?>"
    >
        <?= \App\Core\Csrf::field() ?>
        <div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-md">
            <h3 id="kt-form-title" class="card__title" style="margin: 0;">+ Thêm mốc Nhiệm vụ KOL mới</h3>
            <button type="button" id="btn-kt-cancel-edit" class="btn btn--ghost btn--sm" hidden>Hủy sửa</button>
        </div>

        <div class="grid grid--4" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="kt-sort">Thứ tự (<code>sort_order</code>)</label>
                <input id="kt-sort" class="form-input tabular" type="number" name="sort_order" min="0" max="255" value="<?= $nextSortOrder ?>" required>
            </div>
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label" for="kt-info">Mô tả nhiệm vụ</label>
                <input id="kt-info" class="form-input" type="text" name="info" maxlength="255" required placeholder="VD: Hoàn thành 30 nhiệm vụ hằng ngày (Khó trở lên)">
            </div>
            <div class="form-group">
                <label class="form-label" for="kt-max">Mục tiêu (<code>max_count</code>)</label>
                <input id="kt-max" class="form-input tabular" type="number" name="max_count" min="1" value="1" required>
            </div>
        </div>

        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="kt-objective">Loại sự kiện (<code>objective_type</code>)</label>
                <select id="kt-objective" class="form-input" name="objective_type">
                    <?php foreach ($objectiveTypes as $ok => $ol): ?>
                        <option value="<?= e($ok) ?>"><?= e($ok) ?> — <?= e($ol) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="kt-params">Tham số lọc (<code>params_json</code>)</label>
                <input id="kt-params" class="form-input" type="text" name="params_json" value="{}" placeholder='{"task_kind":"SIDE","min_level":3}'>
            </div>
            <div class="form-group">
                <label class="form-label" for="kt-active">Trạng thái</label>
                <select id="kt-active" class="form-input" name="is_active">
                    <option value="1">1 — Đang bật</option>
                    <option value="0">0 — Tạm tắt</option>
                </select>
            </div>
        </div>

        <div class="grid grid--2" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="kt-normal-rewards">Quà nhánh Thường (<code>normal_rewards_json</code>)</label>
                <textarea id="kt-normal-rewards" class="form-input" name="normal_rewards_json" rows="2" required placeholder='[{"item_id":385,"qty":5}]'></textarea>
            </div>
            <div class="form-group">
                <label class="form-label" for="kt-vip-rewards">Quà nhánh VIP (<code>vip_rewards_json</code>)</label>
                <textarea id="kt-vip-rewards" class="form-input" name="vip_rewards_json" rows="2" required placeholder='[{"item_id":385,"qty":20}]'></textarea>
            </div>
        </div>

        <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mt-xs">
            <div style="position: relative; min-width: 260px;">
                <input id="kt-item-search" class="form-input" type="text" autocomplete="off" placeholder="Tra nhanh Item ID / tên vật phẩm...">
                <div
                    id="kt-item-results"
                    hidden
                    style="position:absolute;z-index:30;left:0;right:0;top:calc(100% + 2px);max-height:200px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;box-shadow:0 12px 24px rgba(0,0,0,.45);"
                ></div>
            </div>
            <div class="u-flex u-items-center u-gap-sm">
                <span id="kt-form-error" class="form-error" hidden></span>
                <button type="submit" id="kt-form-submit" class="btn btn--primary">+ Lưu mốc nhiệm vụ KOL</button>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <h3 class="card__title" style="margin: 0 0 8px;">Bảng quy đổi 12 cặp Hộp quà tháng (<code>MONTHLY_BOX_NORMAL</code> / <code>MONTHLY_BOX_VIP</code>)</h3>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 90px;">Tháng</th>
                    <th>Hộp quà Thường (<code>MONTHLY_BOX_NORMAL</code>)</th>
                    <th>Hộp quà VIP (<code>MONTHLY_BOX_VIP</code>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($monthlyBoxes as $monthNum => $pair): ?>
                    <?php
                    $isCurr = $monthNum === $currentMonth;
                    $nMeta = $itemsMap[$pair['normal']] ?? ['name' => 'Item #' . $pair['normal'], 'icon_id' => 0];
                    $vMeta = $itemsMap[$pair['vip']] ?? ['name' => 'Item #' . $pair['vip'], 'icon_id' => 0];
                    ?>
                    <tr<?= $isCurr ? ' style="background:rgba(234,88,12,.12);"' : '' ?>>
                        <td class="tabular">
                            <strong>Tháng <?= $monthNum ?></strong>
                            <?php if ($isCurr): ?><span class="badge badge--orange" style="margin-left: 4px;">Hiện tại</span><?php endif; ?>
                        </td>
                        <td>
                            <div class="u-flex u-items-center u-gap-xs">
                                <?php if ((int) $nMeta['icon_id'] > 0): ?>
                                    <?= \App\Services\InlineIconSheet::render((int) $nMeta['icon_id'], (string) $nMeta['name'], 24) ?>
                                <?php endif; ?>
                                <span><code>#<?= $pair['normal'] ?></code> <?= e((string) $nMeta['name']) ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="u-flex u-items-center u-gap-xs">
                                <?php if ((int) $vMeta['icon_id'] > 0): ?>
                                    <?= \App\Services\InlineIconSheet::render((int) $vMeta['icon_id'], (string) $vMeta['name'], 24) ?>
                                <?php endif; ?>
                                <span><code>#<?= $pair['vip'] ?></code> <?= e((string) $vMeta['name']) ?></span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
