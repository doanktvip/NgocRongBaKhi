<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;
use Throwable;

class AdminBoxDropRepository
{
    public const REWARD_TYPES = [
        0 => 'Vật phẩm',
        1 => 'Vàng',
        2 => 'Ngọc xanh',
        3 => 'Hồng ngọc',
    ];

    public const GENDERS = [
        -1 => 'Mọi hành tinh',
        0  => 'Trái Đất',
        1  => 'Namec',
        2  => 'Xayda',
    ];

    /**
     * Lấy danh sách hộp quà (item_template.TYPE = 18) kèm thống kê số dòng drop.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function listBoxes(string $search = '', string $filterStatus = 'all', int $page = 1, int $perPage = 30): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $search = trim($search);
        if (!in_array($filterStatus, ['all', 'configured', 'unconfigured'], true)) {
            $filterStatus = 'all';
        }

        $where = ['it.TYPE = 18'];
        $params = [];

        if ($search !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $like = '%' . $escaped . '%';
            if (ctype_digit($search)) {
                $where[] = "(it.id = ? OR it.NAME LIKE ? ESCAPE '!')";
                $params[] = (int) $search;
                $params[] = $like;
            } else {
                $where[] = "it.NAME LIKE ? ESCAPE '!'";
                $params[] = $like;
            }
        }

        if ($filterStatus === 'configured') {
            $where[] = 'COALESCE(s.drop_count, 0) > 0';
        } elseif ($filterStatus === 'unconfigured') {
            $where[] = 'COALESCE(s.drop_count, 0) = 0';
        }

        $statsJoin = 'LEFT JOIN (
            SELECT box_item_id,
                   COUNT(*) AS drop_count,
                   SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_drop_count
            FROM item_box_drop_template
            GROUP BY box_item_id
        ) s ON s.box_item_id = it.id';

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM item_template it {$statsJoin} WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT it.id, it.NAME AS name, it.description, it.icon_id, it.gender,
                       COALESCE(s.drop_count, 0) AS drop_count,
                       COALESCE(s.active_drop_count, 0) AS active_drop_count
                FROM item_template it
                {$statsJoin}
                WHERE {$whereSql}
                ORDER BY it.id ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBoxById(int $boxItemId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, NAME AS name, description, icon_id, gender
             FROM item_template
             WHERE id = ? AND TYPE = 18
             LIMIT 1'
        );
        $stmt->execute([$boxItemId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function itemExists(int $itemId): bool
    {
        if ($itemId < 0) {
            return false;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM item_template WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listDrops(int $boxItemId): array
    {
        $pdo = Database::getInstance();
        $sql = 'SELECT d.id, d.box_item_id, d.group_code, d.reward_type, d.item_id, d.gender,
                       d.quantity_min, d.quantity_max, d.rate_pct, d.options_json,
                       d.is_broadcast, d.sort_order, d.note, d.is_active,
                       i.NAME AS item_name,
                       i.icon_id AS item_icon_id
                FROM item_box_drop_template d
                LEFT JOIN item_template i ON i.id = d.item_id
                WHERE d.box_item_id = ?
                ORDER BY d.group_code ASC, d.sort_order ASC, d.id ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$boxItemId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDropById(int $dropId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, box_item_id, group_code, reward_type, item_id, gender,
                    quantity_min, quantity_max, rate_pct, options_json,
                    is_broadcast, sort_order, note, is_active
             FROM item_box_drop_template
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$dropId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function createDrop(array $data): int
    {
        $pdo = Database::getInstance();
        $sql = 'INSERT INTO item_box_drop_template (
                    box_item_id, group_code, reward_type, item_id, gender,
                    quantity_min, quantity_max, rate_pct, options_json,
                    is_broadcast, sort_order, note, is_active
                ) VALUES (
                    :box_item_id, :group_code, :reward_type, :item_id, :gender,
                    :quantity_min, :quantity_max, :rate_pct, :options_json,
                    :is_broadcast, :sort_order, :note, :is_active
                )';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'box_item_id'  => (int) $data['box_item_id'],
            'group_code'   => (string) $data['group_code'],
            'reward_type'  => (int) $data['reward_type'],
            'item_id'      => $data['item_id'] === null ? null : (int) $data['item_id'],
            'gender'       => (int) $data['gender'],
            'quantity_min' => (int) $data['quantity_min'],
            'quantity_max' => (int) $data['quantity_max'],
            'rate_pct'     => (string) $data['rate_pct'],
            'options_json' => $data['options_json'],
            'is_broadcast' => (int) $data['is_broadcast'],
            'sort_order'   => (int) $data['sort_order'],
            'note'         => $data['note'],
            'is_active'    => (int) $data['is_active'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function updateDrop(int $dropId, array $data): bool
    {
        $pdo = Database::getInstance();
        $sql = 'UPDATE item_box_drop_template SET
                    group_code = :group_code,
                    reward_type = :reward_type,
                    item_id = :item_id,
                    gender = :gender,
                    quantity_min = :quantity_min,
                    quantity_max = :quantity_max,
                    rate_pct = :rate_pct,
                    options_json = :options_json,
                    is_broadcast = :is_broadcast,
                    sort_order = :sort_order,
                    note = :note,
                    is_active = :is_active
                WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'id'           => $dropId,
            'group_code'   => (string) $data['group_code'],
            'reward_type'  => (int) $data['reward_type'],
            'item_id'      => $data['item_id'] === null ? null : (int) $data['item_id'],
            'gender'       => (int) $data['gender'],
            'quantity_min' => (int) $data['quantity_min'],
            'quantity_max' => (int) $data['quantity_max'],
            'rate_pct'     => (string) $data['rate_pct'],
            'options_json' => $data['options_json'],
            'is_broadcast' => (int) $data['is_broadcast'],
            'sort_order'   => (int) $data['sort_order'],
            'note'         => $data['note'],
            'is_active'    => (int) $data['is_active'],
        ]);
    }

    public static function toggleDrop(int $dropId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM item_box_drop_template WHERE id = ? LIMIT 1');
        $stmt->execute([$dropId]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return false;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE item_box_drop_template SET is_active = ? WHERE id = ?');
        $upd->execute([$next, $dropId]);
        return true;
    }

    public static function deleteDrop(int $dropId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM item_box_drop_template WHERE id = ?');
        $stmt->execute([$dropId]);
        return $stmt->rowCount() > 0;
    }

    public static function cloneDrops(int $sourceBoxId, int $targetBoxId, bool $replaceExisting = false): int
    {
        if ($sourceBoxId <= 0 || $targetBoxId <= 0 || $sourceBoxId === $targetBoxId) {
            return 0;
        }

        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            if ($replaceExisting) {
                $delStmt = $pdo->prepare('DELETE FROM item_box_drop_template WHERE box_item_id = ?');
                $delStmt->execute([$targetBoxId]);
            }

            $insStmt = $pdo->prepare(
                'INSERT INTO item_box_drop_template (
                    box_item_id, group_code, reward_type, item_id, gender,
                    quantity_min, quantity_max, rate_pct, options_json,
                    is_broadcast, sort_order, note, is_active
                )
                SELECT ?, group_code, reward_type, item_id, gender,
                       quantity_min, quantity_max, rate_pct, options_json,
                       is_broadcast, sort_order, note, is_active
                FROM item_box_drop_template
                WHERE box_item_id = ?
                ORDER BY sort_order ASC, id ASC'
            );
            $insStmt->execute([$targetBoxId, $sourceBoxId]);
            $count = $insStmt->rowCount();
            $pdo->commit();
            return $count;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Danh sách hộp quà type = 18 đã có ít nhất 1 dòng drop để đổ vào dropdown sao chép.
     *
     * @return array<int, array{id: int, name: string, drop_count: int}>
     */
    public static function listConfiguredBoxesSummary(): array
    {
        $pdo = Database::getInstance();
        $sql = 'SELECT it.id, it.NAME AS name, COUNT(d.id) AS drop_count
                FROM item_template it
                INNER JOIN item_box_drop_template d ON d.box_item_id = it.id
                WHERE it.TYPE = 18
                GROUP BY it.id, it.NAME
                ORDER BY it.id ASC';
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'         => (int) $r['id'],
                'name'       => (string) $r['name'],
                'drop_count' => (int) $r['drop_count'],
            ];
        }
        return $out;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function searchItems(string $q): array
    {
        return AdminBossRepository::searchItems($q);
    }

    /**
     * @return array<int, array{0: int, 1: int, 2: int}>
     */
    public static function listItemTemplateOptions(int $tempId): array
    {
        return AdminShopRepository::listItemTemplateOptions($tempId);
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function listOptionTemplates(): array
    {
        $pdo = Database::getInstance();
        $rows = $pdo->query('SELECT id, name FROM item_option_template ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'   => (int) $r['id'],
                'name' => (string) $r['name'],
            ];
        }
        return $out;
    }
}
