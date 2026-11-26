<?php
namespace App\Core;

/**
 * Session & CSRF Token Manager
 */
class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $savePath = session_save_path();
            if (empty($savePath) || !@is_writable($savePath)) {
                @session_save_path(sys_get_temp_dir());
            }
            @session_start();
        }
    }

    public static function set(string $key, $value): void {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool {
        self::start();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void {
        self::start();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void {
        self::start();
        session_destroy();
    }

    public static function setFlash(string $type, string $message): void {
        self::set("flash_{$type}", $message);
    }

    public static function getFlash(string $type): ?string {
        $key = "flash_{$type}";
        if (self::has($key)) {
            $msg = self::get($key);
            self::remove($key);
            return $msg;
        }
        return null;
    }

    public static function csrfToken(): string {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrf(?string $token): bool {
        self::start();
        return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
    }
}
