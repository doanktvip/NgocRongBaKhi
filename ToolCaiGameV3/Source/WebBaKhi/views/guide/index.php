<section class="guide-page">
    <div class="container">
        <nav class="guide-subnav" aria-label="Điều hướng diễn đàn">
            <a class="guide-subnav__tab" href="<?= e(url('/forum')) ?>">Thảo luận</a>
            <a class="guide-subnav__tab is-active" href="<?= e(url('/guide')) ?>" aria-current="page">Cẩm nang Hướng dẫn</a>
        </nav>

        <div class="guide-hero">
            <h1 class="guide-hero__title">Cẩm nang Hướng dẫn</h1>
            <p class="guide-hero__sub">Tra cứu nhanh công thức, nguyên liệu, tỷ lệ nâng cấp và mẹo chơi — số liệu đồng bộ trực tiếp từ server game.</p>

            <form method="GET" action="<?= e(url('/guide')) ?>" class="guide-search" data-search-url="<?= e(url('/guide/search')) ?>">
                <?php if ($categorySlug !== ''): ?>
                    <input type="hidden" name="cat" value="<?= e($categorySlug) ?>">
                <?php endif; ?>
                <div class="guide-search__box">
                    <input id="guide-search-input"
                           class="form-input guide-search__input"
                           type="search"
                           name="q"
                           autocomplete="off"
                           value="<?= e($keyword) ?>"
                           placeholder="Tìm hướng dẫn: bông tai, porata, mảnh vỡ, săn boss...">
                    <button type="submit" class="btn btn--primary">Tìm</button>
                </div>
                <div id="guide-live-results" class="guide-live-results" hidden></div>
            </form>

            <div class="guide-quick-keywords">
                <span>Gợi ý:</span>
                <a href="<?= e(url('/guide?q=bong+tai')) ?>" class="guide-keyword-chip">bông tai</a>
                <a href="<?= e(url('/guide?q=porata')) ?>" class="guide-keyword-chip">porata</a>
                <a href="<?= e(url('/guide?q=manh+vo')) ?>" class="guide-keyword-chip">mảnh vỡ</a>
                <a href="<?= e(url('/guide?q=boss')) ?>" class="guide-keyword-chip">boss</a>
            </div>
        </div>

        <div class="guide-cats">
            <a href="<?= e(url('/guide' . ($keyword !== '' ? '?q=' . rawurlencode($keyword) : ''))) ?>"
               class="guide-cat-chip <?= $categorySlug === '' ? 'is-active' : '' ?>">Tất cả</a>
            <?php foreach ($categories as $cat): ?>
                <?php
                $slug = (string) $cat['slug'];
                $qs = http_build_query(array_filter(['cat' => $slug, 'q' => $keyword]));
                ?>
                <a href="<?= e(url('/guide?' . $qs)) ?>"
                   class="guide-cat-chip <?= $categorySlug === $slug ? 'is-active' : '' ?>">
                    <?= e((string) $cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($guides)): ?>
            <div class="card">
                <p class="guide-empty">Không tìm thấy bài hướng dẫn nào phù hợp.</p>
            </div>
        <?php else: ?>
            <div class="guide-grid">
                <?php foreach ($guides as $g): ?>
                    <a href="<?= e(url('/guide/' . rawurlencode((string) $g['slug']))) ?>" class="guide-card">
                        <div class="guide-card__top">
                            <span class="badge"><?= e((string) $g['category_name']) ?></span>
                            <?php if ((int) ($g['is_pinned'] ?? 0) === 1): ?>
                                <span class="badge badge--gold">Ghim</span>
                            <?php endif; ?>
                        </div>
                        <h2 class="guide-card__title"><?= e((string) $g['title']) ?></h2>
                        <p class="guide-card__summary"><?= e((string) $g['summary']) ?></p>
                        <div class="guide-card__meta">
                            <span class="tabular"><?= number_format((int) ($g['views'] ?? 0)) ?> lượt xem</span>
                            <span>Cập nhật <?= e(date('d/m/Y', strtotime((string) ($g['updated_at'] ?? 'now')))) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="guide-pagination">
                <?php
                $base = '/guide';
                $qp = array_filter(['cat' => $categorySlug, 'q' => $keyword]);
                if (!empty($qp)) {
                    $base .= '?' . http_build_query($qp);
                }
                echo $paginator->render(url($base));
                ?>
            </div>
        <?php endif; ?>
    </div>
</section>
