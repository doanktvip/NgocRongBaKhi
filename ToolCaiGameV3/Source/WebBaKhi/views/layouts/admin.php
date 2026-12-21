<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Quản trị') ?></title>
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/admin-base.css') ?>">
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= e(url('assets/img/')) ?>" data-count="<?= (int) config('ui.favicon_count', 7) ?>" data-interval="<?= (int) config('ui.favicon_interval_ms', 1000) ?>" defer></script>
    <?php foreach ($styles ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
</head>
<body class="admin-body">
<?php
$currentPath = \App\Core\Request::path();
$adminUser   = auth() ?? [];
$pendingTransfersCount = \App\Repositories\Admin\AdminStatsRepository::countPendingTransfers();
$isNavActive = static function (string $prefix) use ($currentPath): bool {
    if ($prefix === '/admin') {
        return $currentPath === '/admin';
    }
    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};
?>
<div class="admin-shell">
    <div id="adminNavBackdrop" class="admin-sidebar-backdrop" hidden></div>

    <aside id="adminSidebar" class="admin-sidebar" aria-label="Menu quản trị">
        <div class="admin-sidebar__brand">
            <a href="<?= url('/admin') ?>" class="admin-sidebar__logo">BÁ KHÍ <span>ADMIN</span></a>
            <button id="adminNavClose" class="admin-sidebar__close" type="button" aria-label="Đóng menu">&times;</button>
        </div>
        <nav id="adminNav" class="admin-nav">
            <div class="admin-nav__group-title">Hệ thống</div>
            <a href="<?= url('/admin') ?>" class="admin-nav__link <?= $isNavActive('/admin') ? 'is-active' : '' ?>">Tổng quan</a>
            <a href="<?= url('/admin/accounts') ?>" class="admin-nav__link <?= $isNavActive('/admin/accounts') ? 'is-active' : '' ?>">Tài khoản</a>
            <a href="<?= url('/admin/servers') ?>" class="admin-nav__link <?= $isNavActive('/admin/servers') ? 'is-active' : '' ?>">Máy chủ</a>
            <a href="<?= url('/admin/settings') ?>" class="admin-nav__link <?= $isNavActive('/admin/settings') ? 'is-active' : '' ?>">Cấu hình Web</a>

            <div class="admin-nav__group-title">Tài chính</div>
            <a href="<?= url('/admin/transfers') ?>" class="admin-nav__link <?= $isNavActive('/admin/transfers') ? 'is-active' : '' ?>">
                <span>Giao dịch nạp</span>
                <?php if ($pendingTransfersCount > 0): ?>
                    <span class="admin-nav__badge tabular"><?= $pendingTransfersCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= url('/admin/packages') ?>" class="admin-nav__link <?= $isNavActive('/admin/packages') ? 'is-active' : '' ?>">Gói quy đổi</a>

            <div class="admin-nav__group-title">Cộng đồng</div>
            <a href="<?= url('/admin/content') ?>" class="admin-nav__link <?= $isNavActive('/admin/content') ? 'is-active' : '' ?>">Nội dung và Diễn đàn</a>
            <a href="<?= url('/admin/guides') ?>" class="admin-nav__link <?= $isNavActive('/admin/guides') ? 'is-active' : '' ?>">Cẩm nang</a>
            <a href="<?= url('/admin/giftcodes') ?>" class="admin-nav__link <?= $isNavActive('/admin/giftcodes') ? 'is-active' : '' ?>">Giftcode</a>

            <div class="admin-nav__group-title">Dữ liệu Game</div>
            <a href="<?= url('/admin/recipes') ?>" class="admin-nav__link <?= $isNavActive('/admin/recipes') ? 'is-active' : '' ?>">Công thức</a>
            <a href="<?= url('/admin/items') ?>" class="admin-nav__link <?= $isNavActive('/admin/items') ? 'is-active' : '' ?>">Vật phẩm</a>
            <a href="<?= url('/admin/item-options') ?>" class="admin-nav__link <?= $isNavActive('/admin/item-options') ? 'is-active' : '' ?>">Chỉ số Option</a>
            <a href="<?= url('/admin/tasks') ?>" class="admin-nav__link <?= $isNavActive('/admin/tasks') ? 'is-active' : '' ?>">Nhiệm vụ</a>
            <a href="<?= url('/admin/bosses') ?>" class="admin-nav__link <?= $isNavActive('/admin/bosses') ? 'is-active' : '' ?>">Boss</a>
            <a href="<?= url('/admin/npcs') ?>" class="admin-nav__link <?= $isNavActive('/admin/npcs') ? 'is-active' : '' ?>">NPC</a>
            <a href="<?= url('/admin/shops') ?>" class="admin-nav__link <?= $isNavActive('/admin/shops') ? 'is-active' : '' ?>">Shop</a>
            <a href="<?= url('/admin/maps') ?>" class="admin-nav__link <?= $isNavActive('/admin/maps') ? 'is-active' : '' ?>">Map</a>

            <a href="<?= url('/') ?>" class="admin-nav__link admin-nav__link--muted">&larr; Về trang chủ</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar__left">
                <button id="adminNavToggle" class="admin-nav-toggle" type="button" aria-label="Mở menu quản trị" aria-controls="adminSidebar" aria-expanded="false">
                    <span class="nav-toggle__bar"></span>
                    <span class="nav-toggle__bar"></span>
                    <span class="nav-toggle__bar"></span>
                </button>
                <h1 class="admin-topbar__title"><?= e($title ?? 'Quản trị') ?></h1>
            </div>
            <div class="admin-topbar__actions">
                <?php if ((int) \App\Core\Settings::get('status', 1) === 0): ?>
                    <a href="<?= url('/admin/settings') ?>" class="badge badge--orange admin-topbar__badge">Web đang Bảo trì</a>
                <?php endif; ?>
                <span class="admin-topbar__user"><?= e($adminUser['username'] ?? 'Admin') ?></span>
                <form method="POST" action="<?= url('/account/pin/lock') ?>" class="admin-topbar__lock-form">
                    <?= \App\Core\Csrf::field() ?>
                    <button class="btn btn--danger admin-topbar__lock-btn" type="submit">Khóa PIN</button>
                </form>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($msg = \App\Core\Flash::get('success')): ?>
                <div class="alert alert--success admin-flash"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = \App\Core\Flash::get('error')): ?>
                <div class="alert alert--error admin-flash"><?= e($msg) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<div id="confirm-modal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
    <div class="modal">
        <h3 id="confirm-modal-title" class="modal__title">Xác nhận thao tác</h3>
        <p id="confirm-modal-body" class="modal__body"></p>
        <div class="modal__actions">
            <button id="confirm-modal-cancel" class="btn btn--ghost" type="button">Hủy</button>
            <button id="confirm-modal-ok" class="btn btn--primary" type="button">Xác nhận</button>
        </div>
    </div>
</div>

<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/confirm-modal.js') ?>" defer></script>
<?php foreach ($scripts ?? [] as $js): ?>
    <script src="<?= asset($js) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>