<?php
$mapId = (int) $map['id'];
$formAction = $isCreate ? url('/admin/maps') : url('/admin/maps/' . $mapId . '/update');
$waypoints = json_decode((string) ($map['waypoints'] ?? '[]'), true);
$waypoints = is_array($waypoints) ? $waypoints : [];
$mobs = json_decode((string) ($map['mobs'] ?? '[]'), true);
$mobs = is_array($mobs) ? $mobs : [];
$npcs = json_decode((string) ($map['npcs'] ?? '[]'), true);
$npcs = is_array($npcs) ? $npcs : [];

$mobIdsInMap = [];
foreach ($mobs as $mb) {
    if (is_array($mb) && isset($mb[0])) {
        $mobIdsInMap[(int) $mb[0]] = true;
    }
}
$npcNames = [];
foreach ($npcList as $n) {
    $npcNames[(int) $n['id']] = (string) $n['name'];
}
$mobNames = [];
foreach ($mobTemplates as $mt) {
    $mobNames[(int) $mt['id']] = (string) $mt['name'];
}
$tabs = [
    'info' => 'Thông tin chung',
    'waypoints' => 'Cổng (' . count($waypoints) . ')',
    'mobs' => 'Quái (' . count($mobs) . ')',
    'npcs' => 'NPC (' . count($npcs) . ')',
];
if (!$isCreate) {
    $tabs['drops'] = 'Rớt đồ & Boss (' . count($drops) . ')';
}
$iconBase = url('/admin/items/icon/x2/');
?>
<div id="map-form-root"
     data-active-tab="<?= e($activeTab) ?>"
     data-item-search="<?= e(url('/admin/maps/items/search')) ?>"
     data-icon-base="<?= e($iconBase) ?>"
     data-maps='<?= e(json_encode($mapList, JSON_UNESCAPED_UNICODE)) ?>'
     data-mobs='<?= e(json_encode($mobTemplates, JSON_UNESCAPED_UNICODE)) ?>'
     data-npcs='<?= e(json_encode($npcList, JSON_UNESCAPED_UNICODE)) ?>'
     data-options='<?= e(json_encode($optionTemplates, JSON_UNESCAPED_UNICODE)) ?>'>

    <div class="u-flex-wrap u-gap-sm u-items-center u-mb-md">
        <a href="<?= url('/admin/maps') ?>" class="btn btn--ghost">&larr; Danh sách Map</a>
        <?php if (!$isCreate): ?>
            <div class="u-flex u-gap-sm u-ml-auto">
                <?php if ($prevMap): ?>
                    <a class="btn btn--ghost btn--sm js-map-nav" data-base="<?= e(url('/admin/maps/' . (int) $prevMap['id'] . '/edit')) ?>"
                       href="<?= e(url('/admin/maps/' . (int) $prevMap['id'] . '/edit?tab=' . urlencode($activeTab))) ?>">
                        &lsaquo; #<?= (int) $prevMap['id'] ?>
                    </a>
                <?php endif; ?>
                <?php if ($nextMap): ?>
                    <a class="btn btn--ghost btn--sm js-map-nav" data-base="<?= e(url('/admin/maps/' . (int) $nextMap['id'] . '/edit')) ?>"
                       href="<?= e(url('/admin/maps/' . (int) $nextMap['id'] . '/edit?tab=' . urlencode($activeTab))) ?>">
                        #<?= (int) $nextMap['id'] ?> &rsaquo;
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$isCreate): ?>
    <div class="card u-mb-md" id="map-canvas-card"
         data-tile-url="<?= e(url('/admin/maps/' . $mapId . '/tile-data')) ?>"
         data-save-tile-url="<?= e(url('/admin/maps/' . $mapId . '/tile-data')) ?>"
         data-tileset-base="<?= e(url('/admin/maps/tileset/')) ?>"
         data-csrf="<?= e(\App\Core\Csrf::token()) ?>"
         data-npc-avatars='<?= e(json_encode($npcAvatars ?? [], JSON_UNESCAPED_UNICODE)) ?>'>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
            <strong>Bản đồ 2D</strong>
            <span id="mc-status" class="u-muted u-text-xs">Đang tải tile_map_data...</span>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-left:auto;">
                <button type="button" class="btn btn--ghost btn--xs" id="mc-zoom-out" title="Thu nhỏ">-</button>
                <span id="mc-zoom" class="u-text-xs" style="min-width:40px;text-align:center;">100%</span>
                <button type="button" class="btn btn--ghost btn--xs" id="mc-zoom-in" title="Phóng to">+</button>
                <button type="button" class="btn btn--ghost btn--xs" id="mc-fit">Vừa khung</button>
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
            <button type="button" class="btn btn--primary btn--xs js-mc-tool" data-tool="select">Chọn/Kéo</button>
            <button type="button" class="btn btn--ghost btn--xs js-mc-tool" data-tool="paint">Tô gạch</button>
            <button type="button" class="btn btn--ghost btn--xs js-mc-tool" data-tool="erase">Xóa gạch</button>
            <label style="display:inline-flex;gap:4px;align-items:center;font-size:.78rem;" id="mc-tile-picker" hidden>
                Tile:
                <input type="number" id="mc-tile-id" class="form-input" min="1" max="255" value="1" style="width:62px;padding:2px 6px;font-size:.75rem;">
            </label>
            <button type="button" class="btn btn--primary btn--xs" id="mc-save-tiles" hidden>Lưu địa hình</button>
            <span id="mc-selected" class="u-text-xs" style="color:#38bdf8;margin-left:auto;"></span>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:8px;font-size:.78rem;">
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="tiles" checked> Địa hình</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="solidTop" checked> Mặt đất rắn</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="grid"> Lưới 24px</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="waypoints" checked> Cổng</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="mobs" checked> Quái</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" class="js-mc-layer" data-layer="npcs" checked> NPC</label>
            <span style="opacity:.35;">|</span>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" id="mc-drag-mode" checked> Kéo đối tượng</label>
            <label style="display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" id="mc-snap" checked> Snap 24px</label>
            <span id="mc-coords" class="u-muted" style="margin-left:auto;">x: 0, y: 0 (ô 0, 0)</span>
        </div>
        <div id="mc-palette" hidden style="display:none;flex-wrap:wrap;gap:6px;align-items:center;padding:8px;margin-bottom:8px;background:#0d1117;border:1px solid rgba(255,255,255,.12);border-radius:8px;max-height:140px;overflow:auto;"></div>
        <canvas id="map-preview-canvas" style="width:100%;height:380px;display:block;cursor:grab;border-radius:8px;"></canvas>
    </div>
    <?php endif; ?>

    <div class="u-flex-wrap u-gap-sm u-mb-md">
        <?php foreach ($tabs as $tKey => $tLabel): ?>
            <button type="button" class="btn <?= $activeTab === $tKey ? 'btn--primary' : 'btn--ghost' ?> js-map-tab" data-tab="<?= e($tKey) ?>">
                <?= e($tLabel) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <form method="POST" action="<?= e($formAction) ?>" id="map-main-form">
        <?= csrf_field() ?>
        <input type="hidden" name="active_tab" id="map-active-tab-input" value="<?= e($activeTab) ?>">

        <!-- TAB 1: THÔNG TIN CHUNG -->
        <div class="card js-map-pane" data-pane="info" <?= $activeTab === 'info' ? '' : 'hidden' ?>>
            <div class="u-flex-wrap u-gap-md">
                <div style="width:100px;">
                    <label class="form-label">Map ID</label>
                    <input type="number" name="id" class="form-input" value="<?= $mapId ?>" <?= $isCreate ? 'required min="0"' : 'readonly' ?>>
                </div>
                <div style="flex:1;min-width:220px;">
                    <label class="form-label">Tên map</label>
                    <input type="text" name="NAME" class="form-input" maxlength="55" value="<?= e((string) $map['NAME']) ?>" required>
                </div>
                <div style="width:100px;">
                    <label class="form-label">Số khu</label>
                    <input type="number" name="zones" class="form-input" min="1" max="100" value="<?= (int) $map['zones'] ?>" required>
                </div>
                <div style="width:110px;">
                    <label class="form-label">Max / khu</label>
                    <input type="number" name="max_player" class="form-input" min="1" max="100" value="<?= (int) $map['max_player'] ?>" required>
                </div>
            </div>
            <div class="u-flex-wrap u-gap-md u-mt-md">
                <div>
                    <label class="form-label">Loại map</label>
                    <select name="type" class="form-input">
                        <?php foreach ($mapTypes as $k => $lbl): ?>
                            <option value="<?= (int) $k ?>" <?= (int) $map['type'] === (int) $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Hành tinh</label>
                    <select name="planet_id" class="form-input">
                        <?php foreach ($planets as $k => $lbl): ?>
                            <option value="<?= (int) $k ?>" <?= (int) $map['planet_id'] === (int) $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Giới tính vào</label>
                    <select name="genderType" class="form-input">
                        <?php foreach ($genderTypes as $k => $lbl): ?>
                            <option value="<?= (int) $k ?>" <?= (int) $map['genderType'] === (int) $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="width:100px;">
                    <label class="form-label">bg_type</label>
                    <input type="number" name="bg_type" class="form-input" min="0" value="<?= (int) $map['bg_type'] ?>">
                </div>
                <div style="width:100px;">
                    <label class="form-label">tile_id</label>
                    <input type="number" name="tile_id" class="form-input" min="0" value="<?= (int) $map['tile_id'] ?>">
                </div>
                <div style="width:100px;">
                    <label class="form-label">bg_id</label>
                    <input type="number" name="bg_id" class="form-input" min="0" value="<?= (int) $map['bg_id'] ?>">
                </div>
            </div>
        </div>

        <!-- TAB 2: CỔNG DỊCH CHUYỂN -->
        <div class="card js-map-pane" data-pane="waypoints" <?= $activeTab === 'waypoints' ? '' : 'hidden' ?>>
            <div class="u-flex u-justify-between u-items-center u-mb-sm">
                <strong>Cổng dịch chuyển (waypoints)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-wp">+ Thêm cổng</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tên cổng</th><th>minX</th><th>minY</th><th>maxX</th><th>maxY</th>
                            <th>Enter</th><th>Offline</th><th>Map đích</th><th>goX</th><th>goY</th><th></th>
                        </tr>
                    </thead>
                    <tbody id="wp-tbody">
                    <?php foreach ($waypoints as $wp):
                        if (!is_array($wp) || count($wp) < 10) continue;
                        $goMap = (int) $wp[7];
                    ?>
                        <tr>
                            <td><input type="text" name="wp_name[]" class="form-input" value="<?= e((string) $wp[0]) ?>" style="min-width:130px;"></td>
                            <td><input type="number" name="wp_min_x[]" class="form-input" value="<?= (int) $wp[1] ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_min_y[]" class="form-input" value="<?= (int) $wp[2] ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_max_x[]" class="form-input" value="<?= (int) $wp[3] ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_max_y[]" class="form-input" value="<?= (int) $wp[4] ?>" style="width:74px;"></td>
                            <td><select name="wp_is_enter[]" class="form-input"><option value="0" <?= (int) $wp[5] === 0 ? 'selected' : '' ?>>0</option><option value="1" <?= (int) $wp[5] === 1 ? 'selected' : '' ?>>1</option></select></td>
                            <td><select name="wp_is_offline[]" class="form-input"><option value="0" <?= (int) $wp[6] === 0 ? 'selected' : '' ?>>0</option><option value="1" <?= (int) $wp[6] === 1 ? 'selected' : '' ?>>1</option></select></td>
                            <td class="u-nowrap">
                                <input type="number" name="wp_go_map[]" class="form-input" value="<?= $goMap ?>" style="width:70px;">
                                <a class="btn btn--ghost btn--xs" href="<?= e(url('/admin/maps/' . $goMap . '/edit?tab=waypoints')) ?>" title="Mở map đích">&rarr;</a>
                            </td>
                            <td><input type="number" name="wp_go_x[]" class="form-input" value="<?= (int) $wp[8] ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_go_y[]" class="form-input" value="<?= (int) $wp[9] ?>" style="width:74px;"></td>
                            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: QUÁI TRONG MAP -->
        <div class="card js-map-pane" data-pane="mobs" <?= $activeTab === 'mobs' ? '' : 'hidden' ?>>
            <div class="u-flex u-justify-between u-items-center u-mb-sm">
                <strong>Quái trong map (mobs)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-mob">+ Thêm quái</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Loài quái (mobId)</th><th>Level</th><th>HP</th><th>X</th><th>Y</th><th></th></tr></thead>
                    <tbody id="mob-tbody">
                    <?php foreach ($mobs as $mb):
                        if (!is_array($mb) || count($mb) < 5) continue;
                        $mId = (int) $mb[0];
                    ?>
                        <tr>
                            <td>
                                <select name="mob_id[]" class="form-input" style="min-width:210px;">
                                    <?php foreach ($mobTemplates as $mt): ?>
                                        <option value="<?= (int) $mt['id'] ?>" <?= (int) $mt['id'] === $mId ? 'selected' : '' ?>>
                                            #<?= (int) $mt['id'] ?> — <?= e((string) $mt['name']) ?> (<?= (int) $mt['type'] === 4 ? 'bay' : 'đi bộ' ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="mob_level[]" class="form-input" min="1" value="<?= (int) $mb[1] ?>" style="width:70px;"></td>
                            <td><input type="number" name="mob_hp[]" class="form-input" min="1" value="<?= (int) $mb[2] ?>" style="width:110px;"></td>
                            <td><input type="number" name="mob_x[]" class="form-input" value="<?= (int) $mb[3] ?>" style="width:80px;"></td>
                            <td><input type="number" name="mob_y[]" class="form-input" value="<?= (int) $mb[4] ?>" style="width:80px;"></td>
                            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 4: NPC TRONG MAP -->
        <div class="card js-map-pane" data-pane="npcs" <?= $activeTab === 'npcs' ? '' : 'hidden' ?>>
            <div class="u-flex u-justify-between u-items-center u-mb-sm">
                <strong>NPC trong map (npcs)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-npc">+ Thêm NPC</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>NPC (npcId)</th><th>X</th><th>Y</th><th>Liên kết nhanh</th><th></th></tr></thead>
                    <tbody id="npc-tbody">
                    <?php foreach ($npcs as $np):
                        if (!is_array($np) || count($np) < 3) continue;
                        $nId = (int) $np[0];
                    ?>
                        <tr>
                            <td>
                                <select name="npc_id[]" class="form-input" style="min-width:220px;">
                                    <?php foreach ($npcList as $n): ?>
                                        <option value="<?= (int) $n['id'] ?>" <?= (int) $n['id'] === $nId ? 'selected' : '' ?>>
                                            #<?= (int) $n['id'] ?> — <?= e((string) $n['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="npc_x[]" class="form-input" value="<?= (int) $np[1] ?>" style="width:80px;"></td>
                            <td><input type="number" name="npc_y[]" class="form-input" value="<?= (int) $np[2] ?>" style="width:80px;"></td>
                            <td class="u-nowrap">
                                <a class="btn btn--ghost btn--xs" href="<?= e(url('/admin/npcs/' . $nId . '/edit')) ?>">Sửa NPC</a>
                                <a class="btn btn--ghost btn--xs" href="<?= e(url('/admin/shops?npc_id=' . $nId)) ?>">Shop</a>
                            </td>
                            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="u-mt-md js-map-savebar" <?= $activeTab === 'drops' ? 'hidden' : '' ?>>
            <button type="submit" class="btn btn--primary"><?= $isCreate ? 'Tạo Map' : 'Lưu thay đổi Map' ?></button>
        </div>
    </form>

    <?php if (!$isCreate): ?>
    <!-- TAB 5: RỚT ĐỒ QUÁI & BOSS LIÊN QUAN -->
    <div class="js-map-pane" data-pane="drops" <?= $activeTab === 'drops' ? '' : 'hidden' ?>>
        <div class="card u-mb-md">
            <h3 class="u-mb-sm">Boss xuất hiện ở map này (chỉ xem)</h3>
            <?php if (empty($relatedBosses)): ?>
                <p class="u-muted u-text-sm">Chưa có boss nào khai báo map #<?= $mapId ?> trong <code>boss_template.map_join_json</code>.</p>
            <?php else: ?>
                <div class="u-flex-wrap u-gap-sm">
                    <?php foreach ($relatedBosses as $b): ?>
                        <a class="btn btn--ghost btn--sm <?= (int) $b['is_active'] === 1 ? '' : 'u-opacity-dim' ?>"
                           href="<?= e(url('/admin/bosses/' . (int) $b['id'] . '/edit')) ?>">
                            #<?= (int) $b['id'] ?> <?= e($b['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card u-mb-md">
            <h3 class="u-mb-sm">Rớt đồ quái áp dụng cho map #<?= $mapId ?> (<code>mob_drop_template</code>)</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Phạm vi</th><th>Loài quái</th><th>Nhóm</th><th>Vật phẩm</th><th>SL</th><th>Tỷ lệ</th><th>Options</th><th>TT</th><th class="u-text-right">Thao tác</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($drops)): ?>
                        <tr><td colspan="9" class="u-text-center u-muted">Chưa có cấu hình rớt đồ nào.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($drops as $d):
                        $did = (int) $d['id'];
                        $isGlobal = $d['map_id'] === null;
                    ?>
                        <tr class="<?= (int) $d['is_active'] === 1 ? '' : 'u-opacity-dim' ?>">
                            <td><span class="badge"><?= $isGlobal ? 'Mọi map' : 'Map #' . $mapId ?></span></td>
                            <td><?= $d['mob_id'] === null ? 'Mọi quái' : ('#' . (int) $d['mob_id'] . ' ' . e((string) ($d['mob_name'] ?? ''))) ?></td>
                            <td><?= e((string) $d['group_code']) ?></td>
                            <td class="u-nowrap">
                                <?php if (!empty($d['item_icon_id'])): ?>
                                    <img src="<?= e($iconBase . (int) $d['item_icon_id']) ?>" class="pixel-icon--sm" alt="">
                                <?php endif; ?>
                                #<?= (int) $d['item_id'] ?> <?= e((string) ($d['item_name'] ?? '')) ?>
                            </td>
                            <td class="u-nowrap"><?= (int) $d['quantity_min'] ?>–<?= (int) $d['quantity_max'] ?></td>
                            <td><?= e((string) (float) $d['rate_pct']) ?>%</td>
                            <td><code class="u-text-xs"><?= e((string) $d['options_json']) ?></code></td>
                            <td>
                                <form method="POST" action="<?= e(url('/admin/maps/drops/' . $did . '/toggle')) ?>" class="u-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_map_id" value="<?= $mapId ?>">
                                    <button type="submit" class="btn btn--ghost btn--xs"><?= (int) $d['is_active'] === 1 ? 'Bật' : 'Tắt' ?></button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <button type="button" class="btn btn--primary btn--xs js-edit-drop"
                                        data-drop='<?= e(json_encode([
                                            'id' => $did,
                                            'update_url' => url('/admin/maps/drops/' . $did . '/update'),
                                            'scope' => $isGlobal ? 'global' : 'map',
                                            'mob_id' => $d['mob_id'],
                                            'group_code' => $d['group_code'],
                                            'item_id' => (int) $d['item_id'],
                                            'item_name' => (string) ($d['item_name'] ?? ''),
                                            'quantity_min' => (int) $d['quantity_min'],
                                            'quantity_max' => (int) $d['quantity_max'],
                                            'rate_pct' => (float) $d['rate_pct'],
                                            'owner_only' => (int) $d['owner_only'],
                                            'note' => (string) $d['note'],
                                            'is_active' => (int) $d['is_active'],
                                            'options_json' => (string) $d['options_json'],
                                        ], JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
                                <form method="POST" action="<?= e(url('/admin/maps/drops/' . $did . '/delete')) ?>" class="u-inline"
                                      data-confirm="Xóa dòng drop #<?= $did ?>?" data-confirm-title="Xóa drop" data-confirm-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_map_id" value="<?= $mapId ?>">
                                    <button type="submit" class="btn btn--danger btn--xs">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h3 class="u-mb-sm" id="drop-form-title">Thêm dòng rớt đồ quái</h3>
            <form method="POST" id="map-drop-form"
                  action="<?= e(url('/admin/maps/' . $mapId . '/drops')) ?>"
                  data-create-url="<?= e(url('/admin/maps/' . $mapId . '/drops')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_map_id" value="<?= $mapId ?>">
                <div class="u-flex-wrap u-gap-md u-items-end">
                    <div>
                        <label class="form-label">Phạm vi map</label>
                        <select name="scope" id="df-scope" class="form-input">
                            <option value="map">Riêng map #<?= $mapId ?></option>
                            <option value="global">Mọi map (phải chọn mob)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Loài quái (để trống = mọi quái)</label>
                        <select name="mob_id" id="df-mob-id" class="form-input">
                            <option value="">-- Mọi quái --</option>
                            <?php foreach ($mobTemplates as $mt):
                                $inMap = isset($mobIdsInMap[(int) $mt['id']]) ? ' ★' : '';
                            ?>
                                <option value="<?= (int) $mt['id'] ?>">#<?= (int) $mt['id'] ?> <?= e((string) $mt['name']) ?><?= $inMap ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="width:120px;">
                        <label class="form-label">Nhóm</label>
                        <input type="text" name="group_code" id="df-group" class="form-input" value="COMMON" maxlength="32">
                    </div>
                    <div style="position:relative;min-width:220px;">
                        <label class="form-label">Tìm vật phẩm</label>
                        <input type="text" id="df-item-search" class="form-input" placeholder="Gõ ID hoặc tên...">
                        <input type="hidden" name="item_id" id="df-item-id" required>
                        <div id="df-item-results" hidden style="position:absolute;left:0;right:0;top:100%;z-index:20;background:#161b26;border:1px solid rgba(255,255,255,.16);border-radius:8px;max-height:220px;overflow:auto;"></div>
                    </div>
                    <div style="width:75px;"><label class="form-label">SL min</label><input type="number" name="quantity_min" id="df-qmin" class="form-input" min="1" value="1"></div>
                    <div style="width:75px;"><label class="form-label">SL max</label><input type="number" name="quantity_max" id="df-qmax" class="form-input" min="1" value="1"></div>
                    <div style="width:95px;"><label class="form-label">Tỷ lệ %</label><input type="number" step="0.001" min="0" max="100" name="rate_pct" id="df-rate" class="form-input" value="5"></div>
                </div>
                <div class="u-flex-wrap u-gap-md u-items-end u-mt-sm">
                    <div style="flex:1;min-width:200px;"><label class="form-label">Ghi chú</label><input type="text" name="note" id="df-note" class="form-input" maxlength="255"></div>
                    <div><label class="form-label">Chủ nhặt</label><select name="owner_only" id="df-owner" class="form-input"><option value="1">Chỉ người giết</option><option value="0">Tự do</option></select></div>
                    <div><label class="form-label">Trạng thái</label><select name="is_active" id="df-active" class="form-input"><option value="1">Bật</option><option value="0">Tắt</option></select></div>
                </div>
                <div class="u-mt-md">
                    <div class="u-flex u-gap-sm u-items-center u-mb-xs">
                        <strong>Options vật phẩm (<code>[option_id, min, max, rate%?]</code>)</strong>
                        <button type="button" class="btn btn--ghost btn--xs" id="btn-add-drop-opt">+ Thêm option</button>
                    </div>
                    <div id="df-opts-wrap" class="u-flex-wrap u-gap-sm" style="flex-direction:column;"></div>
                </div>
                <div class="u-flex u-gap-sm u-mt-md">
                    <button type="submit" class="btn btn--primary" id="df-submit">Lưu dòng drop</button>
                    <button type="button" class="btn btn--ghost" id="df-cancel" hidden>Hủy sửa</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>