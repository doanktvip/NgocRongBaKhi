<?php

namespace App\Models;

use App\Core\Database;

class Player
{
    public static function findBasicByAccountId(int $accountId, int $serverId = 1): ?array
    {
        $pdo = Database::serverConnection($serverId);
        $stmt = $pdo->prepare(
            'SELECT id, account_id, name, gender, data_point
             FROM player
             WHERE account_id = ?
             LIMIT 1'
        );
        $stmt->execute([$accountId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }
}