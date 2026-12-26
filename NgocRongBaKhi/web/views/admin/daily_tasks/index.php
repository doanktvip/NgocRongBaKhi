<?php
/** @var string $activeTab */
/** @var array<int, array<string, mixed>> $sideTasks */
/** @var array<int, array<string, mixed>> $clanTasks */
/** @var array<int, array<string, mixed>> $rewards */
/** @var array<string, array<int, array<int, array<string, mixed>>>> $groupedRewards */
/** @var string $filterKind */
/** @var int $filterDiff */
/** @var array<string, string> $objectiveTypes */
/** @var array<string, string> $taskKinds */
/** @var array<int, string> $difficultyLevels */
/** @var array<string, string> $rewardTypes */

$rewardBadgeStyle = [
    'GOLD'         => 'background:rgba(245,158,11,.18);color:#fbbf24;border:1px solid rgba(245,158,11,.4);',
    'GEM'          => 'background:rgba(34,197,94,.16);color:#86efac;border:1px solid rgba(34,197,94,.4);',
    'RUBY'         => 'background:rgba(236,72,153,.18);color:#f9a8d4;border:1px solid rgba(236,72,153,.4);',
    'CAPSULE_BANG' => 'background:rgba(59,130,246,.18);color:#93c5fd;border:1px solid rgba(59,130,246,.45);',
    'CLAN_POINT'   => 'background:rgba(6,182,212,.18);color:#67e8f9;border:1px solid rgba(6,182,212,.45);',
    'ITEM'         => 'background:rgba(168,85,247,.18);color:#d8b4fe;border:1px solid rgba(168,85,247,.45);',
];

