<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Services\GameIconService;

/**
 * Đọc file nhị phân data/map/tile_map_data/{mapId} đúng định dạng NroBaKhi:
 * - Byte 0: width (unsigned byte, số cột gạch)
 * - Byte 1: height (unsigned byte, số hàng gạch)
 * - Tiếp theo: width * height byte (unsigned byte, row-major [y][x])
 */
class MapTileService
{
    public const TILE_SIZE = 24;

    public static function resolveTileDataDir(): string
    {
        $candidates = [];
        $envPath = trim((string) env('GAME_MAP_DATA_PATH', ''));
        if ($envPath !== '') {
            $candidates[] = rtrim(str_replace('\\', '/', $envPath), '/');
        }

        $iconBase = GameIconService::baseDir();
        if ($iconBase !== '') {
            $dataDir = dirname($iconBase);
            $candidates[] = $dataDir . '/map/tile_map_data';
        }

        // Fallback phổ biến theo cấu trúc Source/WebBaKhi & Source/NroBaKhi
        $candidates[] = dirname(APP_ROOT) . '/NroBaKhi/data/map/tile_map_data';

        foreach ($candidates as $dir) {
            if ($dir !== '' && is_dir($dir)) {
                return $dir;
            }
        }
        return '';
    }

    /**
     * @return array{exists: bool, mapId: int, width: int, height: int, tileSize: int, tiles: array<int, array<int, int>>, error?: string}
     */
    public static function readTileMap(int $mapId): array
    {
        if ($mapId < 0) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'error' => 'Invalid map id'];
        }

        $dir = self::resolveTileDataDir();
        if ($dir === '') {
            return [
                'exists' => false,
                'mapId' => $mapId,
                'width' => 0,
                'height' => 0,
                'tileSize' => self::TILE_SIZE,
                'tiles' => [],
                'error' => 'Chưa tìm thấy thư mục tile_map_data. Thêm GAME_MAP_DATA_PATH vào .env nếu cần.',
            ];
        }

        $file = $dir . '/' . $mapId;
        if (!is_file($file) || !is_readable($file)) {
            return [
                'exists' => false,
                'mapId' => $mapId,
                'width' => 0,
                'height' => 0,
                'tileSize' => self::TILE_SIZE,
                'tiles' => [],
                'error' => "Không tìm thấy file tile_map_data/{$mapId}.",
            ];
        }

        $raw = @file_get_contents($file);
        if ($raw === false || strlen($raw) < 2) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'error' => 'File tile_map_data rỗng hoặc lỗi.'];
        }

        $bytes = unpack('C*', $raw);
        if (!is_array($bytes) || count($bytes) < 2) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'error' => 'Không giải mã được file nhị phân.'];
        }

        $w = (int) $bytes[1];
        $h = (int) $bytes[2];
        $expected = 2 + ($w * $h);
        if ($w <= 0 || $h <= 0 || count($bytes) < $expected) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => $w, 'height' => $h, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'error' => 'Kích thước tile_map_data không khớp.'];
        }

        $tiles = [];
        $pos = 3;
        for ($y = 0; $y < $h; $y++) {
            $row = [];
            for ($x = 0; $x < $w; $x++) {
                $row[] = (int) $bytes[$pos++];
            }
            $tiles[] = $row;
        }

        return [
            'exists' => true,
            'mapId' => $mapId,
            'width' => $w,
            'height' => $h,
            'tileSize' => self::TILE_SIZE,
            'tiles' => $tiles,
        ];
    }
}