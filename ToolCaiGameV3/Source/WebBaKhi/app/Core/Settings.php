<?php

namespace App\Core;

use Throwable;

class Settings
{
    private const CACHE_TTL = 60; // giây
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $cacheFile = self::cacheFile();
        $cacheTtl  = max(0, (int) config('cache.settings_ttl_sec', self::CACHE_TTL));
        if (is_file($cacheFile)) {
            $mtime = @filemtime($cacheFile);
            if ($mtime !== false && (time() - $mtime) < $cacheTtl) {
                $raw = @file_get_contents($cacheFile);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($decoded)) {
                    self::$cache = $decoded;
                    return self::$cache;
                }
            }
        }

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT * FROM settings ORDER BY id ASC LIMIT 1');
            $row = $stmt ? $stmt->fetch() : false;
            self::$cache = is_array($row) ? $row : [];
            self::writeCache(self::$cache);
        } catch (Throwable $e) {
            Logger::warning('Không thể nạp bảng settings: ' . $e->getMessage());
            self::$cache = [];
        }

        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();
        if (!array_key_exists($key, $all)) {
            return $default;
        }

        $value = $all[$key];
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $default;
        }

        return $value;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
        $cacheFile = self::cacheFile();
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    private static function cacheFile(): string
    {
        return dirname(__DIR__, 2) . '/storage/cache/settings.json';
    }

    private static function writeCache(array $data): void
    {
        $dir = dirname(self::cacheFile());
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            @file_put_contents(self::cacheFile(), $json, LOCK_EX);
        }
    }
}