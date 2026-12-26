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
                            <th class="u-text-center">Bật</th>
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
                                        <?= \App\Services\InlineIconSheet::render((int) $d['item_icon_id'], (string) ($d['item_name'] ?? 'Item'), 28) ?>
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
                                    <span class="u-muted">× <?= (int) $d['drop_count'] ?> đống</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e((string) $d['rate_pct']) ?>%</strong></td>
                            <td style="font-size:.82em;"><code><?= e((string) ($d['options_json'] ?? '—')) ?></code></td>
                            <td style="font-size:.85em;"><?= (int) $d['owner_only'] === 1 ? 'Người hạ' : 'Tự do' ?></td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= url('/admin/bosses/drops/' . (int) $d['id'] . '/toggle') ?>" class="u-inline">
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
                                <form method="POST" action="<?= url('/admin/bosses/drops/' . (int) $d['id'] . '/delete') ?>" class="u-inline" data-boss-confirm="Xóa dòng drop #<?= (int) $d['id'] ?>?" data-boss-confirm-title="Xác nhận xóa dòng drop">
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

                <div class="u-mt-md">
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
                    <div class="table-wrap">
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
                                                    <?= \App\Services\InlineIconSheet::render((int) $qd['item_icon_id'], (string) ($qd['item_name'] ?: 'Item'), 24) ?>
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
