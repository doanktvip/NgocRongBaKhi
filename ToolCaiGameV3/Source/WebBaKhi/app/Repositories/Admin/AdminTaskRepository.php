<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminTaskRepository
{
    public const REWARD_TYPES = ['POWER', 'POTENTIAL', 'GOLD', 'GEM', 'RUBY'];

    public const OBJECTIVE_TYPES = [
        'MOVE_POINT',
        'ENTER_MAP',
        'TALK_NPC',
        'OPEN_BOX',
        'HARVEST_BEAN',
        'KILL_MOB',
        'COLLECT_ITEM',
        'USE_POTENTIAL',
        'REACH_POWER',
        'KILL_BOSS',
        'ADD_FRIEND',
        'KILL_PLAYER',
        'JOIN_CLAN',
        'WIN_TOURNAMENT',
        'CLEAR_DUNGEON',
        'REACH_DAMAGE',
        'USE_ITEM',
        'WAIT_UPDATE',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listMainWithSubs(string $keyword = '', string $status = 'all'): array
    {
        $pdo = Database::getInstance();
        $keyword = trim($keyword);
        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $like = '%' . $escaped . '%';
            if (ctype_digit($keyword)) {
                $conditions[] = "(id = ? OR code LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!')";
                $params[] = (int) $keyword;
                $params[] = $like;
                $params[] = $like;
            } else {
                $conditions[] = "(code LIKE ? ESCAPE '!' OR name LIKE ? ESCAPE '!')";
                $params[] = $like;
                $params[] = $like;
            }
        }

        if ($status === 'active') {
            $conditions[] = 'is_active = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'is_active = 0';
        }

        $sql = 'SELECT id, code, name, detail, is_active, created_at, updated_at
                FROM task_main_template';
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $mains = $stmt->fetchAll() ?: [];

        if (empty($mains)) {
            return [];
        }

        $subStmt = $pdo->query(
            'SELECT id, task_main_id, step, name, notify, objective_type, max_count, by_planet
             FROM task_sub_template
             ORDER BY task_main_id ASC, step ASC, id ASC'
        );
        $subsByMain = [];
        foreach (($subStmt ? ($subStmt->fetchAll() ?: []) : []) as $sub) {
            $subsByMain[(int) $sub['task_main_id']][] = $sub;
        }

        $rewardStmt = $pdo->query(
            "SELECT id, task_main_id, reward_type, amount
             FROM task_reward
             ORDER BY task_main_id ASC, FIELD(reward_type, 'POWER', 'POTENTIAL', 'GOLD', 'GEM', 'RUBY') ASC, id ASC"
        );
        $rewardsByMain = [];
        foreach (($rewardStmt ? ($rewardStmt->fetchAll() ?: []) : []) as $rew) {
            $mid = (int) $rew['task_main_id'];
            $type = (string) $rew['reward_type'];
            $rewardsByMain[$mid][$type] = (int) $rew['amount'];
        }

        foreach ($mains as &$main) {
            $mid = (int) $main['id'];
            $main['subs'] = $subsByMain[$mid] ?? [];
            $rewards = [];
            foreach (self::REWARD_TYPES as $rType) {
                $rewards[$rType] = (int) ($rewardsByMain[$mid][$rType] ?? 0);
            }
            $main['rewards'] = $rewards;
        }
        unset($main);

        return $mains;
    }

    public static function mainExists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM task_main_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function codeExists(string $code, ?int $excludeId = null): bool
    {
        $pdo = Database::getInstance();
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT 1 FROM task_main_template WHERE code = ? AND id <> ? LIMIT 1');
            $stmt->execute([$code, $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM task_main_template WHERE code = ? LIMIT 1');
            $stmt->execute([$code]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public static function nextMainId(): int
    {
        $pdo = Database::getInstance();
        return (int) $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM task_main_template')->fetchColumn();
    }

    /**
     * @param array<string, int> $rewards
     */
    public static function createMain(
        int $id,
        string $code,
        string $name,
        string $detail,
        int $isActive,
        array $rewards
    ): void {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO task_main_template (id, code, name, detail, is_active)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bindValue(1, $id, PDO::PARAM_INT);
            $stmt->bindValue(2, $code, PDO::PARAM_STR);
            $stmt->bindValue(3, $name, PDO::PARAM_STR);
            $stmt->bindValue(4, $detail, PDO::PARAM_STR);
            $stmt->bindValue(5, $isActive ? 1 : 0, PDO::PARAM_INT);
            $stmt->execute();

            self::syncRewardsInternal($pdo, $id, $rewards);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::clearRankingCache();
    }

    /**
     * @param array<string, int> $rewards
     */
    public static function updateMain(
        int $id,
        string $code,
        string $name,
        string $detail,
        int $isActive,
        array $rewards
    ): bool {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE task_main_template
                 SET code = ?, name = ?, detail = ?, is_active = ?
                 WHERE id = ?'
            );
            $stmt->bindValue(1, $code, PDO::PARAM_STR);
            $stmt->bindValue(2, $name, PDO::PARAM_STR);
            $stmt->bindValue(3, $detail, PDO::PARAM_STR);
            $stmt->bindValue(4, $isActive ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(5, $id, PDO::PARAM_INT);
            $stmt->execute();

            self::syncRewardsInternal($pdo, $id, $rewards);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::clearRankingCache();
        return self::mainExists($id);
    }

    public static function deleteMain(int $id): bool
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            // FK ON DELETE CASCADE cũng tự xóa sub & reward, vẫn xóa tường minh để an toàn mọi cấu hình
            $pdo->prepare('DELETE FROM task_sub_template WHERE task_main_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM task_reward WHERE task_main_id = ?')->execute([$id]);
            $del = $pdo->prepare('DELETE FROM task_main_template WHERE id = ?');
            $del->execute([$id]);
            $deleted = $del->rowCount() > 0;
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        if ($deleted) {
            self::clearRankingCache();
        }
        return $deleted;
    }

    /**
     * @param array<string, int> $rewards
     */
    private static function syncRewardsInternal(PDO $pdo, int $mainId, array $rewards): void
    {
        $pdo->prepare('DELETE FROM task_reward WHERE task_main_id = ?')->execute([$mainId]);
        $ins = $pdo->prepare(
            'INSERT INTO task_reward (task_main_id, reward_type, amount) VALUES (?, ?, ?)'
        );
        foreach (self::REWARD_TYPES as $type) {
            $amount = max(0, (int) ($rewards[$type] ?? 0));
            $ins->execute([$mainId, $type, $amount]);
        }
    }

    /** @return array<string, mixed>|null */
    public static function findSubById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, task_main_id, step, name, notify, objective_type, max_count, by_planet FROM task_sub_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function subStepExists(int $mainId, int $step, ?int $excludeSubId = null): bool
    {
        $pdo = Database::getInstance();
        if ($excludeSubId !== null) {
            $stmt = $pdo->prepare(
                'SELECT 1 FROM task_sub_template WHERE task_main_id = ? AND step = ? AND id <> ? LIMIT 1'
            );
            $stmt->execute([$mainId, $step, $excludeSubId]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT 1 FROM task_sub_template WHERE task_main_id = ? AND step = ? LIMIT 1'
            );
            $stmt->execute([$mainId, $step]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public static function nextSubStep(int $mainId): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT COALESCE(MAX(step), -1) + 1 FROM task_sub_template WHERE task_main_id = ?');
        $stmt->execute([$mainId]);
        return (int) $stmt->fetchColumn();
    }

    public static function createSub(
        int $mainId,
        int $step,
        string $name,
        string $notify,
        string $objectiveType,
        int $maxCount,
        ?string $byPlanet
    ): int {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO task_sub_template (task_main_id, step, name, notify, objective_type, max_count, by_planet)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bindValue(1, $mainId, PDO::PARAM_INT);
        $stmt->bindValue(2, $step, PDO::PARAM_INT);
        $stmt->bindValue(3, $name, PDO::PARAM_STR);
        $stmt->bindValue(4, $notify, PDO::PARAM_STR);
        $stmt->bindValue(5, $objectiveType, PDO::PARAM_STR);
        $stmt->bindValue(6, $maxCount, PDO::PARAM_INT);
        if ($byPlanet === null) {
            $stmt->bindValue(7, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(7, $byPlanet, PDO::PARAM_STR);
        }
        $stmt->execute();
        $newId = (int) $pdo->lastInsertId();
        self::clearRankingCache();
        return $newId;
    }

    public static function updateSub(
        int $subId,
        int $step,
        string $name,
        string $notify,
        string $objectiveType,
        int $maxCount,
        ?string $byPlanet
    ): bool {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE task_sub_template
             SET step = ?, name = ?, notify = ?, objective_type = ?, max_count = ?, by_planet = ?
             WHERE id = ?'
        );
        $stmt->bindValue(1, $step, PDO::PARAM_INT);
        $stmt->bindValue(2, $name, PDO::PARAM_STR);
        $stmt->bindValue(3, $notify, PDO::PARAM_STR);
        $stmt->bindValue(4, $objectiveType, PDO::PARAM_STR);
        $stmt->bindValue(5, $maxCount, PDO::PARAM_INT);
        if ($byPlanet === null) {
            $stmt->bindValue(6, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(6, $byPlanet, PDO::PARAM_STR);
        }
        $stmt->bindValue(7, $subId, PDO::PARAM_INT);
        $stmt->execute();
        self::clearRankingCache();
        return self::findSubById($subId) !== null;
    }

    public static function deleteSub(int $subId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM task_sub_template WHERE id = ?');
        $stmt->execute([$subId]);
        $deleted = $stmt->rowCount() > 0;
        if ($deleted) {
            self::clearRankingCache();
        }
        return $deleted;
    }

    public static function moveSub(int $subId, string $direction): bool
    {
        $current = self::findSubById($subId);
        if (!$current) {
            return false;
        }
        $mainId = (int) $current['task_main_id'];
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, step FROM task_sub_template WHERE task_main_id = ? ORDER BY step ASC, id ASC'
        );
        $stmt->execute([$mainId]);
        $rows = $stmt->fetchAll() ?: [];

        $pos = null;
        foreach ($rows as $idx => $r) {
            if ((int) $r['id'] === $subId) {
                $pos = $idx;
                break;
            }
        }
        if ($pos === null) {
            return false;
        }

        $swapPos = $direction === 'up' ? ($pos - 1) : ($pos + 1);
        if (!isset($rows[$swapPos])) {
            return false;
        }

        $tmp = $rows[$pos];
        $rows[$pos] = $rows[$swapPos];
        $rows[$swapPos] = $tmp;

        $pdo->beginTransaction();
        try {
            // Đẩy tạm lên dải step lớn (SMALLINT UNSIGNED <= 65535) để tránh đụng UNIQUE KEY (task_main_id, step)
            $upd = $pdo->prepare('UPDATE task_sub_template SET step = ? WHERE id = ?');
            foreach ($rows as $newStep => $r) {
                $upd->execute([60000 + $newStep, (int) $r['id']]);
            }
            foreach ($rows as $newStep => $r) {
                $upd->execute([$newStep, (int) $r['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        self::clearRankingCache();
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function getPlanetTermsGrouped(): array
    {
        $grouped = [];
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT planet, token, value FROM planet_terms ORDER BY token ASC, planet ASC');
            foreach (($stmt ? ($stmt->fetchAll() ?: []) : []) as $row) {
                $token = (string) $row['token'];
                $planet = (int) $row['planet'];
                $grouped[$token][$planet] = (string) $row['value'];
            }
        } catch (\Throwable $e) {
            // Bỏ qua nếu chưa có bảng planet_terms
        }
        return $grouped;
    }

    public static function clearRankingCache(): void
    {
        $cache = new FileCache();
        $cache->forget('ranking:task_main_map');
        $cache->forget('ranking:task_sub_map');
        $cache->forget('ranking:task_order_map');
    }
}
