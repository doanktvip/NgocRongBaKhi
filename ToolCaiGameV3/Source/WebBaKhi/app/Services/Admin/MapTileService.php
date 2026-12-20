<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Services\GameDataPath;

/**
 * Đọc / ghi file nhị phân data/map/tile_map_data/{mapId} đúng định dạng NroBaKhi:
 * - Byte 0: width (unsigned byte, số cột gạch, 1..255)
 * - Byte 1: height (unsigned byte, số hàng gạch, 1..255)
 * - Tiếp theo: width * height byte (unsigned byte, row-major [y][x])
 * Và đọc cờ mặt đất rắn (T_TOP = 2) từ data/map/tile_set_info.
 */
class MapTileService
{
    public const TILE_SIZE = 24;
    public const T_TOP = 2;

    public static function resolveTileDataDir(): string
    {
        $dir = GameDataPath::mapTileDir();
        if ($dir !== '' && is_dir($dir)) {
            return $dir;
        }
        $fallback = dirname(APP_ROOT) . '/NroBaKhi/data/map/tile_map_data';
        return is_dir($fallback) ? $fallback : '';
    }

    public static function resolveTileSetInfoPath(): string
    {
        $p = GameDataPath::sub('map/tile_set_info');
        if ($p !== '' && is_file($p)) {
            return $p;
        }
        $fallback = dirname(APP_ROOT) . '/NroBaKhi/data/map/tile_set_info';
        return is_file($fallback) ? $fallback : '';
    }

