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
        $tokens  = GuideService::extractSearchTokens($keyword, 8);

        $baseConditions = ["g.status = 'published'", 'g.is_active = 1'];
        /** @var array<int, array{0: int|string, 1: int}> $baseParams */
        $baseParams = [];

        if ($categorySlug !== '') {
            $baseConditions[] = 'c.slug = ?';
            $baseParams[] = [$categorySlug, PDO::PARAM_STR];
        }

        try {
            $pdo = Database::getInstance();

            $conditions = $baseConditions;
            $whereParams = $baseParams;

            if ($keyword !== '') {
                $likeRaw   = '%' . self::escapeLike($keyword) . '%';
                $likeAscii = '%' . self::escapeLike($ascii !== '' ? $ascii : $keyword) . '%';

                $exactPhraseSql = "(g.title LIKE ? ESCAPE '\\\\' OR g.summary LIKE ? ESCAPE '\\\\' OR g.keywords LIKE ? ESCAPE '\\\\' OR g.search_text LIKE ? ESCAPE '\\\\')";
                $exactPhraseParams = [
                    [$likeRaw, PDO::PARAM_STR],
                    [$likeRaw, PDO::PARAM_STR],
                    [$likeRaw, PDO::PARAM_STR],
                    [$likeAscii, PDO::PARAM_STR],
                ];

                if ($tokens !== []) {
                    $tokenClauses = [];
                    $tokenParams = [];
                    foreach ($tokens as $tok) {
                        $tokenClauses[] = "g.search_text LIKE ? ESCAPE '\\\\'";
                        $tokenParams[] = ['%' . self::escapeLike($tok) . '%', PDO::PARAM_STR];
                    }
                    $conditions[] = "({$exactPhraseSql} OR (" . implode(' AND ', $tokenClauses) . '))';
                    $whereParams = array_merge($whereParams, $exactPhraseParams, $tokenParams);
                } else {
                    $conditions[] = $exactPhraseSql;
                    $whereParams = array_merge($whereParams, $exactPhraseParams);
                }
            }

            $where = implode(' AND ', $conditions);
            $total = self::countMatchingGuides($pdo, $where, $whereParams);

            // Fallback khi AND toàn bộ token ra 0 kết quả và có >= 2 token -> yêu cầu khớp ít nhất ceil(N/2) token
            if ($total === 0 && $keyword !== '' && count($tokens) >= 2) {
                $conditions = $baseConditions;
                $whereParams = $baseParams;
                $sumClauses = [];
                foreach ($tokens as $tok) {
                    $sumClauses[] = "(CASE WHEN g.search_text LIKE ? ESCAPE '\\\\' THEN 1 ELSE 0 END)";
                    $whereParams[] = ['%' . self::escapeLike($tok) . '%', PDO::PARAM_STR];
                }
                $conditions[] = '(' . implode(' + ', $sumClauses) . ') >= ?';
                $whereParams[] = [GuideService::minMatchTokens(count($tokens)), PDO::PARAM_INT];

                $where = implode(' AND ', $conditions);
                $total = self::countMatchingGuides($pdo, $where, $whereParams);
            }

            if ($total === 0) {
                return ['items' => [], 'total' => 0];
            }

            $selectExtra = '';
            /** @var array<int, array{0: int|string, 1: int}> $selectParams */
            $selectParams = [];
            $orderSql = 'g.is_pinned DESC, g.sort_order ASC, g.id DESC';

            if ($keyword !== '') {
                $likeRaw   = '%' . self::escapeLike($keyword) . '%';
                $likeAscii = '%' . self::escapeLike($ascii !== '' ? $ascii : $keyword) . '%';

                $scoreParts = [
                    "(CASE WHEN g.title LIKE ? ESCAPE '\\\\' THEN 100 ELSE 0 END)",
                    "(CASE WHEN g.keywords LIKE ? ESCAPE '\\\\' THEN 80 ELSE 0 END)",
                    "(CASE WHEN g.summary LIKE ? ESCAPE '\\\\' THEN 40 ELSE 0 END)",
                    "(CASE WHEN g.search_text LIKE ? ESCAPE '\\\\' THEN 30 ELSE 0 END)",
                ];
                $selectParams[] = [$likeRaw, PDO::PARAM_STR];
                $selectParams[] = [$likeRaw, PDO::PARAM_STR];
                $selectParams[] = [$likeRaw, PDO::PARAM_STR];
                $selectParams[] = [$likeAscii, PDO::PARAM_STR];

                foreach ($tokens as $tok) {
                    $likeTok = '%' . self::escapeLike($tok) . '%';
                    $scoreParts[] = "(CASE WHEN g.title LIKE ? ESCAPE '\\\\' THEN 20 ELSE 0 END)";
                    $scoreParts[] = "(CASE WHEN g.keywords LIKE ? ESCAPE '\\\\' THEN 15 ELSE 0 END)";
                    $selectParams[] = [$likeTok, PDO::PARAM_STR];
                    $selectParams[] = [$likeTok, PDO::PARAM_STR];
                }

                $selectExtra = ', (' . implode(' + ', $scoreParts) . ') AS relevance_score';
                $orderSql = 'relevance_score DESC, g.is_pinned DESC, g.sort_order ASC, g.id DESC';
            }

            $sql = "SELECT g.id, g.category_id, g.slug, g.title, g.summary, g.keywords, g.is_pinned, g.updated_at,
                           c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon{$selectExtra}
                    FROM guides g
                    INNER JOIN guide_categories c ON c.id = g.category_id
                    WHERE {$where}
                    ORDER BY {$orderSql}
                    LIMIT ? OFFSET ?";
            $stmt = $pdo->prepare($sql);
            $idx = 1;
            foreach (array_merge($selectParams, $whereParams) as [$val, $type]) {
                $stmt->bindValue($idx++, $val, $type);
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

    /**
     * @param array<int, array{0: int|string, 1: int}> $params
     */
    private static function countMatchingGuides(PDO $pdo, string $where, array $params): int
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM guides g
             INNER JOIN guide_categories c ON c.id = g.category_id
             WHERE {$where}"
        );
        foreach ($params as $i => [$val, $type]) {
            $stmt->bindValue($i + 1, $val, $type);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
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
