<?php
$iconBase   = url('/admin/items/icon/x2/');
$itemSearch = url('/admin/shops/items/search');
$baseOptUrl = url('/admin/shops/items/base-options');
$shopId     = (int) $shop['id'];
?>
<div id="ns-shop-editor-root" data-icon-base="<?= e($iconBase) ?>" data-item-search="<?= e($itemSearch) ?>" data-base-opt-url="<?= e($baseOptUrl) ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:10px;flex-wrap:wrap;">
        <a href="<?= url('/admin/shops') ?>" class="btn btn--ghost">&larr; Danh sách Shop</a>
        <a href="<?= e(url('/admin/npcs/' . (int) $shop['npc_id'] . '/edit?tab=shops')) ?>" class="btn btn--ghost">NPC #<?= (int) $shop['npc_id'] ?> (<?= e((string) ($shop['npc_name'] ?? '')) ?>) &rarr;</a>
    </div>

    <!-- TẦNG 1: THÔNG TIN SHOP -->
    <div class="admin-card" style="margin-bottom:16px;">
        <form method="POST" action="<?= url('/admin/shops/' . $shopId . '/update') ?>" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
            <?= \App\Core\Csrf::field() ?>
            <div style="min-width:210px;">
                <label class="form-label">NPC sở hữu</label>
                <select class="form-input" name="npc_id">
                    <?php foreach ($npcs as $n): ?>
                        <option value="<?= (int) $n['id'] ?>" <?= (int) $shop['npc_id'] === (int) $n['id'] ? 'selected' : '' ?>>#<?= (int) $n['id'] ?> — <?= e($n['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex:1;min-width:180px;">
                <label class="form-label">Tag name</label>
                <input class="form-input" type="text" name="tag_name" value="<?= e((string) $shop['tag_name']) ?>" required>
            </div>
            <div style="width:110px;">
                <label class="form-label">type_shop</label>
                <input class="form-input" type="number" name="type_shop" value="<?= (int) $shop['type_shop'] ?>">
            </div>
            <div style="width:130px;">
                <label class="form-label">Trạng thái</label>
                <select class="form-input" name="is_active">
                    <option value="1" <?= (int) ($shop['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>1 — Bật</option>
                    <option value="0" <?= (int) ($shop['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>0 — Tắt</option>
                </select>
            </div>
            <button class="btn btn--primary" type="submit">Lưu Shop</button>
        </form>
    </div>

    <!-- TẦNG 2: THANH TAB NGANG -->
    <div class="admin-card" style="margin-bottom:16px;">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px;">
            <?php foreach ($tabs as $t):
                $isActTab = $activeTab && (int) $activeTab['id'] === (int) $t['id'];
                $tabOn = (int) ($t['is_active'] ?? 1) === 1;
            ?>
                <a class="btn <?= $isActTab ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e(url('/admin/shops/' . $shopId . '?tab_id=' . (int) $t['id'])) ?>" style="<?= $tabOn ? '' : 'opacity:.55;' ?>">
                    <?= e(str_replace('<>', ' ', (string) $t['NAME'])) ?> (<?= (int) $t['item_count'] ?>)
                </a>
            <?php endforeach; ?>
            <form method="POST" action="<?= url('/admin/shops/' . $shopId . '/tabs') ?>" style="display:flex;gap:6px;margin-left:auto;align-items:center;">
                <?= \App\Core\Csrf::field() ?>
                <input class="form-input" type="text" name="name" placeholder="Tên tab mới (dùng <> xuống dòng)" style="width:220px;padding:6px 9px;" required>
                <button class="btn btn--primary" type="submit" style="padding:6px 11px;">+ Thêm Tab</button>
            </form>
        </div>

        <?php if ($activeTab):
            $tabId = (int) $activeTab['id'];
        ?>
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding-top:10px;border-top:1px solid rgba(255,255,255,.08);">
            <form method="POST" action="<?= url('/admin/shops/tabs/' . $tabId . '/update') ?>" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1;">
                <?= \App\Core\Csrf::field() ?>
                <span style="font-size:.82em;opacity:.7;">Tab #<?= $tabId ?>:</span>
                <input class="form-input" type="text" name="name" value="<?= e((string) $activeTab['NAME']) ?>" style="width:190px;padding:5px 8px;" required>
                <input class="form-input" type="number" name="sort_order" value="<?= (int) $activeTab['sort_order'] ?>" style="width:74px;padding:5px 8px;" title="sort_order">
                <select class="form-input" name="is_active" style="width:110px;padding:5px 8px;">
                    <option value="1" <?= (int) ($activeTab['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Hiện</option>
                    <option value="0" <?= (int) ($activeTab['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Ẩn</option>
                </select>
                <button class="btn btn--ghost" type="submit" style="padding:5px 10px;">Lưu Tab</button>
            </form>
            <form method="POST" action="<?= url('/admin/shops/tabs/' . $tabId . '/move') ?>" style="display:inline;">
                <?= \App\Core\Csrf::field() ?><input type="hidden" name="dir" value="up">
                <button class="btn btn--ghost" type="submit" style="padding:5px 9px;" title="Lên trước">&larr;</button>
            </form>
            <form method="POST" action="<?= url('/admin/shops/tabs/' . $tabId . '/move') ?>" style="display:inline;">
                <?= \App\Core\Csrf::field() ?><input type="hidden" name="dir" value="down">
                <button class="btn btn--ghost" type="submit" style="padding:5px 9px;" title="Xuống sau">&rarr;</button>
            </form>
            <form method="POST" action="<?= url('/admin/shops/tabs/' . $tabId . '/delete') ?>" style="display:inline;"
                  data-ns-confirm="Xóa tab #<?= $tabId ?> và toàn bộ món bán bên trong?" data-ns-confirm-title="Xác nhận xóa Tab">
                <?= \App\Core\Csrf::field() ?>
                <button class="btn btn--danger" type="submit" style="padding:5px 10px;">Xóa Tab</button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- TẦNG 3: MÓN BÁN TRONG TAB -->
    <?php if ($activeTab):
        $tabId = (int) $activeTab['id'];
    ?>
    <div class="admin-card">
        <div style="overflow-x:auto;margin-bottom:18px;">
            <table class="admin-table" style="width:100%;">
                <thead>
                    <tr>
                        <th style="width:70px;">Thứ tự</th>
                        <th>Vật phẩm</th>
                        <th style="text-align:center;">SL</th>
                        <th>Giá / Loại tiền</th>
                        <th>options_json (độc lập)</th>
                        <th style="text-align:center;">Mới</th>
                        <th style="text-align:center;">Bán</th>
                        <th style="text-align:right;white-space:nowrap;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:18px;opacity:.7;">Tab này chưa có món bán nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $it):
                    $itId = (int) $it['id'];
                    $opts = json_decode((string) ($it['options_json'] ?? '[]'), true) ?: [];
                ?>
                    <tr>
                        <td style="white-space:nowrap;">
                            <form method="POST" action="<?= url('/admin/shops/items/' . $itId . '/move') ?>" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?><input type="hidden" name="dir" value="up">
                                <button class="btn btn--ghost" type="submit" style="padding:2px 6px;font-size:.78em;">&uarr;</button>
                            </form>
                            <form method="POST" action="<?= url('/admin/shops/items/' . $itId . '/move') ?>" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?><input type="hidden" name="dir" value="down">
                                <button class="btn btn--ghost" type="submit" style="padding:2px 6px;font-size:.78em;">&darr;</button>
                            </form>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <?php if (!empty($it['item_icon_id'])): ?>
                                    <img src="<?= e($iconBase . (int) $it['item_icon_id']) ?>" alt="" width="28" height="28" style="image-rendering:pixelated;">
                                <?php endif; ?>
                                <div><strong>#<?= (int) $it['temp_id'] ?></strong> <?= e((string) ($it['item_name'] ?? 'Item')) ?></div>
                            </div>
                        </td>
                        <td style="text-align:center;"><?= number_format((int) ($it['quantity'] ?? 1)) ?></td>
                        <td style="font-size:.88em;">
                            <strong><?= number_format((int) $it['cost']) ?></strong>
                            <span style="opacity:.75;">(type <?= (int) $it['type_sell'] ?>)</span>
                            <?php if ((int) $it['icon_spec'] > 0): ?>
                                <img src="<?= e($iconBase . (int) $it['icon_spec']) ?>" alt="" width="16" height="16" style="vertical-align:middle;image-rendering:pixelated;">
                            <?php endif; ?>
                        </td>
                        <td style="font-size:.8em;"><code><?= e((string) ($it['options_json'] ?? '[]')) ?></code></td>
                        <td style="text-align:center;">
                            <form method="POST" action="<?= url('/admin/shops/items/' . $itId . '/toggle-new') ?>" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="badge <?= (int) $it['is_new'] === 1 ? 'badge--green' : '' ?>" style="border:0;cursor:pointer;"><?= (int) $it['is_new'] === 1 ? 'Mới' : '—' ?></button>
                            </form>
                        </td>
                        <td style="text-align:center;">
                            <form method="POST" action="<?= url('/admin/shops/items/' . $itId . '/toggle-sell') ?>" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="badge <?= (int) $it['is_sell'] === 1 ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;"><?= (int) $it['is_sell'] === 1 ? 'Bán' : 'Ẩn' ?></button>
                            </form>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button type="button" class="btn btn--primary js-edit-shop-item" style="padding:3px 9px;font-size:.82em;"
                                    data-item="<?= e(json_encode([
                                        'id'         => $itId,
                                        'update_url' => url('/admin/shops/items/' . $itId . '/update'),
                                        'temp_id'    => (int) $it['temp_id'],
                                        'item_name'  => (string) ($it['item_name'] ?? ''),
                                        'quantity'   => (int) ($it['quantity'] ?? 1),
                                        'cost'       => (int) $it['cost'],
                                        'type_sell'  => (int) $it['type_sell'],
                                        'icon_spec'  => (int) $it['icon_spec'],
                                        'is_new'     => (int) $it['is_new'],
                                        'is_sell'    => (int) $it['is_sell'],
                                        'options'    => $opts,
                                    ], JSON_UNESCAPED_UNICODE)) ?>">Sửa</button>
                            <form method="POST" action="<?= url('/admin/shops/items/' . $itId . '/delete') ?>" style="display:inline;"
                                  data-ns-confirm="Xóa món #<?= $itId ?> khỏi shop?" data-ns-confirm-title="Xác nhận xóa món">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn btn--danger" style="padding:3px 9px;font-size:.82em;">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form id="shop-item-form" method="POST"
              action="<?= url('/admin/shops/tabs/' . $tabId . '/items') ?>"
              data-create-url="<?= e(url('/admin/shops/tabs/' . $tabId . '/items')) ?>"
              style="border-top:1px solid rgba(255,255,255,.1);padding-top:14px;">
            <?= \App\Core\Csrf::field() ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h4 id="si-form-title" style="margin:0;">+ Thêm món vào tab</h4>
                <button type="button" id="btn-cancel-edit-si" class="btn btn--ghost" hidden style="padding:3px 10px;font-size:.82em;">Hủy sửa</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;">
                <div style="position:relative;">
                    <label class="form-label" for="si-search">Tìm vật phẩm</label>
                    <input id="si-search" class="form-input" type="text" placeholder="Gõ tên hoặc ID...">
                    <div id="si-results" hidden style="position:absolute;z-index:20;left:0;right:0;top:100%;max-height:220px;overflow:auto;background:#1e222b;border:1px solid rgba(255,255,255,.15);border-radius:8px;"></div>
                </div>
                <div>
                    <label class="form-label" for="si-temp-id">Item ID</label>
                    <input id="si-temp-id" class="form-input" type="number" name="temp_id" min="0" required>
                </div>
                <div>
                    <label class="form-label" for="si-qty">Số lượng mua</label>
                    <input id="si-qty" class="form-input" type="number" name="quantity" min="1" value="1" required>
                </div>
                <div>
                    <label class="form-label" for="si-cost">Giá bán (cost)</label>
                    <input id="si-cost" class="form-input" type="number" name="cost" min="0" value="0" required>
                </div>
                <div>
                    <label class="form-label" for="si-type-sell">Loại tiền</label>
                    <select id="si-type-sell" class="form-input" name="type_sell">
                        <?php foreach ($typeSells as $tsId => $tsLabel): ?>
                            <option value="<?= $tsId ?>" <?= $tsId === 1 ? 'selected' : '' ?>><?= e($tsLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="si-icon-spec">icon_spec</label>
                    <input id="si-icon-spec" class="form-input" type="number" name="icon_spec" min="0" value="0">
                </div>
                <div>
                    <label class="form-label" for="si-is-new">Nhãn Mới</label>
                    <select id="si-is-new" class="form-input" name="is_new"><option value="0">Không</option><option value="1">Mới</option></select>
                </div>
                <div>
                    <label class="form-label" for="si-is-sell">Trạng thái</label>
                    <select id="si-is-sell" class="form-input" name="is_sell"><option value="1">Đang bán</option><option value="0">Tạm ẩn</option></select>
                </div>
            </div>

            <div style="margin-top:12px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                    <label class="form-label" style="margin:0;">Option riêng (<code>options_json</code> — độc lập, <code>[id, min, max, rate%]</code>)</label>
                    <button type="button" class="btn btn--ghost" id="btn-load-base-opt" style="padding:3px 9px;font-size:.8em;">Lấy option gốc từ item_template_option</button>
                </div>
                <div id="si-opt-wrap" style="display:flex;flex-direction:column;gap:6px;margin-bottom:6px;"></div>
                <button type="button" class="btn btn--ghost" id="btn-add-si-opt">+ Thêm option</button>
            </div>
            <div style="margin-top:14px;text-align:right;">
                <button type="submit" id="si-form-submit" class="btn btn--primary">+ Lưu món bán</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script type="application/json" id="ns-shop-options-data"><?= json_encode(['options' => $optionTemplates ?? []], JSON_UNESCAPED_UNICODE) ?></script>