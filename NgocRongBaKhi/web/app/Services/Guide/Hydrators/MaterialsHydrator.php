<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

class MaterialsHydrator implements SectionHydratorInterface
{
    public function supports(string $type): bool
    {
        return $type === 'materials';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (!is_array($section['items'] ?? null)) {
            return;
        }
        foreach ($section['items'] as $m) {
            if (is_array($m) && isset($m['item_id'])) {
                $ctx->addItemId((int) $m['item_id']);
            }
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        // Dữ liệu item_template được nạp chung ở GuideHydrationContext::loadSharedTemplates()
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        if (!is_array($section['items'] ?? null)) {
            return $section;
        }

        foreach ($section['items'] as &$mat) {
            if (!is_array($mat)) {
                continue;
            }
            if (!empty($mat['group'])) {
                $mat['item_name'] = (string) ($mat['label'] ?? $mat['group']);
                $mat['icon_id']   = 0;
                continue;
            }
            $iid = (int) ($mat['item_id'] ?? -1);
            $mat['item_name'] = $ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid);
            $mat['icon_id']   = $ctx->itemsMap[$iid]['icon_id'] ?? 0;
        }
        unset($mat);

        return $section;
    }
}
