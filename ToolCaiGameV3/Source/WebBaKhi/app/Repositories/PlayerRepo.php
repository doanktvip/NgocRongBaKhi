<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class PlayerRepo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByAccountId(int $accountId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM player WHERE account_id = :account_id LIMIT 1");
        $stmt->execute(['account_id' => $accountId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM player WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAll(int $limit = 50, int $offset = 0): array
    {
        try {
            $sql = "SELECT id, name, gender, 
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '$[1]')) AS UNSIGNED) AS power,
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_inventory, '$[0]')) AS UNSIGNED) AS vang
                    FROM player 
                    ORDER BY id DESC 
                    LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function countAll(): int
    {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM player");
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
