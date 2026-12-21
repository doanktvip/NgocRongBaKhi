<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Throwable;

class GuideService
{
    public const BLOCK_TYPES = [
        'recipe_ref',
        'boss_ref',
        'map_drop_ref',
        'materials',
        'costs',
        'steps',
        'table',
        'callout',
        'richtext',
    ];

    /**
     * Chuẩn hóa tiếng Việt có dấu -> không dấu, chữ thường, gộp khoảng trắng.
     */
    public static function toAsciiSearch(string $text): string
    {
        $text = trim(mb_strtolower($text, 'UTF-8'));
        if ($text === '') {
            return '';
        }

        $map = [
            'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'đ' => 'd',
            'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        ];

        $text = strtr($text, $map);
        $text = (string) preg_replace('/[^a-z0-9\s]+/', ' ', $text);
        $text = (string) preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    public static function slugify(string $title): string
    {
        $ascii = self::toAsciiSearch($title);
        $slug  = (string) preg_replace('/\s+/', '-', $ascii);
        $slug  = trim($slug, '-');

        return $slug !== '' ? substr($slug, 0, 140) : 'huong-dan';
    }

    /**
     * @param array<int, mixed> $sections
     * @return array<int, array<string, mixed>>
     */
    public static function sanitizeSections(array $sections): array
    {
        $out = [];
        foreach ($sections as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $type = trim((string) ($raw['type'] ?? ''));
            if (!in_array($type, self::BLOCK_TYPES, true)) {
                continue;
            }
            $title = trim((string) ($raw['title'] ?? ''));

            switch ($type) {
                case 'recipe_ref':
                    $code = trim((string) ($raw['recipe_code'] ?? ''));
                    if ($code === '' || preg_match('/^[a-z0-9_]{2,64}$/i', $code) !== 1) {
                        continue 2;
                    }
                    $out[] = [
                        'type'        => 'recipe_ref',
                        'title'       => $title,
                        'recipe_code' => strtolower($code),
                    ];
                    break;

                case 'boss_ref':
                    $bossId = (int) ($raw['boss_id'] ?? 0);
                    if ($bossId === 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'boss_ref',
                        'title'   => $title,
                        'boss_id' => $bossId,
                    ];
                    break;

                case 'map_drop_ref':
                    $mapId = (int) ($raw['map_id'] ?? -1);
                    if ($mapId < 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'   => 'map_drop_ref',
                        'title'  => $title,
                        'map_id' => $mapId,
                    ];
                    break;

                case 'materials':
                    $items = [];
                    foreach ((is_array($raw['items'] ?? null) ? $raw['items'] : []) as $m) {
                        if (!is_array($m)) {
                            continue;
                        }
                        $itemId = (int) ($m['item_id'] ?? -1);
                        if ($itemId < 0) {
                            continue;
                        }
                        $items[] = [
                            'item_id'  => $itemId,
                            'qty'      => max(0, (int) ($m['qty'] ?? 1)),
                            'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                            'note'     => trim((string) ($m['note'] ?? '')),
                        ];
                    }
                    if (empty($items)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'materials',
                        'title' => $title,
                        'items' => $items,
                    ];
                    break;

                case 'costs':
                    $out[] = [
                        'type'         => 'costs',
                        'title'        => $title,
                        'gold'         => max(0, (int) ($raw['gold'] ?? 0)),
                        'gem'          => max(0, (int) ($raw['gem'] ?? 0)),
                        'ruby'         => max(0, (int) ($raw['ruby'] ?? 0)),
                        'success_rate' => max(0, min(100, (int) ($raw['success_rate'] ?? 100))),
                        'note'         => trim((string) ($raw['note'] ?? '')),
                    ];
                    break;

                case 'steps':
                    $items = [];
                    foreach ((is_array($raw['items'] ?? null) ? $raw['items'] : []) as $s) {
                        $line = trim((string) $s);
                        if ($line !== '') {
                            $items[] = $line;
                        }
                    }
                    if (empty($items)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'steps',
                        'title' => $title,
                        'items' => $items,
                    ];
                    break;

                case 'table':
                    $headers = [];
                    foreach ((is_array($raw['headers'] ?? null) ? $raw['headers'] : []) as $h) {
                        $hv = trim((string) $h);
                        if ($hv !== '') {
                            $headers[] = $hv;
                        }
                    }
                    $rows = [];
                    foreach ((is_array($raw['rows'] ?? null) ? $raw['rows'] : []) as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $rows[] = array_map(static fn (mixed $c): string => trim((string) $c), array_values($row));
                    }
                    if (empty($headers) && empty($rows)) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'table',
                        'title'   => $title,
                        'headers' => $headers,
                        'rows'    => $rows,
                    ];
                    break;

                case 'callout':
                    $tone = (string) ($raw['tone'] ?? 'info');
                    if (!in_array($tone, ['info', 'warn', 'success', 'danger'], true)) {
                        $tone = 'info';
                    }
                    $text = trim((string) ($raw['text'] ?? ''));
                    if ($text === '') {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'callout',
                        'tone'  => $tone,
                        'title' => $title,
                        'text'  => $text,
                    ];
                    break;

                case 'richtext':
                    $html = HtmlSanitizer::clean((string) ($raw['html'] ?? ''));
                    if ($html === '') {
                        continue 2;
                    }
                    $out[] = [
                        'type'  => 'richtext',
                        'title' => $title,
                        'html'  => $html,
                    ];
                    break;
            }
        }

        return $out;
    }

    /**
     * Nạp dữ liệu sống theo batch (không N+1 query) cho các block tham chiếu.
     *
     * @param array<int, array<string, mixed>> $sections
     * @return array<int, array<string, mixed>>
     */
    public static function hydrateSections(array $sections): array
    {
        if (empty($sections)) {
            return [];
        }

        $recipeCodes = [];
        $bossIds     = [];
        $mapIds      = [];
        $itemIds     = [];
        $npcIds      = [];

        foreach ($sections as $sec) {
            $type = (string) ($sec['type'] ?? '');
            if ($type === 'recipe_ref' && !empty($sec['recipe_code'])) {
                $recipeCodes[] = (string) $sec['recipe_code'];
            } elseif ($type === 'boss_ref' && isset($sec['boss_id'])) {
                $bossIds[] = (int) $sec['boss_id'];
            } elseif ($type === 'map_drop_ref' && isset($sec['map_id'])) {
                $mapIds[] = (int) $sec['map_id'];
            } elseif ($type === 'materials' && is_array($sec['items'] ?? null)) {
                foreach ($sec['items'] as $m) {
                    if (is_array($m) && isset($m['item_id']) && (int) $m['item_id'] >= 0) {
                        $itemIds[] = (int) $m['item_id'];
                    }
                }
            }
        }

        try {
            $pdo = Database::getInstance();

            // 1. Nạp combine_recipes theo batch
            $recipesByCode = [];
            $recipeCodes = array_values(array_unique($recipeCodes));
            if (!empty($recipeCodes)) {
                $ph = implode(',', array_fill(0, count($recipeCodes), '?'));
                $stmt = $pdo->prepare(
                    "SELECT id, code, name, gold_cost, gem_cost, ruby_cost, success_rate,
                            materials_json, result_item_id, npc_id, map_id, extra_json, is_active
                     FROM combine_recipes
                     WHERE code IN ({$ph}) AND is_active = 1"
                );
                $stmt->execute($recipeCodes);
                foreach ($stmt->fetchAll() ?: [] as $row) {
                    $mats = json_decode((string) ($row['materials_json'] ?? '[]'), true);
                    $mats = is_array($mats) ? $mats : [];
                    $row['materials'] = $mats;
                    foreach ($mats as $m) {
                        if (is_array($m) && isset($m['item_id']) && (int) $m['item_id'] >= 0) {
                            $itemIds[] = (int) $m['item_id'];
                        }
                    }
                    if ($row['result_item_id'] !== null) {
                        $itemIds[] = (int) $row['result_item_id'];
                    }
                    if ($row['npc_id'] !== null) {
                        $npcIds[] = (int) $row['npc_id'];
                    }
                    if ($row['map_id'] !== null) {
                        $mapIds[] = (int) $row['map_id'];
                    }
                    $extra = json_decode((string) ($row['extra_json'] ?? 'null'), true);
                    $row['extra'] = is_array($extra) ? $extra : null;
                    $recipesByCode[(string) $row['code']] = $row;
                }
            }

            // 2. Nạp boss_template + boss_drop_template theo batch
            $bossesById = [];
            $bossDropsByBoss = [];
            $bossIds = array_values(array_unique($bossIds));
            if (!empty($bossIds)) {
                $ph = implode(',', array_fill(0, count($bossIds), '?'));
                $stmt = $pdo->prepare(
                    "SELECT id, code, name, hp, damage, seconds_rest, map_join_json, is_active
                     FROM boss_template
                     WHERE id IN ({$ph})"
                );
                $stmt->execute($bossIds);
                foreach ($stmt->fetchAll() ?: [] as $b) {
                    $bossesById[(int) $b['id']] = $b;
                }

                $dStmt = $pdo->prepare(
                    "SELECT id, boss_id, group_code, item_id, quantity_min, quantity_max, rate_pct, note
                     FROM boss_drop_template
                     WHERE boss_id IN ({$ph}) AND is_active = 1
                     ORDER BY boss_id ASC, group_code ASC, rate_pct DESC"
                );
                $dStmt->execute($bossIds);
                foreach ($dStmt->fetchAll() ?: [] as $d) {
                    $itemIds[] = (int) $d['item_id'];
                    $bossDropsByBoss[(int) $d['boss_id']][] = $d;
                }
            }

            // 3. Nạp mob_drop_template theo batch cho map_drop_ref
            $mapDropsByMap = [];
            $mapIdsUnique = array_values(array_unique($mapIds));
            if (!empty($mapIdsUnique)) {
                $ph = implode(',', array_fill(0, count($mapIdsUnique), '?'));
                $mStmt = $pdo->prepare(
                    "SELECT id, map_id, mob_id, group_code, item_id, quantity_min, quantity_max, rate_pct, note
                     FROM mob_drop_template
                     WHERE map_id IN ({$ph}) AND is_active = 1
                     ORDER BY map_id ASC, group_code ASC, rate_pct DESC"
                );
                $mStmt->execute($mapIdsUnique);
                foreach ($mStmt->fetchAll() ?: [] as $md) {
                    $itemIds[] = (int) $md['item_id'];
                    $mapDropsByMap[(int) $md['map_id']][] = $md;
                }
            }

            // 4. Nạp item_template, npc_template, map_template theo batch
            $itemsMap = [];
            $itemIds = array_values(array_unique(array_filter($itemIds, static fn (int $id): bool => $id >= 0)));
            if (!empty($itemIds)) {
                $ph = implode(',', array_fill(0, count($itemIds), '?'));
                $iStmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id IN ({$ph})");
                $iStmt->execute($itemIds);
                foreach ($iStmt->fetchAll() ?: [] as $it) {
                    $itemsMap[(int) $it['id']] = [
                        'id'      => (int) $it['id'],
                        'name'    => (string) $it['name'],
                        'icon_id' => (int) $it['icon_id'],
                    ];
                }
            }

            $npcsMap = [];
            $npcIds = array_values(array_unique(array_filter($npcIds, static fn (int $id): bool => $id >= 0)));
            if (!empty($npcIds)) {
                $ph = implode(',', array_fill(0, count($npcIds), '?'));
                $nStmt = $pdo->prepare("SELECT id, name FROM npc_template WHERE id IN ({$ph})");
                $nStmt->execute($npcIds);
                foreach ($nStmt->fetchAll() ?: [] as $n) {
                    $npcsMap[(int) $n['id']] = (string) $n['name'];
                }
            }

            $mapsMap = [];
            if (!empty($mapIdsUnique)) {
                $ph = implode(',', array_fill(0, count($mapIdsUnique), '?'));
                $mpStmt = $pdo->prepare("SELECT id, NAME AS name FROM map_template WHERE id IN ({$ph})");
                $mpStmt->execute($mapIdsUnique);
                foreach ($mpStmt->fetchAll() ?: [] as $mp) {
                    $mapsMap[(int) $mp['id']] = (string) $mp['name'];
                }
            }

            // 5. Gắn dữ liệu đã hydrate vào từng section
            foreach ($sections as &$sec) {
                $type = (string) ($sec['type'] ?? '');
                if ($type === 'recipe_ref') {
                    $code = (string) ($sec['recipe_code'] ?? '');
                    $recipe = $recipesByCode[$code] ?? null;
                    if ($recipe !== null) {
                        foreach ($recipe['materials'] as &$mat) {
                            $iid = (int) ($mat['item_id'] ?? -1);
                            $mat['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                            $mat['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                        }
                        unset($mat);
                        $resId = $recipe['result_item_id'] !== null ? (int) $recipe['result_item_id'] : null;
                        $recipe['result_item'] = ($resId !== null && isset($itemsMap[$resId])) ? $itemsMap[$resId] : null;
                        $npcId = $recipe['npc_id'] !== null ? (int) $recipe['npc_id'] : null;
                        $recipe['npc_name'] = ($npcId !== null && isset($npcsMap[$npcId])) ? $npcsMap[$npcId] : null;
                        $mapId = $recipe['map_id'] !== null ? (int) $recipe['map_id'] : null;
                        $recipe['map_name'] = ($mapId !== null && isset($mapsMap[$mapId])) ? $mapsMap[$mapId] : null;
                    }
                    $sec['recipe'] = $recipe;
                } elseif ($type === 'materials' && is_array($sec['items'] ?? null)) {
                    foreach ($sec['items'] as &$mat) {
                        $iid = (int) ($mat['item_id'] ?? -1);
                        $mat['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                        $mat['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                    }
                    unset($mat);
                } elseif ($type === 'boss_ref') {
                    $bid = (int) ($sec['boss_id'] ?? 0);
                    $drops = $bossDropsByBoss[$bid] ?? [];
                    foreach ($drops as &$d) {
                        $iid = (int) $d['item_id'];
                        $d['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                        $d['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                    }
                    unset($d);
                    $sec['boss'] = $bossesById[$bid] ?? null;
                    $sec['drops'] = $drops;
                } elseif ($type === 'map_drop_ref') {
                    $mid = (int) ($sec['map_id'] ?? -1);
                    $drops = $mapDropsByMap[$mid] ?? [];
                    foreach ($drops as &$d) {
                        $iid = (int) $d['item_id'];
                        $d['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                        $d['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                    }
                    unset($d);
                    $sec['map_name'] = $mapsMap[$mid] ?? ('Map #' . $mid);
                    $sec['drops'] = $drops;
                }
            }
            unset($sec);
        } catch (Throwable $e) {
            Logger::warning('GuideService::hydrateSections error: ' . $e->getMessage());
        }

        return $sections;
    }
}
