<?php
$formAction   = $isCreate ? url('/admin/npcs') : url('/admin/npcs/' . (int) $npc['id'] . '/update');
$partBase     = url('/admin/items/part-preview');
$iconBase     = url('/admin/items/icon/x2/');
$prevNpc      = $adjacentNpcs['prev'] ?? null;
$nextNpc      = $adjacentNpcs['next'] ?? null;
$navReturnAmp = ($returnUrl ?? '/admin/npcs') !== '/admin/npcs' ? '&return_url=' . rawurlencode((string) $returnUrl) : '';
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:12px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <a href="<?= e(url($returnUrl ?? '/admin/npcs')) ?>" class="btn btn--ghost">&larr; Danh sách NPC</a>
        <?php if (!$isCreate): ?>
            <?php if ($prevNpc): ?>
                <a class="btn btn--ghost js-ns-nav" data-base="/admin/npcs/<?= (int) $prevNpc['id'] ?>/edit" data-return-amp="<?= e($navReturnAmp) ?>"
                   href="<?= e(url('/admin/npcs/' . (int) $prevNpc['id'] . '/edit?tab=' . urlencode($activeTab) . $navReturnAmp)) ?>"
                   title="#<?= (int) $prevNpc['id'] ?> — <?= e($prevNpc['name']) ?>">&lsaquo; #<?= (int) $prevNpc['id'] ?></a>
            <?php endif; ?>
            <?php if ($nextNpc): ?>
                <a class="btn btn--ghost js-ns-nav" data-base="/admin/npcs/<?= (int) $nextNpc['id'] ?>/edit" data-return-amp="<?= e($navReturnAmp) ?>"
                   href="<?= e(url('/admin/npcs/' . (int) $nextNpc['id'] . '/edit?tab=' . urlencode($activeTab) . $navReturnAmp)) ?>"
                   title="#<?= (int) $nextNpc['id'] ?> — <?= e($nextNpc['name']) ?>">#<?= (int) $nextNpc['id'] ?> &rsaquo;</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:8px;">
        <button type="button" class="btn <?= $activeTab === 'info' ? 'btn--primary' : 'btn--ghost' ?>" data-ns-tab="info">1. Thông tin và Part</button>
        <?php if (!$isCreate): ?>
            <button type="button" class="btn <?= $activeTab === 'maps' ? 'btn--primary' : 'btn--ghost' ?>" data-ns-tab="maps">2. Map xuất hiện (<?= count($relatedMaps) ?>)</button>
            <button type="button" class="btn <?= $activeTab === 'shops' ? 'btn--primary' : 'btn--ghost' ?>" data-ns-tab="shops">3. Shop (<?= count($relatedShops) ?>)</button>
        <?php endif; ?>
    </div>
</div>

