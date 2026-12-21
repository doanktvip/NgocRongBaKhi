<?php
$formAction = $isCreate ? url('/admin/recipes') : url('/admin/recipes/' . (int) $recipe['id'] . '/update');
$npcIds = json_decode((string) ($recipe['npc_ids_json'] ?? '[]'), true);
$npcIds = is_array($npcIds) ? array_map('intval', $npcIds) : [];
$mapIds = json_decode((string) ($recipe['map_ids_json'] ?? '[]'), true);
$mapIds = is_array($mapIds) ? array_map('intval', $mapIds) : [];

$tiersData = [];
foreach ($recipe['tiers'] ?? [] as $t) {
    $mats = json_decode((string) ($t['materials_json'] ?? '[]'), true);
    $res  = json_decode((string) ($t['results_json'] ?? '[]'), true);
    $fp   = json_decode((string) ($t['fail_penalty_json'] ?? 'null'), true);
    $tiersData[] = [
        'tier'         => (int) ($t['tier'] ?? 1),
        'label'        => (string) ($t['label'] ?? 'Mặc định'),
        'gold_cost'    => (int) ($t['gold_cost'] ?? 0),
        'gem_cost'     => (int) ($t['gem_cost'] ?? 0),
        'ruby_cost'    => (int) ($t['ruby_cost'] ?? 0),
        'success_rate' => (float) ($t['success_rate'] ?? 100),
        'materials'    => is_array($mats) ? $mats : [],
        'results'      => is_array($res) ? $res : [],
        'fail_penalty' => is_array($fp) ? $fp : ['keep_base_item' => true, 'downgrade_to' => null, 'note' => ''],
        'extra_raw'    => (string) ($t['extra_json'] ?? ''),
    ];
}
?>

<div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-md">
    <a href="<?= e(url('/admin/recipes')) ?>" class="btn btn--ghost">&larr; Danh sách công thức</a>
</div>

