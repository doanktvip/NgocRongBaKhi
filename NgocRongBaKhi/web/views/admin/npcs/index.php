<?php
$partBase = url('/admin/items/part-preview');
$iconBase = url('/admin/items/icon/x2/');
$activeScope = (string) ($scope ?? 'active');
$activeRenderType = (string) ($renderType ?? 'all');
$counts = is_array($scopeCounts ?? null) ? $scopeCounts : ['active' => 0, 'event' => 0, 'personal' => 0, 'unused' => 0, 'all' => 0];
$scopeTabs = [
    'active'   => 'Đang dùng',
    'event'    => 'Sự kiện',
    'personal' => 'Cá nhân / Trứng',
    'unused'   => 'Chưa sử dụng',
    'all'      => 'Tất cả',
];

$baseArgs = array_filter([
    'q'           => $keyword !== '' ? $keyword : null,
    'scope'       => $activeScope !== 'active' ? $activeScope : null,
    'render_type' => $activeRenderType !== 'all' ? $activeRenderType : null,
    'per_page'    => ($perPage ?? 20) !== 20 ? (int) $perPage : null,
], static fn ($v) => $v !== null && $v !== '');

$buildUrl = static function (array $overrides = []) use ($baseArgs): string {
    $merged = array_filter(array_merge($baseArgs, $overrides), static fn ($v) => $v !== null && $v !== '');
    return url('/admin/npcs' . (!empty($merged) ? '?' . http_build_query($merged) : ''));
};

$currentListArgs = $paginator->page() > 1 ? array_merge($baseArgs, ['page' => $paginator->page()]) : $baseArgs;
$currentListUrl  = '/admin/npcs' . (!empty($currentListArgs) ? '?' . http_build_query($currentListArgs) : '');
$returnQuery     = $currentListUrl !== '/admin/npcs' ? '?return_url=' . rawurlencode($currentListUrl) : '';
?>
<div class="admin-card" style="margin-bottom:14px;">
    <div class="u-flex-wrap u-gap-sm u-mb-md">
        <?php foreach ($scopeTabs as $tabKey => $tabLabel): ?>
            <a class="btn btn--sm <?= $activeScope === $tabKey ? 'btn--primary' : 'btn--ghost' ?>"
               href="<?= e($buildUrl(['scope' => $tabKey === 'active' ? null : $tabKey, 'page' => null])) ?>">
                <?= e($tabLabel) ?> (<?= (int) ($counts[$tabKey] ?? 0) ?>)
            </a>
        <?php endforeach; ?>
    </div>
    <form method="GET" action="<?= url('/admin/npcs') ?>" class="u-flex-wrap u-gap-md u-items-end">
        <?php if ($activeScope !== 'active'): ?>
            <input type="hidden" name="scope" value="<?= e($activeScope) ?>">
        <?php endif; ?>
        <div style="flex:1;min-width:220px;">
            <label class="form-label" for="npc-q">Tìm theo ID / Tên NPC</label>
            <input id="npc-q" class="form-input" type="text" name="q" value="<?= e($keyword) ?>" placeholder="VD: 7, Bunma, Santa...">
        </div>
        <div style="min-width:170px;">
            <label class="form-label" for="npc-render-type">Kiểu hiển thị</label>
            <select id="npc-render-type" class="form-input" name="render_type">
                <option value="all" <?= $activeRenderType === 'all' ? 'selected' : '' ?>>Tất cả kiểu</option>
                <?php foreach ($renderTypes ?? [] as $rk => $rl): ?>
                    <option value="<?= e((string) $rk) ?>" <?= $activeRenderType === $rk ? 'selected' : '' ?>><?= e((string) $rl) ?></option>
                <?php endforeach; ?>
            </select>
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
        <a class="btn btn--primary u-ml-auto" href="<?= e(url('/admin/npcs/create' . $returnQuery)) ?>">+ Thêm NPC</a>
    </form>
</div>