<div id="ns-npc-editor-root" data-part-base="<?= e($partBase) ?>" data-icon-base="<?= e($iconBase) ?>"
     style="display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:18px;align-items:start;">
    <div>
        <form method="POST" action="<?= e($formAction) ?>">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="_tab" id="ns-active-tab-input" value="<?= e($activeTab) ?>">
            <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/npcs') ?>">

            <div class="admin-card" data-ns-pane="info" <?= $activeTab !== 'info' ? 'hidden' : '' ?>>
                <h3 style="margin-top:0;">Thông tin và Ngoại hình NPC</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                    <div>
                        <label class="form-label" for="n-id">ID NPC</label>
                        <input id="n-id" class="form-input" type="number" name="id" value="<?= (int) $npc['id'] ?>" <?= $isCreate ? 'required' : 'readonly' ?>>
                    </div>
                    <div>
                        <label class="form-label" for="n-name">Tên NPC</label>
                        <input id="n-name" class="form-input" type="text" name="name" maxlength="50" value="<?= e($npc['name']) ?>" required>
                    </div>
                    <div>
                        <label class="form-label" for="n-avatar">Avatar Icon ID</label>
                        <div class="u-flex u-gap-sm u-items-center">
                            <input id="n-avatar" class="form-input" type="number" name="avatar" min="0" value="<?= (int) $npc['avatar'] ?>">
                            <img id="n-avatar-preview" src="<?= (int) $npc['avatar'] > 0 ? e($iconBase . (int) $npc['avatar']) : '' ?>" alt="Avatar NPC" width="34" height="34" style="image-rendering:pixelated;border-radius:6px;background:rgba(255,255,255,.05);<?= (int) $npc['avatar'] > 0 ? '' : 'display:none;' ?>">
                        </div>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px;">
                    <div>
                        <label class="form-label" for="n-head">Head Part</label>
                        <input id="n-head" class="form-input" type="number" name="head" value="<?= (int) $npc['head'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="n-body">Body Part</label>
                        <input id="n-body" class="form-input" type="number" name="body" value="<?= (int) $npc['body'] ?>">
                    </div>
                    <div>
                        <label class="form-label" for="n-leg">Leg Part</label>
                        <input id="n-leg" class="form-input" type="number" name="leg" value="<?= (int) $npc['leg'] ?>">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-top:14px;">
                    <div>
                        <label class="form-label" for="n-layer-mode">Thứ tự lớp vẽ (Layer Mode)</label>
                        <?php $curLayerMode = (int) ($npc['layer_mode'] ?? 1); ?>
                        <select id="n-layer-mode" class="form-input" name="layer_mode">
                            <option value="1" <?= $curLayerMode !== 0 ? 'selected' : '' ?>>Thân trên cùng (Mặc định NRO)</option>
                            <option value="0" <?= $curLayerMode === 0 ? 'selected' : '' ?>>Đầu trên cùng</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="n-render-type">Kiểu hiển thị</label>
                        <select id="n-render-type" class="form-input" name="render_type">
                            <?php foreach ($renderTypes ?? [] as $rk => $rl): ?>
                                <option value="<?= e((string) $rk) ?>" <?= ((string) ($npc['render_type'] ?? 'character')) === $rk ? 'selected' : '' ?>><?= e((string) $rl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="n-spawn-scope">Phạm vi xuất hiện</label>
                        <select id="n-spawn-scope" class="form-input" name="spawn_scope">
                            <?php foreach ($spawnScopes ?? [] as $sk => $sl): ?>
                                <option value="<?= e((string) $sk) ?>" <?= ((string) ($npc['spawn_scope'] ?? 'global')) === $sk ? 'selected' : '' ?>><?= e((string) $sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="n-event-code">Sự kiện gắn kèm</label>
                        <select id="n-event-code" class="form-input" name="event_code">
                            <option value="">Không gắn sự kiện</option>
                            <?php $curEv = (string) ($npc['event_code'] ?? ''); $foundEv = false; ?>
                            <?php foreach ($events ?? [] as $ev): ?>
                                <?php $evName = (string) $ev['name']; if ($evName === $curEv) { $foundEv = true; } ?>
                                <option value="<?= e($evName) ?>" <?= $curEv === $evName ? 'selected' : '' ?>>
                                    <?= e((string) $ev['title'] !== '' ? $ev['title'] : $evName) ?> (<?= (int) $ev['is_active'] === 1 ? 'Bật' : 'Tắt' ?>)
                                </option>
                            <?php endforeach; ?>
                            <?php if ($curEv !== '' && !$foundEv): ?>
                                <option value="<?= e($curEv) ?>" selected><?= e($curEv) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div id="n-static-icons-section" style="margin-top:14px;padding:12px;border-radius:10px;border:1px solid var(--border-strong);background:rgba(255,255,255,.02);">
                    <input type="hidden" id="n-icon-ids-json" name="icon_ids_json" value="<?= e((string) ($npc['icon_ids_json'] ?? '')) ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                        <label class="form-label" style="margin:0;">Ảnh tĩnh trên map (<code>icon_ids_json</code>)</label>
                        <button type="button" id="n-add-static-icon-btn" class="btn btn--ghost btn--xs">+ Thêm ảnh</button>
                    </div>
                    <div id="n-static-icons-list" style="display:flex;flex-direction:column;gap:8px;"></div>
                    <p class="u-muted u-text-xs" style="margin:8px 0 0;">
                        Dùng cho NPC <code>static_icon</code> (1 ảnh như Rương đồ <code>[265]</code>, hoặc nhiều ảnh theo thứ tự giai đoạn như Dưa hấu <code>[4669, 4670, 4671, 4672]</code>). Để trống nếu là NPC người bình thường.
                    </p>
                </div>
                <div style="margin-top:14px;">
                    <label class="form-label" for="n-note">Ghi chú quản trị</label>
                    <input id="n-note" class="form-input" type="text" name="note" maxlength="255" value="<?= e((string) ($npc['note'] ?? '')) ?>" placeholder="Ghi chú nội bộ (không gửi xuống client)...">
                </div>
                <div style="margin-top:16px;text-align:right;">
                    <button class="btn btn--primary" type="submit">Lưu thay đổi</button>
                </div>
            </div>
        </form>

        <?php if (!$isCreate): ?>
        <div class="admin-card" data-ns-pane="maps" <?= $activeTab !== 'maps' ? 'hidden' : '' ?>>
            <h3 style="margin-top:0;">Các bản đồ đang đặt NPC này (<code>map_npcs</code>)</h3>
            <?php if (empty($relatedMaps)): ?>
                <p class="u-muted">Chưa thấy NPC này xuất hiện trong <code>map_npcs</code>.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Bản đồ</th>
                                <th class="u-text-center">Tọa độ (X, Y)</th>
                                <th>Sự kiện</th>
                                <th class="u-text-center">Trạng thái</th>
                                <th class="u-text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($relatedMaps as $m):
                            $isPlActive = (int) ($m['is_active'] ?? 1) === 1;
                            $plId = (int) ($m['placement_id'] ?? 0);
                            $mId = (int) ($m['map_id'] ?? 0);
                            $mEv = (string) ($m['event_code'] ?? '');
                        ?>
                            <tr class="<?= $isPlActive ? '' : 'u-opacity-dim' ?>">
                                <td>
                                    <code>#<?= $mId ?></code>
                                    <strong><?= e((string) $m['map_name']) ?></strong>
                                </td>
                                <td class="u-text-center tabular">(<?= (int) $m['x'] ?>, <?= (int) $m['y'] ?>)</td>
                                <td>
                                    <?php if ($mEv !== ''): ?>
                                        <span class="badge badge--orange"><?= e($mEv) ?></span>
                                    <?php else: ?>
                                        <span class="u-muted u-text-xs">Kế thừa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="u-text-center">
                                    <form method="POST" action="<?= e(url('/admin/npcs/map-placements/' . $plId . '/toggle')) ?>" class="u-inline">
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="return_url" value="<?= e($returnUrl ?? '/admin/npcs') ?>">
                                        <button type="submit" class="badge <?= $isPlActive ? 'badge--green' : 'badge--red' ?>" style="border:0;cursor:pointer;">
                                            <?= $isPlActive ? 'Đang hiện' : 'Đang ẩn' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="u-text-right u-nowrap">
                                    <a class="btn btn--ghost btn--sm" href="<?= e(url('/admin/maps/' . $mId . '/edit?tab=npcs')) ?>">Mở map &rarr;</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card" data-ns-pane="shops" <?= $activeTab !== 'shops' ? 'hidden' : '' ?>>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 style="margin:0;">Shop gắn với NPC này</h3>
                <a class="btn btn--primary btn--sm" href="<?= e(url('/admin/shops?npc_id=' . (int) $npc['id'])) ?>">+ Mở / Tạo shop</a>
            </div>
            <?php if (empty($relatedShops)): ?>
                <p class="u-muted">NPC này chưa có shop nào.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table" style="width:100%;">
                        <thead><tr><th>Shop ID</th><th>Tag</th><th>Loại</th><th class="u-text-center">Tab / Món</th><th class="u-text-right">Thao tác</th></tr></thead>
                        <tbody>
                        <?php foreach ($relatedShops as $s): ?>
                            <tr>
                                <td><code>#<?= (int) $s['id'] ?></code></td>
                                <td><strong><?= e((string) $s['tag_name']) ?></strong></td>
                                <td><?= (int) $s['type_shop'] ?></td>
                                <td class="u-text-center"><?= (int) $s['tab_count'] ?> tab · <?= (int) $s['item_count'] ?> món</td>
                                <td class="u-text-right">
                                    <a class="btn btn--primary btn--sm" href="<?= e(url('/admin/shops/' . (int) $s['id'])) ?>">Mở shop</a>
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

    <aside class="admin-card" style="position:sticky;top:16px;text-align:center;">
        <h4 style="margin-top:0;margin-bottom:8px;">Xem trước Part NPC</h4>
        <div style="background:#0f131a;border-radius:12px;padding:12px;margin-bottom:10px;">
            <canvas id="ns-part-canvas" width="240" height="220" style="width:100%;height:auto;image-rendering:pixelated;"></canvas>
        </div>
        <div id="ns-pose-controls" style="display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-bottom:8px;">
            <button type="button" class="btn btn--primary js-ns-pose" data-pose="stand" style="padding:4px 9px;font-size:.82em;">Đứng</button>
            <button type="button" class="btn btn--ghost js-ns-pose" data-pose="run" style="padding:4px 9px;font-size:.82em;">Chạy</button>
            <button type="button" class="btn btn--ghost" id="btn-ns-flip" style="padding:4px 9px;font-size:.82em;">Lật hướng</button>
        </div>
        <div id="ns-static-frame-controls" hidden style="display:none;align-items:center;justify-content:center;gap:8px;margin-bottom:8px;">
            <button type="button" class="btn btn--ghost btn--xs" id="btn-ns-static-prev" aria-label="Giai đoạn trước">&larr;</button>
            <span id="ns-static-frame-label" class="u-text-xs tabular">Giai đoạn 1 / 1</span>
            <button type="button" class="btn btn--ghost btn--xs" id="btn-ns-static-next" aria-label="Giai đoạn sau">&rarr;</button>
        </div>
        <div id="ns-part-caption" style="font-size:.82em;opacity:.75;">Head / Body / Leg</div>
    </aside>
</div>