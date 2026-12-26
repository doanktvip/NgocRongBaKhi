<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

/**
 * Repository quản lý bảng `boss_template` (24 cột) và `boss_drop_template` (12 cột).
 */
class AdminBossRepository
{
    public const BOSS_GROUPS = [
        'MAIN_TASK',
        'WORLD',
        'BROLY',
        'MINI',
        'DOANH_TRAI',
        'BDKB',
        'CON_DUONG_RAN_DOC',
        'KHI_GAS',
        'MABU_12H',
        'MABU_2H',
        'DHVT',
        'VO_DAI_BHM',
        'YARDART',
        'THAP_KARIN',
        'EVENT',
        'EVENT_CHUNHAT',
        'EVENT_TRUNGTHU',
        'EVENT_HALLOWEEN',
        'EVENT_HUNGVUONG',
        'EVENT_NOEL',
        'EVENT_TET',
    ];

    public const DAMAGE_TAKEN_TYPES = [
        0 => 'Bình thường',
        1 => 'Giới hạn tối đa theo % HP',
        2 => 'Cố định theo % HP',
    ];

    public const ZONE_SPAWN_MODES = [
        0 => 'Chỉ khu 0, 1',
        1 => 'Tất cả trừ khu 0, 1',
        2 => 'Tất cả các khu',
    ];

    public const TYPE_APPEARS = [
        0 => '0 — Mặc định (DEFAULT_APPEAR)',
        1 => '1 — Xuất hiện cùng boss khác (APPEAR_WITH_ANOTHER)',
        2 => '2 — Dạng biến hình / cấp khác (ANOTHER_LEVEL)',
        3 => '3 — Được boss khác gọi ra (CALL_BY_ANOTHER)',
    ];

    public const GENDERS = [
        0 => 'Trái Đất',
        1 => 'Namec',
        2 => 'Xayda',
    ];


