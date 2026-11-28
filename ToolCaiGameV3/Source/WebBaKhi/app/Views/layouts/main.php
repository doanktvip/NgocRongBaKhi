<?php
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
if ($basePath === '/' || $basePath === '\\') {
    $basePath = '';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Ngọc Rồng Ba Khi') ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/theme-nro.css">
    <!-- Dynamic Animated Favicon: Tự động đổi xoay vòng từ 1.png đến 7.png -->
    <link id="site-favicon" rel="icon" type="image/png" href="<?= $basePath ?>/assets/img/1.png">
</head>
<body>
    <div class="nro-container">
        <!-- Header Banner -->
        <header class="nro-header">
            <div class="logo-box">
                <a href="<?= $basePath ?>/">
                    <!-- Dynamic Animated Logo: Tự động xoay vòng ảnh ngọc rồng -->
                    <img id="site-logo" src="<?= $basePath ?>/assets/img/1.png" alt="Logo Ngọc Rồng Ba Khi" class="logo-img">
                    <h1 class="site-title">NGỌC RỒNG BA KHI</h1>
                </a>
            </div>
            <p class="site-tagline">Máy Chủ Ngọc Rồng Online - Đồ Họa Đỉnh Cao, Miễn Phí 100%</p>
        </header>

        <!-- Navbar Navigation -->
        <nav class="nro-navbar">
            <ul class="nav-links">
                <li><a href="<?= $basePath ?>/">Trang Chủ</a></li>
                <li><a href="<?= $basePath ?>/#download">Tải Game</a></li>
                <li><a href="<?= $basePath ?>/#ranking">Bảng Xếp Hạng</a></li>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <?php if (!empty($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
                        <li><a href="<?= $basePath ?>/admin/dashboard" class="btn-admin">Admin Panel</a></li>
                    <?php endif; ?>
                    <li class="user-info">Chào, <strong><?= htmlspecialchars($_SESSION['username'] ?? '') ?></strong></li>
                    <li><a href="<?= $basePath ?>/auth/logout" class="btn-logout">Đăng Xuất</a></li>
                <?php else: ?>
                    <li><a href="<?= $basePath ?>/auth/login" class="btn-login">Đăng Nhập</a></li>
                    <li><a href="<?= $basePath ?>/auth/register" class="btn-register">Đăng Ký</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Main Body Content -->
        <main class="nro-content">
            <?= $content ?? '' ?>
        </main>

        <!-- Footer -->
        <footer class="nro-footer">
            <p>&copy; <?= date('Y') ?> Ngọc Rồng Ba Khi. Bản quyền trò chơi thuộc về nhà phát triển.</p>
            <p>Trang chủ chính thức hỗ trợ Java, Android APK, iOS và PC Client.</p>
        </footer>
    </div>

    <!-- Script đổi icon & favicon xoay vòng liên tục -->
    <script src="<?= $basePath ?>/assets/js/dynamic-icon.js"></script>
</body>
</html>
