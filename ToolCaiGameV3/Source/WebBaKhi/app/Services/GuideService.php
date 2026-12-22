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
        'shop_ref',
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

                case 'shop_ref':
                    $shopId = (int) ($raw['shop_id'] ?? 0);
                    if ($shopId <= 0) {
                        continue 2;
                    }
                    $out[] = [
                        'type'    => 'shop_ref',
                        'title'   => $title,
                        'shop_id' => $shopId,
                    ];
                    break;

                case 'materials':
                    $items = [];
                    foreach ((is_array($raw['items'] ?? null) ? $raw['items'] : []) as $m) {
                        if (!is_array($m)) {
                            continue;
                        }
                        $group = trim((string) ($m['group'] ?? ''));
                        $label = trim((string) ($m['label'] ?? ''));
                        if ($group !== '') {
                            if ($label === '') {
                                continue;
                            }
                            $items[] = [
                                'group'    => $group,
                                'label'    => $label,
                                'qty'      => max(0, (int) ($m['qty'] ?? 1)),
                                'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                                'note'     => trim((string) ($m['note'] ?? '')),
                            ];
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
        $shopIds     = [];
        $itemIds     = [];
        $npcIds      = [];
        $optionIds   = [];

        foreach ($sections as $sec) {
            $type = (string) ($sec['type'] ?? '');
            if ($type === 'recipe_ref' && !empty($sec['recipe_code'])) {
                $recipeCodes[] = (string) $sec['recipe_code'];
            } elseif ($type === 'boss_ref' && isset($sec['boss_id'])) {
                $bossIds[] = (int) $sec['boss_id'];
            } elseif ($type === 'map_drop_ref' && isset($sec['map_id'])) {
                $mapIds[] = (int) $sec['map_id'];
            } elseif ($type === 'shop_ref' && isset($sec['shop_id']) && (int) $sec['shop_id'] > 0) {
                $shopIds[] = (int) $sec['shop_id'];
            } elseif ($type === 'materials' && is_array($sec['items'] ?? null)) {
                foreach ($sec['items'] as $m) {
                    if (is_array($m) && isset($m['item_id']) && (int) $m['item_id'] >= 0) {
                        $itemIds[] = (int) $m['item_id'];
                    }
                }
            } elseif ($type === 'table' && is_array($sec['rows'] ?? null)) {
                foreach ($sec['rows'] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    foreach ($row as $cell) {
                        if (is_string($cell) && preg_match_all('/\[item:(\d+)\]/', $cell, $matches) > 0) {
                            foreach ($matches[1] as $matchedId) {
                                $itemIds[] = (int) $matchedId;
                            }
                        }
                    }
                }
            }
        }

        try {
            $pdo = Database::getInstance();

            // 1. Nạp combine_recipes + combine_recipe_tiers theo batch (v2 cha-con)
            $recipesByCode = [];
            $recipeCodes = array_values(array_unique($recipeCodes));
            if (!empty($recipeCodes)) {
                $ph = implode(',', array_fill(0, count($recipeCodes), '?'));
                $stmt = $pdo->prepare(
                    "SELECT id, code, group_code, recipe_type, name, description,
                            npc_ids_json, map_ids_json, planet_filter, requirements_json, is_active
                     FROM combine_recipes
                     WHERE code IN ({$ph}) AND is_active = 1"
                );
                $stmt->execute($recipeCodes);
                $recipeIds = [];
                $recipesById = [];
                foreach ($stmt->fetchAll() ?: [] as $row) {
                    $rid = (int) $row['id'];
                    $recipeIds[] = $rid;
                    $rowNpcIds = self::decodeIntList((string) ($row['npc_ids_json'] ?? '[]'));
                    $rowMapIds = self::decodeIntList((string) ($row['map_ids_json'] ?? '[]'));
                    foreach ($rowNpcIds as $nid) {
                        $npcIds[] = $nid;
                    }
                    foreach ($rowMapIds as $mid) {
                        $mapIds[] = $mid;
                    }
                    $row['npc_ids'] = $rowNpcIds;
                    $row['map_ids'] = $rowMapIds;
                    $req = json_decode((string) ($row['requirements_json'] ?? 'null'), true);
                    $row['requirements'] = is_array($req) ? $req : null;
                    if (is_array($row['requirements'])) {
                        foreach (self::extractRequirementItemIds($row['requirements']) as $reqItemId) {
                            $itemIds[] = $reqItemId;
                        }
                    }
                    $row['tiers'] = [];
                    $recipesById[$rid] = $row;
                    $recipesByCode[(string) $row['code']] = &$recipesById[$rid];
                }

                if (!empty($recipeIds)) {
                    $tph = implode(',', array_fill(0, count($recipeIds), '?'));
                    $tStmt = $pdo->prepare(
                        "SELECT id, recipe_id, tier, label, gold_cost, gem_cost, ruby_cost, success_rate,
                                materials_json, results_json, fail_penalty_json, extra_json
                         FROM combine_recipe_tiers
                         WHERE recipe_id IN ({$tph})
                         ORDER BY recipe_id ASC, tier ASC"
                    );
                    $tStmt->execute($recipeIds);
                    foreach ($tStmt->fetchAll() ?: [] as $tr) {
                        $rid = (int) $tr['recipe_id'];
                        if (!isset($recipesById[$rid])) {
                            continue;
                        }
                        $mats = json_decode((string) ($tr['materials_json'] ?? '[]'), true);
                        $mats = is_array($mats) ? $mats : [];
                        foreach ($mats as $m) {
                            if (is_array($m) && isset($m['item_id']) && (int) $m['item_id'] >= 0) {
                                $itemIds[] = (int) $m['item_id'];
                            }
                        }
                        $results = json_decode((string) ($tr['results_json'] ?? '[]'), true);
                        $results = is_array($results) ? $results : [];
                        foreach ($results as $res) {
                            if (!is_array($res)) {
                                continue;
                            }
                            if (isset($res['item_id']) && (int) $res['item_id'] >= 0) {
                                $itemIds[] = (int) $res['item_id'];
                            }
                            if (isset($res['source_item_id']) && (int) $res['source_item_id'] >= 0) {
                                $itemIds[] = (int) $res['source_item_id'];
                            }
                            if (is_array($res['options'] ?? null)) {
                                foreach ($res['options'] as $op) {
                                    if (is_array($op) && isset($op['id'])) {
                                        $optionIds[] = (int) $op['id'];
                                    }
                                }
                            }
                            if (is_array($res['random_options']['pool'] ?? null)) {
                                foreach ($res['random_options']['pool'] as $op) {
                                    if (is_array($op) && isset($op['id'])) {
                                        $optionIds[] = (int) $op['id'];
                                    }
                                }
                            }
                        }
                        $failPenalty = json_decode((string) ($tr['fail_penalty_json'] ?? 'null'), true);
                        $extra = json_decode((string) ($tr['extra_json'] ?? 'null'), true);
                        if (is_array($extra) && isset($extra['protect_stone_id']) && (int) $extra['protect_stone_id'] >= 0) {
                            $itemIds[] = (int) $extra['protect_stone_id'];
                        }

                        $tr['materials']    = $mats;
                        $tr['results']      = $results;
                        $tr['fail_penalty'] = is_array($failPenalty) ? $failPenalty : null;
                        $tr['extra']        = is_array($extra) ? $extra : null;
                        $recipesById[$rid]['tiers'][] = $tr;
                    }
                }
                unset($recipesById);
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

            // 4. Nạp shop + tab_shop + item_shop theo batch cho shop_ref
            $shopsById = [];
            $shopIds = array_values(array_unique($shopIds));
            if (!empty($shopIds)) {
                $ph = implode(',', array_fill(0, count($shopIds), '?'));
                $sStmt = $pdo->prepare(
                    "SELECT id, npc_id, tag_name, type_shop
                     FROM shop
                     WHERE id IN ({$ph}) AND is_active = 1"
                );
                $sStmt->execute($shopIds);
                $tabShopMap = [];
                foreach ($sStmt->fetchAll() ?: [] as $s) {
                    $sid = (int) $s['id'];
                    $npcIds[] = (int) $s['npc_id'];
                    $s['tabs'] = [];
                    $shopsById[$sid] = $s;
                }

                $tbStmt = $pdo->prepare(
                    "SELECT id, shop_id, NAME AS name, sort_order
                     FROM tab_shop
                     WHERE shop_id IN ({$ph}) AND is_active = 1
                     ORDER BY shop_id ASC, sort_order ASC, id ASC"
                );
                $tbStmt->execute($shopIds);
                $tabIds = [];
                foreach ($tbStmt->fetchAll() ?: [] as $tb) {
                    $tid = (int) $tb['id'];
                    $sid = (int) $tb['shop_id'];
                    if (!isset($shopsById[$sid])) {
                        continue;
                    }
                    $tabIds[] = $tid;
                    $tb['items'] = [];
                    $idx = count($shopsById[$sid]['tabs']);
                    $shopsById[$sid]['tabs'][$idx] = $tb;
                    $tabShopMap[$tid] = [$sid, $idx];
                }

                if (!empty($tabIds)) {
                    $isph = implode(',', array_fill(0, count($tabIds), '?'));
                    $itStmt = $pdo->prepare(
                        "SELECT id, tab_id, temp_id, quantity, type_sell, cost, sort_order
                         FROM item_shop
                         WHERE tab_id IN ({$isph}) AND is_sell = 1
                         ORDER BY tab_id ASC, sort_order ASC, id ASC"
                    );
                    $itStmt->execute($tabIds);
                    foreach ($itStmt->fetchAll() ?: [] as $si) {
                        $tid = (int) $si['tab_id'];
                        if (!isset($tabShopMap[$tid])) {
                            continue;
                        }
                        $itemIds[] = (int) $si['temp_id'];
                        [$sid, $tIdx] = $tabShopMap[$tid];
                        $shopsById[$sid]['tabs'][$tIdx]['items'][] = $si;
                    }
                }
            }

            // 5. Nạp item_template, npc_template, map_template, item_option_template theo batch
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

            $optionsMap = [];
            $optionIds = array_values(array_unique(array_filter($optionIds, static fn (int $id): bool => $id >= 0)));
            if (!empty($optionIds)) {
                $ph = implode(',', array_fill(0, count($optionIds), '?'));
                $oStmt = $pdo->prepare("SELECT id, NAME AS name FROM item_option_template WHERE id IN ({$ph})");
                $oStmt->execute($optionIds);
                foreach ($oStmt->fetchAll() ?: [] as $op) {
                    $optionsMap[(int) $op['id']] = (string) $op['name'];
                }
            }

            // 6. Gắn dữ liệu đã hydrate vào từng section
            foreach ($sections as &$sec) {
                $type = (string) ($sec['type'] ?? '');
                if ($type === 'recipe_ref') {
                    $code = (string) ($sec['recipe_code'] ?? '');
                    $recipe = $recipesByCode[$code] ?? null;
                    if ($recipe !== null) {
                        $npcNames = [];
                        foreach ($recipe['npc_ids'] as $nid) {
                            $npcNames[] = $npcsMap[$nid] ?? ('NPC #' . $nid);
                        }
                        $mapNames = [];
                        foreach ($recipe['map_ids'] as $mid) {
                            $mName = $mapsMap[$mid] ?? ('Map #' . $mid);
                            $mapNames[] = $mName;
                        }
                        $recipe['npc_names'] = $npcNames;
                        $recipe['map_names'] = $mapNames;

                        $recipeMetaIds = is_array($recipe['requirements'] ?? null)
                            ? self::extractRequirementItemIds($recipe['requirements'])
                            : [];

                        foreach ($recipe['tiers'] as &$tier) {
                            if (is_array($tier['extra'] ?? null) && isset($tier['extra']['protect_stone_id'])) {
                                $recipeMetaIds[] = (int) $tier['extra']['protect_stone_id'];
                            }
                            foreach ($tier['materials'] as &$mat) {
                                if (!empty($mat['group']) || !empty($mat['tag'])) {
                                    $mat['item_name'] = (string) ($mat['label'] ?? $mat['group'] ?? $mat['tag']);
                                    $mat['icon_id']   = 0;
                                    continue;
                                }
                                $iid = (int) ($mat['item_id'] ?? -1);
                                $recipeMetaIds[] = $iid;
                                $mat['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                                $mat['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                            }
                            unset($mat);

                            foreach ($tier['results'] as &$res) {
                                $iid = (int) ($res['item_id'] ?? -1);
                                $recipeMetaIds[] = $iid;
                                $res['item_name'] = !empty($res['label'])
                                    ? (string) $res['label']
                                    : ($itemsMap[$iid]['name'] ?? ('Item #' . $iid));
                                $res['icon_id'] = $itemsMap[$iid]['icon_id'] ?? 0;

                                if (isset($res['source_item_id']) && (int) $res['source_item_id'] >= 0) {
                                    $srcId = (int) $res['source_item_id'];
                                    $recipeMetaIds[] = $srcId;
                                    $res['source_item'] = [
                                        'item_id' => $srcId,
                                        'name'    => $itemsMap[$srcId]['name'] ?? ('Item #' . $srcId),
                                        'icon_id' => $itemsMap[$srcId]['icon_id'] ?? 0,
                                        'qty'     => max(1, (int) ($res['source_qty'] ?? 1)),
                                    ];
                                }

                                $fixedList = [];
                                if (is_array($res['options'] ?? null)) {
                                    foreach ($res['options'] as $op) {
                                        if (!is_array($op) || !isset($op['id'])) {
                                            continue;
                                        }
                                        $oid = (int) $op['id'];
                                        $tpl = $optionsMap[$oid] ?? ('Option #' . $oid);
                                        $fixedList[] = [
                                            'id'        => $oid,
                                            'mode'      => (string) ($op['mode'] ?? 'fixed'),
                                            'formatted' => self::formatOptionLabel($tpl, $op),
                                        ];
                                    }
                                }
                                $res['fixed_options'] = $fixedList;

                                $randList = [];
                                $rollCount = 1;
                                if (is_array($res['random_options'] ?? null)) {
                                    $rollCount = max(1, (int) ($res['random_options']['roll_count'] ?? 1));
                                    if (is_array($res['random_options']['pool'] ?? null)) {
                                        foreach ($res['random_options']['pool'] as $op) {
                                            if (!is_array($op) || !isset($op['id'])) {
                                                continue;
                                            }
                                            $oid = (int) $op['id'];
                                            $tpl = $optionsMap[$oid] ?? ('Option #' . $oid);
                                            $min = (int) ($op['min'] ?? 0);
                                            $max = max($min, (int) ($op['max'] ?? $min));
                                            $randList[] = [
                                                'id'        => $oid,
                                                'min'       => $min,
                                                'max'       => $max,
                                                'weight'    => max(1, (int) ($op['weight'] ?? 1)),
                                                'formatted' => self::formatOptionLabel($tpl, [
                                                    'mode' => 'fixed_range',
                                                    'min'  => $min,
                                                    'max'  => $max,
                                                ]),
                                            ];
                                        }
                                    }
                                }
                                $res['random_roll_count'] = $rollCount;
                                $res['random_pool']       = $randList;
                            }
                            unset($res);
                        }
                        unset($tier);

                        $itemsMeta = [];
                        foreach (array_unique($recipeMetaIds) as $metaId) {
                            if ($metaId >= 0 && isset($itemsMap[$metaId])) {
                                $itemsMeta[$metaId] = [
                                    'id'      => $metaId,
                                    'name'    => $itemsMap[$metaId]['name'],
                                    'icon_id' => $itemsMap[$metaId]['icon_id'],
                                ];
                            }
                        }
                        $recipe['items_meta'] = $itemsMeta;
                    }
                    $sec['recipe'] = $recipe;
                } elseif ($type === 'materials' && is_array($sec['items'] ?? null)) {
                    foreach ($sec['items'] as &$mat) {
                        if (!empty($mat['group'])) {
                            $mat['item_name'] = (string) ($mat['label'] ?? $mat['group']);
                            $mat['icon_id']   = 0;
                            continue;
                        }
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
                } elseif ($type === 'shop_ref') {
                    $sid = (int) ($sec['shop_id'] ?? 0);
                    $shop = $shopsById[$sid] ?? null;
                    if ($shop !== null) {
                        $shop['npc_name'] = $npcsMap[(int) $shop['npc_id']] ?? ('NPC #' . (int) $shop['npc_id']);
                        foreach ($shop['tabs'] as &$tab) {
                            foreach ($tab['items'] as &$si) {
                                $iid = (int) $si['temp_id'];
                                $si['item_name'] = $itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                                $si['icon_id']   = $itemsMap[$iid]['icon_id'] ?? 0;
                            }
                            unset($si);
                        }
                        unset($tab);
                    }
                    $sec['shop'] = $shop;
                } elseif ($type === 'table' && is_array($sec['rows'] ?? null)) {
                    $hydratedRows = [];
                    foreach ($sec['rows'] as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $hRow = [];
                        foreach ($row as $cell) {
                            $cellStr = (string) $cell;
                            $parts = preg_split('/(\[item:\d+\])/', $cellStr, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
                            $segments = [];
                            $firstIconId = 0;
                            $firstItemName = '';
                            if (is_array($parts)) {
                                foreach ($parts as $part) {
                                    if (preg_match('/^\[item:(\d+)\]$/', $part, $m) === 1) {
                                        $iid = (int) $m[1];
                                        $iconId = (int) ($itemsMap[$iid]['icon_id'] ?? 0);
                                        $itemName = (string) ($itemsMap[$iid]['name'] ?? ('Item #' . $iid));
                                        if ($firstIconId === 0 && $iconId > 0) {
                                            $firstIconId = $iconId;
                                            $firstItemName = $itemName;
                                        }
                                        $segments[] = [
                                            'type'    => 'item',
                                            'item_id' => $iid,
                                            'icon_id' => $iconId,
                                            'name'    => $itemName,
                                        ];
                                    } else {
                                        $trimmed = trim($part);
                                        if ($trimmed !== '') {
                                            $segments[] = [
                                                'type' => 'text',
                                                'text' => $trimmed,
                                            ];
                                        }
                                    }
                                }
                            }
                            $hRow[] = [
                                'icon_id'   => $firstIconId,
                                'item_name' => $firstItemName,
                                'text'      => trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/\[item:\d+\]/', ' ', $cellStr))),
                                'segments'  => $segments,
                            ];
                        }
                        $hydratedRows[] = $hRow;
                    }
                    $sec['hydrated_rows'] = $hydratedRows;
                }
            }
            unset($sec);
        } catch (Throwable $e) {
            Logger::warning('GuideService::hydrateSections error: ' . $e->getMessage());
        }

        return $sections;
    }

    /**
     * Thu thập toàn bộ item_id từ requirements_json (stone_by_item_type, guaranteed_stone_by_item_type, protect_stone_id).
     *
     * @param array<string, mixed> $req
     * @return array<int, int>
     */
    public static function extractRequirementItemIds(array $req): array
    {
        $ids = [];
        foreach (['stone_by_item_type', 'guaranteed_stone_by_item_type', 'normal_formula_ids', 'vip_formula_ids', 'shard_ids', 'upgrade_stone_ids', 'lucky_stone_ids', 'chan_thien_tu_ids'] as $mapKey) {
            if (is_array($req[$mapKey] ?? null)) {
                foreach ($req[$mapKey] as $val) {
                    if (is_numeric($val) && (int) $val >= 0) {
                        $ids[] = (int) $val;
                    }
                }
            }
        }
        if (isset($req['protect_stone_id']) && is_numeric($req['protect_stone_id']) && (int) $req['protect_stone_id'] >= 0) {
            $ids[] = (int) $req['protect_stone_id'];
        }
        if (isset($req['seal_item_id']) && is_numeric($req['seal_item_id']) && (int) $req['seal_item_id'] >= 0) {
            $ids[] = (int) $req['seal_item_id'];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Format nhãn option từ item_option_template cho fixed / fixed_range / pool.
     *
     * @param array<string, mixed> $opt
     */
    public static function formatOptionLabel(string $templateName, array $opt): string
    {
        $mode = (string) ($opt['mode'] ?? 'fixed');
        if ($mode === 'fixed_range' || (isset($opt['min']) && isset($opt['max']) && $mode !== 'fixed')) {
            $min = (int) ($opt['min'] ?? 0);
            $max = max($min, (int) ($opt['max'] ?? $min));
            $valText = $min === $max ? (string) $min : "{$min}–{$max}";
        } else {
            $valText = (string) ((int) ($opt['value'] ?? $opt['min'] ?? 0));
        }

        if (str_contains($templateName, '#')) {
            return str_replace('#', $valText, $templateName);
        }

        return trim($templateName);
    }

    /** @return array<int, int> */
    public static function decodeIntList(string $raw): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $v) {
            if (is_numeric($v)) {
                $out[] = (int) $v;
            }
        }

        return array_values(array_unique($out));
    }
}
