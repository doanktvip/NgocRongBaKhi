<?php
$tasks          = $tasks ?? [];
$nextId         = (int) ($nextId ?? 0);
$rewardTypes    = $rewardTypes ?? ['POWER', 'POTENTIAL', 'GOLD', 'GEM', 'RUBY'];
$objectiveTypes = $objectiveTypes ?? [];
$planetTerms    = $planetTerms ?? [];
$keyword        = (string) ($keyword ?? '');
$status         = (string) ($status ?? 'all');

$rewardLabels = [
    'POWER'     => 'Sức mạnh',
    'POTENTIAL' => 'Tiềm năng',
    'GOLD'      => 'Vàng',
    'GEM'       => 'Ngọc xanh (GEM)',
    'RUBY'      => 'Hồng ngọc (RUBY)',
];

$rewardShort = [
    'POWER'     => 'SM',
    'POTENTIAL' => 'TN',
    'GOLD'      => 'Vàng',
    'GEM'       => 'GEM',
    'RUBY'      => 'RUBY',
];
?>

<div class="card" style="margin-bottom: 18px;">
    <div class="task-toolbar" style="margin-bottom: 0;">
        <form method="GET" action="<?= e(url('/admin/tasks')) ?>" class="task-toolbar__search">
            <input class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo ID, mã code hoặc tên nhiệm vụ...">
            <select class="form-input" name="status" onchange="this.form.submit()" style="width: auto; min-width: 165px;">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang bật</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Đang tắt</option>
            </select>
            <button class="btn btn--primary" type="submit">Tìm</button>
            <?php if ($keyword !== '' || $status !== 'all'): ?>
                <a class="btn btn--ghost" href="<?= e(url('/admin/tasks')) ?>">Đặt lại</a>
            <?php endif; ?>
        </form>
        <button type="button" class="btn btn--primary js-task-open-create-main" data-next-id="<?= $nextId ?>">+ Thêm nhiệm vụ lớn</button>
    </div>
</div>

<?php if (empty($tasks)): ?>
    <div class="card">
        <p class="text-muted" style="margin: 0;">Không có nhiệm vụ nào phù hợp.</p>
    </div>
