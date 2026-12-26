<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use App\Core\Logger;
use Throwable;

class AdminSettingsRepository
{
    /** @return array<string, mixed> */
    public static function get(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, Title, Description, Keywords, SiteKey, SecretKey, ServerName, Fanpage, `Group`, Zalo, EmailSupport, status, link_android, link_ios, link_windows, link_java, bank_name, bank_account, bank_owner, topup_prefix, topup_min_amount, topup_promo_percent, vietqr_template FROM settings ORDER BY id ASC LIMIT 1');
        $row = $stmt ? $stmt->fetch() : false;

        return is_array($row) ? $row : [];
    }

    /** @param array<string, mixed> $data */
    public static function update(array $data): void
    {
        $allowed = [
            'ServerName',
            'Title',
            'Description',
            'Keywords',
            'status',
            'Fanpage',
            'Group',
            'Zalo',
            'EmailSupport',
            'bank_name',
            'bank_account',
            'bank_owner',
            'topup_prefix',
            'topup_min_amount',
            'topup_promo_percent',
            'vietqr_template',
            'SiteKey',
        ];

        $sets = [];
        $params = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $sets[] = "`{$col}` = ?";
                $params[] = $data[$col];
            }
        }

        if (isset($data['SecretKey']) && $data['SecretKey'] !== '') {
            $sets[] = '`SecretKey` = ?';
            $params[] = $data['SecretKey'];
        }

        if (empty($sets)) {
            return;
        }

        $pdo = Database::getInstance();
        $sql = 'UPDATE settings SET ' . implode(', ', $sets) . ' ORDER BY id ASC LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    /**
     * Lấy danh sách link tải game từ DB (settings.downloads_json), fallback về config/app.json nếu chưa có.
     *
     * @return array<int, array<string, string>>
     */
    public static function getDownloads(): array
    {
        $ttl = max(0, (int) config('cache.settings_ttl_sec', 60));
        $cached = (new FileCache())->remember('settings_downloads', $ttl, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT downloads_json FROM settings ORDER BY id ASC LIMIT 1');
                $raw = $stmt ? $stmt->fetchColumn() : false;
                if (is_string($raw) && trim($raw) !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && $decoded !== []) {
                        $normalized = self::normalizeDownloadsList($decoded);
                        if ($normalized !== []) {
                            return $normalized;
                        }
                    }
                }
            } catch (Throwable $e) {
                Logger::warning('AdminSettingsRepository::getDownloads fallback config: ' . $e->getMessage());
            }

            $fallback = config('downloads', []);
            return is_array($fallback) ? self::normalizeDownloadsList($fallback) : [];
        });

        return is_array($cached) ? self::normalizeDownloadsList($cached) : [];
    }

    /**
     * Lưu danh sách link tải game vào settings.downloads_json.
     * Trả về false nếu cột chưa được migrate trong CSDL.
     *
     * @param array<int, array<string, string>> $items
     */
    public static function updateDownloads(array $items): bool
    {
        try {
            $json = $items === []
                ? null
                : (string) json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('UPDATE settings SET downloads_json = ? ORDER BY id ASC LIMIT 1');
            $stmt->execute([$json]);
            (new FileCache())->forget('settings_downloads');
            return true;
        } catch (Throwable $e) {
            Logger::warning('AdminSettingsRepository::updateDownloads error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param array<mixed> $rows
     * @return array<int, array<string, string>>
     */
    public static function normalizeDownloadsList(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $url = trim((string) ($row['url'] ?? ''));
            $mirror = trim((string) ($row['mirror_url'] ?? ''));
            if ($name === '' && $url === '' && $mirror === '') {
                continue;
            }
            $out[] = [
                'platform'   => trim((string) ($row['platform'] ?? 'other')),
                'name'       => $name !== '' ? $name : 'Phiên bản tải',
                'icon'       => trim((string) ($row['icon'] ?? '')),
                'version'    => trim((string) ($row['version'] ?? '')),
                'size'       => trim((string) ($row['size'] ?? '')),
                'url'        => $url,
                'mirror_url' => $mirror,
                'note'       => trim((string) ($row['note'] ?? '')),
                'updated_at' => trim((string) ($row['updated_at'] ?? '')),
            ];
        }
        return $out;
    }
}
