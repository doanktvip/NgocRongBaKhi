<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminMapRepository
{
    private const COLS = 'id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, waypoints, genderType, is_active, event_code';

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

    public const MOB_DAMAGE_MODES = [
        'normal' => 'Bình thường (giáp và né)',
        'max_hp_percent' => 'Trần % HP tối đa / đòn',
        'fixed_hit' => 'Cố định HP / đòn',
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

        $sql = 'SELECT mt.id, mt.NAME, mt.zones, mt.max_player, mt.type, mt.planet_id, mt.bg_type, mt.tile_id, mt.bg_id,
                       mt.waypoints, mt.genderType, mt.is_active, mt.event_code,
                       COALESCE(mw_agg.wp_active_count, 0) AS wp_active_count,
                       COALESCE(mw_agg.wp_total_count, 0) AS wp_total_count,
                       COALESCE(mn_agg.npc_active_count, 0) AS npc_active_count,
                       COALESCE(mn_agg.npc_total_count, 0) AS npc_total_count,
                       COALESCE(mm_agg.mob_active_count, 0) AS mob_active_count,
                       COALESCE(mm_agg.mob_total_count, 0) AS mob_total_count
                FROM map_template mt
                LEFT JOIN (
                    SELECT map_id,
                           COUNT(*) AS wp_total_count,
                           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS wp_active_count
                    FROM map_waypoints
                    GROUP BY map_id
                ) mw_agg ON mw_agg.map_id = mt.id
                LEFT JOIN (
                    SELECT map_id,
                           COUNT(*) AS npc_total_count,
                           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS npc_active_count
                    FROM map_npcs
                    GROUP BY map_id
                ) mn_agg ON mn_agg.map_id = mt.id
                LEFT JOIN (
                    SELECT map_id,
                           COUNT(*) AS mob_total_count,
                           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS mob_active_count
                    FROM map_mobs
                    GROUP BY map_id
                ) mm_agg ON mm_agg.map_id = mt.id
                ' . $whereSql . ' ORDER BY mt.id ASC LIMIT :limit OFFSET :offset';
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

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}>|null $mapNpcs
     * @param array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}>|null $mapMobs
     * @param array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}>|null $mapWaypoints
     */
    public static function create(array $data, ?array $mapNpcs = null, ?array $mapMobs = null, ?array $mapWaypoints = null): void
    {
        Database::transaction(static function (PDO $pdo) use ($data, $mapNpcs, $mapMobs, $mapWaypoints): void {
            $stmt = $pdo->prepare(
                'INSERT INTO map_template (id, NAME, zones, max_player, type, planet_id, bg_type, tile_id, bg_id, waypoints, genderType, is_active, event_code)
                 VALUES (:id, :NAME, :zones, :max_player, :type, :planet_id, :bg_type, :tile_id, :bg_id, :waypoints, :genderType, :is_active, :event_code)'
            );
            $stmt->execute($data);
            if ($mapWaypoints !== null) {
                self::replaceMapWaypointsInternal($pdo, (int) $data['id'], $mapWaypoints);
            }
            if ($mapNpcs !== null) {
                self::replaceMapNpcsInternal($pdo, (int) $data['id'], $mapNpcs);
            }
            if ($mapMobs !== null) {
                self::replaceMapMobsInternal($pdo, (int) $data['id'], $mapMobs);
            }
        });
        self::clearCache();
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}>|null $mapNpcs
     * @param array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}>|null $mapMobs
     * @param array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}>|null $mapWaypoints
     */
    public static function update(int $id, array $data, ?array $mapNpcs = null, ?array $mapMobs = null, ?array $mapWaypoints = null): void
    {
        Database::transaction(static function (PDO $pdo) use ($id, $data, $mapNpcs, $mapMobs, $mapWaypoints): void {
            $data['id'] = $id;
            $stmt = $pdo->prepare(
                'UPDATE map_template
                 SET NAME = :NAME, zones = :zones, max_player = :max_player, type = :type,
                     planet_id = :planet_id,
                     waypoints = :waypoints, genderType = :genderType,
                     is_active = :is_active, event_code = :event_code
                 WHERE id = :id'
            );
            $stmt->execute($data);
            if ($mapWaypoints !== null) {
                self::replaceMapWaypointsInternal($pdo, $id, $mapWaypoints);
            }
            if ($mapNpcs !== null) {
                self::replaceMapNpcsInternal($pdo, $id, $mapNpcs);
            }
            if ($mapMobs !== null) {
                self::replaceMapMobsInternal($pdo, $id, $mapMobs);
            }
        });
        self::clearCache();
    }

    public static function delete(int $id): bool
    {
        $ok = false;
        Database::transaction(static function (PDO $pdo) use ($id, &$ok): void {
            $delWp = $pdo->prepare('DELETE FROM map_waypoints WHERE map_id = ?');
            $delWp->execute([$id]);
            $delNpc = $pdo->prepare('DELETE FROM map_npcs WHERE map_id = ?');
            $delNpc->execute([$id]);
            $delMob = $pdo->prepare('DELETE FROM map_mobs WHERE map_id = ?');
            $delMob->execute([$id]);
            $stmt = $pdo->prepare('DELETE FROM map_template WHERE id = ?');
            $stmt->execute([$id]);
            $ok = $stmt->rowCount() > 0;
        });
        if ($ok) {
            self::clearCache();
        }
        return $ok;
    }

    /**
     * @return array<int, array{id: int, map_id: int, name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null, sort_order: int}>
     */
    public static function listMapWaypoints(int $mapId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, map_id, name, min_x, min_y, max_x, max_y, is_enter, is_offline, go_map, go_x, go_y, is_active, event_code, sort_order
             FROM map_waypoints
             WHERE map_id = ?
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$mapId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $ev = $row['event_code'] !== null ? trim((string) $row['event_code']) : '';
            $out[] = [
                'id'         => (int) $row['id'],
                'map_id'     => (int) $row['map_id'],
                'name'       => (string) $row['name'],
                'min_x'      => (int) $row['min_x'],
                'min_y'      => (int) $row['min_y'],
                'max_x'      => (int) $row['max_x'],
                'max_y'      => (int) $row['max_y'],
                'is_enter'   => ((int) $row['is_enter']) === 1 ? 1 : 0,
                'is_offline' => ((int) $row['is_offline']) === 1 ? 1 : 0,
                'go_map'     => (int) $row['go_map'],
                'go_x'       => (int) $row['go_x'],
                'go_y'       => (int) $row['go_y'],
                'is_active'  => ((int) $row['is_active']) === 1 ? 1 : 0,
                'event_code' => $ev !== '' ? $ev : null,
                'sort_order' => (int) $row['sort_order'],
            ];
        }
        return $out;
    }

    /**
     * Danh sách các cổng từ bản đồ khác dẫn vào `$targetMapId`.
     *
     * @return array<int, array{id: int, map_id: int, source_map_name: string, name: string, is_active: int, event_code: string|null, go_x: int, go_y: int}>
     */
    public static function listIncomingWaypoints(int $targetMapId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT mw.id, mw.map_id, mt.NAME AS source_map_name, mw.name, mw.is_active, mw.event_code, mw.go_x, mw.go_y
             FROM map_waypoints mw
             INNER JOIN map_template mt ON mt.id = mw.map_id
             WHERE mw.go_map = ?
             ORDER BY mw.map_id ASC, mw.sort_order ASC, mw.id ASC'
        );
        $stmt->execute([$targetMapId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $ev = $row['event_code'] !== null ? trim((string) $row['event_code']) : '';
            $out[] = [
                'id'              => (int) $row['id'],
                'map_id'          => (int) $row['map_id'],
                'source_map_name' => (string) $row['source_map_name'],
                'name'            => (string) $row['name'],
                'is_active'       => ((int) $row['is_active']) === 1 ? 1 : 0,
                'event_code'      => $ev !== '' ? $ev : null,
                'go_x'            => (int) $row['go_x'],
                'go_y'            => (int) $row['go_y'],
            ];
        }
        return $out;
    }

    /**
     * Đồng bộ ngược từ `map_waypoints` (chỉ các dòng `is_active = 1`) về cột JSON `map_template.waypoints`.
     */
    public static function syncMapWaypointsToJson(int $mapId): string
    {
        $pdo = Database::getInstance();
        $json = self::syncMapWaypointsToJsonInternal($pdo, $mapId);
        self::clearCache();
        return $json;
    }

    /**
     * @param array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}> $entries
     */
    public static function replaceMapWaypoints(int $mapId, array $entries): void
    {
        Database::transaction(static function (PDO $pdo) use ($mapId, $entries): void {
            self::replaceMapWaypointsInternal($pdo, $mapId, $entries);
        });
        self::clearCache();
    }

    /**
     * @param array<int, array{name: string, min_x: int, min_y: int, max_x: int, max_y: int, is_enter: int, is_offline: int, go_map: int, go_x: int, go_y: int, is_active: int, event_code: string|null}> $entries
     */
    private static function replaceMapWaypointsInternal(PDO $pdo, int $mapId, array $entries): void
    {
        $del = $pdo->prepare('DELETE FROM map_waypoints WHERE map_id = ?');
        $del->execute([$mapId]);

        $ins = $pdo->prepare(
            'INSERT INTO map_waypoints (map_id, name, min_x, min_y, max_x, max_y, is_enter, is_offline, go_map, go_x, go_y, is_active, event_code, sort_order)
             VALUES (:map_id, :name, :min_x, :min_y, :max_x, :max_y, :is_enter, :is_offline, :go_map, :go_x, :go_y, :is_active, :event_code, :sort_order)'
        );
        $sort = 0;
        foreach ($entries as $entry) {
            $ev = $entry['event_code'] !== null ? trim((string) $entry['event_code']) : '';
            $ins->execute([
                ':map_id'     => $mapId,
                ':name'       => mb_substr((string) $entry['name'], 0, 100),
                ':min_x'      => (int) $entry['min_x'],
                ':min_y'      => (int) $entry['min_y'],
                ':max_x'      => (int) $entry['max_x'],
                ':max_y'      => (int) $entry['max_y'],
                ':is_enter'   => ((int) $entry['is_enter']) === 1 ? 1 : 0,
                ':is_offline' => ((int) $entry['is_offline']) === 1 ? 1 : 0,
                ':go_map'     => (int) $entry['go_map'],
                ':go_x'       => (int) $entry['go_x'],
                ':go_y'       => (int) $entry['go_y'],
                ':is_active'  => ((int) $entry['is_active']) === 1 ? 1 : 0,
                ':event_code' => $ev !== '' ? mb_substr($ev, 0, 64) : null,
                ':sort_order' => $sort++,
            ]);
        }

        self::syncMapWaypointsToJsonInternal($pdo, $mapId);
    }

    private static function syncMapWaypointsToJsonInternal(PDO $pdo, int $mapId): string
    {
        $stmt = $pdo->prepare(
            'SELECT name, min_x, min_y, max_x, max_y, is_enter, is_offline, go_map, go_x, go_y
             FROM map_waypoints
             WHERE map_id = ? AND is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$mapId]);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $rows[] = [
                (string) $row['name'],
                (int) $row['min_x'],
                (int) $row['min_y'],
                (int) $row['max_x'],
                (int) $row['max_y'],
                (int) $row['is_enter'],
                (int) $row['is_offline'],
                (int) $row['go_map'],
                (int) $row['go_x'],
                (int) $row['go_y'],
            ];
        }
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE);
        $jsonStr = is_string($json) ? $json : '[]';
        $upd = $pdo->prepare('UPDATE map_template SET waypoints = ? WHERE id = ?');
        $upd->execute([$jsonStr, $mapId]);
        return $jsonStr;
    }

    /**
     * @return array<int, array{id: int, map_id: int, mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int, sort_order: int}>
     */
    public static function listMapMobs(int $mapId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, map_id, mob_id, level, hp, dame, def, dodge, damage_mode, damage_cap_value, x, y, respawn_ms, is_active, sort_order
             FROM map_mobs
             WHERE map_id = ?
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$mapId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $mode = (string) ($row['damage_mode'] ?? 'normal');
            if (!isset(self::MOB_DAMAGE_MODES[$mode])) {
                $mode = 'normal';
            }
            $out[] = [
                'id'               => (int) $row['id'],
                'map_id'           => (int) $row['map_id'],
                'mob_id'           => (int) $row['mob_id'],
                'level'            => (int) $row['level'],
                'hp'               => (int) $row['hp'],
                'dame'             => $row['dame'] !== null ? (int) $row['dame'] : null,
                'def'              => (int) $row['def'],
                'dodge'            => (int) $row['dodge'],
                'damage_mode'      => $mode,
                'damage_cap_value' => $row['damage_cap_value'] !== null ? (float) $row['damage_cap_value'] : null,
                'x'                => (int) $row['x'],
                'y'                => (int) $row['y'],
                'respawn_ms'       => $row['respawn_ms'] !== null ? (int) $row['respawn_ms'] : null,
                'is_active'        => (int) $row['is_active'],
                'sort_order'       => (int) $row['sort_order'],
            ];
        }
        return $out;
    }

    /**
     * @param array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}> $entries
     */
    public static function replaceMapMobs(int $mapId, array $entries): void
    {
        Database::transaction(static function (PDO $pdo) use ($mapId, $entries): void {
            self::replaceMapMobsInternal($pdo, $mapId, $entries);
        });
        self::clearCache();
    }

    /**
     * @param array<int, array{mob_id: int, level: int, hp: int, dame: int|null, def: int, dodge: int, damage_mode: string, damage_cap_value: float|null, x: int, y: int, respawn_ms: int|null, is_active: int}> $entries
     */
    private static function replaceMapMobsInternal(PDO $pdo, int $mapId, array $entries): void
    {
        $del = $pdo->prepare('DELETE FROM map_mobs WHERE map_id = ?');
        $del->execute([$mapId]);

        $ins = $pdo->prepare(
            'INSERT INTO map_mobs (map_id, mob_id, level, hp, dame, def, dodge, damage_mode, damage_cap_value, x, y, respawn_ms, is_active, sort_order)
             VALUES (:map_id, :mob_id, :level, :hp, :dame, :def, :dodge, :damage_mode, :damage_cap_value, :x, :y, :respawn_ms, :is_active, :sort_order)'
        );
        $sort = 0;
        foreach ($entries as $entry) {
            $mode = (string) ($entry['damage_mode'] ?? 'normal');
            if (!isset(self::MOB_DAMAGE_MODES[$mode])) {
                $mode = 'normal';
            }
            $capVal = $mode === 'normal' ? null : $entry['damage_cap_value'];
            $ins->execute([
                ':map_id'           => $mapId,
                ':mob_id'           => (int) $entry['mob_id'],
                ':level'            => max(1, (int) $entry['level']),
                ':hp'               => max(1, (int) $entry['hp']),
                ':dame'             => $entry['dame'],
                ':def'              => max(0, (int) $entry['def']),
                ':dodge'            => max(0, min(80, (int) $entry['dodge'])),
                ':damage_mode'      => $mode,
                ':damage_cap_value' => $capVal,
                ':x'                => (int) $entry['x'],
                ':y'                => (int) $entry['y'],
                ':respawn_ms'       => $entry['respawn_ms'],
                ':is_active'        => ((int) $entry['is_active']) === 1 ? 1 : 0,
                ':sort_order'       => $sort++,
            ]);
        }
    }

    /**
     * @return array<int, array{id: int, map_id: int, npc_id: int, x: int, y: int, is_active: int, event_code: string|null, sort_order: int}>
     */
    public static function listMapNpcs(int $mapId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, map_id, npc_id, x, y, is_active, event_code, sort_order
             FROM map_npcs
             WHERE map_id = ?
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$mapId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $out[] = [
                'id'         => (int) $row['id'],
                'map_id'     => (int) $row['map_id'],
                'npc_id'     => (int) $row['npc_id'],
                'x'          => (int) $row['x'],
                'y'          => (int) $row['y'],
                'is_active'  => (int) $row['is_active'],
                'event_code' => $row['event_code'] !== null && (string) $row['event_code'] !== '' ? (string) $row['event_code'] : null,
                'sort_order' => (int) $row['sort_order'],
            ];
        }
        return $out;
    }

    /**
     * @param array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}> $entries
     */
    public static function replaceMapNpcs(int $mapId, array $entries): void
    {
        Database::transaction(static function (PDO $pdo) use ($mapId, $entries): void {
            self::replaceMapNpcsInternal($pdo, $mapId, $entries);
        });
        self::clearCache();
    }

    /**
     * Bật/tắt 1 vị trí NPC trong `map_npcs`.
     *
     * @return array{id: int, map_id: int, npc_id: int, is_active: int}|null
     */
    public static function toggleMapNpcActive(int $placementId): ?array
    {
        $result = null;
        Database::transaction(static function (PDO $pdo) use ($placementId, &$result): void {
            $stmt = $pdo->prepare('SELECT id, map_id, npc_id, is_active FROM map_npcs WHERE id = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$placementId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row)) {
                return;
            }
            $newState = ((int) $row['is_active']) === 1 ? 0 : 1;
            $upd = $pdo->prepare('UPDATE map_npcs SET is_active = ? WHERE id = ?');
            $upd->execute([$newState, $placementId]);
            $result = [
                'id'        => (int) $row['id'],
                'map_id'    => (int) $row['map_id'],
                'npc_id'    => (int) $row['npc_id'],
                'is_active' => $newState,
            ];
        });
        if ($result !== null) {
            self::clearCache();
        }
        return $result;
    }

    /**
     * @param array<int, array{npc_id: int, x: int, y: int, is_active: int, event_code: string|null}> $entries
     */
    private static function replaceMapNpcsInternal(PDO $pdo, int $mapId, array $entries): void
    {
        $del = $pdo->prepare('DELETE FROM map_npcs WHERE map_id = ?');
        $del->execute([$mapId]);

        $ins = $pdo->prepare(
            'INSERT INTO map_npcs (map_id, npc_id, x, y, is_active, event_code, sort_order)
             VALUES (:map_id, :npc_id, :x, :y, :is_active, :event_code, :sort_order)'
        );
        $sort = 0;
        foreach ($entries as $entry) {
            $ins->execute([
                ':map_id'     => $mapId,
                ':npc_id'     => (int) $entry['npc_id'],
                ':x'          => (int) $entry['x'],
                ':y'          => (int) $entry['y'],
                ':is_active'  => ((int) $entry['is_active']) === 1 ? 1 : 0,
                ':event_code' => $entry['event_code'] !== null && $entry['event_code'] !== '' ? (string) $entry['event_code'] : null,
                ':sort_order' => $sort++,
            ]);
        }
    }

    public static function clearCache(): void
    {
        $cache = new FileCache();
        $cache->forget('admin_map_templates');
        $cache->forget('admin_map_npcs');
        $cache->forget('admin_npc_summary');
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
