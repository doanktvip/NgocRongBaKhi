<?php

namespace App\Models;

use App\Repositories\RankingRepository;

class Ranking
{
    public const DUNGEONS = RankingRepository::DUNGEONS;

    public static function topPower(int $serverId, int $limit = 20): array
    {
        return RankingRepository::topPower($serverId, $limit);
    }

    public static function topTask(int $serverId, int $limit = 20): array
    {
        return RankingRepository::topTask($serverId, $limit);
    }

    public static function topTopup(int $limit = 20): array
    {
        return RankingRepository::topTopup($limit);
    }

    public static function topClan(int $serverId, string $dungeon = 'power', int $limit = 20): array
    {
        return RankingRepository::topClan($serverId, $dungeon, $limit);
    }
}
