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
                    <span class="guide-article__views tabular"><?= $fmtNum((int) ($guide['views'] ?? 0) + 1) ?> lượt xem</span>
                </div>
                <h1 class="guide-article__title"><?= e((string) $guide['title']) ?></h1>
                <?php if (!empty($guide['summary'])): ?>
                    <p class="guide-article__summary"><?= e((string) $guide['summary']) ?></p>
                <?php endif; ?>

                <div class="guide-meta-row">
                    <?php if (!empty($meta['npc'])): ?>
                        <span class="guide-meta-pill"><strong>NPC:</strong> <?= e((string) $meta['npc']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($meta['map'])): ?>
                        <span class="guide-meta-pill"><strong>Map:</strong> <?= e((string) $meta['map']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($meta['requirement'])): ?>
                        <span class="guide-meta-pill"><strong>Yêu cầu:</strong> <?= e((string) $meta['requirement']) ?></span>
                    <?php endif; ?>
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
                        <?php $recipe = $sec['recipe'] ?? null; ?>
                        <div class="guide-block guide-recipe">
                            <div class="guide-recipe__head">
                                <h2 class="guide-recipe__title"><?= e((string) (!empty($sec['title']) ? $sec['title'] : ($recipe['name'] ?? $sec['recipe_code']))) ?></h2>
                                <?php if (is_array($recipe)): ?>
                                    <span class="badge badge--orange tabular">Tỷ lệ: <?= (int) $recipe['success_rate'] ?>%</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!is_array($recipe)): ?>
                                <p class="guide-empty">Công thức <code><?= e((string) $sec['recipe_code']) ?></code> hiện đang tạm ẩn hoặc chưa có dữ liệu.</p>
                            <?php else: ?>
                                <?php if (!empty($recipe['npc_name']) || !empty($recipe['map_name'])): ?>
                                    <div class="guide-recipe__where">
                                        <?php if (!empty($recipe['npc_name'])): ?>
                                            <span>NPC: <strong><?= e((string) $recipe['npc_name']) ?></strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($recipe['map_name'])): ?>
                                            <span>Map: <strong><?= e((string) $recipe['map_name']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="guide-recipe__grid">
                                    <div>
                                        <h3 class="guide-recipe__sub">Nguyên liệu cần</h3>
                                        <ul class="guide-mat-list">
                                            <?php foreach ($recipe['materials'] ?? [] as $m): ?>
                                                <li class="guide-mat-item">
                                                    <?php if (!empty($m['icon_id'])): ?>
                                                        <img src="<?= e(url('/giftcode/icon/' . (int) $m['icon_id'])) ?>" alt="" width="32" height="32" class="guide-mat-icon" data-hide-parent-on-error="1">
                                                    <?php endif; ?>
                                                    <div class="guide-mat-info">
                                                        <strong><?= e((string) ($m['item_name'] ?? ('Item #' . (int) ($m['item_id'] ?? 0)))) ?></strong>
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
                                        <h3 class="guide-recipe__sub">Chi phí &amp; Kết quả</h3>
                                        <div class="guide-costs">
                                            <?php if ((int) ($recipe['gold_cost'] ?? 0) > 0): ?>
                                                <div class="guide-cost-pill">Vàng: <strong class="tabular"><?= $fmtNum((int) $recipe['gold_cost']) ?></strong></div>
                                            <?php endif; ?>
                                            <?php if ((int) ($recipe['gem_cost'] ?? 0) > 0): ?>
                                                <div class="guide-cost-pill">Ngọc xanh: <strong class="tabular"><?= $fmtNum((int) $recipe['gem_cost']) ?></strong></div>
                                            <?php endif; ?>
                                            <?php if ((int) ($recipe['ruby_cost'] ?? 0) > 0): ?>
                                                <div class="guide-cost-pill">Hồng ngọc: <strong class="tabular"><?= $fmtNum((int) $recipe['ruby_cost']) ?></strong></div>
                                            <?php endif; ?>
                                            <?php if ((int) ($recipe['gold_cost'] ?? 0) === 0 && (int) ($recipe['gem_cost'] ?? 0) === 0 && (int) ($recipe['ruby_cost'] ?? 0) === 0): ?>
                                                <div class="guide-cost-pill">Miễn phí tiền tệ</div>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (is_array($recipe['result_item'] ?? null)): ?>
                                            <div class="guide-result-box">
                                                <?php if (!empty($recipe['result_item']['icon_id'])): ?>
                                                    <img src="<?= e(url('/giftcode/icon/' . (int) $recipe['result_item']['icon_id'])) ?>" alt="" width="34" height="34" class="guide-mat-icon">
                                                <?php endif; ?>
                                                <div>
                                                    <span class="guide-result-label">Thành phẩm</span>
                                                    <strong><?= e((string) $recipe['result_item']['name']) ?></strong>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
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
