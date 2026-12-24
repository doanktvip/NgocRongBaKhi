<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminNpcRepository
{
    public const RENDER_TYPES = [
        'character'     => 'Nhân vật',
        'static_icon'   => 'Ảnh tĩnh / Trứng',
        'system_dialog' => 'Hệ thống ảo',
    ];

    public const SPAWN_SCOPES = [
        'global'   => 'Toàn cục',
        'event'    => 'Sự kiện',
        'personal' => 'Cá nhân / Trứng',
        'unused'   => 'Chưa sử dụng',
    ];

    /**
     * @return array<int, array{name: string, title: string, is_active: int}>
     */
    public static function listEvents(): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT name, title, is_active FROM event ORDER BY id ASC');
            $out = [];
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                    $out[] = [
                        'name'      => (string) ($row['name'] ?? ''),
                        'title'     => (string) ($row['title'] ?? ''),
                        'is_active' => (int) ($row['is_active'] ?? 0),
                    ];
                }
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{active: int, event: int, personal: int, unused: int, all: int}
     */
    public static function countByScope(): array
    {
        $counts = ['active' => 0, 'event' => 0, 'personal' => 0, 'unused' => 0, 'all' => 0];
        $stmt = Database::getInstance()->query('SELECT spawn_scope, COUNT(*) AS cnt FROM npc_template GROUP BY spawn_scope');
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $scope = (string) ($row['spawn_scope'] ?? '');
                $cnt = (int) ($row['cnt'] ?? 0);
                $counts['all'] += $cnt;
                if ($scope === 'unused') {
                    $counts['unused'] += $cnt;
                } else {
                    $counts['active'] += $cnt;
                    if (isset($counts[$scope])) {
                        $counts[$scope] += $cnt;
                    }
                }
            }
        }
        return $counts;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginate(
        int $page,
        int $perPage = 20,
        string $keyword = '',
        string $scope = 'active',
        string $renderType = 'all'
    ): array {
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
                $conditions[] = "(n.id = ? OR n.name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
            } else {
                $conditions[] = "n.name LIKE ? ESCAPE '!'";
                $params[] = $like;
            }
        }

        if ($scope === 'active') {
            $conditions[] = "n.spawn_scope <> 'unused'";
        } elseif (isset(self::SPAWN_SCOPES[$scope])) {
            $conditions[] = 'n.spawn_scope = ?';
            $params[] = $scope;
        }

        if (isset(self::RENDER_TYPES[$renderType])) {
            $conditions[] = 'n.render_type = ?';
            $params[] = $renderType;
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM npc_template n {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT n.id, n.name, n.head, n.body, n.leg, n.avatar, n.layer_mode,
                       n.render_type, n.icon_ids_json, n.spawn_scope, n.event_code, n.note,
                       (SELECT COUNT(*) FROM shop s WHERE s.npc_id = n.id) AS shop_count,
                       COALESCE(mn_agg.map_count, 0) AS map_count,
                       COALESCE(mn_agg.active_placement_count, 0) AS active_placement_count,
                       COALESCE(mn_agg.map_names_raw, '') AS map_names_raw
                FROM npc_template n
                LEFT JOIN (
                    SELECT mn.npc_id,
                           COUNT(DISTINCT mn.map_id) AS map_count,
                           SUM(CASE WHEN mn.is_active = 1 THEN 1 ELSE 0 END) AS active_placement_count,
                           GROUP_CONCAT(DISTINCT CONCAT(mn.map_id, ':', mt.NAME) ORDER BY mn.map_id ASC SEPARATOR '||') AS map_names_raw
                    FROM map_npcs mn
                    INNER JOIN map_template mt ON mt.id = mn.map_id
                    GROUP BY mn.npc_id
                ) mn_agg ON mn_agg.npc_id = n.id
                {$where}
                ORDER BY n.id ASC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, name, head, body, leg, avatar, layer_mode, render_type, icon_ids_json, spawn_scope, event_code, note
             FROM npc_template
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function exists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM npc_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function nextId(): int
    {
        $pdo = Database::getInstance();
        $max = $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM npc_template')->fetchColumn();
        return max(0, (int) $max);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO npc_template (id, name, head, body, leg, avatar, layer_mode, render_type, icon_ids_json, spawn_scope, event_code, note)
             VALUES (:id, :name, :head, :body, :leg, :avatar, :layer_mode, :render_type, :icon_ids_json, :spawn_scope, :event_code, :note)'
        );
        $stmt->execute($data);
        self::clearCache();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $id;
        $stmt = $pdo->prepare(
            'UPDATE npc_template
             SET name = :name, head = :head, body = :body, leg = :leg, avatar = :avatar, layer_mode = :layer_mode,
                 render_type = :render_type, icon_ids_json = :icon_ids_json, spawn_scope = :spawn_scope, event_code = :event_code, note = :note
             WHERE id = :id'
        );
        $stmt->execute($data);
        self::clearCache();
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM npc_template WHERE id = ?');
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount() > 0;
        if ($deleted) {
            self::clearCache();
        }
        return $deleted;
    }

    public static function clearCache(): void
    {
        (new FileCache())->forget('admin_npc_summary');
    }

    /**
     * @return array{prev: array{id: int, name: string}|null, next: array{id: int, name: string}|null}
     */
    public static function getAdjacentNpcs(int $npcId): array
    {
        $pdo = Database::getInstance();
        $prevStmt = $pdo->prepare('SELECT id, name FROM npc_template WHERE id < ? ORDER BY id DESC LIMIT 1');
        $prevStmt->execute([$npcId]);
        $prev = $prevStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $nextStmt = $pdo->prepare('SELECT id, name FROM npc_template WHERE id > ? ORDER BY id ASC LIMIT 1');
        $nextStmt->execute([$npcId]);
        $next = $nextStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return [
            'prev' => $prev ? ['id' => (int) $prev['id'], 'name' => (string) $prev['name']] : null,
            'next' => $next ? ['id' => (int) $next['id'], 'name' => (string) $next['name']] : null,
        ];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function listAllSummary(): array
    {
        return (new FileCache())->remember('admin_npc_summary', 3600, static function (): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, name FROM npc_template ORDER BY id ASC');
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        });
    }

    /**
     * @return array<int, int>
     */
    public static function getAvatarMap(): array
    {
        try {
            $stmt = Database::getInstance()->query('SELECT id, avatar FROM npc_template');
            $out = [];
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $out[(int) $row['id']] = (int) $row['avatar'];
                }
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Lấy danh sách bản đồ đang đặt NPC từ bảng quan hệ `map_npcs`.
     *
     * @return array<int, array{placement_id: int, map_id: int, map_name: string, x: int, y: int, is_active: int, event_code: string|null, sort_order: int}>
     */
    public static function listRelatedMaps(int $npcId): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT mn.id AS placement_id, mn.map_id, mt.NAME AS map_name,
                        mn.x, mn.y, mn.is_active, mn.event_code, mn.sort_order
                 FROM map_npcs mn
                 INNER JOIN map_template mt ON mt.id = mn.map_id
                 WHERE mn.npc_id = ?
                 ORDER BY mn.map_id ASC, mn.sort_order ASC, mn.id ASC'
            );
            $stmt->execute([$npcId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $out[] = [
                    'placement_id' => (int) $r['placement_id'],
                    'map_id'       => (int) $r['map_id'],
                    'map_name'     => (string) $r['map_name'],
                    'x'            => (int) $r['x'],
                    'y'            => (int) $r['y'],
                    'is_active'    => (int) $r['is_active'],
                    'event_code'   => $r['event_code'] !== null && (string) $r['event_code'] !== '' ? (string) $r['event_code'] : null,
                    'sort_order'   => (int) $r['sort_order'],
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listRelatedShops(int $npcId): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT s.id, s.npc_id, s.tag_name, s.type_shop, s.is_active,
                        (SELECT COUNT(*) FROM tab_shop t WHERE t.shop_id = s.id) AS tab_count,
                        (SELECT COUNT(*) FROM item_shop i INNER JOIN tab_shop t ON t.id = i.tab_id WHERE t.shop_id = s.id) AS item_count
                 FROM shop s
                 WHERE s.npc_id = ?
                 ORDER BY s.id ASC'
            );
            $stmt->execute([$npcId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }
}
