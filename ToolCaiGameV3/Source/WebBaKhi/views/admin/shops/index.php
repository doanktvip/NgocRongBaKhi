<?php
$iconBase = url('/admin/items/icon/x2/');
$baseArgs = array_filter([
    'q'        => $keyword !== '' ? $keyword : null,
    'npc_id'   => $npcId !== null ? (int) $npcId : null,
    'status'   => $status !== 'all' ? $status : null,
    'per_page' => ($perPage ?? 20) !== 20 ? (int) $perPage : null,
], static fn($v) => $v !== null);
$buildUrl = static function (array $overrides = []) use ($baseArgs): string {
    $merged = array_filter(array_merge($baseArgs, $overrides), static fn($v) => $v !== null && $v !== '');
    return url('/admin/shops' . (!empty($merged) ? '?' . http_build_query($merged) : ''));
};
?>
<div class="admin-card" style="margin-bottom:16px;">
    <form method="GET" action="<?= url('/admin/shops') ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
        <div style="flex:1;min-width:190px;">
            <label class="form-label" for="s-q">Tìm theo ID / Tag / Tên NPC</label>
            <input id="s-q" class="form-input" type="text" name="q" value="<?= e($keyword) ?>" placeholder="VD: BUNMA, SANTA, 1...">
        </div>
        <div style="min-width:190px;">
            <label class="form-label" for="s-npc">NPC</label>
            <select id="s-npc" class="form-input" name="npc_id">
                <option value="">Tất cả NPC</option>
                <?php foreach ($npcs as $n): ?>
                    <option value="<?= (int) $n['id'] ?>" <?= $npcId === (int) $n['id'] ? 'selected' : '' ?>>#<?= (int) $n['id'] ?> — <?= e($n['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="min-width:130px;">
            <label class="form-label" for="s-status">Trạng thái</label>
            <select id="s-status" class="form-input" name="status">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang bật</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Đang tắt</option>
            </select>
        </div>
        <button class="btn btn--primary" type="submit">Lọc</button>
        <a class="btn btn--ghost" href="<?= url('/admin/shops') ?>">Reset</a>
        <a class="btn btn--ghost" href="<?= url('/admin/npcs') ?>">&larr; Quản lý NPC</a>
    </form>
</div>

<div class="admin-card" style="margin-bottom:16px;">
    <form method="POST" action="<?= url('/admin/shops') ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
        <?= \App\Core\Csrf::field() ?>
        <div style="width:90px;">
            <label class="form-label">Shop ID</label>
            <input class="form-input" type="number" name="id" min="1" value="<?= (int) $nextId ?>" required>
        </div>
        <div style="min-width:200px;">
            <label class="form-label">Gắn NPC</label>
            <select class="form-input" name="npc_id" required>
                <?php foreach ($npcs as $n): ?>
                    <option value="<?= (int) $n['id'] ?>" <?= $npcId === (int) $n['id'] ? 'selected' : '' ?>>#<?= (int) $n['id'] ?> — <?= e($n['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex:1;min-width:180px;">
            <label class="form-label">Tag name</label>
            <input class="form-input" type="text" name="tag_name" placeholder="VD: EVENT_TET" required>
        </div>
        <div style="width:110px;">
            <label class="form-label">type_shop</label>
            <input class="form-input" type="number" name="type_shop" value="3">
        </div>
        <button class="btn btn--primary" type="submit">+ Tạo Shop</button>
    </form>
</div>

<div class="admin-card">
    <div style="margin-bottom:10px;"><strong>Hiển thị <?= count($shops) ?> / <?= (int) $total ?> Shop</strong></div>
    <div style="overflow-x:auto;">
        <table class="admin-table" style="width:100%;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NPC</th>
                    <th>Tag name</th>
                    <th style="text-align:center;">type_shop</th>
                    <th style="text-align:center;">Tab / Món</th>
                    <th style="text-align:center;">Trạng thái</th>
                    <th style="text-align:right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($shops)): ?>
                <tr><td colspan="7" style="text-align:center;padding:22px;opacity:.7;">Chưa có shop phù hợp.</td></tr>
            <?php endif; ?>
            <?php foreach ($shops as $s):
                $active = (int) ($s['is_active'] ?? 1) === 1;
            ?>
                <tr>
                    <td><code>#<?= (int) $s['id'] ?></code></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if (!empty($s['npc_avatar'])): ?>
                                <img src="<?= e($iconBase . (int) $s['npc_avatar']) ?>" alt="" width="24" height="24" style="image-rendering:pixelated;">
                            <?php endif; ?>
                            <a href="<?= e(url('/admin/npcs/' . (int) $s['npc_id'] . '/edit')) ?>">#<?= (int) $s['npc_id'] ?> <?= e((string) ($s['npc_name'] ?? '')) ?></a>
                        </div>
                    </td>
                    <td><strong><?= e((string) $s['tag_name']) ?></strong></td>
                    <td style="text-align:center;"><?= (int) $s['type_shop'] ?></td>
                    <td style="text-align:center;"><?= (int) $s['tab_count'] ?> tab · <?= (int) $s['item_count'] ?> món</td>
                    <td style="text-align:center;">
                        <form method="POST" action="<?= url('/admin/shops/' . (int) $s['id'] . '/toggle') ?>" style="display:inline;">
                            <?= \App\Core\Csrf::field() ?>
                            <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                <?= $active ? 'Bật' : 'Tắt' ?>
                            </button>
                        </form>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn--primary" style="padding:4px 10px;font-size:.85em;" href="<?= e(url('/admin/shops/' . (int) $s['id'])) ?>">Mở sửa</a>
                        <form method="POST" action="<?= url('/admin/shops/' . (int) $s['id'] . '/delete') ?>" style="display:inline;"
                              data-ns-confirm="Xóa shop #<?= (int) $s['id'] ?> (<?= e((string) $s['tag_name']) ?>) và toàn bộ tab/món bên trong?" data-ns-confirm-title="Xác nhận xóa Shop">
                            <?= \App\Core\Csrf::field() ?>
                            <button class="btn btn--danger" style="padding:4px 10px;font-size:.85em;" type="submit">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px;"><?= $paginator->render($buildUrl()) ?></div>
</div>