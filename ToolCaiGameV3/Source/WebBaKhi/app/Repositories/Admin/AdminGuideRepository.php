<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use App\Repositories\GuideRepository;

class AdminGuideRepository
{
    /** @return array<int, array<string, mixed>> */
    public static function allCategories(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query(
            'SELECT c.id, c.slug, c.name, c.icon, c.sort_order, c.is_active,
                    (SELECT COUNT(*) FROM guides g WHERE g.category_id = c.id) AS guide_count
             FROM guide_categories c
             ORDER BY c.sort_order ASC, c.id ASC'
        );

        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    /** @return array<string, mixed>|null */
    public static function findCategory(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, slug, name, icon, sort_order, is_active FROM guide_categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @param array{slug: string, name: string, icon: string, sort_order: int, is_active: int} $data */
    public static function createCategory(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO guide_categories (slug, name, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$data['slug'], $data['name'], $data['icon'], $data['sort_order'], $data['is_active']]);
        GuideRepository::forgetCache();

        return (int) $pdo->lastInsertId();
    }

    /** @param array{slug: string, name: string, icon: string, sort_order: int, is_active: int} $data */
    public static function updateCategory(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE guide_categories SET slug = ?, name = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$data['slug'], $data['name'], $data['icon'], $data['sort_order'], $data['is_active'], $id]);
        GuideRepository::forgetCache();
    }

    public static function deleteCategory(int $id): bool
    {
        $pdo = Database::getInstance();
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM guides WHERE category_id = ?');
        $cnt->execute([$id]);
        if ((int) $cnt->fetchColumn() > 0) {
            return false;
        }
        $stmt = $pdo->prepare('DELETE FROM guide_categories WHERE id = ?');
        $stmt->execute([$id]);
        GuideRepository::forgetCache();

        return $stmt->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public static function allGuides(): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query(
            'SELECT g.id, g.category_id, g.slug, g.title, g.summary, g.views, g.is_pinned, g.is_active, g.sort_order, g.updated_at,
                    c.name AS category_name
             FROM guides g
             LEFT JOIN guide_categories c ON c.id = g.category_id
             ORDER BY g.is_pinned DESC, g.sort_order ASC, g.id DESC'
        );

        return $stmt ? ($stmt->fetchAll() ?: []) : [];
    }

    /** @return array<string, mixed>|null */
    public static function findGuide(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, category_id, slug, title, summary, keywords, search_text, meta_json, sections_json, views, is_pinned, is_active, sort_order
             FROM guides
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function slugExists(string $slug, int $excludeId = 0): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id FROM guides WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $excludeId]);

        return (bool) $stmt->fetch();
    }

    /** @param array<string, mixed> $data */
    public static function createGuide(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO guides
                (category_id, slug, title, summary, keywords, search_text, meta_json, sections_json, is_pinned, is_active, sort_order)
             VALUES
                (:category_id, :slug, :title, :summary, :keywords, :search_text, :meta_json, :sections_json, :is_pinned, :is_active, :sort_order)'
        );
        $stmt->execute($data);
        GuideRepository::forgetCache();

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function updateGuide(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $data['id'] = $id;
        $stmt = $pdo->prepare(
            'UPDATE guides
             SET category_id = :category_id, slug = :slug, title = :title, summary = :summary, keywords = :keywords,
                 search_text = :search_text, meta_json = :meta_json, sections_json = :sections_json,
                 is_pinned = :is_pinned, is_active = :is_active, sort_order = :sort_order
             WHERE id = :id'
        );
        $stmt->execute($data);
        GuideRepository::forgetCache();
    }

    public static function toggleGuideActive(int $id): ?int
    {
        $cur = self::findGuide($id);
        if ($cur === null) {
            return null;
        }
        $next = (int) ($cur['is_active'] ?? 0) === 1 ? 0 : 1;
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE guides SET is_active = ? WHERE id = ?');
        $stmt->execute([$next, $id]);
        GuideRepository::forgetCache();

        return $next;
    }

    public static function deleteGuide(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM guides WHERE id = ?');
        $stmt->execute([$id]);
        GuideRepository::forgetCache();

        return $stmt->rowCount() > 0;
    }

    public static function cloneGuide(int $id): ?int
    {
        $src = self::findGuide($id);
        if ($src === null) {
            return null;
        }

        $baseSlug = (string) $src['slug'] . '-copy';
        $slug = $baseSlug;
        $i = 2;
        while (self::slugExists($slug)) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return self::createGuide([
            'category_id'   => (int) $src['category_id'],
            'slug'          => $slug,
            'title'         => (string) $src['title'] . ' (Bản sao)',
            'summary'       => (string) $src['summary'],
            'keywords'      => (string) ($src['keywords'] ?? ''),
            'search_text'   => (string) $src['search_text'],
            'meta_json'     => $src['meta_json'],
            'sections_json' => (string) $src['sections_json'],
            'is_pinned'     => 0,
            'is_active'     => 0,
            'sort_order'    => (int) $src['sort_order'] + 1,
        ]);
    }
}
