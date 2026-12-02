<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Post
{
    public const CATEGORIES = [
        0 => 'Thông báo',
        1 => 'Hướng dẫn',
        2 => 'Sự kiện',
        3 => 'Báo lỗi',
        4 => 'Giao lưu',
    ];

    public static function categoryLabel(int $category): string
    {
        return self::CATEGORIES[$category] ?? 'Khác';
    }

    /**
     * Lấy danh sách bài viết công khai (trangthai = 0) có phân trang, lọc chuyên mục và tìm kiếm.
     *
     * @return array{items: array, total: int}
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
            $where .= ' AND (p.tieude LIKE ? OR p.noidung LIKE ?)';
            $like = '%' . $keyword . '%';
            $params[] = [$like, PDO::PARAM_STR];
            $params[] = [$like, PDO::PARAM_STR];
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p {$where}");
        foreach ($params as $i => [$val, $type]) {
            $countStmt->bindValue($i + 1, $val, $type);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $orderBy = match ($sort) {
            'popular' => 'p.ghimbai DESC, (p.likes + comment_count * 2) DESC, p.id DESC',
            'most_commented' => 'p.ghimbai DESC, comment_count DESC, p.id DESC',
            default => 'p.ghimbai DESC, p.id DESC',
        };

        $sql = "SELECT p.id, p.account_id, p.player_id, p.tieude, p.noidung, p.theloai,
                       p.ghimbai, p.image, p.likes, p.created_at,
                       a.username, a.is_admin,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
                FROM posts p
                INNER JOIN account a ON a.id = p.account_id
                {$where}
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as [$val, $type]) {
            $stmt->bindValue($idx++, $val, $type);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    public static function findPublishedById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT p.*, a.username, a.is_admin
             FROM posts p
             INNER JOIN account a ON a.id = p.account_id
             WHERE p.id = ? AND p.trangthai = 0
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function hasLiked(int $postId, int $accountId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND account_id = ? LIMIT 1');
        $stmt->execute([$postId, $accountId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Toggle thích/bỏ thích bài viết theo tài khoản, đồng bộ bộ đếm likes trong transaction.
     *
     * @return array{liked: bool, likes: int}
     */
    public static function toggleLike(int $postId, int $accountId): array
    {
        return Database::transaction(function (PDO $pdo) use ($postId, $accountId): array {
            $check = $pdo->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND account_id = ? LIMIT 1');
            $check->execute([$postId, $accountId]);
            $alreadyLiked = $check->fetchColumn() !== false;

            if ($alreadyLiked) {
                $del = $pdo->prepare('DELETE FROM post_likes WHERE post_id = ? AND account_id = ?');
                $del->execute([$postId, $accountId]);

                $upd = $pdo->prepare('UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = ?');
                $upd->execute([$postId]);
                $liked = false;
            } else {
                $ins = $pdo->prepare('INSERT INTO post_likes (post_id, account_id) VALUES (?, ?)');
                $ins->execute([$postId, $accountId]);

                $upd = $pdo->prepare('UPDATE posts SET likes = likes + 1 WHERE id = ?');
                $upd->execute([$postId]);
                $liked = true;
            }

            $countStmt = $pdo->prepare('SELECT likes FROM posts WHERE id = ? LIMIT 1');
            $countStmt->execute([$postId]);
            $likes = (int) $countStmt->fetchColumn();

            return ['liked' => $liked, 'likes' => $likes];
        });
    }

    public static function togglePin(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET ghimbai = IF(ghimbai = 1, 0, 1) WHERE id = ? AND trangthai = 0');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    public static function softDelete(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET trangthai = -1 WHERE id = ? AND trangthai = 0');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    public static function countComments(int $postId): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE post_id = ?');
        $stmt->execute([$postId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Phân trang bình luận gốc (parent_id = 0) kèm toàn bộ reply con của chúng.
     *
     * @return array{roots: array, repliesByParent: array, hasMore: bool}
     */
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

    public static function getComments(int $postId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT c.id, c.post_id, c.account_id, c.player_id, c.parent_id,
                    c.noidung, c.image, c.created_at,
                    a.username, a.is_admin
             FROM comments c
             INNER JOIN account a ON a.id = c.account_id
             WHERE c.post_id = ?
             ORDER BY c.id ASC'
        );
        $stmt->execute([$postId]);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Kiểm tra bình luận cha hợp lệ: tồn tại, thuộc đúng bài viết, và là bình luận gốc (parent_id = 0).
     */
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

    /**
     * Xóa bình luận (nếu là chủ bình luận hoặc Admin). Nếu là bình luận gốc thì xóa luôn reply con.
     * Trả về post_id nếu xóa thành công, null nếu không tìm thấy hoặc không có quyền.
     */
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

        return Database::transaction(function (PDO $pdo) use ($commentId, $comment): int {
            if ((int) $comment['parent_id'] === 0) {
                $delReplies = $pdo->prepare('DELETE FROM comments WHERE parent_id = ?');
                $delReplies->execute([$commentId]);
            }

            $del = $pdo->prepare('DELETE FROM comments WHERE id = ?');
            $del->execute([$commentId]);

            return (int) $comment['post_id'];
        });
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

        return (int) $pdo->lastInsertId();
    }
}
