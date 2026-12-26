<?php

declare(strict_types=1);

namespace App\Services\Guide\Hydrators;

use PDO;

interface SectionHydratorInterface
{
    public function supports(string $type): bool;

    /**
     * @param array<string, mixed> $section
     */
    public function collect(array $section, GuideHydrationContext $ctx): void;

    public function preload(PDO $pdo, GuideHydrationContext $ctx): void;

    /**
     * @param array<string, mixed> $section
     * @return array<string, mixed>
     */
    public function hydrate(array $section, GuideHydrationContext $ctx): array;
}
