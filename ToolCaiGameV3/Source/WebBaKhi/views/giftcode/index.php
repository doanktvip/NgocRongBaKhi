<section class="giftcode-page">
    <div class="container">
        <div class="giftcode-head">
            <h1 class="giftcode-head__title">Giftcode Tân Thủ &amp; Sự Kiện</h1>
            <p class="giftcode-head__sub">Sao chép mã quà tặng đang mở và nhập trực tiếp trong game để nhận phần thưởng.</p>
        </div>

        <?php if (empty($giftcodes)): ?>
            <div class="card" style="text-align: center; padding: 36px 20px; margin-bottom: 24px;">
                <p class="text-muted" style="margin: 0;">
                    Hiện chưa có Giftcode công khai nào. Hãy theo dõi sự kiện trên Diễn đàn hoặc Fanpage.
                </p>
            </div>
        <?php else: ?>
            <div class="giftcode-grid">
                <?php foreach ($giftcodes as $gc): ?>
                    <?php
                    $expTs       = strtotime((string) ($gc['expired'] ?? '')) ?: 0;
                    $expYear     = $expTs > 0 ? (int) date('Y', $expTs) : 0;
                    $isPermanent = $expYear >= 2099;
                    ?>
                    <article class="card giftcode-card">
                        <div class="giftcode-card__top">
                            <span class="giftcode-card__code"><?= e((string) $gc['code']) ?></span>
                            <button type="button"
                                    class="btn btn--primary"
                                    data-copy-code="<?= e((string) $gc['code']) ?>">Copy mã</button>
                        </div>

                        <div class="giftcode-card__meta">
                            <span class="badge badge--gold">Còn <?= number_format((int) $gc['count_left']) ?> lượt</span>
                            <?php if ($isPermanent): ?>
                                <span class="badge badge--forever">Vĩnh viễn</span>
                            <?php elseif ($expTs > 0): ?>
                                <span class="badge">HSD: <?= e(date('d/m/Y H:i', $expTs)) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($gc['rewards'])): ?>
                            <ul class="giftcode-rewards">
                                <?php foreach ($gc['rewards'] as $rw): ?>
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

