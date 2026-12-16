<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Quản trị') ?></title>
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/admin.css') ?>">
    <script src="<?= asset('js/favicon.js') ?>" data-base="<?= e(url('assets/img/')) ?>" data-count="<?= (int) config('ui.favicon_count', 7) ?>" data-interval="<?= (int) config('ui.favicon_interval_ms', 1000) ?>"></script>
    <?php foreach ($styles ?? [] as $css): ?>
        <link rel="stylesheet" href="<?= asset($css) ?>">
    <?php endforeach; ?>
</head>
<body class="admin-body">
<?php
$currentPath = \App\Core\Request::path();
$adminUser   = auth() ?? [];
$isNavActive = static function (string $prefix) use ($currentPath): bool {
    if ($prefix === '/admin') {
        return $currentPath === '/admin';
    }
    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};
?>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__brand">
            <a href="<?= url('/admin') ?>" class="admin-sidebar__logo">BA KHI <span>ADMIN</span></a>
        </div>
        <nav class="admin-nav">
            <a href="<?= url('/admin') ?>" class="admin-nav__link <?= $isNavActive('/admin') ? 'is-active' : '' ?>">Tổng quan</a>
            <a href="<?= url('/admin/accounts') ?>" class="admin-nav__link <?= $isNavActive('/admin/accounts') ? 'is-active' : '' ?>">Tài khoản</a>
            <a href="<?= url('/admin/content') ?>" class="admin-nav__link <?= $isNavActive('/admin/content') ? 'is-active' : '' ?>">Nội dung và Diễn đàn</a>
            <a href="<?= url('/admin/settings') ?>" class="admin-nav__link <?= $isNavActive('/admin/settings') ? 'is-active' : '' ?>">Cấu hình Web</a>
            <a href="<?= url('/admin/servers') ?>" class="admin-nav__link <?= $isNavActive('/admin/servers') ? 'is-active' : '' ?>">Máy chủ</a>
            <a href="<?= url('/admin/giftcodes') ?>" class="admin-nav__link <?= $isNavActive('/admin/giftcodes') ? 'is-active' : '' ?>">Giftcode</a>
            <a href="<?= url('/admin/transfers') ?>" class="admin-nav__link <?= $isNavActive('/admin/transfers') ? 'is-active' : '' ?>">Giao dịch nạp</a>
            <a href="<?= url('/admin/items') ?>" class="admin-nav__link <?= $isNavActive('/admin/items') ? 'is-active' : '' ?>">Vật phẩm</a>
            <a href="<?= url('/admin/item-options') ?>" class="admin-nav__link <?= $isNavActive('/admin/item-options') ? 'is-active' : '' ?>">Chỉ số Option</a>
            <a href="<?= url('/admin/tasks') ?>" class="admin-nav__link <?= $isNavActive('/admin/tasks') ? 'is-active' : '' ?>">Nhiệm vụ</a>
            <a href="<?= url('/') ?>" class="admin-nav__link admin-nav__link--muted">&larr; Về trang chủ</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <h1 class="admin-topbar__title"><?= e($title ?? 'Quản trị') ?></h1>
            <div class="admin-topbar__actions">
                <?php if ((int) \App\Core\Settings::get('status', 1) === 0): ?>
                    <a href="<?= url('/admin/settings') ?>" class="badge badge--orange" style="text-decoration: none;">Web đang Bảo trì</a>
                <?php endif; ?>
                <span class="admin-topbar__user"><?= e($adminUser['username'] ?? 'Admin') ?></span>
                <form method="POST" action="<?= url('/account/pin/lock') ?>" style="margin: 0;">
                    <?= \App\Core\Csrf::field() ?>
                    <button class="btn btn--danger" type="submit" style="padding: 6px 12px; font-size: 0.82rem;">Khóa phiên PIN</button>
                </form>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($msg = \App\Core\Flash::get('success')): ?>
                <div class="alert alert--success" style="margin-bottom: 16px;"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = \App\Core\Flash::get('error')): ?>
                <div class="alert alert--error" style="margin-bottom: 16px;"><?= e($msg) ?></div>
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
<script src="<?= asset('js/confirm-modal.js') ?>"></script>
<?php foreach ($scripts ?? [] as $js): ?>
    <script src="<?= asset($js) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