<form id="recipe-editor-form" method="POST" action="<?= e($formAction) ?>" class="card" data-search-url="<?= e(url('/admin/items/search')) ?>">
    <?= \App\Core\Csrf::field() ?>

    <h2 class="card__title">Thông tin chung</h2>
    <div class="grid grid--3" style="gap: 10px;">
        <div class="form-group">
            <label class="form-label" for="r-code">Mã code (duy nhất)</label>
            <input id="r-code" class="form-input" type="text" name="code" maxlength="64" required value="<?= e((string) $recipe['code']) ?>" placeholder="nang_cap_bong_tai_c2">
        </div>
        <div class="form-group">
            <label class="form-label" for="r-name">Tên công thức</label>
            <input id="r-name" class="form-input" type="text" name="name" maxlength="120" required value="<?= e((string) $recipe['name']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="r-group">Nhóm (group_code)</label>
            <input id="r-group" class="form-input" type="text" name="group_code" maxlength="40" value="<?= e((string) ($recipe['group_code'] ?? 'general')) ?>" placeholder="bong_tai, pha_le, trang_bi...">
        </div>
        <div class="form-group">
            <label class="form-label" for="r-type">Loại công thức</label>
            <select id="r-type" class="form-input" name="recipe_type">
                <?php foreach (['single' => 'Đơn (1 bậc)', 'tiered' => 'Nhiều bậc', 'random_option' => 'Quay chỉ số', 'decompose' => 'Phân rã', 'exchange' => 'Trao đổi'] as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= ($recipe['recipe_type'] ?? 'single') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="r-planet">Hành tinh</label>
            <select id="r-planet" class="form-input" name="planet_filter">
                <option value="-1" <?= (int) ($recipe['planet_filter'] ?? -1) === -1 ? 'selected' : '' ?>>Mọi hành tinh</option>
                <option value="0" <?= (int) ($recipe['planet_filter'] ?? -1) === 0 ? 'selected' : '' ?>>Trái Đất</option>
                <option value="1" <?= (int) ($recipe['planet_filter'] ?? -1) === 1 ? 'selected' : '' ?>>Namec</option>
                <option value="2" <?= (int) ($recipe['planet_filter'] ?? -1) === 2 ? 'selected' : '' ?>>Xayda</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="r-active">Trạng thái và Thứ tự</label>
            <div class="u-flex u-gap-xs">
                <select id="r-active" class="form-input" name="is_active">
                    <option value="1" <?= (int) ($recipe['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Đang bật</option>
                    <option value="0" <?= (int) ($recipe['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Tạm ẩn</option>
                </select>
                <input class="form-input tabular" type="number" name="sort_order" value="<?= (int) ($recipe['sort_order'] ?? 0) ?>" style="width: 80px;" title="Thứ tự">
            </div>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label" for="r-desc">Mô tả ngắn</label>
        <input id="r-desc" class="form-input" type="text" name="description" maxlength="300" value="<?= e((string) ($recipe['description'] ?? '')) ?>" placeholder="VD: Tối đa 8 sao, giữ nguyên vật phẩm gốc khi thất bại">
    </div>

    <div class="grid grid--2" style="gap: 10px;">
        <div class="form-group">
            <label class="form-label" for="r-npc-search">NPC thực hiện</label>
            <div id="r-npc-picker" style="position: relative; padding: 8px; border: 1px solid var(--border-strong); border-radius: 10px; background: var(--bg);">
                <div class="js-tp-chips u-flex u-flex-wrap u-gap-xs u-mb-xs"></div>
                <input id="r-npc-search" class="form-input js-tp-search" type="text" autocomplete="off" placeholder="Gõ tên hoặc ID NPC để thêm (VD: ba hat mit, 21)..." style="height: 34px;">
                <div class="js-tp-dropdown" hidden style="position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 40; max-height: 220px; overflow-y: auto; background: var(--surface); border: 1px solid var(--border-strong); border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.45);"></div>
                <div class="js-tp-inputs"></div>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label" for="r-map-search">Map thực hiện</label>
            <div id="r-map-picker" style="position: relative; padding: 8px; border: 1px solid var(--border-strong); border-radius: 10px; background: var(--bg);">
                <div class="js-tp-chips u-flex u-flex-wrap u-gap-xs u-mb-xs"></div>
                <input id="r-map-search" class="form-input js-tp-search" type="text" autocomplete="off" placeholder="Gõ tên hoặc ID Map để thêm (VD: aru, 42, sieu thi)..." style="height: 34px;">
                <div class="js-tp-dropdown" hidden style="position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 40; max-height: 220px; overflow-y: auto; background: var(--surface); border: 1px solid var(--border-strong); border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.45);"></div>
                <div class="js-tp-inputs"></div>
            </div>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label" for="r-req">requirements_json (tùy chọn)</label>
        <textarea id="r-req" class="form-input" name="requirements_json" rows="2" placeholder='{"min_power":1500000}'><?= e((string) ($recipe['requirements_json'] ?? '')) ?></textarea>
        <div id="r-req-error" class="form-error" hidden></div>
    </div>

    <hr style="border:0;border-top:1px solid var(--border);margin: 18px 0;">

    <div class="u-flex u-justify-between u-items-center u-flex-wrap u-gap-sm u-mb-sm">
        <h3 style="margin: 0;">Các bậc công thức (Tiers)</h3>
        <button type="button" id="btn-add-tier" class="btn btn--primary btn--sm">+ Thêm bậc</button>
    </div>

    <div id="recipe-tiers-wrap" class="u-flex" style="flex-direction: column; gap: 14px;"></div>
    <textarea id="recipe-tiers-json" name="tiers_json" hidden>[]</textarea>
    <div id="recipe-tiers-error" class="form-error" hidden></div>

    <div class="u-mt-md u-text-right">
        <button type="submit" class="btn btn--primary">Lưu công thức và Đồng bộ Game</button>
    </div>
</form>

<script type="application/json" id="recipe-builder-config"><?= json_encode([
    'tiers'           => $tiersData,
    'optionTemplates' => $optionTemplates ?? [],
    'itemNames'       => $itemNames ?? [],
    'npcOptions'      => $npcOptions ?? [],
    'mapOptions'      => $mapOptions ?? [],
    'selectedNpcIds'  => array_values(array_unique($npcIds)),
    'selectedMapIds'  => array_values(array_unique($mapIds)),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
