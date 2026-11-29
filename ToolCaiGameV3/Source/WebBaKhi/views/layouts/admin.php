<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'BQT - Ngọc Rồng Ba Khí') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/icon.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme-nro.css') ?>">
    <style>
        .admin-layout {
            display: grid;
            grid-template-columns: 240px 1fr;
            min-height: 100vh;
        }
        .admin-sidebar {
            background: #141820;
            border-right: 1px solid var(--border-color);
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
        }
        .admin-menu {
            list-style: none;
            margin-top: 24px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .admin-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            font-family: var(--font-heading);
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
        }
        .admin-menu a:hover, .admin-menu a.active {
            background: rgba(234, 88, 12, 0.2);
            color: #F97316;
            border-left: 3px solid #EA580C;
        }
        .admin-main {
            padding: 24px 32px;
            overflow-y: auto;
            background: #0E1015;
        }
        @media (max-width: 768px) {
            .admin-layout { grid-template-columns: 1fr; }
            .admin-sidebar { border-right: none; border-bottom: 1px solid var(--border-color); }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 24px;">⚡</span>
                <div>
                    <h3 style="font-size: 16px; color: #EA580C;">BQT BA KHÍ</h3>
                    <span style="font-size: 11px; color: #9CA3AF;">Phiên bản v2.3</span>
                </div>
            </div>

            <ul class="admin-menu">
                <li><a href="<?= url('/admin') ?>">📊 Bảng Tổng Quan</a></li>
                <li><a href="<?= url('/admin/posts') ?>">📝 Quản Lý Bài Viết</a></li>
                <li><a href="<?= url('/admin/revoke') ?>">🔍 Quét & Thu Hồi Item</a></li>
                <li><a href="<?= url('/admin/transactions') ?>">💳 Lịch Sử Giao Dịch</a></li>
                <li><a href="<?= url('/admin/check-data') ?>">🗄️ Kiểm Tra Database</a></li>
                <li style="margin-top: 20px; border-top: 1px solid var(--border-color); padding-top: 12px;">
                    <a href="<?= url('/') ?>" target="_blank" style="color: #60A5FA;">🌐 Về Trang Chủ Web</a>
                </li>
                <li><a href="<?= url('/logout') ?>" style="color: #F87171;">🚪 Đăng Xuất</a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <!-- Header bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <h2><?= e($title ?? 'Quản Trị Hệ Thống') ?></h2>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="badge badge-admin">Super Admin</span>
                    <span style="color: #9CA3AF;"><?= e(auth()['username'] ?? 'Admin') ?></span>
                </div>
            </div>

            <!-- Flash messages -->
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><span>✓</span><div><?= e($msg) ?></div></div>
            <?php endif; ?>
            <?php if ($msg = flash('error')): ?>
                <div class="alert alert-danger"><span>✕</span><div><?= e($msg) ?></div></div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    </div>
</body>
</html>
