<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class PlayerRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findByAccountId(int $accountId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM player WHERE account_id = :acc_id LIMIT 1");
        $stmt->execute(['acc_id' => $accountId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAllByAccountId(int $accountId): array
    {
        $sql = "SELECT id, name, gender, head,
                       CAST(JSON_UNQUOTE(JSON_EXTRACT(data_point, '$[1]')) AS UNSIGNED) as power 
                FROM player 
                WHERE account_id = :acc_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['acc_id' => $accountId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM player WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM player WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => $name]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function countAll(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM player")->fetchColumn();
    }

    public function countOnline(): int
    {
        try {
            // Đếm số tài khoản hoạt động trong 10 phút qua
            $stmt = $this->db->query("SELECT COUNT(*) FROM account WHERE last_time_login >= NOW() - INTERVAL 10 MINUTE");
            return (int)($stmt ? $stmt->fetchColumn() : 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function kickStuckCharacter(int $accountId): array
    {
        try {
            // Lấy thông tin nhân vật
            $player = $this->findByAccountId($accountId);
            if (!$player) {
                return ['success' => false, 'message' => 'Không tìm thấy nhân vật nào thuộc tài khoản này.'];
            }

            // Đưa vị trí nhân vật về nhà theo hành tinh (Trái Đất: Map 21, Namek: Map 22, Saiyan: Map 23)
            $gender = (int)($player['gender'] ?? 0);
            $homeMapId = $gender === 1 ? 22 : ($gender === 2 ? 23 : 21);
            $newLocation = json_encode([$homeMapId, 5, 400, 336]);

            $stmt = $this->db->prepare("UPDATE player SET data_location = :loc WHERE account_id = :acc_id");
            $stmt->execute([
                ':loc'    => $newLocation,
                ':acc_id' => $accountId
            ]);

            return ['success' => true, 'message' => 'Đã giải kẹt và đưa nhân vật về làng an toàn. Hãy đăng nhập lại!'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Lỗi khi giải kẹt: ' . $e->getMessage()];
        }
    }

    public function getAll(int $limit, int $offset): array
    {
        $stmt = $this->db->prepare("SELECT id, account_id, name, head, gender, clan_id, rank, data_point, data_inventory, create_time FROM player ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
