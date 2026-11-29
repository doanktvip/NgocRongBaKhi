<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Ngọc Rồng Ba Khí - MMORPG Dragon Ball 2D') ?></title>
    <link rel="icon" id="dynamic-favicon" type="image/png" href="<?= asset('img/icon.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/theme-nro.css') ?>">
</head>
<body>

    <!-- Header Navigation -->
    <header class="site-header">
        <div class="container">
            <div class="nav-wrapper">
                <a href="<?= url('/') ?>" class="brand-logo">
                    <div class="brand-icon-box" id="brand-dragon-ball">
                        <canvas id="dragon-ball-canvas" width="40" height="40"></canvas>
                    </div>
                    <span class="brand-title">Ngọc Rồng Ba Khí</span>
                </a>

                <ul class="nav-links">
                    <li><a href="<?= url('/') ?>">Trang Chủ</a></li>
                    <li><a href="<?= url('/gioi-thieu') ?>">Hướng Dẫn</a></li>
                    <li><a href="<?= url('/forum') ?>">Diễn Đàn</a></li>
                    <li><a href="<?= url('/bang-xep-hang') ?>">Bảng Xếp Hạng</a></li>
                    <li><a href="<?= url('/giftcode') ?>">Giftcode</a></li>
                    <li><a href="<?= url('/payment') ?>" class="text-orange">Nạp Thẻ</a></li>
                </ul>

                <div class="nav-auth">
                    <?php if (auth()): ?>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <?php if (is_admin()): ?>
                                <a href="<?= url('/admin') ?>" class="badge badge-admin" style="padding: 6px 10px;">Admin Panel</a>
                            <?php endif; ?>
                            <a href="<?= url('/account/profile') ?>" class="btn btn-dark btn-sm">
                                <span>👤 <?= e(auth()['username']) ?></span>
                                <span style="color: #F59E0B; margin-left: 4px;"><?= number_format(auth()['vnd']) ?>đ</span>
                            </a>
                            <a href="<?= url('/logout') ?>" class="btn btn-primary btn-sm" style="background: #374151;">Thoát</a>
                        </div>
                    <?php else: ?>
                        <a href="<?= url('/login') ?>" class="btn btn-dark btn-sm">Đăng Nhập</a>
                        <a href="<?= url('/register') ?>" class="btn btn-primary btn-sm">Đăng Ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="container" style="flex: 1; padding-top: 24px; padding-bottom: 40px;">
        <!-- Flash Alert Messages -->
        <?php if ($successMsg = flash('success')): ?>
            <div class="alert alert-success">
                <span>✓</span>
                <div><?= e($successMsg) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg = flash('error')): ?>
            <div class="alert alert-danger">
                <span>✕</span>
                <div><?= e($errorMsg) ?></div>
            </div>
        <?php endif; ?>

        <!-- Page Content -->
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <p style="font-weight: 700; color: #E5E7EB; margin-bottom: 6px; font-family: var(--font-heading);">
                NGỌC RỒNG BA KHÍ — MÁY CHỦ MMORPG 2D DRAGON BALL CHUẨN NRO
            </p>
            <p>Phiên bản độc quyền tối ưu trải nghiệm, chống rollback, kinh tế cân bằng.</p>
            <p style="margin-top: 10px; color: #6B7280; font-size: 12px;">© <?= date('Y') ?> NgocRongBaKhi. All rights reserved.</p>
        </div>
    </footer>

    <!-- Frontend Dynamic Scripts -->
    <script>
        window.ASSET_URL = "<?= asset('img/') ?>";
    </script>
    <script src="<?= asset('js/dynamic-icon.js') ?>"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