    /**
     * Đọc danh sách tile ID có cờ T_TOP (mặt đất rắn đứng được) cho một tile_id (1-based như map_template.tile_id).
     * Theo Manager.java:436-462.
     *
     * @return int[]
     */
    public static function readTileSetTopFlags(int $tileSetId): array
    {
        $file = self::resolveTileSetInfoPath();
        if ($file === '' || !is_readable($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        if ($raw === false || strlen($raw) < 1) {
            return [];
        }

        $len = strlen($raw);
        $pos = 0;
        $readByte = static function () use ($raw, $len, &$pos): int {
            if ($pos >= $len) {
                return 0;
            }
            return ord($raw[$pos++]);
        };
        $readSignedByte = static function () use ($readByte): int {
            $b = $readByte();
            return $b >= 128 ? $b - 256 : $b;
        };
        $readInt = static function () use ($raw, $len, &$pos): int {
            if ($pos + 4 > $len) {
                $pos = $len;
                return 0;
            }
            $arr = unpack('N', substr($raw, $pos, 4));
            $pos += 4;
            $val = is_array($arr) ? (int) $arr[1] : 0;
            return $val >= 2147483648 ? $val - 4294967296 : $val;
        };

        $targetIdx = $tileSetId > 0 ? $tileSetId - 1 : 0;
        $numTileMap = $readSignedByte();
        if ($numTileMap <= 0) {
            return [];
        }

        for ($i = 0; $i < $numTileMap; $i++) {
            $numTileOfMap = $readSignedByte();
            if ($numTileOfMap < 0) {
                break;
            }
            for ($j = 0; $j < $numTileOfMap; $j++) {
                $tileType = $readInt();
                $numIndex = $readSignedByte();
                if ($numIndex < 0) {
                    break;
                }
                $indices = [];
                for ($k = 0; $k < $numIndex; $k++) {
                    $indices[] = $readByte();
                }
                if ($i === $targetIdx && $tileType === self::T_TOP) {
                    return array_values(array_unique($indices));
                }
            }
        }

        return [];
    }

    /**
     * @return array{exists: bool, mapId: int, width: int, height: int, tileSize: int, tiles: array<int, array<int, int>>, solidTop: int[], error?: string}
     */
    public static function readTileMap(int $mapId, int $tileSetId = 0): array
    {
        if ($mapId < 0) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'solidTop' => [], 'error' => 'Invalid map id'];
        }

        $solidTop = $tileSetId > 0 ? self::readTileSetTopFlags($tileSetId) : [];

        $dir = self::resolveTileDataDir();
        if ($dir === '') {
            return [
                'exists' => false,
                'mapId' => $mapId,
                'width' => 0,
                'height' => 0,
                'tileSize' => self::TILE_SIZE,
                'tiles' => [],
                'solidTop' => $solidTop,
                'error' => 'Chưa tìm thấy thư mục map/tile_map_data. Kiểm tra GAME_DATA_PATH trong .env.',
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
                'solidTop' => $solidTop,
                'error' => "Không tìm thấy file tile_map_data/{$mapId}.",
            ];
        }

        $raw = @file_get_contents($file);
        if ($raw === false || strlen($raw) < 2) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'solidTop' => $solidTop, 'error' => 'File tile_map_data rỗng hoặc lỗi.'];
        }

        $bytes = unpack('C*', $raw);
        if (!is_array($bytes) || count($bytes) < 2) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => 0, 'height' => 0, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'solidTop' => $solidTop, 'error' => 'Không giải mã được file nhị phân.'];
        }

        $w = (int) $bytes[1];
        $h = (int) $bytes[2];
        $expected = 2 + ($w * $h);
        if ($w <= 0 || $h <= 0 || count($bytes) < $expected) {
            return ['exists' => false, 'mapId' => $mapId, 'width' => $w, 'height' => $h, 'tileSize' => self::TILE_SIZE, 'tiles' => [], 'solidTop' => $solidTop, 'error' => 'Kích thước tile_map_data không khớp.'];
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
            'solidTop' => $solidTop,
        ];
    }

    /**
     * Ghi ngược mảng gạch 2D thành file nhị phân data/map/tile_map_data/{mapId} (ghi nguyên tử qua file tạm).
     *
     * @param array<int, array<int, int|string>> $tiles
     * @return array{ok: bool, message?: string, error?: string}
     */
    public static function saveTileMap(int $mapId, int $width, int $height, array $tiles): array
    {
        if ($mapId < 0) {
            return ['ok' => false, 'error' => 'Map ID không hợp lệ.'];
        }
        if ($width < 1 || $width > 255 || $height < 1 || $height > 255) {
            return ['ok' => false, 'error' => 'Kích thước map phải nằm trong khoảng 1..255 ô.'];
        }
        if (count($tiles) !== $height) {
            return ['ok' => false, 'error' => 'Số hàng gạch không khớp chiều cao.'];
        }

        $dir = self::resolveTileDataDir();
        if ($dir === '') {
            return ['ok' => false, 'error' => 'Chưa tìm thấy thư mục map/tile_map_data. Kiểm tra GAME_DATA_PATH trong .env.'];
        }

        $buf = pack('CC', $width, $height);
        for ($y = 0; $y < $height; $y++) {
            $row = $tiles[$y] ?? null;
            if (!is_array($row) || count($row) !== $width) {
                return ['ok' => false, 'error' => "Hàng {$y} không khớp chiều rộng {$width}."];
            }
            for ($x = 0; $x < $width; $x++) {
                $tid = (int) $row[$x];
                if ($tid < 0 || $tid > 255) {
                    return ['ok' => false, 'error' => "Tile ID tại ({$x}, {$y}) phải trong khoảng 0..255."];
                }
                $buf .= pack('C', $tid);
            }
        }

        $target = $dir . '/' . $mapId;
        $tmp = $target . '.tmp';
        if (@file_put_contents($tmp, $buf, LOCK_EX) === false) {
            return ['ok' => false, 'error' => "Không ghi được file tạm {$tmp}. Kiểm tra quyền ghi."];
        }
        if (!@rename($tmp, $target)) {
            @unlink($tmp);
            return ['ok' => false, 'error' => "Không thay thế được file {$target}."];
        }

        return ['ok' => true, 'message' => "Đã lưu tile_map_data/{$mapId} ({$width}×{$height} ô)."];
    }
}