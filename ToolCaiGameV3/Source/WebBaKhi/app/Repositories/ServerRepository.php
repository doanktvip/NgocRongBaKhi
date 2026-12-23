<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ServerRepository
{
    /**
     * @return array<string, mixed>|null
     */
    public static function findById(int $serverId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, name, admin_api_host, admin_api_port, exp_rate, max_player, is_active, is_maintenance FROM servers WHERE id = ? LIMIT 1');
        $stmt->execute([$serverId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getActiveServers(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, name, admin_api_host, admin_api_port, exp_rate, max_player, is_maintenance FROM servers WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }
}
