<?php
$outfit   = json_decode((string) ($boss['outfit_json'] ?? '[-1,-1,-1,-1,-1,-1]'), true) ?: [-1, -1, -1, -1, -1, -1];
$maps     = json_decode((string) ($boss['map_join_json'] ?? '[]'), true) ?: [];
$skills   = json_decode((string) ($boss['skill_temp_json'] ?? '[]'), true) ?: [];
$textS    = json_decode((string) ($boss['text_start_json'] ?? '[]'), true) ?: [];
$textM    = json_decode((string) ($boss['text_mid_json'] ?? '[]'), true) ?: [];
$textE    = json_decode((string) ($boss['text_end_json'] ?? '[]'), true) ?: [];
$together = json_decode((string) ($boss['appear_together_json'] ?? '[]'), true) ?: [];
$formAction = $isCreate ? url('/admin/bosses') : url('/admin/bosses/' . (int) $boss['id'] . '/update');
$partBase   = url('/admin/items/part-preview');
$itemSearch = url('/admin/bosses/items/search');
$iconBase   = url('/admin/items/icon/x2/');
?>

<?php
$prevBoss = $adjacentBosses['prev'] ?? null;
$nextBoss = $adjacentBosses['next'] ?? null;
$navReturnAmp = ($returnUrl ?? '/admin/bosses') !== '/admin/bosses' ? '&return_url=' . rawurlencode((string) $returnUrl) : '';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:12px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <a href="<?= e(url($returnUrl ?? '/admin/bosses')) ?>" class="btn btn--ghost">&larr; Danh sách Boss</a>
        <?php if (!$isCreate): ?>
            <?php if ($prevBoss): ?>
                <a class="btn btn--ghost js-boss-nav"
                   data-boss-id="<?= (int) $prevBoss['id'] ?>"
                   data-return-amp="<?= e($navReturnAmp) ?>"
                   href="<?= e(url('/admin/bosses/' . (int) $prevBoss['id'] . '/edit?tab=' . urlencode($activeTab) . $navReturnAmp)) ?>"
                   title="#<?= (int) $prevBoss['id'] ?> — <?= e($prevBoss['name']) ?>">&lsaquo; #<?= (int) $prevBoss['id'] ?></a>
            <?php endif; ?>
            <?php if ($nextBoss): ?>
                <a class="btn btn--ghost js-boss-nav"
                   data-boss-id="<?= (int) $nextBoss['id'] ?>"
                   data-return-amp="<?= e($navReturnAmp) ?>"
                   href="<?= e(url('/admin/bosses/' . (int) $nextBoss['id'] . '/edit?tab=' . urlencode($activeTab) . $navReturnAmp)) ?>"
                   title="#<?= (int) $nextBoss['id'] ?> — <?= e($nextBoss['name']) ?>">#<?= (int) $nextBoss['id'] ?> &rsaquo;</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:8px;">
        <button type="button" class="btn <?= $activeTab === 'stats' ? 'btn--primary' : 'btn--ghost' ?>" data-boss-tab="stats">1. Thông tin &amp; Chỉ số</button>
        <button type="button" class="btn <?= $activeTab === 'visual' ? 'btn--primary' : 'btn--ghost' ?>" data-boss-tab="visual">2. Part / Map / Skill / Thoại</button>
        <?php if (!$isCreate): ?>
            <button type="button" class="btn <?= $activeTab === 'drops' ? 'btn--primary' : 'btn--ghost' ?>" data-boss-tab="drops">3. Vật phẩm rớt (<?= count($drops) ?>)</button>
        <?php endif; ?>
    </div>
</div>

