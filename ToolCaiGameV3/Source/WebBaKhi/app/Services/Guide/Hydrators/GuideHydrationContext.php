<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

/**
 * Ngữ cảnh dùng chung cho quy trình nạp theo batch (Collect -> Preload -> Hydrate)
 * giúp gom toàn bộ ID tham chiếu trên 1 bài cẩm nang và tránh hoàn toàn N+1 query.
 */
class GuideHydrationContext
{
    /** @var array<int, string> */
    public array $recipeCodes = [];

    /** @var array<int, int> */
    public array $bossIds = [];

    /** @var array<int, int> */
    public array $mapIds = [];

    /** @var array<int, int> */
    public array $shopIds = [];

    /** @var array<int, int> */
    public array $itemIds = [];

    /** @var array<int, int> */
    public array $npcIds = [];

    /** @var array<int, int> */
    public array $optionIds = [];

    /** @var array<int, array{id: int, name: string, icon_id: int}> */
    public array $itemsMap = [];

    /** @var array<int, string> */
    public array $npcsMap = [];

    /** @var array<int, string> */
    public array $mapsMap = [];

    /** @var array<int, string> */
    public array $optionsMap = [];

    public function addItemId(int $id): void
    {
        if ($id >= 0) {
            $this->itemIds[] = $id;
        }
    }

    public function addNpcId(int $id): void
    {
        if ($id >= 0) {
            $this->npcIds[] = $id;
        }
    }

    public function addMapId(int $id): void
    {
        if ($id >= 0) {
            $this->mapIds[] = $id;
        }
    }

    public function addOptionId(int $id): void
    {
        if ($id >= 0) {
            $this->optionIds[] = $id;
        }
    }

    public function loadSharedTemplates(PDO $pdo): void
    {
        $itemIds = array_values(array_unique(array_filter($this->itemIds, static fn (int $id): bool => $id >= 0)));
        if ($itemIds !== []) {
            $ph = implode(',', array_fill(0, count($itemIds), '?'));
            $stmt = $pdo->prepare("SELECT id, NAME AS name, icon_id FROM item_template WHERE id IN ({$ph})");
            $stmt->execute($itemIds);
            foreach ($stmt->fetchAll() ?: [] as $it) {
                $this->itemsMap[(int) $it['id']] = [
                    'id'      => (int) $it['id'],
                    'name'    => (string) $it['name'],
                    'icon_id' => (int) $it['icon_id'],
                ];
            }
        }

        $npcIds = array_values(array_unique(array_filter($this->npcIds, static fn (int $id): bool => $id >= 0)));
        if ($npcIds !== []) {
            $ph = implode(',', array_fill(0, count($npcIds), '?'));
            $stmt = $pdo->prepare("SELECT id, name FROM npc_template WHERE id IN ({$ph})");
            $stmt->execute($npcIds);
            foreach ($stmt->fetchAll() ?: [] as $n) {
                $this->npcsMap[(int) $n['id']] = (string) $n['name'];
            }
        }

        $mapIds = array_values(array_unique(array_filter($this->mapIds, static fn (int $id): bool => $id >= 0)));
        if ($mapIds !== []) {
            $ph = implode(',', array_fill(0, count($mapIds), '?'));
            $stmt = $pdo->prepare("SELECT id, NAME AS name FROM map_template WHERE id IN ({$ph})");
            $stmt->execute($mapIds);
            foreach ($stmt->fetchAll() ?: [] as $mp) {
                $this->mapsMap[(int) $mp['id']] = (string) $mp['name'];
            }
        }

        $optionIds = array_values(array_unique(array_filter($this->optionIds, static fn (int $id): bool => $id >= 0)));
        if ($optionIds !== []) {
            $ph = implode(',', array_fill(0, count($optionIds), '?'));
            $stmt = $pdo->prepare("SELECT id, NAME AS name FROM item_option_template WHERE id IN ({$ph})");
            $stmt->execute($optionIds);
            foreach ($stmt->fetchAll() ?: [] as $op) {
                $this->optionsMap[(int) $op['id']] = (string) $op['name'];
            }
        }
    }
}
