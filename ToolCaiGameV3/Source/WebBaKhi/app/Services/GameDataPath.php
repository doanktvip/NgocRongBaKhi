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
        $raw = trim((string) env('GAME_DATA_PATH', ''));
        if ($raw === '') {
            return '';
        }
        return rtrim(str_replace('\\', '/', $raw), '/');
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
