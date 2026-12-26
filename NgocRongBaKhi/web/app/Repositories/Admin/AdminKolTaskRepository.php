<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminKolTaskRepository
{
    public const NORMAL_TICKET_ITEM_ID = 1835;
    public const VIP_TICKET_ITEM_ID = 1825;
    public const KOL_BADGE_TASK_ID = 9;
    public const KOL_BADGE_ITEM_ID = 1297;

    /** @var array<string, string> */
    public const OBJECTIVE_TYPES = [
        'COMPLETE_TASK' => 'Hoàn thành nhiệm vụ',
        'KILL_MOB'      => 'Hạ quái',
        'CLEAR_DUNGEON' => 'Hoàn thành phó bản',
        'KILL_BOSS'     => 'Hạ Boss',
        'PVP_WIN'       => 'Thắng PvP / ĐHVT',
    ];

    /** @var array<string, string> */
    public const REWARD_TOKENS = [
        'MONTHLY_BOX_NORMAL' => 'Hộp quà tháng (Thường)',
        'MONTHLY_BOX_VIP'    => 'Hộp quà tháng (VIP)',
    ];

    /** @var array<int, array{normal: int, vip: int}> */
    public const MONTHLY_BOXES = [
        1  => ['normal' => 202,  'vip' => 203],
        2  => ['normal' => 204,  'vip' => 205],
        3  => ['normal' => 206,  'vip' => 207],
        4  => ['normal' => 208,  'vip' => 225],
        5  => ['normal' => 430,  'vip' => 431],
        6  => ['normal' => 580,  'vip' => 581],
        7  => ['normal' => 1723, 'vip' => 1755],
        8  => ['normal' => 1605, 'vip' => 1606],
        9  => ['normal' => 1695, 'vip' => 1696],
        10 => ['normal' => 196,  'vip' => 197],
        11 => ['normal' => 198,  'vip' => 199],
        12 => ['normal' => 200,  'vip' => 201],
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listAll(): array
    {
        $pdo = Database::getInstance();
        $sql = 'SELECT id, sort_order, info, objective_type, params_json, max_count,
                       normal_rewards_json, vip_rewards_json, is_active
                FROM task_kol_template
                ORDER BY sort_order ASC, id ASC';
        $stmt = $pdo->query($sql);
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, sort_order, info, objective_type, params_json, max_count,
                    normal_rewards_json, vip_rewards_json, is_active
             FROM task_kol_template
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function nextId(): int
    {
        $pdo = Database::getInstance();
        $max = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM task_kol_template')->fetchColumn();
        return max(1, (int) $max);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $id = isset($data['id']) && (int) $data['id'] > 0 ? (int) $data['id'] : self::nextId();
        $stmt = $pdo->prepare(
            'INSERT INTO task_kol_template (
                id, sort_order, info, objective_type, params_json, max_count,
                normal_rewards_json, vip_rewards_json, is_active
            ) VALUES (
                :id, :sort_order, :info, :objective_type, :params_json, :max_count,
                :normal_rewards_json, :vip_rewards_json, :is_active
            )'
        );
        $stmt->execute([
            'id'                  => $id,
            'sort_order'          => (int) $data['sort_order'],
            'info'                => (string) $data['info'],
            'objective_type'      => (string) $data['objective_type'],
            'params_json'         => $data['params_json'],
            'max_count'           => (int) $data['max_count'],
            'normal_rewards_json' => (string) $data['normal_rewards_json'],
            'vip_rewards_json'    => (string) $data['vip_rewards_json'],
            'is_active'           => (int) $data['is_active'],
        ]);
        return $id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE task_kol_template
             SET sort_order = :sort_order,
                 info = :info,
                 objective_type = :objective_type,
                 params_json = :params_json,
                 max_count = :max_count,
                 normal_rewards_json = :normal_rewards_json,
                 vip_rewards_json = :vip_rewards_json,
                 is_active = :is_active
             WHERE id = :id'
        );
        return $stmt->execute([
            'id'                  => $id,
            'sort_order'          => (int) $data['sort_order'],
            'info'                => (string) $data['info'],
            'objective_type'      => (string) $data['objective_type'],
            'params_json'         => $data['params_json'],
            'max_count'           => (int) $data['max_count'],
            'normal_rewards_json' => (string) $data['normal_rewards_json'],
            'vip_rewards_json'    => (string) $data['vip_rewards_json'],
            'is_active'           => (int) $data['is_active'],
        ]);
    }

    public static function toggleActive(int $id): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM task_kol_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE task_kol_template SET is_active = ? WHERE id = ?');
        $upd->execute([$next, $id]);
        return $next;
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM task_kol_template WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{id: int, name: string, maxCount: int, id_item: int}|null
     */
    public static function getKolBadgeTask(): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, name, maxCount, id_item
             FROM task_badges_template
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([self::KOL_BADGE_TASK_ID]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return [
            'id'       => (int) $row['id'],
            'name'     => (string) $row['name'],
            'maxCount' => (int) $row['maxCount'],
            'id_item'  => (int) $row['id_item'],
        ];
    }

    public static function updateKolBadgeTask(string $name, int $maxCount): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE task_badges_template
             SET name = ?, maxCount = ?
             WHERE id = ? AND id_item = ?'
        );
        return $stmt->execute([$name, $maxCount, self::KOL_BADGE_TASK_ID, self::KOL_BADGE_ITEM_ID]);
    }

    public static function itemExists(int $itemId): bool
    {
        if ($itemId <= 0) {
            return false;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM item_template WHERE id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Nạp hàng loạt tên & icon_id từ item_template cho danh sách ID vật phẩm.
     *
     * @param array<int, int> $ids
     * @return array<int, array{id: int, name: string, icon_id: int}>
     */
    public static function listItemsByIds(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v >= 0)));
        if ($clean === []) {
            return [];
        }
        $pdo = Database::getInstance();
        $ph = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id IN ({$ph})");
        $stmt->execute($clean);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $iid = (int) $row['id'];
            $map[$iid] = [
                'id'      => $iid,
                'name'    => (string) $row['name'],
                'icon_id' => (int) $row['icon_id'],
            ];
        }
        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function searchItems(string $q): array
    {
        return AdminBossRepository::searchItems($q);
    }
}
