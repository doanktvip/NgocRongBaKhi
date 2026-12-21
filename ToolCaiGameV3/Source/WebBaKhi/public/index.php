<?php

/**
 * Front Controller - Ngọc Rồng Bá Khí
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
                $v = trim(explode('#', $v)[0]);
            }
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
            putenv("{$k}={$v}");
        }
    }
}

// 4. Security Headers (Giai đoạn 5: bổ sung COOP, HSTS khi HTTPS và CSP-Report-Only)
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
        || ($trustProxy && $forwardedProto === 'https');
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header(
        "Content-Security-Policy: "
        . "default-src 'self'; "
        . "script-src 'self' https://challenges.cloudflare.com https://cdn.jsdelivr.net; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "img-src 'self' data: blob: https:; "
        . "frame-src 'self' https://challenges.cloudflare.com; "
        . "connect-src 'self' https://challenges.cloudflare.com; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'"
    );
}

// 5. Thiết lập múi giờ chuẩn
date_default_timezone_set((string) env('APP_TIMEZONE', config('app.timezone', 'Asia/Ho_Chi_Minh')));

// 6. Khởi tạo Error Handler & Request sớm để tránh mở Session trên route tĩnh/icon
\App\Core\ErrorHandler::register();
$request = new \App\Core\Request();
$reqPath = $request->path();

// Chỉ bỏ qua Session & Auto-Login cho endpoint phục vụ ảnh tĩnh (giftcode icon)
$isStatelessAsset = str_starts_with($reqPath, '/giftcode/icon/');
if (!$isStatelessAsset) {
    $hasSessionCookie = !empty($_COOKIE[session_name()]);
    $hasRememberCookie = !empty($_COOKIE['remember_token']);

    // Chỉ mở session sẵn khi trình duyệt đã có cookie hoặc cần xử lý ghi/auth
    if ($hasSessionCookie || $hasRememberCookie || $request->method() !== 'GET') {
        \App\Core\Session::start();
        if (!$hasSessionCookie || $hasRememberCookie) {
            \App\Services\AuthService::attemptAutoLogin();
        }
    }
}

// 7. Nạp Web Routes & Dispatch Router
require_once APP_ROOT . '/routes/web.php';

if (\App\Middlewares\MaintenanceMiddleware::handle()) {
    \App\Core\Router::dispatch($request);
}