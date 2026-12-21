<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

/**
 * Tách riêng từ AdminItemRepository:
 * Quản lý item_template_option, item_option_template và cache admin_item_option_templates.
 */
class AdminItemOptionRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function getOptionsForItem(int $itemId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT ito.id, ito.option_id, ito.param, iot.name, iot.type
             FROM item_template_option ito
             LEFT JOIN item_option_template iot ON iot.id = ito.option_id
             WHERE ito.item_id = ?
             ORDER BY ito.id ASC'
        );
        $stmt->execute([$itemId]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param array<int, int> $itemIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function getOptionsForItems(array $itemIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $itemIds), static fn (int $id): bool => $id >= 0)));
        if (empty($ids)) {
            return [];
        }

        $pdo = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT ito.item_id, ito.id, ito.option_id, ito.param, iot.name, iot.type
             FROM item_template_option ito
             LEFT JOIN item_option_template iot ON iot.id = ito.option_id
             WHERE ito.item_id IN ({$placeholders})
             ORDER BY ito.item_id ASC, ito.id ASC"
        );
        $stmt->execute($ids);

        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $itemId = (int) $row['item_id'];
            unset($row['item_id']);
            $map[$itemId][] = $row;
        }

        return $map;
    }

    /** @return array<int, array<string, mixed>> */
    public static function getAllOptionTemplates(): array
    {
        $ttl = max(0, (int) config('cache.item_options_ttl_sec', 600));
        return (new FileCache())->remember('admin_item_option_templates', $ttl, static function (): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, name, type FROM item_option_template ORDER BY id ASC');
            return $stmt ? ($stmt->fetchAll() ?: []) : [];
        });
    }

    public static function optionTemplateExists(int $optionId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM item_option_template WHERE id = ? LIMIT 1');
        $stmt->execute([$optionId]);

        return (bool) $stmt->fetchColumn();
    }

    public static function addItemOption(int $itemId, int $optionId, int $param): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO item_template_option (item_id, option_id, param) VALUES (?, ?, ?)');
        $stmt->execute([$itemId, $optionId, $param]);

        return (int) $pdo->lastInsertId();
    }

    public static function updateItemOption(int $itemId, int $rowId, int $optionId, int $param): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE item_template_option SET option_id = ?, param = ? WHERE id = ? AND item_id = ?');
        $stmt->execute([$optionId, $param, $rowId, $itemId]);

        return $stmt->rowCount() >= 0;
    }

    public static function deleteItemOption(int $itemId, int $rowId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM item_template_option WHERE id = ? AND item_id = ?');
        $stmt->execute([$rowId, $itemId]);

        return $stmt->rowCount() > 0;
    }


    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginateOptionTemplates(
        int $page,
        int $perPage = 30,
        string $keyword = '',
        ?int $type = null,
        string $sort = 'id_asc'
    ): array {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $like = '%' . $escaped . '%';
            if (ctype_digit($keyword)) {
                $conditions[] = '(iot.id = ? OR iot.name LIKE ? ESCAPE \'\\\\\')';
                $params[] = (int) $keyword;
                $params[] = $like;
            } else {
                $conditions[] = 'iot.name LIKE ? ESCAPE \'\\\\\'';
                $params[] = $like;
            }
        }

        if ($type !== null) {
            $conditions[] = 'iot.type = ?';
            $params[] = $type;
        }

        $where = empty($conditions) ? '' : ('WHERE ' . implode(' AND ', $conditions));

        $orderBy = match ($sort) {
            'id_desc'      => 'iot.id DESC',
            'popular_desc' => 'item_count DESC, iot.id ASC',
            'unused_first' => 'item_count ASC, iot.id ASC',
            default        => 'iot.id ASC',
        };

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM item_option_template iot {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT iot.id, iot.name, iot.type,
                       (SELECT COUNT(*) FROM item_template_option ito WHERE ito.option_id = iot.id) AS item_count
                FROM item_option_template iot
                {$where}
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p, is_int($p) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array{type: int, cnt: int}>
     */
    /** @return array<int, int> */
    public static function getOptionTemplateTypes(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT type, COUNT(*) AS cnt FROM item_option_template GROUP BY type ORDER BY type ASC');
        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    public static function nextOptionTemplateId(): int
    {
        $pdo = Database::getInstance();
        return (int) $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM item_option_template')->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public static function findOptionTemplateById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, name, type FROM item_option_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function createOptionTemplate(int $id, string $name, int $type): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO item_option_template (id, name, type) VALUES (?, ?, ?)');
        $stmt->execute([$id, $name, $type]);
        self::clearOptionTemplateCache();
    }

    public static function updateOptionTemplate(int $id, string $name, int $type): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE item_option_template SET name = ?, type = ? WHERE id = ?');
        $stmt->execute([$name, $type, $id]);
        self::clearOptionTemplateCache();
        return $stmt->rowCount() > 0 || self::optionTemplateExists($id);
    }

    public static function deleteOptionTemplate(int $id): string
    {
        $pdo = Database::getInstance();
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM item_template_option WHERE option_id = ?');
        $cntStmt->execute([$id]);
        if ((int) $cntStmt->fetchColumn() > 0) {
            return 'in_use';
        }

        $delStmt = $pdo->prepare('DELETE FROM item_option_template WHERE id = ?');
        $delStmt->execute([$id]);
        if ($delStmt->rowCount() <= 0) {
            return 'not_found';
        }

        self::clearOptionTemplateCache();
        return 'ok';
    }

    /**
     * @return array<int, array{id: int, name: string, icon_id: int, type: int, param: int}>
     */
    /** @return array<int, array<string, mixed>> */
    public static function getItemsUsingOption(int $optionId, int $limit = 60): array
    {
        $pdo = Database::getInstance();
        $limit = max(1, min(200, $limit));
        $stmt = $pdo->prepare(
            'SELECT it.id, it.name, it.icon_id, it.type, ito.param
             FROM item_template_option ito
             INNER JOIN item_template it ON it.id = ito.item_id
             WHERE ito.option_id = ?
             ORDER BY it.id ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $optionId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    public static function clearOptionTemplateCache(): void
    {
        (new FileCache())->forget('admin_item_option_templates');
    }

}
