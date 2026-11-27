<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Quản Trị Hệ Thống - NRO Ba Khi') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #121417;
            color: #d1d5db;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background-color: #1a1e24;
            border-right: 1px solid #2d333b;
        }
        .sidebar .nav-link {
            color: #9ca3af;
            padding: 12px 18px;
            font-size: 0.95rem;
            border-radius: 6px;
            margin-bottom: 4px;
            transition: all 0.2s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #ffffff;
            background-color: #262c36;
        }
        .sidebar .nav-link i {
            width: 24px;
        }
        .sidebar-heading {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            padding: 15px 18px 5px;
            font-weight: 700;
        }
        .navbar-admin {
            background-color: #1a1e24;
            border-bottom: 1px solid #2d333b;
        }
        .card-custom {
            background-color: #1e232b;
            border: 1px solid #2d333b;
            border-radius: 8px;
        }
        .table-custom {
            color: #e5e7eb;
        }
        .table-custom th {
            background-color: #262c36;
            color: #9ca3af;
            border-color: #2d333b;
            font-weight: 600;
        }
        .table-custom td {
            border-color: #2d333b;
            vertical-align: middle;
        }
        .stat-card {
            border-radius: 8px;
            border: 1px solid #2d333b;
            padding: 20px;
            background-color: #1e232b;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-3 d-flex flex-column">
                <div class="d-flex align-items-center mb-4 px-2">
                    <img src="/images/bakhi_meme.jpg" alt="Logo" width="36" height="36" class="rounded-circle me-2 border border-info">
                    <div>
                        <h6 class="text-white fw-bold mb-0">NRO BÁ KHÍ</h6>
                        <small class="text-muted" style="font-size: 0.75rem;">HỆ THỐNG QUẢN TRỊ</small>
                    </div>
                </div>

                <div class="sidebar-heading">Menu Chính</div>
                <nav class="nav flex-column mb-3">
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/dashboard') || rtrim($_SERVER['REQUEST_URI'] ?? '', '/') === url('/admin') ? 'active' : '' ?>" href="<?= url('/admin') ?>">
                        <i class="fas fa-chart-line text-primary"></i> Tổng Quan
                    </a>
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/accounts') ? 'active' : '' ?>" href="<?= url('/admin/accounts') ?>">
                        <i class="fas fa-users text-info"></i> Quản Lý Tài Khoản
                    </a>
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/players') ? 'active' : '' ?>" href="<?= url('/admin/players') ?>">
                        <i class="fas fa-gamepad text-success"></i> Quản Lý Nhân Vật
                    </a>
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/items') ? 'active' : '' ?>" href="<?= url('/admin/items') ?>">
                        <i class="fas fa-search-plus text-warning"></i> Soi Đồ Toàn Server
                    </a>
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/tradelog') ? 'active' : '' ?>" href="<?= url('/admin/tradelog') ?>">
                        <i class="fas fa-exchange-alt text-info"></i> Soi Lịch Sử GD
                    </a>
                </nav>

                <?php if (\App\Core\Auth::isAdmin()): ?>
                <div class="sidebar-heading text-danger">Super Admin</div>
                <nav class="nav flex-column mb-3">
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/giftcode') ? 'active' : '' ?>" href="<?= url('/admin/giftcode') ?>">
                        <i class="fas fa-gift text-danger"></i> Quản Lý Giftcode
                    </a>
                </nav>
                <?php endif; ?>

                <div class="sidebar-heading">Bảo Mật & Nhật Ký</div>
                <nav class="nav flex-column mb-auto">
                    <a class="nav-link <?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/logs') ? 'active' : '' ?>" href="<?= url('/admin/logs') ?>">
                        <i class="fas fa-clipboard-list text-secondary"></i> Nhật Ký Hoạt Động
                    </a>
                </nav>

                <hr class="border-secondary my-3">
                <div class="px-2">
                    <a href="<?= url('/') ?>" class="btn btn-outline-secondary btn-sm w-100 mb-2">
                        <i class="fas fa-external-link-alt me-1"></i> Xem Trang Chủ
                    </a>
                    <a href="<?= url('/dang-xuat') ?>" class="btn btn-outline-danger btn-sm w-100">
                        <i class="fas fa-sign-out-alt me-1"></i> Đăng Xuất
                    </a>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="col-md-9 col-lg-10">
                <!-- Top Navbar -->
                <nav class="navbar navbar-admin px-4 py-3">
                    <div class="d-flex align-items-center">
                        <span class="fs-5 fw-bold text-white"><?= htmlspecialchars($title ?? 'Quản Trị') ?></span>
                    </div>
                    <div class="d-flex align-items-center">
                        <?php 
                            $u = \App\Core\Auth::user();
                            $isAdmin = \App\Core\Auth::isAdmin();
                            $isMod = \App\Core\Auth::isMod();
                        ?>
                        <div class="text-end me-3">
                            <div class="text-white fw-bold"><?= htmlspecialchars($u['username'] ?? 'Admin') ?></div>
                            <?php if ($isAdmin): ?>
                                <span class="badge bg-danger shadow-sm"><i class="fas fa-shield-alt me-1"></i> SUPER ADMIN</span>
                            <?php elseif ($isMod): ?>
                                <span class="badge bg-success shadow-sm"><i class="fas fa-user-shield me-1"></i> CỘNG TÁC VIÊN</span>
                            <?php endif; ?>
                        </div>
                        <img src="/images/favicon-32x32.png" width="38" height="38" class="rounded-circle border border-secondary" alt="Avatar">
                    </div>
                </nav>

                <!-- Page Body -->
                <div class="p-4">
                    <!-- Flash Messages -->
                    <?php if ($msg = \App\Core\Session::getFlash('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show bg-success text-white border-0 shadow-sm" role="alert">
                            <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($msg) ?>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($msg = \App\Core\Session::getFlash('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show bg-danger text-white border-0 shadow-sm" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($msg) ?>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?= $content ?? '' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