$renderTemplateSection = static function (
    string $kind,
    string $heading,
    string $subtitle,
    array $rows
) use ($objectiveTypes, $difficultyLevels): void {
    $createUrl = url("/admin/daily-tasks/templates/{$kind}");
    ?>
    <div class="card u-mb-md">
        <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-md">
            <div>
                <h2 class="card__title" style="margin: 0 0 2px;"><?= e($heading) ?> (<?= count($rows) ?>)</h2>
                <p class="u-muted u-text-sm" style="margin: 0;"><?= e($subtitle) ?></p>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 54px;">ID</th>
                        <th style="width: 150px;">Loại mục tiêu</th>
                        <th>Mô tả nhiệm vụ (chứa <code>%1</code>)</th>
                        <th>Dễ</th>
                        <th>Vừa</th>
                        <th>Khó</th>
                        <th>Siêu khó</th>
                        <th>Địa ngục</th>
                        <th class="u-text-center" style="width: 74px;">Bật</th>
                        <th class="u-text-right" style="width: 120px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="10" class="u-text-center u-muted" style="padding: 20px;">Chưa có mẫu nhiệm vụ nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $rid = (int) $r['id'];
                            $isActive = (int) ($r['is_active'] ?? 1) === 1;
                            $obj = (string) ($r['objective_type'] ?? '');
                            $payload = json_encode([
                                'id'             => $rid,
                                'kind'           => $kind,
                                'update_url'     => url("/admin/daily-tasks/templates/{$kind}/{$rid}/update"),
                                'objective_type' => $obj,
                                'name'           => (string) $r['name'],
                                'max_count_lv1'  => (string) $r['max_count_lv1'],
                                'max_count_lv2'  => (string) $r['max_count_lv2'],
                                'max_count_lv3'  => (string) $r['max_count_lv3'],
                                'max_count_lv4'  => (string) $r['max_count_lv4'],
                                'max_count_lv5'  => (string) $r['max_count_lv5'],
                                'is_active'      => $isActive ? 1 : 0,
                            ], JSON_UNESCAPED_UNICODE);
                            ?>
                            <tr>
                                <td class="tabular"><code>#<?= $rid ?></code></td>
                                <td><span class="badge"><?= e($objectiveTypes[$obj] ?? $obj) ?></span></td>
                                <td><strong><?= e((string) $r['name']) ?></strong></td>
                                <td class="tabular u-text-sm"><code><?= e((string) $r['max_count_lv1']) ?></code></td>
                                <td class="tabular u-text-sm"><code><?= e((string) $r['max_count_lv2']) ?></code></td>
                                <td class="tabular u-text-sm"><code><?= e((string) $r['max_count_lv3']) ?></code></td>
                                <td class="tabular u-text-sm"><code><?= e((string) $r['max_count_lv4']) ?></code></td>
                                <td class="tabular u-text-sm"><code><?= e((string) $r['max_count_lv5']) ?></code></td>
                                <td class="u-text-center">
                                    <form method="POST" action="<?= e(url("/admin/daily-tasks/templates/{$kind}/{$rid}/toggle")) ?>" class="u-inline">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button type="submit" class="badge <?= $isActive ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                            <?= $isActive ? 'Bật' : 'Tắt' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="u-text-right u-nowrap">
                                    <button type="button" class="btn btn--primary btn--xs js-dt-edit-tpl" data-tpl="<?= e((string) $payload) ?>">Sửa</button>
                                    <form
                                        method="POST"
                                        action="<?= e(url("/admin/daily-tasks/templates/{$kind}/{$rid}/delete")) ?>"
                                        class="u-inline"
                                        data-confirm-title="Xác nhận xóa nhiệm vụ"
                                        data-confirm="Xóa nhiệm vụ #<?= $rid ?> khỏi <?= e($kind === 'side' ? 'Bò Mộng' : 'Bang hội') ?>?"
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

    <div class="card">
        <form
            class="js-dt-tpl-form"
            data-kind="<?= e($kind) ?>"
            method="POST"
            action="<?= e($createUrl) ?>"
            data-create-url="<?= e($createUrl) ?>"
        >
            <?= \App\Core\Csrf::field() ?>
            <div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-md">
                <h3 class="card__title js-tpl-form-title" style="margin: 0;">+ Thêm mẫu nhiệm vụ <?= e($kind === 'side' ? 'Bò Mộng' : 'Bang hội') ?></h3>
                <button type="button" class="btn btn--ghost btn--sm js-tpl-cancel" hidden>Hủy sửa</button>
            </div>

            <div class="grid grid--3" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="dt-<?= e($kind) ?>-obj">Loại mục tiêu</label>
                    <select id="dt-<?= e($kind) ?>-obj" class="form-input" name="objective_type">
                        <?php foreach ($objectiveTypes as $ok => $ol): ?>
                            <option value="<?= e($ok) ?>"><?= e($ok) ?> — <?= e($ol) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-<?= e($kind) ?>-name">Mô tả (bắt buộc có <code>%1</code>)</label>
                    <input id="dt-<?= e($kind) ?>-name" class="form-input" type="text" name="name" maxlength="255" required placeholder="VD: Tiêu diệt %1 quái">
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-<?= e($kind) ?>-active">Trạng thái</label>
                    <select id="dt-<?= e($kind) ?>-active" class="form-input" name="is_active">
                        <option value="1">1 — Đang bật</option>
                        <option value="0">0 — Tạm tắt</option>
                    </select>
                </div>
            </div>

            <div class="grid grid--5" style="gap: 10px;">
                <?php for ($lv = 1; $lv <= 5; $lv++): ?>
                    <div class="form-group">
                        <label class="form-label" for="dt-<?= e($kind) ?>-lv<?= $lv ?>"><?= e($difficultyLevels[$lv]) ?> (Lv<?= $lv ?>)</label>
                        <input id="dt-<?= e($kind) ?>-lv<?= $lv ?>" class="form-input tabular" type="text" name="max_count_lv<?= $lv ?>" required placeholder="min-max">
                    </div>
                <?php endfor; ?>
            </div>

            <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mt-sm">
                <span class="form-error js-tpl-error" hidden></span>
                <button type="submit" class="btn btn--primary js-tpl-submit">+ Lưu nhiệm vụ</button>
            </div>
        </form>
    </div>
    <?php
};
?>

