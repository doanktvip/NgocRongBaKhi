<?php

declare(strict_types=1);

namespace App\Services;

class GameIconService
{
    public const ZOOMS = ['x1', 'x2', 'x3', 'x4'];

    public static function baseDir(): string
    {
        $dir = GameDataPath::iconDir();
        if ($dir !== '' && is_dir($dir)) {
            return $dir;
        }

        // Tương thích ngược nếu .env cũ vẫn còn GAME_ICON_PATH
        $legacy = trim((string) env('GAME_ICON_PATH', ''));
        if ($legacy !== '') {
            $normalized = rtrim(str_replace('\\', '/', $legacy), '/');
            foreach (self::ZOOMS as $zoom) {
                $suffix = '/' . $zoom;
                if (str_ends_with($normalized, $suffix)) {
                    $normalized = substr($normalized, 0, -strlen($suffix));
                    break;
                }
            }

            return $normalized;
        }

        return $dir;
    }

    public static function isValidZoom(string $zoom): bool
    {
        return in_array($zoom, self::ZOOMS, true);
    }

    public static function resolveFile(string $zoom, int $iconId): ?string
    {
        if (!self::isValidZoom($zoom) || $iconId < 0) {
            return null;
        }

        $baseDir = self::baseDir();
        if ($baseDir === '') {
            return null;
        }

        $path = $baseDir . '/' . $zoom . '/' . $iconId . '.png';
        return is_file($path) ? $path : null;
    }

    /** @return array<int, array{zoom: string, exists: bool, width: int, height: int, size_bytes: int, size_label: string, url: string}> */
    public static function inspectAllZooms(int $iconId): array
    {
        $result = [];
        foreach (self::ZOOMS as $zoom) {
            $file = self::resolveFile($zoom, $iconId);
            if ($file === null) {
                $result[] = [
                    'zoom'       => $zoom,
                    'exists'     => false,
                    'width'      => 0,
                    'height'     => 0,
                    'size_bytes' => 0,
                    'size_label' => '0 B',
                    'url'        => url("/admin/items/icon/{$zoom}/{$iconId}"),
                ];
                continue;
            }

            $info = @getimagesize($file);
            $bytes = (int) (@filesize($file) ?: 0);

            $result[] = [
                'zoom'       => $zoom,
                'exists'     => true,
                'width'      => is_array($info) ? (int) $info[0] : 0,
                'height'     => is_array($info) ? (int) $info[1] : 0,
                'size_bytes' => $bytes,
                'size_label' => self::formatBytes($bytes),
                'url'        => url("/admin/items/icon/{$zoom}/{$iconId}"),
            ];
        }

        return $result;
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
