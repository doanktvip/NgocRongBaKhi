<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminShopRepository
{
    public const TYPE_SELLS = [
        0 => '0 — Vàng',
        1 => '1 — Vàng / mặc định',
        2 => '2 — Ngọc xanh',
        3 => '3 — Hồng ngọc',
        4 => '4 — Đổi vật phẩm (icon_spec)',
    ];

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginateShops(int $page, int $perPage = 20, string $keyword = '', ?int $npcId = null, string $status = 'all'): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $conditions = [];
        $params = [];

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $like = '%' . $escaped . '%';
            if (ctype_digit($keyword)) {
                $conditions[] = "(s.id = ? OR s.tag_name LIKE ? ESCAPE '!' OR n.name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
                $params[] = $like;
            } else {
                $conditions[] = "(s.tag_name LIKE ? ESCAPE '!' OR n.name LIKE ? ESCAPE '!')";
                $params[] = $like;
                $params[] = $like;
            }
        }
        if ($npcId !== null) {
            $conditions[] = 's.npc_id = ?';
            $params[] = $npcId;
        }
        if ($status === 'active') {
            $conditions[] = 's.is_active = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 's.is_active = 0';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM shop s LEFT JOIN npc_template n ON n.id = s.npc_id {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT s.id, s.npc_id, s.tag_name, s.type_shop, s.is_active, n.name AS npc_name, n.avatar AS npc_avatar,
                       (SELECT COUNT(*) FROM tab_shop t WHERE t.shop_id = s.id) AS tab_count,
                       (SELECT COUNT(*) FROM item_shop i INNER JOIN tab_shop t ON t.id = i.tab_id WHERE t.shop_id = s.id) AS item_count
                FROM shop s
                LEFT JOIN npc_template n ON n.id = s.npc_id
                {$where}
                ORDER BY s.id ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findShop(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT s.id, s.npc_id, s.tag_name, s.type_shop, s.is_active, n.name AS npc_name, n.avatar AS npc_avatar
             FROM shop s LEFT JOIN npc_template n ON n.id = s.npc_id
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function shopExists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM shop WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function nextShopId(): int
    {
        $pdo = Database::getInstance();
        return max(1, (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM shop')->fetchColumn());
    }

    /** @param array<string, mixed> $data */
    public static function createShop(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO shop (id, npc_id, tag_name, type_shop, is_active)
             VALUES (:id, :npc_id, :tag_name, :type_shop, :is_active)'
        );
        $stmt->execute($data);
    }

    /** @param array<string, mixed> $data */
    public static function updateShop(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $id;
        $stmt = $pdo->prepare(
            'UPDATE shop SET npc_id = :npc_id, tag_name = :tag_name, type_shop = :type_shop, is_active = :is_active WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public static function toggleShopActive(int $id): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM shop WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $pdo->prepare('UPDATE shop SET is_active = ? WHERE id = ?')->execute([$next, $id]);
        return $next;
    }

    public static function deleteShop(int $id): bool
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $tabIds = $pdo->prepare('SELECT id FROM tab_shop WHERE shop_id = ?');
            $tabIds->execute([$id]);
            foreach ($tabIds->fetchAll(PDO::FETCH_COLUMN) ?: [] as $tid) {
                $pdo->prepare('DELETE FROM item_shop WHERE tab_id = ?')->execute([(int) $tid]);
            }
            $pdo->prepare('DELETE FROM tab_shop WHERE shop_id = ?')->execute([$id]);
            $del = $pdo->prepare('DELETE FROM shop WHERE id = ?');
            $del->execute([$id]);
            $pdo->commit();
            return $del->rowCount() > 0;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ==================== TAB SHOP ====================

    /** @return array<int, array<string, mixed>> */
    public static function listTabs(int $shopId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT t.id, t.shop_id, t.NAME, t.sort_order, t.is_active, (SELECT COUNT(*) FROM item_shop i WHERE i.tab_id = t.id) AS item_count
             FROM tab_shop t
             WHERE t.shop_id = ?
             ORDER BY t.sort_order ASC, t.id ASC'
        );
        $stmt->execute([$shopId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function findTab(int $tabId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, shop_id, NAME, sort_order, is_active FROM tab_shop WHERE id = ? LIMIT 1');
        $stmt->execute([$tabId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function nextTabId(): int
    {
        $pdo = Database::getInstance();
        return max(1, (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM tab_shop')->fetchColumn());
    }

    public static function createTab(int $shopId, string $name, int $isActive = 1): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $id = max(1, (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM tab_shop FOR UPDATE')->fetchColumn());
            $sortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM tab_shop WHERE shop_id = ? FOR UPDATE');
            $sortStmt->execute([$shopId]);
            $maxSort = (int) $sortStmt->fetchColumn();
            $stmt = $pdo->prepare('INSERT INTO tab_shop (id, shop_id, NAME, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$id, $shopId, $name, $maxSort + 1, $isActive === 0 ? 0 : 1]);
            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateTab(int $tabId, string $name, int $sortOrder, int $isActive): void
    {
        $pdo = Database::getInstance();
        $pdo->prepare('UPDATE tab_shop SET NAME = ?, sort_order = ?, is_active = ? WHERE id = ?')
            ->execute([$name, $sortOrder, $isActive === 0 ? 0 : 1, $tabId]);
    }

    public static function toggleTabActive(int $tabId): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM tab_shop WHERE id = ? LIMIT 1');
        $stmt->execute([$tabId]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $pdo->prepare('UPDATE tab_shop SET is_active = ? WHERE id = ?')->execute([$next, $tabId]);
        return $next;
    }

    public static function moveTab(int $tabId, string $dir): void
    {
        $tab = self::findTab($tabId);
        if (!$tab) {
            return;
        }
        $tabs = self::listTabs((int) $tab['shop_id']);
        $idx = -1;
        foreach ($tabs as $i => $t) {
            if ((int) $t['id'] === $tabId) {
                $idx = $i;
                break;
            }
        }
        $swapIdx = $dir === 'up' ? $idx - 1 : $idx + 1;
        if ($idx < 0 || !isset($tabs[$swapIdx])) {
            return;
        }
        $pdo = Database::getInstance();
        $a = $tabs[$idx];
        $b = $tabs[$swapIdx];
        $sortA = (int) $a['sort_order'];
        $sortB = (int) $b['sort_order'];
        if ($sortA === $sortB) {
            $sortA = $idx + 1;
            $sortB = $swapIdx + 1;
        }
        $upd = $pdo->prepare('UPDATE tab_shop SET sort_order = ? WHERE id = ?');
        $upd->execute([$sortB, (int) $a['id']]);
        $upd->execute([$sortA, (int) $b['id']]);
    }

    public static function deleteTab(int $tabId): bool
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM item_shop WHERE tab_id = ?')->execute([$tabId]);
            $del = $pdo->prepare('DELETE FROM tab_shop WHERE id = ?');
            $del->execute([$tabId]);
            $pdo->commit();
            return $del->rowCount() > 0;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ==================== ITEM SHOP ====================

    /** @return array<int, array<string, mixed>> */
    public static function listItems(int $tabId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT i.id, i.tab_id, i.temp_id, i.quantity, i.is_new, i.is_sell, i.type_sell, i.cost, i.icon_spec, i.options_json, i.create_time, i.sort_order, it.NAME AS item_name, it.icon_id AS item_icon_id
             FROM item_shop i
             LEFT JOIN item_template it ON it.id = i.temp_id
             WHERE i.tab_id = ?
             ORDER BY i.sort_order ASC, i.id ASC'
        );
        $stmt->execute([$tabId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function findItem(int $itemId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, tab_id, temp_id, quantity, is_new, is_sell, type_sell, cost, icon_spec, options_json, create_time, sort_order FROM item_shop WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function nextItemId(): int
    {
        $pdo = Database::getInstance();
        return max(1, (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM item_shop')->fetchColumn());
    }

    /** @param array<string, mixed> $data */
    public static function createItem(array $data): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $id = max(1, (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM item_shop FOR UPDATE')->fetchColumn());
            $sortStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM item_shop WHERE tab_id = ? FOR UPDATE');
            $sortStmt->execute([(int) $data['tab_id']]);
            $maxSort = (int) $sortStmt->fetchColumn();
            $data['id'] = $id;
            $data['sort_order'] = $maxSort + 1;
            $stmt = $pdo->prepare(
                'INSERT INTO item_shop (id, tab_id, temp_id, quantity, is_new, is_sell, type_sell, cost, icon_spec, options_json, sort_order)
                 VALUES (:id, :tab_id, :temp_id, :quantity, :is_new, :is_sell, :type_sell, :cost, :icon_spec, :options_json, :sort_order)'
            );
            $stmt->execute($data);
            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @param array<string, mixed> $data */
    public static function updateItem(int $itemId, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $itemId;
        $stmt = $pdo->prepare(
            'UPDATE item_shop
             SET temp_id = :temp_id, quantity = :quantity, is_new = :is_new, is_sell = :is_sell,
                 type_sell = :type_sell, cost = :cost, icon_spec = :icon_spec, options_json = :options_json
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public static function toggleItemFlag(int $itemId, string $col): ?int
    {
        if (!in_array($col, ['is_sell', 'is_new'], true)) {
            return null;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT {$col} FROM item_shop WHERE id = ? LIMIT 1");
        $stmt->execute([$itemId]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $pdo->prepare("UPDATE item_shop SET {$col} = ? WHERE id = ?")->execute([$next, $itemId]);
        return $next;
    }

    public static function moveItem(int $itemId, string $dir): void
    {
        $item = self::findItem($itemId);
        if (!$item) {
            return;
        }
        $items = self::listItems((int) $item['tab_id']);
        $idx = -1;
        foreach ($items as $i => $it) {
            if ((int) $it['id'] === $itemId) {
                $idx = $i;
                break;
            }
        }
        $swapIdx = $dir === 'up' ? $idx - 1 : $idx + 1;
        if ($idx < 0 || !isset($items[$swapIdx])) {
            return;
        }
        $pdo = Database::getInstance();
        $a = $items[$idx];
        $b = $items[$swapIdx];
        $sortA = (int) $a['sort_order'];
        $sortB = (int) $b['sort_order'];
        if ($sortA === $sortB) {
            $sortA = $idx + 1;
            $sortB = $swapIdx + 1;
        }
        $upd = $pdo->prepare('UPDATE item_shop SET sort_order = ? WHERE id = ?');
        $upd->execute([$sortB, (int) $a['id']]);
        $upd->execute([$sortA, (int) $b['id']]);
    }

    public static function deleteItem(int $itemId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM item_shop WHERE id = ?');
        $stmt->execute([$itemId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Nạp option gốc từ `item_template_option` phục vụ nút "Lấy option gốc" trên Web.
     * @return array<int, array<int, int>>
     */
    public static function listItemTemplateOptions(int $tempId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT option_id, param FROM item_template_option WHERE item_id = ? ORDER BY id ASC');
        $stmt->execute([$tempId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $p = (int) $r['param'];
            $out[] = [(int) $r['option_id'], $p, $p];
        }
        return $out;
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function listOptionTemplates(): array
    {
        try {
            return AdminItemRepository::getAllOptionTemplates();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public static function searchItems(string $q): array
    {
        $pdo = Database::getInstance();
        $q = trim($q);
        if ($q === '') {
            return $pdo->query('SELECT id, NAME AS name, icon_id FROM item_template ORDER BY id ASC LIMIT 25')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
        $like = '%' . $escaped . '%';
        if (ctype_digit($q)) {
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id = ? OR NAME LIKE ? ESCAPE '!' ORDER BY (id = ?) DESC, id ASC LIMIT 25");
            $stmt->execute([(int) $q, $like, (int) $q]);
        } else {
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE NAME LIKE ? ESCAPE '!' ORDER BY id ASC LIMIT 25");
            $stmt->execute([$like]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
