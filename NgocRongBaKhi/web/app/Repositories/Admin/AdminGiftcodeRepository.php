<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminGiftcodeRepository
{
    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginate(int $page, int $perPage = 15, string $keyword = '', string $visibility = 'all'): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];
        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $conditions[] = "code LIKE ? ESCAPE '\\\\'";
            $params[] = '%' . $escaped . '%';
        }
        if ($visibility === 'public') {
            $conditions[] = 'is_public = 1';
        } elseif ($visibility === 'private') {
            $conditions[] = 'is_public = 0';
        } elseif ($visibility === 'active') {
            $conditions[] = 'count_left > 0 AND expired > NOW()';
        }
        $where = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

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

    /**
     * @param string[] $codes
     * @return string[]
     */
    public static function getExistingCodes(array $codes): array
    {
        if (empty($codes)) {
            return [];
        }
        $pdo = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $stmt = $pdo->prepare("SELECT code FROM giftcode WHERE code IN ({$placeholders})");
        $stmt->execute(array_values($codes));

        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * @param string[] $codes
     */
    public static function createBatch(array $codes, string $detailJson, string $expired): int
    {
        if (empty($codes)) {
            return 0;
        }
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $rowPlaceholders = implode(', ', array_fill(0, count($codes), '(?, 1, ?, NOW(), ?, 0)'));
            $stmt = $pdo->prepare(
                "INSERT INTO giftcode (code, count_left, detail, datecreate, expired, is_public)
                 VALUES {$rowPlaceholders}"
            );
            $params = [];
            foreach ($codes as $code) {
                $params[] = $code;
                $params[] = $detailJson;
                $params[] = $expired;
            }
            $stmt->execute($params);
            $count = $stmt->rowCount();
            $pdo->commit();
            self::clearPublicCache();

            return $count;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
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
