<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Repositories\GuideRepository;

class AdminRecipeRepository
{
    public const RECIPE_TYPES = ['single', 'tiered', 'random_option', 'decompose', 'exchange'];

    /** @return array<int, array<string, mixed>> */
    public static function all(?string $groupCode = null, ?string $recipeType = null): array
    {
        $pdo = Database::getInstance();
        $sql = 'SELECT r.id, r.code, r.group_code, r.recipe_type, r.name, r.description,
                       r.npc_ids_json, r.map_ids_json, r.planet_filter, r.is_active, r.sort_order, r.updated_at,
                       (SELECT COUNT(*) FROM combine_recipe_tiers t WHERE t.recipe_id = r.id) AS tier_count
                FROM combine_recipes r';
        $conds = [];
        $params = [];
        if ($groupCode !== null && $groupCode !== '') {
            $conds[] = 'r.group_code = ?';
            $params[] = $groupCode;
        }
        if ($recipeType !== null && in_array($recipeType, self::RECIPE_TYPES, true)) {
            $conds[] = 'r.recipe_type = ?';
            $params[] = $recipeType;
        }
        if (!empty($conds)) {
            $sql .= ' WHERE ' . implode(' AND ', $conds);
        }
        $sql .= ' ORDER BY r.sort_order ASC, r.id ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    /** @return array<int, string> */
    public static function getGroups(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT DISTINCT group_code FROM combine_recipes ORDER BY group_code ASC');
        $out = [];
        foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $row) {
            $val = trim((string) ($row['group_code'] ?? ''));
            if ($val !== '') {
                $out[] = $val;
            }
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, code, group_code, recipe_type, name, description,
                    npc_ids_json, map_ids_json, planet_filter, requirements_json, is_active, sort_order
             FROM combine_recipes
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public static function findByIdWithTiers(int $id): ?array
    {
        $recipe = self::findById($id);
        if ($recipe === null) {
            return null;
        }
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, recipe_id, tier, label, gold_cost, gem_cost, ruby_cost, success_rate,
                    materials_json, results_json, fail_penalty_json, extra_json
             FROM combine_recipe_tiers
             WHERE recipe_id = ?
             ORDER BY tier ASC'
        );
        $stmt->execute([$id]);
        $recipe['tiers'] = $stmt->fetchAll() ?: [];

        return $recipe;
    }

    /** @return array<string, mixed>|null */
    public static function findByCode(string $code): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, code, name FROM combine_recipes WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $recipe
     * @param array<int, array<string, mixed>> $tiers
     */
    public static function createWithTiers(array $recipe, array $tiers): int
    {
        $id = Database::transaction(static function () use ($recipe, $tiers): int {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'INSERT INTO combine_recipes
                    (code, group_code, recipe_type, name, description, npc_ids_json, map_ids_json, planet_filter, requirements_json, is_active, sort_order)
                 VALUES
                    (:code, :group_code, :recipe_type, :name, :description, :npc_ids_json, :map_ids_json, :planet_filter, :requirements_json, :is_active, :sort_order)'
            );
            $stmt->execute($recipe);
            $recipeId = (int) $pdo->lastInsertId();

            self::replaceTiers($recipeId, $tiers);

            return $recipeId;
        });

        GuideRepository::forgetCache();

        return (int) $id;
    }

    /**
     * @param array<string, mixed> $recipe
     * @param array<int, array<string, mixed>> $tiers
     */
    public static function updateWithTiers(int $id, array $recipe, array $tiers): void
    {
        Database::transaction(static function () use ($id, $recipe, $tiers): void {
            $pdo = Database::getInstance();
            $recipe['id'] = $id;
            $stmt = $pdo->prepare(
                'UPDATE combine_recipes
                 SET code = :code, group_code = :group_code, recipe_type = :recipe_type,
                     name = :name, description = :description, npc_ids_json = :npc_ids_json,
                     map_ids_json = :map_ids_json, planet_filter = :planet_filter,
                     requirements_json = :requirements_json, is_active = :is_active, sort_order = :sort_order
                 WHERE id = :id'
            );
            $stmt->execute($recipe);

            self::replaceTiers($id, $tiers);
        });

        GuideRepository::forgetCache();
    }

    /** @param array<int, array<string, mixed>> $tiers */
    private static function replaceTiers(int $recipeId, array $tiers): void
    {
        $pdo = Database::getInstance();
        $del = $pdo->prepare('DELETE FROM combine_recipe_tiers WHERE recipe_id = ?');
        $del->execute([$recipeId]);

        $ins = $pdo->prepare(
            'INSERT INTO combine_recipe_tiers
                (recipe_id, tier, label, gold_cost, gem_cost, ruby_cost, success_rate,
                 materials_json, results_json, fail_penalty_json, extra_json)
             VALUES
                (:recipe_id, :tier, :label, :gold_cost, :gem_cost, :ruby_cost, :success_rate,
                 :materials_json, :results_json, :fail_penalty_json, :extra_json)'
        );
        foreach ($tiers as $t) {
            $t['recipe_id'] = $recipeId;
            $ins->execute($t);
        }
    }

    public static function toggleActive(int $id): ?int
    {
        $cur = self::findById($id);
        if ($cur === null) {
            return null;
        }
        $next = (int) ($cur['is_active'] ?? 0) === 1 ? 0 : 1;
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE combine_recipes SET is_active = ? WHERE id = ?');
        $stmt->execute([$next, $id]);
        GuideRepository::forgetCache();

        return $next;
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM combine_recipes WHERE id = ?');
        $stmt->execute([$id]);
        GuideRepository::forgetCache();

        return $stmt->rowCount() > 0;
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function getNpcOptions(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, name FROM npc_template ORDER BY id ASC');
        $out = [];
        foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
        }

        return $out;
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function getMapOptions(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, NAME AS name FROM map_template ORDER BY id ASC');
        $out = [];
        foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
        }

        return $out;
    }

    /** @return array<int, array{id: int, name: string}> */
    public static function getOptionTemplates(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query('SELECT id, NAME AS name FROM item_option_template ORDER BY id ASC');
        $out = [];
        foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
        }

        return $out;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, string>
     */
    public static function getItemNamesByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id >= 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $pdo = Database::getInstance();
        $ph = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $pdo->prepare("SELECT id, NAME AS name FROM item_template WHERE id IN ({$ph})");
        $stmt->execute($cleanIds);

        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $map[(int) $row['id']] = (string) $row['name'];
        }

        return $map;
    }
}
