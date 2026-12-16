<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class AdminTaskRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listMainWithSubs(string $keyword = '', string $sort = 'flow'): array
    {
        $pdo = Database::getInstance();
        $keyword = trim($keyword);

        if ($keyword === '') {
            $stmt = $pdo->query('SELECT id, name, detail, next_task_id FROM task_main_template ORDER BY id ASC');
            $mains = $stmt ? ($stmt->fetchAll() ?: []) : [];
        } else {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $like = '%' . $escaped . '%';
            if (ctype_digit($keyword)) {
                $stmt = $pdo->prepare(
                    "SELECT id, name, detail, next_task_id
                     FROM task_main_template
                     WHERE id = ? OR name LIKE ? ESCAPE '!'
                     ORDER BY id ASC"
                );
                $stmt->execute([(int) $keyword, $like]);
            } else {
                $stmt = $pdo->prepare(
                    "SELECT id, name, detail, next_task_id
                     FROM task_main_template
                     WHERE name LIKE ? ESCAPE '!'
                     ORDER BY id ASC"
                );
                $stmt->execute([$like]);
            }
            $mains = $stmt->fetchAll() ?: [];
        }

        if (empty($mains)) {
            return [];
        }

        $subStmt = $pdo->query(
            'SELECT id, task_main_id, step, name, max_count, notify, npc_id, map
             FROM task_sub_template
             ORDER BY task_main_id ASC, step ASC, id ASC'
        );
        $subsByMain = [];
        foreach (($subStmt ? ($subStmt->fetchAll() ?: []) : []) as $sub) {
            $subsByMain[(int) $sub['task_main_id']][] = $sub;
        }

        foreach ($mains as &$main) {
            $mid = (int) $main['id'];
            $main['subs'] = $subsByMain[$mid] ?? [];
        }
        unset($main);

        if ($sort === 'flow') {
            $orderMap = self::getTaskFlowOrder();
            usort($mains, static function (array $a, array $b) use ($orderMap): int {
                $aId = (int) $a['id'];
                $bId = (int) $b['id'];
                $aRank = $orderMap[$aId] ?? PHP_INT_MAX;
                $bRank = $orderMap[$bId] ?? PHP_INT_MAX;
                if ($aRank !== $bRank) {
                    return $aRank <=> $bRank;
                }
                return $aId <=> $bId;
            });
        }

        return $mains;
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public static function getAllMainSummaries(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, name FROM task_main_template ORDER BY id ASC');
        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    public static function mainExists(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM task_main_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public static function nextMainId(): int
    {
        $pdo = Database::getInstance();
        return (int) $pdo->query('SELECT COALESCE(MAX(id), -1) + 1 FROM task_main_template')->fetchColumn();
    }

    public static function createMain(int $id, string $name, string $detail, ?int $nextTaskId): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO task_main_template (id, name, detail, next_task_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->bindValue(1, $id, PDO::PARAM_INT);
        $stmt->bindValue(2, $name, PDO::PARAM_STR);
        $stmt->bindValue(3, $detail, PDO::PARAM_STR);
        if ($nextTaskId === null) {
            $stmt->bindValue(4, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(4, $nextTaskId, PDO::PARAM_INT);
        }
        $stmt->execute();
        self::clearRankingCache();
    }

    public static function updateMain(int $id, string $name, string $detail, ?int $nextTaskId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE task_main_template SET name = ?, detail = ?, next_task_id = ? WHERE id = ?'
        );
        $stmt->bindValue(1, $name, PDO::PARAM_STR);
        $stmt->bindValue(2, $detail, PDO::PARAM_STR);
        if ($nextTaskId === null) {
            $stmt->bindValue(3, null, PDO::PARAM_NULL);
        } else {
            $stmt->bindValue(3, $nextTaskId, PDO::PARAM_INT);
        }
        $stmt->bindValue(4, $id, PDO::PARAM_INT);
        $stmt->execute();

        return self::mainExists($id);
        self::clearRankingCache();
    }

    public static function deleteMain(int $id): bool
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM task_sub_template WHERE task_main_id = ?')->execute([$id]);
            $del = $pdo->prepare('DELETE FROM task_main_template WHERE id = ?');
            $del->execute([$id]);
            $pdo->prepare('UPDATE task_main_template SET next_task_id = NULL WHERE next_task_id = ?')->execute([$id]);
            $pdo->commit();
            return $del->rowCount() > 0;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::clearRankingCache();
    }

    public static function findSubById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT * FROM task_sub_template WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function nextSubId(): int
    {
        $pdo = Database::getInstance();
        return (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM task_sub_template')->fetchColumn();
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
        int $maxCount,
        string $notify,
        int $npcId,
        int $mapId
    ): int {
        $pdo = Database::getInstance();
        $newId = self::nextSubId();
        $stmt = $pdo->prepare(
            'INSERT INTO task_sub_template (id, task_main_id, step, name, max_count, notify, npc_id, map)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$newId, $mainId, $step, $name, $maxCount, $notify, $npcId, $mapId]);
        return $newId;
        self::clearRankingCache();
    }

    public static function updateSub(
        int $subId,
        int $step,
        string $name,
        int $maxCount,
        string $notify,
        int $npcId,
        int $mapId
    ): bool {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE task_sub_template
             SET step = ?, name = ?, max_count = ?, notify = ?, npc_id = ?, map = ?
             WHERE id = ?'
        );
        $stmt->execute([$step, $name, $maxCount, $notify, $npcId, $mapId, $subId]);
        return self::findSubById($subId) !== null;
        self::clearRankingCache();
    }

    public static function deleteSub(int $subId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM task_sub_template WHERE id = ?');
        $stmt->execute([$subId]);
        return $stmt->rowCount() > 0;
        self::clearRankingCache();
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
            $upd = $pdo->prepare('UPDATE task_sub_template SET step = ? WHERE id = ?');
            foreach ($rows as $newStep => $r) {
                $upd->execute([$newStep, (int) $r['id']]);
            }
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        self::clearRankingCache();
    }

    /**
     * @return array<int, string>
     */
    public static function getNpcMapNames(): array
    {
        $map = [];
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, name FROM npc_template ORDER BY id ASC');
            foreach (($stmt ? ($stmt->fetchAll() ?: []) : []) as $row) {
                $map[(int) $row['id']] = (string) $row['name'];
            }
        } catch (\Throwable $e) {
            // Bảng npc_template có thể không tồn tại ở một số bản DB tối giản
        }
        return $map;
    }

    /**
     * @return array<int, string>
     */
    public static function getMapNames(): array
    {
        $map = [];
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, name FROM map_template ORDER BY id ASC');
            foreach (($stmt ? ($stmt->fetchAll() ?: []) : []) as $row) {
                $map[(int) $row['id']] = (string) $row['name'];
            }
        } catch (\Throwable $e) {
            // Bỏ qua nếu không có bảng map_template
        }
        return $map;
    }


    /**
     * Tính thứ tự hiển thị theo chuỗi next_task_id (BFS từ #0, dừng tại -1).
     *
     * @return array<int, int>
     */
    private static function getTaskFlowOrder(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, next_task_id FROM task_main_template ORDER BY id ASC');
        $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
        if (empty($rows)) {
            return [];
        }

        $nextById = [];
        foreach ($rows as $r) {
            $nextById[(int) $r['id']] = $r['next_task_id'] !== null ? (int) $r['next_task_id'] : null;
        }

        $orderMap = [];
        $visited = [];
        $startId = array_key_exists(0, $nextById) ? 0 : (int) array_key_first($nextById);
        $queue = [[$startId, 0]];
        $visited[$startId] = true;
        $seq = 0;

        while (!empty($queue)) {
            [$tid, $depth] = array_shift($queue);
            $orderMap[$tid] = $seq++;

            $explicitNext = $nextById[$tid] ?? null;
            if ($explicitNext !== null && $explicitNext < 0) {
                $children = [];
            } elseif ($tid === 3 && $explicitNext === null) {
                $children = [4, 5, 6];
            } else {
                $children = [$explicitNext !== null ? $explicitNext : ($tid + 1)];
            }

            foreach ($children as $childId) {
                if (array_key_exists($childId, $nextById) && !isset($visited[$childId])) {
                    $visited[$childId] = true;
                    $queue[] = [$childId, $depth + 1];
                }
            }
        }

        foreach (array_keys($nextById) as $id) {
            if (!isset($orderMap[$id])) {
                $orderMap[$id] = $seq++;
            }
        }

        return $orderMap;
    }

    public static function clearRankingCache(): void
    {
        $cache = new FileCache();
        $cache->forget('ranking:task_main_map');
        $cache->forget('ranking:task_sub_map');
        $cache->forget('ranking:task_order_map');
    }
}
