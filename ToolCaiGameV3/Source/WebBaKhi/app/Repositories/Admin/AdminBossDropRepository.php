<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

/**
 * Tách riêng từ AdminBossRepository (Giai đoạn 4):
 * Quản lý bảng boss_drop_template, preset bộ Thần Linh và đối chiếu vật phẩm nhiệm vụ (chỉ xem).
 */
class AdminBossDropRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listDrops(int $bossId): array
    {
        $pdo = Database::getInstance();
        $sql = 'SELECT d.id, d.boss_id, d.group_code, d.item_id, d.quantity_min, d.quantity_max, d.drop_count, d.rate_pct, d.options_json, d.owner_only, d.note, d.is_active,
                       i.NAME AS item_name,
                       i.icon_id AS item_icon_id
                FROM boss_drop_template d
                LEFT JOIN item_template i ON i.id = d.item_id
                WHERE d.boss_id = ?
                ORDER BY d.group_code ASC, d.id ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$bossId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDropById(int $dropId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, boss_id, group_code, item_id, quantity_min, quantity_max, drop_count, rate_pct, options_json, owner_only, note, is_active FROM boss_drop_template WHERE id = ? LIMIT 1');
        $stmt->execute([$dropId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function createDrop(array $data): int
    {
        $pdo = Database::getInstance();
        $sql = 'INSERT INTO boss_drop_template (
                    boss_id, group_code, item_id, quantity_min, quantity_max,
                    drop_count, rate_pct, options_json, owner_only, note, is_active
                ) VALUES (
                    :boss_id, :group_code, :item_id, :quantity_min, :quantity_max,
                    :drop_count, :rate_pct, :options_json, :owner_only, :note, :is_active
                )';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        return (int) $pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function updateDrop(int $dropId, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $dropId;
        $sql = 'UPDATE boss_drop_template SET
                    group_code = :group_code,
                    item_id = :item_id,
                    quantity_min = :quantity_min,
                    quantity_max = :quantity_max,
                    drop_count = :drop_count,
                    rate_pct = :rate_pct,
                    options_json = :options_json,
                    owner_only = :owner_only,
                    note = :note,
                    is_active = :is_active
                WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
    }

    public static function toggleDropActive(int $dropId): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT is_active FROM boss_drop_template WHERE id = ? LIMIT 1');
        $stmt->execute([$dropId]);
        $curr = $stmt->fetchColumn();
        if ($curr === false) {
            return null;
        }
        $next = (int) $curr === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE boss_drop_template SET is_active = ? WHERE id = ?');
        $upd->execute([$next, $dropId]);
        return $next;
    }

    public static function deleteDrop(int $dropId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM boss_drop_template WHERE id = ?');
        $stmt->execute([$dropId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Tìm nhanh vật phẩm để gắn vào tab "Vật phẩm rớt".
     * @return array<int, array<string, mixed>>
     */

    /**
     * Lấy danh sách vật phẩm nhiệm vụ (chỉ xem / read-only) từ `task_sub_template`
     * có gắn `boss_id` này để đảm bảo Single Source of Truth (chỉ sửa tỷ lệ ở 1 nơi).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listRelatedQuestDrops(int $bossId): array
    {
        try {
            $pdo = Database::getInstance();
            $sql = "SELECT s.id, s.task_main_id, s.step, s.name AS sub_name, s.notify, s.by_planet,
                           m.name AS task_name
                    FROM task_sub_template s
                    LEFT JOIN task_main_template m ON m.id = s.task_main_id
                    WHERE s.objective_type = 'COLLECT_ITEM' AND s.by_planet IS NOT NULL
                    ORDER BY s.task_main_id ASC, s.step ASC";
            $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (empty($rows)) {
                return [];
            }

            $matched = [];
            $itemIds = [];
            foreach ($rows as $r) {
                $cfg = json_decode((string) $r['by_planet'], true);
                if (!is_array($cfg)) {
                    continue;
                }
                $isMatch = false;
                foreach (['boss_id', 'boss_ids'] as $key) {
                    $rawBoss = $cfg[$key] ?? null;
                    if (is_int($rawBoss) || (is_string($rawBoss) && preg_match('/^-?\d+$/', $rawBoss))) {
                        if ((int) $rawBoss === $bossId) {
                            $isMatch = true;
                            break;
                        }
                    } elseif (is_array($rawBoss) && in_array($bossId, array_map('intval', $rawBoss), true)) {
                        $isMatch = true;
                        break;
                    }
                }
                if (!$isMatch) {
                    continue;
                }

                $itemId = isset($cfg['item_id']) ? (int) $cfg['item_id'] : 0;
                if ($itemId > 0) {
                    $itemIds[$itemId] = true;
                }
                $dropRate = isset($cfg['drop_rate']) ? (float) $cfg['drop_rate'] : 1.0;
                $dropRatePct = ($dropRate <= 1.0) ? round($dropRate * 100, 2) : round($dropRate, 2);

                $matched[] = [
                    'sub_id'        => (int) $r['id'],
                    'task_main_id'  => (int) $r['task_main_id'],
                    'task_name'     => (string) ($r['task_name'] ?? ''),
                    'step'          => (int) $r['step'],
                    'sub_name'      => (string) $r['sub_name'],
                    'item_id'       => $itemId,
                    'drop_rate_pct' => $dropRatePct,
                    'raw_drop_rate' => $dropRate,
                    'map_ids'       => is_array($cfg['map_ids'] ?? null) ? array_map('intval', $cfg['map_ids']) : [],
                ];
            }

            if (!empty($itemIds)) {
                $ids = array_keys($itemIds);
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $itStmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id IN ({$ph})");
                $itStmt->execute($ids);
                $itMap = [];
                foreach ($itStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $it) {
                    $itMap[(int) $it['id']] = $it;
                }
                foreach ($matched as &$m) {
                    $info = $itMap[$m['item_id']] ?? null;
                    $m['item_name'] = $info ? (string) $info['name'] : '';
                    $m['item_icon_id'] = $info ? (int) $info['icon_id'] : 0;
                }
                unset($m);
            }

            return $matched;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Thêm nhanh bộ 13 món Thần Linh (#555..#567) vào một nhóm duy nhất
     * với tổng tỷ lệ chính xác bằng $totalPct (mặc định 2.00%).
     */
    public static function addThanLinhSet(int $bossId, float $totalPct = 2.0, string $groupCode = 'THAN_LINH', int $ownerOnly = 1): int
    {
        $totalPct = max(0.13, min(100.0, round($totalPct, 2)));
        $groupCode = strtoupper(trim($groupCode));
        if ($groupCode === '' || !preg_match('/^[A-Z0-9_]+$/', $groupCode)) {
            $groupCode = 'THAN_LINH';
        }
        $ownerOnly = $ownerOnly === 0 ? 0 : 1;

        // Trọng số chuẩn từ ItemService.randDoTLBoss: Áo 30%, Giày 25%, Quần 20%, Găng 15%, Nhẫn 10%
        // kèm options_json khớp đúng ID item_option_template của NroBaKhi (0,2,7,9,13,17,18,47)
        $items = [
            [555, 0.1000, 'Áo Thần Linh (TĐ)',   [[13, 800, 800], [47, 15, 17], [106, 1, 10, 30]]],
            [557, 0.1000, 'Áo Thần Linh (NM)',   [[13, 850, 850], [47, 15, 17], [106, 1, 10, 30]]],
            [559, 0.1000, 'Áo Thần Linh (XD)',   [[13, 900, 900], [47, 15, 17], [106, 1, 10, 30]]],
            [563, 0.0833, 'Giày Thần Linh (TĐ)', [[9, 48000, 48000], [18, 2400, 2400], [47, 15, 17], [106, 1, 10, 30]]],
            [565, 0.0833, 'Giày Thần Linh (NM)', [[9, 50000, 50000], [18, 2500, 2500], [47, 15, 17], [106, 1, 10, 30]]],
            [567, 0.0834, 'Giày Thần Linh (XD)', [[9, 46000, 46000], [18, 6900, 6900], [47, 15, 17], [106, 1, 10, 30]]],
            [556, 0.0667, 'Quần Thần Linh (TĐ)', [[7, 52000, 52000], [17, 2600, 2600], [47, 15, 17], [106, 1, 10, 30]]],
            [558, 0.0667, 'Quần Thần Linh (NM)', [[7, 50000, 50000], [17, 2500, 2500], [47, 15, 17], [106, 1, 10, 30]]],
            [560, 0.0666, 'Quần Thần Linh (XD)', [[7, 48000, 48000], [17, 2400, 2400], [47, 15, 17], [106, 1, 10, 30]]],
            [562, 0.0500, 'Găng Thần Linh (TĐ)', [[0, 4400, 4400], [47, 15, 17], [106, 1, 10, 30]]],
            [564, 0.0500, 'Găng Thần Linh (NM)', [[0, 4300, 4300], [47, 15, 17], [106, 1, 10, 30]]],
            [566, 0.0500, 'Găng Thần Linh (XD)', [[0, 4500, 4500], [47, 15, 17], [106, 1, 10, 30]]],
            [561, 0.1000, 'Nhẫn Thần Linh',      [[2, 14, 14], [47, 15, 17], [106, 1, 10, 30]]],
        ];

        $pdo = Database::getInstance();
        $sql = 'INSERT INTO boss_drop_template (
                    boss_id, group_code, item_id, quantity_min, quantity_max,
                    drop_count, rate_pct, options_json, owner_only, note, is_active
                ) VALUES (
                    :boss_id, :group_code, :item_id, 1, 1,
                    1, :rate_pct, :options_json, :owner_only, :note, 1
                )';
        $stmt = $pdo->prepare($sql);

        $pdo->beginTransaction();
        try {
            $sum = 0.0;
            $lastIdx = count($items) - 1;
            foreach ($items as $idx => [$itemId, $weight, $note, $options]) {
                if ($idx === $lastIdx) {
                    $rate = max(0.01, round($totalPct - $sum, 2));
                } else {
                    $rate = max(0.01, round($totalPct * $weight, 2));
                    $sum += $rate;
                }
                $stmt->execute([
                    'boss_id'      => $bossId,
                    'group_code'   => $groupCode,
                    'item_id'      => $itemId,
                    'rate_pct'     => number_format($rate, 2, '.', ''),
                    'options_json' => json_encode($options),
                    'owner_only'   => $ownerOnly,
                    'note'         => $note,
                ]);
            }
            $pdo->commit();
            return count($items);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
