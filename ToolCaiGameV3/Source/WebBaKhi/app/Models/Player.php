<?php

namespace App\Models;

use App\Repositories\PlayerRepository;

class Player
{
    public static function findBasicByAccountId(int $accountId, int $serverId = 1): ?array
    {
        return PlayerRepository::findBasicByAccountId($accountId, $serverId);
    }
}
