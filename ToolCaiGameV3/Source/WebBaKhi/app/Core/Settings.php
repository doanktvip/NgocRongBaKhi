<?php

namespace App\Core;

use Throwable;

class Settings
{
    private const CACHE_TTL = 300;
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $ttl = max(0, (int) config('cache.settings_ttl_sec', self::CACHE_TTL));
        try {
            $data = (new FileCache())->remember('settings_all', $ttl, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, Title, Description, Keywords, SiteKey, SecretKey, ServerName, Fanpage, `Group`, Zalo, EmailSupport, status, link_android, link_ios, link_windows, link_java, bank_name, bank_account, bank_owner FROM settings ORDER BY id ASC LIMIT 1');
                $row = $stmt ? $stmt->fetch() : false;
                return is_array($row) ? $row : [];
            });
            self::$cache = is_array($data) ? $data : [];
        } catch (Throwable $e) {
            Logger::warning('Không thể nạp bảng settings: ' . $e->getMessage());
            self::$cache = [];
        }

        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();
        if (!array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default;
        }

        return $all[$key];
    }

    public static function clearCache(): void
    {
        self::$cache = null;
        (new FileCache())->forget('settings_all');
    }
}