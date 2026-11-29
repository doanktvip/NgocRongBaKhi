<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class GiftcodeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getPublicCodes(): array
    {
        return $this->getPublicGiftcodes();
    }

    public function getPublicGiftcodes(): array
    {
        try {
            $sql = "SELECT g.* 
                    FROM giftcode g
                    LEFT JOIN hidden_giftcodes h ON g.id = h.giftcode_id
                    WHERE h.id IS NULL 
                      AND g.count_left > 0 
                      AND (g.expired IS NULL OR g.expired > NOW())
                    ORDER BY g.id DESC";
            $stmt = $this->db->query($sql);
            $codes = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            return $this->attachItemNames($codes);
        } catch (\Throwable $e) {
            $sql = "SELECT * FROM giftcode WHERE count_left > 0 AND (expired IS NULL OR expired > NOW()) ORDER BY id DESC";
            $stmt = $this->db->query($sql);
            $codes = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            return $this->attachItemNames($codes);
        }
    }

    /**
     * Phân tích chuỗi quà tặng và gắn tên vật phẩm từ item_template
     */
    private function attachItemNames(array $codes): array
    {
        foreach ($codes as &$c) {
            $rawDetail = $c['detail'] ?? '';
            $rewards = [];

            // detail thường là JSON hoặc danh sách id_item:soluong
            if (!empty($rawDetail)) {
                $decoded = json_decode($rawDetail, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $item) {
                        $itemId = (int)($item['id'] ?? $item['item_id'] ?? $item[0] ?? -1);
                        $qty = (int)($item['quantity'] ?? $item['count'] ?? $item[1] ?? 1);
                        if ($itemId > 0) {
                            $name = $this->getItemName($itemId);
                            $rewards[] = ['id' => $itemId, 'name' => $name, 'quantity' => $qty];
                        }
                    }
                }
            }
            $c['rewards'] = $rewards;
        }
        return $codes;
    }

    private function getItemName(int $itemId): string
    {
        try {
            $stmt = $this->db->prepare("SELECT name FROM item_template WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $itemId]);
            $name = $stmt->fetchColumn();
            return $name ?: "Vật phẩm #{$itemId}";
        } catch (\Throwable $e) {
            return "Vật phẩm #{$itemId}";
        }
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM giftcode WHERE code = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function hideCode(int $giftcodeId): bool
    {
        try {
            $stmt = $this->db->prepare("INSERT IGNORE INTO hidden_giftcodes (giftcode_id, created_at) VALUES (:id, NOW())");
            return $stmt->execute(['id' => $giftcodeId]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function unhideCode(int $giftcodeId): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM hidden_giftcodes WHERE giftcode_id = :id");
            return $stmt->execute(['id' => $giftcodeId]);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
