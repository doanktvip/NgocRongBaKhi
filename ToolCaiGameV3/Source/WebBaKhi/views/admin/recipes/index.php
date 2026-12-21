<div class="card u-mb-md">
    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-md u-mb-md">
        <div>
            <h2 class="card__title" id="recipe-form-title" style="margin-bottom: 4px;">Thêm công thức mới</h2>
            <p class="u-muted u-text-sm" style="margin: 0;">Mọi thay đổi sẽ tự xóa cache <code>/guide</code> và gọi hot-reload <code>/api/admin/reload/recipes</code> tới Game Server.</p>
        </div>
        <button type="button" id="btn-recipe-reset" class="btn btn--ghost btn--sm" hidden>Hủy sửa / Tạo mới</button>
    </div>

    <form id="recipe-form" method="POST" action="<?= e(url('/admin/recipes')) ?>" data-create-url="<?= e(url('/admin/recipes')) ?>" data-search-url="<?= e(url('/admin/items/search')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="grid grid--3" style="gap: 10px;">
            <div class="form-group">
                <label class="form-label" for="r-code">Mã code (duy nhất)</label>
                <input id="r-code" class="form-input" type="text" name="code" maxlength="64" required placeholder="nang_cap_bong_tai_c2">
            </div>
            <div class="form-group">
                <label class="form-label" for="r-name">Tên công thức</label>
                <input id="r-name" class="form-input" type="text" name="name" maxlength="120" required placeholder="Nâng cấp Bông tai Porata C2">
            </div>
            <div class="form-group">
                <label class="form-label" for="r-rate">Tỷ lệ thành công (%)</label>
                <input id="r-rate" class="form-input" type="number" name="success_rate" min="0" max="100" value="50" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="r-gold">Vàng</label>
                <input id="r-gold" class="form-input" type="number" name="gold_cost" min="0" value="0">
            </div>
            <div class="form-group">
                <label class="form-label" for="r-gem">Ngọc xanh</label>
                <input id="r-gem" class="form-input" type="number" name="gem_cost" min="0" value="0">
            </div>
            <div class="form-group">
                <label class="form-label" for="r-ruby">Hồng ngọc</label>
                <input id="r-ruby" class="form-input" type="number" name="ruby_cost" min="0" value="0">
            </div>
            <div class="form-group">
                <label class="form-label" for="r-result-search">Item kết quả</label>
                <div style="position: relative;">
                    <div class="u-flex u-gap-xs u-items-center">
                        <input id="r-result-search" class="form-input" type="text" autocomplete="off" placeholder="Gõ tên hoặc ID vật phẩm...">
                        <button type="button" id="r-result-clear" class="btn btn--ghost btn--sm" hidden title="Xóa chọn">&times;</button>
                    </div>
                    <input id="r-result" type="hidden" name="result_item_id" value="">
                    <div id="r-result-results" hidden style="position:absolute;z-index:20;left:0;right:0;top:100%;max-height:220px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;"></div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="r-npc">NPC</label>
                <select id="r-npc" class="form-input" name="npc_id">
                    <option value="">— Không gắn —</option>
                    <?php foreach ($npcOptions ?? [] as $npc): ?>
                        <option value="<?= (int) $npc['id'] ?>">#<?= (int) $npc['id'] ?> — <?= e((string) $npc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="r-map">Map</label>
                <select id="r-map" class="form-input" name="map_id">
                    <option value="">— Không gắn —</option>
                    <?php foreach ($mapOptions ?? [] as $mp): ?>
                        <option value="<?= (int) $mp['id'] ?>">#<?= (int) $mp['id'] ?> — <?= e((string) $mp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group u-mt-sm">
            <label class="form-label">Nguyên liệu (tìm nhanh từ Item Template)</label>
            <div class="u-flex u-gap-sm u-mb-xs" style="position: relative; max-width: 420px;">
                <input id="r-item-search" class="form-input" type="text" placeholder="Gõ tên hoặc ID vật phẩm để thêm...">
                <div id="r-item-results" hidden style="position:absolute;z-index:20;left:0;right:0;top:100%;max-height:220px;overflow:auto;background:var(--surface);border:1px solid var(--border-strong);border-radius:8px;"></div>
            </div>
            <div id="r-materials-wrap" class="u-flex" style="flex-direction: column; gap: 6px;"></div>
            <textarea id="r-materials-json" name="materials_json" hidden>[]</textarea>
        </div>

        <div class="grid grid--2" style="gap: 10px;">
            <div class="form-group">
                <label class="form-label" for="r-extra">extra_json (tùy chọn)</label>
                <textarea id="r-extra" class="form-input" name="extra_json" rows="2" placeholder='{"param_min":5,"param_max":15}'></textarea>
                <div id="r-extra-error" class="form-error" hidden></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="r-active">Trạng thái</label>
                <select id="r-active" class="form-input" name="is_active">
                    <option value="1">Đang bật</option>
                    <option value="0">Tạm ẩn</option>
                </select>
            </div>
        </div>

        <div class="u-mt-md u-text-right">
            <button type="submit" id="r-submit-btn" class="btn btn--primary">Lưu công thức &amp; Đồng bộ Game</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card__title">Danh sách công thức (<?= count($recipes) ?>)</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã code</th>
                    <th>Tên</th>
                    <th>Vàng / Ngọc / HN</th>
                    <th>Tỷ lệ</th>
                    <th class="u-text-center">Trạng thái</th>
                    <th class="u-text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recipes)): ?>
                    <tr><td colspan="6" class="u-text-center u-muted">Chưa có công thức nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($recipes as $r): ?>
                        <?php
                        $rid = (int) $r['id'];
                        $active = (int) ($r['is_active'] ?? 0) === 1;
                        $resultId = $r['result_item_id'] !== null ? (int) $r['result_item_id'] : null;
                        $resultName = ($resultId !== null && isset($itemNames[$resultId])) ? (string) $itemNames[$resultId] : '';
                        $payload = [
                            'update_url'       => url("/admin/recipes/{$rid}/update"),
                            'code'             => (string) $r['code'],
                            'name'             => (string) $r['name'],
                            'gold_cost'        => (int) $r['gold_cost'],
                            'gem_cost'         => (int) $r['gem_cost'],
                            'ruby_cost'        => (int) $r['ruby_cost'],
                            'success_rate'     => (int) $r['success_rate'],
                            'materials_json'   => (string) $r['materials_json'],
                            'result_item_id'   => $resultId,
                            'result_item_name' => $resultName,
                            'npc_id'           => $r['npc_id'],
                            'map_id'           => $r['map_id'],
                            'extra_json'       => (string) ($r['extra_json'] ?? ''),
                            'is_active'        => (int) $r['is_active'],
                        ];
                        ?>
                        <tr>
                            <td><code><?= e((string) $r['code']) ?></code></td>
                            <td><strong><?= e((string) $r['name']) ?></strong></td>
                            <td class="tabular">
                                <?= number_format((int) $r['gold_cost']) ?> V /
                                <?= number_format((int) $r['gem_cost']) ?> N /
                                <?= number_format((int) $r['ruby_cost']) ?> HN
                            </td>
                            <td class="tabular"><strong><?= (int) $r['success_rate'] ?>%</strong></td>
                            <td class="u-text-center">
                                <form method="POST" action="<?= e(url("/admin/recipes/{$rid}/toggle")) ?>" class="u-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="badge <?= $active ? 'badge--green' : 'badge--orange' ?>" style="border:0;cursor:pointer;">
                                        <?= $active ? 'Đang bật' : 'Tạm ẩn' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="u-text-right u-nowrap">
                                <button type="button" class="btn btn--primary btn--sm js-edit-recipe" data-recipe="<?= e((string) json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>">Sửa</button>
                                <form method="POST" action="<?= e(url("/admin/recipes/{$rid}/delete")) ?>" class="u-inline" data-confirm-title="Xác nhận xóa công thức" data-confirm="Xóa công thức <?= e((string) $r['code']) ?>?" data-confirm-danger="1">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn--danger btn--sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
