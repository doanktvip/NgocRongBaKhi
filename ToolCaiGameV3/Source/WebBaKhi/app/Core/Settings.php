<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

class Settings
{
    private const CACHE_TTL = 300;
    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $ttl = max(0, (int) config('cache.settings_ttl_sec', self::CACHE_TTL));
        try {
            $data = (new FileCache())->remember('settings_all', $ttl, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, Title, Description, Keywords, SiteKey, SecretKey, ServerName, Fanpage, `Group`, Zalo, EmailSupport, status, link_android, link_ios, link_windows, link_java, bank_name, bank_account, bank_owner, topup_prefix, topup_min_amount, topup_promo_percent, vietqr_template FROM settings ORDER BY id ASC LIMIT 1');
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

    public static function get(string $key, mixed $default = null): mixed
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
        $cache = new FileCache();
        $cache->forget('settings_all');
        $cache->forget('settings_downloads');
    }
}
