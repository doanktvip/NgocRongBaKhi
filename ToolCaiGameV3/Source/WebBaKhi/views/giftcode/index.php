<section class="giftcode-page">
    <div class="container">
        <div class="giftcode-head">
            <h1 class="giftcode-head__title">Giftcode</h1>
            <p class="giftcode-head__sub">Sao chép mã quà tặng đang mở và nhập trực tiếp trong game để nhận phần thưởng.</p>
        </div>

        <?php if (empty($giftcodes)): ?>
            <div class="card giftcode-empty">
                <p class="text-muted">
                    Hiện chưa có Giftcode công khai nào. Hãy theo dõi sự kiện trên Diễn đàn hoặc Fanpage.
                </p>
            </div>
        <?php else: ?>
            <div class="giftcode-list">
                <?php foreach ($giftcodes as $gc): ?>
                    <?php
                    $code        = (string) $gc['code'];
                    $rewards     = $gc['rewards'] ?? [];
                    $rewardCount = count($rewards);
                    $expTs       = strtotime((string) ($gc['expired'] ?? '')) ?: 0;
                    $expYear     = $expTs > 0 ? (int) date('Y', $expTs) : 0;
                    $isPermanent = $expYear >= 2099;
                    ?>
                    <article class="card giftcode-card giftcode-row">
                        <div class="giftcode-row__info">
                            <span class="giftcode-card__code"><?= e($code) ?></span>
                            <div class="giftcode-card__meta">
                                <span class="badge badge--gold">Còn <?= number_format((int) $gc['count_left']) ?> lượt</span>
                                <?php if ($isPermanent): ?>
                                    <span class="badge badge--forever">Vĩnh viễn</span>
                                <?php elseif ($expTs > 0): ?>
                                    <span class="badge">HSD: <?= e(date('d/m/Y H:i', $expTs)) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="giftcode-row__actions">
                            <?php if ($rewardCount > 0): ?>
                                <button type="button"
                                        class="btn btn--ghost giftcode-view-btn"
                                        data-open-rewards
                                        data-code="<?= e($code) ?>">
                                    Xem item (<?= $rewardCount ?>)
                                </button>
                            <?php endif; ?>
                            <button type="button"
                                    class="btn btn--primary giftcode-copy-btn"
                                    data-copy-code="<?= e($code) ?>">Copy mã</button>
                        </div>

                        <?php if ($rewardCount > 0): ?>
                            <template data-rewards-tpl>
                                <ul class="giftcode-rewards">
                                    <?php foreach ($rewards as $rw): ?>
                                        <?php $iconId = (int) ($rw['icon_id'] ?? 0); ?>
                                        <li class="giftcode-reward">
                                            <div class="giftcode-reward__main">
                                                <?php if ($iconId > 0): ?>
                                                    <div class="giftcode-reward__icon">
                                                        <img src="<?= e(url("/giftcode/icon/{$iconId}")) ?>"
                                                             alt="<?= e((string) $rw['name']) ?>"
                                                             loading="lazy"
                                                             onerror="this.parentElement.style.display='none'">
                                                    </div>
                                                <?php endif; ?>
                                                <div class="giftcode-reward__body">
                                                    <div class="giftcode-reward__title">
                                                        <span><?= e((string) $rw['name']) ?></span>
                                                        <span class="giftcode-reward__qty">&times;<?= number_format((int) $rw['quantity']) ?></span>
                                                    </div>
                                                    <?php if (!empty($rw['options'])): ?>
                                                        <div class="giftcode-reward__opts">
                                                            <?php foreach ($rw['options'] as $optText): ?>
                                                                <span class="giftcode-reward__opt"><?= e((string) $optText) ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </template>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="card__title">Hướng dẫn nhập Giftcode</h2>
            <ol class="giftcode-guide__list">
                <li>Đăng nhập vào game và di chuyển tới <strong>NPC nhận Giftcode</strong> (tại Đảo Kame / Nhà).</li>
                <li>Chọn mục <strong>Nhập Giftcode</strong> và dán chính xác mã vừa sao chép.</li>
                <li>Lưu ý chừa đủ ô trống trong hành trang trước khi xác nhận nhận thưởng.</li>
            </ol>
        </div>
    </div>
</section>

<div class="giftcode-modal" id="giftcodeModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="giftcodeModalTitle">
    <div class="giftcode-modal__backdrop" data-close-modal></div>
    <div class="giftcode-modal__dialog">
        <div class="giftcode-modal__grabber" aria-hidden="true"></div>
        <div class="giftcode-modal__head">
            <div class="giftcode-modal__title-wrap">
                <span class="giftcode-modal__label">Phần thưởng Giftcode</span>
                <h3 class="giftcode-modal__title" id="giftcodeModalTitle"></h3>
            </div>
            <div class="giftcode-modal__actions">
                <button type="button" class="btn btn--primary giftcode-modal__copy" data-copy-code="">Copy mã</button>
                <button type="button" class="giftcode-modal__close" data-close-modal aria-label="Đóng">&times;</button>
            </div>
        </div>
        <div class="giftcode-modal__body" id="giftcodeModalBody"></div>
    </div>
</div>