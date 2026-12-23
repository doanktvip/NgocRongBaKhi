<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

class BossRefHydrator implements SectionHydratorInterface
{
    /** @var array<int, array<string, mixed>> */
    private array $bossesById = [];

    /** @var array<int, array<int, array<string, mixed>>> */
    private array $bossDropsByBoss = [];

    public function supports(string $type): bool
    {
        return $type === 'boss_ref';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (isset($section['boss_id'])) {
            $ctx->bossIds[] = (int) $section['boss_id'];
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        $bossIds = array_values(array_unique($ctx->bossIds));
        if ($bossIds === []) {
            return;
        }

        $ph = implode(',', array_fill(0, count($bossIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, code, name, hp, damage, seconds_rest, map_join_json, is_active
             FROM boss_template
             WHERE id IN ({$ph})"
        );
        $stmt->execute($bossIds);
        foreach ($stmt->fetchAll() ?: [] as $b) {
            $this->bossesById[(int) $b['id']] = $b;
        }

        $dStmt = $pdo->prepare(
            "SELECT id, boss_id, group_code, item_id, quantity_min, quantity_max, rate_pct, note
             FROM boss_drop_template
             WHERE boss_id IN ({$ph}) AND is_active = 1
             ORDER BY boss_id ASC, group_code ASC, rate_pct DESC"
        );
        $dStmt->execute($bossIds);
        foreach ($dStmt->fetchAll() ?: [] as $d) {
            $ctx->addItemId((int) $d['item_id']);
            $this->bossDropsByBoss[(int) $d['boss_id']][] = $d;
        }
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        $bid = (int) ($section['boss_id'] ?? 0);
        $drops = $this->bossDropsByBoss[$bid] ?? [];
        foreach ($drops as &$d) {
            $iid = (int) $d['item_id'];
            $d['item_name'] = $ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid);
            $d['icon_id']   = $ctx->itemsMap[$iid]['icon_id'] ?? 0;
        }
        unset($d);

        $section['boss'] = $this->bossesById[$bid] ?? null;
        $section['drops'] = $drops;

        return $section;
    }
}
