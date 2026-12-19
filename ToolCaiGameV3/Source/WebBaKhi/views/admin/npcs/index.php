<?php
$partBase = url('/admin/items/part-preview');
$iconBase = url('/admin/items/icon/x2/');
$baseArgs = array_filter([
    'q'        => $keyword !== '' ? $keyword : null,
    'per_page' => ($perPage ?? 20) !== 20 ? (int) $perPage : null,
], static fn($v) => $v !== null);

$buildUrl = static function (array $overrides = []) use ($baseArgs): string {
    $merged = array_filter(array_merge($baseArgs, $overrides), static fn($v) => $v !== null && $v !== '');
    return url('/admin/npcs' . (!empty($merged) ? '?' . http_build_query($merged) : ''));
};

$currentListArgs = $paginator->page() > 1 ? array_merge($baseArgs, ['page' => $paginator->page()]) : $baseArgs;
$currentListUrl  = '/admin/npcs' . (!empty($currentListArgs) ? '?' . http_build_query($currentListArgs) : '');
$returnQuery     = $currentListUrl !== '/admin/npcs' ? '?return_url=' . rawurlencode($currentListUrl) : '';
?>
<div class="admin-card" style="margin-bottom:16px;">
    <form method="GET" action="<?= url('/admin/npcs') ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
        <div style="flex:1;min-width:220px;">
            <label class="form-label" for="npc-q">Tìm theo ID / Tên NPC</label>
            <input id="npc-q" class="form-input" type="text" name="q" value="<?= e($keyword) ?>" placeholder="VD: 7, Bunma, Santa...">
        </div>
        <div style="min-width:110px;">
            <label class="form-label" for="npc-per-page">Mỗi trang</label>
            <select id="npc-per-page" class="form-input" name="per_page">
                <?php foreach ([15, 20, 30, 50] as $pp): ?>
                    <option value="<?= $pp ?>" <?= (int) ($perPage ?? 20) === $pp ? 'selected' : '' ?>><?= $pp ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn--primary" type="submit">Lọc</button>
        <a class="btn btn--ghost" href="<?= url('/admin/npcs') ?>">Reset</a>
        <a class="btn btn--ghost" href="<?= url('/admin/shops') ?>">Quản lý Shop &rarr;</a>
        <a class="btn btn--primary" href="<?= e(url('/admin/npcs/create' . $returnQuery)) ?>" style="margin-left:auto;">+ Thêm NPC</a>
    </form>
</div>

<div class="admin-card" id="ns-npc-list-root" data-part-base="<?= e($partBase) ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
        <strong>Hiển thị <?= count($npcs) ?> / <?= (int) ($total ?? count($npcs)) ?> NPC (trang <?= (int) $paginator->page() ?>)</strong>
    </div>
    <div style="overflow-x:auto;">
        <table class="admin-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:68px;">Part</th>
                    <th style="width:60px;">ID</th>
                    <th>Tên NPC</th>
                    <th>Part [head, body, leg]</th>
                    <th style="text-align:center;">Avatar</th>
                    <th style="text-align:center;">Shop</th>
                    <th style="width:150px;text-align:right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($npcs)): ?>
                <tr><td colspan="7" style="text-align:center;padding:24px;opacity:.7;">Không có NPC phù hợp.</td></tr>
            <?php endif; ?>
            <?php foreach ($npcs as $n): ?>
                <tr>
                    <td>
                        <canvas class="ns-mini-canvas" width="56" height="56"
                                data-gender="0"
                                data-head="<?= (int) $n['head'] ?>"
                                data-body="<?= (int) $n['body'] ?>"
                                data-leg="<?= (int) $n['leg'] ?>"
                                style="background:rgba(255,255,255,.04);border-radius:8px;image-rendering:pixelated;"></canvas>
                    </td>
                    <td><code><?= (int) $n['id'] ?></code></td>
                    <td><strong><?= e($n['name']) ?></strong></td>
                    <td style="font-size:.86em;"><code>[<?= (int) $n['head'] ?>, <?= (int) $n['body'] ?>, <?= (int) $n['leg'] ?>]</code></td>
                    <td style="text-align:center;">
                        <?php if ((int) $n['avatar'] > 0): ?>
                            <img src="<?= e($iconBase . (int) $n['avatar']) ?>" alt="" width="28" height="28" style="image-rendering:pixelated;">
                            <div style="font-size:.75em;opacity:.7;">#<?= (int) $n['avatar'] ?></div>
                        <?php else: ?>
                            <span style="opacity:.4;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;">
                        <a class="badge" href="<?= e(url('/admin/shops?npc_id=' . (int) $n['id'])) ?>">
                            <?= (int) $n['shop_count'] ?> shop
                        </a>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn--primary" style="padding:4px 10px;font-size:.85em;" href="<?= e(url('/admin/npcs/' . (int) $n['id'] . '/edit' . $returnQuery)) ?>">Sửa</a>
                        <form method="POST" action="<?= url('/admin/npcs/' . (int) $n['id'] . '/delete') ?>" style="display:inline;"
                              data-ns-confirm="Xóa NPC #<?= (int) $n['id'] ?> (<?= e($n['name']) ?>)?" data-ns-confirm-title="Xác nhận xóa NPC">
                            <?= \App\Core\Csrf::field() ?>
                            <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
                            <button class="btn btn--danger" style="padding:4px 10px;font-size:.85em;" type="submit">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px;">
        <?= $paginator->render($buildUrl()) ?>
    </div>
</div>