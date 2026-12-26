<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

class TableHydrator implements SectionHydratorInterface
{
    public function supports(string $type): bool
    {
        return $type === 'table';
    }

    public function collect(array $section, GuideHydrationContext $ctx): void
    {
        if (!is_array($section['rows'] ?? null)) {
            return;
        }
        foreach ($section['rows'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $cell) {
                if (is_string($cell) && preg_match_all('/\[item:(\d+)\]/', $cell, $matches) > 0) {
                    foreach ($matches[1] as $matchedId) {
                        $ctx->addItemId((int) $matchedId);
                    }
                }
            }
        }
    }

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void
    {
        // Dữ liệu item_template được nạp chung ở GuideHydrationContext::loadSharedTemplates()
    }

    public function hydrate(array $section, GuideHydrationContext $ctx): array
    {
        if (!is_array($section['rows'] ?? null)) {
            return $section;
        }

        $hydratedRows = [];
        foreach ($section['rows'] as $row) {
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
                            $iconId = (int) ($ctx->itemsMap[$iid]['icon_id'] ?? 0);
                            $itemName = (string) ($ctx->itemsMap[$iid]['name'] ?? ('Item #' . $iid));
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

        $section['hydrated_rows'] = $hydratedRows;
        return $section;
    }
}
