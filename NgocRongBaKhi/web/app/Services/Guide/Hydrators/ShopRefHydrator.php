<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

class ShopRefHydrator implements SectionHydratorInterface
{
    /** @var array<int, array<string, mixed>> */
    private array $shopsById = [];

    public function supports(string $type): bool
    {
        return $type === 'shop_ref';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (isset($section['shop_id']) && (int) $section['shop_id'] > 0) {
            $ctx->shopIds[] = (int) $section['shop_id'];
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        $shopIds = array_values(array_unique($ctx->shopIds));
        if ($shopIds === []) {
            return;
        }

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
            $ctx->addNpcId((int) $s['npc_id']);
            $s['tabs'] = [];
            $this->shopsById[$sid] = $s;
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
            if (!isset($this->shopsById[$sid])) {
                continue;
            }
            $tabIds[] = $tid;
            $tb['items'] = [];
            $idx = count($this->shopsById[$sid]['tabs']);
            $this->shopsById[$sid]['tabs'][$idx] = $tb;
            $tabShopMap[$tid] = [$sid, $idx];
        }

        if ($tabIds !== []) {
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
                $ctx->addItemId((int) $si['temp_id']);
                [$sid, $tIdx] = $tabShopMap[$tid];
                $this->shopsById[$sid]['tabs'][$tIdx]['items'][] = $si;
            }
        }
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        $sid = (int) ($section['shop_id'] ?? 0);
        $shop = $this->shopsById[$sid] ?? null;

        if ($shop !== null) {
            $shop['npc_name'] = $ctx->npcsMap[(int) $shop['npc_id']] ?? ('NPC #' . (int) $shop['npc_id']);
            foreach ($shop['tabs'] as &$tab) {
                foreach ($tab['items'] as &$si) {
                    $iid = (int) $si['temp_id'];
                    $si['item_name'] = $ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid);
                    $si['icon_id']   = $ctx->itemsMap[$iid]['icon_id'] ?? 0;
                }
                unset($si);
            }
            unset($tab);
        }

        $section['shop'] = $shop;
        return $section;
    }
}
