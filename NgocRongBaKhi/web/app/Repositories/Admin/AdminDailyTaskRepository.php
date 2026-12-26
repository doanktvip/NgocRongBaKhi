<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use InvalidArgumentException;
use PDO;

class AdminDailyTaskRepository
{
    /** @var array<string, string> */
    public const OBJECTIVE_TYPES = [
        'PICK_GOLD'   => 'Nhặt vàng',
        'KILL_MOB'    => 'Tiêu diệt quái',
        'KILL_BOSS'   => 'Tiêu diệt Boss',
        'KILL_PLAYER' => 'Tiêu diệt người chơi',
        'DONATE_PEA'  => 'Cho đậu thần bang',
    ];

    /** @var array<string, string> */
    public const TASK_KINDS = [
        'SIDE' => 'Bò Mộng hằng ngày',
        'CLAN' => 'Bang hội hằng ngày',
    ];

    /** @var array<int, string> */
    public const DIFFICULTY_LEVELS = [
        1 => 'Dễ',
        2 => 'Vừa',
        3 => 'Khó',
        4 => 'Siêu khó',
        5 => 'Địa ngục',
    ];

    /** @var array<string, string> */
    public const REWARD_TYPES = [
        'GOLD'         => 'Vàng',
        'GEM'          => 'Ngọc xanh',
        'RUBY'         => 'Hồng ngọc',
        'CAPSULE_BANG' => 'Capsule Bang',
        'CLAN_POINT'   => 'Điểm Clan (Power Point)',
        'ITEM'         => 'Vật phẩm',
    ];

