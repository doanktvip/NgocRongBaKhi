<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

class MapDropRefHydrator implements SectionHydratorInterface
{
    /** @var array<int, int> */
    private array $dropMapIds = [];

    /** @var array<int, array<int, array<string, mixed>>> */
    private array $mapDropsByMap = [];

    public function supports(string $type): bool
    {
        return $type === 'map_drop_ref';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (isset($section['map_id'])) {
            $mid = (int) $section['map_id'];
            if ($mid >= 0) {
                $this->dropMapIds[] = $mid;
                $ctx->addMapId($mid);
            }
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        $mapIds = array_values(array_unique($this->dropMapIds));
        if ($mapIds === []) {
            return;
        }

        $ph = implode(',', array_fill(0, count($mapIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, map_id, mob_id, group_code, item_id, quantity_min, quantity_max, rate_pct, note
             FROM mob_drop_template
             WHERE map_id IN ({$ph}) AND is_active = 1
             ORDER BY map_id ASC, group_code ASC, rate_pct DESC"
        );
        $stmt->execute($mapIds);
        foreach ($stmt->fetchAll() ?: [] as $md) {
            $ctx->addItemId((int) $md['item_id']);
            $this->mapDropsByMap[(int) $md['map_id']][] = $md;
        }
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        $mid = (int) ($section['map_id'] ?? -1);
        $drops = $this->mapDropsByMap[$mid] ?? [];
        foreach ($drops as &$d) {
            $iid = (int) $d['item_id'];
            $d['item_name'] = $ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid);
            $d['icon_id']   = $ctx->itemsMap[$iid]['icon_id'] ?? 0;
        }
        unset($d);

        $section['map_name'] = $ctx->mapsMap[$mid] ?? ('Map #' . $mid);
        $section['drops'] = $drops;

        return $section;
    }
}
