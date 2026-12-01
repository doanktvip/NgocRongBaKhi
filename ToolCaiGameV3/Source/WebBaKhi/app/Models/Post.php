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
        4 => 'Quán nước',
    ];

    public static function categoryLabel(int $category): string
    {
        return self::CATEGORIES[$category] ?? 'Khác';
    }

    /**
     * Lấy danh sách bài viết công khai (trangthai = 0) có phân trang.
     *
     * @return array{items: array, total: int}
     */
    public static function paginatePublished(int $page, int $perPage = 10, ?int $category = null): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = 'WHERE p.trangthai = 0';
        $params = [];
        if ($category !== null && array_key_exists($category, self::CATEGORIES)) {
            $where .= ' AND p.theloai = ?';
            $params[] = $category;
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.id, p.account_id, p.player_id, p.tieude, p.noidung, p.theloai,
                       p.ghimbai, p.image, p.views, p.likes, p.created_at,
                       a.username, a.is_admin,
                       pl.name AS player_name, pl.gender AS player_gender,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
                FROM posts p
                INNER JOIN account a ON a.id = p.account_id
                LEFT JOIN player pl ON pl.id = p.player_id
                {$where}
                ORDER BY p.ghimbai DESC, p.id DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $val) {
            $stmt->bindValue($idx++, $val, PDO::PARAM_INT);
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
            'SELECT p.*, a.username, a.is_admin,
                    pl.name AS player_name, pl.gender AS player_gender
             FROM posts p
             INNER JOIN account a ON a.id = p.account_id
             LEFT JOIN player pl ON pl.id = p.player_id
             WHERE p.id = ? AND p.trangthai = 0
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function incrementViews(int $id): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET views = views + 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function getComments(int $postId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT c.id, c.post_id, c.account_id, c.player_id, c.parent_id,
                    c.noidung, c.image, c.created_at,
                    a.username, a.is_admin,
                    pl.name AS player_name, pl.gender AS player_gender
             FROM comments c
             INNER JOIN account a ON a.id = c.account_id
             LEFT JOIN player pl ON pl.id = c.player_id
             WHERE c.post_id = ?
             ORDER BY c.id ASC'
        );
        $stmt->execute([$postId]);

        return $stmt->fetchAll() ?: [];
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
