<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Repositories\GuideRepository;

class AdminRecipeRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query(
            'SELECT id, code, name, gold_cost, gem_cost, ruby_cost, success_rate,
                    materials_json, result_item_id, npc_id, map_id, extra_json, is_active, updated_at
             FROM combine_recipes
             ORDER BY id ASC'
        );

        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, code, name, gold_cost, gem_cost, ruby_cost, success_rate,
                    materials_json, result_item_id, npc_id, map_id, extra_json, is_active
             FROM combine_recipes
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public static function findByCode(string $code): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, code, name FROM combine_recipes WHERE code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO combine_recipes
                (code, name, gold_cost, gem_cost, ruby_cost, success_rate, materials_json, result_item_id, npc_id, map_id, extra_json, is_active)
             VALUES
                (:code, :name, :gold_cost, :gem_cost, :ruby_cost, :success_rate, :materials_json, :result_item_id, :npc_id, :map_id, :extra_json, :is_active)'
        );
        $stmt->execute($data);
        GuideRepository::forgetCache();

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $id;
        $stmt = $pdo->prepare(
            'UPDATE combine_recipes
             SET code = :code, name = :name, gold_cost = :gold_cost, gem_cost = :gem_cost, ruby_cost = :ruby_cost,
                 success_rate = :success_rate, materials_json = :materials_json, result_item_id = :result_item_id,
                 npc_id = :npc_id, map_id = :map_id, extra_json = :extra_json, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute($data);
        GuideRepository::forgetCache();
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
}
