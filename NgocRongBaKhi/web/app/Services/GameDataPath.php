<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Nguồn duy nhất đọc biến GAME_DATA_PATH trong .env
 * và trỏ vào các thư mục con trong data/ của server NroBaKhi.
 */
final class GameDataPath
{
    public static function root(): string
    {
        $appRoot = self::appRoot();
        $raw = trim((string) env('GAME_DATA_PATH', ''));
        if ($raw === '') {
            return self::normalizePath(dirname($appRoot) . '/server/data');
        }

        $normalized = str_replace('\\', '/', $raw);
        if (!self::isAbsolutePath($normalized)) {
            $normalized = rtrim(str_replace('\\', '/', $appRoot), '/') . '/' . ltrim($normalized, '/');
        }

        return self::normalizePath($normalized);
    }

    private static function appRoot(): string
    {
        return defined('APP_ROOT') ? (string) APP_ROOT : dirname(__DIR__, 2);
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[a-zA-Z]:\//', $path) === 1;
    }

    private static function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $prefix = '';
        if (preg_match('/^([a-zA-Z]:)\/(.*)$/', $path, $m) === 1) {
            $prefix = $m[1] . '/';
            $rest = $m[2];
        } elseif (str_starts_with($path, '/')) {
            $prefix = '/';
            $rest = ltrim($path, '/');
        } else {
            $rest = $path;
        }

        $segments = [];
        foreach (explode('/', $rest) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if (!empty($segments)) {
                    array_pop($segments);
                }
                continue;
            }
            $segments[] = $part;
        }

        return rtrim($prefix . implode('/', $segments), '/');
    }

    public static function sub(string $relative): string
    {
        $root = self::root();
        if ($root === '') {
            return '';
        }
        return $root . '/' . ltrim(str_replace('\\', '/', $relative), '/');
    }

    public static function iconDir(): string
    {
        return self::sub('icon');
    }

    public static function mapDir(): string
    {
        return self::sub('map');
    }

    public static function mapTileDir(): string
    {
        return self::sub('map/tile_map_data');
    }

    public static function mapBgItemDir(): string
    {
        return self::sub('map/item_bg_map_data');
    }

    public static function isConfigured(): bool
    {
        $root = self::root();
        return $root !== '' && is_dir($root);
    }
}
