<?php
/**
 * NGỌC RỒNG BA KHI - SINGLE ENTRY POINT (FRONT CONTROLLER)
 * Kiến trúc MVC Chuẩn hóa, bảo mật cao, chống SQL Injection & CSRF
 */

// 1. Nạp file cấu hình hệ thống & helpers
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/Core/helpers.php';

// 2. PSR-4 Autoloader cho namespace App
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// 3. Khởi động Session an toàn
\App\Core\Session::start();

use App\Core\Router;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\ModMiddleware;
use App\Middlewares\AdminMiddleware;

// ==========================================
// ĐĂNG KÝ ROUTE CỔNG THÔNG TIN NGƯỜI CHƠI
// ==========================================
Router::get('/', [\App\Controllers\HomeController::class, 'index']);
Router::get('/trang-chu', [\App\Controllers\HomeController::class, 'index']);
Router::get('/bxh', [\App\Controllers\HomeController::class, 'ranking']);
Router::get('/bxh01.php', [\App\Controllers\HomeController::class, 'ranking']);
Router::get('/bxh02.php', [\App\Controllers\HomeController::class, 'ranking']);
Router::get('/tai-ve', [\App\Controllers\HomeController::class, 'download']);
Router::get('/download', [\App\Controllers\HomeController::class, 'download']);

// Xác thực tài khoản người chơi
Router::get('/dang-nhap', [\App\Controllers\AuthController::class, 'showLogin']);
Router::post('/dang-nhap', [\App\Controllers\AuthController::class, 'login']);
Router::get('/dang-ky', [\App\Controllers\AuthController::class, 'showRegister']);
Router::post('/dang-ky', [\App\Controllers\AuthController::class, 'register']);
Router::get('/dang-xuat', [\App\Controllers\AuthController::class, 'logout']);

// Quản lý thông tin tài khoản (Yêu cầu đăng nhập)
Router::get('/tai-khoan', [\App\Controllers\UserController::class, 'profile'], [AuthMiddleware::class]);
Router::post('/tai-khoan/doi-mat-khau', [\App\Controllers\UserController::class, 'changePassword'], [AuthMiddleware::class]);
Router::post('/tai-khoan/kich-hoat', [\App\Controllers\UserController::class, 'activeAccount'], [AuthMiddleware::class]);
Router::post('/tai-khoan/doi-thoi-vang', [\App\Controllers\UserController::class, 'exchangeGoldBar'], [AuthMiddleware::class]);

// ==========================================
// ĐĂNG KÝ ROUTE QUẢN TRỊ (CTV & SUPER ADMIN)
// ==========================================
// Dashboard tổng quan (CTV & Super Admin đều xem được)
Router::get('/admin', [\App\Controllers\Admin\DashboardController::class, 'index'], [ModMiddleware::class]);
Router::get('/admin/dashboard', [\App\Controllers\Admin\DashboardController::class, 'index'], [ModMiddleware::class]);

// Quản lý Tài khoản (CTV chỉ xem, Admin có quyền can thiệp)
Router::get('/admin/accounts', [\App\Controllers\Admin\AccountController::class, 'index'], [ModMiddleware::class]);
Router::post('/admin/accounts/ban', [\App\Controllers\Admin\AccountController::class, 'toggleBan'], [AdminMiddleware::class]);
Router::post('/admin/accounts/set-role', [\App\Controllers\Admin\AccountController::class, 'setRole'], [AdminMiddleware::class]);
Router::post('/admin/accounts/add-money', [\App\Controllers\Admin\AccountController::class, 'addMoney'], [AdminMiddleware::class]);

// Quản lý Nhân vật (CTV xem chi tiết, Admin sửa chỉ số khi offline)
Router::get('/admin/players', [\App\Controllers\Admin\PlayerController::class, 'index'], [ModMiddleware::class]);
Router::get('/admin/players/detail', [\App\Controllers\Admin\PlayerController::class, 'detail'], [ModMiddleware::class]);
Router::post('/admin/players/update', [\App\Controllers\Admin\PlayerController::class, 'update'], [AdminMiddleware::class]);

// Soi Vật phẩm Toàn Server & Chống Bug Dup (Chuẩn AWN CheckData)
Router::get('/admin/items', [\App\Controllers\Admin\ItemController::class, 'index'], [ModMiddleware::class]);

// Tra cứu Lịch sử Giao dịch (Hỗ trợ CTV & Admin giải quyết tranh chấp/scam)
Router::get('/admin/tradelog', [\App\Controllers\Admin\TradeLogController::class, 'index'], [ModMiddleware::class]);

// Quản lý Giftcode (Chỉ Super Admin)
Router::get('/admin/giftcode', [\App\Controllers\Admin\GiftcodeController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/giftcode/create', [\App\Controllers\Admin\GiftcodeController::class, 'create'], [AdminMiddleware::class]);
Router::post('/admin/giftcode/delete', [\App\Controllers\Admin\GiftcodeController::class, 'delete'], [AdminMiddleware::class]);

// Nhật ký hoạt động Audit Log (CTV & Admin xem minh bạch)
Router::get('/admin/logs', [\App\Controllers\Admin\AuditLogController::class, 'index'], [ModMiddleware::class]);

// ==========================================
// ĐIỀU HƯỚNG REQUEST
// ==========================================
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
Router::dispatch($requestUri, $requestMethod);
