<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;

class AdminServerRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query(
            'SELECT id, name, ip, port, db_name, admin_api_host, admin_api_port, exp_rate, max_player, is_active, is_maintenance, sort_order
             FROM servers
             ORDER BY sort_order ASC, id ASC'
        );

        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    public static function updateInfo(int $id, string $name, int $expRate, int $maxPlayer, int $sortOrder, string $apiHost = '127.0.0.1', int $apiPort = 14446): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE servers
             SET name = ?, exp_rate = ?, max_player = ?, sort_order = ?, admin_api_host = ?, admin_api_port = ?
             WHERE id = ?'
        );
        $stmt->execute([$name, $expRate, $maxPlayer, $sortOrder, $apiHost, $apiPort, $id]);
        Database::forgetServerCache($id);

        return $stmt->rowCount() > 0;
    }

    public static function toggleActive(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE servers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        Database::forgetServerCache($id);

        return $stmt->rowCount() > 0;
    }

    public static function toggleMaintenance(int $id): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE servers SET is_maintenance = IF(is_maintenance = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() <= 0) {
            return null;
        }

        $sel = $pdo->prepare('SELECT is_maintenance FROM servers WHERE id = ? LIMIT 1');
        $sel->execute([$id]);
        $val = $sel->fetchColumn();
        Database::forgetServerCache($id);
        return $val !== false ? (int) $val : null;
    }
}