    private static function resolveTemplateTable(string $kind): string
    {
        return match (strtolower(trim($kind))) {
            'side' => 'side_task_template',
            'clan' => 'clan_task_template',
            default => throw new InvalidArgumentException("Loại nhiệm vụ không hợp lệ: {$kind}"),
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listTemplates(string $kind): array
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $sql = "SELECT id, objective_type, name,
                       max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5,
                       is_active
                FROM {$table}
                ORDER BY id ASC";
        $stmt = $pdo->query($sql);
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findTemplateById(string $kind, int $id): ?array
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "SELECT id, objective_type, name,
                    max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5,
                    is_active
             FROM {$table}
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function nextTemplateId(string $kind): int
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $max = $pdo->query("SELECT COALESCE(MAX(id), -1) + 1 FROM {$table}")->fetchColumn();
        return max(0, (int) $max);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function createTemplate(string $kind, array $data): int
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $id = self::nextTemplateId($kind);
        $stmt = $pdo->prepare(
            "INSERT INTO {$table} (
                id, objective_type, name,
                max_count_lv1, max_count_lv2, max_count_lv3, max_count_lv4, max_count_lv5,
                is_active
            ) VALUES (
                :id, :objective_type, :name,
                :max_count_lv1, :max_count_lv2, :max_count_lv3, :max_count_lv4, :max_count_lv5,
                :is_active
            )"
        );
        $stmt->execute([
            'id'             => $id,
            'objective_type' => (string) $data['objective_type'],
            'name'           => (string) $data['name'],
            'max_count_lv1'  => (string) $data['max_count_lv1'],
            'max_count_lv2'  => (string) $data['max_count_lv2'],
            'max_count_lv3'  => (string) $data['max_count_lv3'],
            'max_count_lv4'  => (string) $data['max_count_lv4'],
            'max_count_lv5'  => (string) $data['max_count_lv5'],
            'is_active'      => (int) $data['is_active'],
        ]);
        return $id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function updateTemplate(string $kind, int $id, array $data): bool
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "UPDATE {$table}
             SET objective_type = :objective_type,
                 name = :name,
                 max_count_lv1 = :max_count_lv1,
                 max_count_lv2 = :max_count_lv2,
                 max_count_lv3 = :max_count_lv3,
                 max_count_lv4 = :max_count_lv4,
                 max_count_lv5 = :max_count_lv5,
                 is_active = :is_active
             WHERE id = :id"
        );
        return $stmt->execute([
            'id'             => $id,
            'objective_type' => (string) $data['objective_type'],
            'name'           => (string) $data['name'],
            'max_count_lv1'  => (string) $data['max_count_lv1'],
            'max_count_lv2'  => (string) $data['max_count_lv2'],
            'max_count_lv3'  => (string) $data['max_count_lv3'],
            'max_count_lv4'  => (string) $data['max_count_lv4'],
            'max_count_lv5'  => (string) $data['max_count_lv5'],
            'is_active'      => (int) $data['is_active'],
        ]);
    }

    public static function toggleTemplateActive(string $kind, int $id): ?int
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT is_active FROM {$table} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $upd = $pdo->prepare("UPDATE {$table} SET is_active = ? WHERE id = ?");
        $upd->execute([$next, $id]);
        return $next;
    }

    public static function deleteTemplate(string $kind, int $id): bool
    {
        $table = self::resolveTemplateTable($kind);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listRewards(?string $taskKind = null, ?int $difficultyLevel = null): array
    {
        $pdo = Database::getInstance();
        $where = [];
        $params = [];

        if ($taskKind !== null && isset(self::TASK_KINDS[$taskKind])) {
            $where[] = 'r.task_kind = ?';
            $params[] = $taskKind;
        }
        if ($difficultyLevel !== null && isset(self::DIFFICULTY_LEVELS[$difficultyLevel])) {
            $where[] = 'r.difficulty_level = ?';
            $params[] = $difficultyLevel;
        }

        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "SELECT r.id, r.task_kind, r.difficulty_level, r.reward_type, r.item_id,
                       r.min_amount, r.max_amount, r.rate,
                       i.NAME AS item_name, i.icon_id AS item_icon_id
                FROM daily_task_reward r
                LEFT JOIN item_template i ON i.id = r.item_id
                {$whereSql}
                ORDER BY FIELD(r.task_kind, 'SIDE', 'CLAN'), r.difficulty_level ASC, r.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findRewardById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, task_kind, difficulty_level, reward_type, item_id, min_amount, max_amount, rate
             FROM daily_task_reward
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function createReward(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO daily_task_reward (
                task_kind, difficulty_level, reward_type, item_id, min_amount, max_amount, rate
            ) VALUES (
                :task_kind, :difficulty_level, :reward_type, :item_id, :min_amount, :max_amount, :rate
            )'
        );
        $stmt->execute([
            'task_kind'        => (string) $data['task_kind'],
            'difficulty_level' => (int) $data['difficulty_level'],
            'reward_type'      => (string) $data['reward_type'],
            'item_id'          => $data['item_id'] === null ? null : (int) $data['item_id'],
            'min_amount'       => (int) $data['min_amount'],
            'max_amount'       => (int) $data['max_amount'],
            'rate'             => (string) $data['rate'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function updateReward(int $id, array $data): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE daily_task_reward
             SET task_kind = :task_kind,
                 difficulty_level = :difficulty_level,
                 reward_type = :reward_type,
                 item_id = :item_id,
                 min_amount = :min_amount,
                 max_amount = :max_amount,
                 rate = :rate
             WHERE id = :id'
        );
        return $stmt->execute([
            'id'               => $id,
            'task_kind'        => (string) $data['task_kind'],
            'difficulty_level' => (int) $data['difficulty_level'],
            'reward_type'      => (string) $data['reward_type'],
            'item_id'          => $data['item_id'] === null ? null : (int) $data['item_id'],
            'min_amount'       => (int) $data['min_amount'],
            'max_amount'       => (int) $data['max_amount'],
            'rate'             => (string) $data['rate'],
        ]);
    }

    public static function deleteReward(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM daily_task_reward WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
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
     * @return array<int, array<string, mixed>>
     */
    public static function searchItems(string $q): array
    {
        return AdminBossRepository::searchItems($q);
    }
}
