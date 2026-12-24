<?php
/** @var array<string, mixed> $box */
/** @var array<int, array<string, mixed>> $drops */
/** @var array<string, array<int, array<string, mixed>>> $groupedDrops */
/** @var array<int, array{group_code: string, gender: int, total_pct: float, row_count: int, status: string}> $rateSummary */
/** @var array<int, array{id: int, name: string, drop_count: int}> $configuredBoxes */
/** @var array<int, array{id: int, name: string}> $optionTemplates */
/** @var array<int, string> $rewardTypes */
/** @var array<int, string> $genders */

$boxId = (int) $box['id'];
$rewardBadgeStyle = [
    1 => 'background:rgba(245,158,11,.18);color:#fbbf24;border:1px solid rgba(245,158,11,.4);',
    2 => 'background:rgba(34,197,94,.16);color:#86efac;border:1px solid rgba(34,197,94,.4);',
    3 => 'background:rgba(236,72,153,.18);color:#f9a8d4;border:1px solid rgba(236,72,153,.4);',
];
?>

<div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-md">
    <a href="<?= e(url('/admin/box-drops')) ?>" class="btn btn--ghost btn--sm">&larr; Danh sách Hộp Quà</a>
    <span class="u-muted u-text-sm">Tổng số dòng: <strong class="tabular"><?= count($drops) ?></strong></span>
</div>

