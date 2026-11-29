<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class ItemTemplateRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM item_template WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function search(string $keyword, int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare("SELECT id, type, gender, name, description, level, icon_id, part, is_up_to_up 
                                    FROM item_template 
                                    WHERE name LIKE :kw OR id = :kw_id 
                                    ORDER BY id ASC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':kw', "%{$keyword}%");
        $stmt->bindValue(':kw_id', is_numeric($keyword) ? (int)$keyword : -1, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(string $keyword = ''): int
    {
        if ($keyword !== '') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM item_template WHERE name LIKE :kw OR id = :kw_id");
            $stmt->execute([
                'kw' => "%{$keyword}%",
                'kw_id' => is_numeric($keyword) ? (int)$keyword : -1
            ]);
            return (int)$stmt->fetchColumn();
        }
        return (int)$this->db->query("SELECT COUNT(*) FROM item_template")->fetchColumn();
    }
}
