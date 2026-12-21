<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use PDO;

class GiftcodeRepository
{
    private const SPECIAL_CURRENCY = [
        -1 => ['name' => 'Vàng', 'icon_id' => 0],
        -2 => ['name' => 'Ngọc', 'icon_id' => 0],
        -3 => ['name' => 'Hồng ngọc', 'icon_id' => 0],
    ];

    /** @return array<int, array<string, mixed>> */
    public static function getPublicActive(): array
    {
        $ttl = max(0, (int) config('cache.giftcodes_ttl_sec', 60));

        return (new FileCache())->remember('public_giftcodes', $ttl, static function (): array {
            $pdo = Database::getInstance();
            $stmt = $pdo->query(
                'SELECT id, code, count_left, detail, datecreate, expired
                 FROM giftcode
                 WHERE is_public = 1 AND count_left > 0 AND expired > NOW()
                 ORDER BY id DESC'
            );
            $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
            if (empty($rows)) {
                return [];
            }

            $itemIds   = [];
            $optionIds = [];
            $parsedAll = [];

            foreach ($rows as $row) {
                $decoded = json_decode((string) ($row['detail'] ?? '[]'), true);
                $items   = is_array($decoded) ? $decoded : [];
                $parsedAll[(int) $row['id']] = $items;

                foreach ($items as $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $itemId = (int) ($it['id'] ?? $it['temp_id'] ?? -999);
                    if ($itemId >= 0) {
                        $itemIds[$itemId] = true;
                    }
                    foreach (($it['options'] ?? []) as $opt) {
                        if (is_array($opt) && isset($opt[0])) {
                            $optionIds[(int) $opt[0]] = true;
                        }
                    }
                }
            }

            $itemMap   = self::fetchItemMap($pdo, array_keys($itemIds));
            $optionMap = self::fetchNameMap($pdo, 'item_option_template', array_keys($optionIds));

            foreach ($rows as &$row) {
                $rewards = [];
                foreach ($parsedAll[(int) $row['id']] ?? [] as $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $itemId = (int) ($it['id'] ?? $it['temp_id'] ?? -999);
                    $qty    = max(1, (int) ($it['quantity'] ?? 1));

                    if (isset(self::SPECIAL_CURRENCY[$itemId])) {
                        $name   = self::SPECIAL_CURRENCY[$itemId]['name'];
                        $iconId = self::SPECIAL_CURRENCY[$itemId]['icon_id'];
                    } elseif (isset($itemMap[$itemId])) {
                        $name   = $itemMap[$itemId]['name'];
                        $iconId = $itemMap[$itemId]['icon_id'];
                    } else {
                        $name   = "Vật phẩm #{$itemId}";
                        $iconId = 0;
                    }

                    $opts = [];
                    foreach (($it['options'] ?? []) as $opt) {
                        if (!is_array($opt) || !isset($opt[0])) {
                            continue;
                        }
                        $optId = (int) $opt[0];
                        $param = (int) ($opt[1] ?? 0);
                        $tpl   = $optionMap[$optId] ?? ("Option #{$optId}");
                        $opts[] = str_replace('#', (string) $param, $tpl);
                    }

                    $rewards[] = [
                        'id'       => $itemId,
                        'name'     => $name,
                        'icon_id'  => $iconId,
                        'quantity' => $qty,
                        'options'  => $opts,
                    ];
                }
                $row['rewards'] = $rewards;
            }
            unset($row);

            return $rows;
        });
    }

    /**
     * Danh sách icon_id thực sự xuất hiện trong các giftcode công khai (dùng chống cào icon).
     * @return array<int, true>
     */
    /** @return array<int, bool> */
    public static function getPublicIconIds(): array
    {
        $allowed = [];
        foreach (self::getPublicActive() as $row) {
            foreach (($row['rewards'] ?? []) as $reward) {
                $iconId = (int) ($reward['icon_id'] ?? 0);
                if ($iconId > 0) {
                    $allowed[$iconId] = true;
                }
            }
        }
        return $allowed;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    private static function fetchItemMap(PDO $pdo, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, name, icon_id FROM item_template WHERE id IN ({$placeholders})");
        foreach (array_values($ids) as $i => $id) {
            $stmt->bindValue($i + 1, (int) $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $r) {
            $map[(int) $r['id']] = [
                'name'    => (string) $r['name'],
                'icon_id' => (int) $r['icon_id'],
            ];
        }
        return $map;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, string>
     */
    private static function fetchNameMap(PDO $pdo, string $table, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, name FROM {$table} WHERE id IN ({$placeholders})");
        foreach (array_values($ids) as $i => $id) {
            $stmt->bindValue($i + 1, (int) $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $r) {
            $map[(int) $r['id']] = (string) $r['name'];
        }
        return $map;
    }
}