<div class="u-flex u-gap-xs u-flex-wrap u-mb-md" id="dt-tabs">
    <button type="button" class="btn <?= $activeTab === 'side' ? 'btn--primary' : 'btn--ghost' ?> btn--sm js-dt-tab" data-dt-tab="side">
        1. Nhiệm vụ Bò Mộng (<?= count($sideTasks) ?>)
    </button>
    <button type="button" class="btn <?= $activeTab === 'clan' ? 'btn--primary' : 'btn--ghost' ?> btn--sm js-dt-tab" data-dt-tab="clan">
        2. Nhiệm vụ Bang hội (<?= count($clanTasks) ?>)
    </button>
    <button type="button" class="btn <?= $activeTab === 'rewards' ? 'btn--primary' : 'btn--ghost' ?> btn--sm js-dt-tab" data-dt-tab="rewards">
        3. Phần thưởng theo độ khó (<?= count($rewards) ?>)
    </button>
</div>

<!-- TAB 1: SIDE TASK TEMPLATE -->
<div data-dt-pane="side" <?= $activeTab !== 'side' ? 'hidden' : '' ?>>
    <?php $renderTemplateSection(
        'side',
        'Nhiệm vụ Bò Mộng hằng ngày (side_task_template)',
        'Quản lý 5 khoảng mục tiêu (Dễ → Địa ngục) cho nhiệm vụ Bò Mộng.',
        $sideTasks
    ); ?>
</div>

<!-- TAB 2: CLAN TASK TEMPLATE -->
<div data-dt-pane="clan" <?= $activeTab !== 'clan' ? 'hidden' : '' ?>>
    <?php $renderTemplateSection(
        'clan',
        'Nhiệm vụ Bang hội hằng ngày (clan_task_template)',
        'Quản lý 5 khoảng mục tiêu (Dễ → Địa ngục) cho nhiệm vụ Bang hội.',
        $clanTasks
    ); ?>
</div>

