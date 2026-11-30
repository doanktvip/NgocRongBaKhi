<?php
$currentPath = \App\Core\Request::path();
$isActive = static function (string $target) use ($currentPath): bool {
    if ($target === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $target || str_starts_with($currentPath, $target . '/');
};
?>
<header class="site-header">
    <div class="container site-header__inner">
        <a href="<?= url('/') ?>" class="site-brand">
            NGỌC RỒNG <span>BA KHÍ</span>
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
                <a href="<?= url('/forum') ?>" class="site-nav__link <?= $isActive('/forum') ? 'is-active' : '' ?>" <?= $isActive('/forum') ? 'aria-current="page"' : '' ?>>Diễn đàn</a>
                <a href="<?= url('/topup') ?>" class="site-nav__link <?= $isActive('/topup') ? 'is-active' : '' ?>" <?= $isActive('/topup') ? 'aria-current="page"' : '' ?>>Nạp thẻ</a>
            </div>
            <div class="site-nav__actions">
                <a href="<?= url('/login') ?>" class="btn btn--ghost <?= $isActive('/login') ? 'is-active' : '' ?>">Đăng nhập</a>
                <a href="<?= url('/register') ?>" class="btn btn--primary <?= $isActive('/register') ? 'is-active' : '' ?>">Đăng ký</a>
            </div>
        </nav>
    </div>
</header>