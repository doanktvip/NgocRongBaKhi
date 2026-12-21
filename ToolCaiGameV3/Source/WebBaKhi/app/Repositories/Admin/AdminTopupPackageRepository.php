<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Repositories\TopupRepository;

class AdminTopupPackageRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query(
            'SELECT id, name, vnd_cost, hong_ngoc, badge, sort_order, is_active, created_at, updated_at
             FROM hong_ngoc_packages
             ORDER BY sort_order ASC, vnd_cost ASC, id ASC'
        );

        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, name, vnd_cost, hong_ngoc, badge, sort_order, is_active
             FROM hong_ngoc_packages
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param array{name: string, vnd_cost: int, hong_ngoc: int, badge: ?string, sort_order: int, is_active: int} $data */
    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO hong_ngoc_packages (name, vnd_cost, hong_ngoc, badge, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['name'],
            $data['vnd_cost'],
            $data['hong_ngoc'],
            $data['badge'],
            $data['sort_order'],
            $data['is_active'],
        ]);
        TopupRepository::forgetPackagesCache();

        return (int) $pdo->lastInsertId();
    }

    /** @param array{name: string, vnd_cost: int, hong_ngoc: int, badge: ?string, sort_order: int, is_active: int} $data */
    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE hong_ngoc_packages
             SET name = ?, vnd_cost = ?, hong_ngoc = ?, badge = ?, sort_order = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['name'],
            $data['vnd_cost'],
            $data['hong_ngoc'],
            $data['badge'],
            $data['sort_order'],
            $data['is_active'],
            $id,
        ]);
        TopupRepository::forgetPackagesCache();

        return $stmt->rowCount() >= 0;
    }

    public static function toggleActive(int $id): ?int
    {
        $pdo = Database::getInstance();
        $cur = self::findById($id);
        if ($cur === null) {
            return null;
        }
        $next = (int) ($cur['is_active'] ?? 0) === 1 ? 0 : 1;
        $stmt = $pdo->prepare('UPDATE hong_ngoc_packages SET is_active = ? WHERE id = ?');
        $stmt->execute([$next, $id]);
        TopupRepository::forgetPackagesCache();

        return $next;
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM hong_ngoc_packages WHERE id = ?');
        $stmt->execute([$id]);
        TopupRepository::forgetPackagesCache();

        return $stmt->rowCount() > 0;
    }
}
