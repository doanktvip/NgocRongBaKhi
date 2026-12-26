<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;

class ContentRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getActiveEvents(): array
    {
        return (new FileCache())->remember('home:events', 300, static function (): array {
            $pdo = Database::getInstance();
            return $pdo->query('SELECT name, title FROM event WHERE is_active = 1 ORDER BY id ASC')->fetchAll() ?: [];
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getLatestNotifies(int $limit = 5): array
    {
        return (new FileCache())->remember('home:notifies', 300, static function () use ($limit): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('SELECT id, name, text FROM notify ORDER BY id DESC LIMIT ?');
            $stmt->bindValue(1, max(1, $limit), \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        });
    }
}
