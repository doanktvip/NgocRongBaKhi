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

            <?php require __DIR__ . '/_basic.php'; ?>
            <?php require __DIR__ . '/_skills.php'; ?>
        </form>

        <?php require __DIR__ . '/_drops.php'; ?>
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
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
