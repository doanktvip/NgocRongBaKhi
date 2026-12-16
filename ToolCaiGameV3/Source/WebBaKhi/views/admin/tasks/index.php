<?php
$tasks    = $tasks ?? [];
$allMains = $allMains ?? [];
$npcNames = $npcNames ?? [];
$mapNames = $mapNames ?? [];
$nextId   = (int) ($nextId ?? 0);
$keyword  = (string) ($keyword ?? '');
$sort     = (string) ($sort ?? 'flow');

$mainNameMap = [];
foreach ($allMains as $m) {
    $mainNameMap[(int) $m['id']] = (string) $m['name'];
}

$formatNpc = static function (int $id) use ($npcNames): string {
    if ($id === -1) return 'Không yêu cầu (-1)';
    if ($id === -2) return 'NPC Nhà (-2)';
    return isset($npcNames[$id]) ? ($npcNames[$id] . " (#{$id})") : "NPC #{$id}";
};

$formatMap = static function (int $id) use ($mapNames): string {
    if ($id === -1) return 'Bất kỳ (-1)';
    if ($id === -2) return 'Map Nhà (-2)';
    return isset($mapNames[$id]) ? ($mapNames[$id] . " (#{$id})") : "Map #{$id}";
};
?>

<div class="card" style="margin-bottom: 18px;">
    <div class="task-toolbar" style="margin-bottom: 0;">
        <form method="GET" action="<?= e(url('/admin/tasks')) ?>" class="task-toolbar__search">
            <input class="form-input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo ID hoặc tên nhiệm vụ...">
            <select class="form-input" name="sort" onchange="this.form.submit()" style="width: auto; min-width: 185px;">
                <option value="flow" <?= $sort === 'flow' ? 'selected' : '' ?>>Sắp theo tiến trình (next)</option>
                <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Sắp theo ID tăng dần</option>
            </select>
            <button class="btn btn--primary" type="submit">Tìm</button>
            <?php if ($keyword !== '' || $sort !== 'flow'): ?>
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
            $subs     = $t['subs'] ?? [];
            $nextTask = $t['next_task_id'] !== null ? (int) $t['next_task_id'] : null;
            ?>
            <article class="task-card" id="task-<?= $mid ?>" data-task-id="<?= $mid ?>">
                <div class="task-card__head">
                    <div class="task-card__title-group">
                        <span class="task-id-pill">#<?= $mid ?></span>
                        <span class="task-main-name"><?= e((string) $t['name']) ?></span>
                        <?php if ($nextTask === -1): ?>
                            <span class="badge badge--gold" title="next_task_id = -1 (kết thúc chuỗi)">
                                Nhiệm vụ cuối (-1)
                            </span>
                        <?php elseif ($mid === 3 && $nextTask === null): ?>
                            <span class="task-next-badge" title="Rẽ nhánh theo hành tinh trong TaskService">
                                Theo hành tinh: #4 (TĐ) / #5 (NM) / #6 (XD)
                            </span>
                        <?php elseif ($nextTask !== null): ?>
                            <span class="task-next-badge" title="Kế tiếp theo next_task_id">
                                Kế tiếp &rarr; #<?= $nextTask ?><?= isset($mainNameMap[$nextTask]) ? ' (' . e($mainNameMap[$nextTask]) . ')' : '' ?>
                            </span>
                        <?php elseif (isset($mainNameMap[$mid + 1])): ?>
                            <span class="badge">Mặc định: #<?= $mid + 1 ?></span>
                        <?php else: ?>
                            <span class="badge">Nhiệm vụ cuối</span>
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
                                data-name="<?= e((string) $t['name']) ?>"
                                data-detail="<?= e((string) $t['detail']) ?>"
                                data-next="<?= $nextTask !== null ? $nextTask : '' ?>">Sửa</button>
                        <form method="POST"
                              action="<?= e(url("/admin/tasks/main/{$mid}/delete")) ?>"
                              data-confirm="Xóa nhiệm vụ #<?= $mid ?> (<?= e((string) $t['name']) ?>) và toàn bộ <?= count($subs) ?> bước con?"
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

                    <div class="task-subs-head">
                        <strong style="font-size: 0.9rem;">Danh sách bước nhiệm vụ nhỏ</strong>
                        <button type="button"
                                class="btn btn--primary task-btn-sm js-task-open-create-sub"
                                data-main-id="<?= $mid ?>"
                                data-next-step="<?= count($subs) ?>">+ Thêm bước</button>
                    </div>

                    <?php if (empty($subs)): ?>
                        <p class="text-muted" style="margin: 0; font-size: 0.85rem;">Chưa có bước nhiệm vụ nhỏ nào.</p>
                    <?php else: ?>
                        <div class="task-subs-list">
                            <?php foreach ($subs as $sIdx => $sub): ?>
                                <?php
                                $sid      = (int) $sub['id'];
                                $step     = (int) $sub['step'];
                                $maxCount = (int) $sub['max_count'];
                                $npcId    = (int) $sub['npc_id'];
                                $mapId    = (int) $sub['map'];
                                ?>
                                <div class="task-sub-row">
                                    <div class="task-sub-row__info">
                                        <div class="task-sub-row__top">
                                            <span class="task-step-badge">Bước <?= $step ?></span>
                                            <strong><?= e((string) $sub['name']) ?></strong>
                                            <span class="text-muted" style="font-size: 0.76rem;">(Sub ID #<?= $sid ?>)</span>
                                        </div>
                                        <div class="task-sub-row__meta">
                                            <span>Mục tiêu: <strong><?= $maxCount < 0 ? 'Tương tác (-1)' : number_format($maxCount) ?></strong></span>
                                            <span>&bull; NPC: <strong><?= e($formatNpc($npcId)) ?></strong></span>
                                            <span>&bull; Map: <strong><?= e($formatMap($mapId)) ?></strong></span>
                                            <?php if (trim((string) $sub['notify']) !== ''): ?>
                                                <span>&bull; Thông báo: <em><?= e((string) $sub['notify']) ?></em></span>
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
                                                data-max-count="<?= $maxCount ?>"
                                                data-npc-id="<?= $npcId ?>"
                                                data-map-id="<?= $mapId ?>"
                                                data-notify="<?= e((string) $sub['notify']) ?>">Sửa</button>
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
                    <label class="form-label" for="tm-next">Nhiệm vụ kế tiếp (chen luồng)</label>
                    <select id="tm-next" class="form-input" name="next_task_id">
                        <option value="">Mặc định (ID + 1)</option>
                        <option value="-1">Nhiệm vụ cuối (-1 — kết thúc chuỗi)</option>
                        <?php foreach ($allMains as $m): ?>
                            <option value="<?= (int) $m['id'] ?>">#<?= (int) $m['id'] ?> &mdash; <?= e((string) $m['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="tm-name">Tên nhiệm vụ</label>
                <input id="tm-name" class="form-input" type="text" name="name" maxlength="255" required placeholder="VD: Nhiệm vụ thử thách mới">
            </div>
            <div class="form-group">
                <label class="form-label" for="tm-detail">Mô tả chi tiết &amp; phần thưởng</label>
                <textarea id="tm-detail" class="form-input" name="detail" rows="4" maxlength="500" style="height: auto; padding: 10px;" placeholder="Có thể xuống dòng, giữ nguyên %1, %2... nếu cần"></textarea>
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
                    <label class="form-label" for="ts-max">Số lượng mục tiêu (-1: tương tác)</label>
                    <input id="ts-max" class="form-input" type="number" name="max_count" min="-1" required value="1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-name">Nội dung bước nhiệm vụ</label>
                <input id="ts-name" class="form-input" type="text" name="name" maxlength="255" required placeholder="VD: Đánh bại 10 Mộc Nhân">
            </div>
            <div class="grid grid--2" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label" for="ts-npc">NPC tương tác (npc_id)</label>
                    <input id="ts-npc" class="form-input" type="number" name="npc_id" min="-128" list="npc-datalist" required value="-1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="ts-map">Map mục tiêu (map)</label>
                    <input id="ts-map" class="form-input" type="number" name="map" min="-128" list="map-datalist" required value="-1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="ts-notify">Thông báo khi xong bước (notify)</label>
                <input id="ts-notify" class="form-input" type="text" name="notify" maxlength="255" placeholder="Để trống nếu không cần">
            </div>
            <div class="task-modal__foot">
                <button type="button" class="btn btn--ghost" data-task-close>Hủy</button>
                <button type="submit" class="btn btn--primary">Lưu bước</button>
            </div>
        </form>
    </div>
</div>

<datalist id="npc-datalist">
    <option value="-1">Không yêu cầu (-1)</option>
    <option value="-2">NPC Nhà (-2)</option>
    <?php foreach ($npcNames as $nid => $nname): ?>
        <option value="<?= (int) $nid ?>"><?= e($nname) ?> (#<?= (int) $nid ?>)</option>
    <?php endforeach; ?>
</datalist>

<datalist id="map-datalist">
    <option value="-1">Bất kỳ (-1)</option>
    <option value="-2">Map Nhà (-2)</option>
    <?php foreach ($mapNames as $mpId => $mpName): ?>
        <option value="<?= (int) $mpId ?>"><?= e($mpName) ?> (#<?= (int) $mpId ?>)</option>
    <?php endforeach; ?>
</datalist>

<script type="application/json" id="admin-tasks-config"><?= json_encode([
    'createMainUrl' => url('/admin/tasks/main'),
    'mainBaseUrl'   => url('/admin/tasks/main/'),
    'subBaseUrl'    => url('/admin/tasks/subs/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
