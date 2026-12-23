<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use App\Core\Logger;
use App\Services\GuideService;
use PDO;
use Throwable;

class GuideRepository
{
    public const CACHE_CATEGORIES = 'guides:categories:active';
    private const CACHE_VERSION_KEY = 'guides:content_version';
    private const CACHE_TTL = 300;

    public static function contentVersion(): int
    {
        $ver = (new FileCache())->get(self::CACHE_VERSION_KEY, 1);
        return is_numeric($ver) ? max(1, (int) $ver) : 1;
    }

    /** @return array<int, array<string, mixed>> */
    public static function getActiveCategories(): array
    {
        try {
            $data = (new FileCache())->remember(self::CACHE_CATEGORIES, self::CACHE_TTL, static function (): array {
                $pdo = Database::getInstance();
                $stmt = $pdo->query(
                    'SELECT id, parent_id, slug, name, description, icon, sort_order
                     FROM guide_categories
                     WHERE is_active = 1
                     ORDER BY sort_order ASC, id ASC'
                );

                return $stmt ? ($stmt->fetchAll() ?: []) : [];
            });

            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::getActiveCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function searchGuides(
        string $keyword = '',
        string $categorySlug = '',
        int $page = 1,
        int $perPage = 12
    ): array {
        $page    = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset  = ($page - 1) * $perPage;
        $keyword = trim($keyword);
        $ascii   = GuideService::toAsciiSearch($keyword);

        $conditions = ["g.status = 'published'", 'g.is_active = 1'];
        $params = [];

        if ($categorySlug !== '') {
            $conditions[] = 'c.slug = ?';
            $params[] = $categorySlug;
        }

        if ($keyword !== '') {
            $escapedRaw   = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $escapedAscii = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $ascii);
            $conditions[] = "(g.title LIKE ? ESCAPE '\\\\' OR g.summary LIKE ? ESCAPE '\\\\' OR g.keywords LIKE ? ESCAPE '\\\\' OR g.search_text LIKE ? ESCAPE '\\\\')";
            $params[] = '%' . $escapedRaw . '%';
            $params[] = '%' . $escapedRaw . '%';
            $params[] = '%' . $escapedRaw . '%';
            $params[] = '%' . ($escapedAscii !== '' ? $escapedAscii : $escapedRaw) . '%';
        }

        $where = implode(' AND ', $conditions);

        try {
            $pdo = Database::getInstance();

            $cntStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM guides g
                 INNER JOIN guide_categories c ON c.id = g.category_id
                 WHERE {$where}"
            );
            $cntStmt->execute($params);
            $total = (int) $cntStmt->fetchColumn();

            $orderSql = 'g.is_pinned DESC, g.sort_order ASC, g.id DESC';
            $orderParams = [];
            if ($keyword !== '') {
                $escapedRaw = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
                $orderSql = "g.is_pinned DESC, (CASE WHEN g.title LIKE ? ESCAPE '\\\\' THEN 0 ELSE 1 END) ASC, g.sort_order ASC, g.id DESC";
                $orderParams[] = '%' . $escapedRaw . '%';
            }

            $sql = "SELECT g.id, g.category_id, g.slug, g.title, g.summary, g.keywords, g.is_pinned, g.updated_at,
                           c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon
                    FROM guides g
                    INNER JOIN guide_categories c ON c.id = g.category_id
                    WHERE {$where}
                    ORDER BY {$orderSql}
                    LIMIT ? OFFSET ?";
            $stmt = $pdo->prepare($sql);
            $idx = 1;
            foreach (array_merge($params, $orderParams) as $val) {
                $stmt->bindValue($idx++, $val, PDO::PARAM_STR);
            }
            $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
            $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'items' => $stmt->fetchAll() ?: [],
                'total' => $total,
            ];
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::searchGuides error: ' . $e->getMessage());
            return ['items' => [], 'total' => 0];
        }
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "SELECT g.id, g.category_id, g.slug, g.title, g.summary, g.keywords,
                        g.meta_json, g.sections_json, g.schema_version, g.is_pinned, g.updated_at,
                        c.name AS category_name, c.slug AS category_slug
                 FROM guides g
                 INNER JOIN guide_categories c ON c.id = g.category_id
                 WHERE g.slug = ? AND g.status = 'published' AND g.is_active = 1
                 LIMIT 1"
            );
            $stmt->execute([$slug]);
            $row = $stmt->fetch();

            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::findBySlug error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Danh sách slug bài hướng dẫn đang hiển thị cho sitemap.xml.
     *
     * @return array<int, array{slug: string, updated_at: string}>
     */
    public static function listPublishedSlugsForSitemap(int $limit = 1000): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "SELECT slug, updated_at
                 FROM guides
                 WHERE status = 'published' AND is_active = 1
                 ORDER BY updated_at DESC, id DESC
                 LIMIT ?"
            );
            $stmt->bindValue(1, max(1, min(5000, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            $out = [];
            foreach ($stmt->fetchAll() ?: [] as $row) {
                $slug = trim((string) ($row['slug'] ?? ''));
                if ($slug !== '') {
                    $out[] = [
                        'slug'       => $slug,
                        'updated_at' => (string) ($row['updated_at'] ?? ''),
                    ];
                }
            }
            return $out;
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::listPublishedSlugsForSitemap error: ' . $e->getMessage());
            return [];
        }
    }

    public static function forgetCache(): void
    {
        $cache = new FileCache();
        $cache->forget(self::CACHE_CATEGORIES);
        $nextVersion = max(time(), self::contentVersion() + 1);
        $cache->set(self::CACHE_VERSION_KEY, $nextVersion, 0);
    }
}