<div id="boss-editor-root"
     data-part-base="<?= e($partBase) ?>"
     data-item-search="<?= e($itemSearch) ?>"
     data-icon-base="<?= e($iconBase) ?>"
     style="display:grid;grid-template-columns:minmax(0,1fr) 310px;gap:18px;align-items:start;">

    <!-- CỘT TRÁI: FORM CHÍNH + TAB VẬT PHẨM RỚT -->
    <div>
        <form id="boss-main-form" method="POST" action="<?= e($formAction) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="_tab" id="boss-active-tab-input" value="<?= e($activeTab) ?>">
            <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/bosses') ?>">

            <!-- TAB 1: THÔNG TIN & CHỈ SỐ -->
            <div class="admin-card" data-boss-pane="stats" <?= $activeTab !== 'stats' ? 'hidden' : '' ?>>
                <h3 style="margin-top:0;">Thông tin cơ bản &amp; Chỉ số chiến đấu</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                    <div>
                        <label class="form-label" for="b-id">ID Boss (số âm)</label>
                        <input id="b-id" class="form-input" type="number" name="id" value="<?= (int) $boss['id'] ?>" <?= $isCreate ? 'required' : 'readonly' ?>>
                    </div>
                    <div>
                        <label class="form-label" for="b-code">Mã code (duy nhất)</label>
                        <input id="b-code" class="form-input" type="text" name="code" value="<?= e($boss['code']) ?>" placeholder="VD: BLACK_GOKU" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-name">Tên hiển thị</label>
                        <input id="b-name" class="form-input" type="text" name="name" value="<?= e($boss['name']) ?>" placeholder="VD: Black Goku" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-group">Nhóm Boss</label>
                        <select id="b-group" class="form-input" name="boss_group">
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= e($g) ?>" <?= (string) $boss['boss_group'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-gender">Hành tinh / Tộc</label>
                        <select id="b-gender" class="form-input" name="gender">
                            <?php foreach ($genders as $gid => $glabel): ?>
                                <option value="<?= $gid ?>" <?= (int) $boss['gender'] === $gid ? 'selected' : '' ?>><?= $gid ?> — <?= e($glabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-active">Trạng thái</label>
                        <select id="b-active" class="form-input" name="is_active">
                            <option value="1" <?= (int) $boss['is_active'] === 1 ? 'selected' : '' ?>>1 — Bật</option>
                            <option value="0" <?= (int) $boss['is_active'] === 0 ? 'selected' : '' ?>>0 — Tắt</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="b-hp">HP tối đa</label>
                        <input id="b-hp" class="form-input" type="number" name="hp" min="1" value="<?= (int) $boss['hp'] ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-dame">Sát thương</label>
                        <input id="b-dame" class="form-input" type="number" name="damage" min="0" value="<?= (int) $boss['damage'] ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="b-def">Giáp (defense)</label>
                        <input id="b-def" class="form-input" type="number" name="defense" min="0" value="<?= (int) $boss['defense'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-dodge">Né đòn (%) 0–100</label>
                        <input id="b-dodge" class="form-input" type="number" name="dodge_rate" min="0" max="100" value="<?= (int) $boss['dodge_rate'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-red">Giảm ST (%) 0–100</label>
                        <input id="b-red" class="form-input" type="number" name="damage_reduction_pct" min="0" max="100" value="<?= (int) $boss['damage_reduction_pct'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-dmg-type">Kiểu nhận sát thương</label>
                        <select id="b-dmg-type" class="form-input" name="damage_taken_type">
                            <?php foreach ($damageTakenTypes as $tid => $tlabel): ?>
                                <option value="<?= $tid ?>" <?= (int) $boss['damage_taken_type'] === $tid ? 'selected' : '' ?>><?= $tid ?> — <?= e($tlabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="b-dmg-cap">% HP cap/cố định</label>
                        <input id="b-dmg-cap" class="form-input" type="number" step="0.01" min="0" max="100" name="damage_cap_pct" value="<?= e((string) $boss['damage_cap_pct']) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-rest">Hồi sinh (giây)</label>
                        <input id="b-rest" class="form-input" type="number" min="0" name="seconds_rest" value="<?= (int) $boss['seconds_rest'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-max">Số lượng tồn tại (max_alive)</label>
                        <input id="b-max" class="form-input" type="number" min="1" max="255" name="max_alive" value="<?= (int) $boss['max_alive'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="b-zone">Chế độ khu xuất hiện</label>
                        <select id="b-zone" class="form-input" name="zone_spawn_mode">
                            <?php foreach ($zoneSpawnModes as $zid => $zlabel): ?>
                                <option value="<?= $zid ?>" <?= (int) $boss['zone_spawn_mode'] === $zid ? 'selected' : '' ?>><?= $zid ?> — <?= e($zlabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="grid-column:span 2;">
                        <label class="form-label" for="b-appear">Kiểu xuất hiện (type_appear)</label>
                        <select id="b-appear" class="form-input" name="type_appear">
                            <?php foreach ($typeAppears as $aid => $alabel): ?>
                                <option value="<?= $aid ?>" <?= (int) $boss['type_appear'] === $aid ? 'selected' : '' ?>><?= e($alabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="margin-top:16px;text-align:right;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                </div>
            </div>

            <!-- TAB 2: PART / MAP / SKILL / THOẠI -->
            <div class="admin-card" data-boss-pane="visual" <?= $activeTab !== 'visual' ? 'hidden' : '' ?>>
                <h3 style="margin-top:0;">Part ngoại hình (`outfit_json` — 6 số)</h3>
                <p style="margin-top:-6px;font-size:.88em;opacity:.75;">Sửa 3 ô <strong>Head / Body / Leg</strong> là khung hình bên phải tự cập nhật ngay.</p>
                <div style="display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:18px;">
                    <div>
                        <label class="form-label" for="p-head">Head</label>
                        <input id="p-head" class="form-input" type="number" name="outfit_head" value="<?= (int) ($outfit[0] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-body">Body</label>
                        <input id="p-body" class="form-input" type="number" name="outfit_body" value="<?= (int) ($outfit[1] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-leg">Leg</label>
                        <input id="p-leg" class="form-input" type="number" name="outfit_leg" value="<?= (int) ($outfit[2] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-flag">Flag</label>
                        <input id="p-flag" class="form-input" type="number" name="outfit_flag" value="<?= (int) ($outfit[3] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-aura">Aura</label>
                        <input id="p-aura" class="form-input" type="number" name="outfit_aura" value="<?= (int) ($outfit[4] ?? -1) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="p-eff">Eff</label>
                        <input id="p-eff" class="form-input" type="number" name="outfit_eff" value="<?= (int) ($outfit[5] ?? -1) ?>">
                    </div>
                </div>

                <h3>Bản đồ xuất hiện (`map_join_json`)</h3>
                <div style="display:flex;gap:8px;align-items:end;margin-bottom:8px;flex-wrap:wrap;">
                    <div style="flex:1;min-width:220px;">
                        <label class="form-label" for="b-map-csv">Danh sách Map ID (ngăn cách dấu phẩy)</label>
                        <input id="b-map-csv" class="form-input" type="text" name="map_join_csv" value="<?= e(implode(', ', $maps)) ?>" placeholder="VD: 68, 69, 70">
                    </div>
                    <?php if (!empty($mapTemplates)): ?>
                    <div style="min-width:220px;">
                        <label class="form-label" for="b-map-picker">Thêm nhanh Map</label>
                        <select id="b-map-picker" class="form-input">
                            <option value="">-- Chọn map để thêm --</option>
                            <?php foreach ($mapTemplates as $mt): ?>
                                <option value="<?= (int) $mt['id'] ?>">#<?= (int) $mt['id'] ?> — <?= e($mt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <h3 style="margin-top:20px;">Kỹ năng (`skill_temp_json`)</h3>
                <div id="skill-rows-wrap" style="display:flex;flex-direction:column;gap:8px;margin-bottom:8px;">
                    <?php if (empty($skills)): $skills = [[0, 7]]; endif; ?>
                    <?php foreach ($skills as $sk): ?>
                        <div class="skill-row" style="display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;">
                            <select class="form-input" name="skill_id[]" required>
                                <?php $skId = (int) ($sk[0] ?? 0); ?>
                                <?php foreach ($skillTemplates ?? [] as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>" <?= $skId === (int) $st['id'] ? 'selected' : '' ?>>
                                        #<?= (int) $st['id'] ?> — <?= e($st['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input class="form-input" type="number" name="skill_level[]" value="<?= (int) ($sk[1] ?? 1) ?>" placeholder="Level">
                            <input class="form-input" type="number" name="skill_cd[]" value="<?= isset($sk[2]) ? (int) $sk[2] : '' ?>" placeholder="Cooldown ms (bỏ trống = mặc định)">
                            <button type="button" class="btn btn--danger js-remove-row">&times;</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn--ghost" id="btn-add-skill">+ Thêm kỹ năng</button>

                <h3 style="margin-top:20px;">Lời thoại (mỗi dòng 1 câu)</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label class="form-label" for="t-start">Lúc xuất hiện</label>
                        <textarea id="t-start" class="form-input" rows="4" name="text_start_lines"><?= e(implode("\n", $textS)) ?></textarea>
                    </div>
                    <div>
                        <label class="form-label" for="t-mid">Trong lúc đánh</label>
                        <textarea id="t-mid" class="form-input" rows="4" name="text_mid_lines"><?= e(implode("\n", $textM)) ?></textarea>
                    </div>
                    <div>
                        <label class="form-label" for="t-end">Lúc bị hạ</label>
                        <textarea id="t-end" class="form-input" rows="4" name="text_end_lines"><?= e(implode("\n", $textE)) ?></textarea>
                    </div>
                </div>

                <h3 style="margin-top:20px;">Xuất hiện cùng (`appear_together_json`)</h3>
                <select class="form-input" name="appear_together[]" multiple size="6">
                    <?php foreach ($allBosses as $ob): if ((int) $ob['id'] === (int) $boss['id']) continue; ?>
                        <option value="<?= (int) $ob['id'] ?>" <?= in_array((int) $ob['id'], $together, true) ? 'selected' : '' ?>>
                            #<?= (int) $ob['id'] ?> — <?= e($ob['name']) ?> (<?= e($ob['code']) ?> · <?= e($ob['boss_group']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div style="font-size:.82em;opacity:.7;margin-top:4px;">Giữ Ctrl/Cmd để chọn hoặc bỏ chọn nhiều boss đi kèm.</div>

                <div style="margin-top:16px;text-align:right;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                </div>
            </div>
        </form>

        <!-- TAB 3: VẬT PHẨM RỚT (boss_drop_template) -->
        <?php if (!$isCreate): ?>
        <div class="admin-card" data-boss-pane="drops" <?= $activeTab !== 'drops' ? 'hidden' : '' ?>>
            <h3 style="margin-top:0;">Vật phẩm rớt (`boss_drop_template`)</h3>
            <p style="margin-top:-6px;font-size:.88em;opacity:.75;">
                <code>FREE</code> = xét độc lập từng dòng · Cùng tên nhóm khác (vd: <code>NR_5_7</code>, <code>MAIN</code>) = bốc tối đa 1 dòng theo <code>rate_pct</code>.
            </p>

            <div style="overflow-x:auto;margin-bottom:18px;">
                <table class="admin-table" style="width:100%;">
                    <thead>
                        <tr>
                            <th>Nhóm</th>
                            <th>Vật phẩm</th>
                            <th>SL / Đống</th>
                            <th>Tỷ lệ</th>
                            <th>Option [id,min,max,rate%]</th>
                            <th>Quyền nhặt</th>
                            <th style="text-align:center;">Bật</th>
                            <th style="text-align:right;white-space:nowrap;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($drops)): ?>
                        <tr><td colspan="8" style="text-align:center;padding:18px;opacity:.7;">Boss này chưa có dòng rớt đồ nào.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($drops as $d):
                        $dActive = (int) $d['is_active'] === 1;
                    ?>
                        <tr>
                            <td><span class="badge"><?= e($d['group_code']) ?></span></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <?php if (!empty($d['item_icon_id'])): ?>
                                        <img src="<?= e($iconBase . (int) $d['item_icon_id']) ?>" alt="" width="28" height="28" style="image-rendering:pixelated;">
                                    <?php endif; ?>
                                    <div>
                                        <div><strong>#<?= (int) $d['item_id'] ?></strong> <?= e($d['item_name'] ?? 'Item') ?></div>
                                        <?php if (!empty($d['note'])): ?>
                                            <div style="font-size:.8em;opacity:.7;"><?= e($d['note']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:.9em;">
                                <?= (int) $d['quantity_min'] === (int) $d['quantity_max']
                                    ? number_format((int) $d['quantity_min'])
                                    : number_format((int) $d['quantity_min']) . '–' . number_format((int) $d['quantity_max']) ?>
                                <?php if ((int) $d['drop_count'] > 1): ?>
                                    <span style="opacity:.75;">× <?= (int) $d['drop_count'] ?> đống</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e((string) $d['rate_pct']) ?>%</strong></td>
                            <td style="font-size:.82em;"><code><?= e((string) ($d['options_json'] ?? '—')) ?></code></td>
                            <td style="font-size:.85em;"><?= (int) $d['owner_only'] === 1 ? 'Người hạ' : 'Tự do' ?></td>
                            <td style="text-align:center;">
                                <form method="POST" action="<?= url('/admin/bosses/drops/' . (int) $d['id'] . '/toggle') ?>" style="display:inline;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/bosses') ?>">
                                    <button type="submit" class="badge <?= $dActive ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                        <?= $dActive ? 'Bật' : 'Tắt' ?>
                                    </button>
                                </form>
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <button type="button" class="btn btn--primary js-edit-drop" style="padding:3px 9px;font-size:.82em;"
                                        data-drop="<?= e(json_encode([
                                            'id'           => (int) $d['id'],
                                            'update_url'   => url('/admin/bosses/drops/' . (int) $d['id'] . '/update'),
                                            'group_code'   => (string) $d['group_code'],
                                            'item_id'      => (int) $d['item_id'],
                                            'item_name'    => (string) ($d['item_name'] ?? ''),
                                            'quantity_min' => (int) $d['quantity_min'],
                                            'quantity_max' => (int) $d['quantity_max'],
                                            'drop_count'   => (int) $d['drop_count'],
                                            'rate_pct'     => (string) $d['rate_pct'],
                                            'owner_only'   => (int) $d['owner_only'],
                                            'note'         => (string) ($d['note'] ?? ''),
                                            'is_active'    => (int) $d['is_active'],
                                            'options'      => json_decode((string) ($d['options_json'] ?? '[]'), true) ?: [],
                                        ], JSON_UNESCAPED_UNICODE)) ?>">Sửa</button>
                                <form method="POST" action="<?= url('/admin/bosses/drops/' . (int) $d['id'] . '/delete') ?>" style="display:inline;" data-boss-confirm="Xóa dòng drop #<?= (int) $d['id'] ?>?" data-boss-confirm-title="Xác nhận xóa dòng drop">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/bosses') ?>">
                                    <button type="submit" class="btn btn--danger" style="padding:3px 9px;font-size:.82em;">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Thêm nhanh bộ 13 món Thần Linh (#555..#567) -->
            <form method="POST" action="<?= url('/admin/bosses/' . (int) $boss['id'] . '/drops/than-linh') ?>"
                  style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;padding:10px 12px;border-radius:10px;background:rgba(255,140,0,.08);border:1px solid rgba(255,140,0,.22);">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/bosses') ?>">
                <span style="font-size:.86em;"><strong>Thêm nhanh bộ Thần Linh</strong> (13 món <code>#555–#567</code>, chia tỷ lệ chuẩn Áo/Quần/Găng/Giày/Nhẫn):</span>
                <input class="form-input" type="text" name="group_code" value="THAN_LINH" style="width:120px;padding:5px 8px;font-size:.85em;" title="Tên nhóm (group_code)">
                <input class="form-input" type="number" step="0.01" min="0.13" max="100" name="total_pct" value="2.00" style="width:82px;padding:5px 8px;font-size:.85em;" title="Tổng tỷ lệ % của cả bộ">
                <span style="font-size:.85em;opacity:.8;">%</span>
                <button type="submit" class="btn btn--primary" style="padding:5px 12px;font-size:.85em;">+ Thêm bộ Thần Linh</button>
            </form>

            <!-- Form thêm / sửa dòng drop -->
            <form id="boss-drop-form" method="POST"
                  action="<?= url('/admin/bosses/' . (int) $boss['id'] . '/drops') ?>"
                  data-create-url="<?= e(url('/admin/bosses/' . (int) $boss['id'] . '/drops')) ?>"
                  style="border-top:1px solid rgba(255,255,255,.1);padding-top:14px;">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/bosses') ?>">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:8px;">
                    <h4 id="drop-form-title" style="margin:0;">+ Thêm dòng vật phẩm rớt</h4>
                    <button type="button" id="btn-cancel-edit-drop" class="btn btn--ghost" hidden style="padding:3px 10px;font-size:.82em;">Hủy sửa</button>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
                    <div>
                        <label class="form-label" for="d-group">Nhóm (`group_code`)</label>
                        <input id="d-group" class="form-input" type="text" name="group_code" value="FREE" required>
                    </div>
                    <div style="position:relative;">
                        <label class="form-label" for="d-item-search">Tìm vật phẩm</label>
                        <input id="d-item-search" class="form-input" type="text" placeholder="Gõ tên hoặc ID...">
                        <div id="d-item-results" hidden style="position:absolute;z-index:20;left:0;right:0;top:100%;max-height:220px;overflow:auto;background:#1e222b;border:1px solid rgba(255,255,255,.15);border-radius:8px;"></div>
                    </div>
                    <div>
                        <label class="form-label" for="d-item-id">Item ID</label>
                        <input id="d-item-id" class="form-input" type="number" name="item_id" min="0" required>
                    </div>
                    <div>
                        <label class="form-label" for="d-rate">Tỷ lệ (%)</label>
                        <input id="d-rate" class="form-input" type="number" step="0.01" min="0.01" max="100" name="rate_pct" value="100.00" required>
                    </div>
                    <div>
                        <label class="form-label" for="d-qmin">SL min</label>
                        <input id="d-qmin" class="form-input" type="number" min="1" name="quantity_min" value="1" required>
                    </div>
                    <div>
                        <label class="form-label" for="d-qmax">SL max</label>
                        <input id="d-qmax" class="form-input" type="number" min="1" name="quantity_max" value="1" required>
                    </div>
                    <div>
                        <label class="form-label" for="d-count">Số đống</label>
                        <input id="d-count" class="form-input" type="number" min="1" max="255" name="drop_count" value="1">
                    </div>
                    <div>
                        <label class="form-label" for="d-owner">Quyền nhặt</label>
                        <select id="d-owner" class="form-input" name="owner_only">
                            <option value="1">1 — Người hạ</option>
                            <option value="0">0 — Tự do</option>
                        </select>
                    </div>
                    <div style="grid-column:span 2;">
                        <label class="form-label" for="d-note">Ghi chú</label>
                        <input id="d-note" class="form-input" type="text" name="note" maxlength="120" placeholder="VD: Cải trang Fide Vàng (HSD 20 ngày)">
                    </div>
                </div>

                <div style="margin-top:12px;">
                    <label class="form-label">Option gắn thêm (không bắt buộc — <code>[option_id, min, max, rate%]</code> · để trống hoặc 100 = chắc chắn có)</label>
                    <div id="opt-rows-wrap" style="display:flex;flex-direction:column;gap:6px;margin-bottom:6px;"></div>
                    <button type="button" class="btn btn--ghost" id="btn-add-opt">+ Thêm option</button>
                </div>

                <div style="margin-top:14px;text-align:right;">
                    <button type="submit" id="drop-form-submit" class="btn btn--primary">+ Lưu dòng rớt đồ</button>
                </div>
            </form>

            <!-- KHỐI CHỈ XEM: VẬT PHẨM NHIỆM VỤ LIÊN QUAN (Single Source of Truth tại task_sub_template) -->
            <div style="border-top:1px solid rgba(255,255,255,.1);margin-top:20px;padding-top:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px;">
                    <h4 style="margin:0;">Vật phẩm nhiệm vụ liên quan (chỉ xem — <code>task_sub_template</code>)</h4>
                    <a href="<?= e(url('/admin/tasks')) ?>" class="btn btn--ghost" style="padding:4px 10px;font-size:.82em;">Sửa bên Nhiệm vụ &rarr;</a>
                </div>
                <?php if (empty($relatedQuestDrops)): ?>
                    <p style="margin:0;font-size:.86em;opacity:.7;">Boss này hiện không gắn vật phẩm nhiệm vụ nào trong <code>task_sub_template</code>.</p>
                <?php else: ?>
                    <p style="margin:0 0 8px;font-size:.84em;opacity:.75;">Tỷ lệ đồ nhiệm vụ chỉ lưu duy nhất ở <code>task_sub_template</code> để tránh lệch giữa 2 bảng.</p>
                    <div style="overflow-x:auto;">
                        <table class="admin-table" style="width:100%;">
                            <thead>
                                <tr>
                                    <th>Nhiệm vụ</th>
                                    <th>Vật phẩm</th>
                                    <th>Tỷ lệ</th>
                                    <th>Map áp dụng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatedQuestDrops as $qd): ?>
                                    <tr>
                                        <td>
                                            <div><strong>NV #<?= (int) $qd['task_main_id'] ?> · Bước <?= (int) $qd['step'] ?></strong></div>
                                            <div style="font-size:.82em;opacity:.75;"><?= e($qd['sub_name']) ?></div>
                                        </td>
                                        <td>
                                            <div style="display:flex;align-items:center;gap:8px;">
                                                <?php if (!empty($qd['item_icon_id'])): ?>
                                                    <img src="<?= e($iconBase . (int) $qd['item_icon_id']) ?>" alt="" width="24" height="24" style="image-rendering:pixelated;">
                                                <?php endif; ?>
                                                <span><strong>#<?= (int) $qd['item_id'] ?></strong> <?= e($qd['item_name'] ?: 'Item') ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <strong><?= e(number_format((float) $qd['drop_rate_pct'], 2)) ?>%</strong>
                                            <span style="font-size:.8em;opacity:.65;">(<code><?= e((string) $qd['raw_drop_rate']) ?></code>)</span>
                                        </td>
                                        <td style="font-size:.82em;opacity:.8;">
                                            <?= !empty($qd['map_ids']) ? e(implode(', ', $qd['map_ids'])) : 'Mọi map' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- CỘT PHẢI: KHUNG PREVIEW PART SỐNG (ĐỨNG/CHẠY/NHẢY/ĐÁNH/GỒNG/LẬT) -->
    <aside class="admin-card" style="position:sticky;top:16px;text-align:center;">
        <h4 style="margin-top:0;margin-bottom:8px;">Xem trước Part Boss</h4>
        <div style="background:#0f131a;border-radius:12px;padding:12px;margin-bottom:10px;">
            <canvas id="boss-part-canvas" width="240" height="220" style="width:100%;height:auto;image-rendering:pixelated;"></canvas>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-bottom:8px;">
            <button type="button" class="btn btn--primary js-pose-btn" data-pose="stand" style="padding:4px 9px;font-size:.82em;">Đứng</button>
            <button type="button" class="btn btn--ghost js-pose-btn" data-pose="run" style="padding:4px 9px;font-size:.82em;">Chạy</button>
            <button type="button" class="btn btn--ghost js-pose-btn" data-pose="jump" style="padding:4px 9px;font-size:.82em;">Nhảy</button>
            <button type="button" class="btn btn--ghost js-pose-btn" data-pose="attack" style="padding:4px 9px;font-size:.82em;">Đánh</button>
            <button type="button" class="btn btn--ghost js-pose-btn" data-pose="charge" style="padding:4px 9px;font-size:.82em;">Gồng</button>
            <button type="button" class="btn btn--ghost" id="btn-boss-flip" style="padding:4px 9px;font-size:.82em;">Lật hướng</button>
        </div>
        <div id="boss-part-caption" style="font-size:.82em;opacity:.75;">Head / Body / Leg</div>
    </aside>
</div>

<script type="application/json" id="boss-form-options-data"><?= json_encode([
    'skills'  => $skillTemplates ?? [],
    'options' => $optionTemplates ?? [],
], JSON_UNESCAPED_UNICODE) ?></script>