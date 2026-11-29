<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Paginator;
use PDO;

class PostRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getPinnedPosts(int $limit = 3): array
    {
        $sql = "SELECT id, tieude as title, noidung as content, theloai as category, ghimbai as is_pinned, views, created_at 
                FROM posts 
                WHERE trangthai = 1 AND ghimbai = 1 
                ORDER BY id DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentPosts(int $limit = 6): array
    {
        $sql = "SELECT id, tieude as title, noidung as content, theloai as category, ghimbai as is_pinned, views, created_at 
                FROM posts 
                WHERE trangthai = 1 
                ORDER BY id DESC LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaginatedPosts(string $category = 'all', int $page = 1, int $perPage = 15): Paginator
    {
        $where = ["trangthai = 1"];
        $params = [];

        if (!empty($category) && $category !== 'all') {
            $where[] = "theloai = :cat";
            $params['cat'] = $category;
        }

        $whereClause = implode(" AND ", $where);

        // Count total
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM posts WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;

        // Fetch items
        $sql = "SELECT id, tieude as title, noidung as content, theloai as category, ghimbai as is_pinned, views, created_at 
                FROM posts 
                WHERE {$whereClause} 
                ORDER BY ghimbai DESC, id DESC 
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return new Paginator($items, $total, $page, $perPage);
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT p.*, p.tieude as title, p.noidung as content, p.theloai as category, p.ghimbai as is_pinned, 
                       a.username, a.is_admin, pl.name as player_name 
                FROM posts p
                LEFT JOIN account a ON p.account_id = a.id
                LEFT JOIN player pl ON p.player_id = pl.id
                WHERE p.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function incrementViews(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE posts SET views = views + 1 WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function create(array $data): int
    {
        $title    = $data['title'] ?? $data['tieude'] ?? '';
        $content  = $data['content'] ?? $data['noidung'] ?? '';
        $category = $data['category'] ?? $data['theloai'] ?? 'notice';
        $pinned   = $data['is_pinned'] ?? $data['ghimbai'] ?? 0;
        $accId    = $data['author_id'] ?? $data['account_id'] ?? 1;

        $stmt = $this->db->prepare("
            INSERT INTO posts (account_id, tieude, noidung, theloai, ghimbai, trangthai, views, likes, created_at, updated_at) 
            VALUES (:acc_id, :tieude, :noidung, :theloai, :ghimbai, 1, 0, 0, NOW(), NOW())
        ");
        $stmt->execute([
            'acc_id'   => $accId,
            'tieude'   => $title,
            'noidung'  => $content,
            'theloai'  => $category,
            'ghimbai'  => $pinned
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getAllForAdmin(): array
    {
        $sql = "SELECT id, tieude as title, noidung as content, theloai as category, ghimbai as is_pinned, views, created_at 
                FROM posts 
                ORDER BY ghimbai DESC, id DESC";
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function togglePin(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE posts SET ghimbai = CASE WHEN ghimbai = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM posts WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
