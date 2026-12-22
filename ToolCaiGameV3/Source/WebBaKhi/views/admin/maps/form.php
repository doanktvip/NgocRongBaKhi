<?php
$mapId = (int) $map['id'];
$formAction = $isCreate ? url('/admin/maps') : url('/admin/maps/' . $mapId . '/update');
$waypoints = json_decode((string) ($map['waypoints'] ?? '[]'), true);
$waypoints = is_array($waypoints) ? $waypoints : [];

$mapNpcRows = is_array($mapNpcs ?? null) ? $mapNpcs : [];
$mapMobRows = is_array($mapMobs ?? null) ? $mapMobs : [];
$mobIdsInMap = [];
foreach ($mapMobRows as $mb) {
    $mobIdsInMap[(int) ($mb['mob_id'] ?? 0)] = true;
}
$npcNames = [];
foreach ($npcList as $n) {
    $npcNames[(int) $n['id']] = (string) $n['name'];
}
$mobNames = [];
foreach ($mobTemplates as $mt) {
    $mobNames[(int) $mt['id']] = (string) $mt['name'];
}
$mapDrops = [];
$globalDrops = [];
foreach ($drops as $d) {
    if ($d['map_id'] === null) {
        $globalDrops[] = $d;
    } else {
        $mapDrops[] = $d;
    }
}
$mapWaypointRows = is_array($mapWaypoints ?? null) ? $mapWaypoints : [];
if (empty($mapWaypointRows) && !empty($waypoints)) {
    foreach ($waypoints as $wpFallback) {
        if (is_array($wpFallback) && count($wpFallback) >= 10) {
            $mapWaypointRows[] = [
                'name'       => (string) $wpFallback[0],
                'min_x'      => (int) $wpFallback[1],
                'min_y'      => (int) $wpFallback[2],
                'max_x'      => (int) $wpFallback[3],
                'max_y'      => (int) $wpFallback[4],
                'is_enter'   => ((int) $wpFallback[5]) === 1 ? 1 : 0,
                'is_offline' => ((int) $wpFallback[6]) === 1 ? 1 : 0,
                'go_map'     => (int) $wpFallback[7],
                'go_x'       => (int) $wpFallback[8],
                'go_y'       => (int) $wpFallback[9],
                'is_active'  => 1,
                'event_code' => null,
            ];
        }
    }
}
$incomingWpRows = is_array($incomingWaypoints ?? null) ? $incomingWaypoints : [];
$damageModeLabels = is_array($mobDamageModes ?? null) ? $mobDamageModes : [
    'normal'         => 'Bình thường (giáp và né)',
    'max_hp_percent' => 'Trần % HP tối đa / đòn',
    'fixed_hit'      => 'Cố định HP / đòn',
];
$eventRows = is_array($events ?? null) ? $events : [];
$tabs = [
    'info' => 'Thông tin chung',
    'waypoints' => 'Cổng (' . count($mapWaypointRows) . ')',
    'mobs' => 'Quái (' . count($mapMobRows) . ')',
    'npcs' => 'NPC (' . count($mapNpcRows) . ')',
];
if (!$isCreate) {
    $tabs['drops'] = 'Rớt đồ quái (' . count($mapDrops) . ')';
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
     data-events='<?= e(json_encode($eventRows, JSON_UNESCAPED_UNICODE)) ?>'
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
         data-tileset-base="<?= e(url('/admin/maps/tileset/')) ?>"
         data-npc-avatars='<?= e(json_encode($npcAvatars ?? [], JSON_UNESCAPED_UNICODE)) ?>'>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:8px;">
            <strong>Bản đồ 2D</strong>
            <span id="mc-status" class="u-muted u-text-xs">Đang tải tile_map_data...</span>
            <span id="mc-selected" class="u-text-xs" style="color:#38bdf8;"></span>
            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-left:auto;">
                <button type="button" class="btn btn--ghost btn--xs" id="mc-zoom-out" title="Thu nhỏ">-</button>
                <span id="mc-zoom" class="u-text-xs" style="min-width:40px;text-align:center;">100%</span>
                <button type="button" class="btn btn--ghost btn--xs" id="mc-zoom-in" title="Phóng to">+</button>
                <button type="button" class="btn btn--ghost btn--xs" id="mc-fit">Vừa khung</button>
            </div>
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
                <div>
                    <label class="form-label">Trạng thái map</label>
                    <select name="is_active" class="form-input">
                        <option value="1" <?= ((int) ($map['is_active'] ?? 1)) === 1 ? 'selected' : '' ?>>Đang bật</option>
                        <option value="0" <?= ((int) ($map['is_active'] ?? 1)) === 0 ? 'selected' : '' ?>>Tạm tắt</option>
                    </select>
                </div>
                <div style="min-width:210px;">
                    <label class="form-label">Sự kiện map</label>
                    <select name="event_code" class="form-input">
                        <option value="">Không gắn sự kiện</option>
                        <?php $curMapEv = (string) ($map['event_code'] ?? ''); $foundMapEv = false; ?>
                        <?php foreach ($eventRows as $ev): ?>
                            <?php $evName = (string) $ev['name']; if ($evName === $curMapEv) { $foundMapEv = true; } ?>
                            <option value="<?= e($evName) ?>" <?= $curMapEv === $evName ? 'selected' : '' ?>>
                                <?= e((string) $ev['title'] !== '' ? $ev['title'] : $evName) ?> (<?= (int) $ev['is_active'] === 1 ? 'Bật' : 'Tắt' ?>)
                            </option>
                        <?php endforeach; ?>
                        <?php if ($curMapEv !== '' && !$foundMapEv): ?>
                            <option value="<?= e($curMapEv) ?>" selected><?= e($curMapEv) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- TAB 2: CỔNG DỊCH CHUYỂN -->
        <div class="card js-map-pane" data-pane="waypoints" <?= $activeTab === 'waypoints' ? '' : 'hidden' ?>>
            <div class="u-flex u-justify-between u-items-center u-mb-sm">
                <strong>Cổng dịch chuyển (<code>map_waypoints</code> — tự động đồng bộ về <code>map_template.waypoints</code>)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-wp">+ Thêm cổng</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tên cổng</th><th>minX</th><th>minY</th><th>maxX</th><th>maxY</th>
                            <th>Enter</th><th>Offline</th><th>Map đích</th><th>goX</th><th>goY</th>
                            <th>Sự kiện</th><th>Trạng thái</th><th></th>
                        </tr>
                    </thead>
                    <tbody id="wp-tbody">
                    <?php foreach ($mapWaypointRows as $wp):
                        $goMap = (int) ($wp['go_map'] ?? 0);
                        $wpActive = ((int) ($wp['is_active'] ?? 1)) === 1;
                        $wpEvent = (string) ($wp['event_code'] ?? '');
                        $foundWpEv = false;
                    ?>
                        <tr>
                            <td><input type="text" name="wp_name[]" class="form-input" value="<?= e((string) ($wp['name'] ?? '')) ?>" style="min-width:130px;"></td>
                            <td><input type="number" name="wp_min_x[]" class="form-input" value="<?= (int) ($wp['min_x'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_min_y[]" class="form-input" value="<?= (int) ($wp['min_y'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_max_x[]" class="form-input" value="<?= (int) ($wp['max_x'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_max_y[]" class="form-input" value="<?= (int) ($wp['max_y'] ?? 0) ?>" style="width:74px;"></td>
                            <td><select name="wp_is_enter[]" class="form-input"><option value="0" <?= (int) ($wp['is_enter'] ?? 0) === 0 ? 'selected' : '' ?>>0</option><option value="1" <?= (int) ($wp['is_enter'] ?? 0) === 1 ? 'selected' : '' ?>>1</option></select></td>
                            <td><select name="wp_is_offline[]" class="form-input"><option value="0" <?= (int) ($wp['is_offline'] ?? 0) === 0 ? 'selected' : '' ?>>0</option><option value="1" <?= (int) ($wp['is_offline'] ?? 0) === 1 ? 'selected' : '' ?>>1</option></select></td>
                            <td class="u-nowrap">
                                <input type="number" name="wp_go_map[]" class="form-input" value="<?= $goMap ?>" style="width:70px;">
                                <a class="btn btn--ghost btn--xs" href="<?= e(url('/admin/maps/' . $goMap . '/edit?tab=waypoints')) ?>" title="Mở map đích">&rarr;</a>
                            </td>
                            <td><input type="number" name="wp_go_x[]" class="form-input" value="<?= (int) ($wp['go_x'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="wp_go_y[]" class="form-input" value="<?= (int) ($wp['go_y'] ?? 0) ?>" style="width:74px;"></td>
                            <td>
                                <select name="wp_event_code[]" class="form-input" style="min-width:140px;">
                                    <option value="">Không gắn sự kiện</option>
                                    <?php foreach ($eventRows as $ev): ?>
                                        <?php $evName = (string) $ev['name']; if ($evName === $wpEvent) { $foundWpEv = true; } ?>
                                        <option value="<?= e($evName) ?>" <?= $wpEvent === $evName ? 'selected' : '' ?>>
                                            <?= e((string) $ev['title'] !== '' ? $ev['title'] : $evName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($wpEvent !== '' && !$foundWpEv): ?>
                                        <option value="<?= e($wpEvent) ?>" selected><?= e($wpEvent) ?></option>
                                    <?php endif; ?>
                                </select>
                            </td>
                            <td>
                                <select name="wp_is_active[]" class="form-input" style="width:86px;">
                                    <option value="1" <?= $wpActive ? 'selected' : '' ?>>Bật</option>
                                    <option value="0" <?= !$wpActive ? 'selected' : '' ?>>Tắt</option>
                                </select>
                            </td>
                            <td><button type="button" class="btn btn--danger btn--xs js-del-row">X</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!$isCreate): ?>
            <div class="u-mt-md">
                <strong class="u-block u-mb-xs">Các cổng dẫn vào bản đồ này (<?= count($incomingWpRows) ?>)</strong>
                <?php if (empty($incomingWpRows)): ?>
                    <p class="u-muted u-text-xs">Chưa có bản đồ nào đặt cổng dịch chuyển tới map #<?= $mapId ?>.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Map nguồn</th>
                                    <th>Tên cổng</th>
                                    <th>Điểm đáp (goX, goY)</th>
                                    <th>Sự kiện</th>
                                    <th>Trạng thái</th>
                                    <th class="u-text-right">Liên kết</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($incomingWpRows as $inWp):
                                $srcId = (int) $inWp['map_id'];
                                $inActive = ((int) $inWp['is_active']) === 1;
                                $inEv = (string) ($inWp['event_code'] ?? '');
                            ?>
                                <tr class="<?= $inActive ? '' : 'u-opacity-dim' ?>">
                                    <td><strong>#<?= $srcId ?></strong> <?= e((string) $inWp['source_map_name']) ?></td>
                                    <td><?= e((string) $inWp['name']) ?></td>
                                    <td class="u-nowrap"><?= (int) $inWp['go_x'] ?>, <?= (int) $inWp['go_y'] ?></td>
                                    <td><?= $inEv !== '' ? ('<span class="badge badge--orange">' . e($inEv) . '</span>') : '<span class="u-muted">—</span>' ?></td>
                                    <td><span class="badge <?= $inActive ? 'badge--green' : 'badge--red' ?>"><?= $inActive ? 'Bật' : 'Tắt' ?></span></td>
                                    <td class="u-text-right u-nowrap">
                                        <a class="btn btn--ghost btn--xs" href="<?= e(url('/admin/maps/' . $srcId . '/edit?tab=waypoints')) ?>">Mở map nguồn &rarr;</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: QUÁI TRONG MAP -->
        <div class="card js-map-pane" data-pane="mobs" <?= $activeTab === 'mobs' ? '' : 'hidden' ?>>
            <div class="u-flex u-justify-between u-items-center u-mb-sm">
                <strong>Quái trong map (<code>map_mobs</code>)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-mob">+ Thêm quái</button>
            </div>
            <p class="u-muted u-text-xs u-mb-sm">Để trống <strong>Sức đánh</strong> hoặc <strong>Hồi sinh (ms)</strong> để dùng mặc định của server. <strong>Né (%)</strong> giới hạn <code>0–80</code>. Chọn <strong>Kiểu nhận ST</strong>: <em>Trần % HP/đòn</em> (<code>0.01–100</code>) hoặc <em>Cố định HP/đòn</em> (<code>&gt;= 1</code>, bỏ qua giáp).</p>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Loài quái</th>
                            <th>Lv</th>
                            <th>HP</th>
                            <th>Sức đánh</th>
                            <th>Giáp</th>
                            <th>Né (%)</th>
                            <th>Kiểu nhận ST</th>
                            <th>Giới hạn ST</th>
                            <th>X</th>
                            <th>Y</th>
                            <th>Hồi sinh (ms)</th>
                            <th>Trạng thái</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="mob-tbody">
                    <?php foreach ($mapMobRows as $mb):
                        $mId = (int) ($mb['mob_id'] ?? 0);
                        $mActive = ((int) ($mb['is_active'] ?? 1)) === 1;
                        $mMode = (string) ($mb['damage_mode'] ?? 'normal');
                        if (!isset($damageModeLabels[$mMode])) {
                            $mMode = 'normal';
                        }
                        $mCapVal = $mb['damage_cap_value'] !== null ? (string) (float) $mb['damage_cap_value'] : '';
                        $isCapNormal = $mMode === 'normal';
                    ?>
                        <tr>
                            <td>
                                <select name="mob_id[]" class="form-input" style="min-width:190px;">
                                    <?php foreach ($mobTemplates as $mt): ?>
                                        <option value="<?= (int) $mt['id'] ?>" <?= (int) $mt['id'] === $mId ? 'selected' : '' ?>>
                                            #<?= (int) $mt['id'] ?> — <?= e((string) $mt['name']) ?> (<?= (int) $mt['type'] === 4 ? 'bay' : 'đi bộ' ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="mob_level[]" class="form-input" min="1" value="<?= (int) ($mb['level'] ?? 1) ?>" style="width:62px;"></td>
                            <td><input type="number" name="mob_hp[]" class="form-input" min="1" value="<?= (int) ($mb['hp'] ?? 100) ?>" style="width:105px;"></td>
                            <td><input type="number" name="mob_dame[]" class="form-input" min="0" value="<?= $mb['dame'] !== null ? (int) $mb['dame'] : '' ?>" placeholder="Mặc định" style="width:96px;"></td>
                            <td><input type="number" name="mob_def[]" class="form-input" min="0" value="<?= (int) ($mb['def'] ?? 0) ?>" style="width:76px;"></td>
                            <td><input type="number" name="mob_dodge[]" class="form-input" min="0" max="80" value="<?= (int) ($mb['dodge'] ?? 0) ?>" style="width:68px;"></td>
                            <td>
                                <select name="mob_damage_mode[]" class="form-input js-mob-dmg-mode" style="min-width:170px;">
                                    <?php foreach ($damageModeLabels as $dmKey => $dmLabel): ?>
                                        <option value="<?= e($dmKey) ?>" <?= $mMode === $dmKey ? 'selected' : '' ?>><?= e($dmLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" name="mob_damage_cap[]" class="form-input js-mob-dmg-cap<?= $isCapNormal ? ' u-opacity-dim' : '' ?>"
                                       step="0.01" min="<?= $mMode === 'fixed_hit' ? '1' : '0.01' ?>" max="<?= $mMode === 'max_hp_percent' ? '100' : '9999.99' ?>"
                                       value="<?= $isCapNormal ? '' : e($mCapVal) ?>"
                                       placeholder="<?= $mMode === 'max_hp_percent' ? '% HP' : ($mMode === 'fixed_hit' ? 'HP/đòn' : '—') ?>"
                                       <?= $isCapNormal ? 'readonly' : '' ?> style="width:92px;">
                            </td>
                            <td><input type="number" name="mob_x[]" class="form-input" value="<?= (int) ($mb['x'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="mob_y[]" class="form-input" value="<?= (int) ($mb['y'] ?? 0) ?>" style="width:74px;"></td>
                            <td><input type="number" name="mob_respawn_ms[]" class="form-input" min="0" value="<?= $mb['respawn_ms'] !== null ? (int) $mb['respawn_ms'] : '' ?>" placeholder="Mặc định" style="width:96px;"></td>
                            <td>
                                <select name="mob_is_active[]" class="form-input" style="width:86px;">
                                    <option value="1" <?= $mActive ? 'selected' : '' ?>>Hiện</option>
                                    <option value="0" <?= !$mActive ? 'selected' : '' ?>>Ẩn</option>
                                </select>
                            </td>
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
                <strong>NPC trong map (<code>map_npcs</code>)</strong>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-npc">+ Thêm NPC</button>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>NPC (npcId)</th><th>X</th><th>Y</th><th>Sự kiện</th><th>Trạng thái</th><th>Liên kết nhanh</th><th></th></tr></thead>
                    <tbody id="npc-tbody">
                    <?php foreach ($mapNpcRows as $np):
                        $nId = (int) ($np['npc_id'] ?? 0);
                        $nActive = ((int) ($np['is_active'] ?? 1)) === 1;
                        $nEvent = (string) ($np['event_code'] ?? '');
                        $foundNpcEv = false;
                    ?>
                        <tr>
                            <td>
                                <select name="npc_id[]" class="form-input" style="min-width:200px;">
                                    <?php foreach ($npcList as $n): ?>
                                        <option value="<?= (int) $n['id'] ?>" <?= (int) $n['id'] === $nId ? 'selected' : '' ?>>
                                            #<?= (int) $n['id'] ?> — <?= e((string) $n['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="npc_x[]" class="form-input" value="<?= (int) ($np['x'] ?? 0) ?>" style="width:78px;"></td>
                            <td><input type="number" name="npc_y[]" class="form-input" value="<?= (int) ($np['y'] ?? 0) ?>" style="width:78px;"></td>
                            <td>
                                <select name="npc_event_code[]" class="form-input" style="min-width:155px;">
                                    <option value="">Kế thừa từ NPC</option>
                                    <?php foreach ($eventRows as $ev): ?>
                                        <?php $evName = (string) $ev['name']; if ($evName === $nEvent) { $foundNpcEv = true; } ?>
                                        <option value="<?= e($evName) ?>" <?= $nEvent === $evName ? 'selected' : '' ?>>
                                            <?= e((string) $ev['title'] !== '' ? $ev['title'] : $evName) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($nEvent !== '' && !$foundNpcEv): ?>
                                        <option value="<?= e($nEvent) ?>" selected><?= e($nEvent) ?></option>
                                    <?php endif; ?>
                                </select>
                            </td>
                            <td>
                                <select name="npc_is_active[]" class="form-input" style="width:104px;">
                                    <option value="1" <?= $nActive ? 'selected' : '' ?>>Hiện</option>
                                    <option value="0" <?= !$nActive ? 'selected' : '' ?>>Ẩn</option>
                                </select>
                            </td>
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
    <!-- TAB 5: RỚT ĐỒ QUÁI TRONG MAP (KHÓA CỨNG map_id) -->
    <div class="js-map-pane" data-pane="drops" <?= $activeTab === 'drops' ? '' : 'hidden' ?>>
        <div class="card u-mb-md">
            <h3 class="u-mb-sm">Rớt đồ riêng của map #<?= $mapId ?> (<code>mob_drop_template</code>)</h3>
            <p class="u-muted u-text-xs u-mb-sm">
                Chỉ quản lý 2 loại: <strong>mọi quái trong map #<?= $mapId ?></strong> hoặc <strong>1 loài quái riêng ở map #<?= $mapId ?></strong>.
            </p>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Áp dụng cho</th><th>Nhóm</th><th>Vật phẩm</th><th>SL</th><th>Tỷ lệ</th><th>Options</th><th>TT</th><th class="u-text-right">Thao tác</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($mapDrops)): ?>
                        <tr><td colspan="8" class="u-text-center u-muted">Chưa có cấu hình rớt đồ riêng nào cho map #<?= $mapId ?>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($mapDrops as $d):
                        $did = (int) $d['id'];
                    ?>
                        <tr class="<?= (int) $d['is_active'] === 1 ? '' : 'u-opacity-dim' ?>">
                            <td><?= $d['mob_id'] === null ? 'Mọi quái trong map' : ('#' . (int) $d['mob_id'] . ' ' . e((string) ($d['mob_name'] ?? ''))) ?></td>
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
                                            'mob_id' => $d['mob_id'],
                                            'mob_name' => (string) ($d['mob_name'] ?? ''),
                                            'group_code' => $d['group_code'],
                                            'item_id' => (int) $d['item_id'],
                                            'item_name' => (string) ($d['item_name'] ?? ''),
                                            'quantity_min' => (int) $d['quantity_min'],
                                            'quantity_max' => (int) $d['quantity_max'],
                                            'rate_pct' => (float) $d['rate_pct'],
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

        <div class="card u-mb-md">
            <h3 class="u-mb-sm" id="drop-form-title">Thêm dòng rớt đồ quái</h3>
            <form method="POST" id="map-drop-form"
                  action="<?= e(url('/admin/maps/' . $mapId . '/drops')) ?>"
                  data-create-url="<?= e(url('/admin/maps/' . $mapId . '/drops')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_map_id" value="<?= $mapId ?>">
                <div class="u-flex-wrap u-gap-md u-items-end">
                    <div>
                        <label class="form-label">Map áp dụng</label>
                        <input type="text" class="form-input" value="Map #<?= $mapId ?> (khóa cứng)" readonly style="width:165px;opacity:.8;">
                    </div>
                    <div>
                        <label class="form-label">Loài quái (để trống = mọi quái trong map)</label>
                        <select name="mob_id" id="df-mob-id" class="form-input">
                            <option value="">-- Mọi quái trong map #<?= $mapId ?> --</option>
                            <?php foreach ($mobTemplates as $mt):
                                if (!isset($mobIdsInMap[(int) $mt['id']])) continue;
                            ?>
                                <option value="<?= (int) $mt['id'] ?>">#<?= (int) $mt['id'] ?> <?= e((string) $mt['name']) ?></option>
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

        <?php if (!empty($globalDrops)): ?>
        <div class="card">
            <h3 class="u-mb-sm">Rớt đồ chung của các mob trong map (Mọi map — chỉ xem)</h3>
            <p class="u-muted u-text-xs u-mb-sm">
                Các dòng này áp dụng cho loài quái ở <strong>mọi map</strong> (<code>map_id IS NULL</code>) nên chỉnh sửa ở trang Quản lý Mob để tránh cấu hình trùng.
            </p>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Loài quái</th><th>Nhóm</th><th>Vật phẩm</th><th>SL</th><th>Tỷ lệ</th><th>Options</th><th>TT</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($globalDrops as $d): ?>
                        <tr class="<?= (int) $d['is_active'] === 1 ? '' : 'u-opacity-dim' ?>">
                            <td>#<?= (int) $d['mob_id'] ?> <?= e((string) ($d['mob_name'] ?? '')) ?></td>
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
                            <td><span class="badge"><?= (int) $d['is_active'] === 1 ? 'Bật' : 'Tắt' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>