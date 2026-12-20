<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminMapRepository
{
    private const COLS = 'id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, waypoints, mobs, npcs, genderType';

    public const PLANETS = [
        0 => 'Trái Đất',
        1 => 'Namếc',
        2 => 'Xayda',
    ];

    public const MAP_TYPES = [
        0 => 'Công khai',
        1 => 'Cá nhân (Offline)',
        2 => 'Bang hội',
        3 => 'Sự kiện định kỳ',
        4 => 'Phó bản bang hội',
        5 => 'Phó bản cá nhân',
    ];

    public const GENDER_TYPES = [
        0 => 'Trái Đất',
        1 => 'Namếc',
        2 => 'Xayda',
        3 => 'Tất cả',
    ];

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public static function paginate(
        int $page,
        int $perPage = 25,
        string $keyword = '',
        string $planet = 'all',
        string $type = 'all'
    ): array {
        $pdo = Database::getInstance();
        $where = [];
        $params = [];

        $kw = trim($keyword);
        if ($kw !== '') {
            if (ctype_digit($kw)) {
                $where[] = '(id = :kw_id OR NAME LIKE :kw_like)';
                $params[':kw_id'] = (int) $kw;
                $params[':kw_like'] = '%' . $kw . '%';
            } else {
                $where[] = 'NAME LIKE :kw_like';
                $params[':kw_like'] = '%' . $kw . '%';
            }
        }
        if ($planet !== 'all' && in_array((int) $planet, [0, 1, 2], true)) {
            $where[] = 'planet_id = :planet';
            $params[':planet'] = (int) $planet;
        }
        if ($type !== 'all' && in_array((int) $type, [0, 1, 2, 3, 4, 5], true)) {
            $where[] = 'type = :type';
            $params[':type'] = (int) $type;
        }

        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM map_template {$whereSql}");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT ' . self::COLS . " FROM map_template {$whereSql} ORDER BY id ASC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT ' . self::COLS . ' FROM map_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function exists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM map_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function nextId(): int
    {
        $pdo = Database::getInstance();
        return max(0, (int) $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM map_template')->fetchColumn());
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO map_template (id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, waypoints, mobs, npcs, genderType)
             VALUES (:id, :NAME, :zones, :max_player, :type, :planet_id, :bg_type, :tile_id, :bg_id, :waypoints, :mobs, :npcs, :genderType)'
        );
        $stmt->execute($data);
        self::clearCache();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $id;
        $stmt = $pdo->prepare(
            'UPDATE map_template
             SET NAME = :NAME, zones = :zones, max_player = :max_player, type = :type,
                 planet_id = :planet_id, bg_type = :bg_type, tile_id = :tile_id, bg_id = :bg_id,
                 waypoints = :waypoints, mobs = :mobs, npcs = :npcs, genderType = :genderType
             WHERE id = :id'
        );
        $stmt->execute($data);
        self::clearCache();
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM map_template WHERE id = ?');
        $stmt->execute([$id]);
        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            self::clearCache();
        }
        return $ok;
    }

    public static function clearCache(): void
    {
        $cache = new FileCache();
        $cache->forget('admin_map_templates');
        $cache->forget('admin_map_npcs');
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function listSummary(): array
    {
        return (new FileCache())->remember('admin_map_templates', 3600, static function (): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, NAME AS name FROM map_template ORDER BY id ASC');
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        });
    }

    /** @return array<int, array{id: int, name: string, type: int}> */
    public static function listMobTemplates(): array
    {
        try {
            return (new FileCache())->remember('admin_mob_templates', 3600, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, name, type FROM mob_template ORDER BY id ASC');
                return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array{prev: array{id: int, name: string}|null, next: array{id: int, name: string}|null} */
    public static function getAdjacentMaps(int $mapId): array
    {
        $pdo = Database::getInstance();
        $prevStmt = $pdo->prepare('SELECT id, NAME AS name FROM map_template WHERE id < ? ORDER BY id DESC LIMIT 1');
        $prevStmt->execute([$mapId]);
        $nextStmt = $pdo->prepare('SELECT id, NAME AS name FROM map_template WHERE id > ? ORDER BY id ASC LIMIT 1');
        $nextStmt->execute([$mapId]);
        return [
            'prev' => $prevStmt->fetch(PDO::FETCH_ASSOC) ?: null,
            'next' => $nextStmt->fetch(PDO::FETCH_ASSOC) ?: null,
        ];
    }

    /**
     * Danh sách Boss có mặt trong map này (đọc chỉ xem từ boss_template.map_join_json).
     * @return array<int, array{id: int, code: string, name: string, is_active: int}>
     */
    public static function listRelatedBosses(int $mapId): array
    {
        try {
            $pdo = Database::getInstance();
            $rows = $pdo->query('SELECT id, code, name, map_join_json, is_active FROM boss_template ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $out = [];
            foreach ($rows as $r) {
                $maps = json_decode((string) ($r['map_join_json'] ?? '[]'), true);
                if (is_array($maps) && in_array($mapId, array_map('intval', $maps), true)) {
                    $out[] = [
                        'id' => (int) $r['id'],
                        'code' => (string) $r['code'],
                        'name' => (string) $r['name'],
                        'is_active' => (int) $r['is_active'],
                    ];
                }
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }
}