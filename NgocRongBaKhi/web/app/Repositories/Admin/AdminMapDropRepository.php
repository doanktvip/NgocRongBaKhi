<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminMapDropRepository
{
    private const COLS = 'd.id, d.map_id, d.mob_id, d.group_code, d.item_id, d.quantity_min, d.quantity_max, d.rate_pct, d.options_json, d.owner_only, d.note, d.is_active';

    /**
     * Lấy tất cả drop áp dụng cho map này:
     * - Riêng map_id = $mapId
     * - Hoặc rule chung map_id IS NULL trùng với các mob_id đang có mặt trong map.
     * @param array<int, int> $mobIdsInMap
     * @return array<int, array<string, mixed>>
     */
    public static function listForMap(int $mapId, array $mobIdsInMap = []): array
    {
        try {
            $pdo = Database::getInstance();
            $mobIds = array_values(array_unique(array_filter(array_map('intval', $mobIdsInMap), static fn (int $v) => $v >= 0)));
            if (!empty($mobIds)) {
                $ph = implode(',', array_fill(0, count($mobIds), '?'));
                $sql = 'SELECT ' . self::COLS . ', it.NAME AS item_name, it.icon_id AS item_icon_id, mt.name AS mob_name
                        FROM mob_drop_template d
                        LEFT JOIN item_template it ON it.id = d.item_id
                        LEFT JOIN mob_template mt ON mt.id = d.mob_id
                        WHERE d.map_id = ? OR (d.map_id IS NULL AND d.mob_id IN (' . $ph . '))
                        ORDER BY (d.map_id IS NULL) ASC, d.mob_id ASC, d.group_code ASC, d.id ASC';
                $params = array_merge([$mapId], $mobIds);
            } else {
                $sql = 'SELECT ' . self::COLS . ', it.NAME AS item_name, it.icon_id AS item_icon_id, mt.name AS mob_name
                        FROM mob_drop_template d
                        LEFT JOIN item_template it ON it.id = d.item_id
                        LEFT JOIN mob_template mt ON mt.id = d.mob_id
                        WHERE d.map_id = ?
                        ORDER BY d.mob_id ASC, d.group_code ASC, d.id ASC';
                $params = [$mapId];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $dropId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT ' . self::COLS . ' FROM mob_drop_template d WHERE d.id = ? LIMIT 1');
        $stmt->execute([$dropId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO mob_drop_template (map_id, mob_id, group_code, item_id, quantity_min, quantity_max, rate_pct, options_json, owner_only, note, is_active)
             VALUES (:map_id, :mob_id, :group_code, :item_id, :quantity_min, :quantity_max, :rate_pct, :options_json, :owner_only, :note, :is_active)'
        );
        $stmt->execute($data);
        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $dropId, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $dropId;
        $stmt = $pdo->prepare(
            'UPDATE mob_drop_template
             SET map_id = :map_id, mob_id = :mob_id, group_code = :group_code, item_id = :item_id,
                 quantity_min = :quantity_min, quantity_max = :quantity_max, rate_pct = :rate_pct,
                 options_json = :options_json, owner_only = :owner_only, note = :note, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public static function toggleActive(int $dropId): ?int
    {
        $row = self::findById($dropId);
        if (!$row) {
            return null;
        }
        $next = ((int) $row['is_active']) === 1 ? 0 : 1;
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE mob_drop_template SET is_active = ? WHERE id = ?')->execute([$next, $dropId]);
        return $next;
    }

    public static function delete(int $dropId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM mob_drop_template WHERE id = ?');
        $stmt->execute([$dropId]);
        return $stmt->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public static function searchItems(string $q): array
    {
        $pdo = Database::getInstance();
        $kw = trim($q);
        if ($kw === '') {
            return $pdo->query('SELECT id, NAME AS name, icon_id FROM item_template ORDER BY id ASC LIMIT 25')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        if (ctype_digit($kw)) {
            $stmt = $pdo->prepare('SELECT id, NAME AS name, icon_id FROM item_template WHERE id = :id OR NAME LIKE :like ORDER BY id ASC LIMIT 25');
            $stmt->execute([':id' => (int) $kw, ':like' => '%' . $kw . '%']);
        } else {
            $stmt = $pdo->prepare('SELECT id, NAME AS name, icon_id FROM item_template WHERE NAME LIKE :like ORDER BY id ASC LIMIT 25');
            $stmt->execute([':like' => '%' . $kw . '%']);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
