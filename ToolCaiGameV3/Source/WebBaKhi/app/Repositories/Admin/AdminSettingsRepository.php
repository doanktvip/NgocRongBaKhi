<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;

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
}
