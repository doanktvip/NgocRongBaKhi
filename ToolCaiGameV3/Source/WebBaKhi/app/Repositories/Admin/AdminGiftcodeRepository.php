<?php

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminGiftcodeRepository
{
    public static function paginate(int $page, int $perPage = 15, string $keyword = ''): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = '';
        $params = [];
        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $where = "WHERE code LIKE ? ESCAPE '\\\\'";
            $params[] = '%' . $escaped . '%';
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM giftcode {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT id, code, count_left, detail, datecreate, expired, is_public
                FROM giftcode
                {$where}
                ORDER BY id DESC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    public static function existsByCode(string $code): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM giftcode WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);

        return (bool) $stmt->fetchColumn();
    }

    public static function create(string $code, int $countLeft, string $detailJson, string $expired, int $isPublic = 0): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO giftcode (code, count_left, detail, datecreate, expired, is_public)
             VALUES (?, ?, ?, NOW(), ?, ?)'
        );
        $stmt->execute([$code, $countLeft, $detailJson, $expired, $isPublic]);
        self::clearPublicCache();

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $countLeft, string $detailJson, string $expired, int $isPublic = 0): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE giftcode
             SET count_left = ?, detail = ?, expired = ?, is_public = ?
             WHERE id = ?'
        );
        $stmt->execute([$countLeft, $detailJson, $expired, $isPublic, $id]);
        self::clearPublicCache();

        return $stmt->rowCount() > 0;
    }

    public static function togglePublic(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE giftcode SET is_public = IF(is_public = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        self::clearPublicCache();

        return $stmt->rowCount() > 0;
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM giftcode WHERE id = ?');
        $stmt->execute([$id]);
        self::clearPublicCache();

        return $stmt->rowCount() > 0;
    }

    private static function clearPublicCache(): void
    {
        (new FileCache())->forget('public_giftcodes');
    }
}