<div class="card u-mb-md">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md">
        <div class="u-flex u-items-center u-gap-sm">
            <?php if (!empty($box['icon_id'])): ?>
                <?= \App\Services\InlineIconSheet::render((int) $box['icon_id'], (string) $box['name'], 42) ?>
            <?php endif; ?>
            <div>
                <h2 class="card__title" style="margin: 0 0 2px;"><code>#<?= $boxId ?></code> <?= e((string) $box['name']) ?></h2>
                <?php if (!empty($box['description'])): ?>
                    <p class="u-muted u-text-sm" style="margin: 0;"><?= e((string) $box['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($configuredBoxes)): ?>
            <form
                method="POST"
                action="<?= e(url("/admin/box-drops/{$boxId}/clone")) ?>"
                class="u-flex u-items-center u-flex-wrap u-gap-xs"
                data-confirm-title="Sao chép cấu hình drop"
                data-confirm="Xác nhận sao chép toàn bộ dòng drop từ hộp quà nguồn sang hộp #<?= $boxId ?>?"
            >
                <?= \App\Core\Csrf::field() ?>
                <select name="source_box_id" class="form-input" required style="min-width: 240px;">
                    <option value="">-- Sao chép từ hộp khác --</option>
                    <?php foreach ($configuredBoxes as $cb): ?>
                        <option value="<?= (int) $cb['id'] ?>">#<?= (int) $cb['id'] ?> — <?= e((string) $cb['name']) ?> (<?= (int) $cb['drop_count'] ?> dòng)</option>
                    <?php endforeach; ?>
                </select>
                <label class="u-flex u-items-center u-gap-xs u-text-sm" style="cursor:pointer;">
                    <input type="checkbox" name="replace_existing" value="1">
                    <span>Ghi đè cũ</span>
                </label>
                <button type="submit" class="btn btn--ghost btn--sm">Sao chép</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!empty($rateSummary)): ?>
        <div class="u-mt-md" style="padding-top: 12px; border-top: 1px solid var(--border);">
            <div class="u-text-xs u-muted u-mb-xs">Tổng tỷ lệ các dòng đang bật theo từng nhóm (trừ <code>FREE</code>):</div>
            <div class="u-flex u-flex-wrap u-gap-xs">
                <?php foreach ($rateSummary as $rs): ?>
                    <?php
                    $gLabel = $genders[$rs['gender']] ?? ('Hành tinh ' . $rs['gender']);
                    $pctText = number_format($rs['total_pct'], 3);
                    if ($rs['status'] === 'ok') {
                        $pillClass = 'badge badge--green';
                        $pillStyle = '';
                        $hint = 'Chuẩn 100%';
                    } elseif ($rs['status'] === 'under') {
                        $pillClass = 'badge badge--orange';
                        $pillStyle = '';
                        $hint = 'Có tỉ lệ trượt';
                    } else {
                        $pillClass = 'badge';
                        $pillStyle = 'background:rgba(239,68,68,.2);color:#fca5a5;border:1px solid rgba(239,68,68,.5);';
                        $hint = 'Vượt quá 100%!';
                    }
                    ?>
                    <span class="<?= e($pillClass) ?> tabular" style="<?= e($pillStyle) ?>padding: 4px 10px;">
                        <?= e($rs['group_code']) ?> · <?= e($gLabel) ?>: <strong><?= e($pctText) ?>%</strong> (<?= e($hint) ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="card u-mb-md">
    <h3 class="card__title" style="margin: 0 0 6px;">Danh sách dòng phần thưởng</h3>
    <p class="u-muted u-text-sm" style="margin: 0 0 14px;">
        <code>FREE</code> = xét độc lập từng dòng · Cùng tên nhóm khác (<code>MAIN</code>, <code>BONUS</code>...) = bốc tối đa 1 dòng trong nhóm theo <code>rate_pct</code>.
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nhóm</th>
                    <th>Phần thưởng</th>
                    <th>Hành tinh</th>
                    <th>Số lượng</th>
                    <th>Tỷ lệ</th>
                    <th>Options</th>
                    <th class="u-text-center">TT</th>
                    <th class="u-text-center">Bật</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($groupedDrops)): ?>
                    <tr>
                        <td colspan="9" class="u-text-center u-muted" style="padding: 20px;">Hộp quà này chưa có dòng phần thưởng nào. Hãy thêm dòng bên dưới hoặc sao chép từ hộp khác.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($groupedDrops as $groupCode => $rows): ?>
                        <?php foreach ($rows as $d): ?>
                            <?php
                            $did = (int) $d['id'];
                            $rType = (int) $d['reward_type'];
                            $gVal = (int) $d['gender'];
                            $qMin = (int) $d['quantity_min'];
                            $qMax = (int) $d['quantity_max'];
                            $isActive = (int) $d['is_active'] === 1;
                            $isBroadcast = (int) $d['is_broadcast'] === 1;
                            $optRaw = (string) ($d['options_json'] ?? '');
                            $dropPayload = json_encode([
                                'id'           => $did,
                                'update_url'   => url("/admin/box-drops/drops/{$did}/update"),
                                'group_code'   => (string) $d['group_code'],
                                'reward_type'  => $rType,
                                'item_id'      => $d['item_id'] === null ? '' : (int) $d['item_id'],
                                'item_name'    => (string) ($d['item_name'] ?? ''),
                                'gender'       => $gVal,
                                'quantity_min' => $qMin,
                                'quantity_max' => $qMax,
                                'rate_pct'     => (string) $d['rate_pct'],
                                'options_json' => $optRaw,
                                'is_broadcast' => $isBroadcast ? 1 : 0,
                                'sort_order'   => (int) $d['sort_order'],
                                'note'         => (string) ($d['note'] ?? ''),
                                'is_active'    => $isActive ? 1 : 0,
                            ], JSON_UNESCAPED_UNICODE);
                            ?>
                            <tr>
                                <td><span class="badge"><?= e($groupCode) ?></span></td>
                                <td>
                                    <div class="u-flex u-items-center u-gap-xs">
                                        <?php if ($rType === 0): ?>
                                            <?php if (!empty($d['item_icon_id'])): ?>
                                                <?= \App\Services\InlineIconSheet::render((int) $d['item_icon_id'], (string) ($d['item_name'] ?? 'Item'), 28) ?>
                                            <?php endif; ?>
                                            <div>
                                                <div>
                                                    <strong>#<?= (int) $d['item_id'] ?></strong> <?= e((string) ($d['item_name'] ?? 'Vật phẩm')) ?>
                                                    <?php if ($isBroadcast): ?>
                                                        <span class="badge badge--orange" style="margin-left: 4px;">Toàn SV</span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($d['note'])): ?>
                                                    <div class="u-muted u-text-xs"><?= e((string) $d['note']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div>
                                                <div>
                                                    <span class="badge" style="<?= e($rewardBadgeStyle[$rType] ?? '') ?>"><?= e($rewardTypes[$rType] ?? ('Loại ' . $rType)) ?></span>
                                                    <?php if ($isBroadcast): ?>
                                                        <span class="badge badge--orange" style="margin-left: 4px;">Toàn SV</span>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($d['note'])): ?>
                                                    <div class="u-muted u-text-xs u-mt-xs"><?= e((string) $d['note']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="u-text-sm"><?= e($genders[$gVal] ?? ('Hành tinh ' . $gVal)) ?></td>
                                <td class="tabular u-text-sm">
                                    <?= $qMin === $qMax ? number_format($qMin) : (number_format($qMin) . '–' . number_format($qMax)) ?>
                                </td>
                                <td class="tabular"><strong><?= e((string) $d['rate_pct']) ?>%</strong></td>
                                <td class="u-text-xs">
                                    <?php if ($optRaw !== ''): ?>
                                        <code><?= e($optRaw) ?></code>
                                    <?php else: ?>
                                        <span class="u-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="u-text-center tabular u-text-sm"><?= (int) $d['sort_order'] ?></td>
                                <td class="u-text-center">
                                    <form method="POST" action="<?= e(url("/admin/box-drops/drops/{$did}/toggle")) ?>" class="u-inline">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button type="submit" class="badge <?= $isActive ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                            <?= $isActive ? 'Bật' : 'Tắt' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="u-text-right u-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn--primary btn--xs js-edit-box-drop"
                                        data-drop="<?= e((string) $dropPayload) ?>"
                                    >Sửa</button>
                                    <form
                                        method="POST"
                                        action="<?= e(url("/admin/box-drops/drops/{$did}/delete")) ?>"
                                        class="u-inline"
                                        data-confirm-title="Xác nhận xóa dòng drop"
                                        data-confirm="Xóa dòng drop #<?= $did ?> khỏi hộp quà #<?= $boxId ?>?"
                                        data-confirm-danger="1"
                                    >
                                        <?= \App\Core\Csrf::field() ?>
                                        <button type="submit" class="btn btn--danger btn--xs">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <form
        id="box-drop-form"
        method="POST"
        action="<?= e(url("/admin/box-drops/{$boxId}/drops")) ?>"
        data-create-url="<?= e(url("/admin/box-drops/{$boxId}/drops")) ?>"
        data-search-url="<?= e(url('/admin/box-drops/items/search')) ?>"
        data-base-options-url="<?= e(url('/admin/box-drops/items/base-options')) ?>"
    >
        <?= \App\Core\Csrf::field() ?>

        <div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-md">
            <h3 id="bd-form-title" class="card__title" style="margin: 0;">+ Thêm dòng phần thưởng mới</h3>
            <button type="button" id="btn-bd-cancel-edit" class="btn btn--ghost btn--sm" hidden>Hủy sửa</button>
        </div>

        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="bd-group">Nhóm (<code>group_code</code>)</label>
                <input id="bd-group" class="form-input" type="text" name="group_code" value="MAIN" maxlength="32" required placeholder="MAIN, FREE, BONUS...">
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-reward-type">Loại phần thưởng</label>
                <select id="bd-reward-type" class="form-input" name="reward_type">
                    <?php foreach ($rewardTypes as $rk => $rl): ?>
                        <option value="<?= $rk ?>"><?= $rk ?> — <?= e($rl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-gender">Hành tinh</label>
                <select id="bd-gender" class="form-input" name="gender">
                    <?php foreach ($genders as $gk => $gl): ?>
                        <option value="<?= $gk ?>"><?= e($gl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="bd-item-fields" class="grid grid--2" style="gap: 12px;">
            <div class="form-group" style="position: relative;">
                <label class="form-label" for="bd-item-search">Tìm vật phẩm</label>
                <input id="bd-item-search" class="form-input" type="text" autocomplete="off" placeholder="Gõ tên hoặc ID vật phẩm...">
                <div
                    id="bd-item-results"
                    hidden
                    style="position:absolute;z-index:30;left:0;right:0;top:calc(100% + 2px);max-height:220px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;box-shadow:0 12px 24px rgba(0,0,0,.45);"
                ></div>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-item-id">Item ID</label>
                <input id="bd-item-id" class="form-input tabular" type="number" name="item_id" min="1" required placeholder="VD: 457">
            </div>
        </div>

        <div class="grid grid--4" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="bd-qmin">Số lượng Min</label>
                <input id="bd-qmin" class="form-input tabular" type="number" name="quantity_min" min="1" value="1" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-qmax">Số lượng Max</label>
                <input id="bd-qmax" class="form-input tabular" type="number" name="quantity_max" min="1" value="1" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-rate">Tỷ lệ (%)</label>
                <input id="bd-rate" class="form-input tabular" type="number" name="rate_pct" step="0.001" min="0.001" max="100" value="100.000" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-sort">Thứ tự (<code>sort_order</code>)</label>
                <input id="bd-sort" class="form-input tabular" type="number" name="sort_order" min="0" max="65535" value="0" required>
            </div>
        </div>

        <div class="grid grid--3" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label" for="bd-broadcast">Thông báo toàn server</label>
                <select id="bd-broadcast" class="form-input" name="is_broadcast">
                    <option value="0">0 — Không</option>
                    <option value="1">1 — Có (Broadcast)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-active">Trạng thái</label>
                <select id="bd-active" class="form-input" name="is_active">
                    <option value="1">1 — Đang bật</option>
                    <option value="0">0 — Tạm tắt</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="bd-note">Ghi chú (tối đa 150 ký tự)</label>
                <input id="bd-note" class="form-input" type="text" name="note" maxlength="150" placeholder="VD: Quà hiếm sự kiện Tết">
            </div>
        </div>

        <div id="bd-options-section" class="u-mt-sm" style="padding-top: 12px; border-top: 1px solid var(--border);">
            <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-xs u-mb-xs">
                <label class="form-label" style="margin: 0;" for="bd-options-json">
                    Option gắn thêm (tùy chọn — <code>[[option_id, min, max]]</code> hoặc <code>[[option_id, min, max, rate_pct]]</code>)
                </label>
                <div class="u-flex u-items-center u-gap-xs u-flex-wrap">
                    <span id="bd-base-opts-status" class="u-muted u-text-xs"></span>
                    <button type="button" id="btn-bd-load-base-opts" class="btn btn--ghost btn--xs">Lấy option gốc</button>
                    <button type="button" id="btn-bd-add-opt" class="btn btn--ghost btn--xs">+ Thêm dòng option</button>
                </div>
            </div>
            <div id="bd-opt-rows" style="display:flex;flex-direction:column;gap:6px;margin-bottom:8px;"></div>
            <textarea
                id="bd-options-json"
                class="form-input"
                name="options_json"
                rows="2"
                placeholder='VD: [[50,5,15],[93,7,7,100]] (để trống nếu không gắn thêm option)'
            ></textarea>
            <div id="bd-options-error" class="form-error" hidden></div>
        </div>

        <div class="u-mt-md u-text-right">
            <button type="submit" id="bd-form-submit" class="btn btn--primary">+ Lưu dòng phần thưởng</button>
        </div>
    </form>
</div>

<script type="application/json" id="box-drop-config"><?= json_encode([
    'optionTemplates' => $optionTemplates,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
