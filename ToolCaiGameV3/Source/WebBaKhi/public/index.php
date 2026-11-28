<?php

/**
 * Front Controller - Ngọc Rồng Ba Khi
 * Điều hướng toàn bộ URL qua Routing & PSR-4 Autoload
 */

// Bật session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. PSR-4 Autoload fallback (nếu chưa chạy composer dump-autoload)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// 2. Nạp cấu hình từ .env
$envFile = dirname(__DIR__) . '/.env';
\App\Config\Env::load($envFile);

// 3. Phân giải URL
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Chuẩn hóa URI (loại bỏ base path /webbakhi/public nếu chạy trên XAMPP subfolder)
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
if ($scriptName !== '/' && str_starts_with($uri, $scriptName)) {
    $uri = substr($uri, strlen($scriptName));
}
$uri = '/' . trim($uri, '/');

// 4. Định tuyến (Router)
try {
    if ($uri === '/' || $uri === '/home') {
        $controller = new \App\Controllers\HomeController();
        $controller->index();
    } elseif ($uri === '/auth/login') {
        $controller = new \App\Controllers\AuthController();
        if ($method === 'POST') {
            $controller->login();
        } else {
            $controller->showLogin();
        }
    } elseif ($uri === '/auth/register') {
        $controller = new \App\Controllers\AuthController();
        if ($method === 'POST') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
    } elseif ($uri === '/auth/logout') {
        $controller = new \App\Controllers\AuthController();
        $controller->logout();
    } elseif ($uri === '/admin' || $uri === '/admin/dashboard') {
        $controller = new \App\Controllers\AdminController();
        $controller->dashboard();
    } elseif ($uri === '/admin/items') {
        $controller = new \App\Controllers\AdminController();
        $controller->items();
    } elseif ($uri === '/admin/icon') {
        $controller = new \App\Controllers\AdminController();
        $controller->serveIcon();
    } elseif ($uri === '/admin/toggle-ban' && $method === 'POST') {
        $controller = new \App\Controllers\AdminController();
        $controller->toggleBan();
    } elseif ($uri === '/admin/toggle-admin' && $method === 'POST') {
        $controller = new \App\Controllers\AdminController();
        $controller->toggleAdmin();
    } else {
        http_response_code(404);
        echo "<h2 style='text-align:center;margin-top:50px;'>404 - Trang không tồn tại</h2><p style='text-align:center;'><a href='/'>Quay lại trang chủ</a></p>";
    }
} catch (\Throwable $e) {
    http_response_code(500);
    echo "<h2 style='text-align:center;margin-top:50px;color:red;'>500 - Lỗi hệ thống</h2>";
    echo "<p style='text-align:center;'>" . htmlspecialchars($e->getMessage()) . "</p>";
}
