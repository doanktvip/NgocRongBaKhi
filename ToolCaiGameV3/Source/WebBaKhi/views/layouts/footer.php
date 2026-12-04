<?php
$appName    = setting('ServerName', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí')));
$zaloUrl    = trim((string) setting('Zalo', ''));
$fanpageUrl = trim((string) setting('Fanpage', ''));
$groupUrl   = trim((string) setting('Group', ''));
$user       = auth();
?>

<footer class="site-footer">
    <div class="container">
        <div class="site-footer__main">
            <div class="footer-brand">
                <a href="<?= url('/') ?>" class="site-brand">
                    <?= e(config('brand.logo_prefix', 'NGỌC RỒNG')) ?> <span><?= e(config('brand.logo_highlight', 'BÁ KHÍ')) ?></span>
                </a>
                <p class="footer-brand__desc">
                    Cổng game MMORPG 2D cày cuốc chuẩn gốc, máy chủ vận hành ổn định 24/7 và cộng đồng thân thiện.
                </p>
                <p class="footer-brand__notice">
                    Lưu ý: Ban Quản Trị không bao giờ chủ động nhắn tin cho người chơi. Hãy cảnh giác với mọi hành vi mạo danh.
                </p>
            </div>

            <nav class="footer-col" aria-label="Khám phá">
                <h2 class="footer-col__title">Khám phá</h2>
                <ul class="footer-links">
                    <li><a href="<?= url('/') ?>" class="footer-link">Trang chủ</a></li>
                    <li><a href="<?= url('/ranking') ?>" class="footer-link">Bảng xếp hạng</a></li>
                    <li><a href="<?= url('/forum') ?>" class="footer-link">Diễn đàn</a></li>
                    <li><a href="<?= url('/giftcode') ?>" class="footer-link">Giftcode</a></li>
                    <li><a href="<?= url('/topup') ?>" class="footer-link">Nạp tiền</a></li>
                </ul>
            </nav>

            <nav class="footer-col" aria-label="Tài khoản và tải game">
                <h2 class="footer-col__title">Tài khoản</h2>
                <ul class="footer-links">
                    <?php if ($user): ?>
                        <li><a href="<?= url('/account') ?>" class="footer-link">Hồ sơ của tôi</a></li>
                        <li><a href="<?= url('/topup') ?>" class="footer-link">Lịch sử nạp</a></li>
                    <?php else: ?>
                        <li><a href="<?= url('/login') ?>" class="footer-link">Đăng nhập</a></li>
                        <li><a href="<?= url('/register') ?>" class="footer-link">Đăng ký tài khoản</a></li>
                    <?php endif; ?>
                    <li><a href="<?= url('/download') ?>" class="footer-link">Tải game</a></li>
                    <li><a href="<?= url('/guide') ?>" class="footer-link">Hướng dẫn tân thủ</a></li>
                </ul>
            </nav>

            <div class="footer-col">
                <h2 class="footer-col__title">Cộng đồng</h2>
                <p class="footer-col__text">Tham gia nhóm để nhận giftcode, cập nhật sự kiện và được Admin hỗ trợ nhanh nhất.</p>
                <div class="footer-socials">
                    <a
                        href="<?= e($zaloUrl !== '' ? $zaloUrl : '#') ?>"
                        class="footer-social"
                        <?= $zaloUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                    >
                        Box Zalo
                    </a>
                    <a
                        href="<?= e($fanpageUrl !== '' ? $fanpageUrl : '#') ?>"
                        class="footer-social"
                        <?= $fanpageUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                    >
                        Fanpage
                    </a>
                    <a
                        href="<?= e($groupUrl !== '' ? $groupUrl : '#') ?>"
                        class="footer-social"
                        <?= $groupUrl !== '' ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                    >
                        Group Cộng Đồng
                    </a>
                </div>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p class="site-footer__copy">
                &copy; <?= date('Y') ?> <?= e($appName) ?>. Chơi game điều độ, bảo vệ sức khỏe.
            </p>
            <button type="button" class="footer-top-btn" data-scroll-top aria-label="Lên đầu trang">
                <span>Lên đầu trang</span>
                <svg class="footer-top-btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-6 6m6-6 6 6"/>
                </svg>
            </button>
        </div>
    </div>
</footer>