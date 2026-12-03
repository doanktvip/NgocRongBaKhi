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

            try {
                $pdo = Database::serverConnection($serverId);
                $stmt = $pdo->query(
                    "SELECT id, account_id, name, gender, power_updated_at, pet,
                            CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '\$[1]')) AS UNSIGNED) AS power
                     FROM player"
                );
                $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];

                $filtered = [];
                foreach ($rows as $row) {
                    $accId = (int) ($row['account_id'] ?? 0);
                    if (isset($bannedMap[$accId])) {
                        continue;
                    }
                    $selfPower = max(0, (int) ($row['power'] ?? 0));
                    $petPower  = PlayerJsonParser::extractPetPower($row['pet'] ?? null);
                    $row['power']            = $selfPower;
                    $row['pet_power']        = $petPower;
                    $row['total_power']      = $selfPower + $petPower;
                    $row['power_updated_at'] = max(0, (int) ($row['power_updated_at'] ?? 0));
                    unset($row['pet']);
                    $filtered[] = $row;
                }

                usort($filtered, static function (array $a, array $b): int {
                    $cmp = $b['total_power'] <=> $a['total_power'];
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    $hasA = $a['power_updated_at'] > 0 ? 0 : 1;
                    $hasB = $b['power_updated_at'] > 0 ? 0 : 1;
                    if ($hasA !== $hasB) {
                        return $hasA <=> $hasB;
                    }
                    if ($a['power_updated_at'] !== $b['power_updated_at']) {
                        return $a['power_updated_at'] <=> $b['power_updated_at'];
                    }
                    return ((int) $a['id']) <=> ((int) $b['id']);
                });

                return array_slice($filtered, 0, $limit);
            } catch (Throwable $e) {
                Logger::warning("Lỗi truy vấn topPower server #{$serverId}: " . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Top Nhiệm vụ lọc theo server (ưu tiên người hoàn thành sớm nhất nếu cùng nhiệm vụ).
     */
    public static function topTask(int $serverId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return self::remember("task_s{$serverId}_l{$limit}", static function () use ($serverId, $limit): array {
            $bannedMap = self::getBannedAccountMap();
            $taskNames = self::getTaskNameMap();
            $subTaskNames = self::getSubTaskNameMap();

            $pdo = Database::serverConnection($serverId);
            $fetchLimit = $limit + count($bannedMap);
            $stmt = $pdo->prepare(
                "SELECT account_id, name, gender, firstTimeLogin,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[0]')) AS UNSIGNED) AS task_id,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[1]')) AS UNSIGNED) AS sub_task,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[3]')) AS UNSIGNED) AS task_time
                 FROM player
                 ORDER BY task_id DESC,
                          sub_task DESC,
                          CASE WHEN task_time > 0 THEN 0 ELSE 1 END ASC,
                          task_time ASC,
                          firstTimeLogin ASC,
                          id ASC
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
     * Top Bang hội lọc theo server và theo từng phó bản (BDKB, Khí Gas, CDRD).
     */
    public static function topClan(int $serverId, string $dungeon = 'power', int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        if (!array_key_exists($dungeon, self::DUNGEONS)) {
            $dungeon = 'power';
        }

        return self::remember("clan_s{$serverId}_{$dungeon}_l{$limit}", static function () use ($serverId, $dungeon, $limit): array {
            $pdo = Database::serverConnection($serverId);
            if ($dungeon === 'power') {
                $sql = 'SELECT id, NAME, NAME_2, LEVEL, power_point, max_member, thongTinLeader, members, dungeon_data
                        FROM clan
                        ORDER BY LEVEL DESC, power_point DESC, id ASC
                        LIMIT ?';
            } else {
                $levelPath = '$.' . $dungeon . '.level_done';
                $timePath  = '$.' . $dungeon . '.time_done';
                $sql = "SELECT id, NAME, NAME_2, LEVEL, power_point, max_member, thongTinLeader, members, dungeon_data,
                               CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$levelPath}')), '0') AS UNSIGNED) AS dungeon_level,
                               CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$timePath}')), '0') AS UNSIGNED) AS dungeon_time
                        FROM clan
                        WHERE CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(dungeon_data, '{$levelPath}')), '0') AS UNSIGNED) > 0
                        ORDER BY dungeon_level DESC,
                                 CASE WHEN dungeon_time > 0 THEN 0 ELSE 1 END ASC,
                                 dungeon_time ASC,
                                 LEVEL DESC,
                                 id ASC
                        LIMIT ?";
            }

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll() ?: [];

            foreach ($rows as &$row) {
                $membersArr = json_decode((string) ($row['members'] ?? ''), true);
                $row['member_count'] = is_array($membersArr) ? count($membersArr) : 0;
                $row['leader_name'] = self::extractClanLeaderName(
                    (string) ($row['thongTinLeader'] ?? ''),
                    is_array($membersArr) ? $membersArr : []
                );
            }
            unset($row);

            return $rows;
        });
    }

    private static function extractClanLeaderName(string $leaderRaw, array $membersArr): string
    {
        $leaderArr = json_decode($leaderRaw, true);
        if (is_array($leaderArr) && isset($leaderArr[1]) && trim((string) $leaderArr[1]) !== '') {
            return (string) $leaderArr[1];
        }

        foreach ($membersArr as $member) {
            if (is_array($member) && (int) ($member['role'] ?? -1) === 0 && !empty($member['name'])) {
                return (string) $member['name'];
            }
        }

        if (preg_match('/^\[\s*\d+\s*,\s*"?([^",\]]+)"?/', $leaderRaw, $m)) {
            $name = trim($m[1]);
            if ($name !== '') {
                return $name;
            }
        }

        return '—';
    }

    /**
     * @return array<int, true>
     */
    private static function getBannedAccountMap(): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id FROM account WHERE ban = 1 OR is_admin = 1');
            $ids = $stmt ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
            $map = [];
            foreach ($ids as $id) {
                $map[(int) $id] = true;
            }
            return $map;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    private static function getTaskNameMap(): array
    {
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
    }

    /**
     * @return array<string, string>
     */
    private static function getSubTaskNameMap(): array
    {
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
        $res = self::remember("my_clan_s{$serverId}_u{$accountId}", static function () use ($serverId, $accountId): array {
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

        $cached = self::remember("my_rank_{$tab}_s{$serverId}_{$dungeon}_u{$accountId}", static function () use (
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

            $pdo = Database::serverConnection($serverId);
            if ($tab === 'power') {
                $stmt = $pdo->prepare(
                    "SELECT id, account_id, name, gender,
                            CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '\$[1]')) AS UNSIGNED) AS power
                     FROM player WHERE account_id = ? LIMIT 1"
                );
                $stmt->execute([$accountId]);
                $me = $stmt->fetch();
                if (!$me) {
                    return [];
                }
                $myPower = max(0, (int) ($me['power'] ?? 0));
                $me['total_power'] = $myPower;
                $cntStmt = $pdo->prepare(
                    "SELECT COUNT(*) + 1 FROM player
                     WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '\$[1]')) AS UNSIGNED) > ?"
                );
                $cntStmt->execute([$myPower]);
                return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
            }

            $stmt = $pdo->prepare(
                "SELECT account_id, name, gender,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[0]')) AS UNSIGNED) AS task_id,
                        CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[1]')) AS UNSIGNED) AS sub_task
                 FROM player WHERE account_id = ? LIMIT 1"
            );
            $stmt->execute([$accountId]);
            $me = $stmt->fetch();
            if (!$me) {
                return [];
            }
            $tid = (int) ($me['task_id'] ?? 0);
            $sub = (int) ($me['sub_task'] ?? 0);
            $cntStmt = $pdo->prepare(
                "SELECT COUNT(*) + 1 FROM player
                 WHERE CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[0]')) AS UNSIGNED) > ?
                    OR (CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[0]')) AS UNSIGNED) = ?
                        AND CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '\$[1]')) AS UNSIGNED) > ?)"
            );
            $cntStmt->execute([$tid, $tid, $sub]);
            return ['rank' => (int) $cntStmt->fetchColumn(), 'row' => $me, 'in_top' => false];
        });

        return !empty($cached['row']) ? $cached : null;
    }

    private static function remember(string $cacheKey, callable $loader): array
    {
        $ttl = max(0, (int) config('ranking.cache_ttl_sec', 60));

        try {
            $cache = new FileCache();
            $result = $cache->remember('ranking_' . $cacheKey, $ttl, $loader);
            return is_array($result) ? $result : [];
        } catch (\Throwable $e) {
            Logger::warning('Ranking error: ' . $e->getMessage());
            return [];
        }
    }
}
