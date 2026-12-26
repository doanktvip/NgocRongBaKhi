<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\FileCache;

class InlineIconSheet
{
    private const CACHE_TTL = 86400;
    private const FALLBACK_ZOOMS = ['x2', 'x4', 'x3', 'x1'];
    private const BASE_CSS = '.gi-sprite{display:inline-block;background-repeat:no-repeat;background-position:center;background-size:contain;vertical-align:middle;flex-shrink:0;}.gi-sprite--pixel{image-rendering:pixelated;}';

    /** @var array<string, string> Map className => absolute file path */
    private static array $registered = [];

    /** @var array<string, ?string> Per-request lookup cache */
    private static array $resolvedCache = [];

    public static function reset(): void
    {
        self::$registered = [];
        self::$resolvedCache = [];
    }

    public static function resolveClass(int $iconId, string $zoom = 'x2', bool $fallbackZoom = true): ?string
    {
        if ($iconId < 0) {
            return null;
        }

        $cacheKey = $zoom . ':' . $iconId . ':' . ($fallbackZoom ? '1' : '0');
        if (array_key_exists($cacheKey, self::$resolvedCache)) {
            return self::$resolvedCache[$cacheKey];
        }

        $actualZoom = $zoom;
        $filePath = GameIconService::resolveFile($zoom, $iconId);

        if ($filePath === null && $fallbackZoom) {
            foreach (self::FALLBACK_ZOOMS as $candidateZoom) {
                if ($candidateZoom === $zoom) {
                    continue;
                }
                $resolved = GameIconService::resolveFile($candidateZoom, $iconId);
                if ($resolved !== null) {
                    $actualZoom = $candidateZoom;
                    $filePath = $resolved;
                    break;
                }
            }
        }

        if ($filePath === null) {
            self::$resolvedCache[$cacheKey] = null;
            return null;
        }

        $secret = (string) env('APP_KEY', 'nrobakhi-icon');
        $className = 'gi-' . substr(hash_hmac('sha256', $actualZoom . ':' . $iconId, $secret), 0, 10);

        self::$registered[$className] = $filePath;
        self::$resolvedCache[$cacheKey] = $className;

        return $className;
    }

    public static function render(
        int $iconId,
        string $alt = '',
        int $size = 24,
        string $extraClass = '',
        string $zoom = 'x2',
        bool $pixelated = true,
        string $title = ''
    ): string {
        $className = self::resolveClass($iconId, $zoom);
        if ($className === null) {
            return '';
        }

        $classes = ['gi-sprite', $className];
        if ($pixelated) {
            $classes[] = 'gi-sprite--pixel';
        }
        $extra = trim($extraClass);
        if ($extra !== '') {
            $classes[] = $extra;
        }

        $safeSize = max(1, $size);
        $safeClass = e(implode(' ', $classes));
        $safeAlt = e($alt);
        $titleAttr = $title !== '' ? ' title="' . e($title) . '"' : '';

        return '<span class="' . $safeClass . '" role="img" aria-label="' . $safeAlt . '"' . $titleAttr
            . ' style="width:' . $safeSize . 'px;height:' . $safeSize . 'px;"></span>';
    }

    public static function renderStyleTag(): string
    {
        if (empty(self::$registered)) {
            return '';
        }

        $entries = self::$registered;
        ksort($entries);
        self::reset();

        $sigParts = [];
        foreach ($entries as $className => $filePath) {
            $mtime = (int) (@filemtime($filePath) ?: 0);
            $sigParts[] = $className . '|' . $filePath . '|' . $mtime;
        }

        $cacheKey = 'inline_icons_' . sha1(implode("\n", $sigParts));
        $html = (new FileCache())->remember($cacheKey, self::CACHE_TTL, static function () use ($entries): string {
            $css = self::BASE_CSS;
            foreach ($entries as $className => $filePath) {
                $bin = @file_get_contents($filePath);
                if (!is_string($bin) || $bin === '') {
                    continue;
                }
                $css .= '.' . $className . '{background-image:url(data:image/png;base64,' . base64_encode($bin) . ');}';
            }
            return '<style>' . $css . '</style>';
        });

        return is_string($html) ? $html : '';
    }
}