<?php else: ?>
    <div class="task-list">
        <?php foreach ($tasks as $t): ?>
            <?php
            $mid      = (int) $t['id'];
            $code     = (string) ($t['code'] ?? '');
            $isActive = (int) ($t['is_active'] ?? 1) === 1;
            $subs     = $t['subs'] ?? [];
            $rewards  = $t['rewards'] ?? [];
            ?>
            <article class="task-card" id="task-<?= $mid ?>" data-task-id="<?= $mid ?>">
                <div class="task-card__head">
                    <div class="task-card__title-group">
                        <span class="task-id-pill">#<?= $mid ?></span>
                        <span class="task-main-name"><?= e((string) $t['name']) ?></span>
                        <span class="badge" title="Mã code nhiệm vụ" style="font-family: monospace;"><?= e($code) ?></span>
                        <?php if ($isActive): ?>
                            <span class="badge badge--success" title="is_active = 1">Bật</span>
                        <?php else: ?>
                            <span class="badge badge--danger" title="is_active = 0">Tắt</span>
                        <?php endif; ?>
                        <span class="badge badge--gold"><?= count($subs) ?> bước</span>
                    </div>

                    <div class="task-card__actions">
                        <button type="button" class="btn btn--ghost task-btn-sm js-task-toggle">
                            Xem các bước (<?= count($subs) ?>) ▾
                        </button>
                        <button type="button"
                                class="btn btn--ghost task-btn-sm js-task-open-edit-main"
                                data-id="<?= $mid ?>"
                                data-code="<?= e($code) ?>"
                                data-name="<?= e((string) $t['name']) ?>"
                                data-detail="<?= e((string) $t['detail']) ?>"
                                data-active="<?= $isActive ? '1' : '0' ?>"
                                <?php foreach ($rewardTypes as $rType): ?>
                                    data-reward-<?= e($rType) ?>="<?= (int) ($rewards[$rType] ?? 0) ?>"
                                <?php endforeach; ?>>Sửa</button>
                        <form method="POST"
                              action="<?= e(url("/admin/tasks/main/{$mid}/delete")) ?>"
                              data-confirm="Xóa nhiệm vụ #<?= $mid ?> (<?= e($code) ?>) cùng <?= count($subs) ?> bước con và phần thưởng?"
                              style="margin: 0;">
                            <?= \App\Core\Csrf::field() ?>
                            <button type="submit" class="btn btn--danger task-btn-sm">Xóa</button>
                        </form>
                    </div>
                </div>

                <div class="task-card__body js-task-body" hidden>
                    <?php if (trim((string) $t['detail']) !== ''): ?>
                        <div class="task-detail-box"><?= e((string) $t['detail']) ?></div>
                    <?php endif; ?>

                    <div class="task-rewards-bar" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
                        <?php foreach ($rewardTypes as $rType): ?>
                            <?php $amt = (int) ($rewards[$rType] ?? 0); ?>
                            <span class="badge <?= $rType === 'GEM' ? 'badge--info' : ($rType === 'RUBY' ? 'badge--gold' : '') ?>" title="<?= e($rewardLabels[$rType] ?? $rType) ?>">
                                <?= e($rewardShort[$rType] ?? $rType) ?>: <strong><?= number_format($amt) ?></strong>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <div class="task-subs-head">
                        <strong style="font-size: 0.9rem;">Danh sách bước nhiệm vụ nhỏ</strong>
                        <button type="button"
                                class="btn btn--primary task-btn-sm js-task-open-create-sub"
                                data-main-id="<?= $mid ?>"
                                data-next-step="<?= empty($subs) ? 0 : ((int) end($subs)['step'] + 1) ?>">+ Thêm bước</button>
                    </div>

                    <?php if (empty($subs)): ?>
                        <p class="text-muted" style="margin: 0; font-size: 0.85rem;">Chưa có bước nhiệm vụ nhỏ nào.</p>
                    <?php else: ?>
                        <div class="task-subs-list">
                            <?php foreach ($subs as $sIdx => $sub): ?>
                                <?php
                                $sid           = (int) $sub['id'];
                                $step          = (int) $sub['step'];
                                $objectiveType = (string) $sub['objective_type'];
                                $maxCount      = (int) $sub['max_count'];
                                $notify        = (string) ($sub['notify'] ?? '');
                                $byPlanet      = $sub['by_planet'] !== null ? (string) $sub['by_planet'] : '';
                                ?>
                                <div class="task-sub-row">
                                    <div class="task-sub-row__info">
                                        <div class="task-sub-row__top">
                                            <span class="task-step-badge">Bước <?= $step ?></span>
                                            <strong><?= e((string) $sub['name']) ?></strong>
                                            <span class="badge" style="font-family: monospace; font-size: 0.72rem;"><?= e($objectiveType) ?></span>
                                            <span class="text-muted" style="font-size: 0.76rem;">(Sub ID #<?= $sid ?>)</span>
                                        </div>
                                        <div class="task-sub-row__meta">
                                            <span>Mục tiêu: <strong><?= number_format($maxCount) ?></strong></span>
                                            <?php if ($byPlanet !== ''): ?>
                                                <span>&bull; Params: <code style="font-size: 0.78rem;"><?= e($byPlanet) ?></code></span>
                                            <?php endif; ?>
                                            <?php if (trim($notify) !== ''): ?>
                                                <span>&bull; Thông báo: <em><?= e($notify) ?></em></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="task-sub-row__actions">
                                        <form method="POST" action="<?= e(url("/admin/tasks/subs/{$sid}/move")) ?>" style="margin: 0;">
                                            <?= \App\Core\Csrf::field() ?>
                                            <input type="hidden" name="dir" value="up">
                                            <button type="submit" class="btn btn--ghost task-btn-sm" <?= $sIdx === 0 ? 'disabled' : '' ?> title="Đưa lên">▲</button>
                                        </form>
                                        <form method="POST" action="<?= e(url("/admin/tasks/subs/{$sid}/move")) ?>" style="margin: 0;">
                                            <?= \App\Core\Csrf::field() ?>
                                            <input type="hidden" name="dir" value="down">
                                            <button type="submit" class="btn btn--ghost task-btn-sm" <?= $sIdx === count($subs) - 1 ? 'disabled' : '' ?> title="Đưa xuống">▼</button>
                                        </form>
                                        <button type="button"
                                                class="btn btn--ghost task-btn-sm js-task-open-edit-sub"
                                                data-id="<?= $sid ?>"
                                                data-step="<?= $step ?>"
                                                data-name="<?= e((string) $sub['name']) ?>"
                                                data-objective-type="<?= e($objectiveType) ?>"
                                                data-max-count="<?= $maxCount ?>"
                                                data-notify="<?= e($notify) ?>"
                                                data-by-planet="<?= e($byPlanet) ?>">Sửa</button>
                                        <form method="POST"
                                              action="<?= e(url("/admin/tasks/subs/{$sid}/delete")) ?>"
                                              data-confirm="Xóa bước #<?= $step ?> (<?= e((string) $sub['name']) ?>)?"
                                              style="margin: 0;">
                                            <?= \App\Core\Csrf::field() ?>
                                            <button type="submit" class="btn btn--danger task-btn-sm">Xóa</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!empty($planetTerms)): ?>
    <details class="card" style="margin-top: 18px;">
        <summary style="cursor: pointer; font-weight: 600;">Từ khóa theo hành tinh (planet_terms: <?= count($planetTerms) ?> token)</summary>
        <div style="overflow-x: auto; margin-top: 12px;">
            <table class="table" style="width: 100%; font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th>Token</th>
                        <th>Trái Đất (0)</th>
                        <th>Namếc (1)</th>
                        <th>Xayda (2)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($planetTerms as $token => $vals): ?>
                        <tr>
                            <td><code>{<?= e($token) ?>}</code></td>
                            <td><?= e($vals[0] ?? '') ?></td>
                            <td><?= e($vals[1] ?? '') ?></td>
                            <td><?= e($vals[2] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
<?php endif; ?>

<!-- Modal Thêm / Sửa Nhiệm vụ lớn -->
<div class="task-modal" id="taskMainModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="task-modal__backdrop" data-task-close></div>
    <div class="task-modal__dialog">
        <div class="task-modal__head">
            <h3 class="task-modal__title" id="taskMainModalTitle">Thêm nhiệm vụ lớn</h3>
            <button type="button" class="task-modal__close" data-task-close aria-label="Đóng">&times;</button>
        </div>
        <form method="POST" id="taskMainForm" action="<?= e(url('/admin/tasks/main')) ?>" class="task-modal__body">
            <?= \App\Core\Csrf::field() ?>
            <div class="grid grid--2" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="tm-id">ID nhiệm vụ</label>
                    <input id="tm-id" class="form-input" type="number" name="id" min="0" required value="<?= $nextId ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="tm-active">Trạng thái</label>
                    <select id="tm-active" class="form-input" name="is_active">
                        <option value="1">Bật (1)</option>
                        <option value="0">Tắt (0)</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="tm-code">Mã code (unique)</label>
                <input id="tm-code" class="form-input" type="text" name="code" maxlength="64" required placeholder="VD: MAIN_45_NEW_QUEST" style="font-family: monospace;">
            </div>
            <div class="form-group">
                <label class="form-label" for="tm-name">Tên nhiệm vụ (hỗ trợ {token})</label>
                <input id="tm-name" class="form-input" type="text" name="name" maxlength="255" required placeholder="VD: Nhiệm vụ thử thách mới">
            </div>
            <div class="form-group">
                <label class="form-label" for="tm-detail">Mô tả chi tiết (không ghi cứng thưởng)</label>
                <textarea id="tm-detail" class="form-input" name="detail" rows="4" style="height: auto; padding: 10px;" placeholder="1–2 câu mô tả ngắn gọn, hỗ trợ {token} theo hành tinh"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Phần thưởng (task_reward_new)</label>
                <div class="grid grid--2" style="gap: 10px;">
                    <?php foreach ($rewardTypes as $rType): ?>
                        <div>
                            <label class="form-label" for="tm-reward-<?= e($rType) ?>" style="font-size: 0.78rem; margin-bottom: 4px;"><?= e($rewardLabels[$rType] ?? $rType) ?></label>
                            <input id="tm-reward-<?= e($rType) ?>"
                                   class="form-input"
                                   type="number"
                                   name="reward_<?= e($rType) ?>"
                                   min="0"
                                   required
                                   value="0">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="task-modal__foot">
                <button type="button" class="btn btn--ghost" data-task-close>Hủy</button>
                <button type="submit" class="btn btn--primary">Lưu nhiệm vụ</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm / Sửa Nhiệm vụ nhỏ -->
<div class="task-modal" id="taskSubModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="task-modal__backdrop" data-task-close></div>
    <div class="task-modal__dialog">
        <div class="task-modal__head">
            <h3 class="task-modal__title" id="taskSubModalTitle">Thêm bước nhiệm vụ</h3>
            <button type="button" class="task-modal__close" data-task-close aria-label="Đóng">&times;</button>
        </div>
        <form method="POST" id="taskSubForm" action="" class="task-modal__body">
            <?= \App\Core\Csrf::field() ?>
            <div class="grid grid--2" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="ts-step">Thứ tự bước (step)</label>
                    <input id="ts-step" class="form-input" type="number" name="step" min="0" required value="0">
                </div>
                <div class="form-group">
                    <label class="form-label" for="ts-max">Số lượng mục tiêu (max_count)</label>
                    <input id="ts-max" class="form-input" type="number" name="max_count" min="1" required value="1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-objective">Loại mục tiêu (objective_type)</label>
                <input id="ts-objective" class="form-input" type="text" name="objective_type" maxlength="32" list="objective-type-datalist" required placeholder="VD: KILL_MOB, TALK_NPC, KILL_BOSS..." style="font-family: monospace;">
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-name">Nội dung bước nhiệm vụ (hỗ trợ {token})</label>
                <input id="ts-name" class="form-input" type="text" name="name" maxlength="255" required placeholder="VD: Đánh bại 10 Mộc Nhân">
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-notify">Thông báo hướng dẫn (notify, tối đa 500 ký tự)</label>
                <input id="ts-notify" class="form-input" type="text" name="notify" maxlength="500" placeholder="Để trống nếu không cần">
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-by-planet">Tham số JSON (by_planet — để trống nếu NULL)</label>
                <textarea id="ts-by-planet" class="form-input" name="by_planet" rows="4" style="height: auto; padding: 10px; font-family: monospace; font-size: 0.82rem;" placeholder='VD: {"mob_id":1,"map_id":{"0":1,"1":8,"2":15},"clan_share":true}'></textarea>
            </div>
            <div class="task-modal__foot">
                <button type="button" class="btn btn--ghost" data-task-close>Hủy</button>
                <button type="submit" class="btn btn--primary">Lưu bước</button>
            </div>
        </form>
    </div>
</div>

<datalist id="objective-type-datalist">
    <?php foreach ($objectiveTypes as $objType): ?>
        <option value="<?= e($objType) ?>"></option>
    <?php endforeach; ?>
</datalist>

<script type="application/json" id="admin-tasks-config"><?= json_encode([
    'createMainUrl' => url('/admin/tasks/main'),
    'mainBaseUrl'   => url('/admin/tasks/main/'),
    'subBaseUrl'    => url('/admin/tasks/subs/'),
    'rewardTypes'   => array_values($rewardTypes),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