<div class="admin-card" id="ns-npc-list-root" data-part-base="<?= e($partBase) ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
        <strong>Hiển thị <?= count($npcs) ?> / <?= (int) ($total ?? count($npcs)) ?> NPC (trang <?= (int) $paginator->page() ?>)</strong>
    </div>
    <div class="table-wrap">
        <table class="admin-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:68px;">Part</th>
                    <th style="width:56px;">ID</th>
                    <th>Tên NPC</th>
                    <th>Phân loại</th>
                    <th>Bản đồ</th>
                    <th class="u-text-center">Avatar</th>
                    <th class="u-text-center">Shop</th>
                    <th style="width:150px;text-align:right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($npcs)): ?>
                <tr><td colspan="8" style="text-align:center;padding:24px;opacity:.7;">Không có NPC phù hợp.</td></tr>
            <?php endif; ?>
            <?php foreach ($npcs as $n):
                $rType = (string) ($n['render_type'] ?? 'character');
                $sScope = (string) ($n['spawn_scope'] ?? 'global');
                $evCode = (string) ($n['event_code'] ?? '');
                $mapCount = (int) ($n['map_count'] ?? 0);
                $rawMaps = (string) ($n['map_names_raw'] ?? '');
                $mapItems = $rawMaps !== '' ? explode('||', $rawMaps) : [];
                $scopeBadgeClass = match ($sScope) {
                    'global'   => 'badge--green',
                    'event'    => 'badge--orange',
                    'personal' => '',
                    default    => 'badge--red',
                };
                $staticIconIds = [];
                if ($rType === 'static_icon' && !empty($n['icon_ids_json'])) {
                    $decodedIcons = json_decode((string) $n['icon_ids_json'], true);
                    if (is_array($decodedIcons)) {
                        foreach ($decodedIcons as $rawIconId) {
                            if (is_numeric($rawIconId) && (int) $rawIconId > 0) {
                                $staticIconIds[] = (int) $rawIconId;
                            }
                        }
                    }
                }
                $hasStaticIcon = $rType === 'static_icon' && !empty($staticIconIds);
            ?>
                <tr>
                    <td>
                        <?php if ($hasStaticIcon): ?>
                            <img src="<?= e($iconBase . $staticIconIds[0]) ?>"
                                 alt="<?= e((string) $n['name']) ?>"
                                 width="56"
                                 height="56"
                                 style="width:56px;height:56px;object-fit:contain;image-rendering:pixelated;background:rgba(255,255,255,.04);border-radius:8px;padding:4px;display:block;">
                        <?php else: ?>
                            <canvas class="ns-mini-canvas" width="56" height="56"
                                    data-gender="0"
                                    data-head="<?= (int) $n['head'] ?>"
                                    data-body="<?= (int) $n['body'] ?>"
                                    data-leg="<?= (int) $n['leg'] ?>"
                                    data-layer-mode="<?= (int) ($n['layer_mode'] ?? 1) ?>"
                                    style="background:rgba(255,255,255,.04);border-radius:8px;image-rendering:pixelated;"></canvas>
                        <?php endif; ?>
                    </td>
                    <td><code><?= (int) $n['id'] ?></code></td>
                    <td>
                        <strong><?= e((string) $n['name']) ?></strong>
                        <?php if ($hasStaticIcon): ?>
                            <div class="u-muted u-text-xs">
                                <?php if (count($staticIconIds) === 1): ?>
                                    <code>[<?= $staticIconIds[0] ?>]</code>
                                <?php else: ?>
                                    <code>#<?= $staticIconIds[0] ?> (+<?= count($staticIconIds) - 1 ?> ảnh)</code>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="u-muted u-text-xs"><code>[<?= (int) $n['head'] ?>, <?= (int) $n['body'] ?>, <?= (int) $n['leg'] ?>]</code></div>
                        <?php endif; ?>
                        <?php if (!empty($n['note'])): ?>
                            <div class="u-muted u-text-xs"><?= e((string) $n['note']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="u-flex-wrap u-gap-xs">
                            <span class="badge"><?= e((string) ($renderTypes[$rType] ?? $rType)) ?></span>
                            <span class="badge <?= e($scopeBadgeClass) ?>"><?= e((string) ($spawnScopes[$sScope] ?? $sScope)) ?></span>
                            <?php if ($evCode !== ''): ?>
                                <span class="badge badge--orange" title="Sự kiện"><?= e($evCode) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <?php if ($mapCount === 0): ?>
                            <span class="u-muted u-text-xs">Chưa đặt trên map</span>
                        <?php else: ?>
                            <div class="u-text-xs"><strong><?= $mapCount ?> map</strong></div>
                            <div class="u-flex-wrap u-gap-xs u-mt-xs">
                                <?php foreach (array_slice($mapItems, 0, 3) as $mp):
                                    $parts = explode(':', $mp, 2);
                                    $mId = (int) ($parts[0] ?? 0);
                                    $mName = (string) ($parts[1] ?? ('Map #' . $mId));
                                ?>
                                    <a class="badge" href="<?= e(url('/admin/maps/' . $mId . '/edit?tab=npcs')) ?>"><?= e($mName) ?></a>
                                <?php endforeach; ?>
                                <?php if (count($mapItems) > 3): ?>
                                    <span class="u-muted u-text-xs">+<?= count($mapItems) - 3 ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="u-text-center">
                        <?php if ((int) $n['avatar'] > 0): ?>
                            <?= \App\Services\InlineIconSheet::render((int) $n['avatar'], (string) $n['name'], 28) ?>
                            <div style="font-size:.75em;opacity:.7;">#<?= (int) $n['avatar'] ?></div>
                        <?php else: ?>
                            <span style="opacity:.4;">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="u-text-center">
                        <a class="badge" href="<?= e(url('/admin/shops?npc_id=' . (int) $n['id'])) ?>">
                            <?= (int) $n['shop_count'] ?> shop
                        </a>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn--primary btn--sm" href="<?= e(url('/admin/npcs/' . (int) $n['id'] . '/edit' . $returnQuery)) ?>">Sửa</a>
                        <form method="POST" action="<?= url('/admin/npcs/' . (int) $n['id'] . '/delete') ?>" class="u-inline"
                              data-ns-confirm="Xóa NPC #<?= (int) $n['id'] ?> (<?= e((string) $n['name']) ?>)?" data-ns-confirm-title="Xác nhận xóa NPC">
                            <?= \App\Core\Csrf::field() ?>
                            <input type="hidden" name="return_url" value="<?= e($currentListUrl) ?>">
                            <button class="btn btn--danger btn--sm" type="submit">Xóa</button>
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