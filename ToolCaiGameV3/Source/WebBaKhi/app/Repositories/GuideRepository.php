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
    public const CACHE_PUBLIC_ICONS = 'guides:public_icons';
    private const CACHE_TTL = 300;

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

    /** @return array<int, array<string, mixed>> */
    public static function getRelatedGuides(int $categoryId, int $excludeId, int $limit = 4): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "SELECT id, slug, title, summary
                 FROM guides
                 WHERE category_id = ? AND id <> ? AND status = 'published' AND is_active = 1
                 ORDER BY is_pinned DESC, sort_order ASC, id DESC
                 LIMIT ?"
            );
            $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(2, $excludeId, PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::getRelatedGuides error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Allowlist icon vật phẩm xuất hiện trong combine_recipe_tiers và guides công khai.
     *
     * @return array<int, bool>
     */
    public static function getPublicIconIds(): array
    {
        try {
            $data = (new FileCache())->remember(self::CACHE_PUBLIC_ICONS, self::CACHE_TTL, static function (): array {
                $pdo = Database::getInstance();
                $itemIds = [];
                $bossIds = [];
                $mapIds  = [];
                $shopIds = [];

                $rStmt = $pdo->query(
                    'SELECT r.requirements_json, t.materials_json, t.results_json, t.extra_json
                     FROM combine_recipe_tiers t
                     INNER JOIN combine_recipes r ON r.id = t.recipe_id
                     WHERE r.is_active = 1'
                );
                foreach ($rStmt ? ($rStmt->fetchAll() ?: []) : [] as $r) {
                    $req = json_decode((string) ($r['requirements_json'] ?? 'null'), true);
                    if (is_array($req)) {
                        foreach (GuideService::extractRequirementItemIds($req) as $reqItemId) {
                            $itemIds[] = $reqItemId;
                        }
                    }
                    $extra = json_decode((string) ($r['extra_json'] ?? 'null'), true);
                    if (is_array($extra) && isset($extra['protect_stone_id']) && is_numeric($extra['protect_stone_id'])) {
                        $itemIds[] = (int) $extra['protect_stone_id'];
                    }
                    $mats = json_decode((string) ($r['materials_json'] ?? '[]'), true);
                    if (is_array($mats)) {
                        foreach ($mats as $m) {
                            if (is_array($m) && isset($m['item_id'])) {
                                $itemIds[] = (int) $m['item_id'];
                            }
                        }
                    }
                    $res = json_decode((string) ($r['results_json'] ?? '[]'), true);
                    if (is_array($res)) {
                        foreach ($res as $rv) {
                            if (!is_array($rv)) {
                                continue;
                            }
                            if (isset($rv['item_id'])) {
                                $itemIds[] = (int) $rv['item_id'];
                            }
                            if (isset($rv['source_item_id'])) {
                                $itemIds[] = (int) $rv['source_item_id'];
                            }
                        }
                    }
                }

                $gStmt = $pdo->query("SELECT sections_json FROM guides WHERE status = 'published' AND is_active = 1");
                foreach ($gStmt ? ($gStmt->fetchAll() ?: []) : [] as $g) {
                    $secs = json_decode((string) ($g['sections_json'] ?? '[]'), true);
                    if (!is_array($secs)) {
                        continue;
                    }
                    foreach ($secs as $sec) {
                        if (!is_array($sec)) {
                            continue;
                        }
                        $type = (string) ($sec['type'] ?? '');
                        if ($type === 'materials' && is_array($sec['items'] ?? null)) {
                            foreach ($sec['items'] as $m) {
                                if (is_array($m) && isset($m['item_id'])) {
                                    $itemIds[] = (int) $m['item_id'];
                                }
                            }
                        } elseif ($type === 'boss_ref' && isset($sec['boss_id'])) {
                            $bossIds[] = (int) $sec['boss_id'];
                        } elseif ($type === 'map_drop_ref' && isset($sec['map_id'])) {
                            $mapIds[] = (int) $sec['map_id'];
                        } elseif ($type === 'shop_ref' && isset($sec['shop_id'])) {
                            $shopIds[] = (int) $sec['shop_id'];
                        } elseif ($type === 'table' && is_array($sec['rows'] ?? null)) {
                            foreach ($sec['rows'] as $row) {
                                if (!is_array($row)) {
                                    continue;
                                }
                                foreach ($row as $cell) {
                                    if (is_string($cell) && preg_match_all('/\[item:(\d+)\]/', $cell, $matches) > 0) {
                                        foreach ($matches[1] as $matchedId) {
                                            $itemIds[] = (int) $matchedId;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                if (!empty($bossIds)) {
                    $bossIds = array_values(array_unique($bossIds));
                    $ph = implode(',', array_fill(0, count($bossIds), '?'));
                    $bStmt = $pdo->prepare("SELECT item_id FROM boss_drop_template WHERE boss_id IN ({$ph}) AND is_active = 1");
                    $bStmt->execute($bossIds);
                    foreach ($bStmt->fetchAll() ?: [] as $row) {
                        $itemIds[] = (int) $row['item_id'];
                    }
                }

                if (!empty($mapIds)) {
                    $mapIds = array_values(array_unique($mapIds));
                    $ph = implode(',', array_fill(0, count($mapIds), '?'));
                    $mStmt = $pdo->prepare("SELECT item_id FROM mob_drop_template WHERE map_id IN ({$ph}) AND is_active = 1");
                    $mStmt->execute($mapIds);
                    foreach ($mStmt->fetchAll() ?: [] as $row) {
                        $itemIds[] = (int) $row['item_id'];
                    }
                }

                if (!empty($shopIds)) {
                    $shopIds = array_values(array_unique($shopIds));
                    $ph = implode(',', array_fill(0, count($shopIds), '?'));
                    $sStmt = $pdo->prepare(
                        "SELECT ishop.temp_id
                         FROM item_shop ishop
                         INNER JOIN tab_shop ts ON ts.id = ishop.tab_id
                         INNER JOIN shop s ON s.id = ts.shop_id
                         WHERE s.id IN ({$ph}) AND s.is_active = 1 AND ts.is_active = 1 AND ishop.is_sell = 1"
                    );
                    $sStmt->execute($shopIds);
                    foreach ($sStmt->fetchAll() ?: [] as $row) {
                        $itemIds[] = (int) $row['temp_id'];
                    }
                }

                $itemIds = array_values(array_unique(array_filter($itemIds, static fn (int $id): bool => $id >= 0)));
                if (empty($itemIds)) {
                    return [];
                }

                $ph = implode(',', array_fill(0, count($itemIds), '?'));
                $iStmt = $pdo->prepare("SELECT DISTINCT icon_id FROM item_template WHERE id IN ({$ph}) AND icon_id > 0");
                $iStmt->execute($itemIds);
                $icons = [];
                foreach ($iStmt->fetchAll() ?: [] as $row) {
                    $icons[(int) $row['icon_id']] = true;
                }

                return $icons;
            });

            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            Logger::warning('GuideRepository::getPublicIconIds error: ' . $e->getMessage());
            return [];
        }
    }

    public static function forgetCache(): void
    {
        $cache = new FileCache();
        $cache->forget(self::CACHE_CATEGORIES);
        $cache->forget(self::CACHE_PUBLIC_ICONS);
    }
}
