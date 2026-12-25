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
    <?= \App\Services\InlineIconSheet::renderStyleTag() ?>
</head>
<body class="admin-body">
<?php
$currentPath = \App\Core\Request::path();
$adminUser   = auth() ?? [];
$pendingTransfersCount = \App\Repositories\Admin\AdminStatsRepository::countPendingTransfers();
$pendingSyncCount      = \App\Services\Admin\GameSyncQueue::countPending();
$isNavActive = static function (string $prefix) use ($currentPath): bool {
    if ($prefix === '/admin') {
        return $currentPath === '/admin';
    }
    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};
$navGroups = [
    'system' => [
        'label' => 'Hệ thống',
        'title' => 'Hệ thống',
        'badge' => $pendingSyncCount,
        'items' => [
            ['path' => '/admin', 'label' => 'Tổng quan'],
            ['path' => '/admin/sync', 'label' => 'Đồng bộ Game', 'badge' => $pendingSyncCount],
            ['path' => '/admin/audit-logs', 'label' => 'Nhật ký quản trị'],
            ['path' => '/admin/accounts', 'label' => 'Tài khoản'],
            ['path' => '/admin/servers', 'label' => 'Máy chủ'],
            ['path' => '/admin/settings', 'label' => 'Cấu hình Web'],
        ],
    ],
    'finance' => [
        'label' => 'Tài chính',
        'title' => 'Tài chính',
        'badge' => $pendingTransfersCount,
        'items' => [
            ['path' => '/admin/transfers', 'label' => 'Giao dịch nạp', 'badge' => $pendingTransfersCount],
            ['path' => '/admin/packages', 'label' => 'Gói quy đổi'],
        ],
    ],
    'community' => [
        'label' => 'Cộng đồng',
        'title' => 'Cộng đồng',
        'badge' => 0,
        'items' => [
            ['path' => '/admin/content', 'label' => 'Nội dung và Diễn đàn'],
            ['path' => '/admin/guides', 'label' => 'Cẩm nang'],
            ['path' => '/admin/giftcodes', 'label' => 'Giftcode'],
        ],
    ],
    'game' => [
        'label' => 'Dữ liệu',
        'title' => 'Dữ liệu Game',
        'badge' => 0,
        'items' => [
            ['path' => '/admin/recipes', 'label' => 'Công thức'],
            ['path' => '/admin/items', 'label' => 'Vật phẩm'],
            ['path' => '/admin/box-drops', 'label' => 'Drop Hộp Quà'],
            ['path' => '/admin/item-options', 'label' => 'Chỉ số Option'],
            ['path' => '/admin/tasks', 'label' => 'Nhiệm vụ'],
            ['path' => '/admin/daily-tasks', 'label' => 'NV Hằng ngày và Bang'],
            ['path' => '/admin/kol-tasks', 'label' => 'Nhiệm vụ KOL'],
            ['path' => '/admin/bosses', 'label' => 'Boss'],
            ['path' => '/admin/npcs', 'label' => 'NPC'],
            ['path' => '/admin/shops', 'label' => 'Shop'],
            ['path' => '/admin/maps', 'label' => 'Map'],
        ],
    ],
];
$groupIcons = [
    'system' => '<svg class="admin-nav__group-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    'finance' => '<svg class="admin-nav__group-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>',
    'community' => '<svg class="admin-nav__group-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'game' => '<svg class="admin-nav__group-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4.03 3 9 3s9-1.34 9-3"/></svg>',
];
$activeGroupKey = 'system';
foreach ($navGroups as $groupKey => $groupData) {
    foreach ($groupData['items'] as $navItem) {
        if ($isNavActive($navItem['path'])) {
            $activeGroupKey = $groupKey;
            break 2;
        }
    }
}
?>
<div class="admin-shell">
    <div id="adminNavBackdrop" class="admin-sidebar-backdrop" hidden></div>

    <aside id="adminSidebar" class="admin-sidebar" aria-label="Menu quản trị">
        <div class="admin-sidebar__brand">
            <a href="<?= url('/admin') ?>" class="admin-sidebar__logo">BÁ KHÍ <span>ADMIN</span></a>
            <button id="adminNavClose" class="admin-sidebar__close" type="button" aria-label="Đóng menu">&times;</button>
        </div>
        <nav id="adminNav" class="admin-nav">
            <?php foreach ($navGroups as $groupKey => $groupData): ?>
                <?php $isActiveGroup = $groupKey === $activeGroupKey; ?>
                <div class="admin-nav__group <?= $isActiveGroup ? 'is-open' : '' ?>" data-admin-group="<?= e($groupKey) ?>">
                    <button
                        type="button"
                        class="admin-nav__group-btn"
                        data-admin-group-toggle="<?= e($groupKey) ?>"
                        aria-expanded="<?= $isActiveGroup ? 'true' : 'false' ?>"
                        aria-controls="admin-group-list-<?= e($groupKey) ?>"
                    >
                        <span class="admin-nav__group-left">
                            <?= $groupIcons[$groupKey] ?? '' ?>
                            <span><?= e($groupData['title']) ?></span>
                        </span>
                        <span class="admin-nav__group-right">
                            <?php if ($groupData['badge'] > 0): ?>
                                <span class="admin-nav__tab-badge tabular"><?= $groupData['badge'] ?></span>
                            <?php endif; ?>
                            <svg class="admin-nav__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </span>
                    </button>

                    <div
                        id="admin-group-list-<?= e($groupKey) ?>"
                        class="admin-nav__group-list"
                        <?= $isActiveGroup ? '' : 'hidden' ?>
                    >
                        <?php foreach ($groupData['items'] as $navItem): ?>
                            <?php $itemBadge = (int) ($navItem['badge'] ?? 0); ?>
                            <a href="<?= url($navItem['path']) ?>" class="admin-nav__link <?= $isNavActive($navItem['path']) ? 'is-active' : '' ?>">
                                <span><?= e($navItem['label']) ?></span>
                                <?php if ($itemBadge > 0): ?>
                                    <span class="admin-nav__badge tabular"><?= $itemBadge ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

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
                <a href="<?= url('/admin/sync') ?>" class="btn <?= $pendingSyncCount > 0 ? 'btn--primary' : 'btn--ghost' ?> btn--sm">
                    Đồng bộ Game<?php if ($pendingSyncCount > 0): ?> <span class="badge badge--orange tabular"><?= $pendingSyncCount ?></span><?php endif; ?>
                </a>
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