<!-- TAB 3: DAILY TASK REWARDS -->
<div data-dt-pane="rewards" <?= $activeTab !== 'rewards' ? 'hidden' : '' ?>>
    <div class="card u-mb-md">
        <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
            <div>
                <h2 class="card__title" style="margin: 0 0 2px;">Phần thưởng theo độ khó (<code>daily_task_reward</code>)</h2>
                <p class="u-muted u-text-sm" style="margin: 0;">Phát thưởng ngẫu nhiên trong khoảng <code>min_amount..max_amount</code> theo tỉ lệ <code>rate (%)</code>.</p>
            </div>
            <form method="GET" action="<?= e(url('/admin/daily-tasks')) ?>" class="u-flex u-gap-xs u-items-center u-flex-wrap">
                <input type="hidden" name="tab" value="rewards">
                <select name="reward_kind" class="form-input" style="min-width: 170px;">
                    <option value="all" <?= $filterKind === 'all' ? 'selected' : '' ?>>Tất cả loại NV</option>
                    <?php foreach ($taskKinds as $tk => $tl): ?>
                        <option value="<?= e($tk) ?>" <?= $filterKind === $tk ? 'selected' : '' ?>><?= e($tk) ?> — <?= e($tl) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="reward_diff" class="form-input" style="min-width: 150px;">
                    <option value="all" <?= $filterDiff === 0 ? 'selected' : '' ?>>Tất cả độ khó</option>
                    <?php foreach ($difficultyLevels as $dk => $dl): ?>
                        <option value="<?= $dk ?>" <?= $filterDiff === $dk ? 'selected' : '' ?>>Lv<?= $dk ?> — <?= e($dl) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn--primary btn--sm">Lọc</button>
                <?php if ($filterKind !== 'all' || $filterDiff !== 0): ?>
                    <a href="<?= e(url('/admin/daily-tasks?tab=rewards')) ?>" class="btn btn--ghost btn--sm">Xóa lọc</a>
                <?php endif; ?>
            </form>
        </div>

        <?php
        $kindsToRender = $filterKind === 'all' ? ['SIDE', 'CLAN'] : [$filterKind];
        $hasAnyReward = false;
        ?>
        <?php foreach ($kindsToRender as $kCode): ?>
            <?php $byLevel = $groupedRewards[$kCode] ?? []; ?>
            <?php if (empty($byLevel)) { continue; } $hasAnyReward = true; ?>
            <h3 class="u-mb-xs u-mt-sm" style="font-size: 0.96rem;">
                <?= e($taskKinds[$kCode] ?? $kCode) ?> (<code><?= e($kCode) ?></code>)
            </h3>
            <div class="table-wrap u-mb-md">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 120px;">Độ khó</th>
                            <th style="width: 140px;">Loại thưởng</th>
                            <th>Vật phẩm</th>
                            <th>Khoảng random (Min – Max)</th>
                            <th style="width: 100px;">Tỉ lệ</th>
                            <th class="u-text-right" style="width: 120px;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byLevel as $lv => $lvRows): ?>
                            <?php foreach ($lvRows as $rw): ?>
                                <?php
                                $rwid = (int) $rw['id'];
                                $rType = (string) $rw['reward_type'];
                                $minA = (int) $rw['min_amount'];
                                $maxA = (int) $rw['max_amount'];
                                $rwPayload = json_encode([
                                    'id'               => $rwid,
                                    'update_url'       => url("/admin/daily-tasks/rewards/{$rwid}/update"),
                                    'task_kind'        => (string) $rw['task_kind'],
                                    'difficulty_level' => (int) $rw['difficulty_level'],
                                    'reward_type'      => $rType,
                                    'item_id'          => $rw['item_id'] === null ? '' : (int) $rw['item_id'],
                                    'item_name'        => (string) ($rw['item_name'] ?? ''),
                                    'min_amount'       => $minA,
                                    'max_amount'       => $maxA,
                                    'rate'             => (string) $rw['rate'],
                                ], JSON_UNESCAPED_UNICODE);
                                ?>
                                <tr>
                                    <td><span class="badge">Lv<?= $lv ?> · <?= e($difficultyLevels[$lv] ?? '') ?></span></td>
                                    <td>
                                        <span class="badge" style="<?= e($rewardBadgeStyle[$rType] ?? '') ?>">
                                            <?= e($rewardTypes[$rType] ?? $rType) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($rType === 'ITEM' && !empty($rw['item_id'])): ?>
                                            <div class="u-flex u-items-center u-gap-xs">
                                                <?php if (!empty($rw['item_icon_id'])): ?>
                                                    <?= \App\Services\InlineIconSheet::render((int) $rw['item_icon_id'], (string) ($rw['item_name'] ?? 'Item'), 24) ?>
                                                <?php endif; ?>
                                                <span><code>#<?= (int) $rw['item_id'] ?></code> <?= e((string) ($rw['item_name'] ?? 'Vật phẩm')) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="u-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tabular">
                                        <strong><?= $minA === $maxA ? number_format($minA) : (number_format($minA) . ' – ' . number_format($maxA)) ?></strong>
                                    </td>
                                    <td class="tabular"><strong><?= e((string) $rw['rate']) ?>%</strong></td>
                                    <td class="u-text-right u-nowrap">
                                        <button type="button" class="btn btn--primary btn--xs js-dt-edit-reward" data-reward="<?= e((string) $rwPayload) ?>">Sửa</button>
                                        <form
                                            method="POST"
                                            action="<?= e(url("/admin/daily-tasks/rewards/{$rwid}/delete")) ?>"
                                            class="u-inline"
                                            data-confirm-title="Xác nhận xóa phần thưởng"
                                            data-confirm="Xóa dòng phần thưởng #<?= $rwid ?>?"
                                            data-confirm-danger="1"
                                        >
                                            <?= \App\Core\Csrf::field() ?>
                                            <button type="submit" class="btn btn--danger btn--xs">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>

        <?php if (!$hasAnyReward): ?>
            <p class="u-muted u-text-center" style="padding: 16px 0;">Không có dòng phần thưởng nào khớp bộ lọc.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <form
            id="dt-reward-form"
            method="POST"
            action="<?= e(url('/admin/daily-tasks/rewards')) ?>"
            data-create-url="<?= e(url('/admin/daily-tasks/rewards')) ?>"
            data-search-url="<?= e(url('/admin/daily-tasks/items/search')) ?>"
        >
            <?= \App\Core\Csrf::field() ?>
            <div class="u-flex u-justify-between u-items-center u-gap-sm u-mb-md">
                <h3 id="dt-rw-title" class="card__title" style="margin: 0;">+ Thêm phần thưởng mới</h3>
                <button type="button" id="btn-dt-rw-cancel" class="btn btn--ghost btn--sm" hidden>Hủy sửa</button>
            </div>

            <div class="grid grid--3" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="dt-rw-kind">Loại nhiệm vụ</label>
                    <select id="dt-rw-kind" class="form-input" name="task_kind">
                        <?php foreach ($taskKinds as $tk => $tl): ?>
                            <option value="<?= e($tk) ?>"><?= e($tk) ?> — <?= e($tl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-rw-diff">Độ khó</label>
                    <select id="dt-rw-diff" class="form-input" name="difficulty_level">
                        <?php foreach ($difficultyLevels as $dk => $dl): ?>
                            <option value="<?= $dk ?>">Lv<?= $dk ?> — <?= e($dl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-rw-type">Loại phần thưởng</label>
                    <select id="dt-rw-type" class="form-input" name="reward_type">
                        <?php foreach ($rewardTypes as $rk => $rl): ?>
                            <option value="<?= e($rk) ?>"><?= e($rk) ?> — <?= e($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="dt-rw-item-wrap" class="grid grid--2" style="gap: 12px;" hidden>
                <div class="form-group" style="position: relative;">
                    <label class="form-label" for="dt-rw-item-search">Tìm vật phẩm</label>
                    <input id="dt-rw-item-search" class="form-input" type="text" autocomplete="off" placeholder="Gõ tên hoặc ID vật phẩm...">
                    <div
                        id="dt-rw-item-results"
                        hidden
                        style="position:absolute;z-index:30;left:0;right:0;top:calc(100% + 2px);max-height:220px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;box-shadow:0 12px 24px rgba(0,0,0,.45);"
                    ></div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-rw-item-id">Item ID</label>
                    <input id="dt-rw-item-id" class="form-input tabular" type="number" name="item_id" min="1" placeholder="VD: 457">
                </div>
            </div>

            <div class="grid grid--3" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="dt-rw-min">Số lượng Min</label>
                    <input id="dt-rw-min" class="form-input tabular" type="number" name="min_amount" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-rw-max">Số lượng Max</label>
                    <input id="dt-rw-max" class="form-input tabular" type="number" name="max_amount" min="1" value="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="dt-rw-rate">Tỉ lệ nhận (%)</label>
                    <input id="dt-rw-rate" class="form-input tabular" type="number" name="rate" step="0.01" min="0.01" max="100" value="100.00" required>
                </div>
            </div>

            <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mt-sm">
                <span id="dt-rw-error" class="form-error" hidden></span>
                <button type="submit" id="dt-rw-submit" class="btn btn--primary">+ Lưu phần thưởng</button>
            </div>
        </form>
    </div>
</div>
