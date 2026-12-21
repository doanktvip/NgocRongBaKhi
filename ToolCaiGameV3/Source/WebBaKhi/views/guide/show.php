<?php
$fmtNum = static fn (int|float $n): string => number_format((float) $n, 0, ',', '.');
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
                                                                <img src="<?= e(url('/giftcode/icon/' . (int) $m['icon_id'])) ?>" alt="" width="20" height="20" class="guide-mat-icon">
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
                                                                <img src="<?= e(url('/giftcode/icon/' . (int) $src['icon_id'])) ?>" alt="" width="34" height="34" class="guide-mat-icon">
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
                                                            <img src="<?= e(url('/giftcode/icon/' . (int) $res['icon_id'])) ?>" alt="" width="34" height="34" class="guide-mat-icon">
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
                                                                            <small class="guide-opt-max">Max: <?= (int) $rop['max'] ?></small>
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
                                                            <img src="<?= e(url('/giftcode/icon/' . (int) $m['icon_id'])) ?>" alt="" width="32" height="32" class="guide-mat-icon" data-hide-parent-on-error="1">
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
                                                            <img src="<?= e(url('/giftcode/icon/' . (int) $res['icon_id'])) ?>" alt="" width="34" height="34" class="guide-mat-icon">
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
                                                                        <small class="guide-opt-max">Max: <?= (int) $rop['max'] ?></small>
                                                                    </span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>

                                            <?php if (!empty($t['fail_penalty']['note'])): ?>
                                                <p class="guide-fail-note"><?= e((string) $t['fail_penalty']['note']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php
                                    $hasFailNote = false;
                                    $hasResults = false;
                                    foreach ($tiers as $tCheck) {
                                        if (!empty($tCheck['fail_penalty']['note'])) {
                                            $hasFailNote = true;
                                        }
                                        if (!empty($tCheck['results'])) {
                                            $hasResults = true;
                                        }
                                    }
                                    ?>
                                    <div class="table-wrap">
                                        <table class="table guide-tier-table">
                                            <thead>
                                                <tr>
                                                    <th>Bậc</th>
                                                    <th>Nguyên liệu</th>
                                                    <th>Chi phí</th>
                                                    <th>Tỷ lệ</th>
                                                    <?php if ($hasFailNote): ?>
                                                        <th>Thất bại</th>
                                                    <?php endif; ?>
                                                    <?php if ($hasResults): ?>
                                                        <th>Thành phẩm và Chỉ số</th>
                                                    <?php endif; ?>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($tiers as $t): ?>
                                                    <tr>
                                                        <td class="guide-tier-label"><strong><?= e((string) ($t['label'] !== '' ? $t['label'] : ('Bậc ' . (int) $t['tier']))) ?></strong></td>
                                                        <td>
                                                            <?php foreach ($t['materials'] ?? [] as $m): ?>
                                                                <div class="guide-tier-mat">
                                                                    <?php if (!empty($m['icon_id'])): ?>
                                                                        <img src="<?= e(url('/giftcode/icon/' . (int) $m['icon_id'])) ?>" alt="" width="22" height="22" class="guide-mat-icon">
                                                                    <?php endif; ?>
                                                                    <span><?= e((string) ($m['item_name'] ?? '')) ?> &times;<?= $fmtNum((int) ($m['qty'] ?? 0)) ?></span>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </td>
                                                        <td class="tabular guide-tier-cost">
                                                            <?php if ((int) ($t['gold_cost'] ?? 0) > 0): ?><div>Vàng: <?= $fmtNum((int) $t['gold_cost']) ?></div><?php endif; ?>
                                                            <?php if ((int) ($t['gem_cost'] ?? 0) > 0): ?><div>Ngọc: <?= $fmtNum((int) $t['gem_cost']) ?></div><?php endif; ?>
                                                            <?php if ((int) ($t['ruby_cost'] ?? 0) > 0): ?><div>Hồng ngọc: <?= $fmtNum((int) $t['ruby_cost']) ?></div><?php endif; ?>
                                                        </td>
                                                        <td class="tabular"><span class="badge badge--orange"><?= e($fmtRate($t['success_rate'] ?? 100)) ?></span></td>
                                                        <?php if ($hasFailNote): ?>
                                                            <td>
                                                                <?php if (!empty($t['fail_penalty']['note'])): ?>
                                                                    <small class="guide-mat-note"><?= e((string) $t['fail_penalty']['note']) ?></small>
                                                                <?php else: ?>
                                                                    <span class="u-muted">—</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                        <?php if ($hasResults): ?>
                                                            <td>
                                                                <?php foreach ($t['results'] ?? [] as $res): ?>
                                                                    <div class="u-mb-xs">
                                                                        <strong><?= e((string) ($res['item_name'] ?? '')) ?></strong>
                                                                        <?php foreach ($res['fixed_options'] ?? [] as $fop): ?>
                                                                            <div class="u-text-xs u-muted">&bull; <?= e((string) $fop['formatted']) ?></div>
                                                                        <?php endforeach; ?>
                                                                        <?php if (!empty($res['random_pool'])): ?>
                                                                            <div class="u-text-xs u-muted">
                                                                                Ngẫu nhiên <?= (int) ($res['random_roll_count'] ?? 1) ?> dòng:
                                                                                <?= e(implode(', ', array_map(static fn (array $op): string => (string) $op['formatted'], $res['random_pool']))) ?>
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
                                                    <img src="<?= e(url('/giftcode/icon/' . (int) $si['icon_id'])) ?>" alt="" width="28" height="28" class="guide-mat-icon">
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
                                            <img src="<?= e(url('/giftcode/icon/' . (int) $m['icon_id'])) ?>" alt="" width="32" height="32" class="guide-mat-icon">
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
                                        <?php foreach ($sec['rows'] ?? [] as $row): ?>
                                            <tr><?php foreach ($row as $cell): ?><td><?= e((string) $cell) ?></td><?php endforeach; ?></tr>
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
                                                <img src="<?= e(url('/giftcode/icon/' . (int) $d['icon_id'])) ?>" alt="" width="28" height="28" class="guide-mat-icon">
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
                                                <img src="<?= e(url('/giftcode/icon/' . (int) $d['icon_id'])) ?>" alt="" width="28" height="28" class="guide-mat-icon">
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

        <?php if (!empty($related)): ?>
            <section class="guide-related">
                <h2 class="guide-related__title">Bài viết liên quan</h2>
                <div class="guide-grid">
                    <?php foreach ($related as $rg): ?>
                        <a href="<?= e(url('/guide/' . rawurlencode((string) $rg['slug']))) ?>" class="guide-card">
                            <h3 class="guide-card__title"><?= e((string) $rg['title']) ?></h3>
                            <p class="guide-card__summary"><?= e((string) $rg['summary']) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</section>
