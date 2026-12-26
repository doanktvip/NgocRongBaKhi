<?php

declare(strict_types=1);

namespace App\Core;

class Flash
{
    private const SESSION_KEY = '_flash_messages';

    public static function set(string $type, string $message): void
    {
        Session::start();
        $_SESSION[self::SESSION_KEY][$type] = $message;
    }

    public static function success(string $message): void
    {
        self::set('success', $message);
    }

    public static function error(string $message): void
    {
        self::set('error', $message);
    }

    public static function get(string $type): ?string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (empty($_SESSION[self::SESSION_KEY][$type])) {
                return null;
            }
        }
        Session::start();
        if (isset($_SESSION[self::SESSION_KEY][$type])) {
            $msg = $_SESSION[self::SESSION_KEY][$type];
            unset($_SESSION[self::SESSION_KEY][$type]);
            return $msg;
        }
        return null;
    }

    public static function has(string $type): bool
    {
        return !empty($_SESSION[self::SESSION_KEY][$type]);
    }
}
