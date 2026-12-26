<?php
$currentPath = \App\Core\Request::path();
$isActive = static function (string $target) use ($currentPath): bool {
    if ($target === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $target || str_starts_with($currentPath, $target . '/');
};
$user = auth();
$isAdmin = is_admin();
$pinVerified = $isAdmin && \App\Services\AuthService::isAdminPinVerified();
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
                <a href="<?= url('/ranking') ?>" class="site-nav__link <?= $isActive('/ranking') ? 'is-active' : '' ?>" <?= $isActive('/ranking') ? 'aria-current="page"' : '' ?>>Xếp hạng</a>
                <a href="<?= url('/forum') ?>" class="site-nav__link <?= $isActive('/forum') ? 'is-active' : '' ?>" <?= $isActive('/forum') ? 'aria-current="page"' : '' ?>>Diễn đàn</a>
                <a href="<?= url('/guide') ?>" class="site-nav__link <?= $isActive('/guide') ? 'is-active' : '' ?>" <?= $isActive('/guide') ? 'aria-current="page"' : '' ?>>Cẩm nang</a>
                <a href="<?= url('/giftcode') ?>" class="site-nav__link <?= $isActive('/giftcode') ? 'is-active' : '' ?>" <?= $isActive('/giftcode') ? 'aria-current="page"' : '' ?>>Giftcode</a>
                <a href="<?= url('/download') ?>" class="site-nav__link <?= $isActive('/download') ? 'is-active' : '' ?>" <?= $isActive('/download') ? 'aria-current="page"' : '' ?>>Tải game</a>
            </div>
            <div class="site-nav__actions">
                <a href="<?= url('/topup') ?>" class="btn btn--gold <?= $isActive('/topup') ? 'is-active' : '' ?>" <?= $isActive('/topup') ? 'aria-current="page"' : '' ?>>Nạp tiền</a>
                <?php if ($user): ?>
                    <div class="account-menu">
                        <button
                            id="accountMenuBtn"
                            type="button"
                            class="btn btn--ghost account-menu__trigger"
                            aria-expanded="false"
                            aria-haspopup="menu"
                            aria-controls="accountMenu"
                        >
                            <span class="account-menu__name"><?= e($user['username'] ?? 'Tài khoản') ?></span>
                            <span class="account-menu__caret" aria-hidden="true">&#9662;</span>
                        </button>
                        <div id="accountMenu" class="account-menu__panel" role="menu" hidden>
                            <div class="account-menu__balances">
                                <div class="account-menu__balance-row">
                                    <span>VNĐ</span>
                                    <strong class="tabular"><?= number_format((int) ($user['vnd'] ?? 0), 0, ',', '.') ?> đ</strong>
                                </div>
                                <div class="account-menu__balance-row">
                                    <span>Hồng Ngọc</span>
                                    <strong class="tabular account-menu__balance-ruby"><?= number_format((int) ($user['hong_ngoc'] ?? 0), 0, ',', '.') ?></strong>
                                </div>
                            </div>
                            <a href="<?= url('/account') ?>" class="account-menu__item" role="menuitem">Hồ sơ tài khoản</a>
                            <?php if ($isAdmin): ?>
                                <a href="<?= url('/admin') ?>" class="account-menu__item account-menu__item--admin" role="menuitem" <?= !$pinVerified ? 'data-admin-pin-trigger="1"' : '' ?>>Quản trị</a>
                            <?php endif; ?>
                            <form method="POST" action="<?= url('/logout') ?>" class="account-menu__logout-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="account-menu__logout" role="menuitem">Đăng xuất</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= url('/login') ?>" class="btn btn--ghost <?= $isActive('/login') ? 'is-active' : '' ?>">Đăng nhập</a>
                    <a href="<?= url('/register') ?>" class="btn btn--primary <?= $isActive('/register') ? 'is-active' : '' ?>">Đăng ký</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>