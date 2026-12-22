<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Session;
use App\Core\Settings;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false) {
            return $default;
        }
        $lower = strtolower((string)$val);
        if ($lower === 'true') {
            return true;
        }
        if ($lower === 'false') {
            return false;
        }
        if ($lower === 'null') {
            return null;
        }
        return $val;
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = Request::resolveBasePath();
        $path = '/' . ltrim($path, '/');
        return $base . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $cleanPath = 'assets/' . ltrim($path, '/');
        $fullFile  = APP_ROOT . '/public/' . $cleanPath;
        $version   = is_file($fullFile) ? '?v=' . filemtime($fullFile) : '';
        return url($cleanPath) . $version;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('flash')) {
    function flash(string $type, ?string $message = null): ?string
    {
        if ($message !== null) {
            Flash::set($type, $message);
            return null;
        }
        return Flash::get($type);
    }
}

if (!function_exists('auth')) {
    /** @return array<string, mixed>|null */
    function auth(): ?array
    {
        // Không tự gọi Session::start() cho request ẩn danh chưa có session cookie
        // (tránh vô hiệu hóa tối ưu bỏ qua session trong public/index.php khi RateLimitMiddleware gọi auth()).
        if (session_status() !== PHP_SESSION_ACTIVE && !Session::wasStarted()) {
            return null;
        }
        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        $user = auth();
        return !empty($user) && isset($user['is_admin']) && (int)$user['is_admin'] === 1;
    }
}
