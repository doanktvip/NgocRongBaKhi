<?php
$currentPath = \App\Core\Request::path();
$isActive = static function (string $target) use ($currentPath): bool {
    if ($target === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $target || str_starts_with($currentPath, $target . '/');
};
$isForumSection = $isActive('/forum') || $isActive('/guide');
$user = auth();
?>
<header class="site-header">
    <div class="container site-header__inner">
        <a href="<?= url('/') ?>" class="site-brand">
            <?= e(config('brand.logo_prefix', 'NGỌC RỒNG')) ?> <span><?= e(config('brand.logo_highlight', 'BÁ KHÍ')) ?></span>
        </a>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Mở menu" aria-expanded="false">
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </button>

        <nav class="site-nav" id="siteNav">
            <div class="site-nav__links">
                <a href="<?= url('/') ?>" class="site-nav__link <?= $isActive('/') ? 'is-active' : '' ?>" <?= $isActive('/') ? 'aria-current="page"' : '' ?>>Trang chủ</a>
                <a href="<?= url('/ranking') ?>" class="site-nav__link <?= $isActive('/ranking') ? 'is-active' : '' ?>" <?= $isActive('/ranking') ? 'aria-current="page"' : '' ?>>Bảng xếp hạng</a>
                <a href="<?= url('/forum') ?>" class="site-nav__link <?= $isForumSection ? 'is-active' : '' ?>" <?= $isForumSection ? 'aria-current="page"' : '' ?>>Diễn đàn</a>
                <a href="<?= url('/download') ?>" class="site-nav__link <?= $isActive('/download') ? 'is-active' : '' ?>" <?= $isActive('/download') ? 'aria-current="page"' : '' ?>>Tải game</a>
                <a href="<?= url('/giftcode') ?>" class="site-nav__link <?= $isActive('/giftcode') ? 'is-active' : '' ?>" <?= $isActive('/giftcode') ? 'aria-current="page"' : '' ?>>Giftcode</a>
                <a href="<?= url('/topup') ?>" class="site-nav__link <?= $isActive('/topup') ? 'is-active' : '' ?>" <?= $isActive('/topup') ? 'aria-current="page"' : '' ?>>Nạp tiền</a>
            </div>
            <div class="site-nav__actions">
                <?php if ($user): ?>
                    <?php if (is_admin()): ?>
                        <a href="<?= url('/admin') ?>" class="btn btn--gold <?= $isActive('/admin') ? 'is-active' : '' ?>" <?= !\App\Services\AuthService::isAdminPinVerified() ? 'data-admin-pin-trigger="1"' : '' ?>>Quản trị</a>
                    <?php endif; ?>
                    <a href="<?= url('/account') ?>" class="btn btn--ghost <?= $isActive('/account') ? 'is-active' : '' ?>">
                        <?= e($user['username'] ?? 'Tài khoản') ?>
                    </a>
                    <form method="POST" action="<?= url('/logout') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--primary btn--full">Đăng xuất</button>
                    </form>
                <?php else: ?>
                    <a href="<?= url('/login') ?>" class="btn btn--ghost <?= $isActive('/login') ? 'is-active' : '' ?>">Đăng nhập</a>
                    <a href="<?= url('/register') ?>" class="btn btn--primary <?= $isActive('/register') ? 'is-active' : '' ?>">Đăng ký</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>