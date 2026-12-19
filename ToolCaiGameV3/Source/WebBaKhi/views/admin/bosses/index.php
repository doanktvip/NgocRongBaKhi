<?php
$partBase = url('/admin/items/part-preview');
?>
<div class="admin-card" style="margin-bottom:16px;">
    <form method="GET" action="<?= url('/admin/bosses') ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
        <div style="flex:1;min-width:200px;">
            <label class="form-label" for="boss-q">Tìm theo ID / Mã / Tên</label>
            <input id="boss-q" class="form-input" type="text" name="q" value="<?= e($keyword) ?>" placeholder="VD: -44, BLACK_GOKU, Đường Tăng...">
        </div>
        <div style="min-width:190px;">
            <label class="form-label" for="boss-group">Nhóm Boss</label>
            <select id="boss-group" class="form-input" name="group">
                <option value="all" <?= $group === 'all' ? 'selected' : '' ?>>Tất cả (21 nhóm)</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= e($g) ?>" <?= $group === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="min-width:140px;">
            <label class="form-label" for="boss-status">Trạng thái</label>
            <select id="boss-status" class="form-input" name="status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang bật</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Đang tắt</option>
            </select>
        </div>
        <button class="btn btn--primary" type="submit">Lọc</button>
        <a class="btn btn--ghost" href="<?= url('/admin/bosses') ?>">Reset</a>
        <a class="btn btn--primary" href="<?= url('/admin/bosses/create') ?>" style="margin-left:auto;">+ Thêm Boss</a>
    </form>
</div>

<div class="admin-card" id="boss-list-root" data-part-base="<?= e($partBase) ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <strong>Danh sách Boss (<?= count($bosses) ?>)</strong>
        <span style="opacity:.7;font-size:.9em;">Ảnh Part được vẽ trực tiếp từ <code>outfit_json</code> [head, body, leg]</span>
    </div>

    <div style="overflow-x:auto;">
        <table class="admin-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:68px;">Part</th>
                    <th style="width:70px;">ID</th>
                    <th>Tên / Mã Code</th>
                    <th>Nhóm</th>
                    <th>HP / Sát thương</th>
                    <th>Map</th>
                    <th style="text-align:center;">Drop</th>
                    <th style="text-align:center;">Trạng thái</th>
                    <th style="width:150px;text-align:right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($bosses)): ?>
                <tr><td colspan="9" style="text-align:center;padding:24px;opacity:.7;">Không có boss phù hợp bộ lọc.</td></tr>
            <?php endif; ?>
            <?php foreach ($bosses as $b):
                $outfit = json_decode((string) ($b['outfit_json'] ?? '[]'), true) ?: [-1, -1, -1];
                $maps   = json_decode((string) ($b['map_join_json'] ?? '[]'), true) ?: [];
                $head   = (int) ($outfit[0] ?? -1);
                $body   = (int) ($outfit[1] ?? -1);
                $leg    = (int) ($outfit[2] ?? -1);
                $active = (int) $b['is_active'] === 1;
            ?>
                <tr>
                    <td>
                        <canvas class="boss-mini-canvas" width="56" height="56"
                                data-gender="<?= (int) $b['gender'] ?>"
                                data-head="<?= $head ?>"
                                data-body="<?= $body ?>"
                                data-leg="<?= $leg ?>"
                                style="background:rgba(255,255,255,.04);border-radius:8px;image-rendering:pixelated;"></canvas>
                    </td>
                    <td><code><?= (int) $b['id'] ?></code></td>
                    <td>
                        <div style="font-weight:600;"><?= e($b['name']) ?></div>
                        <div style="font-size:.82em;opacity:.7;">
                            <code><?= e($b['code']) ?></code>
                            · Part: [<?= $head ?>, <?= $body ?>, <?= $leg ?>]
                        </div>
                    </td>
                    <td><span class="badge"><?= e($b['boss_group']) ?></span></td>
                    <td style="font-size:.9em;">
                        <div>HP: <strong><?= number_format((int) $b['hp']) ?></strong></div>
                        <div style="opacity:.8;">Dame: <?= number_format((int) $b['damage']) ?></div>
                    </td>
                    <td style="font-size:.85em;">
                        <?php if (empty($maps)): ?>
                            <span style="opacity:.5;">—</span>
                        <?php else: ?>
                            <?= e(implode(', ', array_slice($maps, 0, 5))) ?><?= count($maps) > 5 ? '…' : '' ?>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;">
                        <a class="badge" href="<?= url('/admin/bosses/' . (int) $b['id'] . '/edit?tab=drops') ?>" title="Mở tab Vật phẩm rớt">
                            <?= (int) $b['drop_count'] ?> dòng
                        </a>
                    </td>
                    <td style="text-align:center;">
                        <form method="POST" action="<?= url('/admin/bosses/' . (int) $b['id'] . '/toggle') ?>" style="display:inline;">
                            <?= \App\Core\Csrf::field() ?>
                            <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                <?= $active ? 'Bật' : 'Tắt' ?>
                            </button>
                        </form>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn--primary" style="padding:4px 10px;font-size:.85em;" href="<?= url('/admin/bosses/' . (int) $b['id'] . '/edit') ?>">Sửa</a>
                        <form method="POST" action="<?= url('/admin/bosses/' . (int) $b['id'] . '/delete') ?>" style="display:inline;" onsubmit="return confirm('Xóa boss #<?= (int) $b['id'] ?> (<?= e($b['name']) ?>)? Các dòng drop liên quan cũng sẽ bị xóa.');">
                            <?= \App\Core\Csrf::field() ?>
                            <button class="btn btn--danger" style="padding:4px 10px;font-size:.85em;" type="submit">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>