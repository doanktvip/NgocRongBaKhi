<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

class DownloadController extends Controller
{
    public function index(): void
    {
        $rawItems = config('downloads', []);
        $downloads = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $downloads[] = $this->normalizeItem($item);
            }
        }

        $this->view('download/index', [
            'title'     => 'Tải game',
            'downloads' => $downloads,
            'styles'    => ['css/pages/download.css'],
        ]);
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function normalizeItem(array $item): array
    {
        $size = trim((string) ($item['size'] ?? ''));
        $primary = $this->resolveDownloadLink((string) ($item['url'] ?? ''), $size);
        $mirror  = $this->resolveDownloadLink((string) ($item['mirror_url'] ?? ''), $size);

        if ($primary === null && $mirror !== null) {
            $primary = $mirror;
            $mirror = null;
        }

        if ($mirror !== null && $primary !== null && $mirror['href'] === $primary['href']) {
            $mirror = null;
        }

        return [
            'platform'    => (string) ($item['platform'] ?? ''),
            'name'        => (string) ($item['name'] ?? 'Phiên bản tải'),
            'icon'        => trim((string) ($item['icon'] ?? '')),
            'version'     => trim((string) ($item['version'] ?? '')),
            'size'        => $size,
            'note'        => trim((string) ($item['note'] ?? '')),
            'updated_at'  => trim((string) ($item['updated_at'] ?? '')),
            'href'        => $primary['href'] ?? '',
            'is_external' => $primary['is_external'] ?? false,
            'mirror_href' => $mirror['href'] ?? '',
            'mirror_ext'  => $mirror['is_external'] ?? false,
        ];
    }

    /**
     * @return array{href: string, is_external: bool}|null
     */
    private function resolveDownloadLink(string $rawUrl, string &$size): ?array
    {
        $rawUrl = trim($rawUrl);
        if ($rawUrl === '' || preg_match('/[\x00-\x1F\x7F]/', $rawUrl)) {
            return null;
        }

        if (str_starts_with($rawUrl, '/') && !str_starts_with($rawUrl, '//')) {
            $root = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);
            $fullPath = $root . '/public' . $rawUrl;
            if (!is_file($fullPath)) {
                return null;
            }
            if ($size === '') {
                $bytes = @filesize($fullPath);
                if (is_int($bytes) && $bytes > 0) {
                    $size = $this->formatBytes($bytes);
                }
            }
            return ['href' => $rawUrl, 'is_external' => false];
        }

        $scheme = strtolower((string) parse_url($rawUrl, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https'], true)) {
            return ['href' => $rawUrl, 'is_external' => true];
        }

        return null;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }
}
