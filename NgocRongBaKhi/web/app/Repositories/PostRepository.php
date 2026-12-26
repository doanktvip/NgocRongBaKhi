<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\FileCache;
use App\Core\Logger;
use PDO;

class PostRepository
{
    public const CATEGORIES = [
        0 => 'Thông báo',
        1 => 'Hướng dẫn',
        2 => 'Sự kiện',
        3 => 'Báo lỗi',
        4 => 'Giao lưu',
    ];

    private static ?bool $hasEditedAtCol = null;

    public static function categoryLabel(int $category): string
    {
        return self::CATEGORIES[$category] ?? 'Khác';
    }

    private static function hasEditedAtColumn(): bool
    {
        if (self::$hasEditedAtCol !== null) {
            return self::$hasEditedAtCol;
        }
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query("SHOW COLUMNS FROM posts LIKE 'edited_at'");
            self::$hasEditedAtCol = $stmt !== false && $stmt->fetch() !== false;
        } catch (\Throwable $e) {
            Logger::warning('PostRepository::hasEditedAtColumn fallback: ' . $e->getMessage());
            self::$hasEditedAtCol = false;
        }
        return self::$hasEditedAtCol;
    }

    /**
     * Phiên bản có cache dành cho trang chủ (không filter/keyword), chống cache stampede.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginatePublishedCached(int $page, int $perPage = 6, int $ttl = 30): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $cacheKey = "home_posts_p{$page}_pp{$perPage}";

        $result = (new FileCache())->remember($cacheKey, max(0, $ttl), static function () use ($page, $perPage): array {
            return self::paginatePublished($page, $perPage);
        });

        return is_array($result) && isset($result['items'], $result['total'])
            ? $result
            : ['items' => [], 'total' => 0];
    }

    /**
     * Danh sách ID bài viết diễn đàn đang hiển thị cho sitemap.xml.
     *
     * @return array<int, array{id: int, created_at: string}>
     */
    public static function listPublishedIdsForSitemap(int $limit = 1000): array
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'SELECT id, created_at
                 FROM posts
                 WHERE trangthai = 0
                 ORDER BY id DESC
                 LIMIT ?'
            );
            $stmt->bindValue(1, max(1, min(5000, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            $out = [];
            foreach ($stmt->fetchAll() ?: [] as $row) {
                $out[] = [
                    'id'         => (int) ($row['id'] ?? 0),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function forgetHomeCache(int $perPage = 6): void
    {
        $cache = new FileCache();
        foreach ([1, 2, 3] as $p) {
            $cache->forget("home_posts_p{$p}_pp{$perPage}");
        }
        $homeCfg = max(1, (int) config('pagination.home_per_page', 6));
        if ($homeCfg !== $perPage) {
            foreach ([1, 2, 3] as $p) {
                $cache->forget("home_posts_p{$p}_pp{$homeCfg}");
            }
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public static function paginatePublished(
        int $page,
        int $perPage = 10,
        ?int $category = null,
        string $keyword = '',
        string $sort = 'latest'
    ): array {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = 'WHERE p.trangthai = 0';
        $params = [];
        if ($category !== null && array_key_exists($category, self::CATEGORIES)) {
            $where .= ' AND p.theloai = ?';
            $params[] = [$category, PDO::PARAM_INT];
        }

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $where .= " AND (p.tieude LIKE ? ESCAPE '\\\\' OR p.noidung LIKE ? ESCAPE '\\\\')";
            $like = '%' . $escaped . '%';
            $params[] = [$like, PDO::PARAM_STR];
            $params[] = [$like, PDO::PARAM_STR];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p {$where}");
        foreach ($params as $i => [$val, $type]) {
            $countStmt->bindValue($i + 1, $val, $type);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        if ($total === 0) {
            return ['items' => [], 'total' => 0];
        }

        // Tránh correlated subquery chạy N lần: chỉ đếm comment 1 lần duy nhất cho các bài viết trên trang (hoặc JOIN khi sort theo comment)
        $needsCommentJoin = in_array($sort, ['popular', 'most_commented'], true);
        $editedSelect = self::hasEditedAtColumn() ? 'p.edited_at' : 'NULL AS edited_at';

        if ($needsCommentJoin) {
            $orderBy = match ($sort) {
                'popular' => 'p.ghimbai DESC, (p.likes + COALESCE(cc.cnt, 0) * 2) DESC, p.id DESC',
                default => 'p.ghimbai DESC, COALESCE(cc.cnt, 0) DESC, p.id DESC',
            };

            $sql = "SELECT p.id, p.account_id, p.player_id, p.tieude, p.noidung, p.theloai,
                           p.ghimbai, p.image, p.likes, p.created_at, {$editedSelect},
                           a.username, a.is_admin,
                           COALESCE(cc.cnt, 0) AS comment_count
                    FROM posts p
                    INNER JOIN account a ON a.id = p.account_id
                    LEFT JOIN (
                        SELECT post_id, COUNT(*) AS cnt
                        FROM comments
                        GROUP BY post_id
                    ) cc ON cc.post_id = p.id
                    {$where}
                    ORDER BY {$orderBy}
                    LIMIT ? OFFSET ?";
        } else {
            $sql = "SELECT p.id, p.account_id, p.player_id, p.tieude, p.noidung, p.theloai,
                           p.ghimbai, p.image, p.likes, p.created_at, {$editedSelect},
                           a.username, a.is_admin,
                           0 AS comment_count
                    FROM posts p
                    INNER JOIN account a ON a.id = p.account_id
                    {$where}
                    ORDER BY p.ghimbai DESC, p.id DESC
                    LIMIT ? OFFSET ?";
        }

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as [$val, $type]) {
            $stmt->bindValue($idx++, $val, $type);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll() ?: [];

        // Batched COUNT(*) cho đúng những post_id xuất hiện trên trang hiện tại
        if (!$needsCommentJoin && $items !== []) {
            $postIds = array_map(static fn (array $r): int => (int) $r['id'], $items);
            $placeholders = implode(',', array_fill(0, count($postIds), '?'));
            $cntStmt = $pdo->prepare(
                "SELECT post_id, COUNT(*) AS cnt
                 FROM comments
                 WHERE post_id IN ({$placeholders})
                 GROUP BY post_id"
            );
            foreach (array_values($postIds) as $i => $pid) {
                $cntStmt->bindValue($i + 1, $pid, PDO::PARAM_INT);
            }
            $cntStmt->execute();
            $counts = [];
            foreach ($cntStmt->fetchAll() ?: [] as $row) {
                $counts[(int) $row['post_id']] = (int) $row['cnt'];
            }
            foreach ($items as &$item) {
                $item['comment_count'] = $counts[(int) $item['id']] ?? 0;
            }
            unset($item);
        }

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findPublishedById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $editedSelect = self::hasEditedAtColumn() ? 'p.edited_at' : 'NULL AS edited_at';
        $stmt = $pdo->prepare(
            "SELECT p.id, p.account_id, p.player_id, p.tieude, p.noidung, p.theloai, p.ghimbai, p.image, p.trangthai, p.likes, p.created_at, p.updated_at, {$editedSelect}, a.username, a.is_admin
             FROM posts p
             INNER JOIN account a ON a.id = p.account_id
             WHERE p.id = ? AND p.trangthai = 0
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function update(int $id, string $title, string $content, int $category): bool
    {
        $pdo = Database::getInstance();
        if (self::hasEditedAtColumn()) {
            $stmt = $pdo->prepare(
                'UPDATE posts
                 SET tieude = ?, noidung = ?, theloai = ?, edited_at = NOW()
                 WHERE id = ? AND trangthai = 0'
            );
        } else {
            $stmt = $pdo->prepare(
                'UPDATE posts
                 SET tieude = ?, noidung = ?, theloai = ?
                 WHERE id = ? AND trangthai = 0'
            );
        }
        $stmt->execute([$title, $content, $category, $id]);

        self::forgetHomeCache();
        return $stmt->rowCount() > 0;
    }

    public static function hasLiked(int $postId, int $accountId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND account_id = ? LIMIT 1');
        $stmt->execute([$postId, $accountId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array{liked: bool, likes: int}
     */
    /** @return array{liked: bool, count: int} */
    public static function toggleLike(int $postId, int $accountId): array
    {
        $result = Database::transaction(function (PDO $pdo) use ($postId, $accountId): array {
            $check = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND account_id = ? LIMIT 1');
            $check->execute([$postId, $accountId]);
            $alreadyLiked = $check->fetchColumn() !== false;

            if ($alreadyLiked) {
                $del = $pdo->prepare('DELETE FROM post_likes WHERE post_id = ? AND account_id = ?');
                $del->execute([$postId, $accountId]);

                if ($del->rowCount() > 0) {
                    $upd = $pdo->prepare('UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = ?');
                    $upd->execute([$postId]);
                }
                $liked = false;
            } else {
                $ins = $pdo->prepare('INSERT IGNORE INTO post_likes (post_id, account_id) VALUES (?, ?)');
                $ins->execute([$postId, $accountId]);

                if ($ins->rowCount() > 0) {
                    $upd = $pdo->prepare('UPDATE posts SET likes = likes + 1 WHERE id = ?');
                    $upd->execute([$postId]);
                }
                $liked = true;
            }

            $countStmt = $pdo->prepare('SELECT likes FROM posts WHERE id = ? LIMIT 1');
            $countStmt->execute([$postId]);
            $likes = (int) $countStmt->fetchColumn();

            return ['liked' => $liked, 'likes' => $likes];
        });

        self::forgetHomeCache();
        return $result;
    }

    public static function togglePin(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET ghimbai = IF(ghimbai = 1, 0, 1) WHERE id = ? AND trangthai = 0');
        $stmt->execute([$id]);

        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            self::forgetHomeCache();
        }
        return $ok;
    }

    public static function softDelete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET trangthai = -1 WHERE id = ? AND trangthai = 0');
        $stmt->execute([$id]);

        $ok = $stmt->rowCount() > 0;
        if ($ok) {
            self::forgetHomeCache();
        }
        return $ok;
    }

    public static function countComments(int $postId): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE post_id = ?');
        $stmt->execute([$postId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{roots: array, repliesByParent: array, hasMore: bool}
     */
    /** @return array{roots: array<int, array<string, mixed>>, repliesByParent: array<int, array<int, array<string, mixed>>>, hasMore: bool} */
    public static function paginateRootComments(int $postId, int $limit = 10, int $offset = 0): array
    {
        $pdo = Database::getInstance();
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $stmt = $pdo->prepare(
            'SELECT c.id, c.post_id, c.account_id, c.player_id, c.parent_id,
                    c.noidung, c.image, c.created_at,
                    a.username, a.is_admin
             FROM comments c
             INNER JOIN account a ON a.id = c.account_id
             WHERE c.post_id = ? AND c.parent_id = 0
             ORDER BY c.id ASC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $postId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit + 1, PDO::PARAM_INT);
        $stmt->bindValue(3, $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll() ?: [];
        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $repliesByParent = [];
        if ($rows !== []) {
            $parentIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $placeholders = implode(',', array_fill(0, count($parentIds), '?'));
            $replyStmt = $pdo->prepare(
                "SELECT c.id, c.post_id, c.account_id, c.player_id, c.parent_id,
                        c.noidung, c.image, c.created_at,
                        a.username, a.is_admin
                 FROM comments c
                 INNER JOIN account a ON a.id = c.account_id
                 WHERE c.post_id = ? AND c.parent_id IN ({$placeholders})
                 ORDER BY c.id ASC"
            );
            $replyStmt->execute(array_merge([$postId], $parentIds));
            foreach ($replyStmt->fetchAll() ?: [] as $reply) {
                $repliesByParent[(int) $reply['parent_id']][] = $reply;
            }
        }

        return [
            'roots' => $rows,
            'repliesByParent' => $repliesByParent,
            'hasMore' => $hasMore,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findValidParentComment(int $commentId, int $postId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, post_id, parent_id
             FROM comments
             WHERE id = ? AND post_id = ? AND parent_id = 0
             LIMIT 1'
        );
        $stmt->execute([$commentId, $postId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array{id: int, post_id: int, account_id: int}|null */
    public static function findCommentMeta(int $commentId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, post_id, account_id FROM comments WHERE id = ? LIMIT 1');
        $stmt->execute([$commentId]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'id'         => (int) $row['id'],
            'post_id'    => (int) $row['post_id'],
            'account_id' => (int) $row['account_id'],
        ];
    }

    public static function deleteCommentWithReplies(int $commentId, int $actorId, bool $isAdmin): ?int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, post_id, account_id, parent_id FROM comments WHERE id = ? LIMIT 1');
        $stmt->execute([$commentId]);
        $comment = $stmt->fetch();

        if (!is_array($comment)) {
            return null;
        }

        if (!$isAdmin && (int) $comment['account_id'] !== $actorId) {
            return null;
        }

        $postId = Database::transaction(function (PDO $pdo) use ($commentId, $comment): int {
            if ((int) $comment['parent_id'] === 0) {
                $delReplies = $pdo->prepare('DELETE FROM comments WHERE parent_id = ?');
                $delReplies->execute([$commentId]);
            }

            $del = $pdo->prepare('DELETE FROM comments WHERE id = ?');
            $del->execute([$commentId]);

            return (int) $comment['post_id'];
        });

        self::forgetHomeCache();
        return $postId;
    }

    public static function countTodayByAccount(int $accountId): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM posts WHERE account_id = ? AND created_at >= CURDATE() AND trangthai != -1'
        );
        $stmt->execute([$accountId]);

        return (int) $stmt->fetchColumn();
    }

    public static function create(
        int $accountId,
        ?int $playerId,
        string $title,
        string $content,
        int $category,
        int $pinned = 0,
        int $status = 0
    ): int {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO posts (account_id, player_id, tieude, noidung, theloai, ghimbai, trangthai)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$accountId, $playerId, $title, $content, $category, $pinned, $status]);

        self::forgetHomeCache();
        return (int) $pdo->lastInsertId();
    }

    public static function createComment(
        int $postId,
        int $accountId,
        ?int $playerId,
        string $content,
        int $parentId = 0
    ): int {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO comments (post_id, account_id, player_id, parent_id, noidung)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$postId, $accountId, $playerId, $parentId, $content]);

        self::forgetHomeCache();
        return (int) $pdo->lastInsertId();
    }
}
