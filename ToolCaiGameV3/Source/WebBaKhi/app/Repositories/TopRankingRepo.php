<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class TopRankingRepo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getTopPower(int $limit = 10): array
    {
        try {
            // Sức mạnh nằm trong mảng JSON data_point ở index [1]
            $sql = "SELECT name, gender, 
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '$[1]')) AS UNSIGNED) AS power 
                    FROM player 
                    WHERE data_point IS NOT NULL AND JSON_VALID(data_point) = 1
                    ORDER BY power DESC 
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getTopGold(int $limit = 10): array
    {
        try {
            // Vàng nằm trong mảng JSON data_inventory ở index [0]
            $sql = "SELECT name, gender, 
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_inventory, '$[0]')) AS UNSIGNED) AS vang 
                    FROM player 
                    WHERE data_inventory IS NOT NULL AND JSON_VALID(data_inventory) = 1
                    ORDER BY vang DESC 
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
