<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class ItemRepo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAll(int $limit = 50, int $offset = 0, string $search = ''): array
    {
        if ($search !== '') {
            $stmt = $this->db->prepare("SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up FROM item_template WHERE name LIKE :search OR id = :search_id ORDER BY id ASC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':search', '%' . $search . '%');
            $stmt->bindValue(':search_id', is_numeric($search) ? (int)$search : -1, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare("SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up FROM item_template ORDER BY id ASC LIMIT :limit OFFSET :offset");
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(string $search = ''): int
    {
        if ($search !== '') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM item_template WHERE name LIKE :search OR id = :search_id");
            $stmt->bindValue(':search', '%' . $search . '%');
            $stmt->bindValue(':search_id', is_numeric($search) ? (int)$search : -1, PDO::PARAM_INT);
            $stmt->execute();
            return (int)$stmt->fetchColumn();
        }

        $stmt = $this->db->query("SELECT COUNT(*) FROM item_template");
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM item_template WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
