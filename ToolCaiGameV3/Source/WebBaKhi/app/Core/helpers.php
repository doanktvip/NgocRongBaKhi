<?php
/**
 * Global URL & Navigation Helpers
 * Tự động nhận diện Base URL / Subdirectory trên XAMPP và Hosting
 */

if (!function_exists('url')) {
    function url(string $path = ''): string {
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir === '.' || $scriptDir === '/' || $scriptDir === '\\') {
            $scriptDir = '';
        }
        return $scriptDir . '/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): void {
        header('Location: ' . url($path));
        exit;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        return url($path);
    }
}

if (!function_exists('item_icon_url')) {
    function item_icon_url(int $itemId): string {
        $iconId = \App\Models\ItemTemplate::getIconId($itemId);
        return url("/icon/{$iconId}.png");
    }
}

if (!function_exists('item_icon')) {
    function item_icon(int $itemId, int $size = 32, string $extraClass = ''): string {
        if ($itemId < 0) {
            return '';
        }
        $item = \App\Models\ItemTemplate::findById($itemId);
        $iconId = $item ? (int)$item['icon_id'] : 0;
        $name = htmlspecialchars($item['name'] ?? "Vật phẩm #{$itemId}");
        $src = url("/icon/{$iconId}.png");
        $fallback = url("/icon/0.png");

        return "<img src=\"{$src}\" alt=\"{$name}\" title=\"{$name} (ID: {$itemId})\" width=\"{$size}\" height=\"{$size}\" class=\"item-icon {$extraClass}\" onerror=\"this.src='{$fallback}'\" style=\"object-fit:contain; vertical-align:middle; image-rendering:pixelated;\">";
    }
}
