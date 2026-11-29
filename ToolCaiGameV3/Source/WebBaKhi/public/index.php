<?php

/**
 * Front Controller - Ngọc Rồng Ba Khí
 * PHP 8.1+ Pure MVC Architecture
 */

define('APP_ROOT', dirname(__DIR__));

// 1. PSR-4 Autoload fallback (cho phép chạy trơn tru kể cả khi chưa chạy composer dump-autoload)
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/app/';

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

// Nạp Composer Autoload nếu đã cài đặt
$composerAutoload = APP_ROOT . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// 2. Nạp helper functions
require_once APP_ROOT . '/app/Core/helpers.php';

// 3. Nạp .env (ưu tiên vlucas/phpdotenv nếu có, fallback parse thủ công an toàn)
$envFile = APP_ROOT . '/.env';
if (class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = \Dotenv\Dotenv::createImmutable(APP_ROOT);
    $dotenv->safeLoad();
} elseif (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if ((str_starts_with($v, '"') && str_ends_with($v, '"')) ||
                (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                $v = substr($v, 1, -1);
            } else {
                // Tách bỏ comment cuối dòng nếu có
                $v = trim(explode('#', $v)[0]);
            }
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
            putenv("{$k}={$v}");
        }
    }
}

// 4. Thiết lập múi giờ chuẩn Việt Nam (tránh lệch giờ log, giao dịch và nạp thẻ trên XAMPP)
date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'));

// 5. Khởi tạo Session & Error Handler
\App\Core\Session::start();
\App\Core\ErrorHandler::register();

// 6. Nạp Web Routes & Dispatch Router
require_once APP_ROOT . '/routes/web.php';

$request = new \App\Core\Request();
\App\Core\Router::dispatch($request);
