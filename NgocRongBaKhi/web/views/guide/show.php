<?php
$fmtNum = static fn (int|float $n): string => number_format((float) $n, 0, ',', '.');
$itemTypeLabels = [
    '0' => 'Áo',
    '1' => 'Quần',
    '2' => 'Găng',
    '3' => 'Giày',
    '4' => 'Rađa',
];
$renderItemChip = static function (string $name, int $iconId = 0, int $itemId = -1, ?int $qty = null, bool $isGroup = false, string $extraClass = '') use ($fmtNum): string {
    $safeName = e($name);
    $cls = 'guide-item-chip' . ($isGroup ? ' guide-item-chip--group' : '') . ($extraClass !== '' ? ' ' . $extraClass : '');
    $html = '<span class="' . $cls . '">';
    if ($isGroup) {
        $html .= '<span class="badge guide-item-chip__badge">Nhóm</span>';
    } elseif ($iconId > 0) {
        $html .= \App\Services\InlineIconSheet::render($iconId, $name, 22, 'guide-mat-icon');
    }
    $html .= '<span class="guide-item-chip__name">' . $safeName . '</span>';
    if ($qty !== null && $qty > 0) {
        $html .= '<span class="guide-item-chip__qty tabular">&times;' . $fmtNum($qty) . '</span>';
    }
    $html .= '</span>';
    return $html;
};
?>
<section class="guide-page">
    <div class="container">
        <nav class="guide-breadcrumb" aria-label="Đường dẫn">
            <a href="<?= e(url('/guide')) ?>">Cẩm nang</a>
            <span>/</span>
            <a href="<?= e(url('/guide?cat=' . rawurlencode((string) $guide['category_slug']))) ?>"><?= e((string) $guide['category_name']) ?></a>
            <span>/</span>
            <span><?= e((string) $guide['title']) ?></span>
        </nav>

        <article class="card guide-article">
            <header class="guide-article__head">
                <div class="guide-article__badges">
                    <span class="badge"><?= e((string) $guide['category_name']) ?></span>
                </div>
                <h1 class="guide-article__title"><?= e((string) $guide['title']) ?></h1>
                <?php if (!empty($guide['summary'])): ?>
                    <p class="guide-article__summary"><?= e((string) $guide['summary']) ?></p>
                <?php endif; ?>

                <div class="guide-meta-row">
                    <button type="button" class="btn btn--ghost btn--xs" id="btn-copy-guide-link">Copy link chia sẻ</button>
                </div>
            </header>

            <div class="guide-sections">
                <?php foreach ($sections as $sec): ?>
                    <?php $type = (string) ($sec['type'] ?? ''); ?>

                    <?php if ($type === 'callout'): ?>
                        <div class="guide-callout guide-callout--<?= e((string) ($sec['tone'] ?? 'info')) ?>">
                            <?php if (!empty($sec['title'])): ?>
                                <strong class="guide-callout__title"><?= e((string) $sec['title']) ?></strong>
                            <?php endif; ?>
                            <p class="guide-callout__text"><?= e((string) ($sec['text'] ?? '')) ?></p>
                        </div>

                    <?php elseif ($type === 'steps'): ?>
                        <div class="guide-block">
                            <?php if (!empty($sec['title'])): ?>
                                <h2 class="guide-block__title"><?= e((string) $sec['title']) ?></h2>
                            <?php endif; ?>
                            <ol class="guide-steps">
                                <?php foreach ($sec['items'] ?? [] as $step): ?>
                                    <li><?= e((string) $step) ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </div>

                    <?php elseif ($type === 'richtext'): ?>
                        <div class="guide-block guide-richtext">
                            <?php if (!empty($sec['title'])): ?>
                                <h2 class="guide-block__title"><?= e((string) $sec['title']) ?></h2>
                            <?php endif; ?>
                            <div><?= (string) ($sec['html'] ?? '') ?></div>
                        </div>

                    <?php elseif ($type === 'recipe_ref'): ?>
                        <?php
                        $recipe = $sec['recipe'] ?? null;
                        $tiers = is_array($recipe) && is_array($recipe['tiers'] ?? null) ? $recipe['tiers'] : [];
                        $fmtRate = static function (float|int|string $r): string {
                            $v = (float) $r;
                            return floor($v) === $v ? ((int) $v . '%') : (rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . '%');
                        };
                        ?>
                        <div class="guide-block guide-recipe">
                            <div class="guide-recipe__head">
                                <h2 class="guide-recipe__title"><?= e((string) (!empty($sec['title']) ? $sec['title'] : ($recipe['name'] ?? $sec['recipe_code']))) ?></h2>
                                <?php if (is_array($recipe) && count($tiers) === 1): ?>
                                    <span class="badge badge--orange tabular">Tỷ lệ: <?= e($fmtRate($tiers[0]['success_rate'] ?? 100)) ?></span>
                                <?php elseif (is_array($recipe) && count($tiers) > 1): ?>
                                    <span class="badge tabular"><?= count($tiers) ?> bậc</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!is_array($recipe) || empty($tiers)): ?>
                                <p class="guide-empty">Công thức <code><?= e((string) $sec['recipe_code']) ?></code> hiện đang tạm ẩn hoặc chưa có dữ liệu.</p>
                            <?php else: ?>
                                <?php if (!empty($recipe['description'])): ?>
                                    <p class="guide-recipe__desc"><?= e((string) $recipe['description']) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($recipe['npc_names']) || !empty($recipe['map_names'])): ?>
                                    <div class="guide-recipe__where">
                                        <?php if (!empty($recipe['npc_names'])): ?>
                                            <span>NPC: <strong><?= e(implode(', ', $recipe['npc_names'])) ?></strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($recipe['map_names'])): ?>
                                            <span>Map: <strong><?= e(implode(', ', $recipe['map_names'])) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (count($tiers) === 1): ?>
                                    <?php
                                    $t = $tiers[0];
                                    $hasPairedResults = false;
                                    foreach ($t['results'] ?? [] as $resCheck) {
                                        if (!empty($resCheck['source_item'])) {
                                            $hasPairedResults = true;
                                            break;
                                        }
                                    }
                                    ?>
                                    <?php if ($hasPairedResults): ?>
                                        <div class="guide-pair-summary">
                                            <div class="guide-costs">
                                                <?php if ((int) ($t['gold_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Vàng: <strong class="tabular"><?= $fmtNum((int) $t['gold_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['gem_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Ngọc xanh: <strong class="tabular"><?= $fmtNum((int) $t['gem_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['ruby_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Hồng ngọc: <strong class="tabular"><?= $fmtNum((int) $t['ruby_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php foreach ($t['materials'] ?? [] as $m): ?>
                                                    <?php if (empty($m['group'])): ?>
                                                        <div class="guide-cost-pill guide-cost-pill--mat">
                                                            <?php if (!empty($m['icon_id'])): ?>
                                                                <?= \App\Services\InlineIconSheet::render((int) $m['icon_id'], (string) ($m['item_name'] ?? ''), 20, 'guide-mat-icon') ?>
                                                            <?php endif; ?>
                                                            <span><strong><?= e((string) ($m['item_name'] ?? '')) ?></strong> <span class="tabular">&times;<?= $fmtNum((int) ($m['qty'] ?? 0)) ?></span></span>
                                                            <?php if ((int) ($m['fail_qty'] ?? 0) > 0): ?>
                                                                <span class="guide-mat-fail tabular">Thất bại -<?= $fmtNum((int) $m['fail_qty']) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php if (!empty($t['fail_penalty']['note'])): ?>
                                                <p class="guide-fail-note"><?= e((string) $t['fail_penalty']['note']) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="guide-pair-list">
                                            <?php foreach ($t['results'] ?? [] as $res): ?>
                                                <?php $src = is_array($res['source_item'] ?? null) ? $res['source_item'] : null; ?>
                                                <div class="guide-pair-row">
                                                    <div class="guide-pair-side guide-pair-side--from">
                                                        <?php if ($src !== null): ?>
                                                            <?php if (!empty($src['icon_id'])): ?>
                                                                <?= \App\Services\InlineIconSheet::render((int) $src['icon_id'], (string) $src['name'], 34, 'guide-mat-icon') ?>
                                                            <?php endif; ?>
                                                            <div class="guide-pair-info">
                                                                <strong><?= e((string) $src['name']) ?></strong>
                                                                <span class="guide-pair-qty tabular">&times;<?= $fmtNum((int) $src['qty']) ?></span>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="u-muted">—</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="guide-pair-arrow" aria-hidden="true">&rarr;</div>

                                                    <div class="guide-pair-side guide-pair-side--to">
                                                        <?php if (!empty($res['icon_id'])): ?>
                                                            <?= \App\Services\InlineIconSheet::render((int) $res['icon_id'], (string) ($res['item_name'] ?? ''), 34, 'guide-mat-icon') ?>
                                                        <?php endif; ?>
                                                        <div class="guide-pair-info">
                                                            <strong><?= e((string) ($res['item_name'] ?? ('Item #' . (int) ($res['item_id'] ?? 0)))) ?></strong>
                                                            <?php if (!empty($res['fixed_options'])): ?>
                                                                <div class="guide-pair-opts">
                                                                    <?php foreach ($res['fixed_options'] as $fop): ?>
                                                                        <span class="guide-opt-chip guide-opt-chip--fixed tabular"><?= e((string) $fop['formatted']) ?></span>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($res['random_pool'])): ?>
                                                                <div class="guide-pair-opts">
                                                                    <?php foreach ($res['random_pool'] as $rop): ?>
                                                                        <span class="guide-opt-chip tabular">
                                                                            <?= e((string) $rop['formatted']) ?>
                                                                            <?php if ((int) ($rop['max'] ?? 0) > (int) ($rop['min'] ?? 0)): ?>
                                                                                <small class="guide-opt-max">Max: <?= (int) $rop['max'] ?></small>
                                                                            <?php endif; ?>
                                                                        </span>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                    <div class="guide-recipe__grid">
                                        <div>
                                            <h3 class="guide-recipe__sub">Nguyên liệu cần</h3>
                                            <ul class="guide-mat-list">
                                                <?php foreach ($t['materials'] ?? [] as $m): ?>
                                                    <li class="guide-mat-item">
                                                        <?php if (!empty($m['icon_id'])): ?>
                                                            <?= \App\Services\InlineIconSheet::render((int) $m['icon_id'], (string) ($m['item_name'] ?? ''), 32, 'guide-mat-icon') ?>
                                                        <?php endif; ?>
                                                        <div class="guide-mat-info">
                                                            <strong><?= e((string) ($m['item_name'] ?? ('Item #' . (int) ($m['item_id'] ?? 0)))) ?></strong>
                                                            <?php if (!empty($m['group'])): ?>
                                                                <span class="badge">Nhóm</span>
                                                            <?php endif; ?>
                                                            <span class="tabular">&times;<?= $fmtNum((int) ($m['qty'] ?? 0)) ?></span>
                                                            <?php if ((int) ($m['fail_qty'] ?? 0) > 0): ?>
                                                                <span class="guide-mat-fail tabular">Thất bại -<?= $fmtNum((int) $m['fail_qty']) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>

                                        <div>
                                            <h3 class="guide-recipe__sub">Chi phí và Kết quả</h3>
                                            <div class="guide-costs">
                                                <?php if ((int) ($t['gold_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Vàng: <strong class="tabular"><?= $fmtNum((int) $t['gold_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['gem_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Ngọc xanh: <strong class="tabular"><?= $fmtNum((int) $t['gem_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['ruby_cost'] ?? 0) > 0): ?>
                                                    <div class="guide-cost-pill">Hồng ngọc: <strong class="tabular"><?= $fmtNum((int) $t['ruby_cost']) ?></strong></div>
                                                <?php endif; ?>
                                                <?php if ((int) ($t['gold_cost'] ?? 0) === 0 && (int) ($t['gem_cost'] ?? 0) === 0 && (int) ($t['ruby_cost'] ?? 0) === 0): ?>
                                                    <div class="guide-cost-pill">Miễn phí tiền tệ</div>
                                                <?php endif; ?>
                                            </div>

                                            <?php foreach ($t['results'] ?? [] as $res): ?>
                                                <div class="guide-result-card">
                                                    <div class="guide-result-box">
                                                        <?php if (!empty($res['icon_id'])): ?>
                                                            <?= \App\Services\InlineIconSheet::render((int) $res['icon_id'], (string) ($res['item_name'] ?? ''), 34, 'guide-mat-icon') ?>
                                                        <?php endif; ?>
                                                        <div>
                                                            <span class="guide-result-label">
                                                                Thành phẩm<?= (int) ($res['qty'] ?? 1) > 1 ? ' (&times;' . (int) $res['qty'] . ')' : '' ?><?= (float) ($res['rate'] ?? 100) < 100 ? ' · ' . e($fmtRate($res['rate'])) : '' ?>
                                                            </span>
                                                            <strong><?= e((string) ($res['item_name'] ?? ('Item #' . (int) ($res['item_id'] ?? 0)))) ?></strong>
                                                        </div>
                                                    </div>

                                                    <?php if (!empty($res['fixed_options'])): ?>
                                                        <div class="guide-reward-opts">
                                                            <span class="guide-reward-opts__label">Chỉ số cố định:</span>
                                                            <div class="guide-opt-grid">
                                                                <?php foreach ($res['fixed_options'] as $fop): ?>
                                                                    <span class="guide-opt-chip guide-opt-chip--fixed tabular"><?= e((string) $fop['formatted']) ?></span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($res['random_pool'])): ?>
                                                        <div class="guide-reward-opts">
                                                            <span class="guide-reward-opts__label">
                                                                Chỉ số có thể nhận (ngẫu nhiên <?= (int) ($res['random_roll_count'] ?? 1) ?> dòng):
                                                            </span>
                                                            <div class="guide-opt-grid">
                                                                <?php foreach ($res['random_pool'] as $rop): ?>
                                                                    <span class="guide-opt-chip tabular">
                                                                        <?= e((string) $rop['formatted']) ?>
                                                                        <?php if ((int) ($rop['max'] ?? 0) > (int) ($rop['min'] ?? 0)): ?>
                                                                            <small class="guide-opt-max">Max: <?= (int) $rop['max'] ?></small>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>

                                            <?php if (!empty($t['sub_option_pool']) || !empty($t['main_option_pool'])): ?>
                                                <div class="guide-opt-pool">
                                                    <?php if (!empty($t['sub_option_pool'])): ?>
                                                        <div class="guide-reward-opts u-mb-sm">
                                                            <span class="guide-reward-opts__label">Chỉ số phụ (cộng thẳng — ngẫu nhiên 1 dòng):</span>
                                                            <div class="guide-opt-grid">
                                                                <?php foreach ($t['sub_option_pool'] as $sop): ?>
                                                                    <span class="guide-opt-chip tabular">
                                                                        <?= e((string) $sop['formatted']) ?>
                                                                        <?php if ((int) ($sop['max'] ?? 0) > (int) ($sop['min'] ?? 0)): ?>
                                                                            <small class="guide-opt-max">Max: <?= $fmtNum((int) $sop['max']) ?></small>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($t['main_option_pool'])): ?>
                                                        <div class="guide-reward-opts">
                                                            <span class="guide-reward-opts__label">Chỉ số chính (% — ngẫu nhiên 1 dòng):</span>
                                                            <div class="guide-opt-grid">
                                                                <?php foreach ($t['main_option_pool'] as $mop): ?>
                                                                    <span class="guide-opt-chip guide-opt-chip--fixed tabular">
                                                                        <?= e((string) $mop['formatted']) ?>
                                                                        <?php if ((int) ($mop['max'] ?? 0) > (int) ($mop['min'] ?? 0)): ?>
                                                                            <small class="guide-opt-max">Max: <?= $fmtNum((int) $mop['max']) ?>%</small>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <?php if (!empty($t['extra']['allow_duplicate_stat_type'])): ?>
                                                        <p class="guide-mat-note u-mt-xs">Chỉ số phụ và chỉ số chính quay độc lập, có thể trùng loại chỉ số.</p>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($t['fail_penalty']['note'])): ?>
                                                <p class="guide-fail-note"><?= e((string) $t['fail_penalty']['note']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php
                                    $reqs = is_array($recipe['requirements'] ?? null) ? $recipe['requirements'] : [];
                                    $itemsMeta = is_array($recipe['items_meta'] ?? null) ? $recipe['items_meta'] : [];
                                    $stoneByType = is_array($reqs['stone_by_item_type'] ?? null) ? $reqs['stone_by_item_type'] : [];
                                    $guarByType = is_array($reqs['guaranteed_stone_by_item_type'] ?? null) ? $reqs['guaranteed_stone_by_item_type'] : [];
                                    $reqProtectId = -1;
                                    if (isset($reqs['protect_stone_id']) && is_numeric($reqs['protect_stone_id'])) {
                                        $reqProtectId = (int) $reqs['protect_stone_id'];
                                    } elseif (isset($reqs['protect_item_id']) && is_numeric($reqs['protect_item_id'])) {
                                        $reqProtectId = (int) $reqs['protect_item_id'];
                                    }

                                    $hasFailCol = false;
                                    $hasResults = false;
                                    $subStatDownPct = 0;
                                    foreach ($tiers as $tCheck) {
                                        if ($reqProtectId < 0) {
                                            if (isset($tCheck['extra']['protect_stone_id']) && is_numeric($tCheck['extra']['protect_stone_id'])) {
                                                $reqProtectId = (int) $tCheck['extra']['protect_stone_id'];
                                            } elseif (isset($tCheck['extra']['protect_item_id']) && is_numeric($tCheck['extra']['protect_item_id'])) {
                                                $reqProtectId = (int) $tCheck['extra']['protect_item_id'];
                                            }
                                        }
                                        $tierSubDown = (int) ($tCheck['extra']['sub_stat_down_percent'] ?? 0);
                                        if ($tierSubDown > $subStatDownPct) {
                                            $subStatDownPct = $tierSubDown;
                                        }
                                        if (!empty($tCheck['fail_penalty']) || (float) ($tCheck['success_rate'] ?? 100) < 100.0) {
                                            $hasFailCol = true;
                                        }
                                        if (!empty($tCheck['results'])) {
                                            $hasResults = true;
                                        }
                                    }
                                    $allowedGems = is_array($recipe['allowed_gems'] ?? null) ? $recipe['allowed_gems'] : [];
                                    $hasReqStrip = !empty($stoneByType) || !empty($guarByType) || $reqProtectId >= 0 || !empty($allowedGems);
                                    ?>

                                    <?php if ($hasReqStrip): ?>
                                        <div class="guide-req-panel">
                                            <?php if (!empty($stoneByType) || !empty($guarByType) || $reqProtectId >= 0): ?>
                                                <h3 class="guide-recipe__sub">Ánh xạ theo trang bị và Vật phẩm tùy chọn</h3>
                                            <?php endif; ?>
                                            <?php if (!empty($stoneByType) || !empty($guarByType)): ?>
                                                <div class="guide-req-grid">
                                                    <?php foreach ($itemTypeLabels as $typeKey => $typeName): ?>
                                                        <?php
                                                        $baseId = isset($stoneByType[$typeKey]) ? (int) $stoneByType[$typeKey] : -1;
                                                        $guarId = isset($guarByType[$typeKey]) ? (int) $guarByType[$typeKey] : -1;
                                                        if ($baseId < 0 && $guarId < 0) {
                                                            continue;
                                                        }
                                                        $baseMeta = $itemsMeta[$baseId] ?? ['name' => 'Item #' . $baseId, 'icon_id' => 0];
                                                        $guarMeta = $itemsMeta[$guarId] ?? ['name' => 'Item #' . $guarId, 'icon_id' => 0];
                                                        ?>
                                                        <div class="guide-req-card">
                                                            <div class="guide-req-card__type"><?= e($typeName) ?></div>
                                                            <?php if ($baseId >= 0): ?>
                                                                <div class="guide-req-card__row">
                                                                    <span class="guide-req-card__lbl">Cơ bản</span>
                                                                    <?= $renderItemChip((string) $baseMeta['name'], (int) $baseMeta['icon_id'], $baseId) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if ($guarId >= 0): ?>
                                                                <div class="guide-req-card__row">
                                                                    <span class="guide-req-card__lbl guide-req-card__lbl--ok">100%</span>
                                                                    <?= $renderItemChip((string) $guarMeta['name'], (int) $guarMeta['icon_id'], $guarId, null, false, 'guide-item-chip--ok') ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($reqProtectId >= 0 || !empty($guarByType)): ?>
                                                <div class="guide-req-supports">
                                                    <?php if ($reqProtectId >= 0): ?>
                                                        <?php
                                                        $pMeta = $itemsMeta[$reqProtectId] ?? ['name' => 'Vật phẩm bảo vệ', 'icon_id' => 0];
                                                        $protectDesc = $subStatDownPct > 0
                                                            ? ('giữ cấp và tránh trừ ' . $subStatDownPct . '% chỉ số phụ khi thất bại ở mốc rớt cấp')
                                                            : 'giữ cấp khi thất bại ở mốc rớt cấp';
                                                        ?>
                                                        <div class="guide-support-badge">
                                                            <?= $renderItemChip((string) $pMeta['name'], (int) $pMeta['icon_id'], $reqProtectId) ?>
                                                            <span class="guide-support-badge__desc"><?= e($protectDesc) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($guarByType)): ?>
                                                        <?php
                                                        $firstGuarId = (int) reset($guarByType);
                                                        $firstGuarMeta = $itemsMeta[$firstGuarId] ?? ['name' => 'Đá nguyên bản', 'icon_id' => 0];
                                                        ?>
                                                        <div class="guide-support-badge guide-support-badge--ok">
                                                            <?= $renderItemChip('Đá nguyên bản đúng loại', (int) $firstGuarMeta['icon_id'], -1) ?>
                                                            <span class="guide-support-badge__desc">chắc chắn 100% lên cấp</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($allowedGems)): ?>
                                                <div class="<?= (!empty($stoneByType) || !empty($guarByType) || $reqProtectId >= 0) ? 'u-mt-sm' : '' ?>">
                                                    <h3 class="guide-recipe__sub">Vật phẩm ép hợp lệ (<?= count($allowedGems) ?> loại)</h3>
                                                    <div class="guide-opt-grid">
                                                        <?php foreach ($allowedGems as $ag): ?>
                                                            <div class="guide-support-badge guide-support-badge--ok">
                                                                <?= $renderItemChip((string) $ag['name'], (int) $ag['icon_id'], (int) $ag['item_id']) ?>
                                                                <?php if (!empty($ag['options'])): ?>
                                                                    <?php foreach ($ag['options'] as $agOpt): ?>
                                                                        <span class="guide-opt-chip guide-opt-chip--compact guide-opt-chip--fixed tabular"><?= e((string) $agOpt) ?></span>
                                                                    <?php endforeach; ?>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="table-wrap">
                                        <table class="table guide-tier-table">
                                            <thead>
                                                <tr>
                                                    <th>Bậc</th>
                                                    <th>Nguyên liệu</th>
                                                    <th>Chi phí</th>
                                                    <th>Tỷ lệ</th>
                                                    <?php if ($hasFailCol): ?>
                                                        <th>Thất bại</th>
                                                    <?php endif; ?>
                                                    <?php if ($hasResults): ?>
                                                        <th>Thành phẩm và Chỉ số</th>
                                                    <?php endif; ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($tiers as $t): ?>
                                                    <?php
                                                    $fp = is_array($t['fail_penalty'] ?? null) ? $t['fail_penalty'] : null;
                                                    $downgradeTo = ($fp !== null && array_key_exists('downgrade_to', $fp) && $fp['downgrade_to'] !== null)
                                                        ? (int) $fp['downgrade_to']
                                                        : null;
                                                    $fpNote = trim((string) ($fp['note'] ?? ''));
                                                    if (isset($t['extra']['protect_stone_id']) && is_numeric($t['extra']['protect_stone_id'])) {
                                                        $tierProtectId = (int) $t['extra']['protect_stone_id'];
                                                    } elseif (isset($t['extra']['protect_item_id']) && is_numeric($t['extra']['protect_item_id'])) {
                                                        $tierProtectId = (int) $t['extra']['protect_item_id'];
                                                    } else {
                                                        $tierProtectId = $reqProtectId;
                                                    }
                                                    $tierProtectMeta = ($tierProtectId >= 0 && isset($itemsMeta[$tierProtectId])) ? $itemsMeta[$tierProtectId] : null;
                                                    $mainStatUp = (int) ($t['extra']['main_stat_up'] ?? 0);
                                                    $tierRuleNotes = [];
                                                    if (!empty($t['extra']['preserve_star_sockets'])) {
                                                        $tierRuleNotes[] = 'Giữ nguyên sao pha lê';
                                                    }
                                                    if (!empty($t['extra']['apply_base_options_from_template'])) {
                                                        $tierRuleNotes[] = 'Nhận chỉ số gốc cấp mới';
                                                    }
                                                    ?>
                                                    <tr>
                                                        <td class="guide-tier-label">
                                                            <strong><?= e((string) ($t['label'] !== '' ? $t['label'] : ('Bậc ' . (int) $t['tier']))) ?></strong>
                                                            <?php if ($mainStatUp > 0): ?>
                                                                <div class="u-mt-xs">
                                                                    <span class="guide-opt-chip guide-opt-chip--compact guide-opt-chip--fixed tabular">+<?= $mainStatUp ?>% chỉ số chính</span>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if (!empty($tierRuleNotes)): ?>
                                                                <div class="u-mt-xs">
                                                                    <small class="guide-mat-note"><?= e(implode(' · ', $tierRuleNotes)) ?></small>
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <div class="guide-tier-mats">
                                                                <?php foreach ($t['materials'] ?? [] as $m): ?>
                                                                    <?php
                                                                    $isMatGroup = !empty($m['group']) || !empty($m['tag']);
                                                                    $matId = (!$isMatGroup && isset($m['item_id'])) ? (int) $m['item_id'] : -1;
                                                                    echo $renderItemChip(
                                                                        (string) ($m['item_name'] ?? ('Item #' . $matId)),
                                                                        (int) ($m['icon_id'] ?? 0),
                                                                        $matId,
                                                                        (int) ($m['qty'] ?? 0),
                                                                        $isMatGroup
                                                                    );
                                                                    ?>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </td>
                                                        <td class="tabular guide-tier-cost">
                                                            <?php
                                                            $tGold = (int) ($t['gold_cost'] ?? 0);
                                                            $tGem  = (int) ($t['gem_cost'] ?? 0);
                                                            $tRuby = (int) ($t['ruby_cost'] ?? 0);
                                                            ?>
                                                            <?php if ($tGold > 0): ?><div>Vàng: <?= $fmtNum($tGold) ?></div><?php endif; ?>
                                                            <?php if ($tGem > 0): ?><div>Ngọc: <?= $fmtNum($tGem) ?></div><?php endif; ?>
                                                            <?php if ($tRuby > 0): ?><div>Hồng ngọc: <?= $fmtNum($tRuby) ?></div><?php endif; ?>
                                                            <?php if ($tGold <= 0 && $tGem <= 0 && $tRuby <= 0): ?><span class="u-muted">Miễn phí</span><?php endif; ?>
                                                        </td>
                                                        <td class="tabular">
                                                            <?php $propRate = is_array($t['proportional_rate'] ?? null) ? $t['proportional_rate'] : null; ?>
                                                            <?php if ($propRate !== null): ?>
                                                                <span class="badge badge--orange"><?= e($fmtRate($propRate['base_rate'])) ?> &rarr; tối đa <?= e(str_replace('.', ',', $fmtRate($propRate['max_rate_pct']))) ?></span>
                                                                <div class="u-mt-xs">
                                                                    <small class="guide-mat-note">Yêu cầu &ge; <?= $fmtNum((int) $propRate['option_min']) ?> phút (tối đa <?= $fmtNum((int) $propRate['option_max']) ?> phút, tính lẻ tuyến tính)</small>
                                                                </div>
                                                            <?php else: ?>
                                                                <span class="badge badge--orange"><?= e($fmtRate($t['success_rate'] ?? 100)) ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <?php if ($hasFailCol): ?>
                                                            <td class="guide-tier-fail">
                                                                <?php if ($downgradeTo !== null): ?>
                                                                    <div class="guide-fail-warn">
                                                                        <span><?= e($fpNote !== '' ? $fpNote : ('Rớt xuống +' . $downgradeTo . ' nếu không dùng Đá bảo vệ')) ?></span>
                                                                        <?php if ($tierProtectMeta !== null && (int) $tierProtectMeta['icon_id'] > 0): ?>
                                                                            <?= \App\Services\InlineIconSheet::render((int) $tierProtectMeta['icon_id'], (string) $tierProtectMeta['name'], 18, 'guide-mat-icon', 'x2', true, (string) $tierProtectMeta['name']) ?>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php elseif ($fpNote !== ''): ?>
                                                                    <small class="guide-mat-note"><?= e($fpNote) ?></small>
                                                                <?php elseif ((float) ($t['success_rate'] ?? 100) < 100.0): ?>
                                                                    <small class="guide-mat-note">Mất vàng và nguyên liệu tiêu hao, giữ nguyên cấp trang bị</small>
                                                                <?php else: ?>
                                                                    <small class="guide-mat-note">Thành công 100%</small>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                        <?php if ($hasResults): ?>
                                                            <td class="guide-tier-result">
                                                                <?php foreach ($t['results'] ?? [] as $res): ?>
                                                                    <div class="u-mb-xs">
                                                                        <?= $renderItemChip(
                                                                            (string) ($res['item_name'] ?? ''),
                                                                            (int) ($res['icon_id'] ?? 0),
                                                                            isset($res['item_id']) ? (int) $res['item_id'] : -1,
                                                                            (int) ($res['qty'] ?? 1) > 1 ? (int) $res['qty'] : null
                                                                        ) ?>
                                                                        <?php foreach ($res['fixed_options'] ?? [] as $fop): ?>
                                                                            <div class="u-text-xs u-muted">&bull; <?= e((string) $fop['formatted']) ?></div>
                                                                        <?php endforeach; ?>
                                                                        <?php $addMainPct = (int) ($t['extra']['add_main_option_percent'] ?? 0); ?>
                                                                        <?php if ($addMainPct > 0): ?>
                                                                            <div class="guide-reward-opts guide-reward-opts--compact">
                                                                                <div class="guide-opt-grid guide-opt-grid--compact">
                                                                                    <span class="guide-opt-chip guide-opt-chip--compact guide-opt-chip--fixed tabular">+<?= $addMainPct ?>% vào chỉ số chính</span>
                                                                                </div>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                        <?php if (!empty($res['random_pool'])): ?>
                                                                            <div class="guide-reward-opts guide-reward-opts--compact">
                                                                                <span class="guide-reward-opts__label">
                                                                                    Ngẫu nhiên <?= (int) ($res['random_roll_count'] ?? 1) ?> dòng chỉ số phụ:
                                                                                </span>
                                                                                <div class="guide-opt-grid guide-opt-grid--compact">
                                                                                    <?php foreach ($res['random_pool'] as $rop): ?>
                                                                                        <span class="guide-opt-chip guide-opt-chip--compact tabular">
                                                                                            <?= e((string) $rop['formatted']) ?>
                                                                                            <?php if ((int) ($rop['max'] ?? 0) > (int) ($rop['min'] ?? 0)): ?>
                                                                                                <small class="guide-opt-max">Max: <?= (int) $rop['max'] ?></small>
                                                                                            <?php endif; ?>
                                                                                        </span>
                                                                                    <?php endforeach; ?>
                                                                                </div>
                                                                            </div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($type === 'shop_ref'): ?>
                        <?php $shop = $sec['shop'] ?? null; ?>
                        <div class="guide-block guide-recipe">
                            <h2 class="guide-recipe__title"><?= e((string) (!empty($sec['title']) ? $sec['title'] : ($shop['npc_name'] ?? ('Shop #' . (int) ($sec['shop_id'] ?? 0))))) ?></h2>
                            <?php if (!is_array($shop)): ?>
                                <p class="guide-empty">Shop #<?= (int) ($sec['shop_id'] ?? 0) ?> hiện không hoạt động.</p>
                            <?php else: ?>
                                <div class="guide-recipe__where">
                                    <span>NPC: <strong><?= e((string) ($shop['npc_name'] ?? '')) ?></strong></span>
                                    <?php if (!empty($shop['tag_name'])): ?>
                                        <span>Mã shop: <code><?= e((string) $shop['tag_name']) ?></code></span>
                                    <?php endif; ?>
                                </div>
                                <?php foreach ($shop['tabs'] ?? [] as $tab): ?>
                                    <h3 class="guide-recipe__sub" style="margin-top: 10px;"><?= e((string) $tab['name']) ?></h3>
                                    <ul class="guide-mat-list">
                                        <?php foreach ($tab['items'] ?? [] as $si): ?>
                                            <li class="guide-mat-item">
                                                <?php if (!empty($si['icon_id'])): ?>
                                                    <?= \App\Services\InlineIconSheet::render((int) $si['icon_id'], (string) ($si['item_name'] ?? ''), 28, 'guide-mat-icon') ?>
                                                <?php endif; ?>
                                                <div class="guide-mat-info">
                                                    <strong><?= e((string) $si['item_name']) ?></strong>
                                                    <?php if ((int) ($si['quantity'] ?? 1) > 1): ?>
                                                        <span class="tabular">&times;<?= (int) $si['quantity'] ?></span>
                                                    <?php endif; ?>
                                                    <span class="guide-mat-note tabular">Giá: <?= $fmtNum((int) ($si['cost'] ?? 0)) ?></span>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($type === 'materials'): ?>
                        <div class="guide-block">
                            <?php if (!empty($sec['title'])): ?>
                                <h2 class="guide-block__title"><?= e((string) $sec['title']) ?></h2>
                            <?php endif; ?>
                            <ul class="guide-mat-list">
                                <?php foreach ($sec['items'] ?? [] as $m): ?>
                                    <li class="guide-mat-item">
                                        <?php if (!empty($m['icon_id'])): ?>
                                            <?= \App\Services\InlineIconSheet::render((int) $m['icon_id'], (string) ($m['item_name'] ?? ''), 32, 'guide-mat-icon') ?>
                                        <?php endif; ?>
                                        <div class="guide-mat-info">
                                            <strong><?= e((string) ($m['item_name'] ?? ('Item #' . (int) ($m['item_id'] ?? 0)))) ?></strong>
                                            <span class="tabular">&times;<?= $fmtNum((int) ($m['qty'] ?? 0)) ?></span>
                                            <?php if (!empty($m['note'])): ?>
                                                <span class="guide-mat-note"><?= e((string) $m['note']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                    <?php elseif ($type === 'costs'): ?>
                        <div class="guide-block">
                            <?php if (!empty($sec['title'])): ?>
                                <h2 class="guide-block__title"><?= e((string) $sec['title']) ?></h2>
                            <?php endif; ?>
                            <div class="guide-costs">
                                <?php if ((int) ($sec['gold'] ?? 0) > 0): ?><div class="guide-cost-pill">Vàng: <strong class="tabular"><?= $fmtNum((int) $sec['gold']) ?></strong></div><?php endif; ?>
                                <?php if ((int) ($sec['gem'] ?? 0) > 0): ?><div class="guide-cost-pill">Ngọc: <strong class="tabular"><?= $fmtNum((int) $sec['gem']) ?></strong></div><?php endif; ?>
                                <?php if ((int) ($sec['ruby'] ?? 0) > 0): ?><div class="guide-cost-pill">Hồng ngọc: <strong class="tabular"><?= $fmtNum((int) $sec['ruby']) ?></strong></div><?php endif; ?>
                                <div class="guide-cost-pill">Tỷ lệ: <strong class="tabular"><?= (int) ($sec['success_rate'] ?? 100) ?>%</strong></div>
                            </div>
                        </div>

                    <?php elseif ($type === 'table'): ?>
                        <div class="guide-block">
                            <?php if (!empty($sec['title'])): ?>
                                <h2 class="guide-block__title"><?= e((string) $sec['title']) ?></h2>
                            <?php endif; ?>
                            <div class="table-wrap">
                                <table class="table">
                                    <?php if (!empty($sec['headers'])): ?>
                                        <thead><tr><?php foreach ($sec['headers'] as $h): ?><th><?= e((string) $h) ?></th><?php endforeach; ?></tr></thead>
                                    <?php endif; ?>
                                    <tbody>
                                        <?php foreach ($sec['hydrated_rows'] ?? $sec['rows'] ?? [] as $row): ?>
                                            <tr>
                                                <?php foreach ($row as $cell): ?>
                                                    <td>
                                                        <?php
                                                        $segments = is_array($cell) && is_array($cell['segments'] ?? null) ? $cell['segments'] : [];
                                                        $hasItemSegment = false;
                                                        foreach ($segments as $segCheck) {
                                                            if (($segCheck['type'] ?? '') === 'item') {
                                                                $hasItemSegment = true;
                                                                break;
                                                            }
                                                        }
                                                        ?>
                                                        <?php if ($hasItemSegment): ?>
                                                            <span class="guide-table-cell-item">
                                                                <?php foreach ($segments as $seg): ?>
                                                                    <?php if (($seg['type'] ?? '') === 'item'): ?>
                                                                        <?php
                                                                        $segIconHtml = (int) ($seg['icon_id'] ?? 0) > 0
                                                                            ? \App\Services\InlineIconSheet::render((int) $seg['icon_id'], (string) $seg['name'], 24, 'guide-mat-icon', 'x2', true, (string) $seg['name'])
                                                                            : '';
                                                                        ?>
                                                                        <?php if ($segIconHtml !== ''): ?>
                                                                            <?= $segIconHtml ?>
                                                                        <?php else: ?>
                                                                            <span class="badge"><?= e((string) $seg['name']) ?></span>
                                                                        <?php endif; ?>
                                                                    <?php else: ?>
                                                                        <?php $segText = (string) ($seg['text'] ?? ''); ?>
                                                                        <span<?= ($segText === '→' || $segText === '->') ? ' class="guide-table-arrow" aria-hidden="true"' : '' ?>><?= e($segText === '->' ? '→' : $segText) ?></span>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                            </span>
                                                        <?php elseif (is_array($cell) && (int) ($cell['icon_id'] ?? 0) > 0): ?>
                                                            <?php $cellIconHtml = \App\Services\InlineIconSheet::render((int) $cell['icon_id'], (string) ($cell['item_name'] ?: $cell['text']), 24, 'guide-mat-icon'); ?>
                                                            <?php if ($cellIconHtml !== ''): ?>
                                                                <span class="guide-table-cell-item">
                                                                    <?= $cellIconHtml ?>
                                                                    <span><?= e((string) ($cell['text'] ?? '')) ?></span>
                                                                </span>
                                                            <?php else: ?>
                                                                <?= e((string) ($cell['text'] ?? '')) ?>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <?= e((string) (is_array($cell) ? ($cell['text'] ?? '') : $cell)) ?>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php elseif ($type === 'boss_ref' && is_array($sec['boss'] ?? null)): ?>
                        <?php $boss = $sec['boss']; ?>
                        <div class="guide-block">
                            <h2 class="guide-block__title"><?= e((string) (!empty($sec['title']) ? $sec['title'] : ('Boss: ' . $boss['name']))) ?></h2>
                            <div class="guide-costs" style="margin-bottom: 10px;">
                                <div class="guide-cost-pill">HP: <strong class="tabular"><?= $fmtNum((int) ($boss['hp'] ?? 0)) ?></strong></div>
                                <div class="guide-cost-pill">ST: <strong class="tabular"><?= $fmtNum((int) ($boss['damage'] ?? 0)) ?></strong></div>
                                <div class="guide-cost-pill">Hồi sinh: <strong class="tabular"><?= (int) ($boss['seconds_rest'] ?? 0) ?>s</strong></div>
                            </div>
                            <?php if (!empty($sec['drops'])): ?>
                                <ul class="guide-mat-list">
                                    <?php foreach ($sec['drops'] as $d): ?>
                                        <li class="guide-mat-item">
                                            <?php if (!empty($d['icon_id'])): ?>
                                                <?= \App\Services\InlineIconSheet::render((int) $d['icon_id'], (string) ($d['item_name'] ?? ''), 28, 'guide-mat-icon') ?>
                                            <?php endif; ?>
                                            <div class="guide-mat-info">
                                                <strong><?= e((string) $d['item_name']) ?></strong>
                                                <span class="tabular"><?= e((string) $d['rate_pct']) ?>%</span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($type === 'map_drop_ref'): ?>
                        <div class="guide-block">
                            <h2 class="guide-block__title"><?= e((string) (!empty($sec['title']) ? $sec['title'] : ('Vật phẩm rớt tại ' . ($sec['map_name'] ?? 'Map')))) ?></h2>
                            <?php if (empty($sec['drops'])): ?>
                                <p class="guide-empty">Chưa có cấu hình rơi đồ tại map này.</p>
                            <?php else: ?>
                                <ul class="guide-mat-list">
                                    <?php foreach ($sec['drops'] as $d): ?>
                                        <li class="guide-mat-item">
                                            <?php if (!empty($d['icon_id'])): ?>
                                                <?= \App\Services\InlineIconSheet::render((int) $d['icon_id'], (string) ($d['item_name'] ?? ''), 28, 'guide-mat-icon') ?>
                                            <?php endif; ?>
                                            <div class="guide-mat-info">
                                                <strong><?= e((string) $d['item_name']) ?></strong>
                                                <span class="tabular"><?= e((string) $d['rate_pct']) ?>%</span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </article>
    </div>
</section>
