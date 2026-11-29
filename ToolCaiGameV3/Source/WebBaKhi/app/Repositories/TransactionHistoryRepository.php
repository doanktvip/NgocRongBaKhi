<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class TransactionHistoryRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function count(?string $keyword = null): int
    {
        if ($keyword !== null && $keyword !== '') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM history_transaction WHERE player_1 LIKE :kw OR player_2 LIKE :kw");
            $stmt->execute(['kw' => "%{$keyword}%"]);
            return (int)$stmt->fetchColumn();
        }
        return (int)$this->db->query("SELECT COUNT(*) FROM history_transaction")->fetchColumn();
    }

    public function getList(int $limit, int $offset, ?string $keyword = null): array
    {
        if ($keyword !== null && $keyword !== '') {
            $stmt = $this->db->prepare("SELECT * FROM history_transaction WHERE player_1 LIKE :kw OR player_2 LIKE :kw ORDER BY time_tran DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':kw', "%{$keyword}%");
        } else {
            $stmt = $this->db->prepare("SELECT * FROM history_transaction ORDER BY time_tran DESC LIMIT :limit OFFSET :offset");
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
