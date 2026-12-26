<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use App\Services\GuideService;
use PDO;

class RecipeRefHydrator implements SectionHydratorInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $recipesByCode = [];

    /** @var array<int, array<int, array{option_id: int, param: int}>> */
    private array $itemTemplateOptionsMap = [];

    public function supports(string $type): bool
    {
        return $type === 'recipe_ref';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (!empty($section['recipe_code'])) {
            $ctx->recipeCodes[] = (string) $section['recipe_code'];
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        $codes = array_values(array_unique($ctx->recipeCodes));
        if ($codes === []) {
            return;
        }

        $ph = implode(',', array_fill(0, count($codes), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, code, group_code, recipe_type, name, description,
                    npc_ids_json, map_ids_json, planet_filter, requirements_json, is_active
             FROM combine_recipes
             WHERE code IN ({$ph}) AND is_active = 1"
        );
        $stmt->execute($codes);

        $recipeIds = [];
        $recipesById = [];
        $allowedGemIds = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $rid = (int) $row['id'];
            $recipeIds[] = $rid;
            $rowNpcIds = GuideService::decodeIntList((string) ($row['npc_ids_json'] ?? '[]'));
            $rowMapIds = GuideService::decodeIntList((string) ($row['map_ids_json'] ?? '[]'));
            foreach ($rowNpcIds as $nid) {
                $ctx->addNpcId($nid);
            }
            foreach ($rowMapIds as $mid) {
                $ctx->addMapId($mid);
            }

            $row['npc_ids'] = $rowNpcIds;
            $row['map_ids'] = $rowMapIds;
            $req = json_decode((string) ($row['requirements_json'] ?? 'null'), true);
            $row['requirements'] = is_array($req) ? $req : null;
            if (is_array($row['requirements'])) {
                foreach (GuideService::extractRequirementItemIds($row['requirements']) as $reqItemId) {
                    $ctx->addItemId($reqItemId);
                }
                if (is_array($row['requirements']['allowed_gem_ids'] ?? null)) {
                    foreach ($row['requirements']['allowed_gem_ids'] as $gid) {
                        if (is_numeric($gid) && (int) $gid >= 0) {
                            $allowedGemIds[] = (int) $gid;
                        }
                    }
                }
            }
            $row['tiers'] = [];
            $recipesById[$rid] = $row;
        }

        if ($recipeIds !== []) {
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
                    if (is_array($m) && isset($m['item_id'])) {
                        $ctx->addItemId((int) $m['item_id']);
                    }
                }

                $results = json_decode((string) ($tr['results_json'] ?? '[]'), true);
                $results = is_array($results) ? $results : [];
                foreach ($results as $res) {
                    if (!is_array($res)) {
                        continue;
                    }
                    if (isset($res['item_id'])) {
                        $ctx->addItemId((int) $res['item_id']);
                    }
                    if (isset($res['source_item_id'])) {
                        $ctx->addItemId((int) $res['source_item_id']);
                    }
                    if (is_array($res['options'] ?? null)) {
                        foreach ($res['options'] as $op) {
                            if (is_array($op) && isset($op['id'])) {
                                $ctx->addOptionId((int) $op['id']);
                            }
                        }
                    }
                    if (is_array($res['random_options']['pool'] ?? null)) {
                        foreach ($res['random_options']['pool'] as $op) {
                            if (is_array($op) && isset($op['id'])) {
                                $ctx->addOptionId((int) $op['id']);
                            }
                        }
                    }
                }

                $failPenalty = json_decode((string) ($tr['fail_penalty_json'] ?? 'null'), true);
                $extra = json_decode((string) ($tr['extra_json'] ?? 'null'), true);
                if (is_array($extra)) {
                    foreach (['protect_stone_id', 'protect_item_id'] as $pKey) {
                        if (isset($extra[$pKey]) && is_numeric($extra[$pKey])) {
                            $ctx->addItemId((int) $extra[$pKey]);
                        }
                    }
                    foreach (['sub_option_pool', 'main_option_pool'] as $poolKey) {
                        if (is_array($extra[$poolKey] ?? null)) {
                            foreach ($extra[$poolKey] as $op) {
                                if (is_array($op) && isset($op['id'])) {
                                    $ctx->addOptionId((int) $op['id']);
                                }
                            }
                        }
                    }
                    if (is_array($extra['allowed_gem_ids'] ?? null)) {
                        foreach ($extra['allowed_gem_ids'] as $gid) {
                            if (is_numeric($gid) && (int) $gid >= 0) {
                                $gemId = (int) $gid;
                                $ctx->addItemId($gemId);
                                $allowedGemIds[] = $gemId;
                            }
                        }
                    }
                    if ((string) ($extra['rate_scaling'] ?? '') === 'proportional_to_option') {
                        $reqOptId = isset($extra['required_option_id']) && is_numeric($extra['required_option_id'])
                            ? (int) $extra['required_option_id']
                            : 92;
                        $ctx->addOptionId($reqOptId);
                    }
                }

                $tr['materials']    = $mats;
                $tr['results']      = $results;
                $tr['fail_penalty'] = is_array($failPenalty) ? $failPenalty : null;
                $tr['extra']        = is_array($extra) ? $extra : null;
                $recipesById[$rid]['tiers'][] = $tr;
            }
        }

        $uniqueGemIds = array_values(array_unique($allowedGemIds));
        if ($uniqueGemIds !== []) {
            $gph = implode(',', array_fill(0, count($uniqueGemIds), '?'));
            $gStmt = $pdo->prepare(
                "SELECT item_id, option_id, param
                 FROM item_template_option
                 WHERE item_id IN ({$gph})
                 ORDER BY item_id ASC, id ASC"
            );
            $gStmt->execute($uniqueGemIds);
            foreach ($gStmt->fetchAll() ?: [] as $go) {
                $iid = (int) $go['item_id'];
                $oid = (int) $go['option_id'];
                $ctx->addOptionId($oid);
                $this->itemTemplateOptionsMap[$iid][] = [
                    'option_id' => $oid,
                    'param'     => (int) $go['param'],
                ];
            }
        }

        foreach ($recipesById as $recipe) {
            $this->recipesByCode[(string) $recipe['code']] = $recipe;
        }
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        $code = (string) ($section['recipe_code'] ?? '');
        $recipe = $this->recipesByCode[$code] ?? null;

        if ($recipe !== null) {
            $npcNames = [];
            foreach ($recipe['npc_ids'] as $nid) {
                $npcNames[] = $ctx->npcsMap[$nid] ?? ('NPC #' . $nid);
            }
            $mapNames = [];
            foreach ($recipe['map_ids'] as $mid) {
                $mapNames[] = $ctx->mapsMap[$mid] ?? ('Map #' . $mid);
            }
            $recipe['npc_names'] = $npcNames;
            $recipe['map_names'] = $mapNames;

            $recipeMetaIds = is_array($recipe['requirements'] ?? null)
                ? GuideService::extractRequirementItemIds($recipe['requirements'])
                : [];

            $allowedGemIds = [];
            if (is_array($recipe['requirements']['allowed_gem_ids'] ?? null)) {
                foreach ($recipe['requirements']['allowed_gem_ids'] as $gid) {
                    if (is_numeric($gid) && (int) $gid >= 0) {
                        $allowedGemIds[] = (int) $gid;
                    }
                }
            }

            foreach ($recipe['tiers'] as &$tier) {
                if (is_array($tier['extra']['allowed_gem_ids'] ?? null)) {
                    foreach ($tier['extra']['allowed_gem_ids'] as $gid) {
                        if (is_numeric($gid) && (int) $gid >= 0) {
                            $allowedGemIds[] = (int) $gid;
                            $recipeMetaIds[] = (int) $gid;
                        }
                    }
                }
                $tier = $this->hydrateTier($tier, $ctx, $recipeMetaIds);
            }
            unset($tier);

            $allowedGems = [];
            foreach (array_values(array_unique($allowedGemIds)) as $gid) {
                $formattedOpts = [];
                foreach ($this->itemTemplateOptionsMap[$gid] ?? [] as $rawOpt) {
                    $oid = $rawOpt['option_id'];
                    $tpl = $ctx->optionsMap[$oid] ?? ('Option #' . $oid);
                    $formattedOpts[] = GuideService::formatOptionLabel($tpl, [
                        'mode'  => 'fixed',
                        'value' => $rawOpt['param'],
                    ]);
                }
                $allowedGems[] = [
                    'item_id' => $gid,
                    'name'    => $ctx->itemsMap[$gid]['name'] ?? ('Item #' . $gid),
                    'icon_id' => $ctx->itemsMap[$gid]['icon_id'] ?? 0,
                    'options' => $formattedOpts,
                ];
            }
            $recipe['allowed_gems'] = $allowedGems;

            $itemsMeta = [];
            foreach (array_unique($recipeMetaIds) as $metaId) {
                if ($metaId >= 0 && isset($ctx->itemsMap[$metaId])) {
                    $itemsMeta[$metaId] = [
                        'id'      => $metaId,
                        'name'    => $ctx->itemsMap[$metaId]['name'],
                        'icon_id' => $ctx->itemsMap[$metaId]['icon_id'],
                    ];
                }
            }
            $recipe['items_meta'] = $itemsMeta;
        }

        $section['recipe'] = $recipe;
        return $section;
    }

    /**
     * @param array<string, mixed> $tier
     * @param array<int, int> $recipeMetaIds
     * @return array<string, mixed>
     */
    private function hydrateTier(array $tier, GuideHydrationContext $ctx, array &$recipeMetaIds): array
    {
        if (is_array($tier['extra'] ?? null)) {
            foreach (['protect_stone_id', 'protect_item_id'] as $pKey) {
                if (isset($tier['extra'][$pKey]) && is_numeric($tier['extra'][$pKey])) {
                    $recipeMetaIds[] = (int) $tier['extra'][$pKey];
                }
            }
            $tier['sub_option_pool']  = $this->hydrateOptionPool($tier['extra']['sub_option_pool'] ?? null, $ctx);
            $tier['main_option_pool'] = $this->hydrateOptionPool($tier['extra']['main_option_pool'] ?? null, $ctx);
            if ((string) ($tier['extra']['rate_scaling'] ?? '') === 'proportional_to_option') {
                $reqOptId = isset($tier['extra']['required_option_id']) && is_numeric($tier['extra']['required_option_id'])
                    ? (int) $tier['extra']['required_option_id']
                    : 92;
                $reqOptMin = max(1, (int) ($tier['extra']['required_option_min'] ?? 1));
                $optMax = max(
                    $reqOptMin,
                    (int) ($tier['extra']['option_92_max'] ?? $tier['extra']['required_option_max'] ?? 9999)
                );
                $baseRate = (float) ($tier['success_rate'] ?? 10.0);
                $tier['proportional_rate'] = [
                    'option_id'    => $reqOptId,
                    'option_name'  => $ctx->optionsMap[$reqOptId] ?? ('Option #' . $reqOptId),
                    'option_min'   => $reqOptMin,
                    'option_max'   => $optMax,
                    'base_rate'    => $baseRate,
                    'max_rate_pct' => self::computeProportionalMaxRate($baseRate, $reqOptMin, $optMax),
                ];
            } else {
                $tier['proportional_rate'] = null;
            }
        } else {
            $tier['sub_option_pool']   = [];
            $tier['main_option_pool']  = [];
            $tier['proportional_rate'] = null;
        }

        foreach ($tier['materials'] as &$mat) {
            if (!empty($mat['group']) || !empty($mat['tag'])) {
                $mat['item_name'] = (string) ($mat['label'] ?? $mat['group'] ?? $mat['tag']);
                $mat['icon_id']   = 0;
                continue;
            }
            $iid = (int) ($mat['item_id'] ?? -1);
            $recipeMetaIds[] = $iid;
            $mat['item_name'] = $ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid);
            $mat['icon_id']   = $ctx->itemsMap[$iid]['icon_id'] ?? 0;
        }
        unset($mat);

        foreach ($tier['results'] as &$res) {
            $iid = (int) ($res['item_id'] ?? -1);
            $recipeMetaIds[] = $iid;
            $res['item_name'] = !empty($res['label'])
                ? (string) $res['label']
                : ($ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid));
            $res['icon_id'] = $ctx->itemsMap[$iid]['icon_id'] ?? 0;

            if (isset($res['source_item_id']) && (int) $res['source_item_id'] >= 0) {
                $srcId = (int) $res['source_item_id'];
                $recipeMetaIds[] = $srcId;
                $res['source_item'] = [
                    'item_id' => $srcId,
                    'name'    => $ctx->itemsMap[$srcId]['name'] ?? ('Item #' . $srcId),
                    'icon_id' => $ctx->itemsMap[$srcId]['icon_id'] ?? 0,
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
                    $tpl = $ctx->optionsMap[$oid] ?? ('Option #' . $oid);
                    $fixedList[] = [
                        'id'        => $oid,
                        'mode'      => (string) ($op['mode'] ?? 'fixed'),
                        'formatted' => GuideService::formatOptionLabel($tpl, $op),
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
                        $tpl = $ctx->optionsMap[$oid] ?? ('Option #' . $oid);
                        $min = (int) ($op['min'] ?? 0);
                        $max = max($min, (int) ($op['max'] ?? $min));
                        $randList[] = [
                            'id'        => $oid,
                            'min'       => $min,
                            'max'       => $max,
                            'weight'    => max(1, (int) ($op['weight'] ?? 1)),
                            'formatted' => GuideService::formatOptionLabel($tpl, [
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

        return $tier;
    }

    /**
     * Tính tỉ lệ tối đa (%) cho cơ chế tăng tỉ lệ tuyến tính theo option:
     * min(100, (optMax / optMin) * baseRate), làm tròn 2 chữ số thập phân.
     */
    public static function computeProportionalMaxRate(float $baseRate, int $optMin, int $optMax): float
    {
        if ($baseRate <= 0.0 || $optMin <= 0 || $optMax <= 0) {
            return 0.0;
        }

        return round(min(100.0, ($optMax / $optMin) * $baseRate), 2);
    }

    /**
     * @return array<int, array{id: int, min: int, max: int, weight: int, formatted: string}>
     */
    private function hydrateOptionPool(mixed $rawPool, GuideHydrationContext $ctx): array
    {
        if (!is_array($rawPool)) {
            return [];
        }

        $out = [];
        foreach ($rawPool as $op) {
            if (!is_array($op) || !isset($op['id'])) {
                continue;
            }
            $oid = (int) $op['id'];
            $tpl = $ctx->optionsMap[$oid] ?? ('Option #' . $oid);
            $min = (int) ($op['min'] ?? 0);
            $max = max($min, (int) ($op['max'] ?? $min));
            $out[] = [
                'id'        => $oid,
                'min'       => $min,
                'max'       => $max,
                'weight'    => max(1, (int) ($op['weight'] ?? 1)),
                'formatted' => GuideService::formatOptionLabel($tpl, [
                    'mode' => 'fixed_range',
                    'min'  => $min,
                    'max'  => $max,
                ]),
            ];
        }

        return $out;
    }
}
