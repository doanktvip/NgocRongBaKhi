<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class CommentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getByPostId(int $postId): array
    {
        $sql = "SELECT c.*, a.username, a.is_admin, pl.name as player_name 
                FROM comments c
                LEFT JOIN account a ON c.account_id = a.id
                LEFT JOIN player pl ON c.player_id = pl.id
                WHERE c.post_id = :post_id
                ORDER BY c.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['post_id' => $postId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("INSERT INTO comments (post_id, account_id, player_id, parent_id, noidung, image, created_at) VALUES (:post_id, :acc_id, :pl_id, :parent_id, :noidung, :image, NOW())");
        $stmt->execute([
            'post_id' => $data['post_id'],
            'acc_id' => $data['account_id'],
            'pl_id' => $data['player_id'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'noidung' => $data['noidung'],
            'image' => $data['image'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM comments WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
