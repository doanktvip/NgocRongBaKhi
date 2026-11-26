<?php
namespace App\Models;

use App\Core\Database;
use PDO;

class ItemTemplate {
    private static array $cache = [];

    public static function findById(int $id): ?array {
        if (isset(self::$cache[$id])) {
            return self::$cache[$id];
        }

        $sql = "SELECT id, type, gender, name, description, level, icon_id FROM item_template WHERE id = :id LIMIT 1";
        $item = Database::fetchOne($sql, [':id' => $id]);

        if ($item) {
            self::$cache[$id] = $item;
        }

        return $item;
    }

    public static function getIconId(int $itemId): int {
        $item = self::findById($itemId);
        return $item ? (int)$item['icon_id'] : 0;
    }

    public static function getIconUrl(int $itemId): string {
        $iconId = self::getIconId($itemId);
        return "/icon/{$iconId}.png";
    }

    /**
     * Nạp trước thông tin nhiều Item cùng lúc để tối ưu tốc độ render
     */
    public static function loadBatch(array $itemIds): array {
        $itemIds = array_unique(array_filter(array_map('intval', $itemIds), fn($id) => $id >= 0));
        if (empty($itemIds)) {
            return [];
        }

        $neededIds = array_diff($itemIds, array_keys(self::$cache));
        if (!empty($neededIds)) {
            $placeholders = implode(',', array_fill(0, count($neededIds), '?'));
            $sql = "SELECT id, type, gender, name, description, level, icon_id FROM item_template WHERE id IN ({$placeholders})";
            $stmt = Database::getInstance()->prepare($sql);
            $stmt->execute(array_values($neededIds));
            while ($row = $stmt->fetch()) {
                self::$cache[(int)$row['id']] = $row;
            }
        }

        $result = [];
        foreach ($itemIds as $id) {
            if (isset(self::$cache[$id])) {
                $result[$id] = self::$cache[$id];
            }
        }
        return $result;
    }

    /**
     * Tìm kiếm item theo tên phục vụ Autocomplete
     */
    public static function search(string $keyword, int $limit = 20): array {
        $sql = "SELECT id, name, icon_id, type FROM item_template WHERE name LIKE :kw ORDER BY id ASC LIMIT :limit";
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->bindValue(':kw', "%{$keyword}%");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
