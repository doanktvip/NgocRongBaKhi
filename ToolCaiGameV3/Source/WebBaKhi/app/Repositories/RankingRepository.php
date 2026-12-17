<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use App\Core\Logger;
use App\Services\PlayerJsonParser;
use PDO;
use Throwable;

class RankingRepository
{
    public const DUNGEONS = [
        'power'  => 'Tổng lực Bang',
        'bdkb'   => 'Bản Đồ Kho Báu',
        'khigas' => 'Khí Gas Hủy Diệt',
        'cdrd'   => 'Con Đường Rắn Độc',
    ];

    /**
     * Top Sức mạnh lọc theo server (tổng sức mạnh bản thân + sức mạnh đệ tử, ưu tiên đạt mốc sớm nhất).
     */
    public static function topPower(int $serverId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        return self::remember("power_s{$serverId}_l{$limit}", static function () use ($serverId, $limit): array {
            $bannedMap = self::getBannedAccountMap();

            $pdo = Database::serverConnection($serverId);
            $fetchLimit = $limit + min(500, count($bannedMap));

            try {
                $stmt = $pdo->prepare(
                    "SELECT id, account_id, name, gender, power_updated_at, total_power,
                            CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '\$[1]')) AS UNSIGNED) AS self_power
                     FROM player
                     ORDER BY total_power DESC, power_updated_at ASC, id ASC
                     LIMIT ?"
                );
                $stmt->bindValue(1, $fetchLimit, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll() ?: [];

                $filtered = self::filterBannedAndSlice($rows, $bannedMap, $limit);
                foreach ($filtered as &$row) {
                    $selfPower = max(0, (int) ($row['self_power'] ?? 0));
                    $totalPower = max($selfPower, (int) ($row['total_power'] ?? 0));
                    $row['power'] = $selfPower;
                    $row['pet_power'] = max(0, $totalPower - $selfPower);
                    $row['total_power'] = $totalPower;
                    $row['power_updated_at'] = max(0, (int) ($row['power_updated_at'] ?? 0));
                    unset($row['self_power']);
                }
                unset($row);

                return $filtered;
            } catch (Throwable $e) {
                Logger::warning("Lỗi truy vấn topPower server #{$serverId}: " . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Top Nhiệm vụ lọc theo server (sắp xếp theo đúng chuỗi next_task_id, ưu tiên hoàn thành sớm nhất).
     */
    public static function topTask(int $serverId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return self::remember("task_s{$serverId}_l{$limit}", static function () use ($serverId, $limit): array {
            $bannedMap = self::getBannedAccountMap();
            $taskNames = self::getTaskNameMap();
            $subTaskNames = self::getSubTaskNameMap();
            $orderExpr = self::buildTaskOrderSql(self::getTaskOrderMap());

            $pdo = Database::serverConnection($serverId);
            $fetchLimit = $limit + min(500, count($bannedMap));
            $stmt = $pdo->prepare(
                "SELECT account_id, name, gender, firstTimeLogin, task_id, sub_task, task_time
                 FROM player
                 ORDER BY {$orderExpr} DESC, sub_task DESC, task_time ASC, id ASC
                 LIMIT ?"
            );
            $stmt->bindValue(1, $fetchLimit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll() ?: [];

            $filtered = self::filterBannedAndSlice($rows, $bannedMap, $limit);
            foreach ($filtered as &$row) {
                $tid = (int) ($row['task_id'] ?? 0);
                $step = (int) ($row['sub_task'] ?? 0);
                $gender = isset($row['gender']) ? (int) $row['gender'] : 0;
                $row['task_name'] = $taskNames[$tid] ?? '';

                $subName = $subTaskNames["{$tid}:{$step}"] ?? '';
                if ($subName !== '' && str_contains($subName, '%2')) {
                    $elder = match ($gender) {
                        1 => 'Ông Moori',
                        2 => 'Ông Paragus',
                        default => 'Ông Gôhan',
                    };
                    $subName = str_replace('%2', $elder, $subName);
                }
                $row['sub_task_name'] = $subName;
            }
            unset($row);

            return $filtered;
        });
    }

    /**
     * Top Nạp thẻ toàn hệ thống (không lọc theo server).
     */
    public static function topTopup(int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return self::remember("topup_l{$limit}", static function () use ($limit): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT id, username, tongnap
                 FROM account
                 WHERE ban = 0 AND is_admin = 0 AND tongnap > 0
                 ORDER BY tongnap DESC, id ASC
                 LIMIT ?'
            );
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        });
    }

    /**
     * Top Bang hội theo Tổng lực hoặc Phó bản (BDKB, Khí Gas, Con Đường Rắn Độc).
     */
    public static function topClan(int $serverId, string $dungeon = 'power', int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        if (!array_key_exists($dungeon, self::DUNGEONS)) {
            $dungeon = 'power';
        }

        return self::remember("clan_s{$serverId}_{$dungeon}_l{$limit}", static function () use ($serverId, $dungeon, $limit): array {
            $pdo = Database::serverConnection($serverId);

            try {
                if ($dungeon === 'power') {
                    $stmt = $pdo->prepare(
                        'SELECT id, NAME AS name, LEVEL AS level, power_point, clan_point,
                                img_id, members, max_member, create_time
                         FROM clan
                         ORDER BY LEVEL DESC, power_point DESC, id ASC
                         LIMIT ?'
                    );
                } else {
                    $levelPath = '$.' . $dungeon . '.level';
                    $timePath = '$.' . $dungeon . '.time';
                    $stmt = $pdo->prepare(
                        "SELECT id, NAME AS name, LEVEL AS level, power_point, clan_point,
                                img_id, members, max_member,
                               CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$levelPath}')), '0') AS UNSIGNED) AS dungeon_level,
                               CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$timePath}')), '0') AS UNSIGNED) AS dungeon_time
                         FROM clan
                        WHERE CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$levelPath}')), '0') AS UNSIGNED) > 0
                        ORDER BY dungeon_level DESC,
                                 CASE WHEN dungeon_time > 0 THEN 0 ELSE 1 END ASC,
                                 dungeon_time ASC,
                                 power_point DESC,
                                 id ASC
                        LIMIT ?"
                    );
                }

                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll() ?: [];

                foreach ($rows as &$row) {
                    $row['member_count'] = PlayerJsonParser::countClanMembers((string) ($row['members'] ?? ''));
                    unset($row['members']);
                }
                unset($row);

                return $rows;
            } catch (Throwable $e) {
                Logger::warning("Lỗi truy vấn topClan ({$dungeon}) server #{$serverId}: " . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Lấy danh sách account_id bị khóa hoặc là Admin để loại khỏi BXH (cache riêng 300s).
     *
     * @return array<int, true>
     */
    private static function getBannedAccountMap(): array
    {
        return self::rememberWithTtl('banned_accounts_map', 300, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id FROM account WHERE ban = 1 OR is_admin = 1');
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                $map = [];
                foreach ($rows as $r) {
                    $map[(int) $r['id']] = true;
                }
                return $map;
            } catch (Throwable) {
                return [];
            }
        });
    }

    /**
     * Tính thứ tự tiến trình thực tế của từng task_id dựa trên chuỗi next_task_id.
     *
     * @return array<int, int> [task_id => order_rank]
     */
    private static function getTaskOrderMap(): array
    {
        return (new FileCache())->remember('ranking:task_order_map', 86400, static function (): array {
            try {
                $pdo = Database::getInstance();
                try {
                    $stmt = $pdo->query('SELECT id, next_task_id FROM task_main_template ORDER BY id ASC');
                } catch (Throwable) {
                    $stmt = $pdo->query('SELECT id, NULL AS next_task_id FROM task_main_template ORDER BY id ASC');
                }
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                if (empty($rows)) {
                    return [];
                }

                $nextById = [];
                foreach ($rows as $r) {
                    $id = (int) $r['id'];
                    $nextById[$id] = $r['next_task_id'] !== null ? (int) $r['next_task_id'] : null;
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
    private static function buildTaskOrderSql(array $orderMap): string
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
    private static function getTaskNameMap(): array
    {
        return (new FileCache())->remember('ranking:task_main_map', 86400, static function (): array {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->query('SELECT id, NAME FROM task_main_template');
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
                $map = [];
                foreach ($rows as $r) {
                    $map[(int) $r['id']] = (string) $r['NAME'];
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
    private static function getSubTaskNameMap(): array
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

    private static function filterBannedAndSlice(array $rows, array $bannedMap, int $limit): array
    {
        if (empty($bannedMap)) {
            return array_slice($rows, 0, $limit);
        }

        $result = [];
        foreach ($rows as $row) {
            $accId = (int) ($row['account_id'] ?? 0);
            if (isset($bannedMap[$accId])) {
                continue;
            }
            $result[] = $row;
            if (count($result) >= $limit) {
                break;
            }
        }
        return $result;
    }

    public static function getMyClanId(int $serverId, int $accountId): int
    {
        if ($accountId <= 0) {
            return 0;
        }
        $res = self::rememberWithTtl("my_clan_s{$serverId}_u{$accountId}", 120, static function () use ($serverId, $accountId): array {
            $pdo = Database::serverConnection($serverId);
            $stmt = $pdo->prepare('SELECT clan_id FROM player WHERE account_id = ? LIMIT 1');
            $stmt->execute([$accountId]);
            $cid = (int) ($stmt->fetchColumn() ?: 0);
            return ['clan_id' => $cid];
        });

        return (int) ($res['clan_id'] ?? 0);
    }

    public static function findMyRank(
        string $tab,
        int $serverId,
        string $dungeon,
        int $accountId,
        array $allRows,
        int $myClanId = 0
    ): ?array {
        if ($accountId <= 0) {
            return null;
        }
        if ($tab === 'clan' && $myClanId <= 0) {
            return null;
        }

        foreach ($allRows as $idx => $row) {
            $match = match ($tab) {
                'topup' => (int) ($row['id'] ?? 0) === $accountId,
                'clan'  => (int) ($row['id'] ?? 0) === $myClanId,
                default => (int) ($row['account_id'] ?? 0) === $accountId,
            };
            if ($match) {
                return ['rank' => $idx + 1, 'row' => $row, 'in_top' => true];
            }
        }

        // Cache xếp hạng cá nhân lâu hơn (120s) và tránh nhồi NOT IN khổng lồ vào SQL
        $cached = self::rememberWithTtl("my_rank_{$tab}_s{$serverId}_{$dungeon}_u{$accountId}", 120, static function () use (
            $tab,
            $serverId,
            $accountId,
            $myClanId
        ): array {
            if ($tab === 'topup') {
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare('SELECT id, username, tongnap FROM account WHERE id = ? AND ban = 0 AND is_admin = 0 LIMIT 1');
                $stmt->execute([$accountId]);
                $me = $stmt->fetch();
                if (!$me || (int) ($me['tongnap'] ?? 0) <= 0) {
                    return [];
                }
                $cntStmt = $pdo->prepare(
                    'SELECT COUNT(*) + 1 FROM account
                     WHERE ban = 0 AND is_admin = 0 AND (tongnap > ? OR (tongnap = ? AND id < ?))'
                );
                $cntStmt->execute([(int) $me['tongnap'], (int) $me['tongnap'], $accountId]);
                return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
            }

            if ($tab === 'clan') {
                $pdo = Database::serverConnection($serverId);
                $stmt = $pdo->prepare('SELECT id, NAME AS name, LEVEL AS level, power_point, clan_point FROM clan WHERE id = ? LIMIT 1');
                $stmt->execute([$myClanId]);
                $me = $stmt->fetch();
                if (!$me) {
                    return [];
                }
                $cntStmt = $pdo->prepare('SELECT COUNT(*) + 1 FROM clan WHERE power_point > ?');
                $cntStmt->execute([(int) ($me['power_point'] ?? 0)]);
                return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
            }

            $bannedMap = self::getBannedAccountMap();
            if (isset($bannedMap[$accountId])) {
                return [];
            }

            $pdo = Database::serverConnection($serverId);
            // Chỉ gắn NOT IN khi số lượng ID bị khóa/admin nhỏ (<= 200) để không phá vỡ query plan MySQL
            $notInSql = '';
            if (!empty($bannedMap) && count($bannedMap) <= 200) {
                $bannedIds = array_map('intval', array_keys($bannedMap));
                $notInSql = ' AND account_id NOT IN (' . implode(',', $bannedIds) . ')';
            }

            if ($tab === 'power') {
                $stmt = $pdo->prepare(
                    'SELECT id, account_id, name, gender, total_power
                     FROM player WHERE account_id = ? LIMIT 1'
                );
                $stmt->execute([$accountId]);
                $me = $stmt->fetch();
                if (!$me) {
                    return [];
                }
                $myPower = max(0, (int) ($me['total_power'] ?? 0));
                $me['total_power'] = $myPower;
                $me['power'] = $myPower;
                $cntStmt = $pdo->prepare(
                    "SELECT COUNT(*) + 1 FROM player WHERE total_power > ?{$notInSql}"
                );
                $cntStmt->execute([$myPower]);
                return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
            }

            $stmt = $pdo->prepare(
                'SELECT account_id, name, gender, task_id, sub_task
                 FROM player WHERE account_id = ? LIMIT 1'
            );
            $stmt->execute([$accountId]);
            $me = $stmt->fetch();
            if (!$me) {
                return [];
            }
            $tid = (int) ($me['task_id'] ?? 0);
            $sub = (int) ($me['sub_task'] ?? 0);
            $orderMap = self::getTaskOrderMap();
            $orderExpr = self::buildTaskOrderSql($orderMap);
            $myOrder = $orderMap[$tid] ?? $tid;

            $cntStmt = $pdo->prepare(
                "SELECT COUNT(*) + 1 FROM player
                 WHERE (({$orderExpr}) > ? OR (({$orderExpr}) = ? AND sub_task > ?)){$notInSql}"
            );
            $cntStmt->execute([$myOrder, $myOrder, $sub]);
            return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
        });

        return !empty($cached['row']) ? $cached : null;
    }

    private static function remember(string $cacheKey, callable $loader): array
    {
        $baseTtl = max(0, (int) config('ranking.cache_ttl_sec', 60));
        // Thêm jitter 0–10s để các bảng xếp hạng không cùng hết hạn một lúc
        $ttl = $baseTtl > 0 ? $baseTtl + mt_rand(0, 10) : 0;

        return self::rememberWithTtl($cacheKey, $ttl, $loader);
    }

    private static function rememberWithTtl(string $cacheKey, int $ttl, callable $loader): array
    {
        try {
            $cache = new FileCache();
            $result = $cache->remember('ranking_' . $cacheKey, $ttl, $loader);
            return is_array($result) ? $result : [];
        } catch (Throwable $e) {
            Logger::warning('Ranking error: ' . $e->getMessage());
            return [];
        }
    }
}