    /**
     * Phân trang danh sách boss để tránh tải 151+ dòng và thumbnail cùng lúc.
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginate(int $page, int $perPage = 20, string $keyword = '', string $group = 'all', string $status = 'all'): array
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
            if (preg_match('/^-?\d+$/', $keyword)) {
                $conditions[] = "(b.id = ? OR b.code LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
                $params[] = $like;
            } else {
                $conditions[] = "(b.code LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
                $params[] = $like;
                $params[] = $like;
            }
        }

        if ($group !== 'all' && $group !== '') {
            $conditions[] = 'b.boss_group = ?';
            $params[] = strtoupper($group);
        }

        if ($status === 'active') {
            $conditions[] = 'b.is_active = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'b.is_active = 0';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM boss_template b {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT b.id, b.code, b.name, b.gender, b.outfit_json, b.damage, b.hp, b.damage_taken_type, b.damage_cap_pct, b.defense, b.dodge_rate, b.damage_reduction_pct, b.map_join_json, b.zone_spawn_mode, b.skill_temp_json, b.text_start_json, b.text_mid_json, b.text_end_json, b.seconds_rest, b.max_alive, b.type_appear, b.appear_together_json, b.boss_group, b.is_active,
                       (SELECT COUNT(*) FROM boss_drop_template d WHERE d.boss_id = b.id) AS drop_count
                FROM boss_template b
                {$where}
                ORDER BY b.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function list(string $keyword = '', string $group = 'all', string $status = 'all'): array
    {
        $pdo = Database::getInstance();
        $conditions = [];
        $params = [];

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $like = '%' . $escaped . '%';
            if (preg_match('/^-?\d+$/', $keyword)) {
                $conditions[] = "(b.id = ? OR b.code LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
                $params[] = $like;
            } else {
                $conditions[] = "(b.code LIKE ? ESCAPE '!' OR b.name LIKE ? ESCAPE '!')";
                $params[] = $like;
                $params[] = $like;
            }
        }

        if ($group !== 'all' && $group !== '') {
            $conditions[] = 'b.boss_group = ?';
            $params[] = strtoupper($group);
        }

        if ($status === 'active') {
            $conditions[] = 'b.is_active = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'b.is_active = 0';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sql = "SELECT b.id, b.code, b.name, b.gender, b.outfit_json, b.damage, b.hp, b.damage_taken_type, b.damage_cap_pct, b.defense, b.dodge_rate, b.damage_reduction_pct, b.map_join_json, b.zone_spawn_mode, b.skill_temp_json, b.text_start_json, b.text_mid_json, b.text_end_json, b.seconds_rest, b.max_alive, b.type_appear, b.appear_together_json, b.boss_group, b.is_active,
                       (SELECT COUNT(*) FROM boss_drop_template d WHERE d.boss_id = b.id) AS drop_count
                FROM boss_template b
                {$where}
                ORDER BY b.id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, code, name, gender, outfit_json, damage, hp, damage_taken_type, damage_cap_pct, defense, dodge_rate, damage_reduction_pct, map_join_json, zone_spawn_mode, skill_temp_json, text_start_json, text_mid_json, text_end_json, seconds_rest, max_alive, type_appear, appear_together_json, boss_group, is_active FROM boss_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function exists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM boss_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function codeExists(string $code, ?int $excludeId = null): bool
    {
        $pdo = Database::getInstance();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM boss_template WHERE code = ? AND id <> ? LIMIT 1');
            $stmt->execute([$code, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM boss_template WHERE code = ? LIMIT 1');
            $stmt->execute([$code]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * Gợi ý ID âm tuần tự tiếp theo (vd: đang tới -151 -> trả -152).
     */
    public static function nextId(): int
    {
        $pdo = Database::getInstance();
        $min = $pdo->query('SELECT MIN(id) FROM boss_template')->fetchColumn();
        if ($min === false || $min === null || (int) $min >= 0) {
            return -1;
        }
        return (int) $min - 1;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $sql = 'INSERT INTO boss_template (
                    id, code, name, gender, outfit_json, damage, hp,
                    damage_taken_type, damage_cap_pct, defense, dodge_rate, damage_reduction_pct,
                    map_join_json, zone_spawn_mode, skill_temp_json,
                    text_start_json, text_mid_json, text_end_json,
                    seconds_rest, max_alive, type_appear, appear_together_json,
                    boss_group, is_active
                ) VALUES (
                    :id, :code, :name, :gender, :outfit_json, :damage, :hp,
                    :damage_taken_type, :damage_cap_pct, :defense, :dodge_rate, :damage_reduction_pct,
                    :map_join_json, :zone_spawn_mode, :skill_temp_json,
                    :text_start_json, :text_mid_json, :text_end_json,
                    :seconds_rest, :max_alive, :type_appear, :appear_together_json,
                    :boss_group, :is_active
                )';
        $stmt = $pdo->prepare($sql);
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
        $sql = 'UPDATE boss_template SET
                    code = :code,
                    name = :name,
                    gender = :gender,
                    outfit_json = :outfit_json,
                    damage = :damage,
                    hp = :hp,
                    damage_taken_type = :damage_taken_type,
                    damage_cap_pct = :damage_cap_pct,
                    defense = :defense,
                    dodge_rate = :dodge_rate,
                    damage_reduction_pct = :damage_reduction_pct,
                    map_join_json = :map_join_json,
                    zone_spawn_mode = :zone_spawn_mode,
                    skill_temp_json = :skill_temp_json,
                    text_start_json = :text_start_json,
                    text_mid_json = :text_mid_json,
                    text_end_json = :text_end_json,
                    seconds_rest = :seconds_rest,
                    max_alive = :max_alive,
                    type_appear = :type_appear,
                    appear_together_json = :appear_together_json,
                    boss_group = :boss_group,
                    is_active = :is_active
                WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        self::clearCache();
    }

    public static function toggleActive(int $id): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM boss_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE boss_template SET is_active = ? WHERE id = ?');
        $upd->execute([$next, $id]);
        self::clearCache();
        return $next;
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM boss_template WHERE id = ?');
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount() > 0;
        if ($deleted) {
            self::clearCache();
        }
        return $deleted;
    }

    public static function clearCache(): void
    {
        (new FileCache())->forget('admin_boss_summary');
    }

    /**
     * Danh sách gọn để chọn appear_together trên form.
     * @return array<int, array{id: int, code: string, name: string, boss_group: string}>
     */
    public static function listOptionsSummary(): array
    {
        return (new FileCache())->remember('admin_boss_summary', 1800, static function (): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, code, name, boss_group FROM boss_template ORDER BY id DESC');
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        });
    }

    // ==================== BOSS DROP TEMPLATE ====================

    /** @return array<int, array<string, mixed>> */
    public static function listDrops(int $bossId): array
    {
        return AdminBossDropRepository::listDrops($bossId);
    }

    /** @return array<string, mixed>|null */
    public static function findDropById(int $dropId): ?array
    {
        return AdminBossDropRepository::findDropById($dropId);
    }

    /** @param array<string, mixed> $data */
    public static function createDrop(array $data): int
    {
        return AdminBossDropRepository::createDrop($data);
    }

    /** @param array<string, mixed> $data */
    public static function updateDrop(int $dropId, array $data): void
    {
        AdminBossDropRepository::updateDrop($dropId, $data);
    }

    public static function toggleDropActive(int $dropId): ?int
    {
        return AdminBossDropRepository::toggleDropActive($dropId);
    }

    public static function deleteDrop(int $dropId): bool
    {
        return AdminBossDropRepository::deleteDrop($dropId);
    }

    /** @return array<int, array<string, mixed>> */
    public static function listRelatedQuestDrops(int $bossId): array
    {
        return AdminBossDropRepository::listRelatedQuestDrops($bossId);
    }

    public static function addThanLinhSet(int $bossId, float $totalPct = 2.0, string $groupCode = 'THAN_LINH', int $ownerOnly = 1): int
    {
        return AdminBossDropRepository::addThanLinhSet($bossId, $totalPct, $groupCode, $ownerOnly);
    }
    /** @return array<int, array<string, mixed>> */
    public static function searchItems(string $q): array
    {
        $pdo = Database::getInstance();
        $q = trim($q);
        if ($q === '') {
            $stmt = $pdo->query('SELECT id, NAME AS name, icon_id, TYPE AS type FROM item_template ORDER BY id ASC LIMIT 25');
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
        $like = '%' . $escaped . '%';
        if (ctype_digit($q)) {
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id, TYPE AS type FROM item_template WHERE id = ? OR NAME LIKE ? ESCAPE '!' ORDER BY (id = ?) DESC, id ASC LIMIT 25");
            $stmt->execute([(int) $q, $like, (int) $q]);
        } else {
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id, TYPE AS type FROM item_template WHERE NAME LIKE ? ESCAPE '!' ORDER BY id ASC LIMIT 25");
            $stmt->execute([$like]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function listMapTemplates(): array
    {
        try {
            return (new FileCache())->remember('admin_map_templates', 3600, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, NAME AS name FROM map_template ORDER BY id ASC');
                return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function listOptionTemplates(): array
    {
        try {
            return AdminItemRepository::getAllOptionTemplates();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Danh sách tên kỹ năng từ `skill_template`, kèm 3 skill riêng của boss (27..29) nếu DB chưa có.
     * @return array<int, array{id: int, name: string}>
     */
    public static function listSkillTemplates(): array
    {
        $map = [];
        try {
            $rows = (new FileCache())->remember('admin_skill_templates', 3600, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT DISTINCT id, name FROM skill_template ORDER BY id ASC');
                return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            });
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                if (!isset($map[$id])) {
                    $map[$id] = (string) $row['name'];
                }
            }
        } catch (\Throwable) {
        }
        $bossOnly = [
            27 => 'Nuốt chửng (Boss)',
            28 => 'Đá độn thổ (Boss)',
            29 => 'Death Beam (Boss)',
        ];
        foreach ($bossOnly as $id => $label) {
            if (!isset($map[$id])) {
                $map[$id] = $label;
            }
        }
        ksort($map);
        $out = [];
        foreach ($map as $id => $name) {
            $out[] = ['id' => $id, 'name' => $name];
        }
        return $out;
    }
    /**
     * Lấy boss liền trước / liền sau theo thứ tự danh sách (`id DESC`: -1 -> -2 -> ... -> -151)
     * để hỗ trợ 2 nút tiến/lùi ngay trên trang sửa boss.
     *
     * @return array{prev: array{id: int, name: string}|null, next: array{id: int, name: string}|null}
     */
    public static function getAdjacentBosses(int $bossId): array
    {
        $pdo = Database::getInstance();

        $prevStmt = $pdo->prepare('SELECT id, name FROM boss_template WHERE id > ? ORDER BY id ASC LIMIT 1');
        $prevStmt->execute([$bossId]);
        $prev = $prevStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $nextStmt = $pdo->prepare('SELECT id, name FROM boss_template WHERE id < ? ORDER BY id DESC LIMIT 1');
        $nextStmt->execute([$bossId]);
        $next = $nextStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return [
            'prev' => $prev ? ['id' => (int) $prev['id'], 'name' => (string) $prev['name']] : null,
            'next' => $next ? ['id' => (int) $next['id'], 'name' => (string) $next['name']] : null,
        ];
    }
}
