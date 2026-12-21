<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use Throwable;

/**
 * Tách riêng từ RankingRepository:
 * Cache ánh xạ thứ tự và tên nhiệm vụ chính/phụ cho bảng xếp hạng.
 */
class RankingTaskMapRepository
{
    public static function getTaskOrderMap(): array
    {
        return (new FileCache())->remember('ranking:task_order_map', 86400, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id FROM task_main_template ORDER BY id ASC');
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                if (empty($rows)) {
                    return [];
                }

                $nextById = [];
                foreach ($rows as $r) {
                    $nextById[(int) $r['id']] = null;
                }

                $orderMap = [];
                $visited = [];
                $startId = array_key_exists(0, $nextById) ? 0 : (int) array_key_first($nextById);

                $queue = [[$startId, 0]];
                $visited[$startId] = true;
                $maxRank = 0;

                while (!empty($queue)) {
                    [$tid, $rank] = array_shift($queue);
                    $orderMap[$tid] = $rank;
                    if ($rank > $maxRank) {
                        $maxRank = $rank;
                    }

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
                            $queue[] = [$childId, $rank + 1];
                        }
                    }
                }

                foreach (array_keys($nextById) as $id) {
                    if (!isset($orderMap[$id])) {
                        $maxRank++;
                        $orderMap[$id] = $maxRank;
                    }
                }

                return $orderMap;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * Sinh biểu thức SQL CASE ánh xạ task_id sang thứ tự tiến trình thực tế.
     *
     * @param array<int, int> $orderMap
     */
    public static function buildTaskOrderSql(array $orderMap): string
    {
        if (empty($orderMap)) {
            return 'task_id';
        }

        $parts = [];
        foreach ($orderMap as $tid => $rank) {
            $tidInt = (int) $tid;
            $rankInt = (int) $rank;
            $parts[] = "WHEN {$tidInt} THEN {$rankInt}";
        }

        return 'CASE task_id ' . implode(' ', $parts) . ' ELSE task_id END';
    }

    /**
     * @return array<int, string>
     */
    public static function getTaskNameMap(): array
    {
        return (new FileCache())->remember('ranking:task_main_map', 86400, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, name FROM task_main_template');
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                $map = [];
                foreach ($rows as $r) {
                    $map[(int) $r['id']] = (string) $r['name'];
                }
                return $map;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public static function getSubTaskNameMap(): array
    {
        return (new FileCache())->remember('ranking:task_sub_map', 86400, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT task_main_id, step, name FROM task_sub_template');
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                $map = [];
                foreach ($rows as $r) {
                    $key = ((int) $r['task_main_id']) . ':' . ((int) $r['step']);
                    $map[$key] = (string) $r['name'];
                }
                return $map;
            } catch (Throwable) {
                return [];
            }
        });
    }

}
