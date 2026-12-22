<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    private const LIFETIME = 7200; // 2 giờ (phiên thường khi không tick Ghi nhớ)
    private static bool $started = false;

    public static function wasStarted(): bool
    {
        return self::$started;
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);
                $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

                $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
                    || ($trustProxy && $forwardedProto === 'https');

                $lifetime = max(300, (int) config('session.lifetime_sec', self::LIFETIME));
                ini_set('session.gc_maxlifetime', (string) $lifetime);
                ini_set('session.use_strict_mode', '1');

                session_set_cookie_params([
                    'lifetime' => $lifetime,
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $isSecure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            @session_start();
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
        }
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!self::$started && session_status() !== PHP_SESSION_ACTIVE) {
            self::start();
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        if (!self::$started && session_status() !== PHP_SESSION_ACTIVE) {
            self::start();
        }
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }

    public static function close(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    public static function releaseLock(): void
    {
        self::close();
    }

    /**
     * Nhả khóa session trên các route GET chỉ đọc nếu không còn flash message chờ xóa.
     */
    public static function releaseLockIfReadOnly(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        if (!empty($_SESSION['_flash_messages'])) {
            return;
        }
        if (!empty($_SESSION['user']) && empty($_SESSION['_csrf_token'])) {
            Csrf::token();
        }
        self::close();
    }
}
