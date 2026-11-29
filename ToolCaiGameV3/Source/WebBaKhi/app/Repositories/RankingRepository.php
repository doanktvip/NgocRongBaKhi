<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class RankingRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getTopRecharge(int $limit = 20): array
    {
        $stmt = $this->db->prepare("SELECT a.id, a.username, a.tongnap, p.name as player_name, p.gender 
                                    FROM account a
                                    LEFT JOIN player p ON p.account_id = a.id
                                    WHERE a.tongnap > 0
                                    ORDER BY a.tongnap DESC 
                                    LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTopPower(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, name, gender, head,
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

    public function getTopTask(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, name, gender, head,
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '$[0]')) AS UNSIGNED) AS task_id,
                           CAST(JSON_UNQUOTE(JSON_EXTRACT(data_task, '$[1]')) AS UNSIGNED) AS sub_task
                    FROM player 
                    WHERE data_task IS NOT NULL AND JSON_VALID(data_task) = 1
                    ORDER BY task_id DESC, sub_task DESC 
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
