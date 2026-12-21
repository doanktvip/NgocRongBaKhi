<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminNpcRepository
{
    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginate(int $page, int $perPage = 20, string $keyword = ''): array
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
                $conditions[] = "(n.id = ? OR n.name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
            } else {
                $conditions[] = "n.name LIKE ? ESCAPE '!'";
                $params[] = $like;
            }
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM npc_template n {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT n.id, n.name, n.head, n.body, n.leg, n.avatar,
                       (SELECT COUNT(*) FROM shop s WHERE s.npc_id = n.id) AS shop_count
                FROM npc_template n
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
        $stmt = $pdo->prepare('SELECT id, name, head, body, leg, avatar FROM npc_template WHERE id = ? LIMIT 1');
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
            'INSERT INTO npc_template (id, name, head, body, leg, avatar)
             VALUES (:id, :name, :head, :body, :leg, :avatar)'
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
             SET name = :name, head = :head, body = :body, leg = :leg, avatar = :avatar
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
     * Quét `map_template.npcs` để hiển thị các bản đồ đang đặt NPC này (chỉ xem).
     * @return array<int, array{id: int, name: string, count: int}>
     */
    public static function listRelatedMaps(int $npcId): array
    {
        try {
            $rows = (new FileCache())->remember('admin_map_npcs', 3600, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, NAME AS name, npcs FROM map_template ORDER BY id ASC');
                return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            });
            $out = [];
            foreach ($rows as $r) {
                $npcs = json_decode((string) ($r['npcs'] ?? '[]'), true);
                if (!is_array($npcs)) {
                    continue;
                }
                $count = 0;
                foreach ($npcs as $entry) {
                    if (is_array($entry) && isset($entry[0]) && (int) $entry[0] === $npcId) {
                        $count++;
                    }
                }
                if ($count > 0) {
                    $out[] = ['id' => (int) $r['id'], 'name' => (string) $r['name'], 'count' => $count];
                }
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
